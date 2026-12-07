<?php

namespace App\Services\Shipping;

use App\Models\BostaShipment;
use App\Models\Order;
use App\Models\OrderItems;
use App\Models\OrderTracking;
use App\Models\Transaction;
use App\Models\UserFcm;
use App\Services\FirebaseNotificationService;
use App\Services\MailService;
use App\Services\SettingService;
use App\Services\Shipping\DTOs\ShipmentStatus;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class BostaShippingService
{
    public function __construct(
        protected ?SettingService $settingService = null,
        protected ?MailService $mailService = null,
        protected ?FirebaseNotificationService $fcmService = null,
    ) {
        $this->settingService ??= app(SettingService::class);
        $this->mailService ??= app(MailService::class);
        $this->fcmService ??= app(FirebaseNotificationService::class);
    }

    /**
     * Resolve effective Bosta configuration (DB settings take precedence over config/env).
     */
    public function getConfig(): array
    {
        $base = config('services.bosta', []);
        $dbSettings = [];

        try {
            $raw = $this->settingService->getSettings('bosta_settings', true);
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $dbSettings = $decoded;
                }
            } elseif (is_array($raw)) {
                $dbSettings = $raw;
            }
        } catch (Throwable) {
            // Ignore when settings table is unavailable (e.g. minimal unit tests)
        }

        $environment = $dbSettings['environment'] ?? ($base['environment'] ?? 'staging');
        $baseUrl = $dbSettings['base_url']
            ?? $base['base_url']
            ?? ($environment === 'production'
                ? ($base['production_url'] ?? 'https://app.bosta.co/api/v2')
                : ($base['staging_url'] ?? 'https://stg-app.bosta.co/api/v2'));

        return [
            'enabled' => isset($dbSettings['enabled']) ? (bool) $dbSettings['enabled'] : (bool) ($base['enabled'] ?? false),
            'api_key' => (string) ($dbSettings['api_key'] ?? ($base['api_key'] ?? '')),
            'account_id' => (string) ($dbSettings['account_id'] ?? ($base['account_id'] ?? '')),
            'environment' => $environment,
            'base_url' => rtrim((string) $baseUrl, '/'),
            'webhook_secret' => (string) ($dbSettings['webhook_secret'] ?? ($base['webhook_secret'] ?? '')),
            'country_id' => (string) ($dbSettings['country_id'] ?? ($base['country_id'] ?? '60e4482c7cb7d4bc4849c4d5')),
            'default_pickup_city' => (string) ($dbSettings['default_pickup_city'] ?? ($base['default_pickup_city'] ?? 'Cairo')),
            'cities_cache_ttl' => (int) ($base['cities_cache_ttl'] ?? 86400),
            'timeout' => (int) ($base['timeout'] ?? 15),
            'retry_times' => max(1, (int) ($base['retry_times'] ?? 3)),
            'retry_sleep_ms' => max(10, (int) ($base['retry_sleep_ms'] ?? 200)),
        ];
    }

    public function isConfigured(): bool
    {
        $cfg = $this->getConfig();
        return $cfg['api_key'] !== '';
    }

    /**
     * Create a Bosta shipment/waybill for the given order (idempotent per active shipment).
     */
    public function createShipment(Order $order, array $overrides = []): BostaShipment
    {
        $existing = BostaShipment::where('order_id', $order->id)
            ->whereNotIn('status', [BostaShipment::STATUS_CANCELLED, BostaShipment::STATUS_RETURNED])
            ->latest('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $payload = $this->buildCreatePayload($order, $overrides);
        $response = $this->request('post', '/deliveries?apiVersion=1', $payload);

        $data = $response->json('data') ?? $response->json() ?? [];
        if (!is_array($data)) {
            $data = [];
        }

        $bostaId = (string) ($data['_id'] ?? $data['id'] ?? $data['deliveryId'] ?? '');
        $trackingNumber = (string) ($data['trackingNumber'] ?? $data['tracking_number'] ?? '');
        if ($trackingNumber === '' && $bostaId === '') {
            Log::error('Bosta createShipment returned unexpected payload', [
                'order_id' => $order->id,
                'status' => $response->status(),
            ]);
            throw new RuntimeException('Unable to create Bosta shipment: missing tracking identifier.');
        }

        $trackingNumber = $trackingNumber !== '' ? $trackingNumber : $bostaId;
        $status = $this->normalizeStatus($data['state']['value'] ?? $data['state']['code'] ?? $data['status'] ?? 'pending');
        $currentCity = $data['currentLocation']['city']['name']
            ?? $data['dropOffAddress']['city']
            ?? $payload['dropOffAddress']['city']
            ?? null;
        $estimatedDate = $this->parseDate($data['promisedDate'] ?? $data['estimatedDeliveryDate'] ?? null);
        $waybillUrl = $data['waybillUrl'] ?? $data['awbUrl'] ?? null;
        $codAmount = (float) ($payload['cod'] ?? 0);

        $shipment = DB::transaction(function () use (
            $order,
            $bostaId,
            $trackingNumber,
            $status,
            $currentCity,
            $estimatedDate,
            $waybillUrl,
            $codAmount,
            $data
        ) {
            $shipment = BostaShipment::create([
                'order_id' => $order->id,
                'bosta_shipment_id' => $bostaId !== '' ? $bostaId : null,
                'tracking_number' => $trackingNumber,
                'status' => $status,
                'current_city' => $currentCity,
                'estimated_delivery_date' => $estimatedDate,
                'waybill_url' => $waybillUrl,
                'cod_amount' => $codAmount,
                'webhook_events' => [[
                    'event_key' => 'shipment_created_' . $trackingNumber,
                    'status' => $status,
                    'raw_state' => $data['state']['value'] ?? 'Created',
                    'city' => $currentCity,
                    'timestamp' => now()->toIso8601String(),
                    'source' => 'api_create',
                ]],
            ]);

            $this->syncOrderTrackingRecords($order, $shipment);

            return $shipment;
        });

        return $shipment;
    }

    /**
     * Cancel an active Bosta shipment by tracking number or Bosta ID.
     */
    public function cancelShipment(string $trackingNumber): bool
    {
        $shipment = BostaShipment::where('tracking_number', $trackingNumber)
            ->orWhere('bosta_shipment_id', $trackingNumber)
            ->first();

        $identifier = $shipment?->bosta_shipment_id ?: $trackingNumber;

        $response = $this->request('delete', "/deliveries/business/{$identifier}/terminate");

        if (!$response->successful()) {
            Log::warning('Bosta cancelShipment failed', [
                'tracking_number' => $trackingNumber,
                'http_status' => $response->status(),
            ]);
            return false;
        }

        if ($shipment) {
            $oldStatus = $shipment->status;
            $events = $shipment->webhook_events ?? [];
            $events[] = [
                'event_key' => 'shipment_cancelled_' . now()->timestamp,
                'status' => BostaShipment::STATUS_CANCELLED,
                'raw_state' => 'Terminated',
                'city' => $shipment->current_city,
                'timestamp' => now()->toIso8601String(),
                'source' => 'api_cancel',
            ];
            $shipment->update([
                'status' => BostaShipment::STATUS_CANCELLED,
                'webhook_events' => $events,
            ]);

            if ($shipment->order) {
                $this->notifyCustomerStatusChange($shipment->order, $shipment, $oldStatus, BostaShipment::STATUS_CANCELLED);
            }
        }

        return true;
    }

    /**
     * Fetch live tracking status from Bosta API and synchronize local shipment record.
     */
    public function trackShipment(string $trackingNumber): ShipmentStatus
    {
        $response = $this->request('get', "/deliveries/{$trackingNumber}/tracking");
        $data = $response->json('data') ?? $response->json() ?? [];
        if (!is_array($data)) {
            $data = [];
        }

        $rawStatus = $data['CurrentStatus']['state']
            ?? $data['state']['value']
            ?? $data['state']['code']
            ?? $data['status']
            ?? 'pending';

        $normalizedStatus = $this->normalizeStatus($rawStatus);
        $statusCode = is_numeric($data['state']['code'] ?? null)
            ? (int) $data['state']['code']
            : (is_numeric($data['CurrentStatus']['code'] ?? null) ? (int) $data['CurrentStatus']['code'] : null);

        $currentCity = $data['CurrentLocation']['city']['name']
            ?? $data['currentLocation']['city']['name']
            ?? $data['currentCity']
            ?? null;

        $estimatedDate = $this->parseDate($data['promisedDate'] ?? $data['estimatedDeliveryDate'] ?? null);
        $codAmount = (float) ($data['cod'] ?? $data['codAmount'] ?? 0);
        $codCollected = (bool) ($data['codCollected'] ?? $data['isCodCollected'] ?? false);

        $rawEvents = $data['TransitEvents'] ?? $data['timeline'] ?? $data['events'] ?? [];
        $events = [];
        if (is_array($rawEvents)) {
            foreach ($rawEvents as $evt) {
                if (!is_array($evt)) {
                    continue;
                }
                $events[] = [
                    'status' => $this->normalizeStatus($evt['state'] ?? $evt['status'] ?? $normalizedStatus),
                    'raw_state' => (string) ($evt['state'] ?? $evt['message'] ?? $evt['status'] ?? ''),
                    'city' => $evt['city'] ?? $evt['hub'] ?? $currentCity,
                    'timestamp' => (string) ($evt['timestamp'] ?? $evt['date'] ?? now()->toIso8601String()),
                    'source' => 'bosta_tracking_api',
                ];
            }
        }

        $shipment = BostaShipment::where('tracking_number', $trackingNumber)->first();
        if ($shipment) {
            $oldStatus = $shipment->status;
            $updates = [
                'status' => $normalizedStatus,
                'current_city' => $currentCity ?? $shipment->current_city,
                'estimated_delivery_date' => $estimatedDate ?? $shipment->estimated_delivery_date,
            ];
            if (!empty($events)) {
                $updates['webhook_events'] = $this->mergeEvents($shipment->webhook_events ?? [], $events);
            }
            if ($codCollected && !$shipment->cod_collected_at) {
                $updates['cod_collected_at'] = now();
            }
            $shipment->update($updates);

            if ($codCollected && $shipment->order) {
                $this->collectCash($shipment->order);
            }
            if ($oldStatus !== $normalizedStatus && $shipment->order) {
                $this->notifyCustomerStatusChange($shipment->order, $shipment, $oldStatus, $normalizedStatus);
            }
        }

        return new ShipmentStatus(
            trackingNumber: (string) ($data['TrackingNumber'] ?? $data['trackingNumber'] ?? $trackingNumber),
            status: $normalizedStatus,
            statusLabel: is_string($rawStatus) ? $rawStatus : BostaShipment::statusMeta($normalizedStatus)['label'],
            statusCode: $statusCode,
            currentCity: $currentCity,
            estimatedDeliveryDate: $estimatedDate,
            codCollected: $codCollected || (bool) $shipment?->cod_collected_at,
            codAmount: $codAmount > 0 ? $codAmount : (float) ($shipment?->cod_amount ?? 0),
            waybillUrl: $shipment?->waybill_url,
            events: !empty($events) ? $events : ($shipment?->webhook_events ?? []),
            raw: $data,
        );
    }

    /**
     * Calculate shipping price before placing or creating an order.
     */
    public function calculatePrice(array $params): float
    {
        $cfg = $this->getConfig();
        $query = [
            'pickupCity' => $params['pickup_city'] ?? $params['pickupCity'] ?? $cfg['default_pickup_city'],
            'dropOffCity' => $params['dropoff_city'] ?? $params['dropOffCity'] ?? $params['city'] ?? 'Cairo',
            'cod' => (float) ($params['cod_amount'] ?? $params['cod'] ?? 0),
            'type' => $params['type'] ?? 'SEND',
            'size' => $params['size'] ?? 'Normal',
        ];
        if (isset($params['weight'])) {
            $query['weight'] = (float) $params['weight'];
        }

        $response = $this->request('get', '/pricing/shipment/calculator', $query);
        $data = $response->json('data') ?? $response->json() ?? [];

        $price = $data['priceAfterVat']
            ?? $data['totalPrice']
            ?? $data['price']
            ?? $data['shippingFee']
            ?? 0;

        return round((float) $price, 2);
    }

    /**
     * Get Egypt cities supported by Bosta, cached daily.
     */
    public function getCities(bool $forceRefresh = false): array
    {
        $cfg = $this->getConfig();
        $cacheKey = sprintf('bosta_cities_%s_%s', $cfg['environment'], $cfg['country_id']);

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, $cfg['cities_cache_ttl'], function () use ($cfg) {
            $response = $this->request('get', '/cities', [
                'countryId' => $cfg['country_id'],
            ]);

            $payload = $response->json('data.list')
                ?? $response->json('data')
                ?? $response->json('cities')
                ?? $response->json()
                ?? [];

            if (!is_array($payload)) {
                return [];
            }

            return array_values(array_filter(array_map(function ($city) {
                if (!is_array($city)) {
                    return null;
                }
                return [
                    'id' => (string) ($city['_id'] ?? $city['id'] ?? $city['code'] ?? ''),
                    'name' => (string) ($city['name'] ?? $city['cityName'] ?? ''),
                    'name_ar' => (string) ($city['nameAr'] ?? $city['name_ar'] ?? $city['name'] ?? ''),
                    'code' => (string) ($city['code'] ?? $city['_id'] ?? ''),
                ];
            }, $payload)));
        });
    }

    /**
     * Fetch or generate the PDF waybill URL for a shipment.
     */
    public function printWaybill(string $trackingNumber): string
    {
        $shipment = BostaShipment::where('tracking_number', $trackingNumber)
            ->orWhere('bosta_shipment_id', $trackingNumber)
            ->first();

        $identifier = $shipment?->bosta_shipment_id ?: $trackingNumber;
        $response = $this->request('get', "/deliveries/awb/{$identifier}");

        $contentType = strtolower((string) $response->header('Content-Type'));
        if (str_contains($contentType, 'application/pdf') || str_starts_with($response->body(), '%PDF')) {
            $relativePath = 'waybills/bosta_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $trackingNumber) . '.pdf';
            Storage::disk('public')->put($relativePath, $response->body());
            $url = asset('storage/' . $relativePath);
        } else {
            $json = $response->json();
            $data = is_array($json) ? ($json['data'] ?? $json) : null;
            $url = is_string($data)
                ? $data
                : (string) ($data['url'] ?? $data['awbUrl'] ?? $json['url'] ?? '');
        }

        if ($url === '') {
            throw new RuntimeException('Bosta API did not return a valid waybill URL or PDF.');
        }

        if ($shipment) {
            $shipment->update(['waybill_url' => $url]);
        }

        return $url;
    }

    /**
     * Mark COD cash as collected for an order and its Bosta shipment (idempotent).
     */
    public function collectCash(Order $order): bool
    {
        return DB::transaction(function () use ($order) {
            $shipment = BostaShipment::where('order_id', $order->id)
                ->whereNotIn('status', [BostaShipment::STATUS_CANCELLED])
                ->latest('id')
                ->first();

            if ($shipment && !$shipment->cod_collected_at) {
                $events = $shipment->webhook_events ?? [];
                $events[] = [
                    'event_key' => 'cod_collected_' . $order->id,
                    'status' => $shipment->status,
                    'raw_state' => 'Cash Collected',
                    'city' => $shipment->current_city,
                    'timestamp' => now()->toIso8601String(),
                    'source' => 'cod_collection',
                ];

                $shipment->update([
                    'cod_collected_at' => now(),
                    'cod_amount' => $shipment->cod_amount > 0
                        ? $shipment->cod_amount
                        : (float) ($order->total_payable ?? $order->final_total ?? 0),
                    'webhook_events' => $events,
                ]);
            }

            if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'is_cod_collected')) {
                $order->is_cod_collected = 1;
                $order->save();
            }

            if (Schema::hasTable('transactions')) {
                $existingTxn = Transaction::where('order_id', $order->id)
                    ->where('type', 'bosta_cod')
                    ->first();

                if (!$existingTxn) {
                    Transaction::forceCreate([
                        'transaction_type' => 'transaction',
                        'user_id' => $order->user_id ?? 0,
                        'order_id' => $order->id,
                        'type' => 'bosta_cod',
                        'txn_id' => 'BOSTA-COD-' . ($shipment?->tracking_number ?: $order->id),
                        'amount' => (float) ($shipment?->cod_amount ?: $order->total_payable ?: $order->final_total ?: 0),
                        'status' => 'success',
                        'message' => 'COD collected via Bosta',
                        'transaction_date' => now()->toDateTimeString(),
                    ]);
                }
            }

            return true;
        });
    }

    /**
     * Verify HMAC-SHA256 webhook signature from Bosta (fails closed if secret is unset).
     */
    public function verifyWebhookSignature(string $rawPayload, ?string $signatureHeader): bool
    {
        $secret = $this->getConfig()['webhook_secret'];
        if ($secret === '' || !$signatureHeader) {
            return false;
        }

        $provided = trim($signatureHeader);
        if (str_starts_with(strtolower($provided), 'sha256=')) {
            $provided = substr($provided, 7);
        }

        $expectedHex = hash_hmac('sha256', $rawPayload, $secret);
        $expectedBase64 = base64_encode(hash_hmac('sha256', $rawPayload, $secret, true));

        return hash_equals($expectedHex, strtolower($provided))
            || hash_equals($expectedHex, $provided)
            || hash_equals($expectedBase64, $provided);
    }

    /**
     * Process an incoming Bosta webhook payload idempotently.
     */
    public function handleWebhook(array $payload): array
    {
        $trackingNumber = (string) (
            $payload['trackingNumber']
            ?? $payload['tracking_number']
            ?? data_get($payload, 'data.trackingNumber')
            ?? ''
        );
        $bostaShipmentId = (string) (
            $payload['_id']
            ?? $payload['deliveryId']
            ?? data_get($payload, 'data._id')
            ?? ''
        );

        $shipment = BostaShipment::query()
            ->when($trackingNumber !== '', fn ($q) => $q->where('tracking_number', $trackingNumber))
            ->when($trackingNumber === '' && $bostaShipmentId !== '', fn ($q) => $q->where('bosta_shipment_id', $bostaShipmentId))
            ->first();

        if (!$shipment) {
            Log::warning('Bosta webhook received for unknown shipment', [
                'tracking_number' => $trackingNumber,
                'bosta_shipment_id' => $bostaShipmentId,
            ]);

            return [
                'processed' => false,
                'duplicate' => false,
                'reason' => 'shipment_not_found',
            ];
        }

        $rawState = (string) (
            $payload['state']['value']
            ?? $payload['state']
            ?? $payload['event']
            ?? $payload['status']
            ?? data_get($payload, 'data.state.value')
            ?? ''
        );
        $timestamp = (string) ($payload['timeStamp'] ?? $payload['timestamp'] ?? $payload['updatedAt'] ?? '');
        $eventId = (string) ($payload['eventId'] ?? $payload['event_id'] ?? '');
        $eventKey = $eventId !== ''
            ? $eventId
            : hash('sha256', $shipment->id . '|' . $rawState . '|' . $timestamp . '|' . json_encode($payload));

        $existingEvents = $shipment->webhook_events ?? [];
        foreach ($existingEvents as $recorded) {
            if (($recorded['event_key'] ?? null) === $eventKey) {
                return [
                    'processed' => true,
                    'duplicate' => true,
                    'shipment_id' => $shipment->id,
                    'status' => $shipment->status,
                ];
            }
        }

        $oldStatus = $shipment->status;
        $isCashCollectedEvent = $this->isCashCollectedEvent($payload, $rawState);
        $newStatus = $isCashCollectedEvent && $oldStatus === BostaShipment::STATUS_PENDING
            ? BostaShipment::STATUS_DELIVERED
            : ($rawState !== '' ? $this->normalizeStatus($rawState) : $oldStatus);

        $currentCity = $payload['currentLocation']['city']['name']
            ?? $payload['city']
            ?? data_get($payload, 'data.currentLocation.city.name')
            ?? $shipment->current_city;

        $estimatedDate = $this->parseDate($payload['promisedDate'] ?? $payload['estimatedDeliveryDate'] ?? null)
            ?? $shipment->estimated_delivery_date;

        $existingEvents[] = [
            'event_key' => $eventKey,
            'status' => $newStatus,
            'raw_state' => $rawState !== '' ? $rawState : ($isCashCollectedEvent ? 'Cash Collected' : $newStatus),
            'city' => $currentCity,
            'timestamp' => $timestamp !== '' ? $timestamp : now()->toIso8601String(),
            'source' => 'webhook',
            'cash_collected' => $isCashCollectedEvent,
        ];

        $shipment->update([
            'status' => $newStatus,
            'current_city' => $currentCity,
            'estimated_delivery_date' => $estimatedDate,
            'webhook_events' => $existingEvents,
        ]);

        $order = $shipment->order;
        if ($order) {
            $this->syncOrderTrackingRecords($order, $shipment);

            if ($isCashCollectedEvent) {
                $this->collectCash($order);
            }

            if ($oldStatus !== $newStatus) {
                $this->syncOrderItemStatuses($order, $newStatus);
                $this->notifyCustomerStatusChange($order, $shipment, $oldStatus, $newStatus);
            }
        }

        return [
            'processed' => true,
            'duplicate' => false,
            'shipment_id' => $shipment->id,
            'status' => $newStatus,
            'cod_collected' => $isCashCollectedEvent || (bool) $shipment->fresh()?->cod_collected_at,
        ];
    }

    /**
     * Map Bosta state codes or strings into canonical internal statuses.
     */
    public function normalizeStatus(mixed $rawState): string
    {
        if (is_numeric($rawState)) {
            return match ((int) $rawState) {
                21, 23 => BostaShipment::STATUS_PICKED_UP,
                24, 30, 40, 41 => BostaShipment::STATUS_IN_TRANSIT,
                45 => BostaShipment::STATUS_DELIVERED,
                46, 47, 60, 100 => BostaShipment::STATUS_RETURNED,
                48, 101 => BostaShipment::STATUS_CANCELLED,
                default => BostaShipment::STATUS_PENDING,
            };
        }

        $value = strtolower(trim((string) $rawState));
        $value = str_replace(['-', ' '], '_', $value);

        return match (true) {
            in_array($value, ['picked_up', 'picked_up_from_business', 'pickup_completed'], true) => BostaShipment::STATUS_PICKED_UP,
            in_array($value, ['in_transit', 'received_at_warehouse', 'in_transit_between_hubs', 'out_for_delivery', 'heading_to_customer'], true) => BostaShipment::STATUS_IN_TRANSIT,
            in_array($value, ['delivered', 'cash_collected', 'cod_collected'], true) => BostaShipment::STATUS_DELIVERED,
            in_array($value, ['returned', 'returned_to_business', 'return_to_origin', 'exception', 'damaged', 'lost'], true) => BostaShipment::STATUS_RETURNED,
            in_array($value, ['cancelled', 'canceled', 'terminated'], true) => BostaShipment::STATUS_CANCELLED,
            str_contains($value, 'deliver') => BostaShipment::STATUS_DELIVERED,
            str_contains($value, 'return') => BostaShipment::STATUS_RETURNED,
            str_contains($value, 'transit') || str_contains($value, 'out_for') => BostaShipment::STATUS_IN_TRANSIT,
            str_contains($value, 'picked') => BostaShipment::STATUS_PICKED_UP,
            str_contains($value, 'cancel') || str_contains($value, 'terminat') => BostaShipment::STATUS_CANCELLED,
            default => BostaShipment::STATUS_PENDING,
        };
    }

    /**
     * Send customer email, SMS, and FCM notifications when shipment status changes.
     */
    public function notifyCustomerStatusChange(Order $order, BostaShipment $shipment, string $oldStatus, string $newStatus): void
    {
        if ($oldStatus === $newStatus) {
            return;
        }

        $user = $order->user;
        $meta = BostaShipment::statusMeta($newStatus);
        $statusLabel = $meta['label'];
        $trackingUrl = route('shipping.bosta.track', ['trackingNumber' => $shipment->tracking_number]);

        $subject = sprintf('MUQTARIN Store: Order #%d Shipment %s (%s)', $order->id, $statusLabel, $shipment->tracking_number);
        $body = sprintf(
            '<p>Your order <strong>#%d</strong> shipment update from <strong>Bosta</strong>:</p>'
            . '<p>Status: <strong>%s</strong>%s</p>'
            . '<p>Tracking Number: <strong>%s</strong></p>'
            . '<p><a href="%s">Track Shipment</a></p>',
            $order->id,
            e($statusLabel),
            $shipment->current_city ? ' (' . e($shipment->current_city) . ')' : '',
            e($shipment->tracking_number),
            e($trackingUrl)
        );

        $email = $order->email ?: $user?->email;
        if ($email) {
            try {
                if ($this->mailService->isEmailConfigured()) {
                    $this->mailService->sendCustomMail($email, $subject, $body, '');
                }
            } catch (Throwable $e) {
                Log::warning('Bosta status email notification failed', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $mobile = $order->mobile ?: $user?->mobile;
        if ($mobile && function_exists('send_sms')) {
            try {
                $smsText = sprintf(
                    'MUQTARIN Order #%d is now %s. Tracking: %s',
                    $order->id,
                    $statusLabel,
                    $shipment->tracking_number
                );
                send_sms($mobile, $smsText, $user?->country_code ?: '+20');
            } catch (Throwable $e) {
                Log::warning('Bosta status SMS notification failed', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($order->user_id && Schema::hasTable((new UserFcm())->getTable())) {
            try {
                $tokens = UserFcm::where('user_id', $order->user_id)->pluck('fcm_id')->filter()->values()->all();
                if (!empty($tokens)) {
                    $this->fcmService->sendNotification('', array_chunk($tokens, 1000), [
                        'title' => sprintf('Order #%d %s', $order->id, $statusLabel),
                        'body' => sprintf('Bosta tracking %s is now %s.', $shipment->tracking_number, $statusLabel),
                        'type' => 'order',
                        'order_id' => (string) $order->id,
                    ]);
                }
            } catch (Throwable $e) {
                Log::warning('Bosta status FCM notification failed', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    protected function buildCreatePayload(Order $order, array $overrides = []): array
    {
        $order->loadMissing(['user', 'address', 'items']);

        $recipientName = trim((string) ($order->address?->name ?: $order->user?->username ?: 'Customer'));
        $nameParts = preg_split('/\s+/', $recipientName, 2) ?: ['Customer'];
        $firstName = $nameParts[0] ?: 'Customer';
        $lastName = $nameParts[1] ?? $firstName;

        $city = (string) ($overrides['city']
            ?? $order->address?->city
            ?? $this->extractCityFromAddress((string) $order->address)
            ?? 'Cairo');

        $isCod = strtoupper((string) $order->payment_method) === 'COD';
        $codAmount = $overrides['cod_amount']
            ?? ($isCod ? (float) ($order->total_payable > 0 ? $order->total_payable : ($order->final_total ?? 0)) : 0.0);

        return [
            'type' => (int) ($overrides['type'] ?? 10),
            'specs' => [
                'packageType' => 'Parcel',
                'size' => 'MEDIUM',
                'packageDetails' => [
                    'itemsCount' => max(1, (int) $order->items->sum('quantity')),
                    'description' => sprintf('MUQTARIN Order #%d', $order->id),
                ],
            ],
            'notes' => (string) ($overrides['notes'] ?? $order->notes ?? ''),
            'cod' => round((float) $codAmount, 2),
            'dropOffAddress' => [
                'firstLine' => (string) ($order->address?->address ?: $order->address ?: 'Cairo, Egypt'),
                'city' => $city,
                'zone' => (string) ($order->address?->area ?? ''),
                'district' => (string) ($order->address?->landmark ?? ''),
            ],
            'receiver' => [
                'firstName' => $firstName,
                'lastName' => $lastName,
                'phone' => (string) ($order->mobile ?: $order->address?->mobile ?: $order->user?->mobile ?: ''),
                'email' => (string) ($order->email ?: $order->user?->email ?: ''),
            ],
            'businessReference' => 'MUQ-' . $order->id,
            'allowToOpenPackage' => false,
        ];
    }

    protected function request(string $method, string $path, array $payload = []): Response
    {
        $cfg = $this->getConfig();
        if ($cfg['api_key'] === '') {
            throw new RuntimeException('Bosta API key is not configured.');
        }

        $url = $cfg['base_url'] . '/' . ltrim($path, '/');

        /** @var PendingRequest $http */
        $http = Http::withHeaders([
            'Authorization' => $cfg['api_key'],
            'Accept' => 'application/json',
        ])
            ->timeout($cfg['timeout'])
            ->retry(
                $cfg['retry_times'],
                fn (int $attempt): int => $cfg['retry_sleep_ms'] * (2 ** max(0, $attempt - 1)),
                fn (Throwable $exception): bool => $exception instanceof \Illuminate\Http\Client\ConnectionException
                    || ($exception instanceof \Illuminate\Http\Client\RequestException && $exception->response->serverError()),
                throw: false
            );

        $response = match (strtolower($method)) {
            'get' => $http->get($url, $payload),
            'delete' => $http->delete($url, $payload),
            'put' => $http->put($url, $payload),
            default => $http->post($url, $payload),
        };

        if ($response->failed()) {
            Log::error('Bosta API request failed', [
                'method' => strtoupper($method),
                'path' => $path,
                'status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 500),
            ]);
        }

        return $response;
    }

    protected function isCashCollectedEvent(array $payload, string $rawState): bool
    {
        $stateLower = strtolower(trim($rawState));
        $eventType = strtolower(trim((string) ($payload['type'] ?? $payload['event'] ?? '')));

        if (filter_var($payload['codCollected'] ?? $payload['isCodCollected'] ?? $payload['cashCollected'] ?? false, FILTER_VALIDATE_BOOL)) {
            return true;
        }

        return in_array($stateLower, ['cash collected', 'cash_collected', 'cod_collected', 'cod collected'], true)
            || in_array($eventType, ['cash_collected', 'cod_collected', 'cash.collected'], true);
    }

    protected function syncOrderTrackingRecords(Order $order, BostaShipment $shipment): void
    {
        if (!Schema::hasTable('order_trackings') || !Schema::hasTable('order_items')) {
            return;
        }

        $trackingUrl = route('shipping.bosta.track', ['trackingNumber' => $shipment->tracking_number]);
        $itemIds = OrderItems::where('order_id', $order->id)->pluck('id');

        foreach ($itemIds as $itemId) {
            OrderTracking::updateOrCreate(
                ['order_id' => $order->id, 'order_item_id' => $itemId],
                [
                    'courier_agency' => 'Bosta',
                    'tracking_id' => $shipment->tracking_number,
                    'url' => $trackingUrl,
                ]
            );
        }
    }

    protected function syncOrderItemStatuses(Order $order, string $bostaStatus): void
    {
        if (!Schema::hasTable('order_items')) {
            return;
        }

        $mappedItemStatus = match ($bostaStatus) {
            BostaShipment::STATUS_PICKED_UP, BostaShipment::STATUS_IN_TRANSIT => 'shipped',
            BostaShipment::STATUS_DELIVERED => 'delivered',
            BostaShipment::STATUS_RETURNED => 'returned',
            BostaShipment::STATUS_CANCELLED => 'cancelled',
            default => null,
        };

        if ($mappedItemStatus === null) {
            return;
        }

        OrderItems::where('order_id', $order->id)
            ->whereNotIn('active_status', ['delivered', 'cancelled', 'returned'])
            ->get()
            ->each(function (OrderItems $item) use ($mappedItemStatus) {
                $history = json_decode((string) $item->status, true);
                if (!is_array($history)) {
                    $history = [];
                }
                $history[] = [$mappedItemStatus, date('d-m-Y h:i:sa')];
                $item->update([
                    'active_status' => $mappedItemStatus,
                    'status' => json_encode($history),
                ]);
            });
    }

    protected function mergeEvents(array $existing, array $incoming): array
    {
        $seen = [];
        foreach ($existing as $evt) {
            $key = ($evt['raw_state'] ?? '') . '|' . ($evt['timestamp'] ?? '');
            $seen[$key] = true;
        }

        foreach ($incoming as $evt) {
            $key = ($evt['raw_state'] ?? '') . '|' . ($evt['timestamp'] ?? '');
            if (!isset($seen[$key])) {
                $evt['event_key'] = $evt['event_key'] ?? hash('sha256', $key);
                $existing[] = $evt;
                $seen[$key] = true;
            }
        }

        return $existing;
    }

    protected function extractCityFromAddress(string $address): ?string
    {
        foreach (['Cairo', 'Giza', 'Alexandria', 'Mansoura', 'Tanta', 'Asyut', 'Suez', 'Ismailia', 'Luxor', 'Aswan'] as $city) {
            if (stripos($address, $city) !== false) {
                return $city;
            }
        }
        return null;
    }

    protected function parseDate(mixed $value): ?string
    {
        if (empty($value)) {
            return null;
        }
        try {
            return Carbon::parse((string) $value)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }
}

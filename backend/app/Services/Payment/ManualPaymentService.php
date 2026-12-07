<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\PaymentMethod;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ManualPaymentService
{
    public function activeMethods(?string $locale = null): Collection
    {
        return PaymentMethod::query()
            ->active()
            ->ordered()
            ->get()
            ->map(fn (PaymentMethod $method) => $method->toCheckoutArray($locale));
    }

    public function parseMethodId(?string $paymentMethodCode): ?int
    {
        if (!$paymentMethodCode) {
            return null;
        }

        if (preg_match('/^manual_(\d+)$/', trim($paymentMethodCode), $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    public function validateSubmission(
        PaymentMethod $method,
        ?string $referenceNumber,
        ?UploadedFile $receiptFile
    ): void {
        if (!$method->is_active) {
            throw ValidationException::withMessages([
                'payment_method' => [__('Selected manual payment method is inactive.')],
            ]);
        }

        $errors = [];

        if ($method->requires_reference_number && trim((string) $referenceNumber) === '') {
            $errors['payment_reference_number'] = [__('Transaction reference number is required for this payment method.')];
        }

        if ($method->requires_receipt_upload && !$receiptFile instanceof UploadedFile) {
            $errors['payment_receipt'] = [__('Payment receipt upload is required for this payment method.')];
        }

        if ($receiptFile instanceof UploadedFile) {
            $allowed = config('payments.manual.allowed_receipt_mimes', ['jpg', 'jpeg', 'png', 'webp', 'pdf']);
            $maxKb = (int) config('payments.manual.max_receipt_kb', 5120);
            $ext = strtolower($receiptFile->getClientOriginalExtension() ?: $receiptFile->extension() ?: '');
            $sizeKb = (int) ceil(($receiptFile->getSize() ?? 0) / 1024);

            if (!in_array($ext, $allowed, true)) {
                $errors['payment_receipt'] = [__('Invalid receipt file type. Allowed: :types.', ['types' => implode(', ', $allowed)])];
            } elseif ($sizeKb > $maxKb) {
                $errors['payment_receipt'] = [__('Receipt file exceeds maximum allowed size of :kb KB.', ['kb' => $maxKb])];
            }
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }
    }

    public function storeReceipt(UploadedFile $file, int $userId): string
    {
        $disk = config('payments.manual.icon_disk', 'public');
        $dir = trim((string) config('payments.manual.receipt_directory', 'payment_methods/receipts'), '/');
        return $file->store($dir . '/' . $userId, $disk);
    }

    public function storeAdminImage(UploadedFile $file, string $type = 'icon'): string
    {
        $disk = config('payments.manual.icon_disk', 'public');
        $dir = $type === 'qr'
            ? config('payments.manual.qr_directory', 'payment_methods/qr_codes')
            : config('payments.manual.icon_directory', 'payment_methods/icons');

        return $file->store(trim((string) $dir, '/'), $disk);
    }

    public function deleteStoredFile(?string $path): void
    {
        if (empty($path) || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        $disk = config('payments.manual.icon_disk', 'public');
        if (Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }

    public function attachToOrder(
        Order $order,
        PaymentMethod $method,
        ?string $referenceNumber = null,
        ?UploadedFile $receiptFile = null
    ): Order {
        $this->validateSubmission($method, $referenceNumber, $receiptFile);

        $receiptPath = $order->payment_receipt_path;
        if ($receiptFile instanceof UploadedFile) {
            $receiptPath = $this->storeReceipt($receiptFile, (int) $order->user_id);
        }

        $order->update([
            'manual_payment_method_id' => $method->id,
            'payment_reference_number' => $referenceNumber !== null ? trim($referenceNumber) : $order->payment_reference_number,
            'payment_receipt_path' => $receiptPath,
        ]);

        return $order;
    }
}

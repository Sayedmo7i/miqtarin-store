<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Payment\TamaraPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TamaraController extends Controller
{
    public function __construct(
        protected TamaraPaymentService $tamaraService
    ) {
    }

    public function initiate(Request $request)
    {
        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        $order = Order::findOrFail((int) $validated['order_id']);
        $user = Auth::user();

        if (!$user || (int) $order->user_id !== (int) $user->id) {
            return response()->json([
                'error' => true,
                'message' => __('Unauthorized order access.'),
            ], 403);
        }

        if (!$this->tamaraService->isEnabled()) {
            return response()->json([
                'error' => true,
                'message' => __('Tamara payment gateway is currently disabled.'),
            ], 422);
        }

        $chargeAmount = isset($validated['amount']) ? (float) $validated['amount'] : null;
        $session = $this->tamaraService->initiate($order, $chargeAmount);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'error' => false,
                'message' => __('Tamara checkout session created.'),
                'data' => $session->toArray(),
            ]);
        }

        return redirect()->away($session->checkoutUrl);
    }

    public function webhook(Request $request)
    {
        $rawPayload = $request->getContent();
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = $request->all();
        }

        $signature = $request->header('X-Tamara-Signature')
            ?? $request->header('X-Signature');

        $token = $request->header('Authorization')
            ?? $request->query('tamaraToken');

        $result = $this->tamaraService->handleWebhook($payload, $rawPayload, $signature, $token);

        return response()->json([
            'error' => !$result['verified'],
            'duplicate' => $result['duplicate'],
            'message' => $result['message'],
        ], $result['status']);
    }

    public function success(Request $request)
    {
        $orderId = (int) $request->query('order_id', 0);
        $tamaraOrderId = (string) ($request->query('orderId') ?: $request->query('tamara_order_id') ?: '');

        if ($tamaraOrderId === '' && $orderId > 0) {
            $order = Order::find($orderId);
            $tamaraOrderId = (string) ($order?->gateway_payment_id ?? '');
        }

        $verified = $tamaraOrderId !== '' && $this->tamaraService->verify($tamaraOrderId);

        if ($request->expectsJson()) {
            return response()->json([
                'error' => !$verified,
                'verified' => $verified,
                'order_id' => $orderId,
            ], $verified ? 200 : 422);
        }

        if ($verified) {
            return redirect(url('payments?response=order_success&id=' . $orderId));
        }

        return redirect(url('payments?response=order_failed&id=' . $orderId));
    }

    public function cancel(Request $request)
    {
        $orderId = (int) $request->query('order_id', 0);

        if ($request->expectsJson()) {
            return response()->json([
                'error' => true,
                'status' => 'cancelled',
                'order_id' => $orderId,
            ], 200);
        }

        return redirect(url('payments?response=order_cancelled&id=' . $orderId));
    }

    public function failure(Request $request)
    {
        $orderId = (int) $request->query('order_id', 0);

        if ($request->expectsJson()) {
            return response()->json([
                'error' => true,
                'status' => 'failed',
                'order_id' => $orderId,
            ], 200);
        }

        return redirect(url('payments?response=order_failed&id=' . $orderId));
    }
}

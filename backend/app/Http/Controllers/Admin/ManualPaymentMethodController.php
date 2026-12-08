<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Services\Payment\ManualPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ManualPaymentMethodController extends Controller
{
    public function __construct(
        protected ManualPaymentService $manualPaymentService
    ) {
    }

    public function index()
    {
        $methods = PaymentMethod::query()->ordered()->get();

        return view('admin.pages.payment.manual_methods.index', compact('methods'));
    }

    public function create()
    {
        return view('admin.pages.payment.manual_methods.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);

        $iconPath = null;
        if ($request->hasFile('icon')) {
            $iconPath = $this->manualPaymentService->storeAdminImage($request->file('icon'), 'icon');
        }

        $qrPath = null;
        if ($request->hasFile('qr_code_image')) {
            $qrPath = $this->manualPaymentService->storeAdminImage($request->file('qr_code_image'), 'qr');
        }

        $nextOrder = ((int) PaymentMethod::max('sort_order')) + 1;

        $method = PaymentMethod::create([
            'name_ar' => $validated['name_ar'],
            'name_en' => $validated['name_en'],
            'description_ar' => $validated['description_ar'] ?? null,
            'description_en' => $validated['description_en'] ?? null,
            'type' => $validated['type'],
            'icon' => $iconPath,
            'is_active' => $request->boolean('is_active', true),
            'instructions_ar' => $validated['instructions_ar'] ?? null,
            'instructions_en' => $validated['instructions_en'] ?? null,
            'qr_code_image' => $qrPath,
            'requires_reference_number' => $request->boolean('requires_reference_number'),
            'requires_receipt_upload' => $request->boolean('requires_receipt_upload'),
            'sort_order' => (int) ($validated['sort_order'] ?? $nextOrder),
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'error' => false,
                'message' => __('Manual payment method created successfully.'),
                'location' => route('admin.manual_payment_methods.index'),
                'data' => $method->toCheckoutArray(),
            ]);
        }

        return redirect()
            ->route('admin.manual_payment_methods.index')
            ->with('success', __('Manual payment method created successfully.'));
    }

    public function edit(PaymentMethod $paymentMethod)
    {
        return view('admin.pages.payment.manual_methods.edit', compact('paymentMethod'));
    }

    public function update(Request $request, PaymentMethod $paymentMethod)
    {
        $validated = $this->validatePayload($request);

        $iconPath = $paymentMethod->icon;
        if ($request->boolean('remove_icon')) {
            $this->manualPaymentService->deleteStoredFile($iconPath);
            $iconPath = null;
        }
        if ($request->hasFile('icon')) {
            $this->manualPaymentService->deleteStoredFile($iconPath);
            $iconPath = $this->manualPaymentService->storeAdminImage($request->file('icon'), 'icon');
        }

        $qrPath = $paymentMethod->qr_code_image;
        if ($request->boolean('remove_qr_code')) {
            $this->manualPaymentService->deleteStoredFile($qrPath);
            $qrPath = null;
        }
        if ($request->hasFile('qr_code_image')) {
            $this->manualPaymentService->deleteStoredFile($qrPath);
            $qrPath = $this->manualPaymentService->storeAdminImage($request->file('qr_code_image'), 'qr');
        }

        $paymentMethod->update([
            'name_ar' => $validated['name_ar'],
            'name_en' => $validated['name_en'],
            'description_ar' => $validated['description_ar'] ?? null,
            'description_en' => $validated['description_en'] ?? null,
            'type' => $validated['type'],
            'icon' => $iconPath,
            'is_active' => $request->boolean('is_active'),
            'instructions_ar' => $validated['instructions_ar'] ?? null,
            'instructions_en' => $validated['instructions_en'] ?? null,
            'qr_code_image' => $qrPath,
            'requires_reference_number' => $request->boolean('requires_reference_number'),
            'requires_receipt_upload' => $request->boolean('requires_receipt_upload'),
            'sort_order' => (int) ($validated['sort_order'] ?? $paymentMethod->sort_order),
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'error' => false,
                'message' => __('Manual payment method updated successfully.'),
                'location' => route('admin.manual_payment_methods.index'),
                'data' => $paymentMethod->fresh()->toCheckoutArray(),
            ]);
        }

        return redirect()
            ->route('admin.manual_payment_methods.index')
            ->with('success', __('Manual payment method updated successfully.'));
    }

    public function destroy(Request $request, PaymentMethod $paymentMethod)
    {
        $this->manualPaymentService->deleteStoredFile($paymentMethod->icon);
        $this->manualPaymentService->deleteStoredFile($paymentMethod->qr_code_image);
        $paymentMethod->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'error' => false,
                'message' => __('Manual payment method deleted successfully.'),
            ]);
        }

        return redirect()
            ->route('admin.manual_payment_methods.index')
            ->with('success', __('Manual payment method deleted successfully.'));
    }

    public function toggle(PaymentMethod $paymentMethod)
    {
        $paymentMethod->update(['is_active' => !$paymentMethod->is_active]);

        return response()->json([
            'error' => false,
            'is_active' => (bool) $paymentMethod->is_active,
            'message' => __('Status updated successfully.'),
        ]);
    }

    public function reorder(Request $request)
    {
        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'integer', 'exists:payment_methods,id'],
        ]);

        DB::transaction(function () use ($validated) {
            foreach (array_values($validated['order']) as $index => $id) {
                PaymentMethod::where('id', $id)->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json([
            'error' => false,
            'message' => __('Payment methods order updated.'),
        ]);
    }

    protected function validatePayload(Request $request): array
    {
        $allowedMimes = implode(',', config('payments.manual.allowed_image_mimes', ['jpg', 'jpeg', 'png', 'webp', 'svg']));
        $maxKb = (int) config('payments.manual.max_image_kb', 2048);

        return $request->validate([
            'name_ar' => ['required', 'string', 'max:191'],
            'name_en' => ['required', 'string', 'max:191'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', 'in:manual,offline'],
            'instructions_ar' => ['nullable', 'string', 'max:4000'],
            'instructions_en' => ['nullable', 'string', 'max:4000'],
            'icon' => ['nullable', 'file', 'mimes:' . $allowedMimes, 'max:' . $maxKb],
            'qr_code_image' => ['nullable', 'file', 'mimes:' . $allowedMimes, 'max:' . $maxKb],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
    }
}

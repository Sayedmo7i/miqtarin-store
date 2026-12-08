<div class="row g-4">
    <div class="col-md-6">
        <label class="form-label" for="name_ar">{{ labels('admin_labels.name_ar', 'Name (Arabic)') }} <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="name_ar" name="name_ar" dir="rtl"
            value="{{ old('name_ar', $paymentMethod?->name_ar) }}"
            placeholder="مثال: فودافون كاش / إنستاباي" required />
    </div>
    <div class="col-md-6">
        <label class="form-label" for="name_en">{{ labels('admin_labels.name_en', 'Name (English)') }} <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="name_en" name="name_en" dir="ltr"
            value="{{ old('name_en', $paymentMethod?->name_en) }}"
            placeholder="e.g. Vodafone Cash / InstaPay" required />
    </div>

    <div class="col-md-6">
        <label class="form-label" for="description_ar">{{ labels('admin_labels.description_ar', 'Short Description (Arabic)') }}</label>
        <textarea class="form-control" id="description_ar" name="description_ar" rows="2" dir="rtl">{{ old('description_ar', $paymentMethod?->description_ar) }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="description_en">{{ labels('admin_labels.description_en', 'Short Description (English)') }}</label>
        <textarea class="form-control" id="description_en" name="description_en" rows="2" dir="ltr">{{ old('description_en', $paymentMethod?->description_en) }}</textarea>
    </div>

    <div class="col-md-4">
        <label class="form-label" for="type">{{ labels('admin_labels.type', 'Type') }} <span class="text-danger">*</span></label>
        <select class="form-select" id="type" name="type">
            <option value="manual" {{ old('type', $paymentMethod?->type ?? 'manual') === 'manual' ? 'selected' : '' }}>
                {{ labels('admin_labels.manual', 'Manual (Wallet / Transfer)') }}
            </option>
            <option value="offline" {{ old('type', $paymentMethod?->type) === 'offline' ? 'selected' : '' }}>
                {{ labels('admin_labels.offline', 'Offline (In-Person / Branch)') }}
            </option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="sort_order">{{ labels('admin_labels.sort_order', 'Display Order') }}</label>
        <input type="number" min="0" class="form-control" id="sort_order" name="sort_order"
            value="{{ old('sort_order', $paymentMethod?->sort_order ?? 0) }}" />
    </div>
    <div class="col-md-4 d-flex align-items-end">
        <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                {{ old('is_active', $paymentMethod ? (int) $paymentMethod->is_active : 1) ? 'checked' : '' }} />
            <label class="form-check-label" for="is_active">{{ labels('admin_labels.is_active', 'Active at Checkout') }}</label>
        </div>
    </div>

    <div class="col-md-6">
        <label class="form-label" for="instructions_ar">{{ labels('admin_labels.instructions_ar', 'Payment Instructions (Arabic)') }}</label>
        <textarea class="form-control" id="instructions_ar" name="instructions_ar" rows="4" dir="rtl"
            placeholder="أدخل رقم المحفظة أو الحساب البنكي وخطوات التحويل">{{ old('instructions_ar', $paymentMethod?->instructions_ar) }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="instructions_en">{{ labels('admin_labels.instructions_en', 'Payment Instructions (English)') }}</label>
        <textarea class="form-control" id="instructions_en" name="instructions_en" rows="4" dir="ltr"
            placeholder="Enter wallet number / IBAN and transfer steps">{{ old('instructions_en', $paymentMethod?->instructions_en) }}</textarea>
    </div>

    <div class="col-md-6">
        <label class="form-label" for="icon">{{ labels('admin_labels.icon', 'Method Icon / Logo') }}</label>
        <input type="file" class="form-control" id="icon" name="icon" accept=".jpg,.jpeg,.png,.webp,.svg" />
        @if ($paymentMethod?->icon_url)
            <div class="mt-2 d-flex align-items-center gap-3">
                <img src="{{ $paymentMethod->icon_url }}" alt="Icon" style="width:48px;height:48px;object-fit:contain;border-radius:8px;border:1px solid #E2E8F0;" />
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remove_icon" name="remove_icon" value="1">
                    <label class="form-check-label small" for="remove_icon">{{ labels('admin_labels.remove_icon', 'Remove icon') }}</label>
                </div>
            </div>
        @endif
    </div>

    <div class="col-md-6">
        <label class="form-label" for="qr_code_image">{{ labels('admin_labels.qr_code_image', 'QR Code Image (InstaPay / Wallet QR)') }}</label>
        <input type="file" class="form-control" id="qr_code_image" name="qr_code_image" accept=".jpg,.jpeg,.png,.webp,.svg" />
        @if ($paymentMethod?->qr_code_url)
            <div class="mt-2 d-flex align-items-center gap-3">
                <img src="{{ $paymentMethod->qr_code_url }}" alt="QR Code" style="width:72px;height:72px;object-fit:contain;border-radius:8px;border:1px solid #E2E8F0;" />
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remove_qr_code" name="remove_qr_code" value="1">
                    <label class="form-check-label small" for="remove_qr_code">{{ labels('admin_labels.remove_qr_code', 'Remove QR code') }}</label>
                </div>
            </div>
        @endif
    </div>

    <div class="col-md-6">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="requires_reference_number" name="requires_reference_number" value="1"
                {{ old('requires_reference_number', $paymentMethod?->requires_reference_number) ? 'checked' : '' }} />
            <label class="form-check-label" for="requires_reference_number">
                {{ labels('admin_labels.requires_reference_number', 'Require Transaction Reference Number at Checkout') }}
            </label>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="requires_receipt_upload" name="requires_receipt_upload" value="1"
                {{ old('requires_receipt_upload', $paymentMethod?->requires_receipt_upload) ? 'checked' : '' }} />
            <label class="form-check-label" for="requires_receipt_upload">
                {{ labels('admin_labels.requires_receipt_upload', 'Require Payment Receipt / Screenshot Upload') }}
            </label>
        </div>
    </div>

    <div class="col-12 d-flex justify-content-end gap-2 mt-4">
        <a href="{{ route('admin.manual_payment_methods.index') }}" class="btn btn-outline-secondary" style="min-height:44px;border-radius:8px;">
            {{ labels('admin_labels.cancel', 'Cancel') }}
        </a>
        <button type="submit" class="btn text-white" style="background-color:#0F4C3A;border-color:#0F4C3A;min-height:44px;border-radius:8px;">
            {{ labels('admin_labels.save', 'Save Payment Method') }}
        </button>
    </div>
</div>

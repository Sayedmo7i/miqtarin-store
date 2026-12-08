@extends('admin/layout')
@section('title')
    {{ labels('admin_labels.shipping_methods', 'Shipping Methods') }}
@endsection
@section('content')
    @php
        $user = auth()->user();
        $role = auth()->user()->role->name;
        $bostaConfig = $bostaSettings ?? [];
        $flextockConfig = $flextockSettings ?? [];
        $enabledSellersCsv = implode(',', (array) ($flextockConfig['enabled_sellers'] ?? []));
    @endphp
    <x-admin.breadcrumb :title="labels('admin_labels.shipping_methods', 'Shipping Methods')" :subtitle="labels(
        'admin_labels.optimize_and_manage_your_shipping_channels_with_ease',
        'Optimize and Manage Your Shipping Channels with Ease',
    )" :breadcrumbs="[
        ['label' => labels('admin_labels.settings', 'Settings'), 'url' => route('settings.index')],
        ['label' => labels('admin_labels.shipping_methods', 'Shipping Methods')],
    ]" />

    <ul class="nav nav-tabs mb-4" id="shippingProviderTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="general-shipping-tab" data-bs-toggle="tab"
                data-bs-target="#general-shipping-pane" type="button" role="tab"
                aria-controls="general-shipping-pane" aria-selected="true">
                <i class="bx bx-cog me-1"></i> {{ labels('admin_labels.shipping_methods', 'Shipping Methods') }}
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="bosta-shipping-tab" data-bs-toggle="tab"
                data-bs-target="#bosta-shipping-pane" type="button" role="tab"
                aria-controls="bosta-shipping-pane" aria-selected="false">
                <i class="bx bxs-truck me-1"></i> {{ labels('admin_labels.bosta_shipping', 'Bosta (Egypt)') }}
                @if (!empty($bostaConfig['enabled']))
                    <span class="badge bg-success ms-1">ON</span>
                @endif
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="flextock-fulfillment-tab" data-bs-toggle="tab"
                data-bs-target="#flextock-fulfillment-pane" type="button" role="tab"
                aria-controls="flextock-fulfillment-pane" aria-selected="false">
                <i class="bx bx-package me-1"></i> {{ labels('admin_labels.flextock_fulfillment', 'Flextock Fulfillment') }}
                @if (!empty($flextockConfig['enabled']))
                    <span class="badge bg-success ms-1">ON</span>
                @endif
            </button>
        </li>
    </ul>

    <div class="tab-content" id="shippingProviderTabsContent">
        {{-- Tab 1: Local Shipping & Shiprocket (existing .submit_form behavior preserved) --}}
        <div class="tab-pane fade show active" id="general-shipping-pane" role="tabpanel"
            aria-labelledby="general-shipping-tab" tabindex="0">
            <div class="row">
                <div class="col-md-7">
                    <div class="card">
                        <form id="" action="{{ route('shipping_settings.store') }}" class="submit_form"
                            enctype="multipart/form-data" method="POST">
                            @csrf
                            <div class="card-body">
                                <h5 class="mb-3">
                                    {{ labels('admin_labels.shipping_methods', 'Shipping Methods') }}
                                </h5>

                                <!-- Guide Section -->
                                <div class="alert alert-info mb-4" role="alert">
                                    <h6 class="alert-heading"><i class="bx bx-info-circle"></i> {{ labels('admin_labels.how_shipping_methods_work', 'How Shipping Methods Work') }}</h6>
                                    <ul class="mb-2 ps-3">
                                        <li><strong>{{ labels('admin_labels.local_shipping', 'Local Shipping') }}:</strong> {{ labels('admin_labels.use_your_own_delivery_team', 'Use your own delivery team to fulfill orders') }}</li>
                                        @if (config('features.show_india_shipping', false))
                                            <li><strong>{{ labels('admin_labels.standard_shipping_shiprocket', 'Standard Shipping (Shiprocket)') }}:</strong> {{ labels('admin_labels.use_shiprocket_courier_partners', 'Use Shiprocket\'s courier partners for delivery') }}</li>
                                        @endif
                                        <li><strong>{{ labels('admin_labels.important', 'Important') }}:</strong> {{ labels('admin_labels.only_one_shipping_method', 'You can only enable ONE shipping method at a time') }}</li>
                                    </ul>
                                    <hr>
                                    <p class="mb-0"><small><i class="bx bx-bulb"></i> <strong>{{ labels('admin_labels.tip', 'Tip') }}:</strong> {{ labels('admin_labels.toggle_shipping_method_tip', 'When you toggle one method ON, the other will automatically turn OFF.') }}</small></p>
                                </div>

                                @if (config('features.show_india_shipping', false))
                                <!-- Shiprocket Setup Guide (Initially Hidden) -->
                                <div id="shiprocket_setup_guide" class="alert alert-warning mb-4 d-none" role="alert">
                                    <h6 class="alert-heading"><i class="bx bx-rocket"></i> {{ labels('admin_labels.shiprocket_setup_steps', 'Shiprocket Setup Steps') }}</h6>

                                    <!-- Currency Restriction Notice -->
                                    <div class="alert alert-danger mb-3" role="alert">
                                        <strong><i class="bx bx-error-circle"></i> {{ labels('admin_labels.important_currency_restriction', 'Important Currency Restriction') }}:</strong>
                                        <p class="mb-0">{{ labels('admin_labels.shiprocket_currency_restriction_desc', 'Shiprocket only works in India and supports INR (₹) currency only. When Shiprocket is enabled, the system will automatically:') }}</p>
                                        <ul class="mb-0 mt-2">
                                            <li>{{ labels('admin_labels.force_prices_inr', 'Force all prices to display in INR') }}</li>
                                            <li>{{ labels('admin_labels.disable_currency_conversion', 'Disable currency conversion') }}</li>
                                            <li>{{ labels('admin_labels.hide_currency_selector', 'Hide currency selector from frontend') }}</li>
                                        </ul>
                                    </div>

                                    <ol class="mb-2 ps-3">
                                        <li>{{ labels('admin_labels.create_account_at', 'Create account at') }} <a href="https://www.shiprocket.in/" target="_blank"
                                                class="alert-link">Shiprocket.in</a></li>
                                        <li>{{ labels('admin_labels.get_api_credentials_from', 'Get your API credentials from') }} <a href="https://app.shiprocket.in/api-user"
                                                target="_blank" class="alert-link">Shiprocket Dashboard</a></li>
                                        <li>{{ labels('admin_labels.enter_email_password_below', 'Enter your Email and Password below') }}</li>
                                        <li>{{ labels('admin_labels.add_pickup_locations', 'Add pickup locations in Shiprocket Dashboard') }}</li>
                                        <li>{{ labels('admin_labels.verify_pickup_locations', 'Verify pickup locations (required for AWB generation)') }}</li>
                                        <li>{{ labels('admin_labels.configure_products_weight_dimensions', 'Configure products with weight and dimensions') }}</li>
                                    </ol>
                                    <p class="mb-0"><small><i class="bx bx-error-circle"></i> <strong>{{ labels('admin_labels.note', 'Note') }}:</strong> {{ labels('admin_labels.webhook_token_optional', 'Webhook Token is optional and can be added later.') }}</small></p>
                                </div>
                                @endif
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="form-group">
                                                <label class="mb-3"
                                                    for="local_shipping_method">{{ labels('admin_labels.enable_local_shipping', 'Enable Local Shipping') }}
                                                    <small>({{ labels('admin_labels.use_local_delivery_boy', 'Use Local Delivery Boy For Shipping') }})</small></label>
                                            </div>
                                            <div class="form-group card-body d-flex justify-content-end">
                                                <a class="toggle form-switch me-1 mb-1" title="{{ labels('admin_labels.title_deactivate', 'Deactivate') }}"
                                                    href="javascript:void(0)">
                                                    <input type="checkbox" class="form-check-input shipping-method-toggle"
                                                        role="switch" name="local_shipping_method" id="local_shipping_method"
                                                        <?= @$settings['local_shipping_method'] == '1' ? 'checked' : '' ?>>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                @if (config('features.show_india_shipping', false))
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <label class="mb-3"
                                                for="shiprocket_shipping_method">{{ labels('admin_labels.standard_delivery_method', 'Standard Delivery Method') }}
                                                (Shiprocket)
                                                <small><a href="https://app.shiprocket.in/api-user" target="_blank">{{ labels('admin_labels.click_here', 'Click here') }}</a> {{ labels('admin_labels.to_get_credentials', 'to get credentials') }}. <a href="https://www.shiprocket.in/"
                                                        target="_blank">{{ labels('admin_labels.what_is_shiprocket', 'What is shiprocket?') }}</a></small></label>
                                            <br>
                                            <div class="card-body d-flex justify-content-end">
                                                <a class="toggle form-switch me-1 mb-1" title="{{ labels('admin_labels.title_deactivate', 'Deactivate') }}"
                                                    href="javascript:void(0)">
                                                    <input type="checkbox" class="form-check-input shipping-method-toggle"
                                                        role="switch" name="shiprocket_shipping_method"
                                                        id="shiprocket_shipping_method"
                                                        <?= @$settings['shiprocket_shipping_method'] == '1' ? 'checked' : '' ?>>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div id="shiprocket_credentials_section"
                                    class="<?= @$settings['shiprocket_shipping_method'] == '1' ? '' : 'd-none' ?>">
                                    <div class="row">
                                        <div class="form-group">
                                            <label class="mb-3" for="email">{{ labels('admin_labels.email', 'Email') }}<span
                                                    class="text-asterisks text-sm">*</span></label>
                                            <input type="email" class="form-control" name="email" id="email"
                                                value="<?= isKeySetAndNotEmpty($settings, 'email') ? $settings['email'] : '' ?>"
                                                placeholder="{{ labels('admin_labels.shiprocket_account_email', 'Shiprocket account email') }}" />
                                        </div>
                                        <div class="form-group">
                                            <label class="mb-3"
                                                for="password">{{ labels('admin_labels.password', 'Password') }}<span
                                                    class="text-asterisks text-sm">*</span></label>
                                            <input type="password" class="form-control" name="password" id="password"
                                                value="<?= isKeySetAndNotEmpty($settings, 'password') ? $settings['password'] : '' ?>"
                                                placeholder="{{ labels('admin_labels.shiprocket_account_password', 'Shiprocket account Password') }}" />
                                        </div>
                                        <div class="form-group">
                                            <label class="mb-3"
                                                for="webhook_url">{{ labels('admin_labels.webhook_url', 'Webhook URL') }}</label>
                                            <input type="text" class="form-control" name="webhook_url" id="webhook_url"
                                                value="<?= url('admin/webhook/spr_webhook') ?>" disabled />
                                        </div>
                                        <div class="form-group">
                                            <label class="mb-3"
                                                for="webhook_token">{{ labels('admin_labels.shiprocket_webhook_token', 'Shiprocket Webhook Token') }}</label>
                                            <input type="text" class="form-control" name="webhook_token" id="webhook_token"
                                                value="<?= isKeySetAndNotEmpty($settings, 'webhook_token') ? $settings['webhook_token'] : '' ?>" />
                                        </div>
                                    </div>
                                </div>
                                @endif
                                <div class="d-flex justify-content-end">
                                    <button type="reset"
                                        class="btn mx-2 reset_button">{{ labels('admin_labels.reset', 'Reset') }}</button>
                                    <button type="submit"
                                        class="btn btn-primary submit_button">{{ labels('admin_labels.update_settings', 'Update Settings') }}</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tab 2: Bosta (Egypt) Credentials --}}
        <div class="tab-pane fade" id="bosta-shipping-pane" role="tabpanel"
            aria-labelledby="bosta-shipping-tab" tabindex="0">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <form action="{{ route('admin.shipping.bosta.settings') }}" method="POST"
                            class="provider-ajax-form" id="bostaSettingsForm">
                            @csrf
                            <div class="card-body">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div>
                                        <h5 class="mb-1">{{ labels('admin_labels.bosta_credentials', 'Bosta Credentials') }}</h5>
                                        <p class="text-muted small mb-0">
                                            {{ labels('admin_labels.bosta_shipping', 'Bosta (Egypt)') }} — COD, Waybill PDF, Egypt Cities & Real-time Webhooks
                                        </p>
                                    </div>
                                    <a href="{{ route('admin.shipping.bosta.index') }}" class="btn btn-outline-primary btn-sm">
                                        <i class="bx bxs-truck me-1"></i> {{ labels('admin_labels.bosta_shipments', 'Bosta Shipments') }}
                                    </a>
                                </div>

                                <div class="form-check form-switch mb-4">
                                    <input type="hidden" name="enabled" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="bosta_enabled"
                                        name="enabled" value="1" {{ !empty($bostaConfig['enabled']) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="bosta_enabled">
                                        {{ labels('admin_labels.bosta_enabled', 'Enable Bosta Shipping (Egypt)') }}
                                    </label>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="bosta_api_key" class="form-label">{{ labels('admin_labels.bosta_api_key', 'Bosta API Key') }}</label>
                                        <input type="password" class="form-control" id="bosta_api_key" name="api_key"
                                            value="{{ $bostaConfig['api_key'] ?? '' }}" autocomplete="off"
                                            placeholder="Enter Bosta Authorization API key">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="bosta_account_id" class="form-label">{{ labels('admin_labels.bosta_account_id', 'Bosta Account / Business ID') }}</label>
                                        <input type="text" class="form-control" id="bosta_account_id" name="account_id"
                                            value="{{ $bostaConfig['account_id'] ?? '' }}"
                                            placeholder="e.g. 60e4482c7cb7d4bc4849c4d5">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="bosta_environment" class="form-label">{{ labels('admin_labels.bosta_environment', 'Environment') }}</label>
                                        <select class="form-select" id="bosta_environment" name="environment">
                                            <option value="staging" {{ ($bostaConfig['environment'] ?? 'staging') === 'staging' ? 'selected' : '' }}>Staging (stg-app.bosta.co)</option>
                                            <option value="production" {{ ($bostaConfig['environment'] ?? '') === 'production' ? 'selected' : '' }}>Production (app.bosta.co)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="bosta_default_pickup_city" class="form-label">{{ labels('admin_labels.bosta_default_pickup_city', 'Default Pickup City') }}</label>
                                        <input type="text" class="form-control" id="bosta_default_pickup_city" name="default_pickup_city"
                                            value="{{ $bostaConfig['default_pickup_city'] ?? 'Cairo' }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="bosta_country_id" class="form-label">{{ labels('admin_labels.bosta_country_id', 'Egypt Country ID') }}</label>
                                        <input type="text" class="form-control" id="bosta_country_id" name="country_id"
                                            value="{{ $bostaConfig['country_id'] ?? '60e4482c7cb7d4bc4849c4d5' }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="bosta_webhook_secret" class="form-label">{{ labels('admin_labels.bosta_webhook_secret', 'Webhook Secret (HMAC-SHA256)') }}</label>
                                        <input type="password" class="form-control" id="bosta_webhook_secret" name="webhook_secret"
                                            value="{{ $bostaConfig['webhook_secret'] ?? '' }}" autocomplete="off"
                                            placeholder="HMAC-SHA256 verification secret">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="bosta_webhook_url" class="form-label">{{ labels('admin_labels.bosta_webhook_url', 'Bosta Webhook Callback URL') }}</label>
                                        <input type="text" class="form-control" id="bosta_webhook_url"
                                            value="{{ route('shipping.bosta.webhook') }}" readonly>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end mt-4">
                                    <button type="submit" class="btn btn-primary bosta-action-btn">
                                        {{ labels('admin_labels.update_settings', 'Update Settings') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tab 3: Flextock Fulfillment Credentials --}}
        <div class="tab-pane fade" id="flextock-fulfillment-pane" role="tabpanel"
            aria-labelledby="flextock-fulfillment-tab" tabindex="0">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <form action="{{ route('admin.fulfillment.flextock.settings') }}" method="POST"
                            class="provider-ajax-form" id="flextockSettingsForm">
                            @csrf
                            <div class="card-body">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div>
                                        <h5 class="mb-1">{{ labels('admin_labels.flextock_credentials', 'Flextock Credentials') }}</h5>
                                        <p class="text-muted small mb-0">
                                            Warehouse Pick/Pack/Ship automation with auto Bosta waybill generation
                                        </p>
                                    </div>
                                    <a href="{{ route('admin.fulfillment.flextock.index') }}" class="btn btn-outline-primary btn-sm">
                                        <i class="bx bx-package me-1"></i> {{ labels('admin_labels.flextock_dashboard', 'Flextock Fulfillment & Inventory') }}
                                    </a>
                                </div>

                                <div class="d-flex flex-wrap gap-4 mb-4">
                                    <div class="form-check form-switch">
                                        <input type="hidden" name="enabled" value="0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="flextock_enabled"
                                            name="enabled" value="1" {{ !empty($flextockConfig['enabled']) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="flextock_enabled">
                                            {{ labels('admin_labels.flextock_enabled', 'Enable Flextock Fulfillment') }}
                                        </label>
                                    </div>

                                    <div class="form-check form-switch">
                                        <input type="hidden" name="auto_create_bosta_waybill" value="0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="flextock_auto_waybill"
                                            name="auto_create_bosta_waybill" value="1"
                                            {{ !empty($flextockConfig['auto_create_bosta_waybill']) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="flextock_auto_waybill">
                                            {{ labels('admin_labels.flextock_auto_create_bosta_waybill', 'Auto-create Bosta waybill when Flextock ships') }}
                                        </label>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="flextock_api_key" class="form-label">{{ labels('admin_labels.flextock_api_key', 'Flextock API Key') }}</label>
                                        <input type="password" class="form-control" id="flextock_api_key" name="api_key"
                                            value="{{ $flextockConfig['api_key'] ?? '' }}" autocomplete="off">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="flextock_environment" class="form-label">{{ labels('admin_labels.bosta_environment', 'Environment') }}</label>
                                        <select class="form-select" id="flextock_environment" name="environment">
                                            <option value="sandbox" {{ ($flextockConfig['environment'] ?? 'sandbox') === 'sandbox' ? 'selected' : '' }}>Sandbox (sandbox.flextock.com)</option>
                                            <option value="production" {{ ($flextockConfig['environment'] ?? '') === 'production' ? 'selected' : '' }}>Production (api.flextock.com)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="flextock_username" class="form-label">{{ labels('admin_labels.flextock_username', 'API Username') }}</label>
                                        <input type="text" class="form-control" id="flextock_username" name="username"
                                            value="{{ $flextockConfig['username'] ?? '' }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="flextock_password" class="form-label">{{ labels('admin_labels.flextock_password', 'API Password') }}</label>
                                        <input type="password" class="form-control" id="flextock_password" name="password"
                                            value="{{ $flextockConfig['password'] ?? '' }}" autocomplete="off">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="flextock_default_warehouse" class="form-label">{{ labels('admin_labels.flextock_default_warehouse', 'Default Warehouse') }}</label>
                                        <input type="text" class="form-control" id="flextock_default_warehouse" name="default_warehouse"
                                            value="{{ $flextockConfig['default_warehouse'] ?? 'Cairo-FC-01' }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="flextock_low_stock_threshold" class="form-label">{{ labels('admin_labels.flextock_low_stock_threshold', 'Low Stock Alert Threshold') }}</label>
                                        <input type="number" min="0" class="form-control" id="flextock_low_stock_threshold" name="low_stock_threshold"
                                            value="{{ $flextockConfig['low_stock_threshold'] ?? 5 }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="flextock_enabled_sellers" class="form-label">{{ labels('admin_labels.flextock_enabled_sellers', 'Enabled Seller IDs (comma-separated)') }}</label>
                                        <input type="text" class="form-control" id="flextock_enabled_sellers" name="enabled_sellers"
                                            value="{{ $enabledSellersCsv }}" placeholder="e.g. 1,4,12">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="flextock_webhook_secret" class="form-label">{{ labels('admin_labels.bosta_webhook_secret', 'Webhook Secret (HMAC-SHA256)') }}</label>
                                        <input type="password" class="form-control" id="flextock_webhook_secret" name="webhook_secret"
                                            value="{{ $flextockConfig['webhook_secret'] ?? '' }}" autocomplete="off">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="flextock_webhook_url" class="form-label">{{ labels('admin_labels.webhook_url', 'Webhook URL') }}</label>
                                        <input type="text" class="form-control" id="flextock_webhook_url"
                                            value="{{ route('fulfillment.flextock.webhook') }}" readonly>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end mt-4">
                                    <button type="submit" class="btn btn-primary bosta-action-btn">
                                        {{ labels('admin_labels.update_settings', 'Update Settings') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.provider-ajax-form').forEach(function (form) {
                form.addEventListener('submit', async function (event) {
                    event.preventDefault();
                    const btn = form.querySelector('button[type="submit"]');
                    const originalText = btn ? btn.innerHTML : '';
                    if (btn) {
                        btn.disabled = true;
                        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';
                    }
                    try {
                        const res = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                            },
                            body: new FormData(form),
                        });
                        const data = await res.json();
                        const ok = res.ok && !data.error;
                        if (window.iziToast) {
                            iziToast[ok ? 'success' : 'error']({
                                message: data.message || (ok ? 'Saved.' : 'Validation error.'),
                                position: 'topRight',
                            });
                        } else {
                            alert(data.message || (ok ? 'Saved.' : 'Error saving settings.'));
                        }
                    } catch (err) {
                        if (window.iziToast) {
                            iziToast.error({ message: err.message || 'Network error', position: 'topRight' });
                        } else {
                            alert(err.message || 'Network error');
                        }
                    } finally {
                        if (btn) {
                            btn.disabled = false;
                            btn.innerHTML = originalText;
                        }
                    }
                });
            });
        });
    </script>
@endsection

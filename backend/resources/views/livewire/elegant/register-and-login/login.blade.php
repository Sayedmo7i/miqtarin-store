@php
    $bread_crumb['page_main_bread_crumb'] = labels('front_messages.sign_in', 'Sign In');
    $is_rtl = session('is_rtl') ?? 0;
    $resolved_countries = $country_list ?? \App\Support\PhoneNumberNormalizer::countries();
    $resolved_dial = $default_dial_code ?? '20';
@endphp

<style>
    .mq-smart-phone {
        position: relative;
        width: 100%;
    }
    .mq-phone-row {
        display: flex;
        align-items: stretch;
        width: 100%;
        border: 1px solid var(--bs-border-color, #d1d5db);
        border-radius: 10px;
        background: var(--bs-body-bg, #ffffff);
        overflow: visible;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .mq-phone-row:focus-within {
        border-color: #0F4C3A;
        box-shadow: 0 0 0 3px rgba(15, 76, 58, 0.14);
    }
    .mq-phone-trigger {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0 12px;
        border: 0;
        border-inline-end: 1px solid var(--bs-border-color, #e5e7eb);
        background: rgba(15, 76, 58, 0.04);
        color: inherit;
        font-weight: 600;
        font-size: 0.92rem;
        cursor: pointer;
        white-space: nowrap;
        min-height: 46px;
        border-start-start-radius: 9px;
        border-end-start-radius: 9px;
    }
    .mq-phone-trigger:hover {
        background: rgba(15, 76, 58, 0.09);
    }
    .mq-phone-input {
        flex: 1 1 auto;
        border: 0 !important;
        box-shadow: none !important;
        background: transparent !important;
        min-height: 46px;
        padding: 0 14px !important;
        margin: 0 !important;
        width: 100%;
    }
    .mq-phone-dropdown {
        position: absolute;
        top: calc(100% + 6px);
        inset-inline-start: 0;
        width: 100%;
        max-width: 340px;
        background: var(--bs-body-bg, #ffffff);
        border: 1px solid var(--bs-border-color, #d1d5db);
        border-radius: 12px;
        box-shadow: 0 14px 36px rgba(11, 37, 58, 0.16);
        z-index: 1050;
        padding: 10px;
    }
    .mq-phone-search {
        width: 100%;
        padding: 8px 12px;
        border: 1px solid var(--bs-border-color, #d1d5db);
        border-radius: 8px;
        font-size: 0.9rem;
        margin-bottom: 8px;
        background: var(--bs-body-bg, #ffffff);
        color: inherit;
    }
    .mq-phone-list {
        list-style: none;
        margin: 0;
        padding: 0;
        max-height: 230px;
        overflow-y: auto;
    }
    .mq-phone-option {
        width: 100%;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 10px;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: inherit;
        text-align: start;
        cursor: pointer;
        font-size: 0.9rem;
    }
    .mq-phone-option:hover,
    .mq-phone-option.is-active {
        background: rgba(15, 76, 58, 0.10);
    }
    .mq-phone-opt-name {
        flex: 1 1 auto;
    }
    .mq-phone-opt-dial {
        font-weight: 600;
        opacity: 0.78;
        font-size: 0.85rem;
    }
    .mq-phone-empty {
        padding: 10px;
        text-align: center;
        opacity: 0.7;
        font-size: 0.88rem;
    }
    .mq-phone-detected {
        margin-top: 6px;
        font-size: 0.82rem;
        color: #0F4C3A;
        font-weight: 500;
    }
    [data-theme="dark"] .mq-phone-row,
    [data-bs-theme="dark"] .mq-phone-row,
    [data-theme="dark"] .mq-phone-dropdown,
    [data-bs-theme="dark"] .mq-phone-dropdown,
    [data-theme="dark"] .mq-phone-search,
    [data-bs-theme="dark"] .mq-phone-search {
        background: #0f172a;
        border-color: #334155;
        color: #f8fafc;
    }
    [data-theme="dark"] .mq-phone-detected,
    [data-bs-theme="dark"] .mq-phone-detected {
        color: #4ade80;
    }
</style>

<div id="page-content">
    <x-utility.breadcrumbs.breadcrumbTwo :$bread_crumb />
    <div class="container-fluid">
        <div class="login-register pt-2">
            <div class="row">
                @if ($is_rtl)
                    <div class="col-12 col-sm-12 d-flex justify-content-center offset-lg-3 offset-md-2">
                    @else
                        <div class="col-12 col-sm-12 col-md-8 offset-md-2 col-lg-6 offset-lg-3">
                @endif
                <div class="inner h-100">
                    <form wire:submit="login" class="customer-form" wire:loading.attr="disabled">
                        <h2 class="text-center fs-4 mb-3">
                            {{ labels('front_messages.sign_in', 'Sign In') }}
                        </h2>
                        <p class="text-center mb-4">
                            {{ labels('front_messages.if_you_have_an_account_with_us_please_log_in', 'If you have an account with us, please log in.') }}
                        </p>
                        <div class="form-row justify-content-around">
                            @if ($errors->has('loginError'))
                                <p class="fw-400 text-danger mt-1">{{ $errors->first('loginError') }}</p>
                            @endif
                            <div class="form-group col-12" @if ($is_rtl) dir="rtl" @endif>
                                <div class="mq-smart-phone"
                                     data-mq-smart-phone
                                     data-default-dial="{{ $resolved_dial }}"
                                     data-countries='@json($resolved_countries)'
                                     @if ($is_rtl) dir="rtl" @endif>
                                    <input type="hidden" wire:model="country_code" data-mq-phone-dial-input value="{{ $resolved_dial }}" />
                                    <div class="mq-phone-row">
                                        <button type="button" class="mq-phone-trigger" data-mq-phone-trigger aria-expanded="false" aria-label="{{ labels('front_messages.select_country_code', 'Select Country Code') }}">
                                            <span data-mq-phone-flag>🇪🇬</span>
                                            <span data-mq-phone-dial dir="ltr">+{{ $resolved_dial }}</span>
                                            <span aria-hidden="true">▾</span>
                                        </button>
                                        <input wire:model="mobile" type="tel" id="mobile" name="mobile"
                                            class="form-control mq-phone-input"
                                            data-mq-phone-input
                                            data-default-country="{{ $default_country ?? 'eg' }}"
                                            autocomplete="tel"
                                            placeholder="{{ labels('front_messages.mobile_with_international_hint', 'Mobile number (or paste +20 / +966...)') }}"
                                            dir="ltr" />
                                    </div>
                                    <div class="mq-phone-dropdown" data-mq-phone-dropdown hidden>
                                        <input type="search"
                                               class="mq-phone-search"
                                               data-mq-phone-search
                                               placeholder="{{ labels('front_messages.search_country_code', 'Search country or code (e.g. Egypt, +966)...') }}"
                                               autocomplete="off" />
                                        <ul class="mq-phone-list" data-mq-phone-list role="listbox"></ul>
                                    </div>
                                    <div class="mq-phone-detected" data-mq-phone-detected hidden aria-live="polite"></div>
                                </div>
                                @error('mobile')
                                    <p class="fw-400 text-danger mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-group col-12">
                                <label for="password" class="d-none">{{ labels('front_messages.password', 'Password') }}
                                    <span class="required">*</span></label>
                                <input wire:model="password" type="password" name="password"
                                    placeholder="{{ labels('front_messages.password', 'Password') }}" id="password"
                                    value="" />
                                <ion-icon name="eye-off-outline" class="eye-icon"></ion-icon>
                                @error('password')
                                    <p class="fw-400 text-danger mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group col-12">
                                <div class="login-remember-forgot d-flex justify-content-between align-items-center">
                                    <div class="remember-check customCheckbox">
                                        <input id="remember" name="remember" type="checkbox" value="remember" />
                                        <label for="remember">{{ labels('front_messages.remember_me', 'Remember me') }}
                                        </label>
                                    </div>
                                    <a href="{{ customUrl('password-recovery') }}">
                                        {{ labels('front_messages.forgot_password', 'Forgot your password?') }}
                                    </a>
                                </div>
                            </div>
                            <div class="form-group col-12 mb-0">
                                <input type="submit" class="btn btn-primary btn-lg w-100 sign-in"
                                    value="{{ labels('front_messages.sign_in', 'Sign In') }}" />
                            </div>
                        </div>
                    </form>
                    @if (($system_settings['google'] ?? 0) == 1 || ($system_settings['facebook'] ?? 0) == 1)
                        <div class="login-divide"><span
                                class="login-divide-text">{{ labels('front_messages.or', 'OR') }}</span></div>

                        <p class="text-center fs-6 text-muted mb-3">
                            {{ labels('front_messages.sign_in_with_social_account', 'Sign in with social account') }}
                        </p>
                        <div class="login-social d-flex-justify-center">
                            @if (($system_settings['facebook'] ?? 0) == 1)
                                <a class="social-link facebook rounded-5 d-flex-justify-center"
                                    href="{{ url('auth/facebook') }}">
                                    <i class="anm anm-facebook hdr-icon icon me-2"></i>
                                    {{ labels('front_messages.facebook', 'Facebook') }}</a>
                            @endif
                            @if (($system_settings['google'] ?? 0) == 1)
                                <a class="social-link google rounded-5 d-flex-justify-center"
                                    href="{{ url('auth/google') }}"><i class="anm anm-google hdr-icon icon me-2"></i>
                                    {{ labels('front_messages.google', 'Google') }}</a>
                            @endif
                        </div>
                    @endif
                    <div class="login-signup-text mt-4 mb-2 fs-6 text-center text-muted">
                        {{ labels('front_messages.dont_have_an_account', 'Don\'t have an account?') }}
                        <a href="{{ customUrl('register') }}"
                            class="btn-link">{{ labels('front_messages.sign_up_now', 'Sign up now') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('assets/brand/muqtarin-phone-picker.js') }}"></script>
<script>
    if (window.MuqtarinPhonePicker) {
        window.MuqtarinPhonePicker.boot();
    }
</script>
<!--End Main Content-->
</div>

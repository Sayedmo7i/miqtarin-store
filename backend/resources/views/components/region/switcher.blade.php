@php
    use App\Services\RegionService;

    $regionService = app(RegionService::class);
    $activeRegion = $currentStoreRegion ?? $regionService->getCurrentRegion();
    $regionsList = $availableStoreRegions ?? $regionService->getActiveRegions();
    $locale = app()->getLocale();
    $switchUrl = route('region.switch');
@endphp

@if ($regionsList->isNotEmpty())
    <div class="mq-region-switcher" data-region-switcher data-switch-url="{{ $switchUrl }}">
        <button
            type="button"
            class="mq-region-trigger"
            aria-haspopup="listbox"
            aria-expanded="false"
            aria-label="{{ labels('front_messages.select_region', 'Select Country or Store') }}"
            data-region-trigger
        >
            <span class="mq-region-flag" aria-hidden="true">{{ $activeRegion->flag_emoji }}</span>
            <span class="mq-region-label">
                <span class="mq-region-name">{{ $activeRegion->localizedName($locale) }}</span>
                <span class="mq-region-currency">{{ $activeRegion->currency_code }}</span>
            </span>
            <i class="bx bx-chevron-down mq-region-chevron" aria-hidden="true"></i>
        </button>

        <div class="mq-region-menu" role="listbox" aria-label="{{ labels('front_messages.available_regions', 'Available Regions') }}" data-region-menu hidden>
            <div class="mq-region-menu-head">
                <span class="mq-region-menu-title">{{ labels('front_messages.choose_store_region', 'Choose Country / Store') }}</span>
            </div>
            <ul class="mq-region-list">
                @foreach ($regionsList as $region)
                    @php
                        $isCurrent = strtoupper($region->country_code) === strtoupper($activeRegion->country_code);
                    @endphp
                    <li role="option" aria-selected="{{ $isCurrent ? 'true' : 'false' }}">
                        <button
                            type="button"
                            class="mq-region-option {{ $isCurrent ? 'is-active' : '' }}"
                            data-region-code="{{ $region->country_code }}"
                        >
                            <span class="mq-region-option-flag" aria-hidden="true">{{ $region->flag_emoji }}</span>
                            <span class="mq-region-option-body">
                                <span class="mq-region-option-name">{{ $region->localizedName($locale) }}</span>
                                <span class="mq-region-option-meta">
                                    {{ $region->currency_code }} · {{ $region->localizedCurrencySymbol($locale) }}
                                    @if ($region->is_digital_only)
                                        · {{ labels('front_messages.no_shipping_needed', 'Instant Digital Delivery') }}
                                    @endif
                                </span>
                            </span>
                            @if ($isCurrent)
                                <i class="bx bx-check mq-region-option-check" aria-hidden="true"></i>
                            @endif
                        </button>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    @once
        <script>
            (function () {
                if (window.__mqRegionSwitcherBound) return;
                window.__mqRegionSwitcherBound = true;

                window.muqtarinSwitchRegion = function (countryCode, syncLanguage) {
                    var switcher = document.querySelector('[data-region-switcher]');
                    var modal = document.querySelector('[data-region-welcome-modal]');
                    var switchUrl = (switcher && switcher.getAttribute('data-switch-url'))
                        || (modal && modal.getAttribute('data-switch-url'))
                        || '/region/switch';
                    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

                    try {
                        localStorage.setItem('mq_store_region', String(countryCode).toUpperCase());
                    } catch (e) {}

                    return fetch(switchUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            country_code: countryCode,
                            sync_language: Boolean(syncLanguage),
                            redirect_url: window.location.href
                        })
                    }).then(function (response) {
                        if (!response.ok) {
                            throw new Error('Region switch failed');
                        }
                        return response.json();
                    }).then(function () {
                        window.location.reload();
                    }).catch(function () {
                        // Graceful form fallback if fetch fails
                        var form = document.createElement('form');
                        form.method = 'POST';
                        form.action = switchUrl;
                        form.innerHTML =
                            '<input type="hidden" name="_token" value="' + csrfToken + '">' +
                            '<input type="hidden" name="country_code" value="' + countryCode + '">' +
                            '<input type="hidden" name="redirect_url" value="' + window.location.href + '">';
                        document.body.appendChild(form);
                        form.submit();
                    });
                };

                function closeAllMenus() {
                    document.querySelectorAll('[data-region-switcher]').forEach(function (el) {
                        var btn = el.querySelector('[data-region-trigger]');
                        var menu = el.querySelector('[data-region-menu]');
                        if (btn) btn.setAttribute('aria-expanded', 'false');
                        if (menu) menu.setAttribute('hidden', '');
                        el.classList.remove('is-open');
                    });
                }

                document.addEventListener('click', function (e) {
                    var trigger = e.target.closest('[data-region-trigger]');
                    if (trigger) {
                        e.preventDefault();
                        var root = trigger.closest('[data-region-switcher]');
                        var menu = root.querySelector('[data-region-menu]');
                        var isOpen = root.classList.contains('is-open');
                        closeAllMenus();
                        if (!isOpen && menu) {
                            menu.removeAttribute('hidden');
                            trigger.setAttribute('aria-expanded', 'true');
                            root.classList.add('is-open');
                        }
                        return;
                    }

                    var option = e.target.closest('[data-region-switcher] [data-region-code]');
                    if (option) {
                        e.preventDefault();
                        var code = option.getAttribute('data-region-code');
                        option.disabled = true;
                        window.muqtarinSwitchRegion(code, false);
                        return;
                    }

                    if (!e.target.closest('[data-region-switcher]')) {
                        closeAllMenus();
                    }
                });

                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        closeAllMenus();
                    }
                });
            })();
        </script>
    @endonce
@endif

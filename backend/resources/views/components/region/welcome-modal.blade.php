@php
    use App\Services\RegionService;

    $regionService = app(RegionService::class);
    $activeRegion = $currentStoreRegion ?? $regionService->getCurrentRegion();
    $regionsList = $availableStoreRegions ?? $regionService->getActiveRegions();
    $shouldPrompt = (bool) ($showRegionWelcomeModal ?? false);
    $locale = app()->getLocale();
    $switchUrl = route('region.switch');
@endphp

@if ($shouldPrompt && $regionsList->count() > 1)
    <div
        class="mq-region-modal-backdrop"
        id="mqRegionWelcomeModal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="mqRegionModalTitle"
        data-region-welcome-modal
        data-switch-url="{{ $switchUrl }}"
        data-default-region="{{ $activeRegion->country_code }}"
        hidden
    >
        <div class="mq-region-modal-dialog">
            <button
                type="button"
                class="mq-region-modal-close"
                aria-label="{{ labels('front_messages.close', 'Close') }}"
                data-region-modal-dismiss
            >
                <i class="bx bx-x" aria-hidden="true"></i>
            </button>

            <div class="mq-region-modal-header">
                <span class="mq-region-modal-badge">
                    <i class="bx bx-globe" aria-hidden="true"></i>
                    <span>{{ labels('front_messages.welcome_to_muqtarin', 'Welcome to MUQTARIN Store') }}</span>
                </span>
                <h2 id="mqRegionModalTitle" class="mq-region-modal-title">
                    {{ labels('front_messages.select_your_country_title', 'Choose Your Country or Store') }}
                </h2>
                <p class="mq-region-modal-subtitle">
                    {{ labels('front_messages.select_your_country_subtitle', 'Select your region to see matching products, local currency, and shipping options.') }}
                </p>
            </div>

            <div class="mq-region-modal-grid">
                @foreach ($regionsList as $region)
                    @php
                        $isCurrent = strtoupper($region->country_code) === strtoupper($activeRegion->country_code);
                    @endphp
                    <button
                        type="button"
                        class="mq-region-card {{ $isCurrent ? 'is-selected' : '' }}"
                        data-region-modal-pick="{{ $region->country_code }}"
                    >
                        <span class="mq-region-card-flag" aria-hidden="true">{{ $region->flag_emoji }}</span>
                        <span class="mq-region-card-content">
                            <span class="mq-region-card-name">{{ $region->localizedName($locale) }}</span>
                            @if ($region->localizedDescription($locale))
                                <span class="mq-region-card-desc">{{ $region->localizedDescription($locale) }}</span>
                            @endif
                        </span>
                        <span class="mq-region-card-meta">
                            <span class="mq-region-card-currency">
                                {{ $region->currency_code }} ({{ $region->localizedCurrencySymbol($locale) }})
                            </span>
                            @if ($region->is_digital_only)
                                <span class="mq-region-card-tag">
                                    {{ labels('front_messages.digital_store_badge', 'No Shipping') }}
                                </span>
                            @endif
                        </span>
                    </button>
                @endforeach
            </div>

            <div class="mq-region-modal-footer">
                <span class="mq-region-modal-hint">
                    {{ labels('front_messages.can_change_region_later', 'You can change your country anytime from the top bar.') }}
                </span>
            </div>
        </div>
    </div>

    @once
        <script>
            (function () {
                function initRegionWelcomeModal() {
                    var modal = document.getElementById('mqRegionWelcomeModal');
                    if (!modal) return;

                    var savedCode = null;
                    try {
                        savedCode = localStorage.getItem('mq_store_region');
                    } catch (e) {}

                    // If localStorage already has a region saved (e.g., cookies cleared), skip popup
                    if (savedCode) {
                        modal.setAttribute('hidden', '');
                        return;
                    }

                    modal.removeAttribute('hidden');
                    document.body.style.overflow = 'hidden';

                    function closeModalAndRememberDefault() {
                        var defaultCode = modal.getAttribute('data-default-region') || 'EG';
                        modal.setAttribute('hidden', '');
                        document.body.style.overflow = '';
                        try {
                            localStorage.setItem('mq_store_region', defaultCode);
                        } catch (e) {}
                        // Persist silently via cookie so modal does not return on next navigation
                        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
                        var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
                        var switchUrl = modal.getAttribute('data-switch-url') || '/region/switch';
                        fetch(switchUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            credentials: 'same-origin',
                            body: JSON.stringify({ country_code: defaultCode, sync_language: false })
                        }).catch(function () {});
                    }

                    modal.querySelectorAll('[data-region-modal-pick]').forEach(function (card) {
                        card.addEventListener('click', function () {
                            var code = card.getAttribute('data-region-modal-pick');
                            card.classList.add('is-loading');
                            card.disabled = true;
                            if (typeof window.muqtarinSwitchRegion === 'function') {
                                window.muqtarinSwitchRegion(code, false);
                            }
                        });
                    });

                    var dismissBtn = modal.querySelector('[data-region-modal-dismiss]');
                    if (dismissBtn) {
                        dismissBtn.addEventListener('click', closeModalAndRememberDefault);
                    }

                    modal.addEventListener('click', function (e) {
                        if (e.target === modal) {
                            closeModalAndRememberDefault();
                        }
                    });

                    document.addEventListener('keydown', function onEsc(e) {
                        if (e.key === 'Escape' && !modal.hasAttribute('hidden')) {
                            closeModalAndRememberDefault();
                            document.removeEventListener('keydown', onEsc);
                        }
                    });
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initRegionWelcomeModal);
                } else {
                    initRegionWelcomeModal();
                }
            })();
        </script>
    @endonce
@endif

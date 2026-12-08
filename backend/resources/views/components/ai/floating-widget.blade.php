@php
    $aiConfig = \App\Models\AIAssistantConfig::currentConfig();
    $isRtl = (int) session('is_rtl', app()->getLocale() === 'ar' ? 1 : 0) === 1;
    $assistantName = $isRtl
        ? ($aiConfig->assistant_name ?: 'مساعد مقترن الذكي')
        : ($aiConfig->assistant_name_en ?: ($aiConfig->assistant_name ?: 'MUQTARIN AI Assistant'));
    $welcomeMessage = $isRtl
        ? ($aiConfig->welcome_message ?: 'أهلاً بك في متجر مقترن! كيف أساعدك اليوم؟')
        : ($aiConfig->welcome_message_en ?: ($aiConfig->welcome_message ?: 'Welcome to MUQTARIN Store! How can I help you today?'));
    $defaultDialect = $aiConfig->dialect ?: 'msa';
    $fallbackImg = asset('assets/img/default_full_logo.png');
@endphp

@if ($aiConfig->is_active)
<div id="mq-ai-widget-root" wire:ignore>
    <div id="mq-ai-widget"
         class="mq-ai-root"
         data-chat-url="{{ url('/api/v1/ai/chat') }}"
         data-history-url="{{ url('/api/v1/ai/history') }}"
         data-clear-url="{{ url('/api/v1/ai/clear') }}"
         data-full-page-url="{{ route('ai_assistant') }}"
         data-store-id="{{ session('store_id') ?? '' }}"
         data-user-id="{{ auth()->id() ?? '' }}"
         data-default-dialect="{{ $defaultDialect }}"
         data-welcome="{{ $welcomeMessage }}"
         data-fallback-img="{{ $fallbackImg }}"
         data-order-label="{{ labels('front_messages.ai_assistant_order_now', 'اطلب الآن') }}">

        <button type="button"
                id="mq-ai-fab-btn"
                class="mq-ai-fab"
                aria-expanded="false"
                aria-controls="mq-ai-panel"
                aria-label="{{ $assistantName }}">
            <span class="mq-ai-fab-badge" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/></svg>
            </span>
            <span class="mq-ai-fab-label">{{ labels('front_messages.ai_assistant', 'المساعد الذكي') }}</span>
        </button>

        <section id="mq-ai-panel" class="mq-ai-panel" hidden aria-label="{{ $assistantName }}">
            <header class="mq-ai-header">
                <div class="mq-ai-header-title">
                    <span class="mq-ai-fab-badge" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M15 13v2"/><path d="M9 13v2"/></svg>
                    </span>
                    <div>
                        <h3>{{ $assistantName }}</h3>
                        <small class="d-inline-flex align-items-center" style="color: #CBD5E1; font-size: 0.72rem;">
                            <span class="mq-ai-status-dot"></span>
                            {{ $isRtl ? 'متصل الآن — مقترن ستور' : 'Online — MUQTARIN Store' }}
                        </small>
                    </div>
                </div>
                <div class="mq-ai-header-actions">
                    <a href="{{ route('ai_assistant') }}" wire:navigate class="mq-ai-icon-btn" title="{{ $isRtl ? 'فتح بملء الشاشة' : 'Full View' }}" aria-label="Full View">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h6v6"/><path d="M9 21H3v-6"/><path d="M21 3l-7 7"/><path d="M3 21l7-7"/></svg>
                    </a>
                    <button type="button" id="mq-ai-clear-btn" class="mq-ai-icon-btn" title="{{ labels('front_messages.ai_assistant_clear', 'مسح المحادثة') }}" aria-label="{{ labels('front_messages.ai_assistant_clear', 'مسح المحادثة') }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                    </button>
                    <button type="button" id="mq-ai-close-btn" class="mq-ai-icon-btn" title="{{ $isRtl ? 'إغلاق' : 'Close' }}" aria-label="Close">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>
            </header>

            <div class="mq-ai-toolbar">
                <span style="font-size: 0.76rem; color: var(--mq-muted); font-weight: 600;">{{ $isRtl ? 'اللهجة:' : 'Dialect:' }}</span>
                <div class="mq-ai-dialects" role="group" aria-label="Dialect">
                    <button type="button" class="mq-ai-dialect-btn" data-dialect="msa">{{ labels('front_messages.ai_dialect_msa', 'فصحى') }}</button>
                    <button type="button" class="mq-ai-dialect-btn" data-dialect="egyptian">{{ labels('front_messages.ai_dialect_egyptian', 'مصري') }}</button>
                    <button type="button" class="mq-ai-dialect-btn" data-dialect="gulf">{{ labels('front_messages.ai_dialect_gulf', 'خليجي') }}</button>
                </div>
            </div>

            <div id="mq-ai-messages" class="mq-ai-messages" aria-live="polite"></div>

            <div class="mq-ai-chips">
                <button type="button" class="mq-ai-chip" data-prompt="أفضل المنتجات المتوفرة حالياً">أفضل المنتجات</button>
                <button type="button" class="mq-ai-chip" data-prompt="ما هي سياسة الشحن والتوصيل؟">سياسة الشحن</button>
                <button type="button" class="mq-ai-chip" data-prompt="ما هي سياسة الإرجاع والاستبدال؟">الاسترجاع</button>
            </div>

            <form id="mq-ai-form" class="mq-ai-form" autocomplete="off">
                <input type="text"
                       id="mq-ai-input"
                       class="mq-ai-input"
                       maxlength="2000"
                       placeholder="{{ labels('front_messages.ai_assistant_placeholder', 'اسأل عن منتج، سعر، شحن، أو سياسة الإرجاع...') }}"
                       aria-label="{{ labels('front_messages.ai_assistant_placeholder', 'اسأل عن منتج، سعر، شحن، أو سياسة الإرجاع...') }}" />
                <button type="submit" id="mq-ai-send-btn" class="mq-ai-btn">
                    <span>{{ labels('front_messages.ai_assistant_send', 'إرسال') }}</span>
                </button>
            </form>
        </section>
    </div>

    <script>
        (function () {
            if (window._mqAiWidgetBound) return;
            window._mqAiWidgetBound = true;

            function getSessionId(rootEl) {
                var userId = rootEl.getAttribute('data-user-id') || '';
                if (userId) return 'user:' + userId;
                try {
                    var key = 'mq_ai_session_id';
                    var existing = localStorage.getItem(key);
                    if (!existing) {
                        existing = 'web_' + Math.random().toString(36).slice(2, 12) + Date.now().toString(36);
                        localStorage.setItem(key, existing);
                    }
                    return existing;
                } catch (e) {
                    return 'web_guest_session';
                }
            }

            function getDialect(rootEl) {
                try {
                    return localStorage.getItem('mq_ai_dialect') || rootEl.getAttribute('data-default-dialect') || 'msa';
                } catch (e) {
                    return rootEl.getAttribute('data-default-dialect') || 'msa';
                }
            }

            function setDialect(dialect) {
                try { localStorage.setItem('mq_ai_dialect', dialect); } catch (e) {}
            }

            function syncVisibilityWithRoute() {
                var rootEl = document.getElementById('mq-ai-widget');
                if (!rootEl) return;
                var onDedicatedPage = window.location.pathname.indexOf('/ai-assistant') !== -1;
                rootEl.style.display = onDedicatedPage ? 'none' : '';
            }

            function escapeHtml(str) {
                return String(str || '').replace(/[&<>"']/g, function (c) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
                });
            }

            function renderMessageNode(rootEl, msg) {
                var wrap = document.createElement('div');
                wrap.className = 'mq-ai-msg ' + (msg.role === 'user' ? 'is-user' : 'is-assistant') + (msg.blocked ? ' is-blocked' : '');

                var bubble = document.createElement('div');
                bubble.className = 'mq-ai-bubble';
                bubble.textContent = msg.content || '';
                wrap.appendChild(bubble);

                if (Array.isArray(msg.products) && msg.products.length > 0) {
                    var grid = document.createElement('div');
                    grid.className = 'mq-ai-products-grid';
                    var fallbackImg = rootEl.getAttribute('data-fallback-img') || '/assets/img/default_full_logo.png';
                    var orderLabel = rootEl.getAttribute('data-order-label') || 'اطلب الآن';

                    msg.products.forEach(function (p) {
                        var card = document.createElement('article');
                        card.className = 'mq-ai-product-card';

                        var discountBadge = (p.discount_percent && Number(p.discount_percent) > 0)
                            ? '<span class="mq-ai-discount-badge">-' + Number(p.discount_percent) + '%</span>'
                            : '';

                        var priceNow = (p.special_price && Number(p.special_price) > 0) ? p.special_price : p.price;
                        var oldPrice = (p.special_price && Number(p.special_price) > 0 && Number(p.price) > Number(p.special_price))
                            ? '<span class="mq-ai-price-old">' + escapeHtml(p.price) + ' ' + escapeHtml(p.currency || '') + '</span>'
                            : '';

                        card.innerHTML =
                            '<div class="mq-ai-product-thumb">' +
                                '<img src="' + escapeHtml(p.image || fallbackImg) + '" alt="' + escapeHtml(p.name) + '" onerror="this.onerror=null;this.src=\'' + escapeHtml(fallbackImg) + '\';">' +
                                discountBadge +
                            '</div>' +
                            '<div class="mq-ai-product-name">' + escapeHtml(p.name) + '</div>' +
                            '<div class="mq-ai-product-prices">' +
                                '<span class="mq-ai-price-now">' + escapeHtml(priceNow) + ' ' + escapeHtml(p.currency || '') + '</span>' +
                                oldPrice +
                            '</div>' +
                            '<a href="' + escapeHtml(p.url || '/products') + '" class="mq-ai-order-btn">' + escapeHtml(orderLabel) + '</a>';

                        grid.appendChild(card);
                    });
                    wrap.appendChild(grid);
                }

                return wrap;
            }

            function initWidget() {
                var rootEl = document.getElementById('mq-ai-widget');
                if (!rootEl) return;

                syncVisibilityWithRoute();

                var fabBtn = document.getElementById('mq-ai-fab-btn');
                var panel = document.getElementById('mq-ai-panel');
                var closeBtn = document.getElementById('mq-ai-close-btn');
                var clearBtn = document.getElementById('mq-ai-clear-btn');
                var messagesBox = document.getElementById('mq-ai-messages');
                var form = document.getElementById('mq-ai-form');
                var input = document.getElementById('mq-ai-input');
                var sendBtn = document.getElementById('mq-ai-send-btn');
                var dialectBtns = rootEl.querySelectorAll('.mq-ai-dialect-btn');
                var chipBtns = rootEl.querySelectorAll('.mq-ai-chip');

                var currentDialect = getDialect(rootEl);
                var historyLoaded = false;

                function updateDialectButtons() {
                    dialectBtns.forEach(function (btn) {
                        btn.classList.toggle('is-active', btn.getAttribute('data-dialect') === currentDialect);
                    });
                }
                updateDialectButtons();

                function scrollToBottom() {
                    messagesBox.scrollTop = messagesBox.scrollHeight;
                }

                function renderWelcomeIfEmpty() {
                    if (messagesBox.children.length === 0) {
                        messagesBox.appendChild(renderMessageNode(rootEl, {
                            role: 'assistant',
                            content: rootEl.getAttribute('data-welcome') || 'أهلاً بك في متجر مقترن!',
                            products: []
                        }));
                    }
                }

                async function loadHistory() {
                    if (historyLoaded) return;
                    historyLoaded = true;
                    try {
                        var url = rootEl.getAttribute('data-history-url') + '?session_id=' + encodeURIComponent(getSessionId(rootEl));
                        var res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        var json = await res.json();
                        messagesBox.innerHTML = '';
                        if (json && Array.isArray(json.messages) && json.messages.length > 0) {
                            json.messages.forEach(function (m) {
                                messagesBox.appendChild(renderMessageNode(rootEl, m));
                            });
                        } else {
                            renderWelcomeIfEmpty();
                        }
                        scrollToBottom();
                    } catch (e) {
                        renderWelcomeIfEmpty();
                    }
                }

                async function sendMessage(text) {
                    var trimmed = (text || '').trim();
                    if (!trimmed) return;

                    messagesBox.appendChild(renderMessageNode(rootEl, { role: 'user', content: trimmed }));
                    input.value = '';
                    sendBtn.disabled = true;

                    var typingEl = document.createElement('div');
                    typingEl.className = 'mq-ai-typing';
                    typingEl.innerHTML = '<span></span><span></span><span></span>';
                    messagesBox.appendChild(typingEl);
                    scrollToBottom();

                    try {
                        var res = await fetch(rootEl.getAttribute('data-chat-url'), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                message: trimmed,
                                session_id: getSessionId(rootEl),
                                store_id: rootEl.getAttribute('data-store-id') ? Number(rootEl.getAttribute('data-store-id')) : null,
                                dialect: currentDialect
                            })
                        });
                        var json = await res.json();
                        typingEl.remove();

                        if (!res.ok || json.error) {
                            messagesBox.appendChild(renderMessageNode(rootEl, {
                                role: 'assistant',
                                content: (json && json.message) ? json.message : 'حدث خطأ أثناء الاتصال بالمساعد، حاول مرة أخرى.',
                                blocked: true
                            }));
                        } else if (json.data) {
                            messagesBox.appendChild(renderMessageNode(rootEl, {
                                role: 'assistant',
                                content: json.data.reply,
                                products: json.data.products || [],
                                blocked: !!json.data.blocked
                            }));
                        }
                    } catch (e) {
                        typingEl.remove();
                        messagesBox.appendChild(renderMessageNode(rootEl, {
                            role: 'assistant',
                            content: 'تعذر الاتصال بالخادم حالياً، يرجى المحاولة بعد قليل.',
                            blocked: true
                        }));
                    } finally {
                        sendBtn.disabled = false;
                        scrollToBottom();
                    }
                }

                fabBtn.addEventListener('click', function () {
                    var isHidden = panel.hasAttribute('hidden');
                    if (isHidden) {
                        panel.removeAttribute('hidden');
                        fabBtn.setAttribute('aria-expanded', 'true');
                        loadHistory();
                        setTimeout(function () { input.focus(); }, 60);
                    } else {
                        panel.setAttribute('hidden', '');
                        fabBtn.setAttribute('aria-expanded', 'false');
                    }
                });

                closeBtn.addEventListener('click', function () {
                    panel.setAttribute('hidden', '');
                    fabBtn.setAttribute('aria-expanded', 'false');
                });

                clearBtn.addEventListener('click', async function () {
                    try {
                        await fetch(rootEl.getAttribute('data-clear-url') + '?session_id=' + encodeURIComponent(getSessionId(rootEl)), {
                            method: 'DELETE',
                            headers: { 'Accept': 'application/json' }
                        });
                    } catch (e) {}
                    messagesBox.innerHTML = '';
                    renderWelcomeIfEmpty();
                });

                dialectBtns.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        currentDialect = btn.getAttribute('data-dialect') || 'msa';
                        setDialect(currentDialect);
                        updateDialectButtons();
                    });
                });

                chipBtns.forEach(function (chip) {
                    chip.addEventListener('click', function () {
                        sendMessage(chip.getAttribute('data-prompt') || chip.textContent);
                    });
                });

                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    sendMessage(input.value);
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initWidget);
            } else {
                initWidget();
            }
            document.addEventListener('livewire:navigated', syncVisibilityWithRoute);
        })();
    </script>
</div>
@endif

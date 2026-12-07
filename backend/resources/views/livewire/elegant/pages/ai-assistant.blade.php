@php
    $config = $assistantConfig ?? \App\Models\AIAssistantConfig::currentConfig();
    $assistantName = $isRtl
        ? ($config->assistant_name ?: 'مساعد مقترن الذكي')
        : ($config->assistant_name_en ?: ($config->assistant_name ?: 'MUQTARIN AI Assistant'));
    $welcomeMessage = $isRtl
        ? ($config->welcome_message ?: 'أهلاً بك في متجر مقترن! كيف أساعدك اليوم في العثور على المنتج المناسب أو الإجابة عن الشحن والإرجاع؟')
        : ($config->welcome_message_en ?: ($config->welcome_message ?: 'Welcome to MUQTARIN Store! How can I help you today?'));
    $defaultDialect = $config->dialect ?: 'msa';
    $fallbackImg = asset('assets/img/default_full_logo.png');
@endphp

<div class="mq-page mq-ai-page-shell"
     id="mq-ai-fullpage"
     dir="{{ $isRtl ? 'rtl' : 'ltr' }}"
     data-chat-url="{{ url('/api/v1/ai/chat') }}"
     data-history-url="{{ url('/api/v1/ai/history') }}"
     data-clear-url="{{ url('/api/v1/ai/clear') }}"
     data-store-id="{{ $storeId ?? '' }}"
     data-user-id="{{ auth()->id() ?? '' }}"
     data-default-dialect="{{ $defaultDialect }}"
     data-welcome="{{ $welcomeMessage }}"
     data-fallback-img="{{ $fallbackImg }}"
     data-order-label="{{ labels('front_messages.ai_assistant_order_now', 'اطلب الآن') }}">

    <div class="mq-container">
        <div class="mq-ai-page-grid">
            <section class="mq-ai-page-card" aria-label="{{ $assistantName }}">
                <header class="mq-ai-header">
                    <div class="mq-ai-header-title">
                        <span class="mq-ai-fab-badge" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/></svg>
                        </span>
                        <div>
                            <h1>{{ $assistantName }}</h1>
                            <small style="color: #CBD5E1;">
                                <span class="mq-ai-status-dot"></span>
                                {{ $isRtl ? 'مساعد التسوق الذكي — متجر مقترن ستور' : 'Official AI Shopping Assistant — MUQTARIN Store' }}
                            </small>
                        </div>
                    </div>
                    <div class="mq-ai-header-actions">
                        <button type="button" id="mq-ai-page-clear-btn" class="mq-ai-icon-btn" title="{{ labels('front_messages.ai_assistant_clear', 'مسح المحادثة') }}" aria-label="{{ labels('front_messages.ai_assistant_clear', 'مسح المحادثة') }}">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                        </button>
                    </div>
                </header>

                <div class="mq-ai-toolbar">
                    <div class="d-flex align-items-center gap-2">
                        <span style="font-size: 0.82rem; font-weight: 700; color: var(--mq-ink-soft);">
                            {{ $isRtl ? 'لهجة المحادثة:' : 'Dialect:' }}
                        </span>
                        <div class="mq-ai-dialects" role="group" aria-label="Dialect">
                            <button type="button" class="mq-ai-dialect-btn" data-dialect="msa">{{ labels('front_messages.ai_dialect_msa', 'فصحى') }}</button>
                            <button type="button" class="mq-ai-dialect-btn" data-dialect="egyptian">{{ labels('front_messages.ai_dialect_egyptian', 'مصري') }}</button>
                            <button type="button" class="mq-ai-dialect-btn" data-dialect="gulf">{{ labels('front_messages.ai_dialect_gulf', 'خليجي') }}</button>
                        </div>
                    </div>
                    <span class="badge" style="background: var(--mq-pine-light); color: var(--mq-pine); font-weight: 700; padding: 6px 12px; border-radius: 999px;">
                        {{ $isRtl ? 'ردود عربية فورية وآمنة' : 'Verified Store Assistant' }}
                    </span>
                </div>

                <div id="mq-ai-page-messages" class="mq-ai-messages" aria-live="polite"></div>

                <div class="mq-ai-chips">
                    <button type="button" class="mq-ai-chip" data-prompt="ابحث لي عن أفضل المنتجات والعروض المتوفرة">عروض ومنتجات مقترن</button>
                    <button type="button" class="mq-ai-chip" data-prompt="ما هي مدة وتكلفة الشحن والتوصيل؟">الشحن والتوصيل</button>
                    <button type="button" class="mq-ai-chip" data-prompt="ما هي شروط الاسترجاع والاستبدال؟">الإرجاع والاستبدال</button>
                    <button type="button" class="mq-ai-chip" data-prompt="ما هي طرق الدفع المتاحة؟">طرق الدفع</button>
                </div>

                <form id="mq-ai-page-form" class="mq-ai-form" autocomplete="off">
                    <input type="text"
                           id="mq-ai-page-input"
                           class="mq-ai-input"
                           maxlength="2000"
                           placeholder="{{ labels('front_messages.ai_assistant_placeholder', 'اسأل عن منتج، سعر، شحن، أو سياسة الإرجاع...') }}"
                           aria-label="{{ labels('front_messages.ai_assistant_placeholder', 'اسأل عن منتج، سعر، شحن، أو سياسة الإرجاع...') }}" />
                    <button type="submit" id="mq-ai-page-send-btn" class="mq-ai-btn">
                        <span>{{ labels('front_messages.ai_assistant_send', 'إرسال') }}</span>
                    </button>
                </form>
            </section>

            <aside class="mq-ai-aside-card">
                <h2 style="font-size: 1.08rem; font-weight: 800; color: var(--mq-pine); margin-bottom: 12px;">
                    {{ $isRtl ? 'كيف أستفيد من المساعد الذكي؟' : 'How Can the Assistant Help?' }}
                </h2>
                <ul class="list-unstyled d-flex flex-column gap-3 mb-4" style="font-size: 0.9rem; color: var(--mq-ink-soft); line-height: 1.6;">
                    <li class="d-flex gap-2 align-items-start">
                        <span style="color: var(--mq-emerald-dark); font-weight: 800;">✓</span>
                        <span>{{ $isRtl ? 'البحث المباشر في كتالوج مقترن ستور مع عرض السعر والخصم وزر الطلب الفوري.' : 'Instant catalog search with live pricing, discounts, and Order Now links.' }}</span>
                    </li>
                    <li class="d-flex gap-2 align-items-start">
                        <span style="color: var(--mq-emerald-dark); font-weight: 800;">✓</span>
                        <span>{{ $isRtl ? 'الإجابة الدقيقة عن سياسات الشحن والإرجاع والدفع المتاحة في المتجر.' : 'Accurate answers on store shipping, returns, and payment policies.' }}</span>
                    </li>
                    <li class="d-flex gap-2 align-items-start">
                        <span style="color: var(--mq-emerald-dark); font-weight: 800;">✓</span>
                        <span>{{ $isRtl ? 'يدعم المتابعة الذكية للسؤال السابق (مثل: كم سعره؟) مع ثلاث لهجات عربية.' : 'Context-aware follow-ups across MSA, Egyptian, and Gulf Arabic.' }}</span>
                    </li>
                </ul>

                @if (!empty($config->promotions_text))
                    <div style="background: var(--mq-pine-light); border: 1px solid rgba(15, 76, 58, 0.2); border-radius: 12px; padding: 14px;">
                        <div style="font-size: 0.82rem; font-weight: 800; color: var(--mq-pine); margin-bottom: 4px;">
                            {{ $isRtl ? 'عروض حالية' : 'Active Promotions' }}
                        </div>
                        <p class="mb-0" style="font-size: 0.86rem; color: var(--mq-ink);">{{ $config->promotions_text }}</p>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</div>

<script>
    (function () {
        function initFullAiPage() {
            var pageEl = document.getElementById('mq-ai-fullpage');
            if (!pageEl || pageEl.dataset.bound === '1') return;
            pageEl.dataset.bound = '1';

            var messagesBox = document.getElementById('mq-ai-page-messages');
            var form = document.getElementById('mq-ai-page-form');
            var input = document.getElementById('mq-ai-page-input');
            var sendBtn = document.getElementById('mq-ai-page-send-btn');
            var clearBtn = document.getElementById('mq-ai-page-clear-btn');
            var dialectBtns = pageEl.querySelectorAll('.mq-ai-dialect-btn');
            var chipBtns = pageEl.querySelectorAll('.mq-ai-chip');

            function getSessionId() {
                var userId = pageEl.getAttribute('data-user-id') || '';
                if (userId) return 'user:' + userId;
                try {
                    var key = 'mq_ai_session_id';
                    var val = localStorage.getItem(key);
                    if (!val) {
                        val = 'web_' + Math.random().toString(36).slice(2, 12) + Date.now().toString(36);
                        localStorage.setItem(key, val);
                    }
                    return val;
                } catch (e) {
                    return 'web_guest_session';
                }
            }

            var currentDialect = (function () {
                try {
                    return localStorage.getItem('mq_ai_dialect') || pageEl.getAttribute('data-default-dialect') || 'msa';
                } catch (e) {
                    return pageEl.getAttribute('data-default-dialect') || 'msa';
                }
            })();

            function updateDialectUi() {
                dialectBtns.forEach(function (b) {
                    b.classList.toggle('is-active', b.getAttribute('data-dialect') === currentDialect);
                });
            }
            updateDialectUi();

            function escapeHtml(str) {
                return String(str || '').replace(/[&<>"']/g, function (c) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
                });
            }

            function renderMsg(msg) {
                var wrap = document.createElement('div');
                wrap.className = 'mq-ai-msg ' + (msg.role === 'user' ? 'is-user' : 'is-assistant') + (msg.blocked ? ' is-blocked' : '');

                var bubble = document.createElement('div');
                bubble.className = 'mq-ai-bubble';
                bubble.textContent = msg.content || '';
                wrap.appendChild(bubble);

                if (Array.isArray(msg.products) && msg.products.length > 0) {
                    var grid = document.createElement('div');
                    grid.className = 'mq-ai-products-grid';
                    var fallbackImg = pageEl.getAttribute('data-fallback-img') || '/assets/img/default_full_logo.png';
                    var orderLabel = pageEl.getAttribute('data-order-label') || 'اطلب الآن';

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

            function renderWelcome() {
                if (messagesBox.children.length === 0) {
                    messagesBox.appendChild(renderMsg({
                        role: 'assistant',
                        content: pageEl.getAttribute('data-welcome') || 'أهلاً بك في متجر مقترن!'
                    }));
                }
            }

            async function loadHistory() {
                try {
                    var res = await fetch(pageEl.getAttribute('data-history-url') + '?session_id=' + encodeURIComponent(getSessionId()), {
                        headers: { 'Accept': 'application/json' }
                    });
                    var json = await res.json();
                    messagesBox.innerHTML = '';
                    if (json && Array.isArray(json.messages) && json.messages.length > 0) {
                        json.messages.forEach(function (m) {
                            messagesBox.appendChild(renderMsg(m));
                        });
                    } else {
                        renderWelcome();
                    }
                    messagesBox.scrollTop = messagesBox.scrollHeight;
                } catch (e) {
                    renderWelcome();
                }
            }

            async function sendMessage(text) {
                var trimmed = (text || '').trim();
                if (!trimmed) return;
                messagesBox.appendChild(renderMsg({ role: 'user', content: trimmed }));
                input.value = '';
                sendBtn.disabled = true;

                var typingEl = document.createElement('div');
                typingEl.className = 'mq-ai-typing';
                typingEl.innerHTML = '<span></span><span></span><span></span>';
                messagesBox.appendChild(typingEl);
                messagesBox.scrollTop = messagesBox.scrollHeight;

                try {
                    var res = await fetch(pageEl.getAttribute('data-chat-url'), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({
                            message: trimmed,
                            session_id: getSessionId(),
                            store_id: pageEl.getAttribute('data-store-id') ? Number(pageEl.getAttribute('data-store-id')) : null,
                            dialect: currentDialect
                        })
                    });
                    var json = await res.json();
                    typingEl.remove();

                    if (!res.ok || json.error) {
                        messagesBox.appendChild(renderMsg({
                            role: 'assistant',
                            content: (json && json.message) ? json.message : 'تعذر تنفيذ الطلب الآن.',
                            blocked: true
                        }));
                    } else if (json.data) {
                        messagesBox.appendChild(renderMsg({
                            role: 'assistant',
                            content: json.data.reply,
                            products: json.data.products || [],
                            blocked: !!json.data.blocked
                        }));
                    }
                } catch (e) {
                    typingEl.remove();
                    messagesBox.appendChild(renderMsg({
                        role: 'assistant',
                        content: 'تعذر الاتصال بالخادم حالياً.',
                        blocked: true
                    }));
                } finally {
                    sendBtn.disabled = false;
                    messagesBox.scrollTop = messagesBox.scrollHeight;
                }
            }

            dialectBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    currentDialect = btn.getAttribute('data-dialect') || 'msa';
                    try { localStorage.setItem('mq_ai_dialect', currentDialect); } catch (e) {}
                    updateDialectUi();
                });
            });

            chipBtns.forEach(function (chip) {
                chip.addEventListener('click', function () {
                    sendMessage(chip.getAttribute('data-prompt') || chip.textContent);
                });
            });

            clearBtn.addEventListener('click', async function () {
                try {
                    await fetch(pageEl.getAttribute('data-clear-url') + '?session_id=' + encodeURIComponent(getSessionId()), {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json' }
                    });
                } catch (e) {}
                messagesBox.innerHTML = '';
                renderWelcome();
            });

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                sendMessage(input.value);
            });

            loadHistory();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initFullAiPage);
        } else {
            initFullAiPage();
        }
        document.addEventListener('livewire:navigated', initFullAiPage);
    })();
</script>

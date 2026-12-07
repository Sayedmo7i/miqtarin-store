@props(['endpoint'])

<div class="card p-4 mb-4 border-0 shadow-sm" id="mq-magic-product-card"
     style="border-inline-start: 4px solid #0F4C3A !important; background: linear-gradient(135deg, rgba(15, 76, 58, 0.04) 0%, rgba(34, 197, 94, 0.04) 100%);">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h6 class="mb-1 fw-bold d-flex align-items-center gap-2" style="color: #0F4C3A;">
                <span class="badge" style="background: #F6C667; color: #1F2937;">AI</span>
                <span>{{ labels('admin_labels.magic_product_input', 'الإدخال السحري للمنتج بالذكاء الاصطناعي') }}</span>
            </h6>
            <p class="text-muted small mb-0">
                {{ labels('admin_labels.magic_product_input_hint', 'الصق نص المورد أو رسالة واتساب غير منظمة (عربي أو إنجليزي) وسيتم استخراج الاسم والوصف والسعر والمخزون والأبعاد والوسوم تلقائياً.') }}
            </p>
        </div>
        <button type="button" id="mq-magic-sample-btn" class="btn btn-sm btn-outline-secondary">
            إدراج نص تجريبي
        </button>
    </div>

    <div class="mb-3">
        <textarea id="mq-magic-raw-text" class="form-control" rows="4"
            placeholder="مثال: سماعة بلوتوث لاسلكية برو X9 عزل ضوضاء احترافي - السعر قبل الخصم 1500 جنيه وبعد الخصم 1199 جنيه - الكمية المتوفرة 40 قطعة - الوزن 250 جرام - الأبعاد 18x12x6 سم - ضمان سنة كاملة - كود المنتج AUDIO-X9"></textarea>
    </div>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <button type="button" id="mq-magic-analyze-btn" class="btn px-4 text-white fw-semibold"
            style="background-color: #0F4C3A; border-radius: 8px; min-height: 44px;">
            <i class="bx bx-magic-wand me-1"></i>
            <span>{{ labels('admin_labels.magic_product_analyze', 'تعبئة تلقائية بالذكاء الاصطناعي') }}</span>
        </button>
        <span id="mq-magic-status" class="small text-muted"></span>
    </div>

    <div id="mq-magic-audit-card" class="mt-3 p-3 rounded border d-none" style="background: var(--bs-body-bg, #ffffff);">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div class="fw-bold" style="color: #0F4C3A;">
                {{ labels('admin_labels.magic_product_audit_title', 'تدقيق الحقول الذكي (Smart Audit)') }}
            </div>
            <span id="mq-magic-completion-badge" class="badge rounded-pill" style="background: rgba(15, 76, 58, 0.12); color: #0F4C3A;"></span>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="small fw-bold mb-1" style="color: #16A34A;">حقول تمت تعبئتها بنجاح</div>
                <ul id="mq-magic-filled-list" class="list-unstyled small mb-0 d-flex flex-column gap-1"></ul>
            </div>
            <div class="col-md-6">
                <div class="small fw-bold mb-1" style="color: #D97706;">حقول تتطلب مراجعة أو إدخال يدوي</div>
                <ul id="mq-magic-warning-list" class="list-unstyled small mb-0 d-flex flex-column gap-1"></ul>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window._mqMagicInputBound) return;
        window._mqMagicInputBound = true;

        document.addEventListener('DOMContentLoaded', function () {
            var analyzeBtn = document.getElementById('mq-magic-analyze-btn');
            var sampleBtn = document.getElementById('mq-magic-sample-btn');
            var rawInput = document.getElementById('mq-magic-raw-text');
            var statusEl = document.getElementById('mq-magic-status');
            var auditCard = document.getElementById('mq-magic-audit-card');
            var completionBadge = document.getElementById('mq-magic-completion-badge');
            var filledList = document.getElementById('mq-magic-filled-list');
            var warningList = document.getElementById('mq-magic-warning-list');

            if (!analyzeBtn || !rawInput) return;

            sampleBtn?.addEventListener('click', function () {
                rawInput.value = 'سماعة رأس لاسلكية مقترن Studio Pro - عزل ضوضاء نشط وبطارية 40 ساعة\nالسعر قبل الخصم: 1850 جنيه\nسعر العرض بعد الخصم: 1490 جنيه\nالكمية المتوفرة: 35\nالوزن: 320 جرام\nالأبعاد: 20x16x8 سم\nضمان: 12 شهر\nSKU: MQ-ST-900';
            });

            function setInputValue(selector, val) {
                if (val === null || val === undefined || val === '') return;
                var el = document.querySelector(selector);
                if (!el) return;
                el.value = val;
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            }

            function setTinyOrTextarea(id, html) {
                if (!html) return;
                var el = document.getElementById(id);
                if (el) {
                    el.value = html;
                }
                if (window.tinymce) {
                    var editor = window.tinymce.get(id);
                    if (editor) {
                        editor.setContent(html);
                    }
                }
            }

            function escapeHtml(str) {
                return String(str || '').replace(/[&<>"']/g, function (c) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
                });
            }

            analyzeBtn.addEventListener('click', async function () {
                var rawText = (rawInput.value || '').trim();
                if (rawText.length < 5) {
                    statusEl.textContent = 'يرجى لصق نص المنتج أولاً (5 أحرف على الأقل).';
                    statusEl.style.color = '#DC2626';
                    return;
                }

                analyzeBtn.disabled = true;
                statusEl.textContent = 'جاري تحليل النص وتعبئة الحقول...';
                statusEl.style.color = '#0F4C3A';

                try {
                    var res = await fetch(@json($endpoint), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        },
                        body: JSON.stringify({ raw_text: rawText })
                    });

                    var json = await res.json();
                    if (!res.ok || json.error || !json.data) {
                        throw new Error((json && json.message) ? json.message : 'Request failed');
                    }

                    var fields = json.data.fields || {};
                    var audit = json.data.audit || {};

                    // 1. Names & short descriptions
                    setInputValue('#pro_input_text', fields.name_en || fields.name_ar);
                    setInputValue('#short_description', fields.short_description_en || fields.short_description_ar);
                    setInputValue('#translated_name_ar', fields.name_ar);
                    setInputValue('#translated_short_description_ar', fields.short_description_ar);
                    setInputValue('#translated_name_en', fields.name_en);
                    setInputValue('#translated_short_description_en', fields.short_description_en);

                    // 2. Descriptions (TinyMCE + textarea)
                    setTinyOrTextarea('pro_input_description', fields.description);
                    setTinyOrTextarea('extra_input_description', fields.extra_description);

                    // 3. Ensure simple_product pricing & stock section is activated if unset
                    var typeSelect = document.getElementById('product-type');
                    if (typeSelect && !typeSelect.value) {
                        typeSelect.value = 'simple_product';
                        typeSelect.dispatchEvent(new Event('change', { bubbles: true }));
                    }

                    // 4. Pricing, stock, dimensions, warranty
                    setInputValue('input[name="simple_price"]', fields.price);
                    setInputValue('input[name="simple_special_price"]', fields.special_price);
                    setInputValue('input[name="product_total_stock"]', fields.stock);
                    setInputValue('#weight', fields.weight);
                    setInputValue('#height', fields.height);
                    setInputValue('#breadth', fields.breadth);
                    setInputValue('#length', fields.length);
                    setInputValue('input[name="warranty_period"]', fields.warranty_period);
                    setInputValue('input[name="guarantee_period"]', fields.guarantee_period);

                    // 5. Tags (input + Tagify if initialized)
                    if (fields.tags) {
                        var tagsEl = document.getElementById('tags');
                        if (tagsEl) {
                            tagsEl.value = fields.tags;
                            if (tagsEl._tagify) {
                                tagsEl._tagify.removeAllTags();
                                tagsEl._tagify.addTags(fields.tags.split(',').map(function (t) { return t.trim(); }).filter(Boolean));
                            }
                            tagsEl.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    }

                    // 6. Smart Audit Card
                    var filledItems = Array.isArray(audit.filled_fields) ? audit.filled_fields : (Array.isArray(audit.filled) ? audit.filled : []);
                    var missingItems = Array.isArray(audit.missing_fields) ? audit.missing_fields : (Array.isArray(audit.warnings) ? audit.warnings : []);
                    var completionPercent = typeof audit.completion_percent === 'number' ? audit.completion_percent : null;

                    if (completionBadge) {
                        if (completionPercent !== null) {
                            completionBadge.textContent = 'اكتمال البيانات: ' + completionPercent + '%';
                            completionBadge.classList.remove('d-none');
                        } else {
                            completionBadge.classList.add('d-none');
                        }
                    }

                    filledList.innerHTML = filledItems.map(function (item) {
                        var label = item.label_ar || item.label_en || item.label || item.key || '';
                        var val = item.value !== undefined && item.value !== null ? item.value : (item.preview || '');
                        return '<li class="d-flex align-items-start gap-2"><span style="color:#16A34A;font-weight:700;">✔</span><span><strong>' +
                            escapeHtml(label) + ':</strong> ' + escapeHtml(val) + '</span></li>';
                    }).join('');

                    warningList.innerHTML = missingItems.map(function (item) {
                        var label = item.label_ar || item.label_en || item.label || item.key || '';
                        var reason = item.reason_ar || item.reason_en || item.message || '';
                        return '<li class="d-flex align-items-start gap-2"><span style="color:#D97706;font-weight:700;">⚠</span><span><strong>' +
                            escapeHtml(label) + ':</strong> ' + escapeHtml(reason) + '</span></li>';
                    }).join('');

                    auditCard.classList.remove('d-none');
                    statusEl.textContent = 'تمت تعبئة الحقول بنجاح (' + filledItems.length + ' حقول). راجع قسم الصور والتصنيف قبل الحفظ.';
                    statusEl.style.color = '#16A34A';
                } catch (err) {
                    statusEl.textContent = err.message || 'تعذر تحليل النص حالياً.';
                    statusEl.style.color = '#DC2626';
                } finally {
                    analyzeBtn.disabled = false;
                }
            });
        });
    })();
</script>

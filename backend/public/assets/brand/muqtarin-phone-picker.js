/**
 * MUQTARIN Smart Phone Picker
 * - Zero external CDN dependency
 * - Full RTL & Dark-Mode support
 * - Live country-code search (Arabic name, English name, ISO code, dial code)
 * - Automatic international prefix detection (+20, 0020, +966, 00966, Arabic-Indic digits)
 */
(function (window, document) {
    'use strict';

    var DIGIT_MAP = {
        '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4',
        '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9',
        '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4',
        '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9'
    };

    function normalizeDigits(str) {
        return String(str || '').replace(/[٠-٩۰-۹]/g, function (ch) {
            return DIGIT_MAP[ch] || ch;
        });
    }

    function detectInternational(rawValue, countries) {
        var normalized = normalizeDigits(rawValue).trim();
        var compact = normalized.replace(/[\s\-\(\)\.]+/g, '');
        if (!compact.startsWith('+') && !compact.startsWith('00')) {
            return null;
        }
        var stripped = compact.startsWith('+') ? compact.slice(1) : compact.slice(2);
        var digits = stripped.replace(/\D+/g, '');
        if (digits.length < 3) {
            return null;
        }

        var sorted = countries.slice().sort(function (a, b) {
            return String(b.dial).length - String(a.dial).length;
        });

        for (var i = 0; i < sorted.length; i++) {
            var dial = String(sorted[i].dial);
            if (digits.startsWith(dial)) {
                return {
                    country: sorted[i],
                    national: digits.slice(dial.length)
                };
            }
        }

        return null;
    }

    function initSmartPicker(root) {
        if (!root || root.dataset.mqPhoneInit === '1') {
            return;
        }
        root.dataset.mqPhoneInit = '1';

        var countries = [];
        try {
            countries = JSON.parse(root.dataset.countries || '[]');
        } catch (e) {
            countries = [];
        }
        if (!countries.length) {
            return;
        }

        var trigger = root.querySelector('[data-mq-phone-trigger]');
        var dropdown = root.querySelector('[data-mq-phone-dropdown]');
        var searchInput = root.querySelector('[data-mq-phone-search]');
        var listEl = root.querySelector('[data-mq-phone-list]');
        var flagEl = root.querySelector('[data-mq-phone-flag]');
        var dialEl = root.querySelector('[data-mq-phone-dial]');
        var hiddenDialInput = root.querySelector('[data-mq-phone-dial-input]');
        var phoneInput = root.querySelector('[data-mq-phone-input]');
        var badgeEl = root.querySelector('[data-mq-phone-detected]');
        var isRtl = root.getAttribute('dir') === 'rtl' || document.documentElement.getAttribute('dir') === 'rtl';

        if (!trigger || !dropdown || !listEl || !phoneInput) {
            return;
        }

        function findByDial(dial) {
            var clean = String(dial || '').replace(/\D+/g, '');
            for (var i = 0; i < countries.length; i++) {
                if (String(countries[i].dial) === clean) {
                    return countries[i];
                }
            }
            return countries[0];
        }

        function selectCountry(country, showBadge) {
            if (!country) return;
            if (flagEl) flagEl.textContent = country.flag;
            if (dialEl) dialEl.textContent = '+' + country.dial;
            if (hiddenDialInput) {
                hiddenDialInput.value = country.dial;
                hiddenDialInput.dispatchEvent(new Event('input', { bubbles: true }));
                hiddenDialInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
            root.dataset.selectedDial = country.dial;
            if (badgeEl) {
                if (showBadge) {
                    var label = isRtl ? country.name_ar : country.name_en;
                    badgeEl.textContent = (isRtl ? 'تم التعرف تلقائياً: ' : 'Auto-detected: ') + country.flag + ' ' + label + ' (+' + country.dial + ')';
                    badgeEl.hidden = false;
                } else {
                    badgeEl.hidden = true;
                }
            }
        }

        function renderOptions(query) {
            var q = normalizeDigits(query || '').trim().toLowerCase().replace(/^\+/, '');
            listEl.innerHTML = '';

            var matches = countries.filter(function (c) {
                if (!q) return true;
                return (
                    String(c.name_ar || '').toLowerCase().indexOf(q) !== -1 ||
                    String(c.name_en || '').toLowerCase().indexOf(q) !== -1 ||
                    String(c.iso || '').toLowerCase().indexOf(q) !== -1 ||
                    String(c.dial || '').indexOf(q) !== -1
                );
            });

            if (!matches.length) {
                var empty = document.createElement('li');
                empty.className = 'mq-phone-empty';
                empty.textContent = isRtl ? 'لا توجد دولة مطابقة' : 'No matching country';
                listEl.appendChild(empty);
                return;
            }

            matches.forEach(function (country) {
                var li = document.createElement('li');
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'mq-phone-option';
                if (String(root.dataset.selectedDial) === String(country.dial)) {
                    btn.classList.add('is-active');
                }
                btn.innerHTML =
                    '<span class="mq-phone-opt-flag">' + country.flag + '</span>' +
                    '<span class="mq-phone-opt-name">' + (isRtl ? country.name_ar : country.name_en) + '</span>' +
                    '<span class="mq-phone-opt-dial" dir="ltr">+' + country.dial + '</span>';

                btn.addEventListener('click', function () {
                    selectCountry(country, false);
                    closeDropdown();
                    phoneInput.focus();
                });

                li.appendChild(btn);
                listEl.appendChild(li);
            });
        }

        function openDropdown() {
            dropdown.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            renderOptions(searchInput ? searchInput.value : '');
            if (searchInput) {
                setTimeout(function () { searchInput.focus(); }, 10);
            }
        }

        function closeDropdown() {
            dropdown.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
        }

        trigger.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (dropdown.hidden) {
                openDropdown();
            } else {
                closeDropdown();
            }
        });

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                renderOptions(searchInput.value);
            });
            searchInput.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closeDropdown();
                    trigger.focus();
                }
            });
        }

        document.addEventListener('click', function (e) {
            if (!root.contains(e.target)) {
                closeDropdown();
            }
        });

        function handlePhoneValueChange() {
            var raw = phoneInput.value || '';
            var converted = normalizeDigits(raw);
            var detected = detectInternational(converted, countries);
            if (detected && detected.national.length >= 4) {
                selectCountry(detected.country, true);
                phoneInput.value = detected.national;
                phoneInput.dispatchEvent(new Event('input', { bubbles: true }));
            } else if (converted !== raw) {
                phoneInput.value = converted;
                phoneInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }

        phoneInput.addEventListener('input', handlePhoneValueChange);
        phoneInput.addEventListener('paste', function () {
            setTimeout(handlePhoneValueChange, 0);
        });

        var initialDial = (hiddenDialInput && hiddenDialInput.value) || root.dataset.defaultDial || '20';
        selectCountry(findByDial(initialDial), false);
    }

    function initSelectEnhancers() {
        document.querySelectorAll('[data-mq-panel-phone-group]').forEach(function (group) {
            if (group.dataset.mqPanelInit === '1') return;
            group.dataset.mqPanelInit = '1';

            var selectEl = group.querySelector('select[name="country_code"]');
            var inputEl = group.querySelector('input[name="mobile"]');
            if (!selectEl || !inputEl) return;

            var codes = Array.prototype.map.call(selectEl.options, function (opt) {
                return { dial: String(opt.value || '').replace(/\D+/g, '') };
            }).filter(function (c) { return c.dial.length > 0; });

            function detectPanelPhone() {
                var raw = inputEl.value || '';
                var converted = normalizeDigits(raw);
                var detected = detectInternational(converted, codes);
                if (detected && detected.national.length >= 4) {
                    selectEl.value = detected.country.dial;
                    inputEl.value = detected.national;
                } else if (converted !== raw) {
                    inputEl.value = converted;
                }
            }

            inputEl.addEventListener('input', detectPanelPhone);
            inputEl.addEventListener('paste', function () {
                setTimeout(detectPanelPhone, 0);
            });
        });
    }

    function bootAll() {
        document.querySelectorAll('[data-mq-smart-phone]').forEach(initSmartPicker);
        initSelectEnhancers();
    }

    window.MuqtarinPhonePicker = {
        boot: bootAll,
        normalizeDigits: normalizeDigits,
        detectInternational: detectInternational
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootAll);
    } else {
        bootAll();
    }
    document.addEventListener('livewire:navigated', bootAll);
    document.addEventListener('livewire:initialized', bootAll);
})(window, document);

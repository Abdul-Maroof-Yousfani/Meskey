{{-- Receipt Voucher (create / edit): amount fields me 3 digits ke baad comma, aur Enter se form save nahi hota.
     Amount fields (.bank-amount, .amount-input, .tax-amount, .net-amount) page pe aate hi text field ban jate hain
     aur comma ke saath dikhte hain. jQuery .val() / form.serialize() ko bina comma ka number milta hai, is liye
     page ki calculations, validation aur server ko jane wala data pehle jaisa hi rehta hai. --}}
<script>
    (function ($) {
        var FORM = '#rvForm';
        var AMOUNT_SEL = 'input.bank-amount, input.amount-input, input.tax-amount, input.net-amount';

        // 2700000.5 -> "2,700,000.50"
        window.rvFormatAmount = function (n) {
            var num = parseFloat(String(n).replace(/,/g, ''));
            if (isNaN(num)) num = 0;
            return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        };

        function isAmount(el) {
            return el && el.getAttribute && el.getAttribute('data-rv-amount') === '1';
        }

        // Raw text -> sirf digits aur ek dot (comma ke saath)
        function addCommas(raw) {
            raw = String(raw == null ? '' : raw).replace(/,/g, '');
            if (raw === '') return '';
            raw = raw.replace(/[^0-9.]/g, '');
            var dot = raw.indexOf('.');
            var intPart = dot === -1 ? raw : raw.slice(0, dot);
            var decPart = dot === -1 ? '' : '.' + raw.slice(dot + 1).replace(/\./g, '');
            intPart = intPart.replace(/^0+(?=\d)/, '');
            intPart = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            return intPart + decPart;
        }

        // jQuery .val(): amount field se bina comma; set karte waqt comma ke saath
        var prevHook = $.valHooks.text;
        $.valHooks.text = {
            get: function (el) {
                if (isAmount(el)) return el.value.replace(/,/g, '');
                return prevHook && prevHook.get ? prevHook.get(el) : undefined;
            },
            set: function (el, val) {
                if (isAmount(el)) {
                    el.value = addCommas(val);
                    return true;
                }
                return prevHook && prevHook.set ? prevHook.set(el, val) : undefined;
            }
        };

        // number field -> text field (number field me comma nahi lag sakta)
        function prepare(el) {
            if (isAmount(el)) return;
            var raw = el.value;
            el.setAttribute('data-rv-amount', '1');
            try { el.type = 'text'; } catch (e) { return; }
            el.setAttribute('inputmode', 'decimal');
            el.setAttribute('autocomplete', 'off');
            el.value = addCommas(raw);
        }

        function prepareIn(root) {
            var $root = $(root);
            if ($root.is(AMOUNT_SEL)) prepare($root[0]);
            $root.find(AMOUNT_SEL).each(function () { prepare(this); });
        }

        $(function () {
            var form = document.querySelector(FORM);
            if (!form) return;

            prepareIn(form);
            // Ajax se aane wali rows / nayi bank rows
            new MutationObserver(function (list) {
                list.forEach(function (m) {
                    m.addedNodes.forEach(function (node) {
                        if (node.nodeType === 1) prepareIn(node);
                    });
                });
            }).observe(form, { childList: true, subtree: true });

            // Type karte waqt comma lagao, cursor apni jagah rahe
            form.addEventListener('input', function (e) {
                var el = e.target;
                if (!isAmount(el) || el.readOnly) return;
                var pos = el.selectionStart || 0;
                var before = el.value.slice(0, pos).replace(/[^0-9.]/g, '').length;
                var formatted = addCommas(el.value);
                if (formatted === el.value) return;
                el.value = formatted;
                var p = 0, seen = 0;
                while (p < formatted.length && seen < before) {
                    if (/[0-9.]/.test(formatted[p])) seen++;
                    p++;
                }
                try { el.setSelectionRange(p, p); } catch (err) { }
            }, true);

            // Enter se form save na ho (sirf Save button se); textarea me Enter chalta rahe
            form.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter' && e.keyCode !== 13) return;
                var t = e.target;
                if (!t || t.tagName === 'TEXTAREA' || t.tagName === 'BUTTON') return;
                if (t.tagName === 'INPUT' && /^(submit|button|reset)$/i.test(t.type)) return;
                e.preventDefault();
            });
        });
    })(window.jQuery);
</script>

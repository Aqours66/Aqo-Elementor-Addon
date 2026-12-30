/* Form widget, Elementor editor only: turns the "Field Key" box of a conditional-logic rule
   into a dropdown listing the other fields of the same form. The real text input stays in the
   panel (hidden), so the saved value is always the field key and nothing breaks if this script
   does not run. The list is rebuilt whenever the dropdown is opened, so renamed fields show up. */
(function ($) {
    'use strict';

    var TEXT = window.ImagintFormEditor || {};

    function clean(k) {
        return String(k || '').toLowerCase().replace(/-/g, '_').replace(/[^a-z0-9_]/g, '');
    }

    function slug(s) {
        var t = String(s || '').trim();
        if (t.normalize) t = t.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        return t.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    }

    function get(model, name) {
        return model && model.get ? model.get(name) : undefined;
    }

    /* The fields of the form being edited, with the key each one gets on the server
       (same steps as Imagint_Form_Handler::normalize_fields). */
    function currentFields() {
        var list = [];
        try {
            var settings = elementor.getPanelView().getCurrentPageView().model.get('settings');
            var rows = settings.get('fields');
            var used = {};

            rows.each(function (row, i) {
                var type = get(row, 'field_type') || 'text';
                if (type === 'step') return; // a Step Break holds no value (its row still counts for the numbering below)
                var label = String(get(row, 'label') || '').replace(/<[^>]*>/g, '').trim();
                var key = clean(get(row, 'field_key'));
                if (!key) key = clean(slug(label));
                if (!key) key = 'field_' + (i + 1);
                var base = key;
                var n = 2;
                while (used[key]) key = base + '_' + n++;
                used[key] = true;
                list.push({ key: key, label: label || type, type: type, index: i });
            });
        } catch (e) { /* panel not ready */ }
        return list;
    }

    function enhance(input) {
        if (input.getAttribute('data-imagint-cond')) return;
        input.setAttribute('data-imagint-cond', '1');

        var select = document.createElement('select');
        select.className = 'imagint-cond-select';
        select.style.width = '100%';
        input.parentNode.insertBefore(select, input.nextSibling);
        input.style.display = 'none';

        var signature = '';

        function ownIndex() {
            var row = $(input).closest('.elementor-repeater-fields');
            return row.length ? row.index() : -1;
        }

        function fill() {
            var own = ownIndex();
            var value = input.value;
            var fields = currentFields().filter(function (f) { return f.index !== own; });
            var sig = value + '|' + own + '|' + fields.map(function (f) { return f.key + ':' + f.label; }).join(',');
            if (sig === signature) return;
            signature = sig;

            select.textContent = '';
            var first = document.createElement('option');
            first.value = '';
            first.textContent = TEXT.choose || '— Choose a field —';
            select.appendChild(first);

            var found = false;
            fields.forEach(function (f) {
                var o = document.createElement('option');
                o.value = f.key;
                o.textContent = f.label + ' (' + f.key + ')';
                if (f.key === value) found = true;
                select.appendChild(o);
            });

            // A saved key that no field has any more (renamed or deleted): keep it visible.
            if (value && !found) {
                var gone = document.createElement('option');
                gone.value = value;
                gone.textContent = value + ' ' + (TEXT.missing || '(not found)');
                select.appendChild(gone);
            }
            select.value = value;
        }

        select.addEventListener('change', function () {
            input.value = select.value;
            $(input).trigger('input');
            signature = '';
        });
        ['mousedown', 'focus', 'mouseenter'].forEach(function (name) {
            select.addEventListener(name, fill);
        });

        fill();
    }

    function scan() {
        $('.imagint-cond-field input[data-setting]').each(function () {
            if (this.type === 'text') enhance(this);
        });
    }

    function boot() {
        var queued = false;
        var watch = function () {
            if (queued) return;
            queued = true;
            window.requestAnimationFrame(function () {
                queued = false;
                scan();
            });
        };
        new MutationObserver(watch).observe(document.body, { childList: true, subtree: true });
        scan();
    }

    if (window.elementor && elementor.hooks) {
        boot();
    } else {
        $(window).on('elementor:init', boot);
    }
})(jQuery);

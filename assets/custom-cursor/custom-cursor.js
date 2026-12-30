/* Custom Cursor: dot, follower, blend mode and hover states. Shows only over elements that turned it on. */
(function () {
    'use strict';

    const root = document.querySelector('.imagint-cursor');
    if (!root) return;

    // Only for a real mouse. Touch screens and pens keep their normal behaviour.
    const fine = window.matchMedia ? window.matchMedia('(hover: hover) and (pointer: fine)') : null;
    if (!fine || !fine.matches) {
        root.parentNode.removeChild(root);
        return;
    }

    const html = document.documentElement;
    const dot = root.querySelector('.imagint-cursor__dot');
    const follower = root.querySelector('.imagint-cursor__follower');
    const label = root.querySelector('.imagint-cursor__label');
    const media = root.querySelector('.imagint-cursor__media');
    let mediaTimer = 0;

    const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Look of the element the mouse is over (read from its data-cc-* attributes).
    let ease = 1;          // 1 = the follower sticks to the dot; smaller = lazier.
    let hoverScale = 1.8;
    let hoverOn = true;
    let hideNative = true;
    let zone = null;       // The element that turned the cursor on.

    // Links and buttons: the follower grows over them (when "Grow over links and buttons" is on).
    const HOVER_SEL = 'a, button, [role="button"], input[type="submit"], input[type="button"], label, summary, .elementor-button';

    // Places where the system cursor is the right one (text fields, video players, iframes).
    const NATIVE_SEL = 'iframe, video[controls], textarea, select, [contenteditable=""], [contenteditable="true"], ' +
        'input:not([type="button"]):not([type="submit"]):not([type="reset"]):not([type="image"]):not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="color"]):not([type="file"])';

    let x = 0;
    let y = 0;
    let fx = 0;
    let fy = 0;
    let started = false;
    let running = false;
    let current = { name: '', el: null };

    function textColorFor(color) {
        const m = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(color || '');
        if (!m) return '';
        let h = m[1];
        if (h.length === 3) h = h.replace(/./g, '$&$&');
        const lum = (0.299 * parseInt(h.slice(0, 2), 16) + 0.587 * parseInt(h.slice(2, 4), 16) + 0.114 * parseInt(h.slice(4, 6), 16)) / 255;
        return lum > 0.6 ? '#000' : '#fff';
    }

    function num(el, fallback) {
        const v = el ? parseFloat(el.getAttribute('data-imagint-cursor-scale')) : NaN;
        return isNaN(v) ? fallback : v;
    }

    // Image or icon inside the cursor (state "media").
    function setMedia(el) {
        window.clearTimeout(mediaTimer);
        if (!media) return;
        if (!el) {
            // Let it fade out before it is emptied.
            mediaTimer = window.setTimeout(function () { media.textContent = ''; }, 220);
            return;
        }
        media.textContent = '';
        const size = parseFloat(el.getAttribute('data-imagint-cursor-size')) || 32;
        const img = el.getAttribute('data-imagint-cursor-image');
        const icon = el.getAttribute('data-imagint-cursor-icon');
        if (img) {
            const i = document.createElement('img');
            i.src = img;
            i.alt = '';
            i.draggable = false;
            media.appendChild(i);
        } else if (icon) {
            const i = document.createElement('i');
            i.className = icon;
            i.setAttribute('aria-hidden', 'true');
            media.appendChild(i);
        }
        root.style.setProperty('--cc-media-size', size + 'px');
        const c = el.getAttribute('data-imagint-cursor-icon-color');
        if (c) root.style.setProperty('--cc-media-color', c);
        else root.style.removeProperty('--cc-media-color');
    }

    /* ---------- look of the current element ---------- */

    function applyZone(z) {
        zone = z;
        if (!z) return;

        const g = function (name, fallback) {
            const v = z.getAttribute('data-cc-' + name);
            return v === null || v === '' ? fallback : v;
        };

        const ringStyle = ['ring', 'filled', 'none'].indexOf(g('ring-style', 'ring')) > -1 ? g('ring-style', 'ring') : 'ring';
        root.classList.remove('imagint-cursor--ring', 'imagint-cursor--filled', 'imagint-cursor--none');
        root.classList.add('imagint-cursor--' + ringStyle);

        const ringColor = g('ring-color', '#ffffff');
        root.style.setProperty('--cc-dot', (parseInt(g('dot', '8'), 10) || 0) + 'px');
        root.style.setProperty('--cc-dot-color', g('dot-color', '#ffffff'));
        root.style.setProperty('--cc-ring', (parseInt(g('ring', '40'), 10) || 40) + 'px');
        root.style.setProperty('--cc-ring-color', ringColor);
        root.style.setProperty('--cc-ring-border', (parseInt(g('ring-border', '2'), 10) || 2) + 'px');
        root.style.setProperty('--cc-blend', g('blend', 'difference'));
        root.style.setProperty('--cc-label-color', textColorFor(ringColor) || '#000');

        // 0 = the follower sticks to the dot; 10 = very lazy.
        const delay = parseFloat(g('delay', '4'));
        ease = reduce || !(delay > 0) ? 1 : 0.4 / (1 + delay * 0.9);
        hoverScale = parseFloat(g('hover-scale', '1.8')) || 1.8;
        hoverOn = g('hover', 'yes') === 'yes';
        hideNative = g('hide-native', 'yes') === 'yes';
    }

    // The system cursor is hidden only while the mouse is inside an element that turned the cursor on.
    function syncNative() {
        html.classList.toggle('imagint-cursor-on', started && !!zone && hideNative);
    }

    /* ---------- movement ---------- */

    function tick() {
        running = false;
        fx += (x - fx) * ease;
        fy += (y - fy) * ease;
        if (Math.abs(x - fx) < 0.1 && Math.abs(y - fy) < 0.1) {
            fx = x;
            fy = y;
        } else {
            running = true;
        }
        dot.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0)';
        follower.style.transform = 'translate3d(' + fx + 'px,' + fy + 'px,0)';
        if (running) window.requestAnimationFrame(tick);
    }

    function schedule() {
        if (!running) {
            running = true;
            window.requestAnimationFrame(tick);
        }
    }

    function onMove(e) {
        if (e.pointerType && e.pointerType !== 'mouse') return;
        x = e.clientX;
        y = e.clientY;
        if (!started) {
            started = true;
            fx = x; // Appear at the pointer instead of flying in from the corner.
            fy = y;
            root.classList.add('is-active');
            refresh(e.target);
        }
        root.classList.add('is-visible');
        schedule();
    }

    /* ---------- hover states ---------- */

    function resolve(target, z) {
        const native = target.closest(NATIVE_SEL);
        if (native && z.contains(native)) return { name: 'native', el: null };
        const own = target.closest('[data-imagint-cursor]');
        if (own && z.contains(own)) return { name: own.getAttribute('data-imagint-cursor') || '', el: own };
        if (hoverOn) {
            try {
                const hit = target.closest(HOVER_SEL);
                if (hit && z.contains(hit)) return { name: 'grow', el: null };
            } catch (e) { /* ignored */ }
        }
        return { name: '', el: null };
    }

    function apply(st) {
        if (st.name === current.name && st.el === current.el) return;
        current = st;

        let ringScale = 1;
        let dotScale = 1;
        let text = '';

        switch (st.name) {
            case 'grow':
                ringScale = num(st.el, hoverScale);
                dotScale = 0.5;
                break;
            case 'shrink':
                ringScale = num(st.el, 0.5);
                break;
            case 'text':
                ringScale = num(st.el, 2.6);
                dotScale = 0;
                text = (st.el && st.el.getAttribute('data-imagint-cursor-text')) || '';
                break;
            case 'media':
                dotScale = 0;
                ringScale = st.el && st.el.getAttribute('data-imagint-cursor-ring') === 'yes' ? num(st.el, 1.6) : 1;
                break;
            default:
                break;
        }

        const keepRing = st.name === 'media' && st.el && st.el.getAttribute('data-imagint-cursor-ring') === 'yes';
        setMedia(st.name === 'media' ? st.el : null);
        root.setAttribute('data-media-ring', keepRing ? 'yes' : 'no');
        root.setAttribute('data-state', st.name || 'default');
        root.style.setProperty('--cc-ring-scale', String(ringScale));
        root.style.setProperty('--cc-dot-scale', String(dotScale));
        label.textContent = text;

        const color = st.el ? st.el.getAttribute('data-imagint-cursor-color') : '';
        if (color) {
            root.style.setProperty('--cc-ring-over', color);
            root.style.setProperty('--cc-dot-over', color);
            const label_color = textColorFor(color);
            if (label_color) root.style.setProperty('--cc-label-color-over', label_color);
        } else {
            root.style.removeProperty('--cc-ring-over');
            root.style.removeProperty('--cc-dot-over');
            root.style.removeProperty('--cc-label-color-over');
        }

        root.classList.toggle('is-off', st.name === 'hide' || st.name === 'native' || st.name === 'outside');
        html.classList.toggle('imagint-cursor-native', st.name === 'native');
    }

    // Works out which element's cursor applies under the mouse (or none) and updates the cursor.
    function refresh(target) {
        const z = target && target.closest ? target.closest('[data-imagint-cursor-on]') : null;
        if (z !== zone) {
            const wasOutside = !zone;
            applyZone(z);
            current = { name: '__zone__', el: null }; // Forces apply() to run for the new element.
            if (z && wasOutside) {
                fx = x; // Appear at the pointer when entering from outside.
                fy = y;
            }
            syncNative();
        }
        apply(z ? resolve(target, z) : { name: 'outside', el: null });
    }

    function onOver(e) {
        if (started) refresh(e.target);
    }

    function setDown(v) {
        root.style.setProperty('--cc-down', String(v));
    }

    function onLeave() {
        root.classList.remove('is-visible');
    }

    function onEnter() {
        if (started) root.classList.add('is-visible');
    }

    document.addEventListener('pointermove', onMove, { passive: true });
    document.addEventListener('mouseover', onOver, { passive: true });
    document.addEventListener('mousedown', function () { setDown(0.85); }, { passive: true });
    document.addEventListener('mouseup', function () { setDown(1); }, { passive: true });
    window.addEventListener('blur', function () { setDown(1); });
    html.addEventListener('mouseleave', onLeave);
    html.addEventListener('mouseenter', onEnter);

    // A mouse unplugged or a tablet docked: fall back to the system cursor.
    function onFineChange() {
        const on = fine.matches;
        root.classList.toggle('is-active', on && started);
        if (!on) html.classList.remove('imagint-cursor-on', 'imagint-cursor-native');
        else syncNative();
    }
    if (fine.addEventListener) fine.addEventListener('change', onFineChange);
    else if (fine.addListener) fine.addListener(onFineChange);
})();

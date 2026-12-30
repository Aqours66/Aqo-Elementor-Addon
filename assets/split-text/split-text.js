/**
 * Imagint Split Text Reveal
 *
 * Splits the text inside a widget or container into characters, words or lines
 * and animates the pieces in when the element scrolls into view.
 *
 *  - Inline tags (links, bold, line breaks) are kept; only text is split.
 *  - Screen readers get the original text (a hidden copy); the split pieces are aria-hidden.
 *  - "Lines" animates the words that sit on the same line together, and re-measures
 *    when the window is resized or the fonts finish loading.
 *  - Respects "reduce motion": the text is simply shown, nothing is split.
 */
(function (root, factory) {
    'use strict';
    var api = factory();
    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    }
    root.ImagintSplitText = api;
    if (typeof window !== 'undefined' && typeof document !== 'undefined' && root.jQuery) {
        api.boot(root.jQuery);
    }
})(typeof window !== 'undefined' ? window : globalThis, function () {
    'use strict';

    var DEFAULT_SELECTOR = 'h1,h2,h3,h4,h5,h6,p,li,blockquote,figcaption,.elementor-heading-title,.elementor-button-text';
    var SKIP_TAGS = { SCRIPT: 1, STYLE: 1, SVG: 1, IMG: 1, IFRAME: 1, VIDEO: 1, AUDIO: 1, CANVAS: 1, TEXTAREA: 1, SELECT: 1, NOSCRIPT: 1, BR: 1, WBR: 1 };

    var EASE = {
        'expo-out': 'cubic-bezier(.16,1,.3,1)',
        'smooth': 'cubic-bezier(.22,1,.36,1)',
        'ease-out': 'cubic-bezier(0,0,.2,1)',
        'ease-in-out': 'cubic-bezier(.65,0,.35,1)',
        'back-out': 'cubic-bezier(.34,1.56,.64,1)',
        'linear': 'linear'
    };

    /* ------------------------------------------------------------------
     * Pure helpers (these are unit-tested in Node)
     * ---------------------------------------------------------------- */

    /** Cut a string into words and the white space between them: [{ t, ws }]. */
    function splitWords(str) {
        var out = [];
        var parts = String(str).split(/(\s+)/);
        for (var i = 0; i < parts.length; i++) {
            if (parts[i] === '') continue;
            out.push({ t: parts[i], ws: /^\s+$/.test(parts[i]) });
        }
        return out;
    }

    /** Cut a word into letters. Keeps emoji and accented letters in one piece when the browser can. */
    function splitChars(str) {
        str = String(str);
        if (typeof Intl !== 'undefined' && Intl.Segmenter) {
            try {
                var seg = new Intl.Segmenter(undefined, { granularity: 'grapheme' });
                var out = [];
                var it = seg.segment(str)[Symbol.iterator]();
                for (var n = it.next(); !n.done; n = it.next()) out.push(n.value.segment);
                return out;
            } catch (e) { /* fall through */ }
        }
        return Array.from(str);
    }

    /** A small seeded random number generator, so "random" order is the same on every visit. */
    function seeded(seed) {
        var s = (seed >>> 0) || 1;
        return function () {
            s = (s + 0x6D2B79F5) >>> 0;
            var t = s;
            t = Math.imul(t ^ (t >>> 15), t | 1);
            t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
            return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
        };
    }

    /**
     * The position in the animation of each of n pieces (0 plays first).
     * order: forward | backward | center | edges | random
     */
    function positions(n, order, seed) {
        var p = [], i;
        if (n <= 0) return p;
        var mid = (n - 1) / 2;
        switch (order) {
            case 'backward':
                for (i = 0; i < n; i++) p.push(n - 1 - i);
                break;
            case 'center':
                for (i = 0; i < n; i++) p.push(Math.abs(i - mid) * 2);
                break;
            case 'edges':
                for (i = 0; i < n; i++) p.push((n - 1) - Math.abs(i - mid) * 2);
                break;
            case 'random':
                var idx = [];
                for (i = 0; i < n; i++) idx.push(i);
                var rnd = seeded(seed || 7);
                for (i = n - 1; i > 0; i--) {
                    var j = Math.floor(rnd() * (i + 1));
                    var tmp = idx[i]; idx[i] = idx[j]; idx[j] = tmp;
                }
                p = idx;
                break;
            default:
                for (i = 0; i < n; i++) p.push(i);
        }
        return p;
    }

    /**
     * Seconds between two neighbouring pieces. A long paragraph never takes
     * longer than maxTotal seconds from the first piece to the last.
     */
    function stepFor(n, stepMs, maxTotal) {
        if (n <= 1) return 0;
        var step = Math.max(0, stepMs) / 1000;
        if (maxTotal > 0) step = Math.min(step, maxTotal / (n - 1));
        return step;
    }

    /** Which line (0, 1, 2 ...) each piece is on, from its top offset. */
    function lineIndexes(tops, tolerance) {
        tolerance = tolerance == null ? 4 : tolerance;
        var lines = [];
        var out = [];
        for (var i = 0; i < tops.length; i++) {
            var found = -1;
            for (var k = 0; k < lines.length; k++) {
                if (Math.abs(lines[k] - tops[i]) <= tolerance) { found = k; break; }
            }
            if (found === -1) {
                lines.push(tops[i]);
                found = lines.length - 1;
            }
            out.push(found);
        }
        // Number the lines from top to bottom, not in the order they were met.
        var order = lines.map(function (t, i) { return { t: t, i: i }; })
            .sort(function (a, b) { return a.t - b.t; });
        var rank = {};
        order.forEach(function (o, r) { rank[o.i] = r; });
        return out.map(function (f) { return rank[f]; });
    }

    function num(v, d) {
        if (v && typeof v === 'object' && 'size' in v) v = v.size;
        v = parseFloat(v);
        return isNaN(v) ? d : v;
    }

    /** Turn the Elementor settings of an element into a plain config. */
    function buildConfig(s) {
        s = s || {};
        var by = ['chars', 'words', 'lines'].indexOf(s.ist_by) !== -1 ? s.ist_by : 'words';
        return {
            by: by,
            effect: s.ist_effect || 'fade-up',
            duration: Math.max(0.05, num(s.ist_duration, 0.7)),
            stepMs: num(s.ist_stagger, by === 'chars' ? 30 : (by === 'lines' ? 120 : 70)),
            maxTotal: Math.max(0, num(s.ist_max_total, 1.6)),
            order: s.ist_order || 'forward',
            delay: Math.max(0, num(s.ist_delay, 0)),
            ease: EASE[s.ist_ease] || EASE.smooth,
            start: Math.min(100, Math.max(0, num(s.ist_start, 85))),
            repeat: s.ist_repeat === 'yes',
            selector: (s.ist_selector || '').trim() || DEFAULT_SELECTOR,
            respectMotion: s.ist_respect_motion !== 'no',
            distance: num(s.ist_distance, 0.6)
        };
    }

    /* ------------------------------------------------------------------
     * DOM work
     * ---------------------------------------------------------------- */

    function hasClass(el, c) {
        return el.classList && el.classList.contains(c);
    }

    /** Text nodes that still need splitting, in reading order. */
    function collectTextNodes(node, out) {
        for (var c = node.firstChild; c; c = c.nextSibling) {
            if (c.nodeType === 3) {
                if (/\S/.test(c.nodeValue)) out.push(c);
            } else if (c.nodeType === 1) {
                if (SKIP_TAGS[c.nodeName.toUpperCase()]) continue;
                if (hasClass(c, 'imagint-st-group') || hasClass(c, 'imagint-st-sr')) continue;
                collectTextNodes(c, out);
            }
        }
        return out;
    }

    function unit(doc, text) {
        var u = doc.createElement('span');
        u.className = 'imagint-st-u';
        var i = doc.createElement('span');
        i.className = 'imagint-st-i';
        i.textContent = text;
        u.appendChild(i);
        return u;
    }

    /** Replace one text node with: a hidden copy for screen readers + the split pieces. */
    function splitTextNode(doc, node, by, units) {
        var text = node.nodeValue;
        var frag = doc.createDocumentFragment();

        var sr = doc.createElement('span');
        sr.className = 'imagint-st-sr';
        sr.textContent = text;
        frag.appendChild(sr);

        var group = doc.createElement('span');
        group.className = 'imagint-st-group';
        group.setAttribute('aria-hidden', 'true');

        splitWords(text).forEach(function (w) {
            if (w.ws) {
                group.appendChild(doc.createTextNode(w.t));
                return;
            }
            if (by === 'chars') {
                var word = doc.createElement('span');
                word.className = 'imagint-st-w';
                splitChars(w.t).forEach(function (ch) {
                    var u = unit(doc, ch);
                    units.push(u);
                    word.appendChild(u);
                });
                group.appendChild(word);
            } else {
                var wu = unit(doc, w.t);
                units.push(wu);
                group.appendChild(wu);
            }
        });

        frag.appendChild(group);
        node.parentNode.replaceChild(frag, node);
    }

    /** The elements whose text gets split (the innermost matches). */
    function findTargets(root, selector) {
        var list = [];
        try {
            list = Array.prototype.slice.call(root.querySelectorAll(selector));
        } catch (e) {
            list = [];
        }
        if (root.matches && root.matches(selector)) list.unshift(root);
        var leaf = list.filter(function (el) {
            return !list.some(function (other) { return other !== el && el.contains(other); });
        });
        return leaf.length ? leaf : [root];
    }

    /** Set the delay of every piece. */
    function applyDelays(state) {
        var cfg = state.cfg;
        var units = state.units;
        var n = units.length;
        var pos, count;

        if (cfg.by === 'lines') {
            var tops = units.map(function (u) { return u.offsetTop; });
            var lines = lineIndexes(tops);
            count = lines.length ? Math.max.apply(null, lines) + 1 : 0;
            var lp = positions(count, cfg.order, 7);
            pos = lines.map(function (l) { return lp[l]; });
        } else {
            count = n;
            pos = positions(n, cfg.order, 7);
        }

        var step = stepFor(count, cfg.stepMs, cfg.maxTotal);
        for (var i = 0; i < n; i++) {
            units[i].style.setProperty('--st-d', (cfg.delay + pos[i] * step).toFixed(3) + 's');
        }
    }

    function init(el, cfg, win) {
        win = win || window;
        var doc = el.ownerDocument;

        if (el.getAttribute('data-st-init') === 'true') return;
        el.setAttribute('data-st-init', 'true');

        var reduce = cfg.respectMotion && win.matchMedia && win.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduce) {
            el.classList.add('imagint-st-ready', 'imagint-st-in');
            return;
        }

        var units = [];
        findTargets(el, cfg.selector).forEach(function (t) {
            collectTextNodes(t, []).forEach(function (n) {
                splitTextNode(doc, n, cfg.by, units);
            });
        });

        var state = { cfg: cfg, units: units };

        el.setAttribute('data-st-effect', cfg.effect);
        el.setAttribute('data-st-by', cfg.by);
        el.style.setProperty('--st-dur', cfg.duration + 's');
        el.style.setProperty('--st-ease', cfg.ease);
        el.style.setProperty('--st-dist', cfg.distance + 'em');

        applyDelays(state);
        el.classList.add('imagint-st-ready');

        if (!units.length) {
            el.classList.add('imagint-st-in');
            return;
        }

        // Re-measure the lines when the width or the fonts change.
        if (cfg.by === 'lines') {
            var lastW = el.offsetWidth;
            var timer;
            win.addEventListener('resize', function () {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    if (el.offsetWidth !== lastW) {
                        lastW = el.offsetWidth;
                        applyDelays(state);
                    }
                }, 200);
            });
            if (doc.fonts && doc.fonts.ready) {
                doc.fonts.ready.then(function () { applyDelays(state); });
            }
        }

        // Play when it scrolls into view.
        if (!('IntersectionObserver' in win)) {
            el.classList.add('imagint-st-in');
            return;
        }
        var margin = '0px 0px -' + (100 - cfg.start) + '% 0px';
        var io = new win.IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    el.classList.add('imagint-st-in');
                    if (!cfg.repeat) io.disconnect();
                } else if (cfg.repeat && entry.boundingClientRect.top > 0) {
                    // Below the screen again: get ready to play once more.
                    el.classList.remove('imagint-st-in');
                }
            });
        }, { rootMargin: margin, threshold: 0 });
        io.observe(el);
    }

    /* ------------------------------------------------------------------
     * Elementor glue
     * ---------------------------------------------------------------- */

    function boot($) {
        function readSettings($scope) {
            if (window.elementorFrontend && elementorFrontend.isEditMode()) {
                var cid = $scope.data('model-cid');
                var model = cid && elementorFrontend.config.elements.data[cid];
                if (!model) return null;
                var keys = elementorFrontend.config.elements.keys[model.attributes.widgetType || model.attributes.elType] || [];
                var settings = {};
                $.each(model.getActiveControls(), function (key) {
                    if (keys.indexOf(key) !== -1) settings[key] = model.attributes[key];
                });
                return settings;
            }
            return $scope.data('settings') || null;
        }

        function ready($scope) {
            var el = $scope && $scope[0];
            if (!el) return;
            var s = readSettings($scope);
            if (!s || s.ist_enable !== 'yes') return;
            init(el, buildConfig(s), window);
        }

        function hook() {
            elementorFrontend.hooks.addAction('frontend/element_ready/global', ready);
        }

        if (window.elementorFrontend && elementorFrontend.hooks) {
            hook();
        } else {
            $(window).on('elementor/frontend/init', hook);
        }
    }

    return {
        splitWords: splitWords,
        splitChars: splitChars,
        positions: positions,
        stepFor: stepFor,
        lineIndexes: lineIndexes,
        buildConfig: buildConfig,
        collectTextNodes: collectTextNodes,
        splitTextNode: splitTextNode,
        findTargets: findTargets,
        init: init,
        boot: boot,
        DEFAULT_SELECTOR: DEFAULT_SELECTOR
    };
});

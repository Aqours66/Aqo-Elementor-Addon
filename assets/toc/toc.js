/* Table of Contents */
(function ($) {
    'use strict';

    // Used when "Post content" is chosen; the first match in the page wins.
    const CONTENT_SELECTOR = '.imagint-post-content, .elementor-widget-theme-post-content, .entry-content';
    // Never listed: the table itself, theme header / footer areas, menus.
    const ALWAYS_EXCLUDE = '.imagint-toc, .imagint-toc-skip, [data-toc-ignore], .elementor-location-header, .elementor-location-footer, nav';

    const instances = [];

    function slugify(text) {
        let s = text.toLowerCase();
        if (/[\u00c0-\u024f]/.test(s)) {
            try {
                s = s.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            } catch (e) { /* old browser: keep the accents */ }
        }
        try {
            s = s.replace(new RegExp('[^\\p{L}\\p{N}]+', 'gu'), '-');
        } catch (e) {
            s = s.replace(/[^a-z0-9]+/g, '-');
        }
        return s.replace(/^-+|-+$/g, '').slice(0, 80);
    }

    function uniqueId(base) {
        const stem = base || 'section';
        let id = stem;
        let n = 2;
        while (document.getElementById(id)) {
            id = stem + '-' + n++;
        }
        return id;
    }

    function adminBarHeight() {
        const bar = document.getElementById('wpadminbar');
        if (!bar) return 0;
        return window.getComputedStyle(bar).position === 'fixed' ? bar.offsetHeight : 0;
    }

    function readConfig(root) {
        const d = root.dataset;
        const offset = parseInt(d.offset, 10);
        return {
            scope: d.scope || 'content',
            selector: d.selector || '',
            levels: d.levels || 'h2,h3',
            exclude: d.exclude || '',
            nested: d.nested !== 'no',
            ordered: d.ordered === 'yes',
            offset: isNaN(offset) ? 100 : offset,
            smooth: d.smooth !== 'no',
            spy: d.spy !== 'no',
            hash: d.hash !== 'no',
            min: Math.max(1, parseInt(d.min, 10) || 2),
            collapse: d.collapse || 'never',
            bp: parseInt(d.bp, 10) || 767,
            start: d.start === 'yes',
            close: d.close === 'yes'
        };
    }

    function findScope(cfg) {
        let el = null;
        try {
            if (cfg.scope === 'content') {
                el = document.querySelector(CONTENT_SELECTOR);
            } else if (cfg.scope === 'selector' && cfg.selector) {
                el = document.querySelector(cfg.selector);
            }
        } catch (e) {
            el = null; // A wrong selector falls back to the whole page.
        }
        return el || document.body;
    }

    function collect(cfg) {
        const scope = findScope(cfg);
        const items = [];
        let nodes;
        try {
            nodes = scope.querySelectorAll(cfg.levels);
        } catch (e) {
            nodes = [];
        }
        Array.prototype.forEach.call(nodes, function (h) {
            if (h.closest(ALWAYS_EXCLUDE)) return;
            if (cfg.exclude) {
                try {
                    if (h.matches(cfg.exclude) || h.closest(cfg.exclude)) return;
                } catch (e) { /* ignore a wrong selector */ }
            }
            const text = (h.textContent || '').replace(/\s+/g, ' ').trim();
            if (!text) return;
            if (!h.getClientRects().length) return; // hidden (closed tab, display:none ...)
            items.push({ el: h, text: text, level: parseInt(h.tagName.charAt(1), 10) });
        });
        return { scope: scope, items: items };
    }

    function Toc(root) {
        const cfg = readConfig(root);
        const isEditor = root.classList.contains('is-editor');
        const head = root.querySelector('.imagint-toc__head');
        const toggle = root.querySelector('.imagint-toc__toggle');
        const inner = root.querySelector('.imagint-toc__inner');

        let items = [];
        let links = [];
        let scopeEl = document.body;
        let activeIdx = -1;
        let lockUntil = 0;
        let ticking = false;
        let collapsible = false;
        let hashDone = false;
        let mq = null;

        function totalOffset() {
            return cfg.offset + adminBarHeight();
        }

        function applyMargins() {
            const m = totalOffset() + 'px';
            items.forEach(function (it) {
                it.el.style.scrollMarginTop = m;
            });
        }

        /* ---------- list ---------- */

        function makeList() {
            return document.createElement(cfg.ordered ? 'ol' : 'ul');
        }

        function makeItem(it) {
            const li = document.createElement('li');
            li.className = 'imagint-toc__item imagint-toc__item--h' + it.level;
            const a = document.createElement('a');
            a.className = 'imagint-toc__link';
            a.href = '#' + encodeURIComponent(it.id);
            a.textContent = it.text;
            li.appendChild(a);
            it.li = li;
            it.link = a;
            return li;
        }

        function buildList() {
            const rootList = makeList();
            rootList.className = 'imagint-toc__list';
            const stack = [{ level: 0, list: rootList }];

            items.forEach(function (it) {
                const li = makeItem(it);

                if (!cfg.nested) {
                    rootList.appendChild(li);
                    return;
                }

                // Climb back to the list that holds items of this level or higher.
                while (stack.length > 1 && stack[stack.length - 1].level > it.level) {
                    stack.pop();
                }
                const top = stack[stack.length - 1];

                if (!top.list.firstChild) {
                    top.level = it.level;
                    top.list.appendChild(li);
                } else if (it.level === top.level) {
                    top.list.appendChild(li);
                } else if (it.level > top.level) {
                    // Deeper than the previous entry: a sub-list under the last item.
                    const sub = makeList();
                    sub.className = 'imagint-toc__list';
                    top.list.lastElementChild.appendChild(sub);
                    stack.push({ level: it.level, list: sub });
                    sub.appendChild(li);
                } else {
                    // Shallower than the very first entry (e.g. h3 then h2).
                    top.level = it.level;
                    top.list.appendChild(li);
                }
            });

            return rootList;
        }

        function build() {
            const found = collect(cfg);
            scopeEl = found.scope;

            if (found.items.length < cfg.min) {
                if (isEditor) {
                    // Keep the sample entries so the widget can still be styled.
                    root.classList.remove('is-pending');
                    root.classList.add('is-ready');
                    return;
                }
                items = [];
                links = [];
                activeIdx = -1;
                root.classList.remove('is-pending');
                root.classList.add('is-empty');
                return;
            }

            items = found.items;
            items.forEach(function (it) {
                if (!it.el.id) {
                    it.el.id = uniqueId(slugify(it.text));
                }
                it.id = it.el.id;
            });

            const list = buildList();
            const old = inner.querySelector('.imagint-toc__list');
            if (old) {
                inner.replaceChild(list, old);
            } else {
                inner.appendChild(list);
            }
            links = items.map(function (it) {
                return it.link;
            });

            activeIdx = -1;
            applyMargins();
            root.classList.remove('is-pending', 'is-empty');
            root.classList.add('is-ready');
        }

        /* ---------- scroll-spy ---------- */

        function keepInView(link) {
            if (!inner || root.classList.contains('is-collapsed')) return;
            if (inner.scrollHeight <= inner.clientHeight + 1) return;
            const ir = inner.getBoundingClientRect();
            const lr = link.getBoundingClientRect();
            if (lr.top < ir.top) {
                inner.scrollTop -= ir.top - lr.top + 8;
            } else if (lr.bottom > ir.bottom) {
                inner.scrollTop += lr.bottom - ir.bottom + 8;
            }
        }

        function setActive(idx) {
            if (idx === activeIdx) return;
            if (activeIdx > -1 && items[activeIdx]) {
                items[activeIdx].li.classList.remove('is-active');
                items[activeIdx].link.removeAttribute('aria-current');
            }
            activeIdx = idx;
            if (idx > -1 && items[idx]) {
                items[idx].li.classList.add('is-active');
                items[idx].link.setAttribute('aria-current', 'location');
                keepInView(items[idx].link);
            }
        }

        function update() {
            ticking = false;
            if (!cfg.spy || !items.length || Date.now() < lockUntil) return;

            const off = totalOffset() + 4;
            let current = -1;
            for (let i = 0; i < items.length; i++) {
                if (items[i].el.getBoundingClientRect().top - off <= 0) {
                    current = i;
                } else {
                    break;
                }
            }

            // At the very bottom the last section wins, even if it is too short to reach the top.
            const doc = document.documentElement;
            if (window.innerHeight + (window.pageYOffset || doc.scrollTop || 0) >= doc.scrollHeight - 2) {
                current = items.length - 1;
            }

            // Scrolled past the end of the article (comments, footer ...): nothing is being read.
            if (scopeEl && scopeEl !== document.body && scopeEl.getBoundingClientRect().bottom <= off) {
                current = -1;
            }

            setActive(current);
        }

        function onScroll() {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(update);
            }
        }

        /* ---------- going to a heading ---------- */

        function goTo(idx) {
            const it = items[idx];
            if (!it) return;

            const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const behavior = cfg.smooth && !reduce ? 'smooth' : 'auto';

            // Freeze the highlight while the page glides so it does not flicker through every section.
            lockUntil = Date.now() + (behavior === 'smooth' ? 900 : 150);
            setActive(idx);
            it.el.scrollIntoView({ behavior: behavior, block: 'start' });

            if (cfg.hash && window.history && window.history.replaceState) {
                try {
                    window.history.replaceState(null, '', '#' + encodeURIComponent(it.id));
                } catch (e) { /* sandboxed frame */ }
            }

            if (!it.el.hasAttribute('tabindex')) {
                it.el.setAttribute('tabindex', '-1');
            }
            it.el.classList.add('imagint-toc-target');
            try {
                it.el.focus({ preventScroll: true });
            } catch (e) { /* ignore */ }

            window.setTimeout(update, lockUntil - Date.now() + 30);
        }

        function onClick(e) {
            const a = e.target.closest ? e.target.closest('a.imagint-toc__link') : null;
            if (!a || !root.contains(a)) return;
            e.preventDefault();
            const idx = links.indexOf(a);
            if (idx < 0) return;

            if (collapsible && cfg.close && !root.classList.contains('is-collapsed')) {
                // Fold it first and without animation: the table sits above the article on small
                // screens, so a slow fold would move the heading while the page is scrolling to it.
                root.classList.add('is-instant');
                setCollapsed(true);
                void root.offsetHeight;
                window.requestAnimationFrame(function () {
                    window.requestAnimationFrame(function () {
                        root.classList.remove('is-instant');
                    });
                });
            }
            goTo(idx);
        }

        function initialHash() {
            if (hashDone || isEditor) return;
            hashDone = true;
            const raw = window.location.hash;
            if (!raw || raw.length < 2) return;
            let id;
            try {
                id = decodeURIComponent(raw.slice(1));
            } catch (e) {
                return;
            }
            for (let i = 0; i < items.length; i++) {
                if (items[i].id === id) {
                    items[i].el.scrollIntoView({ behavior: 'auto', block: 'start' });
                    setActive(i);
                    return;
                }
            }
        }

        /* ---------- collapse ---------- */

        function setCollapsed(collapsed) {
            root.classList.toggle('is-collapsed', collapsed);
            if (toggle) toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        }

        function evaluateCollapse(initial) {
            const should = cfg.collapse === 'all' || (cfg.collapse === 'mobile' && !!mq && mq.matches);
            if (!initial && should === collapsible) return;
            collapsible = should;
            root.classList.toggle('is-collapsible', should);
            if (toggle) toggle.hidden = !should;
            // In the editor it stays open so the list can be styled.
            setCollapsed(should && cfg.start && !isEditor);
        }

        function onHeadClick(e) {
            if (!collapsible) return;
            if (e.target.closest && e.target.closest('a')) return;
            setCollapsed(!root.classList.contains('is-collapsed'));
        }

        /* ---------- lifecycle ---------- */

        function onResize() {
            applyMargins();
            onScroll();
        }

        function onLoad() {
            // Images and fonts change the page after first paint; headings may have appeared.
            const found = collect(cfg);
            if (found.items.length !== items.length) {
                build();
            } else {
                scopeEl = found.scope;
                applyMargins();
            }
            initialHash();
            update();
        }

        function onMq() {
            evaluateCollapse(false);
        }

        this.root = root;

        this.destroy = function () {
            window.removeEventListener('scroll', onScroll);
            window.removeEventListener('resize', onResize);
            window.removeEventListener('load', onLoad);
            if (mq) {
                if (mq.removeEventListener) mq.removeEventListener('change', onMq);
                else if (mq.removeListener) mq.removeListener(onMq);
            }
        };

        // Collapse setup
        if (cfg.collapse === 'mobile' && window.matchMedia) {
            mq = window.matchMedia('(max-width: ' + cfg.bp + 'px)');
            if (mq.addEventListener) mq.addEventListener('change', onMq);
            else if (mq.addListener) mq.addListener(onMq);
        }
        evaluateCollapse(true);
        if (head) head.addEventListener('click', onHeadClick);
        root.addEventListener('click', onClick);

        build();

        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onResize);
        if (document.readyState === 'complete') {
            window.setTimeout(onLoad, 0);
        } else {
            window.addEventListener('load', onLoad);
        }
        update();
    }

    function prune() {
        for (let i = instances.length - 1; i >= 0; i--) {
            if (!instances[i].root.isConnected) {
                instances[i].destroy();
                instances.splice(i, 1);
            }
        }
    }

    function initToc(root) {
        if (!root || root.dataset.tocReady === 'true') return;
        root.dataset.tocReady = 'true';
        prune(); // The editor re-renders the widget on every change; drop the old copies.
        instances.push(new Toc(root));
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_toc.default', function ($scope) {
            initToc($scope[0].querySelector('.imagint-toc'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);

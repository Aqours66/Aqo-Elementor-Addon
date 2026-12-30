/* Data Table: sorting, search and pagination on top of a server-rendered table */
(function (root) {
    'use strict';

    /**
     * Number in a cell such as "1,234.50", "RM 99", "-12" or "45%" (NaN when it is not a number).
     */
    function parseNumber(text) {
        var t = String(text == null ? '' : text).trim();
        if (!/^[+\-]?\s?(?:RM|[$\u20AC\u00A3\u00A5])?\s?[+\-]?[\d,]*\.?\d+\s?%?$/i.test(t)) return NaN;
        var n = parseFloat(t.replace(/[^0-9.\-]/g, ''));
        return isNaN(n) ? NaN : n;
    }

    /**
     * Sort order of two cells: numbers by value (and before text), text by natural order.
     */
    function compareValues(a, b) {
        var na = parseNumber(a);
        var nb = parseNumber(b);
        var aNum = !isNaN(na);
        var bNum = !isNaN(nb);
        if (aNum && bNum) return na - nb;
        if (aNum) return -1;
        if (bNum) return 1;
        var sa = String(a == null ? '' : a);
        var sb = String(b == null ? '' : b);
        if (sa === '' && sb !== '') return 1;
        if (sb === '' && sa !== '') return -1;
        return sa.localeCompare(sb, undefined, { numeric: true, sensitivity: 'base' });
    }

    /**
     * Page maths. Returns the (clamped) page, how many pages there are and the 1-based
     * first/last row numbers shown.
     */
    function paginate(total, perPage, page) {
        if (!perPage || perPage < 1) {
            return { page: 1, pages: 1, from: total ? 1 : 0, to: total };
        }
        var pages = Math.max(1, Math.ceil(total / perPage));
        var p = Math.min(Math.max(1, page | 0), pages);
        var from = total ? (p - 1) * perPage + 1 : 0;
        var to = Math.min(total, p * perPage);
        return { page: p, pages: pages, from: from, to: to };
    }

    function fill(tpl, vars) {
        return String(tpl).replace(/\{(\w+)\}/g, function (m, k) { return vars[k] != null ? vars[k] : m; });
    }

    function init(wrap) {
        if (!wrap || wrap.dataset.idtReady === 'true') return;
        var table = wrap.querySelector('.idt-table');
        var tbody = table && table.tBodies[0];
        if (!tbody) return;
        wrap.dataset.idtReady = 'true';

        var cfg = {};
        try { cfg = JSON.parse(wrap.getAttribute('data-config') || '{}'); } catch (e) { cfg = {}; }
        var t = cfg.i18n || {};
        var perPage = cfg.perPage | 0;

        var rows = Array.prototype.map.call(tbody.rows, function (tr, i) {
            var cells = Array.prototype.map.call(tr.cells, function (td) { return td.textContent.trim(); });
            return { el: tr, index: i, cells: cells, hay: cells.join(' ').toLowerCase() };
        });

        var searchInput = wrap.querySelector('.idt-search input');
        var info = wrap.querySelector('.idt-info');
        var pager = wrap.querySelector('.idt-pager');
        var prev = wrap.querySelector('.idt-prev');
        var next = wrap.querySelector('.idt-next');
        var sortBtns = wrap.querySelectorAll('.idt-sort');

        var state = { term: '', col: -1, dir: 0, page: 1 };

        // Sticky first column: show a soft edge only once the table has been scrolled sideways.
        var scroller = wrap.querySelector('.idt-scroll');
        if (scroller && wrap.classList.contains('idt-sc')) {
            var edge = function () { wrap.classList.toggle('is-scrolled-x', scroller.scrollLeft > 0); };
            scroller.addEventListener('scroll', edge, { passive: true });
            edge();
        }

        function visibleRows() {
            var term = state.term.toLowerCase();
            var list = term ? rows.filter(function (r) { return r.hay.indexOf(term) !== -1; }) : rows.slice();
            if (state.col >= 0 && state.dir !== 0) {
                list.sort(function (a, b) {
                    var c = compareValues(a.cells[state.col], b.cells[state.col]) * state.dir;
                    return c !== 0 ? c : a.index - b.index;
                });
            } else {
                list.sort(function (a, b) { return a.index - b.index; });
            }
            return list;
        }

        function render() {
            var list = visibleRows();
            var p = paginate(list.length, perPage, state.page);
            state.page = p.page;

            var shown = {};
            list.slice(p.from ? p.from - 1 : 0, p.to).forEach(function (r) { shown[r.index] = true; });

            // Re-append in sorted order, hiding what is not on this page.
            var frag = document.createDocumentFragment();
            list.forEach(function (r) { frag.appendChild(r.el); });
            rows.forEach(function (r) { if (list.indexOf(r) === -1) frag.appendChild(r.el); });
            tbody.appendChild(frag);
            rows.forEach(function (r) { r.el.hidden = !shown[r.index]; });

            if (info) {
                if (!list.length) info.textContent = t.none || '';
                else if (perPage && list.length > perPage) info.textContent = fill(t.info || '{from}-{to} / {total}', { from: p.from, to: p.to, total: list.length });
                else info.textContent = fill(t.infoAll || '{total}', { total: list.length });
            }
            if (pager) {
                pager.hidden = p.pages < 2;
                if (prev) prev.disabled = p.page <= 1;
                if (next) next.disabled = p.page >= p.pages;
            }
        }

        function setSort(btn) {
            var col = parseInt(btn.getAttribute('data-col'), 10);
            if (state.col === col) {
                state.dir = state.dir === 1 ? -1 : (state.dir === -1 ? 0 : 1);
            } else {
                state.col = col;
                state.dir = 1;
            }
            Array.prototype.forEach.call(sortBtns, function (b) {
                var th = b.closest('th');
                var on = parseInt(b.getAttribute('data-col'), 10) === state.col && state.dir !== 0;
                th.setAttribute('aria-sort', on ? (state.dir === 1 ? 'ascending' : 'descending') : 'none');
            });
            state.page = 1;
            render();
        }

        Array.prototype.forEach.call(sortBtns, function (b) {
            b.addEventListener('click', function () { setSort(b); });
        });

        if (searchInput) {
            var timer = null;
            searchInput.addEventListener('input', function () {
                root.clearTimeout(timer);
                timer = root.setTimeout(function () {
                    state.term = searchInput.value.trim();
                    state.page = 1;
                    render();
                }, 120);
            });
        }
        if (prev) prev.addEventListener('click', function () { state.page--; render(); });
        if (next) next.addEventListener('click', function () { state.page++; render(); });

        render();
    }

    function boot() {
        Array.prototype.forEach.call(document.querySelectorAll('.idt-wrap'), init);
    }

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { parseNumber: parseNumber, compareValues: compareValues, paginate: paginate, fill: fill };
    }

    if (typeof document !== 'undefined') {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', boot);
        } else {
            boot();
        }
        root.addEventListener('elementor/frontend/init', function () {
            if (root.elementorFrontend && root.elementorFrontend.hooks) {
                root.elementorFrontend.hooks.addAction('frontend/element_ready/imagint_data_table.default', function ($scope) {
                    var el = $scope && $scope[0] ? $scope[0].querySelector('.idt-wrap') : null;
                    if (el) {
                        el.removeAttribute('data-idt-ready');
                        init(el);
                    }
                });
            }
        });
    }
})(typeof window !== 'undefined' ? window : globalThis);

/* Charts: turns the server-rendered config into a Chart.js chart when it scrolls into view */
(function (root) {
    'use strict';

    function fmt(value, o) {
        if (value === null || value === undefined || isNaN(value)) return '';
        var n = Number(value).toLocaleString(undefined, { maximumFractionDigits: 2 });
        return (o.prefix || '') + n + (o.suffix || '');
    }

    /** "#6366f1" / "rgb(1,2,3)" / "rgba(1,2,3,.4)" with a new alpha. Anything else comes back unchanged. */
    function withAlpha(color, alpha) {
        var c = String(color || '').trim();
        var m;
        if ((m = /^#([0-9a-f]{3})$/i.exec(c))) {
            c = '#' + m[1].split('').map(function (x) { return x + x; }).join('');
        }
        if ((m = /^#([0-9a-f]{6})/i.exec(c))) {
            var n = parseInt(m[1], 16);
            return 'rgba(' + (n >> 16 & 255) + ',' + (n >> 8 & 255) + ',' + (n & 255) + ',' + alpha + ')';
        }
        if ((m = /^rgba?\(\s*([\d.]+)[\s,]+([\d.]+)[\s,]+([\d.]+)/i.exec(c))) {
            return 'rgba(' + m[1] + ',' + m[2] + ',' + m[3] + ',' + alpha + ')';
        }
        return color;
    }

    /**
     * The Chart.js configuration for one widget.
     *
     * cfg  = the JSON the widget printed (type, labels, datasets, palette, opts)
     * ctx  = { text, grid, font, resolve(color), reduceMotion }   (all optional)
     */
    function buildConfig(cfg, ctx) {
        ctx = ctx || {};
        var o = cfg.opts || {};
        var resolve = ctx.resolve || function (c) { return c; };
        var text = ctx.text || '#444';
        var grid = ctx.grid || 'rgba(128,128,128,.25)';
        var palette = (cfg.palette && cfg.palette.length ? cfg.palette : ['#6366f1']).map(resolve);
        var type = cfg.type;
        var round = type === 'pie' || type === 'doughnut' || type === 'polar';
        var horizontal = type === 'hbar';
        var lineLike = type === 'line' || type === 'area' || type === 'radar';
        var font = { size: o.fontSize || 13 };
        if (ctx.font) font.family = ctx.font;

        var chartType = { bar: 'bar', hbar: 'bar', line: 'line', area: 'line', pie: 'pie', doughnut: 'doughnut', radar: 'radar', polar: 'polarArea' }[type] || 'bar';

        var datasets = (cfg.datasets || []).map(function (set, i) {
            var base = set.color ? resolve(set.color) : palette[i % palette.length];
            var d = { label: set.label, data: set.data };
            if (round) {
                d.backgroundColor = cfg.labels.map(function (_, k) { return palette[k % palette.length]; });
                d.borderWidth = 2;
                d.borderColor = ctx.surface || '#fff';
            } else if (type === 'bar' || type === 'hbar') {
                d.backgroundColor = base;
                d.borderRadius = o.radius || 0;
                d.borderSkipped = false;
            } else {
                d.borderColor = base;
                d.borderWidth = 2.5;
                d.tension = o.smooth ? 0.4 : 0;
                d.pointRadius = o.points ? 4 : 0;
                d.pointHoverRadius = 6;
                d.pointBackgroundColor = base;
                d.spanGaps = true;
                if (type === 'area' || type === 'radar') {
                    d.fill = true;
                    d.backgroundColor = withAlpha(base, o.fillOpacity != null ? o.fillOpacity : 0.25);
                } else {
                    d.fill = false;
                    d.backgroundColor = base;
                }
            }
            return d;
        });

        function valueOf(item) {
            var p = item.parsed;
            if (typeof p === 'number') return p;
            if (p && p.r !== undefined) return p.r;
            if (horizontal) return p.x;
            return p.y;
        }

        var options = {
            responsive: true,
            maintainAspectRatio: false,
            font: font,
            animation: (o.animate && !ctx.reduceMotion) ? { duration: 900 } : false,
            plugins: {
                legend: {
                    display: !!o.legend,
                    position: o.legendPos || 'bottom',
                    labels: { color: text, usePointStyle: true, boxWidth: 8, font: font }
                },
                tooltip: {
                    callbacks: {
                        label: function (item) {
                            var name = item.dataset.label ? item.dataset.label + ': ' : '';
                            if (round) name = (item.label ? item.label + ': ' : '');
                            return name + fmt(valueOf(item), o);
                        }
                    }
                }
            }
        };

        if (type === 'radar' || type === 'polar') {
            options.scales = {
                r: {
                    beginAtZero: o.zero !== false,
                    grid: { color: grid, display: o.grid !== false },
                    angleLines: { color: grid, display: o.grid !== false },
                    pointLabels: { color: text, font: font },
                    ticks: {
                        color: text,
                        backdropColor: 'transparent',
                        callback: function (v) { return fmt(v, o); }
                    }
                }
            };
        } else if (!round) {
            var category = {
                stacked: !!o.stacked,
                grid: { display: false },
                ticks: { color: text, font: font },
                title: { display: !!(horizontal ? o.yTitle : o.xTitle), text: horizontal ? o.yTitle : o.xTitle, color: text, font: font }
            };
            var value = {
                stacked: !!o.stacked,
                beginAtZero: o.zero !== false,
                grid: { display: o.grid !== false, color: grid },
                border: { display: false },
                ticks: { color: text, font: font, callback: function (v) { return fmt(v, o); } },
                title: { display: !!(horizontal ? o.xTitle : o.yTitle), text: horizontal ? o.xTitle : o.yTitle, color: text, font: font }
            };
            options.scales = horizontal ? { x: value, y: category } : { x: category, y: value };
            if (horizontal) options.indexAxis = 'y';
            if (lineLike) options.interaction = { mode: 'index', intersect: false };
        }
        if (type === 'doughnut') options.cutout = (o.cutout || 62) + '%';

        return { type: chartType, data: { labels: cfg.labels, datasets: datasets }, options: options };
    }

    // Chart.js is not a script dependency of this file. It is fetched the first time a chart
    // is close to the screen (URL from window.imagintVendors.chart, printed by the plugin), so a
    // page that only has a chart far below the fold never downloads it. One request is shared
    // by every chart on the page.
    var chartLib = null;

    function loadChartLib() {
        if (root.Chart) return Promise.resolve();
        var url = root.imagintVendors && root.imagintVendors.chart;
        if (!url) return Promise.reject(new Error('Chart.js URL missing'));
        if (!chartLib) {
            chartLib = new Promise(function (resolve, reject) {
                var s = document.createElement('script');
                s.src = url;
                s.async = true;
                s.onload = function () { root.Chart ? resolve() : reject(new Error('Chart.js missing after load')); };
                s.onerror = function () { chartLib = null; s.parentNode && s.parentNode.removeChild(s); reject(new Error('Chart.js failed to load')); };
                document.head.appendChild(s);
            });
        }
        return chartLib;
    }

    function init(wrap) {
        if (!wrap || wrap.dataset.ichReady === 'true') return;
        var canvas = wrap.querySelector('canvas');
        if (!canvas) return;
        wrap.dataset.ichReady = 'true';

        var cfg;
        try { cfg = JSON.parse(wrap.getAttribute('data-config') || '{}'); } catch (e) { return; }
        if (!cfg.datasets || !cfg.labels) return;

        var reduce = root.matchMedia && root.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var chart = null;

        function resolveColor(c) {
            if (!c || c.indexOf('var(') !== 0) return c;
            var probe = document.createElement('span');
            probe.style.color = c;
            wrap.appendChild(probe);
            var out = root.getComputedStyle(probe).color;
            wrap.removeChild(probe);
            return out || c;
        }

        function context(animate) {
            var cs = root.getComputedStyle(wrap);
            var text = cs.getPropertyValue('--ich-text').trim();
            if (!text || text === 'currentColor') text = cs.color;
            var grid = cs.getPropertyValue('--ich-grid').trim() || 'rgba(128,128,128,.25)';
            // Slice borders match the surface behind the chart.
            var surface = '#fff';
            var el = wrap;
            while (el && el.nodeType === 1) {
                var bg = root.getComputedStyle(el).backgroundColor;
                if (bg && bg !== 'rgba(0, 0, 0, 0)' && bg !== 'transparent') { surface = bg; break; }
                el = el.parentElement;
            }
            return {
                text: resolveColor(text),
                grid: resolveColor(grid),
                font: cs.fontFamily,
                surface: surface,
                resolve: resolveColor,
                reduceMotion: reduce || !animate
            };
        }

        var signature = '';

        function draw(animate) {
            if (chart) { chart.destroy(); chart = null; }
            var c = context(animate);
            signature = [c.text, c.grid, c.surface].join('|');
            chart = new root.Chart(canvas.getContext('2d'), buildConfig(cfg, c));
        }

        function start() {
            loadChartLib().then(function () {
                draw(true);
                // Follow the dark-mode switch without a reload. The chart is only redrawn when its
                // colours really changed, so unrelated class changes on <html> cost nothing.
                if (root.MutationObserver) {
                    var pending = 0;
                    new root.MutationObserver(function () {
                        if (pending) return;
                        pending = root.requestAnimationFrame(function () {
                            pending = 0;
                            var c = context(false);
                            if ([c.text, c.grid, c.surface].join('|') !== signature) draw(false);
                        });
                    }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme', 'class'] });
                }
            }, function () {
                // Library could not be loaded: leave the empty canvas rather than throw.
                wrap.removeAttribute('data-ich-ready');
            });
        }

        if ('IntersectionObserver' in root) {
            // Start fetching Chart.js a screen before the chart is revealed, so it is usually
            // ready by the time the draw animation should begin.
            var pre = new root.IntersectionObserver(function (entries) {
                if (entries.some(function (e) { return e.isIntersecting; })) {
                    pre.disconnect();
                    loadChartLib().catch(function () {});
                }
            }, { rootMargin: '400px 0px' });
            pre.observe(wrap);

            var io = new root.IntersectionObserver(function (entries) {
                if (entries.some(function (e) { return e.isIntersecting; })) {
                    io.disconnect();
                    start();
                }
            }, { rootMargin: '0px 0px -10% 0px' });
            io.observe(wrap);
        } else {
            start();
        }
    }

    function boot() {
        Array.prototype.forEach.call(document.querySelectorAll('.ich-wrap'), init);
    }

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { buildConfig: buildConfig, withAlpha: withAlpha, fmt: fmt };
    }

    if (typeof document !== 'undefined') {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', boot);
        } else {
            boot();
        }
        root.addEventListener('elementor/frontend/init', function () {
            if (root.elementorFrontend && root.elementorFrontend.hooks) {
                root.elementorFrontend.hooks.addAction('frontend/element_ready/imagint_chart.default', function ($scope) {
                    var el = $scope && $scope[0] ? $scope[0].querySelector('.ich-wrap') : null;
                    if (el) {
                        init(el);
                    }
                });
            }
        });
    }
})(typeof window !== 'undefined' ? window : globalThis);

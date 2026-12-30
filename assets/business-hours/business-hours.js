/* Business Hours: "Open now" badge, today highlight, special days */
(function (root) {
    'use strict';

    var DAY = 1440;

    function pad(n) {
        return n < 10 ? '0' + n : String(n);
    }

    /* Current date and time in the business timezone: { y, m, d, dow, min } */
    function nowIn(cfg, date) {
        date = date || new Date();
        if (cfg.tz) {
            try {
                var parts = new Intl.DateTimeFormat('en-US', {
                    timeZone: cfg.tz,
                    hourCycle: 'h23',
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                    hour: '2-digit',
                    minute: '2-digit'
                }).formatToParts(date);
                var o = {};
                parts.forEach(function (p) { o[p.type] = p.value; });
                var y = parseInt(o.year, 10), m = parseInt(o.month, 10), d = parseInt(o.day, 10);
                return {
                    y: y, m: m, d: d,
                    dow: new Date(Date.UTC(y, m - 1, d)).getUTCDay(),
                    min: (parseInt(o.hour, 10) % 24) * 60 + parseInt(o.minute, 10)
                };
            } catch (e) { /* unknown timezone: fall through to the fixed offset */ }
        }
        var shifted = new Date(date.getTime() + (cfg.offset || 0) * 60000);
        return {
            y: shifted.getUTCFullYear(),
            m: shifted.getUTCMonth() + 1,
            d: shifted.getUTCDate(),
            dow: shifted.getUTCDay(),
            min: shifted.getUTCHours() * 60 + shifted.getUTCMinutes()
        };
    }

    /* The day `offset` days after `now`: { ymd, dow } */
    function dayAt(now, offset) {
        var t = new Date(Date.UTC(now.y, now.m - 1, now.d + offset));
        return {
            ymd: t.getUTCFullYear() + '-' + pad(t.getUTCMonth() + 1) + '-' + pad(t.getUTCDate()),
            dow: t.getUTCDay()
        };
    }

    function excFor(cfg, ymd) {
        return cfg.exc && cfg.exc[ymd] ? cfg.exc[ymd] : null;
    }

    /* Opening ranges of one day (a special day wins over the weekly hours). */
    function rangesFor(cfg, day) {
        var e = excFor(cfg, day.ymd);
        var r = e ? e.ranges : (cfg.week && cfg.week[day.dow]) || [];
        return r.slice().sort(function (a, b) { return a[0] - b[0]; });
    }

    function isOvernight(r) {
        return r[1] <= r[0] && r[1] !== DAY;
    }

    /*
     * Status at `now`:
     *   { open: bool, soon: bool, endsIn: minutes|null, endsAt: minutes (of day)|null,
     *     always: bool, next: {offset, min}|null, reason: string }
     */
    function status(cfg, now) {
        var today = dayAt(now, 0);
        var m = now.min;
        var end = null;

        // Opened yesterday and still going after midnight.
        var prev = rangesFor(cfg, dayAt(now, -1));
        prev.forEach(function (r) {
            if (isOvernight(r) && m < r[1]) {
                end = end === null ? r[1] : Math.max(end, r[1]);
            }
        });

        // Opened today.
        rangesFor(cfg, today).forEach(function (r) {
            if (m < r[0]) return;
            if (isOvernight(r)) {
                end = end === null ? r[1] + DAY : Math.max(end, r[1] + DAY);
            } else if (m < r[1]) {
                end = end === null ? r[1] : Math.max(end, r[1]);
            }
        });

        var excToday = excFor(cfg, today.ymd);
        var reason = excToday && excToday.label ? excToday.label : '';

        if (end !== null) {
            // Keep going while the next day opens right at midnight (open 24 hours).
            var span = 0;
            while (end % DAY === 0 && end > 0 && span < 7) {
                var nd = rangesFor(cfg, dayAt(now, end / DAY));
                var cont = null;
                nd.forEach(function (r) { if (r[0] === 0) cont = r; });
                if (!cont) break;
                end = (end / DAY) * DAY + (isOvernight(cont) ? cont[1] + DAY : cont[1]);
                span++;
            }
            var always = span >= 7 && end % DAY === 0;
            var left = end - m;
            return {
                open: true,
                soon: !always && cfg.soonMin > 0 && left <= cfg.soonMin,
                endsIn: left,
                endsAt: end % DAY,
                always: always,
                next: null,
                reason: reason
            };
        }

        // Closed: find the next opening within two weeks.
        var next = null;
        for (var i = 0; i <= 14 && !next; i++) {
            var rs = rangesFor(cfg, dayAt(now, i));
            for (var k = 0; k < rs.length; k++) {
                if (i > 0 || rs[k][0] > m) {
                    next = { offset: i, min: rs[k][0] };
                    break;
                }
            }
        }

        return { open: false, soon: false, endsIn: null, endsAt: null, always: false, next: next, reason: reason };
    }

    function fmt(cfg, min) {
        var m = ((min % DAY) + DAY) % DAY;
        var h = Math.floor(m / 60), mm = m % 60;
        if (!cfg.fmt12) return pad(h) + ':' + pad(mm);
        var h12 = h % 12 === 0 ? 12 : h % 12;
        return h12 + ':' + pad(mm) + ' ' + (h < 12 ? cfg.txt.am : cfg.txt.pm);
    }

    function fill(text, vars) {
        return String(text || '').replace(/\{(\w+)\}/g, function (all, key) {
            return Object.prototype.hasOwnProperty.call(vars, key) ? vars[key] : all;
        });
    }

    /* The words shown for a status: { state, label, detail } */
    function describe(cfg, st, now) {
        var t = cfg.txt;
        if (st.open) {
            return {
                state: st.soon ? 'soon' : 'open',
                label: st.soon ? t.soon : t.open,
                detail: st.always ? '' : fill(t.closes, { time: fmt(cfg, st.endsAt) })
            };
        }
        var detail = '';
        if (st.reason) {
            detail = fill(t.reason, { reason: st.reason });
        } else if (st.next) {
            var time = fmt(cfg, st.next.min);
            if (st.next.offset === 0) {
                detail = fill(t.opensToday, { time: time });
            } else if (st.next.offset === 1) {
                detail = fill(t.opensTomorrow, { time: time });
            } else {
                detail = fill(t.opensDay, { time: time, day: cfg.days[dayAt(now, st.next.offset).dow] });
            }
        }
        return { state: 'closed', label: t.closed, detail: detail };
    }

    function init(wrapper) {
        if (!wrapper || wrapper.getAttribute('data-bh-ready') === 'true') return;

        var cfg;
        try {
            cfg = JSON.parse(wrapper.getAttribute('data-config'));
        } catch (e) {
            return;
        }
        wrapper.setAttribute('data-bh-ready', 'true');

        var box = wrapper.querySelector('.imagint-bh__status');
        var badge = wrapper.querySelector('.imagint-bh__badge-text');
        var detail = wrapper.querySelector('.imagint-bh__detail');
        var rows = wrapper.querySelectorAll('.imagint-bh__row[data-days]');
        var excRows = wrapper.querySelectorAll('.imagint-bh__row[data-date]');
        var excBox = wrapper.querySelector('.imagint-bh__exceptions');
        var highlight = !wrapper.hasAttribute('data-no-today');
        var lastKey = '';

        function render() {
            var now = nowIn(cfg);
            var st = status(cfg, now);
            var d = describe(cfg, st, now);
            var key = d.state + '|' + d.label + '|' + d.detail + '|' + now.y + now.m + now.d;
            if (key === lastKey) return;
            lastKey = key;

            wrapper.setAttribute('data-state', d.state);
            if (box) {
                box.hidden = false;
                box.setAttribute('data-state', d.state);
            }
            if (badge) badge.textContent = d.label;
            if (detail) {
                detail.textContent = d.detail;
                detail.hidden = d.detail === '';
            }

            // Highlight today's row(s).
            for (var i = 0; i < rows.length; i++) {
                var days = (rows[i].getAttribute('data-days') || '').split(',');
                var isToday = highlight && days.indexOf(String(now.dow)) !== -1 && !excFor(cfg, dayAt(now, 0).ymd);
                rows[i].classList.toggle('is-today', isToday);
                if (isToday) rows[i].setAttribute('aria-current', 'date');
                else rows[i].removeAttribute('aria-current');
            }

            // Special days: hide the ones that have passed or are too far away.
            var shown = 0;
            var todayYmd = dayAt(now, 0).ymd;
            var lastYmd = dayAt(now, cfg.excDays || 30).ymd;
            for (var j = 0; j < excRows.length; j++) {
                var ymd = excRows[j].getAttribute('data-date');
                var visible = ymd >= todayYmd && ymd <= lastYmd;
                excRows[j].hidden = !visible;
                excRows[j].classList.toggle('is-today', highlight && ymd === todayYmd);
                if (visible) shown++;
            }
            if (excBox) excBox.hidden = shown === 0;
        }

        render();
        // Cheap: it only touches the page when the wording or the day changes.
        var timer = window.setInterval(function () {
            if (!document.body.contains(wrapper)) {
                window.clearInterval(timer);
                return;
            }
            render();
        }, 30000);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) render();
        });
    }

    var api = { nowIn: nowIn, status: status, describe: describe, fmt: fmt, dayAt: dayAt, init: init };

    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    }
    root.ImagintBusinessHours = api;

    function boot() {
        var all = document.querySelectorAll('.imagint-bh[data-config]');
        for (var i = 0; i < all.length; i++) init(all[i]);
    }

    if (typeof window !== 'undefined' && typeof document !== 'undefined') {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', boot);
        } else {
            boot();
        }
        // Elementor editor and dynamic content.
        window.addEventListener('elementor/frontend/init', function () {
            if (window.elementorFrontend && window.elementorFrontend.hooks) {
                window.elementorFrontend.hooks.addAction('frontend/element_ready/imagint_business_hours.default', function ($scope) {
                    var el = $scope && $scope[0] ? $scope[0].querySelector('.imagint-bh[data-config]') : null;
                    if (el) {
                        el.removeAttribute('data-bh-ready');
                        init(el);
                    }
                });
            }
        });
    }
})(typeof window !== 'undefined' ? window : globalThis);

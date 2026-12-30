/* Countdown Timer */
(function ($) {
    'use strict';

    var DAY = 86400;
    var HOUR = 3600;
    var MINUTE = 60;

    function pad(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function inEditor() {
        return !!(document.body && document.body.classList.contains('elementor-editor-active'));
    }

    function readStore(key) {
        try {
            return JSON.parse(window.localStorage.getItem(key));
        } catch (e) {
            return null;
        }
    }

    function writeStore(key, value) {
        try {
            window.localStorage.setItem(key, JSON.stringify(value));
        } catch (e) { /* storage blocked: the timer then restarts on every visit */ }
    }

    function sameUrl(a, b) {
        try {
            var x = new URL(a, window.location.href);
            var y = new URL(b, window.location.href);
            return x.origin + x.pathname.replace(/\/$/, '') + x.search === y.origin + y.pathname.replace(/\/$/, '') + y.search;
        } catch (e) {
            return false;
        }
    }

    function initCountdown(wrapper) {
        if (!wrapper || wrapper.dataset.cdtReady === 'true') return;
        wrapper.dataset.cdtReady = 'true';

        var d = wrapper.dataset;
        var editor = inEditor();
        var show = {
            days: d.days !== 'no',
            hours: d.hours !== 'no',
            minutes: d.minutes !== 'no',
            seconds: d.seconds !== 'no'
        };

        var timerEl = wrapper.querySelector('.cdt-timer');
        var expiredEl = wrapper.querySelector('.cdt-expired');
        var srEl = wrapper.querySelector('.cdt-sr');
        var nums = {};
        ['days', 'hours', 'minutes', 'seconds'].forEach(function (unit) {
            nums[unit] = wrapper.querySelector('.cdt-num[data-unit="' + unit + '"]');
        });
        var labels = {};
        ['days', 'hours', 'minutes', 'seconds'].forEach(function (unit) {
            var el = wrapper.querySelector('.cdt-unit-' + unit + ' .cdt-label');
            labels[unit] = el ? el.textContent : unit;
        });

        var timeoutId = 0;
        var finished = false;
        var lastSrKey = '';

        /* ---------- Work out the end time ---------- */
        function resolveEnd() {
            if (d.mode !== 'evergreen') {
                return parseInt(d.end, 10) || 0;
            }

            var duration = (parseInt(d.duration, 10) || DAY) * 1000;
            var now = Date.now();

            // Never save anything from the editor preview.
            if (editor) return now + duration;

            var key = 'imagint_cd_' + (d.key || 'default');
            var restart = d.restart === 'yes';
            var saved = readStore(key);

            if (saved && saved.end && saved.duration === duration) {
                if (saved.end > now || !restart) return saved.end;
            }

            var end = now + duration;
            writeStore(key, { end: end, duration: duration });
            return end;
        }

        var end = resolveEnd();

        /* ---------- Rendering ---------- */
        function split(secs) {
            var out = { days: 0, hours: 0, minutes: 0, seconds: 0 };
            if (show.days) {
                out.days = Math.floor(secs / DAY);
                secs -= out.days * DAY;
            }
            if (show.hours) {
                out.hours = Math.floor(secs / HOUR);
                secs -= out.hours * HOUR;
            }
            if (show.minutes) {
                out.minutes = Math.floor(secs / MINUTE);
                secs -= out.minutes * MINUTE;
            }
            out.seconds = secs;
            return out;
        }

        function render(secs) {
            var v = split(secs);
            Object.keys(nums).forEach(function (unit) {
                var el = nums[unit];
                if (!el) return;
                var text = pad(v[unit]);
                if (el.textContent !== text) el.textContent = text;
            });

            // Screen-reader sentence: only rewritten when the minute changes.
            if (srEl) {
                var srKey = v.days + '-' + v.hours + '-' + v.minutes;
                if (srKey !== lastSrKey) {
                    lastSrKey = srKey;
                    var parts = [];
                    Object.keys(nums).forEach(function (unit) {
                        if (nums[unit] && unit !== 'seconds') parts.push(v[unit] + ' ' + labels[unit]);
                    });
                    if (!parts.length && nums.seconds) parts.push(v.seconds + ' ' + labels.seconds);
                    srEl.textContent = parts.join(', ');
                }
            }
        }

        /* ---------- Finished ---------- */
        function expire() {
            if (finished) return;
            finished = true;
            render(0);

            var action = d.expire || 'message';
            // Hiding or redirecting would make the widget impossible to edit.
            if (editor && (action === 'hide' || action === 'redirect')) action = 'zeros';

            if (action === 'message' && expiredEl && timerEl) {
                timerEl.hidden = true;
                expiredEl.hidden = false;
                // The message replaces the clock for screen readers too.
                if (srEl) srEl.hidden = true;
            } else if (action === 'hide') {
                var host = wrapper.closest('.elementor-widget') || wrapper;
                host.style.display = 'none';
            } else if (action === 'redirect' && d.url && !sameUrl(d.url, window.location.href)) {
                // Only follow real web addresses (never javascript: or data: URLs).
                var dest = null;
                try { dest = new URL(d.url, window.location.href); } catch (e) { dest = null; }
                if (dest && (dest.protocol === 'http:' || dest.protocol === 'https:')) {
                    window.location.href = dest.href;
                }
            }

            wrapper.classList.add('cdt-finished');
            wrapper.dispatchEvent(new CustomEvent('imagint:countdown:finished', { bubbles: true }));
        }

        /* ---------- Ticking ---------- */
        function tick() {
            clearTimeout(timeoutId);

            if (!wrapper.isConnected) {
                document.removeEventListener('visibilitychange', onVisible);
                return;
            }

            var msLeft = end - Date.now();
            if (msLeft <= 0) {
                expire();
                return;
            }

            render(Math.ceil(msLeft / 1000));

            // Wake up just after the next whole second.
            timeoutId = setTimeout(tick, (msLeft % 1000) + 5);
        }

        function onVisible() {
            if (!document.hidden) tick();
        }

        document.addEventListener('visibilitychange', onVisible);
        tick();
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_countdown_timer.default', function ($scope) {
            initCountdown($scope[0].querySelector('.cdt-wrapper'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);

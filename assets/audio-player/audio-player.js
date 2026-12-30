/* Audio Player: custom controls and playlist on top of a native <audio> */
(function () {
    'use strict';

    var SPEEDS = [1, 1.25, 1.5, 2, 0.75];

    function time(s) {
        if (!isFinite(s) || s < 0) return '--:--';
        s = Math.floor(s);
        var h = Math.floor(s / 3600), m = Math.floor(s / 60) % 60, sec = s % 60;
        return (h ? h + ':' + (m < 10 ? '0' : '') : '') + m + ':' + (sec < 10 ? '0' : '') + sec;
    }

    var MAX_BYTES = 15 * 1024 * 1024, BARS = 100, cache = {};

    /* The loudness of the file as an SVG of bars, used as a mask over the seek bar. */
    function waveMask(src) {
        if (cache[src]) return cache[src];
        var Ctx = window.OfflineAudioContext || window.webkitOfflineAudioContext;
        if (!Ctx || !window.fetch) return Promise.reject();
        var abort = window.AbortController ? new AbortController() : null;

        cache[src] = fetch(src, abort ? { signal: abort.signal } : {}).then(function (res) {
            if (!res.ok || Number(res.headers.get('content-length')) > MAX_BYTES) {
                if (abort) abort.abort();
                throw new Error('skip');
            }
            return res.arrayBuffer();
        }).then(function (buf) {
            if (buf.byteLength > MAX_BYTES) throw new Error('skip');
            // A low sample rate keeps the decoded audio small in memory.
            var ctx = new Ctx(1, 1, 22050);
            return new Promise(function (ok, fail) { ctx.decodeAudioData(buf, ok, fail); });
        }).then(function (audio) {
            var data = audio.getChannelData(0), size = Math.floor(data.length / BARS) || 1;
            var peaks = [], max = 0, i, j, p;
            for (i = 0; i < BARS; i++) {
                for (p = 0, j = i * size; j < (i + 1) * size && j < data.length; j++) p = Math.max(p, Math.abs(data[j]));
                peaks.push(p);
                max = Math.max(max, p);
            }
            var bars = peaks.map(function (v, n) {
                var h = Math.max(6, max ? v / max * 100 : 0);
                return '<rect x="' + (n * 4) + '" y="' + ((100 - h) / 2).toFixed(1) + '" width="2.5" height="' + h.toFixed(1) + '"/>';
            }).join('');
            var svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + (BARS * 4) + ' 100" preserveAspectRatio="none">' + bars + '</svg>';
            return 'url("data:image/svg+xml,' + encodeURIComponent(svg) + '")';
        });
        cache[src].catch(function () {});
        return cache[src];
    }

    function init(box) {
        if (box.imagintReady) return;
        box.imagintReady = true;

        var $ = function (c) { return box.querySelector('.imagint-ap__' + c); };
        var audio = $('audio'), ui = $('ui'), play = $('play'), seek = $('seek');
        if (!audio || !ui || !play) return;
        var tracks = [].slice.call(box.querySelectorAll('.imagint-ap__track'));
        var skip = parseInt(box.getAttribute('data-skip'), 10) || 15;
        var loop = !!box.getAttribute('data-loop');
        var autonext = !!box.getAttribute('data-autonext');
        var index = 0, speed = 0;

        audio.controls = false;
        ui.hidden = false;

        function on(el, type, fn) { if (el) el.addEventListener(type, fn); }
        function start() {
            var p = audio.play();
            if (p && p.catch) p.catch(function () {});
        }
        function fill(input, ratio) { input.style.setProperty('--ap-fill', (ratio * 100) + '%'); }
        function state() {
            var playing = !audio.paused;
            box.classList.toggle('is-playing', playing);
            play.setAttribute('aria-label', play.getAttribute(playing ? 'data-pause' : 'data-play'));
        }
        function progress() {
            var d = audio.duration, ratio = isFinite(d) && d > 0 ? audio.currentTime / d : 0;
            seek.value = Math.round(ratio * 1000);
            fill(seek, ratio);
            $('current').textContent = time(audio.currentTime);
            $('duration').textContent = time(d);
            seek.setAttribute('aria-valuetext', time(audio.currentTime) + ' / ' + time(d));
        }
        var wanted = '', seen = false;
        function wave() {
            if (!box.getAttribute('data-wave') || !seen) return;
            var src = audio.getAttribute('src');
            wanted = src;
            box.classList.remove('has-wave');
            waveMask(src).then(function (mask) {
                if (wanted !== src) return; // the track changed while this one was loading
                seek.style.setProperty('--ap-mask', mask);
                box.classList.add('has-wave');
            }).catch(function () {});
        }
        function load(i, autoplay) {
            var t = tracks[i];
            if (!t) return;
            index = i;
            tracks.forEach(function (el, n) {
                el.classList.toggle('is-active', n === i);
                if (n === i) el.setAttribute('aria-current', 'true'); else el.removeAttribute('aria-current');
            });
            audio.src = t.getAttribute('data-src');
            audio.playbackRate = SPEEDS[speed];
            $('title').textContent = t.getAttribute('data-title');
            var artist = $('artist'), cover = $('cover'), link = $('download');
            artist.textContent = t.getAttribute('data-artist');
            artist.hidden = !artist.textContent;
            if (cover) {
                cover.hidden = !t.getAttribute('data-cover');
                cover.src = t.getAttribute('data-cover');
            }
            if (link) link.href = t.getAttribute('data-src');
            progress();
            wave();
            if (autoplay) start();
        }

        on(play, 'click', function () { if (audio.paused) start(); else audio.pause(); });
        on($('back'), 'click', function () { audio.currentTime = Math.max(0, audio.currentTime - skip); });
        on($('fwd'), 'click', function () {
            audio.currentTime = Math.min(audio.duration || Infinity, audio.currentTime + skip);
        });
        on(seek, 'input', function () {
            if (isFinite(audio.duration)) audio.currentTime = seek.value / 1000 * audio.duration;
        });
        on($('speed'), 'click', function () {
            speed = (speed + 1) % SPEEDS.length;
            audio.playbackRate = SPEEDS[speed];
            this.textContent = SPEEDS[speed] + '×';
        });
        on($('mute'), 'click', function () { audio.muted = !audio.muted; });
        on($('level'), 'input', function () { audio.muted = false; audio.volume = parseFloat(this.value); });
        on(audio, 'volumechange', function () {
            var level = $('level'), mute = $('mute'), v = audio.muted ? 0 : audio.volume;
            if (level) { level.value = v; fill(level, v); }
            if (mute) mute.setAttribute('aria-pressed', audio.muted ? 'true' : 'false');
        });
        if ($('level')) fill($('level'), 1);

        tracks.forEach(function (el, i) {
            on(el, 'click', function () {
                if (i === index) { if (audio.paused) start(); else audio.pause(); } else load(i, true);
            });
        });

        on(audio, 'play', function () {
            // Only one sound at a time on the page.
            [].forEach.call(document.querySelectorAll('audio.imagint-ap__audio'), function (other) {
                if (other !== audio) other.pause();
            });
            state();
        });
        on(audio, 'pause', state);
        on(audio, 'timeupdate', progress);
        on(audio, 'loadedmetadata', progress);
        on(audio, 'ended', function () {
            var next = index + 1;
            if (autonext && next < tracks.length) load(next, true);
            else if (loop) {
                if (tracks.length > 1 && autonext) load(0, true);
                else { audio.currentTime = 0; start(); }
            } else state();
        });
        progress();

        // Only fetch the file for the waveform once the player is near the screen.
        if (window.IntersectionObserver) {
            var watch = new IntersectionObserver(function (entries) {
                if (!entries.some(function (e) { return e.isIntersecting; })) return;
                watch.disconnect();
                seen = true;
                wave();
            }, { rootMargin: '200px' });
            watch.observe(box);
        } else {
            seen = true;
            wave();
        }
    }

    function boot(root) {
        [].forEach.call((root || document).querySelectorAll('.imagint-ap'), init);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { boot(); });
    else boot();

    function hook() {
        if (window.elementorFrontend && window.elementorFrontend.hooks) {
            window.elementorFrontend.hooks.addAction('frontend/element_ready/imagint_audio_player.default', function ($scope) {
                boot($scope[0]);
            });
        }
    }
    if (window.jQuery) window.jQuery(window).on('elementor/frontend/init', hook);
    else window.addEventListener('elementor/frontend/init', hook);
})();

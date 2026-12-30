/* Video: loads the player only when the visitor clicks play (inline or in a lightbox) */
(function (root) {
    'use strict';

    var ALLOW = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen';

    function makeIframe(src, title) {
        var f = document.createElement('iframe');
        f.src = src;
        f.title = title;
        f.allow = ALLOW;
        f.allowFullscreen = true;
        f.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
        return f;
    }

    function makeVideo(wrap, sourceEl) {
        var v = document.createElement('video');
        v.playsInline = true;
        v.controls = wrap.dataset.controls !== 'false';
        v.autoplay = true;
        var src = sourceEl.cloneNode(true);
        v.appendChild(src);
        if (sourceEl.parentNode && sourceEl.parentNode.hasAttribute('muted')) v.muted = true;
        if (sourceEl.parentNode && sourceEl.parentNode.hasAttribute('loop')) v.loop = true;
        v.setAttribute('aria-label', wrap.dataset.title || '');
        return v;
    }

    // New address that starts the YouTube or Vimeo player at a given second
    function embedAt(url, t) {
        try {
            var u = new URL(url, window.location.href);
            if (/(^|\.)vimeo\.com$/.test(u.hostname)) {
                u.hash = 't=' + t + 's';
                return u.toString();
            }
            u.searchParams.set('start', String(t));
            var end = parseInt(u.searchParams.get('end'), 10);
            if (end && t >= end) u.searchParams.delete('end');
            return u.toString();
        } catch (e) {
            return url;
        }
    }

    // Go to a second in a video file, also when it has not loaded yet
    function setTime(video, t) {
        if (video.readyState >= 1) {
            video.currentTime = t;
            return;
        }
        var once = function () {
            video.removeEventListener('loadedmetadata', once);
            video.currentTime = t;
        };
        video.addEventListener('loadedmetadata', once);
    }

    var openModal = null;

    function closeModal() {
        if (!openModal) return;
        var m = openModal;
        openModal = null;
        document.removeEventListener('keydown', m.onKey, true);
        m.el.parentNode && m.el.parentNode.removeChild(m.el); // removing the player also stops the sound
        document.documentElement.classList.remove('ivd-lock');
        if (m.opener && m.opener.focus) m.opener.focus();
    }

    function showModal(wrap, content, opener) {
        closeModal();
        var frame = wrap.querySelector('.ivd-frame');
        var ratio = frame ? frame.getBoundingClientRect() : null;

        var el = document.createElement('div');
        el.className = 'ivd-modal';
        el.setAttribute('role', 'dialog');
        el.setAttribute('aria-modal', 'true');
        el.setAttribute('aria-label', wrap.dataset.title || 'Video');

        var box = document.createElement('div');
        box.className = 'ivd-modal-box';
        if (ratio && ratio.width && ratio.height) {
            box.style.setProperty('--ivd-w', Math.round(ratio.width));
            box.style.setProperty('--ivd-h', Math.round(ratio.height));
        }

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'ivd-modal-close';
        close.setAttribute('aria-label', 'Close');
        close.innerHTML = '&times;';
        close.addEventListener('click', closeModal);

        box.appendChild(content);
        box.appendChild(close);
        el.appendChild(box);
        el.addEventListener('mousedown', function (e) { if (e.target === el) closeModal(); });
        document.body.appendChild(el);
        document.documentElement.classList.add('ivd-lock');

        function onKey(e) {
            if (e.key === 'Escape') {
                e.stopPropagation();
                closeModal();
            } else if (e.key === 'Tab') {
                // Keep keyboard focus on the close button; the video lives in its own frame.
                e.preventDefault();
                close.focus();
            }
        }
        document.addEventListener('keydown', onKey, true);
        openModal = { el: el, onKey: onKey, opener: opener };
        close.focus();
    }

    function init(wrap) {
        if (!wrap || wrap.dataset.ivdReady === 'true') return;
        wrap.dataset.ivdReady = 'true';

        var btn = wrap.querySelector('.ivd-play');
        var frame = wrap.querySelector('.ivd-frame');
        var poster = wrap.querySelector('.ivd-poster');
        if (!btn || !frame) return;

        // YouTube has no maxresdefault picture for every video: fall back to the smaller one.
        if (poster && poster.getAttribute('data-fallback')) {
            var fb = poster.getAttribute('data-fallback');
            var swap = function () { if (poster.getAttribute('src') !== fb) poster.src = fb; };
            poster.addEventListener('error', swap);
            // YouTube answers a missing maxres picture with a tiny 120x90 image instead of an error.
            poster.addEventListener('load', function () { if (poster.naturalWidth && poster.naturalWidth <= 120) swap(); });
        }

        var kind = wrap.dataset.kind;
        var mode = wrap.dataset.mode;
        var title = wrap.dataset.title || 'Video';

        // ---- Play (from the start, or from a chapter when t is a number) ----
        function begin(t, opener, keepFocus) {
            var seek = typeof t === 'number' && t >= 0 ? t : null;

            if (kind === 'embed') {
                var url = wrap.getAttribute('data-embed');
                if (!url) return;
                if (seek !== null) url = embedAt(url, seek);
                if (mode === 'lightbox') {
                    showModal(wrap, makeIframe(url, title), opener);
                    return;
                }
                var old = frame.querySelector('iframe');
                if (old && old.parentNode) old.parentNode.removeChild(old);
                var f = makeIframe(url, title);
                wrap.classList.add('is-playing');
                frame.appendChild(f);
                if (!keepFocus) f.focus();
                armMini();
                return;
            }

            var video = frame.querySelector('.ivd-video');
            if (!video) return;
            if (mode === 'lightbox') {
                var src = video.querySelector('source');
                if (src) {
                    var mv = makeVideo(wrap, src);
                    if (seek !== null) setTime(mv, seek);
                    showModal(wrap, mv, opener);
                }
                return;
            }
            wrap.classList.add('is-playing');
            video.controls = wrap.dataset.controls !== 'false';
            video.removeAttribute('poster');
            if (seek !== null) setTime(video, seek);
            var p = video.play();
            if (p && p.catch) p.catch(function () { video.controls = true; });
            if (!keepFocus && video.focus) video.focus();
            armMini();
        }

        btn.addEventListener('click', function () { begin(null, btn, false); });

        // ---- Mini player: after the video has started, scrolling past it keeps it in a corner ----
        var miniOn = wrap.dataset.mini === 'yes' && mode !== 'lightbox' && 'IntersectionObserver' in root;
        var observer = null;
        var dismissed = false;
        var closeBtn = null;

        function phone() {
            return !!(root.matchMedia && root.matchMedia('(max-width: 767px)').matches);
        }

        function stick() {
            if (wrap.classList.contains('is-mini')) return;
            var r = frame.getBoundingClientRect();
            // Keep the space the video took, so the page below does not jump
            if (r.width > 0 && r.height > 0) wrap.style.aspectRatio = r.width + ' / ' + r.height;
            if (!closeBtn) {
                closeBtn = document.createElement('button');
                closeBtn.type = 'button';
                closeBtn.className = 'ivd-mini-close';
                closeBtn.setAttribute('aria-label', wrap.dataset.miniClose || 'Close mini player');
                closeBtn.innerHTML = '&times;';
                closeBtn.addEventListener('click', closeMini);
                frame.appendChild(closeBtn);
            }
            wrap.classList.add('is-mini');
        }

        function unstick() {
            wrap.classList.remove('is-mini');
            wrap.style.aspectRatio = '';
        }

        // The X stops the video and puts the poster back
        function closeMini() {
            dismissed = true;
            unstick();
            var iframe = frame.querySelector('iframe');
            if (iframe && iframe.parentNode) iframe.parentNode.removeChild(iframe);
            var video = frame.querySelector('.ivd-video');
            if (video && video.pause) video.pause();
            wrap.classList.remove('is-playing');
            btn.focus();
        }

        function armMini() {
            dismissed = false;
            if (!miniOn || observer) return;
            observer = new root.IntersectionObserver(function (entries) {
                var e = entries[entries.length - 1];
                var past = !e.isIntersecting && e.boundingClientRect.top < 0;
                var allowed = !phone() || wrap.dataset.miniPhones === 'yes';
                if (past && !dismissed && allowed) stick();
                else unstick();
            }, { threshold: 0 });
            observer.observe(wrap);
        }

        // ---- Chapters: the list is the element right after the player ----
        var next = wrap.nextElementSibling;
        var list = next && next.classList && next.classList.contains('ivd-chapters') ? next : null;
        if (list) {
            var items = Array.prototype.slice.call(list.querySelectorAll('.ivd-chapter'));
            var times = items.map(function (b) { return parseInt(b.getAttribute('data-time'), 10); });

            var mark = function (b) {
                items.forEach(function (x) {
                    var on = x === b;
                    x.classList.toggle('is-active', on);
                    if (on) x.setAttribute('aria-current', 'true');
                    else x.removeAttribute('aria-current');
                });
            };

            items.forEach(function (b, i) {
                b.addEventListener('click', function () {
                    if (isNaN(times[i])) return;
                    mark(b);
                    begin(times[i], b, true);
                });
            });

            // A video file reports its time, so the list can follow it
            var vid = frame.querySelector('.ivd-video');
            if (vid) {
                vid.addEventListener('timeupdate', function () {
                    var at = -1;
                    for (var i = 0; i < times.length; i++) {
                        if (!isNaN(times[i]) && times[i] <= vid.currentTime && (at === -1 || times[i] >= times[at])) at = i;
                    }
                    if (at > -1 && !items[at].classList.contains('is-active')) mark(items[at]);
                });
            }
        }
    }

    function boot() {
        Array.prototype.forEach.call(document.querySelectorAll('.ivd-wrap'), init);
    }

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { init: init };
    }

    if (typeof document !== 'undefined') {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', boot);
        } else {
            boot();
        }
        root.addEventListener('elementor/frontend/init', function () {
            if (root.elementorFrontend && root.elementorFrontend.hooks) {
                root.elementorFrontend.hooks.addAction('frontend/element_ready/imagint_video_player.default', function ($scope) {
                    var el = $scope && $scope[0] ? $scope[0].querySelector('.ivd-wrap') : null;
                    if (el) {
                        el.removeAttribute('data-ivd-ready');
                        init(el);
                    }
                });
            }
        });
    }
})(typeof window !== 'undefined' ? window : globalThis);

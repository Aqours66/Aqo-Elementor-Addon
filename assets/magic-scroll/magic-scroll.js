
/**
 * Imagint Magic Scroll 2.5
 * Scroll-linked effects: vertical, horizontal, opacity, blur, rotate, scale,
 * skew, 3D rotate, grayscale, clip reveal.
 * Uses the individual CSS properties translate / rotate / scale so it never
 * overrides Elementor's own `transform`.
 *
 * 2.5: Light engine. Where the browser has scroll-driven animations (ViewTimeline /
 *      ScrollTimeline, the script form of CSS animation-timeline), the effect is worked out once
 *      as keyframes and the browser plays it with the scroll, with no JavaScript per frame.
 *      Elsewhere, in the editor, or inside a clipping / scrolling parent, the 2.4 engine runs.
 * 2.4: "Apply To: Its children one by one". Every direct child (or the children matching a
 *      CSS selector) gets the same effects, each one starting a little after the previous one.
 *      The children follow the container's scroll position, so they animate together as a group.
 * 2.3: one-click presets (fade up, zoom in, tilt in, reveal ...) that settle to the normal
 *      position, with optional "animate out" when the element leaves the screen.
 * 2.2: new effects - skew, 3D rotate (uses `transform`), grayscale, clip reveal.
 * 2.1: batched measuring (no layout thrash, nested elements measure correctly),
 *      off-screen culling, frame-rate independent smoothing, easing option,
 *      horizontal overflow clip option, "Respect Reduced Motion" can now be turned off.
 */
(function ($) {
    'use strict';

    var items = new Set();
    var registry = new WeakMap();
    var ticking = false;
    var lastTime = 0;
    var docH = 0;
    var lastW = window.innerWidth;
    var lastH = window.innerHeight;
    var io = null;
    var jsActive = false; // is anything left for the per-frame engine?
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var EASING = {
        linear: function (t) { return t; },
        smooth: function (t) { return t * t * (3 - 2 * t); }
    };

    // Presets: `from` values at amount 1 (fully "hidden"); everything settles to normal at amount 0.
    // x/y px, r/rx/ry/kx/ky deg, s = start scale, b = blur px, o = fade, clip = reveal side.
    var PRESETS = {
        fade_up:       { y: 60, o: 1 },
        fade_down:     { y: -60, o: 1 },
        fade_left:     { x: -60, o: 1 },
        fade_right:    { x: 60, o: 1 },
        zoom_in:       { s: 0.8, o: 1 },
        zoom_out:      { s: 1.2, o: 1 },
        blur_in:       { b: 12, o: 1 },
        tilt_in:       { rx: 25, y: 40, o: 1 },
        flip_in:       { ry: 70, o: 1 },
        rotate_in:     { r: -12, s: 0.9, o: 1 },
        skew_in:       { kx: 12, y: 40, o: 1 },
        reveal_left:   { clip: 'left' },
        reveal_up:     { clip: 'bottom' },
        reveal_center: { clip: 'center' }
    };

    /* ---------------------------------------------------------- helpers */

    function num(v, d) {
        if (v && typeof v === 'object') v = v.size;
        v = parseFloat(v);
        return isNaN(v) ? d : v;
    }

    function range(v, d) {
        var s = v && v.sizes;
        if (!s) return d;
        return [num(s.start, d[0]), num(s.end, d[1])];
    }

    function clamp(v, a, b) {
        return Math.min(Math.max(v, a), b);
    }

    function deviceMode() {
        var mode = '';
        if (window.elementorFrontend && typeof elementorFrontend.getCurrentDeviceMode === 'function') {
            mode = elementorFrontend.getCurrentDeviceMode() || '';
        }
        if (mode) {
            if (mode.indexOf('mobile') === 0) return 'mobile';
            if (mode.indexOf('tablet') === 0) return 'tablet';
            return 'desktop';
        }
        var w = window.innerWidth;
        return w <= 767 ? 'mobile' : (w <= 1024 ? 'tablet' : 'desktop');
    }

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

    function buildConfig(s) {
        var devices = s.ims_devices;
        if (!Array.isArray(devices) || !devices.length) devices = ['desktop', 'tablet', 'mobile'];

        var smooth = num(s.ims_smoothness, 3);

        return {
            relative: s.ims_relative || 'viewport',
            devices: devices,
            // Elementor strips empty values from the frontend settings, so only an
            // explicit "yes" means the switcher is on.
            respectMotion: s.ims_respect_motion === 'yes',
            clipX: s.ims_clip_x === 'yes',
            engine: s.ims_engine === 'js' ? 'js' : 'auto',
            ease: EASING[s.ims_easing] || EASING.linear,
            // lerp factor per 60fps frame: 1 = instant, lower = smoother
            factor: 1 / (1 + smooth * 1.5),
            v: { on: s.ims_v_on === 'yes', speed: num(s.ims_v_speed, 4), dir: s.ims_v_dir || 'up', r: range(s.ims_v_range, [0, 100]) },
            h: { on: s.ims_h_on === 'yes', speed: num(s.ims_h_speed, 4), dir: s.ims_h_dir || 'left', r: range(s.ims_h_range, [0, 100]) },
            o: { on: s.ims_o_on === 'yes', level: num(s.ims_o_level, 7), dir: s.ims_o_dir || 'in', r: range(s.ims_o_range, [0, 100]) },
            b: { on: s.ims_b_on === 'yes', level: num(s.ims_b_level, 8), dir: s.ims_b_dir || 'in', r: range(s.ims_b_range, [0, 100]) },
            r: { on: s.ims_r_on === 'yes', deg: num(s.ims_r_deg, 45), dir: s.ims_r_dir || 'cw', r: range(s.ims_r_range, [0, 100]) },
            s: { on: s.ims_s_on === 'yes', level: num(s.ims_s_level, 3), dir: s.ims_s_dir || 'up', r: range(s.ims_s_range, [0, 100]) },
            k: { on: s.ims_k_on === 'yes', x: num(s.ims_k_x, 20), y: num(s.ims_k_y, 0), r: range(s.ims_k_range, [0, 100]) },
            t: { on: s.ims_t_on === 'yes', x: num(s.ims_t_x, 40), y: num(s.ims_t_y, 0), persp: num(s.ims_t_persp, 1000), r: range(s.ims_t_range, [0, 100]) },
            g: { on: s.ims_g_on === 'yes', level: num(s.ims_g_level, 10), dir: s.ims_g_dir || 'in', r: range(s.ims_g_range, [0, 100]) },
            c: { on: s.ims_c_on === 'yes', from: s.ims_c_from || 'left', dir: s.ims_c_dir || 'in', r: range(s.ims_c_range, [0, 100]) },
            target: s.ims_target === 'children' ? 'children' : 'self',
            childSel: String(s.ims_child_selector || '').replace(/^\s+|\s+$/g, ''),
            lag: clamp(num(s.ims_child_lag, 10), 0, 60) / 100,
            preset: PRESETS[s.ims_preset] || null,
            presetR: range(s.ims_preset_range, [0, 45]),
            presetOut: s.ims_preset_out === 'yes'
        };
    }

    /* ------------------------------------------- light (scroll-driven) engine */

    var STEPS = 100;

    function supportsTimelines() {
        return typeof window.ViewTimeline === 'function' && typeof window.ScrollTimeline === 'function' &&
            typeof window.Element.prototype.animate === 'function';
    }

    // A view timeline follows the nearest parent that scrolls OR clips (overflow: hidden counts),
    // not necessarily the page. Such elements stay on the per-frame engine.
    function insideScroller(el) {
        var root = document.documentElement;
        var rootStyle = window.getComputedStyle(root);
        var rootClips = /hidden|auto|scroll/.test(rootStyle.overflowX + ' ' + rootStyle.overflowY);
        for (var node = el.parentElement; node && node !== root; node = node.parentElement) {
            // body's overflow belongs to the page itself unless html has its own.
            if (node === document.body && !rootClips) continue;
            var style = window.getComputedStyle(node);
            if (/hidden|auto|scroll/.test(style.overflowX + ' ' + style.overflowY)) return true;
        }
        return false;
    }

    // The look at every 1% of the scroll range, using the same maths as the per-frame engine.
    function keyframes(item) {
        var frames = [];
        for (var i = 0; i <= STEPS; i++) {
            var p = i / STEPS;
            if (item.scale) p = clamp(p * item.scale - item.lag, 0, 1);
            var style = {};
            apply({ cfg: item.cfg, el: { style: style }, p: p, cache: {} });
            style.offset = i / STEPS;
            frames.push(style);
        }
        return frames;
    }

    function startNative(item) {
        var c = item.cfg, subject = item.ref || item.el;
        if (c.engine === 'js' || !supportsTimelines()) return false;
        if (window.elementorFrontend && elementorFrontend.isEditMode && elementorFrontend.isEditMode()) return false;
        if (c.relative !== 'page' && insideScroller(subject)) return false;

        try {
            var options = { fill: 'both' };
            if (c.relative === 'page') {
                options.timeline = new window.ScrollTimeline({ source: document.scrollingElement || document.documentElement, axis: 'block' });
            } else {
                // "cover" runs from the top edge entering to the bottom edge leaving: our 0% to 100%.
                options.timeline = new window.ViewTimeline({ subject: subject, axis: 'block' });
                options.rangeStart = 'cover 0%';
                options.rangeEnd = 'cover 100%';
            }
            item.native = item.el.animate(keyframes(item), options);
        } catch (err) {
            item.native = null;
        }
        return !!item.native;
    }

    function stopNative(item) {
        if (item.native) {
            item.native.cancel();
            item.native = null;
        }
    }

    /* ------------------------------------------------------ measurement */

    function clearStyles(el) {
        el.style.removeProperty('translate');
        el.style.removeProperty('rotate');
        el.style.removeProperty('scale');
        el.style.removeProperty('opacity');
        el.style.removeProperty('filter');
        el.style.removeProperty('transform');
        el.style.removeProperty('clip-path');
        el.classList.remove('ims-active', 'ims-near');
    }

    /**
     * Measure every enabled element in three passes (neutralise transforms -> read -> restore)
     * so the browser lays out once instead of once per element, and so a transformed parent
     * never skews the measured position of a transformed child.
     */
    function measureAll() {
        var list = [], saved = [], rects = [], i, st;

        items.forEach(function (item) {
            if (!item.el.isConnected) {
                items.delete(item);
                if (io) io.unobserve(item.el);
                return;
            }
            if (item.enabled && !item.native) list.push(item);
        });

        for (i = 0; i < list.length; i++) {
            // Children are measured through their container, which this script never moves.
            if (list[i].ref) { saved.push(null); continue; }
            st = list[i].el.style;
            saved.push([st.translate, st.rotate, st.scale, st.transform]);
            st.translate = 'none';
            st.rotate = 'none';
            st.scale = 'none';
            st.transform = 'none';
        }

        for (i = 0; i < list.length; i++) {
            rects.push((list[i].ref || list[i].el).getBoundingClientRect());
        }
        docH = document.documentElement.scrollHeight;

        for (i = 0; i < list.length; i++) {
            if (!saved[i]) continue;
            st = list[i].el.style;
            st.translate = saved[i][0];
            st.rotate = saved[i][1];
            st.scale = saved[i][2];
            st.transform = saved[i][3];
        }

        var sy = window.pageYOffset;
        for (i = 0; i < list.length; i++) {
            list[i].top = rects[i].top + sy;
            list[i].height = rects[i].height;
        }

        requestTick();
    }

    /* -------------------------------------------------------- rendering */

    function localProgress(p, r, ease) {
        var span = Math.max(r[1] - r[0], 1) / 100;
        return ease(clamp((p - r[0] / 100) / span, 0, 1));
    }

    function inOut(dir, p) {
        if (dir === 'out') return p;
        if (dir === 'in_out') return Math.abs(2 * p - 1);
        return 1 - p; // "in"
    }

    // 0 = settled (normal look), 1 = fully in the preset's "from" state.
    function presetAmount(item, e) {
        var r = item.cfg.presetR;
        var a = 1 - localProgress(item.p, r, e);
        if (item.cfg.presetOut) {
            // leaving the screen runs the same animation in reverse over the mirrored range
            a = Math.max(a, localProgress(item.p, [100 - r[1], 100 - r[0]], e));
        }
        return a;
    }

    function applyPreset(item, st, e) {
        var c = item.cfg, pr = c.preset, a = presetAmount(item, e), val;

        if ((pr.x || pr.y) && !c.v.on && !c.h.on) {
            val = ((pr.x || 0) * a).toFixed(2) + 'px ' + ((pr.y || 0) * a).toFixed(2) + 'px';
            if (item.cache.t !== val) { st.translate = val; item.cache.t = val; }
        }

        if (pr.r && !c.r.on) {
            val = (pr.r * a).toFixed(2) + 'deg';
            if (item.cache.r !== val) { st.rotate = val; item.cache.r = val; }
        }

        if (pr.s && !c.s.on) {
            val = (1 + (pr.s - 1) * a).toFixed(4);
            if (item.cache.s !== val) { st.scale = val; item.cache.s = val; }
        }

        if (pr.o && !c.o.on) {
            val = clamp(1 - a, 0, 1).toFixed(3);
            if (item.cache.o !== val) { st.opacity = val; item.cache.o = val; }
        }

        if (pr.b && !c.b.on && !c.g.on) {
            val = pr.b * a < 0.05 ? 'none' : 'blur(' + (pr.b * a).toFixed(2) + 'px)';
            if (item.cache.f !== val) { st.filter = val; item.cache.f = val; }
        }

        if ((pr.rx || pr.ry || pr.kx || pr.ky) && !c.k.on && !c.t.on) {
            val = 'perspective(1000px) rotateX(' + ((pr.rx || 0) * a).toFixed(2) + 'deg) rotateY(' + ((pr.ry || 0) * a).toFixed(2) +
                'deg) skew(' + ((pr.kx || 0) * a).toFixed(2) + 'deg,' + ((pr.ky || 0) * a).toFixed(2) + 'deg)';
            if (item.cache.x !== val) { st.transform = val; item.cache.x = val; }
        }

        if (pr.clip && !c.c.on) {
            var h = clamp(a, 0, 1) * 100, h2 = (h / 2).toFixed(2), hh = h.toFixed(2);
            if (h < 0.05) {
                val = 'none';
            } else if (pr.clip === 'center') {
                val = 'inset(' + h2 + '% ' + h2 + '% ' + h2 + '% ' + h2 + '%)';
            } else if (pr.clip === 'bottom') {
                val = 'inset(' + hh + '% 0 0 0)';
            } else {
                val = 'inset(0 ' + hh + '% 0 0)';
            }
            if (item.cache.c !== val) { st.clipPath = val; item.cache.c = val; }
        }
    }

    function apply(item) {
        var c = item.cfg, el = item.el, st = el.style, e = c.ease, p, val;

        if (c.v.on || c.h.on) {
            var x = 0, y = 0;
            if (c.v.on) {
                p = localProgress(item.p, c.v.r, e);
                y = (p - 0.5) * c.v.speed * 60 * (c.v.dir === 'up' ? -1 : 1);
            }
            if (c.h.on) {
                p = localProgress(item.p, c.h.r, e);
                x = (p - 0.5) * c.h.speed * 60 * (c.h.dir === 'left' ? -1 : 1);
            }
            val = x.toFixed(2) + 'px ' + y.toFixed(2) + 'px';
            if (item.cache.t !== val) { st.translate = val; item.cache.t = val; }
        }

        if (c.r.on) {
            p = localProgress(item.p, c.r.r, e);
            val = ((p - 0.5) * c.r.deg * (c.r.dir === 'cw' ? 1 : -1)).toFixed(2) + 'deg';
            if (item.cache.r !== val) { st.rotate = val; item.cache.r = val; }
        }

        if (c.s.on) {
            p = localProgress(item.p, c.s.r, e);
            val = Math.max(0.05, 1 + (p - 0.5) * c.s.level * 0.2 * (c.s.dir === 'up' ? 1 : -1)).toFixed(4);
            if (item.cache.s !== val) { st.scale = val; item.cache.s = val; }
        }

        if (c.o.on) {
            p = localProgress(item.p, c.o.r, e);
            val = clamp(1 - (c.o.level / 10) * inOut(c.o.dir, p), 0, 1).toFixed(3);
            if (item.cache.o !== val) { st.opacity = val; item.cache.o = val; }
        }

        if (c.b.on || c.g.on) {
            var f = [];
            if (c.b.on) {
                p = localProgress(item.p, c.b.r, e);
                var px = c.b.level * inOut(c.b.dir, p);
                if (px >= 0.05) f.push('blur(' + px.toFixed(2) + 'px)');
            }
            if (c.g.on) {
                p = localProgress(item.p, c.g.r, e);
                var gr = clamp((c.g.level / 10) * inOut(c.g.dir, p), 0, 1);
                if (gr >= 0.005) f.push('grayscale(' + gr.toFixed(3) + ')');
            }
            val = f.length ? f.join(' ') : 'none';
            if (item.cache.f !== val) { st.filter = val; item.cache.f = val; }
        }

        if (c.k.on || c.t.on) {
            var parts = [];
            if (c.t.on) {
                p = localProgress(item.p, c.t.r, e);
                parts.push('perspective(' + c.t.persp + 'px)');
                parts.push('rotateX(' + ((p - 0.5) * c.t.x).toFixed(2) + 'deg)');
                parts.push('rotateY(' + ((p - 0.5) * c.t.y).toFixed(2) + 'deg)');
            }
            if (c.k.on) {
                p = localProgress(item.p, c.k.r, e);
                parts.push('skew(' + ((p - 0.5) * c.k.x).toFixed(2) + 'deg,' + ((p - 0.5) * c.k.y).toFixed(2) + 'deg)');
            }
            val = parts.join(' ');
            if (item.cache.x !== val) { st.transform = val; item.cache.x = val; }
        }

        if (c.c.on) {
            p = localProgress(item.p, c.c.r, e);
            var h = clamp(inOut(c.c.dir, p), 0, 1) * 100; // % of the box that is hidden
            if (h < 0.05) {
                val = 'none';
            } else {
                var h2 = (h / 2).toFixed(2), hh = h.toFixed(2);
                switch (c.c.from) {
                    case 'right':  val = 'inset(0 0 0 ' + hh + '%)'; break;
                    case 'top':    val = 'inset(0 0 ' + hh + '% 0)'; break;
                    case 'bottom': val = 'inset(' + hh + '% 0 0 0)'; break;
                    case 'center': val = 'inset(' + h2 + '% ' + h2 + '% ' + h2 + '% ' + h2 + '%)'; break;
                    default:       val = 'inset(0 ' + hh + '% 0 0)'; // left
                }
            }
            if (item.cache.c !== val) { st.clipPath = val; item.cache.c = val; }
        }

        if (c.preset) applyPreset(item, st, e);
    }

    function targetProgress(item, sy, vh) {
        var p;
        if (item.cfg.relative === 'page') {
            var max = (docH || document.documentElement.scrollHeight) - vh;
            p = max > 0 ? clamp(sy / max, 0, 1) : 0;
        } else {
            // 0 when the element top enters the viewport bottom, 1 when its bottom leaves the top
            var top = item.top - sy;
            p = clamp((vh - top) / (vh + item.height), 0, 1);
        }
        // Children: each one starts a little later, but all of them still finish at 100%.
        if (item.scale) p = clamp(p * item.scale - item.lag, 0, 1);
        return p;
    }

    function frame(now) {
        ticking = false;

        var sy = window.pageYOffset;
        var vh = window.innerHeight;
        var dt = lastTime ? clamp(now - lastTime, 4, 100) : 16.67;
        var again = false;
        lastTime = now;

        items.forEach(function (item) {
            if (!item.el.isConnected) {
                items.delete(item);
                if (io) io.unobserve(item.el);
                return;
            }
            // Disabled on this device, or far off-screen: nothing to do.
            // (Off-screen items snap to the right value when they come back, see observer.)
            if (item.native || !item.enabled || !item.near) return;

            var target = targetProgress(item, sy, vh);

            if (item.first) {
                item.p = target;
                item.first = false;
            } else {
                var diff = target - item.p;
                if (Math.abs(diff) < 0.0004) {
                    item.p = target;
                } else {
                    // frame-rate independent easing (same feel on 60Hz and 144Hz screens)
                    item.p += diff * (1 - Math.pow(1 - item.cfg.factor, dt / 16.67));
                    again = true;
                }
            }
            apply(item);
        });

        if (again) {
            requestTick();
        } else {
            lastTime = 0;
        }
    }

    function requestTick() {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(frame);
        }
    }

    /* ---------------------------------------------------- visibility (IO) */

    if ('IntersectionObserver' in window) {
        // Keep one viewport of margin above and below so effects are ready before they're seen.
        io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                var rec = registry.get(entry.target);
                if (!rec) return;

                // A container that animates its children keeps all of them in one group.
                (rec.group || [rec]).forEach(function (item) {
                    if (item.cfg.relative === 'page') return;

                    var near = entry.isIntersecting;
                    if (near === item.near) return;

                    item.near = near;
                    if (item.native) return;
                    if (near) {
                        item.first = true; // snap to the correct value instead of easing from a stale one
                        if (item.enabled) item.el.classList.add('ims-near');
                    } else {
                        item.el.classList.remove('ims-near');
                    }
                });
            });
            requestTick();
        }, { rootMargin: '100% 0px 100% 0px' });
    }

    /* ---------------------------------------------------------- devices */

    function refreshDevice() {
        var mode = deviceMode();
        var changed = false;

        items.forEach(function (item) {
            var allowed = item.cfg.devices.indexOf(mode) !== -1;
            if (allowed && !item.enabled) {
                item.enabled = true;
                item.first = true;
                item.cache = {};
                item.el.classList.add('ims-active');
                if (!startNative(item) && item.near) item.el.classList.add('ims-near');
                changed = true;
            } else if (!allowed && item.enabled) {
                item.enabled = false;
                item.cache = {};
                stopNative(item);
                clearStyles(item.el);
                changed = true;
            }
        });

        jsActive = false;
        items.forEach(function (item) {
            if (item.enabled && !item.native) jsActive = true;
        });

        if (changed) {
            measureAll();
        } else {
            requestTick();
        }
    }

    /* ------------------------------------------------------------- init */

    // Optional: stop translated / rotated / scaled elements from creating a sideways scrollbar.
    function syncClip() {
        var clip = false;
        items.forEach(function (item) {
            if (item.cfg.clipX) clip = true;
        });
        if (document.body) document.body.classList.toggle('ims-clip-x', clip);
    }

    function destroy(el) {
        var old = registry.get(el);
        if (old) {
            if (old.group) {
                old.group.forEach(function (item) {
                    items.delete(item);
                    stopNative(item);
                    clearStyles(item.el);
                    item.el.classList.remove('ims-child');
                });
            } else {
                items.delete(old);
                stopNative(old);
                clearStyles(el);
            }
            registry.delete(el);
            if (io) io.unobserve(el);
            syncClip();
        }
    }

    // The elements a container animates in "children" mode: its direct children (widgets, inner
    // containers, legacy columns), or whatever the optional CSS selector finds inside it.
    function childNodes(host, sel) {
        var found = [];
        try {
            found = host.querySelectorAll(sel || ':scope > .elementor-element, :scope > .e-con-inner > .elementor-element, :scope > .elementor-container > .elementor-column, :scope > .elementor-widget-wrap > .elementor-element');
        } catch (err) {
            found = [];
        }
        return Array.prototype.slice.call(found);
    }

    function initChildren(host, cfg) {
        var kids = childNodes(host, cfg.childSel);
        if (!kids.length) return;

        var group = [];
        var scale = 1 + cfg.lag * (kids.length - 1);
        kids.forEach(function (kid, i) {
            kid.classList.add('ims-child');
            var item = { el: kid, ref: host, cfg: cfg, enabled: false, first: true, near: true, p: 0, top: 0, height: 0, cache: {}, lag: cfg.lag * i, scale: scale };
            items.add(item);
            group.push(item);
        });
        registry.set(host, { group: group, cfg: cfg });

        if (io && cfg.relative !== 'page') io.observe(host);

        syncClip();
        refreshDevice();
    }

    function init($scope) {
        var el = $scope[0];
        if (!el) return;

        destroy(el);

        var settings = readSettings($scope);
        if (!settings || settings.ims_enable !== 'yes') return;

        var cfg = buildConfig(settings);
        if (cfg.respectMotion && reducedMotion) return;
        if (!(cfg.v.on || cfg.h.on || cfg.o.on || cfg.b.on || cfg.r.on || cfg.s.on || cfg.k.on || cfg.t.on || cfg.g.on || cfg.c.on || cfg.preset)) return;

        if (cfg.target === 'children') {
            // In the editor the children are drawn just after their container, so look a moment later.
            if (window.elementorFrontend && elementorFrontend.isEditMode()) {
                setTimeout(function () {
                    if (el.isConnected && !registry.get(el)) initChildren(el, cfg);
                }, 300);
            } else {
                initChildren(el, cfg);
            }
            return;
        }

        // `near` starts true so effects apply immediately (no flash); the observer culls far items right after.
        var item = { el: el, cfg: cfg, enabled: false, first: true, near: true, p: 0, top: 0, height: 0, cache: {} };
        items.add(item);
        registry.set(el, item);

        if (io && cfg.relative !== 'page') io.observe(el);

        syncClip();
        refreshDevice();
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/global', init);
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }

    /* ----------------------------------------------------------- events */

    window.addEventListener('scroll', function () {
        if (jsActive) requestTick();
    }, { passive: true });

    var resizeTimer;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            var w = window.innerWidth, h = window.innerHeight;
            // Mobile browsers fire resize when the address bar shows/hides: positions didn't change, skip the re-measure.
            var heightOnly = w === lastW && Math.abs(h - lastH) < 150;
            lastW = w;
            lastH = h;

            if (heightOnly) {
                requestTick();
                return;
            }
            refreshDevice();
            measureAll();
        }, 150);
    });

    window.addEventListener('load', measureAll);

    // Re-measure when the page height changes (lazy images, accordions, etc.)
    if (window.ResizeObserver) {
        var roTimer;
        new ResizeObserver(function () {
            clearTimeout(roTimer);
            roTimer = setTimeout(measureAll, 120);
        }).observe(document.body);
    }
})(jQuery);

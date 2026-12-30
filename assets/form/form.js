/* Form widget: validates, sends the form by AJAX, shows field errors and the result message.
   Handles the drag-and-drop file field and the captcha (Google reCAPTCHA v2 / v3, Cloudflare Turnstile, hCaptcha).
   Conditional logic: a field with data-logic is shown or hidden from what other fields hold
   (hidden = class is-cond-hidden, inputs disabled so they are neither checked nor sent).
   Multi-step: a form with data-multistep shows one .imagint-form__step at a time. Next checks only the
   fields of the step on screen (same rules as the final check); Back never checks. Steps whose fields are
   all hidden by conditional logic are skipped. The final submit still checks every field, and the server
   checks everything again.
   Events on the form element: "imagint-form:success", "imagint-form:error" and "imagint-form:step".
   If window.dataLayer exists, a successful send also pushes { event: 'imagint_form_success', form_name }
   and each step change pushes { event: 'imagint_form_step', form_name, step, steps }. */
(function ($) {
    'use strict';

    // Same rules as the server (class-form-handler.php), so a field that passes here passes there.
    var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    var TEL_RE = /^[\d\s+().\-#*]{5,30}$/;

    function isUrl(v) {
        if (!/^https?:\/\//i.test(v)) return false;
        try {
            new URL(v);
            return true;
        } catch (e) {
            return false;
        }
    }

    // Numbers of countries that keep their leading 0 (same list as Imagint_Form_Countries::KEEP_ZERO).
    var KEEP_ZERO = { IT: 1, SM: 1, VA: 1 };

    // Same rules as Imagint_Form_Countries::format_phone().
    function phoneOk(iso, dial, raw) {
        if (!/^[\d\s+().\-#*]{3,30}$/.test(raw)) return false;
        var typed = raw.replace(/^\s+/, '');
        var digits = typed.replace(/\D+/g, '');
        if (typed.charAt(0) === '+') {
            if (digits.indexOf(dial) !== 0) return false;
            digits = digits.slice(dial.length);
        }
        if (!KEEP_ZERO[iso]) digits = digits.replace(/^0+/, '');
        return digits.length >= 4 && digits.length <= 14 && dial.length + digits.length <= 15;
    }

    function each(list, fn) {
        Array.prototype.forEach.call(list, fn);
    }

    function fmt(template, value) {
        return String(template || '').replace('%s', value);
    }

    function fmtSize(bytes) {
        if (bytes >= 1048576) return (Math.round(bytes / 104857.6) / 10) + ' MB';
        return Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    /* One shared Google script for every form on the page. With a v3 form on the page the
       script is loaded in v3 mode (which also lets v2 boxes be drawn); otherwise explicit mode. */
    var recaptchaPromise = null;

    function loadRecaptcha() {
        if (recaptchaPromise) return recaptchaPromise;

        var v3 = document.querySelector('.imagint-form[data-captcha="v3"]');
        var v3Key = v3 ? v3.getAttribute('data-captcha-key') : '';

        recaptchaPromise = new Promise(function (resolve, reject) {
            if (window.grecaptcha && window.grecaptcha.ready) {
                window.grecaptcha.ready(function () { resolve(window.grecaptcha); });
                return;
            }
            window.imagintRecaptchaReady = function () {
                window.grecaptcha.ready(function () { resolve(window.grecaptcha); });
            };
            var script = document.createElement('script');
            script.src = 'https://www.google.com/recaptcha/api.js?onload=imagintRecaptchaReady&render=' +
                (v3Key ? encodeURIComponent(v3Key) : 'explicit');
            script.async = true;
            script.defer = true;
            script.onerror = function () {
                recaptchaPromise = null;
                reject(new Error('reCAPTCHA failed to load'));
            };
            document.head.appendChild(script);
        });
        return recaptchaPromise;
    }

    /* Cloudflare Turnstile and hCaptcha: one shared script per provider, drawn in explicit mode.
       Both expose the same small API (render / getResponse / reset) as reCAPTCHA v2. */
    var CHALLENGES = {
        turnstile: {
            api: 'turnstile',
            ready: 'imagintTurnstileReady',
            src: 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=imagintTurnstileReady'
        },
        hcaptcha: {
            api: 'hcaptcha',
            ready: 'imagintHcaptchaReady',
            src: 'https://js.hcaptcha.com/1/api.js?render=explicit&onload=imagintHcaptchaReady'
        }
    };
    var challengePromises = {};

    function loadChallenge(type) {
        var cfg = CHALLENGES[type];
        if (!cfg) return Promise.reject(new Error('Unknown captcha'));
        if (challengePromises[type]) return challengePromises[type];

        challengePromises[type] = new Promise(function (resolve, reject) {
            if (window[cfg.api] && typeof window[cfg.api].render === 'function') {
                resolve(window[cfg.api]);
                return;
            }
            window[cfg.ready] = function () { resolve(window[cfg.api]); };
            var script = document.createElement('script');
            script.src = cfg.src;
            script.async = true;
            script.defer = true;
            script.onerror = function () {
                challengePromises[type] = null;
                reject(new Error(type + ' failed to load'));
            };
            document.head.appendChild(script);
        });
        return challengePromises[type];
    }

    function initForm(form) {
        if (!form || form.dataset.imagintFormReady === 'true') return;
        form.dataset.imagintFormReady = 'true';

        // We draw our own inline errors; the browser's bubbles would hide them.
        form.noValidate = true;

        var button = form.querySelector('button[type="submit"].imagint-form__submit');
        var buttonText = button ? button.querySelector('.imagint-form__submit-text') : null;
        var originalText = buttonText ? buttonText.textContent : '';
        var box = form.querySelector('.imagint-form__message');
        var busy = false;

        var inEditor = document.body.classList.contains('elementor-editor-active');
        var captchaType = inEditor ? '' : (form.dataset.captcha || '');
        var captchaKey = form.dataset.captchaKey || '';
        var captchaId = null; // widget id of the visible box (reCAPTCHA v2, Turnstile or hCaptcha)
        var boxCaptcha = captchaType === 'v2' || captchaType === 'turnstile' || captchaType === 'hcaptcha';

        /* ---------- finding things ---------- */

        function fieldOf(el) {
            return el && el.closest ? el.closest('.imagint-form__field') : null;
        }

        function fieldBox(name) {
            return form.querySelector('[data-field="' + name + '"]');
        }

        function inputsOf(f) {
            return f.querySelectorAll('input:not([type="hidden"]):not([data-cc-search]), select, textarea');
        }

        function reduceMotion() {
            return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        }

        /* ---------- validation (returns an error message, or '' when fine) ---------- */

        // soft = judging a field the visitor just left or is still typing in: a repeated password
        // that is still empty is not reported yet (the submit check is strict).
        function checkField(f, soft) {
            var required = form.dataset.msgRequired || '';
            var invalid = form.dataset.msgInvalid || required;

            // The captcha box (reCAPTCHA v2, Turnstile, hCaptcha) must be solved.
            if (f.classList.contains('imagint-form__field--captcha')) {
                if (!captchaType) return '';
                var ticked = captchaId !== null && boxResponse();
                return ticked ? '' : (form.dataset.msgCaptcha || required);
            }

            // File upload: count, type and size (the server checks again).
            if (f.classList.contains('imagint-form__field--file')) {
                var zone = f.querySelector('.imagint-form__dropzone');
                var fileInput = zone ? zone.querySelector('input[type="file"]') : null;
                if (!fileInput) return '';

                var chosen = Array.prototype.slice.call(fileInput.files || []);
                if (!chosen.length) return fileInput.required ? required : '';

                var maxFiles = parseInt(zone.getAttribute('data-max-files'), 10) || 1;
                var maxBytes = parseInt(zone.getAttribute('data-max-bytes'), 10) || 0;
                var exts = String(zone.getAttribute('data-exts') || '').split(',').filter(Boolean);

                if (chosen.length > maxFiles) return fmt(form.dataset.msgFileCount, maxFiles);

                for (var i = 0; i < chosen.length; i++) {
                    var nm = chosen[i].name;
                    var ext = nm.indexOf('.') > -1 ? nm.split('.').pop().toLowerCase() : '';
                    if (exts.length && exts.indexOf(ext) === -1) {
                        return fmt(form.dataset.msgFileType, exts.join(', ').toUpperCase());
                    }
                    if (maxBytes && chosen[i].size > maxBytes) return fmt(form.dataset.msgFileSize, fmtSize(maxBytes));
                }
                return '';
            }

            // Range slider: always holds a value inside its own limits.
            if (f.classList.contains('imagint-form__field--range')) return '';

            // Signature pad: something has to be drawn when it is required.
            if (f.classList.contains('imagint-form__field--signature')) {
                var pad = f.querySelector('.imagint-form__sign');
                var sig = pad && pad._imagintSign;
                if (sig && sig.hasInk()) return '';
                return pad && pad.hasAttribute('data-required') ? required : '';
            }

            // Password: the length limits, and the repeated password when there is one.
            if (f.classList.contains('imagint-form__field--password')) {
                var pws = f.querySelectorAll('.imagint-form__input');
                var pw = pws[0] ? pws[0].value : '';
                if (pw === '') return pws[0] && pws[0].required ? required : '';
                var pmin = parseInt(pws[0].getAttribute('minlength'), 10);
                var pmax = parseInt(pws[0].getAttribute('maxlength'), 10);
                if ((pmin > 0 && pw.length < pmin) || (pmax > 0 && pw.length > pmax) || pw.length > 200) return invalid;
                if (pws[1] && pws[1].value !== pw) {
                    if (soft && pws[1].value === '') return '';
                    var conf = f.querySelector('.imagint-form__pw--confirm');
                    return (conf && conf.getAttribute('data-msg-match')) || invalid;
                }
                return '';
            }

            // Time of day, inside the allowed window and on the allowed minutes.
            if (f.classList.contains('imagint-form__field--time')) {
                var ti = f.querySelector('input');
                var tv = ti ? ti.value : '';
                if (tv === '') return ti && ti.required ? required : '';
                var tm = /^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/.exec(tv);
                if (!tm) return invalid;
                var hhmm = tm[1] + ':' + tm[2];
                var tmin = ti.getAttribute('data-min') || '';
                var tmax = ti.getAttribute('data-max') || '';
                var inside;
                if (tmin && tmax && tmin > tmax) {
                    inside = hhmm >= tmin || hhmm <= tmax; // overnight window
                } else {
                    inside = (!tmin || hhmm >= tmin) && (!tmax || hhmm <= tmax);
                }
                var tstep = Math.round((parseInt(ti.getAttribute('step'), 10) || 0) / 60);
                if (inside && tstep > 0) {
                    var base = tmin ? parseInt(tmin.slice(0, 2), 10) * 60 + parseInt(tmin.slice(3, 5), 10) : 0;
                    inside = ((parseInt(tm[1], 10) * 60 + parseInt(tm[2], 10) - base + 1440) % tstep) === 0;
                }
                return inside ? '' : invalid;
            }

            // Country: one has to be picked when required.
            if (f.classList.contains('imagint-form__field--country')) {
                var cbox = f.querySelector('.imagint-form__cc');
                var ciso = f.querySelector('.imagint-form__cc-iso');
                if (ciso && ciso.value) return '';
                return cbox && cbox.hasAttribute('data-required') ? required : '';
            }

            // Phone with country code: a plausible number for the country that is picked.
            if (f.classList.contains('imagint-form__field--phone_country')) {
                var cnum = f.querySelector('.imagint-form__cc-number');
                var cval = cnum ? cnum.value.trim() : '';
                if (cval === '') return cnum && cnum.required ? required : '';
                var cbx = f.querySelector('.imagint-form__cc');
                var cc = cbx && cbx._imagintCC;
                return cc && cc.iso() && phoneOk(cc.iso(), cc.dial(), cval) ? '' : invalid;
            }

            // Radio / checkbox groups (also rating and image choice): at least one must be picked.
            if (f.hasAttribute('data-group-required')) {
                return f.querySelector('input:checked') ? '' : required;
            }

            // Single acceptance checkbox.
            if (f.classList.contains('imagint-form__field--acceptance')) {
                var box1 = f.querySelector('input[type="checkbox"]');
                return box1 && box1.required && !box1.checked ? required : '';
            }

            var input = f.querySelector('.imagint-form__input');
            if (!input) return '';

            var value = String(input.value || '').trim();

            // A number box with letters typed in reports an empty value; catch it.
            if (input.validity && input.validity.badInput) return invalid;

            if (value === '') return input.required ? required : '';

            switch (input.type) {
                case 'email':
                    if (!EMAIL_RE.test(value)) return invalid;
                    break;
                case 'url':
                    if (!isUrl(value)) return invalid;
                    break;
                case 'tel':
                    if (!TEL_RE.test(value)) return invalid;
                    break;
                case 'number':
                    var num = Number(value);
                    if (!isFinite(num)) return invalid;
                    if (input.min !== '' && num < Number(input.min)) return invalid;
                    if (input.max !== '' && num > Number(input.max)) return invalid;
                    break;
            }

            var min = parseInt(input.getAttribute('minlength'), 10);
            var max = parseInt(input.getAttribute('maxlength'), 10);
            if (min > 0 && value.length < min) return invalid;
            if (max > 0 && value.length > max) return invalid;

            return '';
        }

        /* A blur only judges fields that have something typed in them (format errors).
           "Required" is left for the submit so tabbing through the form stays quiet. */
        function hasValue(f) {
            var input = f.querySelector('.imagint-form__input');
            return !!input && String(input.value || '').trim() !== '';
        }

        /* ---------- showing / clearing errors ---------- */

        function clearFieldError(f) {
            f.classList.remove('has-error');
            var err = f.querySelector('.imagint-form__error');
            if (err) {
                err.hidden = true;
                err.textContent = '';
            }
            each(f.querySelectorAll('[aria-invalid]'), function (i) {
                i.removeAttribute('aria-invalid');
            });
        }

        function showFieldError(f, message) {
            f.classList.add('has-error');
            var err = f.querySelector('.imagint-form__error');
            if (err) {
                err.textContent = message;
                err.hidden = false;
            }
            if (f.classList.contains('imagint-form__field--captcha')) {
                var holder = f.querySelector('.imagint-form__captcha');
                if (holder) holder.setAttribute('tabindex', '-1');
                return holder;
            }

            var inputs = inputsOf(f);
            each(inputs, function (i) {
                i.setAttribute('aria-invalid', 'true');
            });
            // Fields whose first control is not the one to focus (country button, signature pad).
            var target = f.querySelector('[data-error-focus]');
            if (target && !inputs.length) target.setAttribute('aria-invalid', 'true');
            return target || inputs[0] || null;
        }

        function setFieldError(name, message) {
            var f = fieldBox(name);
            return f ? showFieldError(f, message) : null;
        }

        function clearErrors() {
            each(form.querySelectorAll('.imagint-form__field.has-error'), clearFieldError);
            if (box) {
                box.hidden = true;
                box.textContent = '';
                box.className = 'imagint-form__message';
            }
        }

        function showMessage(text, type) {
            if (!box) return;
            box.textContent = text;
            box.className = 'imagint-form__message is-' + type;
            box.hidden = false;
        }

        function hideMessage() {
            if (!box) return;
            box.hidden = true;
            box.textContent = '';
            box.className = 'imagint-form__message';
        }

        /* Checks every field. Returns the first invalid input (or null when all is fine). */
        function validateAll() {
            var first = null;
            each(form.querySelectorAll('.imagint-form__field'), function (f) {
                if (f.classList.contains('is-cond-hidden')) return;
                var msg = checkField(f);
                if (!msg) return;
                var input = showFieldError(f, msg);
                if (!first) first = input;
            });
            return first;
        }

        /* ---------- busy state ---------- */

        // aria-disabled instead of disabled: a disabled button drops keyboard focus.
        function setBusy(on) {
            busy = on;
            form.classList.toggle('is-loading', on);
            form.setAttribute('aria-busy', on ? 'true' : 'false');
            if (button) button.setAttribute('aria-disabled', on ? 'true' : 'false');
            if (buttonText) {
                buttonText.textContent = on && form.dataset.loadingText ? form.dataset.loadingText : originalText;
            }
        }

        function emit(name, detail) {
            try {
                form.dispatchEvent(new CustomEvent(name, { bubbles: true, detail: detail || {} }));
            } catch (e) { /* old browsers */ }
        }

        function revealMessage(focus) {
            if (!box) return;
            if (focus) {
                box.setAttribute('tabindex', '-1');
                box.focus({ preventScroll: true });
            }
            var r = box.getBoundingClientRect();
            var vh = window.innerHeight || document.documentElement.clientHeight;
            if (r.top < 0 || r.bottom > vh) {
                box.scrollIntoView({ behavior: reduceMotion() ? 'auto' : 'smooth', block: 'center' });
            }
        }

        /* ---------- live behaviour ---------- */

        // Leaving a field: report a bad format right away.
        form.addEventListener('focusout', function (e) {
            var f = fieldOf(e.target);
            if (!f || busy || !hasValue(f)) return;
            if (e.relatedTarget && f.contains(e.relatedTarget)) return; // still inside the same field (e.g. password and its repeat)
            var msg = checkField(f, true);
            if (msg) {
                showFieldError(f, msg);
            } else if (f.classList.contains('has-error')) {
                clearFieldError(f);
            }
        });

        // Typing / picking: drop the error as soon as the value is acceptable.
        function recheck(e) {
            var f = fieldOf(e.target);
            if (!f || !f.classList.contains('has-error')) return;
            if (!checkField(f)) clearFieldError(f);
        }
        form.addEventListener('input', recheck);
        form.addEventListener('change', recheck);

        // A file is judged as soon as it is chosen.
        form.addEventListener('change', function (e) {
            var f = fieldOf(e.target);
            if (!f || !f.classList.contains('imagint-form__field--file')) return;
            var msg = checkField(f);
            if (msg) {
                showFieldError(f, msg);
            } else {
                clearFieldError(f);
            }
        });

        /* ---------- multi-step ---------- */

        var ms = initSteps(); // null when the form has no steps

        function initSteps() {
            var stepEls = Array.prototype.slice.call(form.querySelectorAll('.imagint-form__step'));
            if (form.dataset.multistep !== '1' || stepEls.length < 2) return null;

            var total = stepEls.length;
            var progress = form.querySelector('.imagint-form__progress');
            var fill = progress ? progress.querySelector('.imagint-form__progress-fill') : null;
            var track = progress ? progress.querySelector('.imagint-form__progress-track') : null;
            var countEl = progress ? progress.querySelector('.imagint-form__progress-count') : null;
            var pctEl = progress ? progress.querySelector('.imagint-form__progress-percent') : null;
            var items = progress ? Array.prototype.slice.call(progress.querySelectorAll('.imagint-form__stepper-item')) : [];
            var prevBtn = form.querySelector('.imagint-form__prev');
            var nextBtn = form.querySelector('.imagint-form__next');
            var anim = form.dataset.msAnimation || 'slide';
            var autoScroll = form.dataset.msScroll !== 'no';
            var countFormat = form.dataset.msCountFormat || 'Step {current} of {total}';
            var current = Math.max(0, Math.min(total - 1, parseInt(form.dataset.msStart, 10) || 0));

            function fieldsOf(i) {
                return stepEls[i].querySelectorAll('.imagint-form__field');
            }

            // A step with nothing to show (every field hidden by a rule) is skipped.
            function isEmpty(i) {
                var list = fieldsOf(i);
                for (var k = 0; k < list.length; k++) {
                    if (!list[k].classList.contains('is-cond-hidden')) return false;
                }
                return true;
            }

            function visibleSteps() {
                var out = [];
                for (var i = 0; i < total; i++) {
                    if (!isEmpty(i)) out.push(i);
                }
                return out;
            }

            // Nearest step that is not skipped, going forward (1) or back (-1). -1 when there is none.
            function neighbour(from, dir) {
                for (var i = from + dir; i >= 0 && i < total; i += dir) {
                    if (!isEmpty(i)) return i;
                }
                return -1;
            }

            // Checks the fields of one step and shows their errors. Returns the first bad input or null.
            // The reCAPTCHA box is left for the final submit.
            function validateStep(i) {
                var first = null;
                each(fieldsOf(i), function (f) {
                    if (f.classList.contains('is-cond-hidden') || f.classList.contains('imagint-form__field--captcha')) return;
                    var msg = checkField(f);
                    if (!msg) return;
                    var input = showFieldError(f, msg);
                    if (!first) first = input || f;
                });
                return first;
            }

            // Progress bar / numbered steps, counter, and which buttons show.
            function refresh() {
                var vis = visibleSteps();
                var pos = vis.indexOf(current);
                var count = vis.length || total;
                var number = pos > -1 ? pos + 1 : Math.min(current + 1, count);
                var percent = Math.round(number / count * 100);

                if (countEl) {
                    countEl.textContent = countFormat.replace('{current}', number).replace('{total}', count);
                }
                if (pctEl) pctEl.textContent = percent + '%';
                if (fill) fill.style.width = percent + '%';
                if (track) track.setAttribute('aria-valuenow', String(percent));

                var firstShown = true;
                items.forEach(function (li, i) {
                    var skipped = isEmpty(i);
                    li.classList.toggle('is-skipped', skipped);
                    li.classList.toggle('is-first', !skipped && firstShown);
                    if (!skipped) firstShown = false;
                    li.classList.toggle('is-active', i === current);
                    li.classList.toggle('is-done', i < current && !skipped);
                    var b = li.querySelector('.imagint-form__stepper-btn');
                    if (b) {
                        if (i === current) b.setAttribute('aria-current', 'step');
                        else b.removeAttribute('aria-current');
                    }
                });

                var onLast = neighbour(current, 1) === -1;
                if (prevBtn) prevBtn.hidden = neighbour(current, -1) === -1;
                if (nextBtn) nextBtn.hidden = onLast;
                if (button) button.hidden = !onLast;
            }

            function scrollToForm() {
                if (!autoScroll) return;
                var target = progress || form;
                if (target.getBoundingClientRect().top < 0) {
                    target.scrollIntoView({ behavior: reduceMotion() ? 'auto' : 'smooth', block: 'start' });
                }
            }

            // Puts step i on screen. opts.silent = no focus, no scroll, no event (reset, error jumps).
            function show(i, opts) {
                opts = opts || {};
                var from = current;
                current = i;

                stepEls.forEach(function (el, k) {
                    el.hidden = k !== i;
                    el.classList.toggle('is-active', k === i);
                    el.classList.remove('is-enter-next', 'is-enter-prev');
                });

                if (anim !== 'none' && from !== i && !opts.silent && !reduceMotion()) {
                    void stepEls[i].offsetWidth; // restart the animation
                    stepEls[i].classList.add(i > from ? 'is-enter-next' : 'is-enter-prev');
                }

                refresh();
                if (opts.silent) return;

                stepEls[i].focus({ preventScroll: true });
                scrollToForm();

                var vis = visibleSteps();
                var detail = { step: Math.max(1, vis.indexOf(i) + 1), steps: vis.length || total };
                emit('imagint-form:step', detail);
                if (window.dataLayer && typeof window.dataLayer.push === 'function') {
                    window.dataLayer.push({ event: 'imagint_form_step', form_name: form.dataset.formName || '', step: detail.step, steps: detail.steps });
                }
            }

            // Moving forward checks every step on the way; moving back never does.
            function go(target) {
                if (target === current || target < 0 || target >= total) return;

                if (target > current && !inEditor) {
                    for (var k = current; k < target; k++) {
                        if (isEmpty(k)) continue;
                        var bad = validateStep(k);
                        if (bad) {
                            if (k !== current) show(k, { silent: true });
                            showMessage(form.dataset.msgFix || form.dataset.msgInvalid || '', 'error');
                            if (bad.focus) bad.focus();
                            return;
                        }
                    }
                }

                hideMessage();
                show(target);
            }

            function goNext() {
                var t = neighbour(current, 1);
                if (t > -1) go(t);
            }

            function goPrev() {
                var t = neighbour(current, -1);
                if (t > -1) go(t);
            }

            if (nextBtn) nextBtn.addEventListener('click', goNext);
            if (prevBtn) prevBtn.addEventListener('click', goPrev);

            if (progress) {
                progress.addEventListener('click', function (e) {
                    var b = e.target.closest ? e.target.closest('[data-goto]') : null;
                    if (!b || busy) return;
                    go(parseInt(b.getAttribute('data-goto'), 10));
                });
            }

            // Enter inside a box moves on to the next step instead of sending a half-filled form.
            form.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter' || e.shiftKey || e.isComposing || busy) return;
                var t = e.target;
                if (!t || t.tagName !== 'INPUT' || ['file', 'button', 'submit', 'reset'].indexOf(t.type) > -1) return;
                if (neighbour(current, 1) === -1) return; // last step: a normal send
                e.preventDefault();
                goNext();
            });

            // After form.reset() the form starts over at the first step.
            form.addEventListener('reset', function () {
                setTimeout(function () {
                    var vis = visibleSteps();
                    show(vis.length ? vis[0] : 0, { silent: true });
                }, 0);
            });

            refresh();

            return {
                refresh: refresh,

                // Submit pressed (or Enter) before the last step: it means "Next".
                interceptSubmit: function () {
                    if (neighbour(current, 1) === -1) return false;
                    goNext();
                    return true;
                },

                // Final check, step by step. Opens the first step that has a problem.
                firstInvalid: function () {
                    for (var i = 0; i < total; i++) {
                        if (isEmpty(i)) continue;
                        var bad = validateStep(i);
                        if (bad) {
                            if (i !== current) show(i, { silent: true });
                            return bad;
                        }
                    }
                    return null;
                },

                // Makes sure the step holding this input is the one on screen (server-side errors).
                reveal: function (el) {
                    var st = el && el.closest ? el.closest('.imagint-form__step') : null;
                    var idx = st ? stepEls.indexOf(st) : -1;
                    if (idx > -1 && idx !== current) show(idx, { silent: true });
                }
            };
        }

        /* ---------- special fields: rating, range, password, signature, country / phone ---------- */

        function afterReset(fn) {
            form.addEventListener('reset', function () { setTimeout(fn, 0); });
        }

        function fireChange(el) {
            try {
                el.dispatchEvent(new Event('change', { bubbles: true }));
            } catch (e) { /* old browsers */ }
        }

        // Rating: the stars up to the chosen one (or the one under the pointer) light up.
        function initRating(f) {
            var wrap = f.querySelector('.imagint-form__rating');
            if (!wrap) return;
            var labels = wrap.querySelectorAll('.imagint-form__star');
            var inputs = wrap.querySelectorAll('.imagint-form__star-input');

            function chosen() {
                var n = 0;
                each(inputs, function (inp, i) { if (inp.checked) n = i + 1; });
                return n;
            }

            function paint(upto) {
                each(labels, function (l, i) { l.classList.toggle('is-on', i < upto); });
            }

            each(labels, function (l, i) {
                l.addEventListener('mouseenter', function () { paint(i + 1); });
            });
            wrap.addEventListener('mouseleave', function () { paint(chosen()); });
            wrap.addEventListener('change', function () { paint(chosen()); });
            afterReset(function () { paint(chosen()); });
            paint(chosen());
        }

        // Range slider: the number beside it and the filled part of the track follow the handle.
        function initRange(f) {
            var inp = f.querySelector('.imagint-form__range');
            var out = f.querySelector('.imagint-form__range-out');
            if (!inp) return;
            var unit = inp.getAttribute('data-unit') || '';

            function update() {
                var min = parseFloat(inp.min);
                var max = parseFloat(inp.max);
                var v = parseFloat(inp.value);
                var pct = max > min ? ((v - min) / (max - min)) * 100 : 0;
                var text = inp.value + (unit ? ' ' + unit : '');
                inp.style.setProperty('--imagint-range-pct', pct + '%');
                inp.setAttribute('aria-valuetext', text);
                if (out) out.textContent = text;
            }

            inp.addEventListener('input', update);
            afterReset(update);
            update();
        }

        // Password: the eye button shows or hides what was typed.
        form.addEventListener('click', function (e) {
            var btn = e.target.closest ? e.target.closest('.imagint-form__pw-toggle') : null;
            if (!btn || !form.contains(btn)) return;
            var field = btn.closest('.imagint-form__pw');
            var input = field ? field.querySelector('input') : null;
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', (show ? btn.getAttribute('data-hide') : btn.getAttribute('data-show')) || '');
        });
        afterReset(function () {
            each(form.querySelectorAll('.imagint-form__pw'), function (w) {
                var input = w.querySelector('input');
                var btn = w.querySelector('.imagint-form__pw-toggle');
                if (input) input.type = 'password';
                if (btn) {
                    btn.setAttribute('aria-pressed', 'false');
                    btn.setAttribute('aria-label', btn.getAttribute('data-show') || '');
                }
            });
        });

        // Signature pad: strokes are kept as fractions of the pad, so the drawing survives a resize;
        // it is sent as a PNG, ink on white, when the form is submitted (see collectSignatures).
        function initSignature(pad) {
            var canvas = pad.querySelector('.imagint-form__sign-canvas');
            var hint = pad.querySelector('.imagint-form__sign-hint');
            var clearBtn = pad.querySelector('.imagint-form__sign-clear');
            if (!canvas || !canvas.getContext) return;
            var ctx = canvas.getContext('2d');
            var strokes = [];
            var current = null;

            function inkColor() {
                var c = window.getComputedStyle(pad).getPropertyValue('--imagint-sign-ink');
                return (c && c.trim()) || '#1d2327';
            }

            function paintTo(c, w, h, scale) {
                c.clearRect(0, 0, w, h);
                c.lineCap = 'round';
                c.lineJoin = 'round';
                c.lineWidth = 2.4 * scale;
                c.strokeStyle = inkColor();
                c.fillStyle = c.strokeStyle;
                strokes.forEach(function (pts) {
                    if (pts.length === 1) {
                        c.beginPath();
                        c.arc(pts[0][0] * w, pts[0][1] * h, c.lineWidth / 2, 0, Math.PI * 2);
                        c.fill();
                        return;
                    }
                    c.beginPath();
                    c.moveTo(pts[0][0] * w, pts[0][1] * h);
                    for (var i = 1; i < pts.length - 1; i++) {
                        var mx = ((pts[i][0] + pts[i + 1][0]) / 2) * w;
                        var my = ((pts[i][1] + pts[i + 1][1]) / 2) * h;
                        c.quadraticCurveTo(pts[i][0] * w, pts[i][1] * h, mx, my);
                    }
                    var last = pts[pts.length - 1];
                    c.lineTo(last[0] * w, last[1] * h);
                    c.stroke();
                });
            }

            function redraw() {
                paintTo(ctx, canvas.width, canvas.height, window.devicePixelRatio || 1);
            }

            function size() {
                var r = canvas.getBoundingClientRect();
                if (!r.width || !r.height) return; // on a step that is not showing yet
                var dpr = window.devicePixelRatio || 1;
                var w = Math.round(r.width * dpr);
                var h = Math.round(r.height * dpr);
                if (canvas.width !== w || canvas.height !== h) {
                    canvas.width = w;
                    canvas.height = h;
                }
                redraw();
            }

            function ui() {
                var has = strokes.length > 0;
                if (hint) hint.hidden = has;
                if (clearBtn) clearBtn.hidden = !has;
                pad.classList.toggle('has-ink', has);
            }

            function point(e) {
                var r = canvas.getBoundingClientRect();
                return [
                    Math.min(1, Math.max(0, (e.clientX - r.left) / (r.width || 1))),
                    Math.min(1, Math.max(0, (e.clientY - r.top) / (r.height || 1)))
                ];
            }

            canvas.addEventListener('pointerdown', function (e) {
                if (e.pointerType === 'mouse' && e.button !== 0) return;
                e.preventDefault();
                try { canvas.setPointerCapture(e.pointerId); } catch (err) { /* not supported */ }
                current = [point(e)];
                strokes.push(current);
                redraw();
                ui();
            });

            canvas.addEventListener('pointermove', function (e) {
                if (!current) return;
                e.preventDefault();
                current.push(point(e));
                redraw();
            });

            function stop() {
                if (!current) return;
                current = null;
                ui();
                fireChange(pad); // lets the "required" error clear and conditional rules run
            }
            canvas.addEventListener('pointerup', stop);
            canvas.addEventListener('pointercancel', stop);

            function clear() {
                strokes = [];
                current = null;
                redraw();
                ui();
            }

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    clear();
                    fireChange(pad);
                    pad.focus();
                });
            }

            if (window.ResizeObserver) {
                new ResizeObserver(size).observe(canvas);
            } else {
                window.addEventListener('resize', size);
            }
            afterReset(clear);
            size();
            ui();

            pad._imagintSign = {
                hasInk: function () { return strokes.length > 0; },
                // PNG, ink on white. Calls back with null when the browser cannot make one.
                toBlob: function (cb) {
                    var w = canvas.width || 600;
                    var h = canvas.height || 200;
                    var off = document.createElement('canvas');
                    off.width = w;
                    off.height = h;
                    var oc = off.getContext('2d');
                    oc.fillStyle = '#ffffff';
                    oc.fillRect(0, 0, w, h);
                    // paintTo() clears its canvas first, so the strokes are drawn on a copy and laid over the white
                    var tmp = document.createElement('canvas');
                    tmp.width = w;
                    tmp.height = h;
                    paintTo(tmp.getContext('2d'), w, h, window.devicePixelRatio || 1);
                    oc.drawImage(tmp, 0, 0);
                    if (off.toBlob) {
                        off.toBlob(function (b) { cb(b); }, 'image/png');
                    } else {
                        cb(null);
                    }
                }
            };
        }

        // Adds the drawn signatures to the data that is sent, as PNG files under the field's name.
        // Never rejects: a signature that cannot be made is simply missing (the server then says "required").
        function collectSignatures(data) {
            var jobs = [];
            each(form.querySelectorAll('.imagint-form__field--signature'), function (f) {
                if (f.classList.contains('is-cond-hidden')) return;
                var pad = f.querySelector('.imagint-form__sign');
                var api = pad && pad._imagintSign;
                if (!api || !api.hasInk()) return;
                jobs.push(new Promise(function (resolve) {
                    try {
                        api.toBlob(function (blob) {
                            if (blob) data.append(f.getAttribute('data-field'), blob, 'signature.png');
                            resolve();
                        });
                    } catch (e) {
                        resolve();
                    }
                }));
            });
            return Promise.all(jobs);
        }

        // Country / phone with flag: a button with the flag opens a searchable list.
        var COUNTRY_MAIN = { '1': 'US', '7': 'RU', '44': 'GB', '47': 'NO', '61': 'AU', '212': 'MA', '262': 'RE', '590': 'GP', '599': 'CW' };
        var ccUid = 0;

        function plain(t) {
            t = String(t || '');
            if (t.normalize) t = t.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            return t.toLowerCase();
        }

        function initCountry(box) {
            var mode = box.getAttribute('data-mode');
            var btn = box.querySelector('.imagint-form__cc-btn');
            var flag = box.querySelector('.imagint-form__cc-flag');
            var label = box.querySelector('.imagint-form__cc-text');
            var isoInput = box.querySelector('.imagint-form__cc-iso');
            var number = box.querySelector('.imagint-form__cc-number');
            var dataEl = box.querySelector('.imagint-form-countries-data');
            var flags = box.getAttribute('data-flags') || '';
            var txtPick = box.getAttribute('data-txt-pick') || '';
            var txtLabel = box.getAttribute('data-txt-label') || '';
            var def = box.getAttribute('data-default') || '';
            var phone = mode === 'phone';
            if (!btn || !isoInput || !dataEl) return;

            var raw = [];
            try { raw = JSON.parse(dataEl.textContent) || []; } catch (e) { raw = []; }
            if (!raw.length) return;

            var lang = document.documentElement.lang || (navigator.language || 'en');
            var names = null;
            try { names = new Intl.DisplayNames([lang], { type: 'region' }); } catch (e) { names = null; }

            function localName(iso, fallback) {
                if (!names) return fallback;
                try {
                    var n = names.of(iso);
                    return n && n !== iso ? n : fallback;
                } catch (e) {
                    return fallback;
                }
            }

            var pref = (box.getAttribute('data-pref') || '').split(',').filter(Boolean);
            var items = raw.map(function (c) {
                var n = localName(c[0], c[1]);
                return { iso: c[0], name: n, en: c[1], dial: c[2], key: plain(n + ' ' + c[1] + ' ' + c[0] + ' +' + c[2]) };
            });
            var byIso = {};
            items.forEach(function (it) { byIso[it.iso] = it; });
            try {
                items.sort(function (a, b) { return a.name.localeCompare(b.name, lang); });
            } catch (e) { /* keep the server order */ }
            var top = [];
            pref.forEach(function (iso) { if (byIso[iso]) top.push(byIso[iso]); });
            var ordered = top.concat(items.filter(function (it) { return top.indexOf(it) === -1; }));

            var uid = 'imagint-cc-' + (++ccUid);
            var pop = document.createElement('div');
            pop.className = 'imagint-form__cc-pop';
            pop.hidden = true;
            var search = document.createElement('input');
            search.type = 'text';
            search.className = 'imagint-form__cc-search';
            search.setAttribute('data-cc-search', '1');
            search.setAttribute('autocomplete', 'off');
            search.setAttribute('role', 'combobox');
            search.setAttribute('aria-expanded', 'true');
            search.setAttribute('aria-controls', uid + '-list');
            search.setAttribute('aria-autocomplete', 'list');
            search.setAttribute('aria-label', box.getAttribute('data-txt-search') || 'Search');
            search.placeholder = box.getAttribute('data-txt-search') || '';
            var ul = document.createElement('ul');
            ul.className = 'imagint-form__cc-list';
            ul.id = uid + '-list';
            ul.setAttribute('role', 'listbox');
            ul.setAttribute('aria-label', txtLabel);
            pop.appendChild(search);
            pop.appendChild(ul);
            box.appendChild(pop);
            btn.setAttribute('aria-controls', ul.id);

            var shown = []; // the items listed now
            var active = -1;
            var built = false;

            function dialOf(iso) { return byIso[iso] ? byIso[iso].dial : ''; }

            function paintButton() {
                var it = byIso[isoInput.value];
                if (it) {
                    flag.src = flags + it.iso + '.svg';
                    flag.hidden = false;
                    label.textContent = phone ? '+' + it.dial : it.name;
                    btn.setAttribute('aria-label', txtLabel + ': ' + it.name + (phone ? ' +' + it.dial : ''));
                } else {
                    flag.hidden = true;
                    flag.removeAttribute('src');
                    label.textContent = txtPick;
                    btn.setAttribute('aria-label', txtLabel + ': ' + txtPick);
                }
            }

            function choose(iso, silent) {
                isoInput.value = iso && byIso[iso] ? iso : '';
                paintButton();
                if (!silent) fireChange(isoInput);
            }

            function draw(filter) {
                var q = plain(filter).replace(/^\+/, '').trim();
                shown = q ? ordered.filter(function (it) { return it.key.indexOf(q) > -1; }) : ordered;
                ul.textContent = '';
                if (!shown.length) {
                    var none = document.createElement('li');
                    none.className = 'imagint-form__cc-none';
                    none.textContent = box.getAttribute('data-txt-none') || '';
                    ul.appendChild(none);
                    active = -1;
                    search.removeAttribute('aria-activedescendant');
                    return;
                }
                shown.forEach(function (it, i) {
                    var li = document.createElement('li');
                    li.className = 'imagint-form__cc-item' + (!q && top.length && i === top.length - 1 ? ' is-last-top' : '');
                    li.id = uid + '-o' + i;
                    li.setAttribute('role', 'option');
                    li.setAttribute('data-iso', it.iso);
                    li.setAttribute('aria-selected', it.iso === isoInput.value ? 'true' : 'false');
                    var img = document.createElement('img');
                    img.alt = '';
                    img.width = 22;
                    img.height = 15;
                    img.loading = 'lazy';
                    img.src = flags + it.iso + '.svg';
                    var nm = document.createElement('span');
                    nm.className = 'imagint-form__cc-name';
                    nm.textContent = it.name;
                    var dl = document.createElement('span');
                    dl.className = 'imagint-form__cc-dialcode';
                    dl.textContent = '+' + it.dial;
                    li.appendChild(img);
                    li.appendChild(nm);
                    li.appendChild(dl);
                    ul.appendChild(li);
                });
                var sel = -1;
                shown.forEach(function (it, i) { if (it.iso === isoInput.value && sel < 0) sel = i; });
                setActive(q ? 0 : (sel > -1 ? sel : 0), !!q);
            }

            function setActive(i, noScroll) {
                var lis = ul.querySelectorAll('.imagint-form__cc-item');
                if (!lis.length) return;
                i = Math.max(0, Math.min(lis.length - 1, i));
                if (active > -1 && lis[active]) lis[active].classList.remove('is-active');
                active = i;
                lis[i].classList.add('is-active');
                search.setAttribute('aria-activedescendant', lis[i].id);
                if (!noScroll && lis[i].scrollIntoView) lis[i].scrollIntoView({ block: 'nearest' });
            }

            function isOpen() { return !pop.hidden; }

            function open() {
                if (isOpen()) return;
                pop.hidden = false;
                btn.setAttribute('aria-expanded', 'true');
                search.value = '';
                draw('');
                search.focus();
            }

            function close(focusBtn) {
                if (!isOpen()) return;
                pop.hidden = true;
                btn.setAttribute('aria-expanded', 'false');
                if (focusBtn) btn.focus();
            }

            function pick(i) {
                if (!shown[i]) return;
                choose(shown[i].iso);
                close(false);
                if (phone && number) number.focus(); else btn.focus();
            }

            btn.addEventListener('click', function () { isOpen() ? close(true) : open(); });
            btn.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    open();
                }
            });

            search.addEventListener('input', function () { draw(search.value); });
            search.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
                else if (e.key === 'Home') { e.preventDefault(); setActive(0); }
                else if (e.key === 'End') { e.preventDefault(); setActive(shown.length - 1); }
                else if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); pick(active); }
                else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(true); }
                else if (e.key === 'Tab') { close(false); }
            });

            ul.addEventListener('mousedown', function (e) { e.preventDefault(); }); // keep focus in the search box
            ul.addEventListener('click', function (e) {
                var li = e.target.closest ? e.target.closest('.imagint-form__cc-item') : null;
                if (!li) return;
                var idx = Array.prototype.indexOf.call(ul.children, li);
                pick(idx);
            });
            ul.addEventListener('mousemove', function (e) {
                var li = e.target.closest ? e.target.closest('.imagint-form__cc-item') : null;
                if (!li) return;
                var idx = Array.prototype.indexOf.call(ul.children, li);
                if (idx !== active) setActive(idx, true);
            });

            function outside(e) {
                if (!document.body.contains(box)) {
                    document.removeEventListener('pointerdown', outside, true);
                    return;
                }
                if (isOpen() && !box.contains(e.target)) close(false);
            }
            document.addEventListener('pointerdown', outside, true);

            // Typing "+65 8123 4567" in the number box picks Singapore and keeps the rest.
            if (phone && number) {
                number.addEventListener('input', function () {
                    var v = number.value.replace(/^\s+/, '');
                    if (v.charAt(0) !== '+') return;
                    var digits = v.replace(/\D+/g, '');
                    var cur = isoInput.value;
                    for (var len = 4; len >= 1; len--) {
                        var d = digits.slice(0, len);
                        if (d.length < len) continue;
                        var match = ordered.filter(function (it) { return it.dial === d; });
                        if (!match.length) continue;
                        var hit = null;
                        if (cur && dialOf(cur) === d) {
                            hit = byIso[cur];
                        } else if (COUNTRY_MAIN[d] && byIso[COUNTRY_MAIN[d]]) {
                            hit = byIso[COUNTRY_MAIN[d]];
                        } else {
                            hit = match[0];
                        }
                        if (hit) {
                            if (hit.iso !== cur) choose(hit.iso);
                            // the +dial is already known: leave only the rest of the number
                            var rest = digits.slice(d.length);
                            number.value = rest;
                        }
                        return;
                    }
                });
            }

            afterReset(function () { choose(def, true); close(false); });
            choose(def, true);

            box._imagintCC = {
                iso: function () { return isoInput.value; },
                dial: function () { return dialOf(isoInput.value); }
            };
        }

        each(form.querySelectorAll('.imagint-form__field--rating'), initRating);
        each(form.querySelectorAll('.imagint-form__field--range'), initRange);
        each(form.querySelectorAll('.imagint-form__sign'), initSignature);
        each(form.querySelectorAll('.imagint-form__cc'), initCountry);

        /* ---------- conditional logic ---------- */

        var conditional = [];

        each(form.querySelectorAll('.imagint-form__field[data-logic]'), function (el) {
            var logic = null;
            try { logic = JSON.parse(el.getAttribute('data-logic')); } catch (e) { logic = null; }
            if (!logic || !logic.r || !logic.r.length) return;
            conditional.push({
                el: el,
                name: el.getAttribute('data-field'),
                action: logic.a === 'hide' ? 'hide' : 'show',
                match: logic.m === 'any' ? 'any' : 'all',
                rules: logic.r
            });
        });

        // What a field holds right now, as a list of trimmed strings (none when empty).
        function rawValues(name) {
            var out = [];
            var box = fieldBox(name);

            if (!box) {
                // A hidden-type field is not wrapped in a field box.
                var h = form.querySelector('input[type="hidden"][name="' + name + '"]');
                if (h && String(h.value).trim() !== '') out.push(String(h.value).trim());
                return out;
            }

            if (box.classList.contains('imagint-form__field--file')) {
                var fi = box.querySelector('input[type="file"]');
                each(fi && fi.files ? fi.files : [], function (file) { out.push(file.name); });
                return out;
            }

            if (box.classList.contains('imagint-form__field--acceptance')) {
                var tick = box.querySelector('input[type="checkbox"]');
                return tick && tick.checked ? ['yes'] : [];
            }

            if (box.classList.contains('imagint-form__field--signature')) {
                var spad = box.querySelector('.imagint-form__sign');
                return spad && spad._imagintSign && spad._imagintSign.hasInk() ? ['signed'] : [];
            }

            if (box.classList.contains('imagint-form__field--range')) {
                var ri = box.querySelector('.imagint-form__range');
                return ri && ri.value !== '' ? [String(ri.value)] : [];
            }

            if (box.classList.contains('imagint-form__field--country')) {
                var ci = box.querySelector('.imagint-form__cc-iso');
                return ci && ci.value ? [String(ci.value)] : [];
            }

            if (box.classList.contains('imagint-form__field--radio') || box.classList.contains('imagint-form__field--checkbox') || box.classList.contains('imagint-form__field--rating') || box.classList.contains('imagint-form__field--image_choice')) {
                each(box.querySelectorAll('input:checked'), function (i) { out.push(String(i.value)); });
                return out;
            }

            var input = box.querySelector('.imagint-form__input');
            var v = input ? String(input.value || '').trim() : '';
            if (v !== '') out.push(v);
            return out;
        }

        function isNum(v) {
            return v !== '' && isFinite(Number(v));
        }

        // Same rules as the server (Imagint_Form_Handler::condition_test).
        function test(op, vals, target) {
            var t = String(target || '').trim();
            var tl = t.toLowerCase();
            var hit = false;
            var i;

            switch (op) {
                case 'empty':
                    return vals.length === 0;
                case 'nempty':
                    return vals.length > 0;
                case 'eq':
                case 'neq':
                    for (i = 0; i < vals.length; i++) {
                        if (vals[i].toLowerCase() === tl) { hit = true; break; }
                    }
                    return op === 'eq' ? hit : !hit;
                case 'contains':
                case 'ncontains':
                    if (t !== '') {
                        for (i = 0; i < vals.length; i++) {
                            if (vals[i].toLowerCase().indexOf(tl) > -1) { hit = true; break; }
                        }
                    }
                    return op === 'contains' ? hit : !hit;
                case 'gt':
                case 'lt':
                    if (!isNum(t)) return false;
                    for (i = 0; i < vals.length; i++) {
                        if (isNum(vals[i]) && (op === 'gt' ? Number(vals[i]) > Number(t) : Number(vals[i]) < Number(t))) return true;
                    }
                    return false;
            }
            return false;
        }

        // Works out who is visible (a hidden field counts as empty for the fields that depend
        // on it; same passes and order as the server), then updates the page.
        function applyLogic() {
            if (!conditional.length || inEditor) return;

            var shown = {};
            conditional.forEach(function (c) { shown[c.name] = true; });

            for (var pass = 0; pass <= conditional.length; pass++) {
                var changed = false;
                conditional.forEach(function (c) {
                    var results = c.rules.map(function (r) {
                        var vals = shown[r[0]] === false ? [] : rawValues(r[0]);
                        return test(r[1], vals, r[2]);
                    });
                    var ok = c.match === 'any' ? results.indexOf(true) > -1 : results.indexOf(false) === -1;
                    var show = c.action === 'hide' ? !ok : ok;
                    if (show !== shown[c.name]) {
                        shown[c.name] = show;
                        changed = true;
                    }
                });
                if (!changed) break;
            }

            conditional.forEach(function (c) {
                var hide = !shown[c.name];
                var was = c.el.classList.contains('is-cond-hidden');

                c.el.classList.toggle('is-cond-hidden', hide);
                // Disabled inputs are skipped by the browser's validation and by FormData.
                each(inputsOf(c.el), function (i) { i.disabled = hide; });
                each(c.el.querySelectorAll('.imagint-form__cc-btn, .imagint-form__cc-iso, .imagint-form__pw-toggle, .imagint-form__sign-clear'), function (i) { i.disabled = hide; });

                if (hide) {
                    clearFieldError(c.el);
                } else if (was) {
                    c.el.classList.remove('is-cond-shown');
                    void c.el.offsetWidth; // restart the fade
                    c.el.classList.add('is-cond-shown');
                }
            });

            // A step can lose or gain its last visible field: update the progress and the buttons.
            if (ms) ms.refresh();
        }

        if (conditional.length && !inEditor) {
            form.addEventListener('input', applyLogic);
            form.addEventListener('change', applyLogic);
            form.addEventListener('reset', function () { setTimeout(applyLogic, 0); });
            applyLogic();
        }

        /* ---------- file dropzones ---------- */

        function initDropzone(zone) {
            var input = zone.querySelector('input[type="file"]');
            var list = zone.parentNode.querySelector('.imagint-form__filelist');
            if (!input || !list) return;

            var multiple = input.multiple;
            var dt = null;
            try { dt = new DataTransfer(); } catch (e) { dt = null; } // very old browsers: no remove buttons

            function current() {
                return Array.prototype.slice.call(dt ? dt.files : input.files || []);
            }

            function render() {
                list.textContent = '';
                current().forEach(function (file, index) {
                    var li = document.createElement('li');
                    var name = document.createElement('span');
                    name.className = 'imagint-form__file-name';
                    name.textContent = file.name;
                    var size = document.createElement('span');
                    size.className = 'imagint-form__file-size';
                    size.textContent = fmtSize(file.size);
                    li.appendChild(name);
                    li.appendChild(size);

                    if (dt) {
                        var remove = document.createElement('button');
                        remove.type = 'button';
                        remove.className = 'imagint-form__file-remove';
                        remove.setAttribute('data-index', String(index));
                        remove.setAttribute('aria-label', fmt(form.dataset.msgFileRemove || 'Remove %s', file.name));
                        remove.textContent = '\u00d7';
                        li.appendChild(remove);
                    }
                    list.appendChild(li);
                });
                zone.classList.toggle('has-files', current().length > 0);
            }

            input.addEventListener('change', function () {
                if (dt) {
                    var picked = Array.prototype.slice.call(input.files || []);
                    // A cancelled dialog empties the input in some browsers: keep what we had.
                    if (picked.length) {
                        if (!multiple) dt = new DataTransfer();
                        picked.forEach(function (file) {
                            var dup = Array.prototype.some.call(dt.files, function (x) {
                                return x.name === file.name && x.size === file.size && x.lastModified === file.lastModified;
                            });
                            if (!dup) dt.items.add(file);
                        });
                    }
                    input.files = dt.files;
                }
                render();
            });

            list.addEventListener('click', function (e) {
                var btn = e.target.closest ? e.target.closest('.imagint-form__file-remove') : null;
                if (!btn || !dt) return;
                var drop = parseInt(btn.getAttribute('data-index'), 10);
                var next = new DataTransfer();
                current().forEach(function (file, i) {
                    if (i !== drop) next.items.add(file);
                });
                dt = next;
                input.files = dt.files;
                render();
                recheck({ target: input });
                applyLogic();
                input.focus();
            });

            ['dragenter', 'dragover'].forEach(function (name) {
                zone.addEventListener(name, function () { zone.classList.add('is-dragover'); });
            });
            ['dragleave', 'dragend', 'drop'].forEach(function (name) {
                zone.addEventListener(name, function () { zone.classList.remove('is-dragover'); });
            });

            form.addEventListener('reset', function () {
                setTimeout(function () {
                    if (dt) dt = new DataTransfer();
                    render();
                }, 0);
            });
        }

        each(form.querySelectorAll('.imagint-form__dropzone'), initDropzone);

        /* ---------- Captcha ---------- */

        // The script object of the visible box's provider (grecaptcha, turnstile or hcaptcha).
        function boxApi() {
            if (captchaType === 'v2') return window.grecaptcha || null;
            if (captchaType === 'turnstile') return window.turnstile || null;
            if (captchaType === 'hcaptcha') return window.hcaptcha || null;
            return null;
        }

        // The token of the solved box, or '' while it is not solved.
        function boxResponse() {
            var api = boxApi();
            if (!boxCaptcha || captchaId === null || !api) return '';
            try { return api.getResponse(captchaId) || ''; } catch (e) { return ''; }
        }

        function resetCaptcha() {
            var api = boxApi();
            if (boxCaptcha && captchaId !== null && api) {
                try { api.reset(captchaId); } catch (e) { /* ignore */ }
            }
        }

        function loadBox() {
            return captchaType === 'v2' ? loadRecaptcha() : loadChallenge(captchaType);
        }

        function renderBox() {
            var holder = form.querySelector('.imagint-form__captcha');
            if (!holder || captchaId !== null || holder.getAttribute('data-started')) return;
            holder.setAttribute('data-started', '1');

            loadBox().then(function (g) {
                captchaId = g.render(holder, {
                    sitekey: captchaKey,
                    theme: holder.getAttribute('data-theme') || 'light',
                    size: holder.getAttribute('data-size') || 'normal',
                    callback: function () {
                        var f = fieldOf(holder);
                        if (f) clearFieldError(f);
                    }
                });
            }, function () {
                holder.removeAttribute('data-started');
            });
        }

        if (boxCaptcha) {
            // Draw the box when the form is about to be seen, so pages stay light.
            if ('IntersectionObserver' in window) {
                var seen = new IntersectionObserver(function (entries) {
                    if (entries.some(function (en) { return en.isIntersecting; })) {
                        seen.disconnect();
                        renderBox();
                    }
                }, { rootMargin: '300px' });
                seen.observe(form);
            } else {
                renderBox();
            }
        } else if (captchaType === 'v3') {
            // Load Google's script on the first touch of the form.
            var warm = function () {
                form.removeEventListener('focusin', warm);
                form.removeEventListener('pointerdown', warm);
                loadRecaptcha().catch(function () { /* retried on submit */ });
            };
            form.addEventListener('focusin', warm);
            form.addEventListener('pointerdown', warm);
        }

        /* Resolves with the token to send (empty when no captcha is in use). */
        function getCaptchaToken() {
            if (boxCaptcha) {
                return Promise.resolve(boxResponse());
            }
            if (captchaType === 'v3') {
                return loadRecaptcha().then(function (g) {
                    return g.execute(captchaKey, { action: form.dataset.captchaAction || 'imagint_form' });
                });
            }
            return Promise.resolve('');
        }

        /* ---------- submit ---------- */

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (busy) return;

            // Multi-step: before the last step, "submit" just means Next.
            if (ms && ms.interceptSubmit()) return;

            clearErrors();

            // Submitting from the Elementor editor would send real emails.
            if (inEditor) {
                showMessage(form.dataset.msgEditor || '', 'error');
                return;
            }

            var firstBad = ms ? ms.firstInvalid() : null; // opens the step that has the problem
            if (!firstBad) firstBad = validateAll();
            if (firstBad) {
                showMessage(form.dataset.msgFix || form.dataset.msgInvalid || '', 'error');
                firstBad.focus();
                return;
            }

            var data = new FormData(form);
            data.append('action', 'imagint_form_submit');
            data.append('post_id', form.dataset.postId || '');
            data.append('widget_id', form.dataset.widgetId || '');
            data.append('ts', form.dataset.ts || '');

            setBusy(true);

            collectSignatures(data).then(function () {
                return getCaptchaToken();
            }).then(function (token) {
                if (captchaType) data.append('captcha_token', token || '');
                return send(data);
            }, function () {
                // The captcha provider could not be reached or refused to give a token.
                setBusy(false);
                showMessage(form.dataset.msgCaptcha || form.dataset.msgError, 'error');
                emit('imagint-form:error', {});
            });
        });

        function send(data) {
            return fetch(form.dataset.ajaxUrl, {
                method: 'POST',
                body: data,
                credentials: 'same-origin'
            })
                .then(function (res) {
                    return res.json().catch(function () { return null; });
                })
                .then(function (json) {
                    setBusy(false);
                    resetCaptcha(); // a captcha token works once

                    if (json && json.success) {
                        var out = json.data || {};
                        form.reset();
                        showMessage(out.message || '', 'success');
                        if (box && out.whatsapp_url && /^https:\/\/wa\.me\//.test(out.whatsapp_url)) {
                            var wa = document.createElement('a');
                            wa.className = 'imagint-form__wa';
                            wa.href = out.whatsapp_url;
                            wa.target = '_blank';
                            wa.rel = 'noopener noreferrer';
                            wa.textContent = out.whatsapp_label || 'Continue on WhatsApp';
                            box.appendChild(wa);
                        }
                        if (out.hide_form) form.classList.add('is-sent');
                        emit('imagint-form:success', out);

                        if (window.dataLayer && typeof window.dataLayer.push === 'function') {
                            window.dataLayer.push({ event: 'imagint_form_success', form_name: form.dataset.formName || '' });
                        }

                        if (out.redirect) {
                            window.location.href = out.redirect;
                            return;
                        }
                        // With the form hidden, keyboard focus would be lost: park it on the message.
                        revealMessage(!!out.hide_form);
                        return;
                    }

                    var info = (json && json.data) || {};
                    var first = null;

                    if (info.errors) {
                        Object.keys(info.errors).forEach(function (name) {
                            var input = setFieldError(name, info.errors[name]);
                            if (!first) first = input;
                        });
                    }

                    showMessage(info.message || form.dataset.msgError, 'error');
                    emit('imagint-form:error', info);
                    if (first) {
                        if (ms) ms.reveal(first); // the field may be on an earlier step
                        first.focus();
                    }
                })
                .catch(function () {
                    setBusy(false);
                    resetCaptcha();
                    showMessage(form.dataset.msgError, 'error');
                    emit('imagint-form:error', {});
                });
        }
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_form.default', function ($scope) {
            initForm($scope[0].querySelector('.imagint-form'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);

/* Share Buttons: Copy link + native share sheet. No external requests. */
(function () {
    'use strict';

    const RESET_MS = 2000;

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }
        // Fallback for http pages and older browsers.
        return new Promise(function (resolve, reject) {
            const field = document.createElement('textarea');
            field.value = text;
            field.setAttribute('readonly', '');
            field.style.cssText = 'position:fixed;top:0;left:0;opacity:0;';
            document.body.appendChild(field);
            field.select();
            field.setSelectionRange(0, text.length);
            try {
                document.execCommand('copy') ? resolve() : reject(new Error('copy failed'));
            } catch (e) {
                reject(e);
            } finally {
                document.body.removeChild(field);
            }
        });
    }

    function announce(btn, message) {
        const root = btn.closest('.imagint-share');
        const status = root && root.querySelector('.imagint-share__status');
        if (status) status.textContent = message;
    }

    function onCopy(btn) {
        const label = btn.querySelector('.imagint-share__label');
        const original = label ? label.textContent : '';
        const copied = btn.dataset.copiedText || '';

        copyText(btn.dataset.shareUrl || window.location.href).then(function () {
            btn.classList.add('is-copied');
            if (label && copied) label.textContent = copied;
            announce(btn, copied);

            clearTimeout(btn._imagintShareTimer);
            btn._imagintShareTimer = setTimeout(function () {
                btn.classList.remove('is-copied');
                if (label) label.textContent = original;
                announce(btn, '');
            }, RESET_MS);
        }).catch(function () {
            // Last resort: show the link so it can be copied by hand.
            window.prompt('', btn.dataset.shareUrl || window.location.href);
        });
    }

    function onNative(btn) {
        if (!navigator.share) return;
        navigator.share({
            title: btn.dataset.shareTitle || document.title,
            url: btn.dataset.shareUrl || window.location.href
        }).catch(function () { /* cancelled */ });
    }

    // One listener for every widget, also for ones added later by Elementor.
    document.addEventListener('click', function (e) {
        const btn = e.target.closest ? e.target.closest('.imagint-share__btn[data-share-action]') : null;
        if (!btn) return;
        e.preventDefault();
        if (btn.dataset.shareAction === 'copy') onCopy(btn);
        else if (btn.dataset.shareAction === 'native') onNative(btn);
    });

    // The share sheet only exists on some browsers / devices: reveal the button there.
    function revealNative(scope) {
        if (!navigator.share) return;
        (scope || document).querySelectorAll('.imagint-share__btn--native[hidden]').forEach(function (b) {
            b.hidden = false;
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { revealNative(); });
    } else {
        revealNative();
    }

    window.addEventListener('elementor/frontend/init', function () {
        if (window.elementorFrontend && window.elementorFrontend.hooks) {
            window.elementorFrontend.hooks.addAction('frontend/element_ready/imagint_share_buttons.default', function ($el) {
                revealNative($el && $el[0] ? $el[0] : document);
            });
        }
    });
})();

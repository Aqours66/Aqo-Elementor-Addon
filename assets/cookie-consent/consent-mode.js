/**
 * Google Consent Mode v2 defaults. Printed in <head> before any Google tag.
 *
 * Every storage type starts "denied" (security storage is always granted). A visitor who already
 * chose is restored straight away, so a returning visitor never has a denied first hit. The
 * banner script sends the update when a choice is made.
 *
 * Reads window.imagintConsentHead = { name, version, days }.
 */
(function () {
	'use strict';

	var cfg = window.imagintConsentHead;
	if (!cfg) {
		return;
	}

	var w = window;
	w.dataLayer = w.dataLayer || [];
	if (typeof w.gtag !== 'function') {
		w.gtag = function () { w.dataLayer.push(arguments); };
	}

	w.gtag('consent', 'default', {
		ad_storage: 'denied',
		ad_user_data: 'denied',
		ad_personalization: 'denied',
		analytics_storage: 'denied',
		functionality_storage: 'denied',
		personalization_storage: 'denied',
		security_storage: 'granted',
		wait_for_update: 500,
	});

	var saved = null;
	try {
		var parts = (document.cookie || '').split(';');
		for (var i = 0; i < parts.length; i++) {
			var p = parts[i].replace(/^\s+/, '');
			if (p.indexOf(cfg.name + '=') === 0) {
				var data = JSON.parse(decodeURIComponent(p.slice(cfg.name.length + 1)));
				if (data && String(data.v) === String(cfg.version) && typeof data.t === 'number' &&
					Date.now() - data.t <= (parseInt(cfg.days, 10) || 180) * 86400000 && data.c && typeof data.c === 'object') {
					saved = data.c;
				}
				break;
			}
		}
	} catch (e) {
		saved = null;
	}

	if (saved) {
		var g = function (v) { return v === 1 || v === true ? 'granted' : 'denied'; };
		w.gtag('consent', 'update', {
			ad_storage: g(saved.marketing),
			ad_user_data: g(saved.marketing),
			ad_personalization: g(saved.marketing),
			analytics_storage: g(saved.analytics),
			functionality_storage: g(saved.preferences),
			personalization_storage: g(saved.preferences),
		});
	}
}());

'use strict';

/**
 * Back In Stock signup: the request carries the product and the email, every
 * answer of the server shows the right message, bad input never reaches the
 * server, the editor never sends anything, and a variable product shows the
 * form only for a variation that is out of stock. Runs the readable source and
 * the minified build the same way.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/back-in-stock/back-in-stock.js', 'assets/back-in-stock/back-in-stock.min.js'];
const JQUERY = fs.readFileSync(require.resolve('jquery/dist/jquery.js'), 'utf8');

function page({ variable = false, consent = false } = {}) {
	return (
		(variable ? '<form class="variations_form" data-product_id="7"></form>' : '') +
		`<div class="imagint-bis" data-imagint-bis data-product="7" data-variable="${variable ? 1 : 0}" ${variable ? 'hidden' : ''} ` +
		'data-text-success="Thanks!" data-text-exists="Already listed." data-text-invalid="Bad email." data-text-instock="In stock now." data-text-consent="Tick the box." data-text-error="Oops.">' +
		'<form class="imagint-bis__form"><input type="hidden" name="product_id" value="7"><input type="hidden" name="variation_id" value="0">' +
		'<input type="text" name="imagint_hp" value=""><input type="email" name="email" class="imagint-bis__input"><button type="submit" class="imagint-bis__btn">Notify</button>' +
		(consent ? '<input type="checkbox" name="consent" value="1">' : '') +
		'</form><div class="imagint-bis__msg"></div></div>'
	);
}

function boot(src, { editor = false, me, ...opts } = {}) {
	const dom = new JSDOM(`<body class="${editor ? 'elementor-editor-active' : ''}">${page(opts)}</body>`, {
		url: 'https://example.test/',
		runScripts: 'outside-only',
		pretendToBeVisual: true,
	});
	const win = dom.window;
	win.imagintBis = { url: '/?wc-ajax=imagint_bis_subscribe' };
	if (me !== undefined) {
		win.imagintBis.me = '/?wc-ajax=imagint_bis_me';
	}
	win.eval(JQUERY);
	win.requests = [];
	win.fetch = (url, init) => {
		win.requests.push({ url, body: String(init.body) });
		if (String(url).includes('imagint_bis_me')) {
			return Promise.resolve({ text: () => Promise.resolve(JSON.stringify({ success: true, data: { email: me || '' } })) });
		}
		return Promise.resolve({ text: () => Promise.resolve(JSON.stringify(win.reply || { success: true, data: { code: 'subscribed' } })) });
	};
	win.eval(read(src));
	return new Promise((resolve) => setTimeout(() => resolve(win), 20));
}

const submit = (win, email) => {
	const d = win.document;
	d.querySelector('.imagint-bis__input').value = email;
	d.querySelector('form.imagint-bis__form').dispatchEvent(new win.Event('submit', { cancelable: true, bubbles: true }));
	return new Promise((resolve) => setTimeout(resolve, 20));
};
const msg = (win) => win.document.querySelector('.imagint-bis__msg');

for (const src of SOURCES) {
	test(`${src}: sends product and email, shows the success text and hides the form`, async () => {
		const win = await boot(src);
		await submit(win, '  Ann@Example.com ');
		assert.equal(win.requests.length, 1);
		assert.equal(win.requests[0].url, '/?wc-ajax=imagint_bis_subscribe');
		assert.match(win.requests[0].body, /product_id=7/);
		assert.match(win.requests[0].body, /variation_id=0/);
		assert.match(win.requests[0].body, /email=Ann%40Example\.com/);
		assert.equal(msg(win).textContent, 'Thanks!');
		assert.ok(msg(win).classList.contains('imagint-bis__msg--ok'));
		assert.ok(win.document.querySelector('.imagint-bis').classList.contains('is-done'));
	});

	test(`${src}: answers of the server map to the widget texts`, async () => {
		const cases = [
			[{ success: true, data: { code: 'exists' } }, 'Already listed.', 'ok'],
			[{ success: false, data: { code: 'in_stock' } }, 'In stock now.', 'ok'],
			[{ success: false, data: { code: 'invalid_email' } }, 'Bad email.', 'err'],
			[{ success: false, data: { code: 'rate' } }, 'Oops.', 'err'],
		];
		for (const [reply, text, kind] of cases) {
			const win = await boot(src);
			win.reply = reply;
			await submit(win, 'a@b.co');
			assert.equal(msg(win).textContent, text);
			assert.ok(msg(win).classList.contains(`imagint-bis__msg--${kind}`));
		}
	});

	test(`${src}: an invalid email or a missing consent never reaches the server`, async () => {
		let win = await boot(src);
		await submit(win, 'not-an-email');
		assert.equal(win.requests.length, 0);
		assert.equal(msg(win).textContent, 'Bad email.');

		win = await boot(src, { consent: true });
		await submit(win, 'a@b.co');
		assert.equal(win.requests.length, 0);
		assert.equal(msg(win).textContent, 'Tick the box.');

		win.document.querySelector('input[name="consent"]').checked = true;
		await submit(win, 'a@b.co');
		assert.equal(win.requests.length, 1);
		assert.match(win.requests[0].body, /consent=1/);
	});

	test(`${src}: the Elementor editor preview never sends anything`, async () => {
		const win = await boot(src, { editor: true });
		await submit(win, 'a@b.co');
		assert.equal(win.requests.length, 0);
	});

	test(`${src}: a failing request shows the error text and frees the button`, async () => {
		const win = await boot(src);
		win.fetch = () => Promise.reject(new Error('offline'));
		await submit(win, 'a@b.co');
		assert.equal(msg(win).textContent, 'Oops.');
		assert.equal(win.document.querySelector('.imagint-bis__btn').disabled, false);
	});

	test(`${src}: a variable product shows the form only for an out of stock variation`, async () => {
		const win = await boot(src, { variable: true });
		const root = win.document.querySelector('.imagint-bis');
		const $form = win.jQuery('form.variations_form');
		assert.equal(root.hidden, true);

		$form.trigger('found_variation', [{ variation_id: 55, is_in_stock: false }]);
		assert.equal(root.hidden, false);
		assert.equal(root.querySelector('input[name="variation_id"]').value, '55');

		await submit(win, 'a@b.co');
		assert.match(win.requests[0].body, /variation_id=55/);

		$form.trigger('found_variation', [{ variation_id: 56, is_in_stock: true }]);
		assert.equal(root.hidden, true);
		assert.equal(root.querySelector('input[name="variation_id"]').value, '0');

		$form.trigger('found_variation', [{ variation_id: 55, is_in_stock: false }]);
		$form.trigger('reset_data');
		assert.equal(root.hidden, true);
	});
}

test('the signup is wired into the plugin', () => {
	const loader = read('includes/class-assets-loader.php');
	assert.match(loader, /'back-in-stock-script'[\s\S]*?assets\/back-in-stock\/back-in-stock\.js/);

	const widget = read('widgets/product-stock-widget.php');
	assert.match(widget, /get_script_depends[\s\S]*?back-in-stock-script/);
	assert.match(widget, /Imagint_Back_In_Stock::form_html/);

	const main = read('includes/class-elementor-addon.php');
	assert.match(main, /class-back-in-stock\.php/);
	assert.match(main, /Imagint_Back_In_Stock::init\(\)/);

	const uninstall = read('uninstall.php');
	assert.match(uninstall, /delete_post_meta_by_key\( '_imagint_bis' \)/);
});

for (const src of SOURCES) {
	test(`${src}: fills in the visitor's own email, once, and never overwrites what was typed`, async () => {
		const win = await boot(src, { me: 'Me@Example.com' });
		const input = win.document.querySelector('.imagint-bis__input');
		assert.equal(input.value, 'Me@Example.com');
		assert.equal(win.requests.filter((r) => r.url.includes('imagint_bis_me')).length, 1);
	});

	test(`${src}: a guest gets an empty form and the editor makes no request`, async () => {
		const guest = await boot(src, { me: '' });
		assert.equal(guest.document.querySelector('.imagint-bis__input').value, '');

		const editor = await boot(src, { me: 'me@example.com', editor: true });
		assert.equal(editor.document.querySelector('.imagint-bis__input').value, '');
		assert.equal(editor.requests.length, 0);
	});

	test(`${src}: without the "me" address nothing extra is requested`, async () => {
		const win = await boot(src);
		assert.equal(win.requests.length, 0);
	});
}

test('the old-signup clean-up and the email lookup are wired in', () => {
	const bis = read('includes/class-back-in-stock.php');
	assert.match(bis, /wc_ajax_imagint_bis_me/);
	assert.match(bis, /CLEANUP_CRON/);
	assert.match(bis, /function cleanup\(/);

	const uninstall = read('uninstall.php');
	assert.match(uninstall, /imagint_bis_keep_days/);
	assert.match(uninstall, /imagint_bis_cleanup/);

	const admin = read('includes/class-back-in-stock-admin.php');
	assert.match(admin, /imagint_bis_save_cleanup/);
	assert.match(read('includes/class-elementor-addon.php'), /class-back-in-stock-admin\.php/);
});

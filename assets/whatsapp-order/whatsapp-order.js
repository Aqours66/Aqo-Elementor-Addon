/* WhatsApp Order Button: add the chosen options and quantity to the message when clicked. */
(function () {
	'use strict';

	var TOKEN = /\{(product|options|quantity|sku|link)\}/g;

	// A line whose value is empty is left out.
	function buildMessage(template, values) {
		return template.split(/\r\n|\r|\n/).filter(function (line) {
			return (line.match(TOKEN) || []).every(function (t) { return values[t.slice(1, -1)] !== ''; });
		}).map(function (line) {
			return line.replace(TOKEN, function (t, key) { return values[key]; });
		}).join('\n');
	}

	// The add to cart form of this product, if the page has one.
	function findForm(id) {
		return Array.prototype.filter.call(document.querySelectorAll('form.cart'), function (form) {
			var add = form.querySelector('[name="add-to-cart"]');
			return form.getAttribute('data-product_id') === id || (add && add.value === id);
		})[0];
	}

	function onClick(e) {
		var btn = e.target.closest && e.target.closest('.imagint-wao__btn');
		if (!btn) return;

		var values = JSON.parse(btn.getAttribute('data-values'));
		var msg = btn.parentNode.querySelector('.imagint-wao__msg');
		var form = findForm(btn.getAttribute('data-product-id'));
		msg.hidden = true;

		if (form) {
			var selects = Array.prototype.slice.call(form.querySelectorAll('select[name^="attribute_"]'));
			if (selects.some(function (s) { return !s.value; })) {
				e.preventDefault();
				msg.textContent = btn.getAttribute('data-choose');
				msg.hidden = false;
				return;
			}
			values.options = selects.map(function (s) {
				var label = s.id && form.querySelector('label[for="' + s.id + '"]');
				var name = label ? label.textContent.trim() : s.name.replace(/^attribute_(pa_)?/, '');
				return name + ': ' + s.options[s.selectedIndex].text.trim();
			}).join('\n');

			var qty = form.querySelector('input[name="quantity"]');
			if (qty && Number(qty.value) > 0) values.quantity = qty.value;
		}

		btn.href = btn.href.split('?')[0] + '?text=' + encodeURIComponent(buildMessage(btn.getAttribute('data-template'), values));
	}

	// Delegated, so buttons added later (Loop Grid load more, popups) work too.
	document.addEventListener('click', onClick);
	document.addEventListener('auxclick', onClick);
})();

'use strict';

/**
 * Split Text Reveal: the parts that can be tested without a browser:
 * cutting text into words and letters, the animation order, the delay between
 * pieces, grouping words into lines, and reading the Elementor settings.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const path = require('node:path');

const st = require(path.join('..', '..', 'assets', 'split-text', 'split-text.js'));

test('words keep the spaces between them as separate parts', () => {
	const w = st.splitWords('Hello  big world');
	assert.deepEqual(w.map((x) => x.t), ['Hello', '  ', 'big', ' ', 'world']);
	assert.deepEqual(w.map((x) => x.ws), [false, true, false, true, false]);
});

test('leading and trailing spaces are kept, so spacing next to a link survives', () => {
	const w = st.splitWords(' hi ');
	assert.deepEqual(w.map((x) => x.t), [' ', 'hi', ' ']);
});

test('letters: plain text', () => {
	assert.deepEqual(st.splitChars('abc'), ['a', 'b', 'c']);
});

test('letters: an emoji and an accented letter stay in one piece', () => {
	assert.deepEqual(st.splitChars('é👍'), ['é', '👍']);
});

test('order: forward, backward', () => {
	assert.deepEqual(st.positions(4, 'forward'), [0, 1, 2, 3]);
	assert.deepEqual(st.positions(4, 'backward'), [3, 2, 1, 0]);
});

test('order: middle outwards starts in the middle and ends at the sides', () => {
	const p = st.positions(5, 'center');
	assert.equal(p[2], 0);
	assert.equal(p[0], 4);
	assert.equal(p[4], 4);
	assert.ok(p[1] < p[0]);
});

test('order: edges inwards is the reverse of middle outwards', () => {
	const p = st.positions(5, 'edges');
	assert.equal(p[0], 0);
	assert.equal(p[4], 0);
	assert.equal(p[2], 4);
});

test('order: random uses every position once and is the same each time', () => {
	const a = st.positions(12, 'random', 7);
	const b = st.positions(12, 'random', 7);
	assert.deepEqual(a, b);
	assert.deepEqual([...a].sort((x, y) => x - y), [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11]);
});

test('order: nothing to animate gives an empty list', () => {
	assert.deepEqual(st.positions(0, 'forward'), []);
});

test('step: a short text uses the chosen delay', () => {
	assert.equal(st.stepFor(5, 70, 1.6), 0.07);
});

test('step: a long text is squeezed so the last piece starts within the limit', () => {
	const step = st.stepFor(401, 70, 1.6);
	assert.ok(Math.abs(step * 400 - 1.6) < 1e-9);
});

test('step: 0 means no limit, and one piece has no step', () => {
	assert.equal(st.stepFor(401, 70, 0), 0.07);
	assert.equal(st.stepFor(1, 70, 1.6), 0);
});

test('lines: words with a similar top belong to the same line, numbered top to bottom', () => {
	assert.deepEqual(st.lineIndexes([0, 1, 0, 30, 31, 60]), [0, 0, 0, 1, 1, 2]);
});

test('lines: a word that sits a few pixels lower (a tall letter) stays on its line', () => {
	assert.deepEqual(st.lineIndexes([0, 3, 0, 28]), [0, 0, 0, 1]);
});

test('lines: numbering follows the vertical position even if a lower word comes first', () => {
	assert.deepEqual(st.lineIndexes([40, 0, 40]), [1, 0, 1]);
});

test('settings: defaults for an element that only turned the effect on', () => {
	const c = st.buildConfig({ ist_enable: 'yes' });
	assert.equal(c.by, 'words');
	assert.equal(c.effect, 'fade-up');
	assert.equal(c.duration, 0.7);
	assert.equal(c.stepMs, 70);
	assert.equal(c.start, 85);
	assert.equal(c.repeat, false);
	assert.equal(c.respectMotion, true);
	assert.equal(c.selector, st.DEFAULT_SELECTOR);
});

test('settings: the default delay depends on what is split', () => {
	assert.equal(st.buildConfig({ ist_by: 'chars' }).stepMs, 30);
	assert.equal(st.buildConfig({ ist_by: 'lines' }).stepMs, 120);
});

test('settings: slider values come as { size } objects', () => {
	const c = st.buildConfig({ ist_duration: { size: 1.2, unit: 'px' }, ist_start: { size: 60, unit: '%' } });
	assert.equal(c.duration, 1.2);
	assert.equal(c.start, 60);
});

test('settings: a typed delay of 0 is kept, not replaced by the default', () => {
	assert.equal(st.buildConfig({ ist_by: 'chars', ist_stagger: 0 }).stepMs, 0);
});

test('settings: nonsense values fall back safely', () => {
	const c = st.buildConfig({ ist_by: 'sentences', ist_start: 500, ist_duration: 'x', ist_ease: 'nope', ist_selector: '   ' });
	assert.equal(c.by, 'words');
	assert.equal(c.start, 100);
	assert.equal(c.duration, 0.7);
	assert.match(c.ease, /cubic-bezier/);
	assert.equal(c.selector, st.DEFAULT_SELECTOR);
});

test('settings: "reduce motion" can be switched off, and repeat on', () => {
	const c = st.buildConfig({ ist_respect_motion: 'no', ist_repeat: 'yes' });
	assert.equal(c.respectMotion, false);
	assert.equal(c.repeat, true);
});

/* ---------------------------------------------------------------------
 * The DOM part, with a very small stand-in for the browser's document.
 * ------------------------------------------------------------------- */

class FNode {
	constructor(type, name) { this.nodeType = type; this.nodeName = name; this.childNodes = []; this.parentNode = null; this.attrs = {}; this.nodeValue = ''; this.style = { props: {}, setProperty(k, v) { this.props[k] = v; } }; this._cls = new Set(); }
	get firstChild() { return this.childNodes[0] || null; }
	get nextSibling() { if (!this.parentNode) return null; const s = this.parentNode.childNodes; return s[s.indexOf(this) + 1] || null; }
	get classList() { const s = this._cls; return { contains: (c) => s.has(c), add: (...c) => c.forEach((x) => s.add(x)), remove: (c) => s.delete(c) }; }
	set className(v) { this._cls = new Set(String(v).split(/\s+/).filter(Boolean)); }
	get className() { return [...this._cls].join(' '); }
	setAttribute(k, v) { this.attrs[k] = String(v); }
	getAttribute(k) { return k in this.attrs ? this.attrs[k] : null; }
	appendChild(c) {
		if (c.nodeType === 11) { [...c.childNodes].forEach((x) => this.appendChild(x)); c.childNodes = []; return c; }
		if (c.parentNode) c.parentNode.childNodes.splice(c.parentNode.childNodes.indexOf(c), 1);
		c.parentNode = this; this.childNodes.push(c); return c;
	}
	replaceChild(nu, old) {
		const i = this.childNodes.indexOf(old);
		const list = nu.nodeType === 11 ? [...nu.childNodes] : [nu];
		if (nu.nodeType === 11) nu.childNodes = [];
		list.forEach((x) => { x.parentNode = this; });
		this.childNodes.splice(i, 1, ...list); old.parentNode = null; return old;
	}
	set textContent(v) { this.childNodes = []; const t = new FNode(3, '#text'); t.nodeValue = String(v); this.appendChild(t); }
	get textContent() { return this.nodeType === 3 ? this.nodeValue : this.childNodes.map((c) => c.textContent).join(''); }
	querySelectorAll() { return []; }
	contains(o) { for (let n = o; n; n = n.parentNode) if (n === this) return true; return false; }
}
const doc = {
	createElement: (n) => new FNode(1, n.toUpperCase()),
	createTextNode: (t) => { const n = new FNode(3, '#text'); n.nodeValue = t; return n; },
	createDocumentFragment: () => new FNode(11, '#fragment'),
};
const el = (name, ...kids) => { const n = doc.createElement(name); kids.forEach((k) => n.appendChild(typeof k === 'string' ? doc.createTextNode(k) : k)); return n; };
const find = (node, cls, out = []) => { if (node.classList && node.classList.contains(cls)) out.push(node); node.childNodes.forEach((c) => find(c, cls, out)); return out; };

test('DOM: a sentence with a link is split into words, and the link stays a link', () => {
	const p = el('p', 'Visit our ', el('a', 'shop page'), ' today');
	const units = [];
	st.collectTextNodes(p, []).forEach((n) => st.splitTextNode(doc, n, 'words', units));

	assert.equal(units.map((u) => u.textContent).join('|'), 'Visit|our|shop|page|today');
	// The link element is still there and its words are inside it.
	const a = p.childNodes.find((c) => c.nodeName === 'A');
	assert.ok(a);
	assert.equal(find(a, 'imagint-st-i').map((i) => i.textContent).join(' '), 'shop page');
	// The readable text of the whole paragraph is unchanged apart from the hidden copies.
	const visible = find(p, 'imagint-st-group').map((g) => g.textContent).join('');
	assert.equal(visible, 'Visit our shop page today');
});

test('DOM: every piece of text gets a hidden copy for screen readers, and the pieces are aria-hidden', () => {
	const p = el('p', 'Hello world');
	st.collectTextNodes(p, []).forEach((n) => st.splitTextNode(doc, n, 'words', []));
	assert.equal(find(p, 'imagint-st-sr')[0].textContent, 'Hello world');
	assert.equal(find(p, 'imagint-st-group')[0].getAttribute('aria-hidden'), 'true');
});

test('DOM: letters mode keeps each word together in one wrapper', () => {
	const p = el('p', 'ab cd');
	const units = [];
	st.collectTextNodes(p, []).forEach((n) => st.splitTextNode(doc, n, 'chars', units));
	assert.equal(units.length, 4);
	const words = find(p, 'imagint-st-w');
	assert.equal(words.length, 2);
	assert.equal(words[0].textContent, 'ab');
	assert.equal(words[1].textContent, 'cd');
});

test('DOM: text that was already split is not split again, and scripts and line breaks are left alone', () => {
	const p = el('p', 'One ', el('br'), 'two', el('script', 'var x = 1;'));
	const first = [];
	st.collectTextNodes(p, []).forEach((n) => st.splitTextNode(doc, n, 'words', first));
	assert.equal(first.length, 2);
	// A second pass finds nothing new (the pieces and the hidden copy are skipped).
	assert.equal(st.collectTextNodes(p, []).length, 0);
});

test('DOM: white space only between inline tags is not turned into a piece', () => {
	const p = el('p', el('b', 'bold'), ' ', el('i', 'italic'));
	const units = [];
	st.collectTextNodes(p, []).forEach((n) => st.splitTextNode(doc, n, 'words', units));
	assert.deepEqual(units.map((u) => u.textContent), ['bold', 'italic']);
});

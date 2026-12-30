'use strict';

/**
 * A clock for jsdom pages: replaces the page's setTimeout / setInterval so a test can move time
 * forward by hand with tick(ms), instead of waiting. Not a test file (no ".test").
 */
function clock(win) {
	let now = 0;
	let seq = 0;
	const timers = new Map();

	win.setTimeout = (fn, ms) => {
		const id = ++seq;
		timers.set(id, { at: now + (ms || 0), fn, every: 0 });
		return id;
	};
	win.setInterval = (fn, ms) => {
		const id = ++seq;
		timers.set(id, { at: now + ms, fn, every: ms });
		return id;
	};
	win.clearTimeout = win.clearInterval = (id) => {
		timers.delete(id);
	};
	win.requestAnimationFrame = (fn) => win.setTimeout(fn, 0);

	function tick(ms) {
		const end = now + ms;
		for (;;) {
			let next = null;
			for (const [id, t] of timers) {
				if (t.at <= end && (!next || t.at < next.t.at)) {
					next = { id, t };
				}
			}
			if (!next) {
				break;
			}
			now = next.t.at;
			if (next.t.every) {
				next.t.at += next.t.every;
			} else {
				timers.delete(next.id);
			}
			next.t.fn();
		}
		now = end;
	}

	return { tick, pending: () => timers.size };
}

/** Lets promises settle (fetch().then().then()). */
const settle = async () => {
	for (let i = 0; i < 6; i++) {
		await new Promise((r) => setImmediate(r));
	}
};

module.exports = { clock, settle };

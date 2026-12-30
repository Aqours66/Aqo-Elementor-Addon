'use strict';

/**
 * Business Hours: the open / closed / closing-soon logic, the "opens ..." wording,
 * special days, overnight and split hours, open 24 hours, and the timezone handling.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const path = require('node:path');

const bh = require(path.join('..', '..', 'assets', 'business-hours', 'business-hours.js'));

const TXT = {
	open: 'Open now', closed: 'Closed', soon: 'Closing soon', am: 'AM', pm: 'PM',
	closes: 'Closes at {time}', opensToday: 'Opens today at {time}', opensTomorrow: 'Opens tomorrow at {time}',
	opensDay: 'Opens {day} at {time}', reason: 'Closed today: {reason}',
};
const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
const h = (a, b) => [a * 60, b * 60];

function cfg(over = {}) {
	return Object.assign({
		tz: 'Asia/Kuala_Lumpur', offset: 0, soonMin: 60, fmt12: true, excDays: 30, txt: TXT, days: DAYS,
		week: { 1: [h(9, 18)], 2: [h(9, 18)], 3: [h(9, 18)], 4: [h(9, 18)], 5: [h(9, 18)], 6: [h(9, 13)] },
		exc: {},
	}, over);
}

// 2026-12-07 is a Monday. Kuala Lumpur is UTC+8, so 10:00 there is 02:00 UTC.
const at = (ymd, hh, mm = 0) => new Date(`${ymd}T${String(hh).padStart(2, '0')}:${String(mm).padStart(2, '0')}:00+08:00`);

function words(c, date) {
	const now = bh.nowIn(c, date);
	const st = bh.status(c, now);
	return Object.assign({ st }, bh.describe(c, st, now));
}

test('open during the day, with the closing time', () => {
	const r = words(cfg(), at('2026-12-07', 10));
	assert.equal(r.state, 'open');
	assert.equal(r.label, 'Open now');
	assert.equal(r.detail, 'Closes at 6:00 PM');
});

test('closing soon inside the warning window', () => {
	const r = words(cfg(), at('2026-12-07', 17, 30));
	assert.equal(r.state, 'soon');
	assert.equal(r.label, 'Closing soon');
});

test('closing soon can be switched off', () => {
	assert.equal(words(cfg({ soonMin: 0 }), at('2026-12-07', 17, 30)).state, 'open');
});

test('closed in the evening: opens tomorrow', () => {
	const r = words(cfg(), at('2026-12-07', 19));
	assert.equal(r.state, 'closed');
	assert.equal(r.detail, 'Opens tomorrow at 9:00 AM');
});

test('closed before opening: opens today', () => {
	assert.equal(words(cfg(), at('2026-12-07', 7)).detail, 'Opens today at 9:00 AM');
});

test('Saturday afternoon: next opening is named by weekday', () => {
	const r = words(cfg(), at('2026-12-12', 14));
	assert.equal(r.state, 'closed');
	assert.equal(r.detail, 'Opens Monday at 9:00 AM');
});

test('a closed Sunday opens tomorrow', () => {
	assert.equal(words(cfg(), at('2026-12-13', 12)).detail, 'Opens tomorrow at 9:00 AM');
});

test('a special closed day beats the weekly hours and shows the reason', () => {
	const c = cfg({ exc: { '2026-12-25': { ranges: [], label: 'Christmas' } } });
	const r = words(c, at('2026-12-25', 10));
	assert.equal(r.state, 'closed');
	assert.equal(r.detail, 'Closed today: Christmas');
});

test('a special day with its own hours', () => {
	const c = cfg({ exc: { '2026-12-24': { ranges: [h(9, 12)], label: 'Eve' } } });
	assert.equal(words(c, at('2026-12-24', 11)).detail, 'Closes at 12:00 PM');
	assert.equal(words(c, at('2026-12-24', 13)).state, 'closed');
});

test('split hours: closed at lunch, opens again today', () => {
	const c = cfg({ week: { 1: [h(9, 12), h(14, 18)] } });
	assert.equal(words(c, at('2026-12-07', 13)).detail, 'Opens today at 2:00 PM');
	assert.equal(words(c, at('2026-12-07', 15)).state, 'open');
});

test('overnight hours stay open after midnight', () => {
	const c = cfg({ week: { 5: [[22 * 60, 2 * 60]] } });
	const late = words(c, at('2026-12-11', 23));
	assert.equal(late.state, 'open');
	assert.equal(late.detail, 'Closes at 2:00 AM');
	const after = words(c, at('2026-12-12', 1));
	assert.equal(after.state, 'soon'); // one hour left is inside the default warning window
	assert.equal(after.detail, 'Closes at 2:00 AM');
	assert.equal(words(c, at('2026-12-12', 3)).state, 'closed');
});

test('open 24 hours, 7 days a week: open, with no closing time', () => {
	const week = {};
	for (let d = 0; d < 7; d++) week[d] = [[0, 1440]];
	const r = words(cfg({ week }), at('2026-12-09', 3));
	assert.equal(r.state, 'open');
	assert.equal(r.detail, '');
});

test('a day that ends at midnight and the next day opens at midnight is one stretch', () => {
	const c = cfg({ week: { 1: [[9 * 60, 1440]], 2: [[0, 2 * 60]] } });
	const r = words(c, at('2026-12-07', 20));
	assert.equal(r.state, 'open');
	assert.equal(r.detail, 'Closes at 2:00 AM');
});

test('24-hour clock format', () => {
	const r = words(cfg({ fmt12: false }), at('2026-12-07', 10));
	assert.equal(r.detail, 'Closes at 18:00');
});

test('a fixed UTC offset works when there is no timezone name', () => {
	const c = cfg({ tz: '', offset: 480 });
	assert.equal(words(c, at('2026-12-07', 10)).state, 'open');
	assert.equal(words(c, at('2026-12-07', 19)).state, 'closed');
});

test('an unknown timezone name falls back to the offset instead of breaking', () => {
	const c = cfg({ tz: 'Mars/Olympus', offset: 480 });
	assert.equal(words(c, at('2026-12-07', 10)).state, 'open');
});

test('the visitor timezone does not matter, only the business one', () => {
	const c = cfg({ tz: 'America/New_York' });
	// 10:00 in Kuala Lumpur is 21:00 the day before in New York (closed on a Sunday night).
	assert.equal(words(c, at('2026-12-07', 10)).state, 'closed');
});

test('time formatting: midnight, noon and the end of the day', () => {
	const c = cfg();
	assert.equal(bh.fmt(c, 0), '12:00 AM');
	assert.equal(bh.fmt(c, 720), '12:00 PM');
	assert.equal(bh.fmt(c, 1440), '12:00 AM');
	assert.equal(bh.fmt(c, 13 * 60 + 5), '1:05 PM');
});

test('a week with no hours at all stays closed and does not loop forever', () => {
	const r = words(cfg({ week: {} }), at('2026-12-07', 10));
	assert.equal(r.state, 'closed');
	assert.equal(r.detail, '');
});

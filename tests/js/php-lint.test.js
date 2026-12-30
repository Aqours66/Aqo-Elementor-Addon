'use strict';

/**
 * Every PHP file in the plugin must at least parse. Needs `php` on the PATH;
 * skipped (with a note) when it is not installed.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('fs');
const path = require('path');
const { spawnSync } = require('child_process');
const { ROOT } = require('./helpers');

const SKIP = new Set(['node_modules', 'vendor', '.git']);

function phpFiles(dir, out = []) {
	for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
		const full = path.join(dir, entry.name);
		if (entry.isDirectory()) {
			if (!SKIP.has(entry.name)) phpFiles(full, out);
		} else if (entry.name.endsWith('.php')) {
			out.push(full);
		}
	}
	return out;
}

test('every PHP file parses', (t) => {
	if (spawnSync('php', ['-v']).error) {
		return t.skip('php is not installed');
	}
	const failures = [];
	for (const file of phpFiles(ROOT)) {
		const r = spawnSync('php', ['-l', file], { encoding: 'utf8' });
		if (r.status !== 0) {
			failures.push(path.relative(ROOT, file) + ': ' + (r.stderr || r.stdout).trim());
		}
	}
	assert.deepEqual(failures, []);
});

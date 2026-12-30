'use strict';

const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..', '..');

const read = (rel) => fs.readFileSync(path.join(ROOT, rel), 'utf8');

module.exports = { ROOT, read };

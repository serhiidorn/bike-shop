import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { quote } from '../../plugins/velo-options/assets/price.js';

const { fields, cases } = JSON.parse(readFileSync(new URL('../cases.json', import.meta.url)));
for (const c of cases) {
  test(c.title, () => {
    const result = quote(fields, c.input);
    assert.deepEqual({ clean: result.input, total: result.total, invalid: result.invalid }, { clean: c.clean, total: c.total, invalid: c.invalid });
    assert.equal(result.lines.reduce((sum, line) => sum + line.amount, 0), c.total);
  });
}

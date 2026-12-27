// 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
import assert from 'node:assert/strict';
import {createRequire} from 'node:module';
import test from 'node:test';
/**
 * 2026-12-27
 * "Replace removed jQuery 4 $.isArray() in Df_Core/my/uniform.js":
 * https://github.com/mage2pro/core/issues/488
 * 2026-12-28
 * "Remove unused df-lodash dependency from Df_Core/my/uniform.js":
 * https://github.com/mage2pro/core/issues/497
 * @private
 * @returns {{deps: string[], uniform: Function}}
 * @used-by node:test
 * @used-by {@link import('./uniform.mjs')}
 */
const _loadUniform = () => {
	const req = createRequire(import.meta.url);
	const modPath = req.resolve('../../view/base/web/my/uniform.js');
	delete req.cache[modPath];
	let deps = null;
	let factory = null;
	const prev = globalThis.define;
	globalThis.define = (d, cb) => {deps = d; factory = cb;};
	try {
		req(modPath);
	}
	finally {
		globalThis.define = prev;
	}
	const jq = {map: (a, fn) => a.reduce((acc, v, i) => {
		const res = fn(v, i);
		if (null !== res && undefined !== res) {
			Array.isArray(res) ? acc.push(...res) : acc.push(res);
		}
		return acc;
	}, [])};
	return {deps, uniform: factory(jq)};
};
// 2026-12-28
// "Remove unused df-lodash dependency from Df_Core/my/uniform.js":
// https://github.com/mage2pro/core/issues/497
test('t01', () => {
	const {deps, uniform} = _loadUniform();
	assert.deepEqual(deps, ['jquery']);
	assert.equal(uniform(v => v * 2)(5), 10);
});
// 2026-12-27
// "Replace removed jQuery 4 $.isArray() in Df_Core/my/uniform.js":
// https://github.com/mage2pro/core/issues/488
// 2026-12-28
// "Remove unused df-lodash dependency from Df_Core/my/uniform.js":
// https://github.com/mage2pro/core/issues/497
test('t02', () => {
	const {uniform} = _loadUniform();
	assert.deepEqual(uniform(v => v * 2)([1, 2, 3]), [2, 4, 6]);
});
// 2026-12-28
// "Remove unused df-lodash dependency from Df_Core/my/uniform.js":
// https://github.com/mage2pro/core/issues/497
test('t03', () => {
	const {uniform} = _loadUniform();
	const explodeCamel = uniform(s => s.split(/(?=[A-Z])/g));
	assert.deepEqual(explodeCamel(['Dfe', 'AllPay']), ['Dfe', 'All', 'Pay']);
});
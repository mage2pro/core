// 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
import assert from 'node:assert/strict';
import {createRequire} from 'node:module';
import test from 'node:test';
// 2026-12-27 "Replace removed jQuery 4 $.isArray() in Df_Core/my/uniform.js": https://github.com/mage2pro/core/issues/488
/**
 * @private
 * @returns {Function}
 * @used-by node:test
 */
const _loadUniform = () => {
	const req = createRequire(import.meta.url);
	const modPath = req.resolve('../../view/base/web/my/uniform.js');
	delete req.cache[modPath];
	let factory = null;
	const prev = globalThis.define;
	globalThis.define = (_deps, cb) => {factory = cb;};
	try {
		req(modPath);
	}
	finally {
		globalThis.define = prev;
	}
	return factory({map: (a, fn) => a.map(fn)}, {});
};
// 2026-12-27 "Replace removed jQuery 4 $.isArray() in Df_Core/my/uniform.js": https://github.com/mage2pro/core/issues/488
test('uniform maps array under jQuery 4 without $.isArray', () => {
	const u = _loadUniform()(v => v * 2);
	assert.deepEqual(u([1, 2, 3]), [2, 4, 6]);
});
// 2026-12-27 "Replace removed jQuery 4 $.isArray() in Df_Core/my/uniform.js": https://github.com/mage2pro/core/issues/488
test('uniform transforms scalar under jQuery 4 without $.isArray', () => {
	const u = _loadUniform()(v => v * 2);
	assert.equal(u(5), 10);
});
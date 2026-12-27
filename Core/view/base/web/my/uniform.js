/**
 * 2026-12-28
 * "Remove unused df-lodash dependency from Df_Core/my/uniform.js":
 * https://github.com/mage2pro/core/issues/497
 * «$.isArray is not a function» (Magento 2.4-develop, jQuery 4.0.0, lib/web/jquery.js#L2):
 * 1) The AMD `'df-lodash'` (`_`) dependency from c651fc9ea (2016-08-24) was never referenced in this module
 *    (registered as `'df-uniform'` in Core/view/base/requirejs-config.js#L12) and forced RequireJS to wait
 *    for lodash before initializing `df-uniform`.
 * 2) Commit 6334c7693 (#488) replaced removed jQuery 4.0.0 `$.isArray(s)` with ES5.1 `Array.isArray(s)`.
 * 3) Keep `'jquery'` and `$.map(s, func)` rather than `s.map(func)`: `Core/view/base/web/my/string.js#L26`
 *    (`explodeCamel`) and `#L34` (`explodeModuleCamel`) rely on `jQuery.map` single-level array flattening.
 */
define(['jquery'], function($) {return (
	/**
	 * 2016-08-24
	 * @param {Function} func
	 * @returns {Function}
	 * @used-by Core/view/base/web/my/string.js
	 */
	function(func) {return (
		/**
		 * 2026-12-27
		 * "Replace removed jQuery 4 $.isArray() in Df_Core/my/uniform.js":
		 * https://github.com/mage2pro/core/issues/488
		 * «$.isArray is not a function» (Magento 2.4-develop, jQuery 4.0.0, lib/web/jquery.js#L2):
		 * 1) jQuery 4.0.0 removed `$.isArray`; commit 6334c7693 (#488) switched to ES5.1 `Array.isArray(s)`.
		 * 2) `Array.isArray` works across all Magento 2 / jQuery 1.x–4.x versions.
		 * 3) Keep `$.map(s, func)` for single-level flattening required by `Core/view/base/web/my/string.js#L26`/`#L34`.
		 * @param {*|[]} s
		 * @returns {*|[]}
		 */
		function(s) {return Array.isArray(s) ? $.map(s, func) : func(s);}
	);}
);});
define(['jquery', 'df-lodash'], function($, _) {return (
	/**
	 * 2016-08-24
	 * @param {Function} func
	 * @returns {Function}
	 */
	function(func) {return (
		/**
		 * @param {*|[]} s
		 * @returns {*|[]}
		 */
		// 2026-12-27 "Replace removed jQuery 4 $.isArray() in Df_Core/my/uniform.js": https://github.com/mage2pro/core/issues/488
		function(s) {return Array.isArray(s) ? $.map(s, func) : func(s);}
	);}
);});
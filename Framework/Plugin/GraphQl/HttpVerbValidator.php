<?php
# 2026-12-29 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Framework\Plugin\GraphQl;
use Magento\Framework\App\HttpRequestInterface as IHttpReq;
use Magento\Framework\App\Request\Http as HttpReq;
/**
 * 2026-12-29
 * "Move GraphQL plugin to sortOrder 1000 and guard HttpVerbValidator":
 * https://github.com/mage2pro/core/issues/509
 * @used-by Framework/etc/graphql/di.xml
 */
final class HttpVerbValidator {
	/**
	 * 2026-12-29
	 * "Move GraphQL plugin to sortOrder 1000 and guard HttpVerbValidator":
	 * https://github.com/mage2pro/core/issues/509
	 * 1) Error prevented: «Magento\Framework\GraphQl\Query\QueryParser::parse(): Argument #1 ($query) must be of type string, array given»
	 *    on Magento 2.3.2–2.4-develop when a non-POST request supplies `?query[]=x` ahead of `FrontControllerInterface` (`sortOrder='1000'`).
	 * 2) Root cause: @see \Magento\GraphQlCache\Controller\Plugin\GraphQl::beforeDispatch() runs
	 *    @see \Magento\GraphQl\Controller\HttpRequestValidator\HttpVerbValidator::validate()
	 *    which passes `$request->getParam('query', '')` directly to `QueryParser::parse($query)` whenever `!$request->isPost()`.
	 * 3) `$sb` is intentionally untyped because `Magento\GraphQl\Controller\HttpRequestValidator\HttpVerbValidator`
	 *    was introduced in Magento 2.3.2; typing `$sb` would break `setup:di:compile` on Magento 2.3.0–2.3.1.
	 * @see \Magento\GraphQl\Controller\HttpRequestValidator\HttpVerbValidator::validate()
	 * @used-by \Df\Framework\Test\Plugin\GraphQl\HttpVerbValidator::t01()
	 * @used-by \Df\Framework\Test\Plugin\GraphQl\HttpVerbValidator::t02()
	 * @used-by \Df\Framework\Test\Plugin\GraphQl\HttpVerbValidator::t03()
	 * @used-by \Df\Framework\Test\Plugin\GraphQl\HttpVerbValidator::t04()
	 * @used-by Framework/etc/graphql/di.xml
	 * @param object $sb
	 */
	function aroundValidate($sb, \Closure $f, IHttpReq $req):void {
		$q = $req instanceof HttpReq && !$req->isPost() ? $req->getParam('query', '') : ''; /** @var mixed $q */
		if (null === $q || is_string($q)) {
			$f($req);
		}
	}
}
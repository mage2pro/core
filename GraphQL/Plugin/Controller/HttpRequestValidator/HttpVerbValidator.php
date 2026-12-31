<?php
# 2026-12-30 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\GraphQL\Plugin\Controller\HttpRequestValidator;
use Closure as F;
use Magento\Framework\App\HttpRequestInterface as IHttpReq;
use Magento\Framework\App\Request\Http as HttpReq;
use Magento\GraphQl\Controller\HttpRequestValidator\HttpVerbValidator as Sb;
/**
 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
 * https://github.com/mage2pro/core/issues/512
 */
final class HttpVerbValidator {
	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/519
	 * 1) Error prevented: «Magento\Framework\GraphQl\Query\QueryParser::parse(): Argument #1 ($query) must be of type string, array given»
	 *    on Magento 2.3.2–2.4-develop when a non-POST request supplies `?query[]=x` ahead of `FrontControllerInterface` (`sortOrder='1000'`).
	 * 2) Root cause: @see \Magento\GraphQlCache\Controller\Plugin\GraphQl::beforeDispatch() runs
	 *    @see Sb::validate()
	 *    which passes `$request->getParam('query', '')` directly to `QueryParser::parse($query)` whenever `!$request->isPost()`.
	 * @see Sb::validate()
	 * @used-by \Df\GraphQL\Test\Plugin\Controller\HttpRequestValidator\HttpVerbValidator::t01()
	 * @used-by \Df\GraphQL\Test\Plugin\Controller\HttpRequestValidator\HttpVerbValidator::t02()
	 * @used-by \Df\GraphQL\Test\Plugin\Controller\HttpRequestValidator\HttpVerbValidator::t03()
	 * @used-by \Df\GraphQL\Test\Plugin\Controller\HttpRequestValidator\HttpVerbValidator::t04()
	 */
	function aroundValidate(Sb $sb, F $f, IHttpReq $req):void {
		$q = $req instanceof HttpReq && !$req->isPost() ? $req->getParam('query', '') : ''; /** @var mixed $q */
		if (null === $q || is_string($q)) {
			$f($req);
		}
	}
}
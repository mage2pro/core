<?php
# 2026-12-30 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\GraphQL\Plugin\Controller\HttpRequestValidator;
use Magento\Framework\App\HttpRequestInterface as IHttpReq;
use Magento\Framework\App\Request\Http as HttpReq;
/**
 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
 * https://github.com/mage2pro/core/issues/512
 * @used-by GraphQL/etc/graphql/di.xml
 */
final class HttpVerbValidator {
	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * 1) Error prevented: «Magento\Framework\GraphQl\Query\QueryParser::parse(): Argument #1 ($query) must be of type string, array given»
	 *    on Magento 2.3.2–2.4-develop when a non-POST request supplies `?query[]=x` ahead of `FrontControllerInterface` (`sortOrder='1000'`).
	 * 2) Root cause: @see \Magento\GraphQlCache\Controller\Plugin\GraphQl::beforeDispatch() runs
	 *    @see \Magento\GraphQl\Controller\HttpRequestValidator\HttpVerbValidator::validate()
	 *    which passes `$request->getParam('query', '')` directly to `QueryParser::parse($query)` whenever `!$request->isPost()`.
	 * 3) Both `$sb` and `$req` are intentionally untyped because
	 *    `Magento\GraphQl\Controller\HttpRequestValidator\HttpVerbValidator` (Magento 2.3.2+) and
	 *    `Magento\Framework\App\HttpRequestInterface` (Magento 2.3.0+) are absent in Magento 2.0–2.3.1;
	 *    typing them would break `setup:di:compile` and reflection on older Magento 2.x releases.
	 * @see \Magento\GraphQl\Controller\HttpRequestValidator\HttpVerbValidator::validate()
	 * @used-by \Df\GraphQL\Test\Plugin\Controller\HttpRequestValidator\HttpVerbValidator::t01()
	 * @used-by \Df\GraphQL\Test\Plugin\Controller\HttpRequestValidator\HttpVerbValidator::t02()
	 * @used-by \Df\GraphQL\Test\Plugin\Controller\HttpRequestValidator\HttpVerbValidator::t03()
	 * @used-by \Df\GraphQL\Test\Plugin\Controller\HttpRequestValidator\HttpVerbValidator::t04()
	 * @used-by GraphQL/etc/graphql/di.xml
	 * @param object $sb
	 * @param IHttpReq $req
	 */
	function aroundValidate($sb, \Closure $f, $req):void {
		$q = $req instanceof HttpReq && !$req->isPost() ? $req->getParam('query', '') : ''; /** @var mixed $q */
		if (null === $q || is_string($q)) {
			$f($req);
		}
	}
}
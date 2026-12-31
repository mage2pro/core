<?php
# 2026-12-30 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\GraphQL\Test\Plugin\Controller\HttpRequestValidator;
use Df\Core\TestCase as _P;
use Df\GraphQL\Plugin\Controller\HttpRequestValidator\HttpVerbValidator as Plugin;
use Magento\Framework\App\HttpRequestInterface as IHttpReq;
use Magento\Framework\App\Request\Http as HttpReq;
use Magento\GraphQl\Controller\HttpRequestValidator\HttpVerbValidator as Sb;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\Stub;
/**
 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
 * https://github.com/mage2pro/core/issues/512
 */
final class HttpVerbValidator extends _P {
	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t01():void {
		$plugin = new Plugin; /** @var Plugin $plugin */
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		$sb = self::createStub(Sb::class); /** @var Sb&Stub $sb */
		foreach (['DELETE', 'GET', 'HEAD', 'OPTIONS', 'PUT'] as $method) {/** @var string $method */
			$req = $this->_makeReq(false, ['x'], $method); /** @var HttpReq&Stub $req */
			$called = false; /** @var bool $called */
			$plugin->aroundValidate($sb, function() use(&$called):void {$called = true;}, $req);
			self::assertFalse($called);
		}
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t02():void {
		$plugin = new Plugin; /** @var Plugin $plugin */
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		$sb = self::createStub(Sb::class); /** @var Sb&Stub $sb */
		foreach (['{__typename}', '', null] as $q) {
			$req = $this->_makeReq(false, $q, 'GET'); /** @var HttpReq&Stub $req */
			$seen = null; /** @var IHttpReq|null $seen */
			$plugin->aroundValidate($sb, function(IHttpReq $r) use(&$seen):void {$seen = $r;}, $req);
			self::assertSame($req, $seen);
		}
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t03():void {
		$plugin = new Plugin; /** @var Plugin $plugin */
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		$sb = self::createStub(Sb::class); /** @var Sb&Stub $sb */
		$req = $this->_makeReq(true, ['x'], 'POST'); /** @var HttpReq&Stub $req */
		$called = false; /** @var bool $called */
		$plugin->aroundValidate($sb, function() use(&$called):void {$called = true;}, $req);
		self::assertTrue($called);
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t04():void {
		$plugin = new Plugin; /** @var Plugin $plugin */
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		$sb = self::createStub(Sb::class); /** @var Sb&Stub $sb */
		$req = self::createStub(IHttpReq::class); /** @var IHttpReq&Stub $req */
		$called = false; /** @var bool $called */
		$plugin->aroundValidate($sb, function() use(&$called):void {$called = true;}, $req);
		self::assertTrue($called);
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @override
	 * @see _P::setUp()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function setUp():void {}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::t01()
	 * @used-by self::t02()
	 * @used-by self::t03()
	 * @param mixed $query
	 * @return HttpReq&Stub
	 */
	private function _makeReq(bool $isPost, $query, string $method):HttpReq {
		$req = self::createStub(HttpReq::class); /** @var HttpReq&Stub $req */
		$req->method('isPost')->willReturn($isPost);
		$req->method('getMethod')->willReturn($method);
		$req->method('getParam')->willReturn($query);
		return $req;
	}
}
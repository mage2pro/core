<?php
# 2026-12-29 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Framework\Test\Plugin\GraphQl;
use Df\Core\TestCase as _P;
use Df\Framework\Plugin\GraphQl\HttpVerbValidator as Plugin;
use Magento\Framework\App\HttpRequestInterface as IHttpReq;
use Magento\Framework\App\Request\Http as HttpReq;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\Stub;
/**
 * 2026-12-29
 * "Move GraphQL plugin to sortOrder 1000 and guard HttpVerbValidator":
 * https://github.com/mage2pro/core/issues/509
 */
final class HttpVerbValidator extends _P {
	/**
	 * 2026-12-29
	 * "Move GraphQL plugin to sortOrder 1000 and guard HttpVerbValidator":
	 * https://github.com/mage2pro/core/issues/509
	 * @test
	 */
	#[Test]
	function t01():void {
		$plugin = new Plugin; /** @var Plugin $plugin */
		foreach (['DELETE', 'GET', 'HEAD', 'OPTIONS', 'PUT'] as $method) {/** @var string $method */
			$req = $this->_makeReq(false, ['x'], $method); /** @var HttpReq&Stub $req */
			$called = false; /** @var bool $called */
			$plugin->aroundValidate(new \stdClass, function() use(&$called):void {$called = true;}, $req);
			self::assertFalse($called);
		}
	}

	/**
	 * 2026-12-29
	 * "Move GraphQL plugin to sortOrder 1000 and guard HttpVerbValidator":
	 * https://github.com/mage2pro/core/issues/509
	 * @test
	 */
	#[Test]
	function t02():void {
		$plugin = new Plugin; /** @var Plugin $plugin */
		foreach (['{__typename}', '', null] as $q) {
			$req = $this->_makeReq(false, $q, 'GET'); /** @var HttpReq&Stub $req */
			$seen = null; /** @var IHttpReq|null $seen */
			$plugin->aroundValidate(new \stdClass, function(IHttpReq $r) use(&$seen):void {$seen = $r;}, $req);
			self::assertSame($req, $seen);
		}
	}

	/**
	 * 2026-12-29
	 * "Move GraphQL plugin to sortOrder 1000 and guard HttpVerbValidator":
	 * https://github.com/mage2pro/core/issues/509
	 * @test
	 */
	#[Test]
	function t03():void {
		$plugin = new Plugin; /** @var Plugin $plugin */
		$req = $this->_makeReq(true, ['x'], 'POST'); /** @var HttpReq&Stub $req */
		$called = false; /** @var bool $called */
		$plugin->aroundValidate(new \stdClass, function() use(&$called):void {$called = true;}, $req);
		self::assertTrue($called);
	}

	/**
	 * 2026-12-29
	 * "Move GraphQL plugin to sortOrder 1000 and guard HttpVerbValidator":
	 * https://github.com/mage2pro/core/issues/509
	 * @test
	 */
	#[Test]
	function t04():void {
		$plugin = new Plugin; /** @var Plugin $plugin */
		$req = self::createStub(IHttpReq::class); /** @var IHttpReq&Stub $req */
		$called = false; /** @var bool $called */
		$plugin->aroundValidate(new \stdClass, function() use(&$called):void {$called = true;}, $req);
		self::assertTrue($called);
	}

	/**
	 * 2026-12-29
	 * "Move GraphQL plugin to sortOrder 1000 and guard HttpVerbValidator":
	 * https://github.com/mage2pro/core/issues/509
	 * @override
	 * @see \Df\Core\TestCase::setUp()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function setUp():void {}

	/**
	 * 2026-12-29
	 * "Move GraphQL plugin to sortOrder 1000 and guard HttpVerbValidator":
	 * https://github.com/mage2pro/core/issues/509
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

	/**
	 * 2026-12-29
	 * "Move GraphQL plugin to sortOrder 1000 and guard HttpVerbValidator":
	 * https://github.com/mage2pro/core/issues/509
	 * @override
	 * @see \PHPUnit\Framework\TestCase::setUpBeforeClass()
	 * @used-by \PHPUnit\Framework\TestSuite::run()
	 */
	static function setUpBeforeClass():void {
		if (!self::$_loaded) {
			self::$_loaded = true;
			$base = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR; /** @var string $base */
			spl_autoload_register(function(string $c) use($base):void {
				if (0 === strpos($c, 'Df\\')) {
					$f = $base . str_replace('\\', DIRECTORY_SEPARATOR, substr($c, 3)) . '.php'; /** @var string $f */
					if (is_file($f)) {
						require_once $f;
					}
				}
			}, true, true);
		}
	}

	/**
	 * 2026-12-29
	 * "Move GraphQL plugin to sortOrder 1000 and guard HttpVerbValidator":
	 * https://github.com/mage2pro/core/issues/509
	 * @used-by self::setUpBeforeClass()
	 * @var bool
	 */
	private static $_loaded = false;
}
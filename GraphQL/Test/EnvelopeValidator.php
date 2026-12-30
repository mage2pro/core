<?php
# 2026-12-30 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\GraphQL\Test;
use Df\Core\TestCase as _P;
use Df\GraphQL\EnvelopeValidator as V;
use Magento\Framework\App\DeploymentConfig as Cfg;
use Magento\Framework\App\Request\Http as HttpReq;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use RuntimeException as RE;
/**
 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
 * https://github.com/mage2pro/core/issues/512
 */
final class EnvelopeValidator extends _P {
	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t01():void {
		$v = new V; /** @var V $v */
		$bodies = [
			'{"query":"{__typename}"}'
			,'{}'
			,'{"0":"a"}'
			,'{"query":"{__typename}","variables":{},"operationName":null}'
			,'{"query":"{__typename}","variables":[]}'
			,'{"query":"{__typename}","variables":null,"extensions":[]}'
			,'{"query":"{__typename}","extensions":{"persistedQuery":{"version":1}}}'
		]; /** @var string[] $bodies */
		foreach ($bodies as $b) {/** @var string $b */
			self::assertSame([], $v->validate($this->_post($b)));
		}
		self::assertSame([], $v->validate($this->_post('{}', 'APPLICATION/JSON; charset=utf-8')));
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t02():void {
		$v = new V; /** @var V $v */
		$badCt = ['', 'text/plain', 'application/x-www-form-urlencoded', 'text/plain; x=application/json']; /** @var string[] $badCt */
		foreach ($badCt as $ct) {/** @var string $ct */
			self::assertSame([415, 'Request content type must be application/json'], $v->validate($this->_post('{}', $ct)));
		}
		self::assertSame([], $v->validate($this->_post(str_repeat('x', 1048577), 'multipart/form-data; boundary=abc')));
		$custom = new V(null, ['multipart/form-data', 'application/graphql']); /** @var V $custom */
		self::assertSame([], $custom->validate($this->_post('{__typename}', 'application/graphql; charset=utf-8')));
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t03():void {
		$vDefault = new V($this->_cfg(null)); /** @var V $vDefault */
		self::assertSame([], $vDefault->validate($this->_post('{"q":"' . str_repeat('a', 1048568) . '"}')));
		self::assertSame([413, 'Request body is too large.'], $vDefault->validate($this->_post(str_repeat('{', 1048577))));
		$vSmall = new V($this->_cfg(64)); /** @var V $vSmall */
		self::assertSame([413, 'Request body is too large.'], $vSmall->validate($this->_post('{"q":"' . str_repeat('a', 60) . '"}')));
		$vZero = new V($this->_cfg(0)); /** @var V $vZero */
		self::assertSame([], $vZero->validate($this->_post('{"q":"' . str_repeat('a', 1048577) . '"}')));
		self::assertSame([400, 'Invalid JSON in GraphQL request.'], $vZero->validate($this->_post(str_repeat('{', 1048577))));
		$cfgErr = self::createStub(Cfg::class); /** @var Cfg&Stub $cfgErr */
		$cfgErr->method('get')->willThrowException(new RE('Unreadable'));
		$vErr = new V($cfgErr); /** @var V $vErr */
		self::assertSame([413, 'Request body is too large.'], $vErr->validate($this->_post(str_repeat('{', 1048577))));
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t04():void {
		$v = new V; /** @var V $v */
		$cases = [
			['', 'Invalid JSON in GraphQL request.']
			,['{broken', 'Invalid JSON in GraphQL request.']
			,['"scalar"', 'Invalid JSON in GraphQL request.']
			,['[]', 'Invalid JSON in GraphQL request.']
			,['[{"query":"{__typename}"}]', 'Invalid JSON in GraphQL request.']
			,['{"query":true}', 'GraphQL "query" must be a string.']
			,['{"query":"{__typename}","variables":"scalar"}', 'GraphQL "variables" must be a JSON object.']
			,['{"query":"{__typename}","variables":[1,2]}', 'GraphQL "variables" must be a JSON object.']
			,['{"query":"{__typename}","operationName":123}', 'GraphQL "operationName" must be a string.']
			,['{"query":"{__typename}","extensions":"scalar"}', 'GraphQL "extensions" must be a JSON object.']
			,['{"query":"{__typename}","extensions":[1,2]}', 'GraphQL "extensions" must be a JSON object.']
		]; /** @var array(array(string)) $cases */
		foreach ($cases as $c) {/** @var string[] $c */
			self::assertSame([400, $c[1]], $v->validate($this->_post($c[0])));
		}
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t05():void {
		$v = new V(null, ['multipart/form-data'], true); /** @var V $v */
		self::assertSame([], $v->validate($this->_post('[{"query":"{__typename}"},{"query":"{__typename}","variables":[]}]')));
		self::assertSame([400, 'Invalid JSON in GraphQL request.'], $v->validate($this->_post('[]')));
		self::assertSame([400, 'Invalid JSON in GraphQL request.'], $v->validate($this->_post('[{"query":"{__typename}"},123]')));
		self::assertSame(
			[400, 'GraphQL "query" must be a string.']
			,$v->validate($this->_post('[{"query":"{__typename}"},{"query":123}]'))
		);
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t06():void {
		$v = new V($this->_cfg(64)); /** @var V $v */
		$ok = [
			['query' => '{__typename}', 'variables' => '', 'extensions' => '']
			,['query' => '{__typename}', 'variables' => '[]', 'extensions' => '[]']
			,['query' => '{__typename}', 'variables' => 'null', 'extensions' => '{}']
			,['query' => null, 'operationName' => null]
		]; /** @var array(array(string => mixed)) $ok */
		foreach ($ok as $p) {/** @var array(string => mixed) $p */
			self::assertSame([], $v->validate($this->_get($p)));
		}
		self::assertSame([400, 'GraphQL "query" must be a string.'], $v->validate($this->_get(['query' => ['x']])));
		self::assertSame([400, 'GraphQL "operationName" must be a string.'], $v->validate($this->_get(['operationName' => 123])));
		self::assertSame([400, 'Invalid JSON in GraphQL request.'], $v->validate($this->_get(['extensions' => '{broken'])));
		self::assertSame([400, 'GraphQL "extensions" must be a JSON object.'], $v->validate($this->_get(['extensions' => '[1,2]'])));
		self::assertSame([413, 'Request body is too large.'], $v->validate($this->_get(['variables' => str_repeat('a', 65)])));
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t07():void {
		$req = self::createStub(HttpReq::class); /** @var HttpReq&Stub $req */
		$req->method('isPost')->willReturn(false);
		$req->method('isGet')->willReturn(false);
		self::assertSame([], (new V)->validate($req));
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t08():void {
		$cfg = $this->createMock(Cfg::class); /** @var Cfg&MockObject $cfg */
		$cfg->expects(self::never())->method('get');
		$req = $this->createMock(HttpReq::class); /** @var HttpReq&MockObject $req */
		$req->method('isPost')->willReturn(true);
		$req->method('getHeader')->willReturn('text/plain');
		$req->expects(self::never())->method('getContent');
		self::assertSame([415, 'Request content type must be application/json'], (new V($cfg))->validate($req));
		self::assertSame([413, 'Request body is too large.'], (new V($this->_cfg('64')))->validate($this->_post('{"q":"' . str_repeat('a', 60) . '"}')));
		foreach ([-1, false, true, 'invalid', '2M', []] as $bad) {
			$vBad = new V($this->_cfg($bad)); /** @var V $vBad */
			self::assertSame([], $vBad->validate($this->_post('{"query":"{__typename}"}')));
			self::assertSame([413, 'Request body is too large.'], $vBad->validate($this->_post(str_repeat('{', 1048577))));
		}
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @override
	 * @see \Df\Core\TestCase::setUp()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function setUp():void {}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::t03()
	 * @used-by self::t06()
	 * @used-by self::t08()
	 * @param mixed $val
	 * @return Cfg&Stub
	 */
	private function _cfg($val):Cfg {
		$c = self::createStub(Cfg::class); /** @var Cfg&Stub $c */
		$c->method('get')->willReturn($val);
		return $c;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::t06()
	 * @param array(string => mixed) $params
	 * @return HttpReq&Stub
	 */
	private function _get(array $params):HttpReq {
		$req = self::createStub(HttpReq::class); /** @var HttpReq&Stub $req */
		$req->method('isPost')->willReturn(false);
		$req->method('isGet')->willReturn(true);
		$req->method('getParams')->willReturn($params);
		return $req;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::t01()
	 * @used-by self::t02()
	 * @used-by self::t03()
	 * @used-by self::t04()
	 * @used-by self::t05()
	 * @used-by self::t08()
	 * @return HttpReq&Stub
	 */
	private function _post(string $body, string $ct = 'application/json; charset=utf-8'):HttpReq {
		$req = self::createStub(HttpReq::class); /** @var HttpReq&Stub $req */
		$req->method('isPost')->willReturn(true);
		$req->method('isGet')->willReturn(false);
		$req->method('getContent')->willReturn($body);
		$req->method('getHeader')->willReturn($ct);
		return $req;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @override
	 * @see \PHPUnit\Framework\TestCase::setUpBeforeClass()
	 * @used-by \PHPUnit\Framework\TestSuite::run()
	 */
	static function setUpBeforeClass():void {
		if (!self::$_loaded) {
			self::$_loaded = true;
			$base = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR; /** @var string $base */
			spl_autoload_register(function(string $c) use($base):void {
				if (df_starts_with($c, 'Df\\')) {
					$f = $base . str_replace('\\', DIRECTORY_SEPARATOR, substr($c, 3)) . '.php'; /** @var string $f */
					if (is_file($f)) {
						require_once $f;
					}
				}
			}, true, true);
		}
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::setUpBeforeClass()
	 * @var bool
	 */
	private static $_loaded = false;
}
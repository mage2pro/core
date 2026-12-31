<?php
# 2026-12-30 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\GraphQL\Test\Plugin\Framework\App;
use Closure as F;
use Df\Core\TestCase as _P;
use Df\GraphQL\Log\Handler as GraphQLH;
use Df\GraphQL\Plugin\Framework\App\FrontControllerInterface as Plugin;
use Magento\Framework\App\CacheInterface as ICache;
use Magento\Framework\App\FrontControllerInterface as IFront;
use Magento\Framework\App\Request\Http as HttpReq;
use Magento\Framework\App\RequestInterface as IReq;
use Magento\Framework\App\Response\Http as HttpRes;
use Magento\Framework\App\ResponseInterface as IRes;
use Magento\Framework\App\State;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use Psr\Log\LoggerInterface as IL;
use RuntimeException as RE;
/**
 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
 * https://github.com/mage2pro/core/issues/512
 */
final class FrontControllerInterface extends _P {
	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t01():void {
		$bodies = [
			'{"query":"{__typename}"}'
			,'{}'
			,'{"0":"a"}'
			,'{"query":"{__typename}","variables":{},"operationName":null}'
			,'{"query":"{__typename}","variables":{"0":"a"}}'
			,'{"query":"{__typename}","variables":[]}'
			,'{"query":"{__typename}","variables":null,"extensions":[]}'
		]; /** @var string[] $bodies */
		foreach ($bodies as $body) {/** @var string $body */
			$this->_assertPass($this->_makePostReq($body));
		}
		$this->_assertPass(self::createStub(IReq::class));
		$this->_assertPass($this->_makeOtherReq());
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t02():void {
		$bad = ['', '   ', '{broken', '"scalar"', '123', 'true', 'null', '[]', '[1,2]']; /** @var string[] $bad */
		foreach ($bad as $body) {/** @var string $body */
			$this->_assertReject($this->_makePostReq($body), 'Invalid JSON in GraphQL request.');
		}
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t03():void {
		$cases = [
			['{"query":true}', 'GraphQL "query" must be a string.']
			,['{"query":"{__typename}","variables":"scalar"}', 'GraphQL "variables" must be a JSON object.']
			,['{"query":"{__typename}","variables":[1,2]}', 'GraphQL "variables" must be a JSON object.']
			,['{"query":"{__typename}","operationName":123}', 'GraphQL "operationName" must be a string.']
			,['{"query":"{__typename}","extensions":[1,2]}', 'GraphQL "extensions" must be a JSON object.']
		]; /** @var array(array(string)) $cases */
		foreach ($cases as $c) {/** @var string[] $c */
			$this->_assertReject($this->_makePostReq($c[0]), $c[1]);
		}
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t04():void {
		$this->_assertPass($this->_makePostReq('{broken', 'multipart/form-data; boundary=abc'));
		$this->_assertPass($this->_makePostReq(str_repeat('x', 1048577), 'multipart/form-data; boundary=abc'));
		$this->_assertReject($this->_makePostReq('{"query":"{__typename}"}', 'text/plain'), 'Request content type must be application/json', ['code' => 415]);
		$this->_assertReject($this->_makePostReq('"scalar"', ''), 'Request content type must be application/json', ['code' => 415]);
		$this->_assertReject($this->_makePostReq('{' . str_repeat(' ', 1048576), 'application/json'), 'Request body is too large.', ['code' => 413]);
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t05():void {
		$valid = [
			['query' => '{__typename}']
			,['query' => '{__typename}', 'variables' => null]
			,['query' => '{__typename}', 'variables' => '']
			,['query' => '{__typename}', 'variables' => 'null']
			,['query' => '{__typename}', 'variables' => '{}']
			,['query' => '{__typename}', 'variables' => '[]']
			,['query' => '{__typename}', 'variables' => '{"0":"a"}']
			,['query' => '{__typename}', 'variables' => '{"id":1}', 'operationName' => 'GetId', 'extensions' => '']
			,['query' => '{__typename}', 'extensions' => '[]']
		]; /** @var array(array(string => mixed)) $valid */
		foreach ($valid as $params) {/** @var array(string => mixed) $params */
			$this->_assertPass($this->_makeGetReq($params));
		}
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t06():void {
		$cases = [
			[['query' => '{__typename}', 'variables' => '{broken'], 'Invalid JSON in GraphQL request.']
			,[['query' => '{__typename}', 'variables' => '"scalar"'], 'GraphQL "variables" must be a JSON object.']
			,[['query' => '{__typename}', 'variables' => '[1,2]'], 'GraphQL "variables" must be a JSON object.']
			,[['query' => ['x']], 'GraphQL "query" must be a string.']
			,[['query' => '{__typename}', 'variables' => ['x']], 'GraphQL "variables" must be a JSON object.']
			,[['query' => '{__typename}', 'operationName' => ['x']], 'GraphQL "operationName" must be a string.']
			,[['query' => '{__typename}', 'extensions' => '{broken'], 'Invalid JSON in GraphQL request.']
			,[['query' => '{__typename}', 'extensions' => '[1,2]'], 'GraphQL "extensions" must be a JSON object.']
		]; /** @var array(array(mixed)) $cases */
		foreach ($cases as $c) {/** @var array(mixed) $c */
			$this->_assertReject($this->_makeGetReq($c[0]), $c[1]);
		}
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t07():void {
		$this->_assertReject($this->_makePostReq('"scalar"'), 'Invalid JSON in GraphQL request.', ['log' => true, 'mode' => State::MODE_DEVELOPER]);
		$prev = dfa($_SERVER, 'DF_GRAPHQL_LOG_ALL');
		$_SERVER['DF_GRAPHQL_LOG_ALL'] = '1';
		try {$this->_assertReject($this->_makePostReq('{broken'), 'Invalid JSON in GraphQL request.', ['log' => true]);}
		finally {
			if (null === $prev) {
				unset($_SERVER['DF_GRAPHQL_LOG_ALL']);
			}
			else {
				$_SERVER['DF_GRAPHQL_LOG_ALL'] = $prev;
			}
		}
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t08():void {
		$ctrl = self::createStub(IFront::class); /** @var IFront&Stub $ctrl */
		$res = self::createStub(HttpRes::class); /** @var HttpRes&Stub $res */
		$logger = self::createStub(IL::class); /** @var IL&Stub $logger */
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$caught = false; /** @var bool $caught */
		try {
			$plugin->aroundDispatch($ctrl, function():void {throw new RE('Downstream');}, $this->_makePostReq('{}'));
		}
		catch (RE $e) {
			$caught = 'Downstream' === $e->getMessage();
		}
		self::assertTrue($caught);
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t09():void {
		$ctrl = self::createStub(IFront::class); /** @var IFront&Stub $ctrl */
		$res = $this->_makeExpectRes('Invalid JSON in GraphQL request.'); /** @var HttpRes&MockObject $res */
		$captured = []; /** @var array(string => mixed) $captured */
		$logger = $this->createMock(IL::class); /** @var IL&MockObject $logger */
		$logger->expects(self::once())->method('error')->willReturnCallback(function(string $m, array $ctx = []) use(&$captured):void {
			$captured = ['ctx' => $ctx, 'msg' => $m];
		});
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$this->_withNullSinks(function() use($plugin, $ctrl, $res):void {
			$plugin->aroundDispatch($ctrl, function() use($res):HttpRes {return $res;}, $this->_makePostReq('{{var this.getTemplateFilter()}}'));
		});
		self::assertSame('Invalid JSON in GraphQL request.', $captured['msg']);
		self::assertSame(400, $captured['ctx']['code']);
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		self::assertLessThanOrEqual(512, strlen(df_json_encode($captured['ctx'], 0, false)));
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t10():void {
		$ctrl = self::createStub(IFront::class); /** @var IFront&Stub $ctrl */
		$res = $this->_makeExpectRes('Invalid JSON in GraphQL request.'); /** @var HttpRes&MockObject $res */
		$logger = $this->createMock(IL::class); /** @var IL&MockObject $logger */
		$logger->expects(self::never())->method('error');
		$store = []; /** @var array(string => string) $store */
		$cache = self::createStub(ICache::class); /** @var ICache&Stub $cache */
		$cache->method('load')->willReturnCallback(function(string $k) use(&$store) {return dfa($store, $k, false);});
		$cache->method('save')->willReturnCallback(function(string $v, string $k) use(&$store):bool {$store[$k] = $v; return true;});
		$lines = []; /** @var string[] $lines */
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$actual = Plugin::withTelemetry(null, null, function() use($cache, &$lines, $plugin, $ctrl, $res):IRes {
			return GraphQLH::withInfoSink($cache, function(string $l) use(&$lines):void {$lines[] = $l;}, function() use($plugin, $ctrl, $res):IRes {
				return $plugin->aroundDispatch($ctrl, function() use($res):HttpRes {return $res;}, $this->_makePostReq('{broken'));
			});
		}); /** @var IRes $actual */
		self::assertSame($res, $actual);
		self::assertCount(1, $lines);
		self::assertFalse(df_contains($lines[0], "\n"));
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		$payload = df_json_decode((string)substr($lines[0], 21), false); /** @var array(string => mixed)|null $payload */
		self::assertTrue(is_array($payload));
		self::assertSame(400, $payload['code']);
		self::assertSame('Invalid JSON in GraphQL request.', $payload['msg']);
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t11():void {
		$prev = [
			'DF_GRAPHQL_DEBUG_TOKEN' => dfa($_SERVER, 'DF_GRAPHQL_DEBUG_TOKEN')
			,'HTTP_X_DF_GRAPHQL_DEBUG' => dfa($_SERVER, 'HTTP_X_DF_GRAPHQL_DEBUG')
		]; /** @var array(string => mixed) $prev */
		$_SERVER['DF_GRAPHQL_DEBUG_TOKEN'] = 'dbg-secret-99';
		$_SERVER['HTTP_X_DF_GRAPHQL_DEBUG'] = 'dbg-secret-99';
		try {
			$ctrl = self::createStub(IFront::class); /** @var IFront&Stub $ctrl */
			$res = $this->_makeExpectRes('Invalid JSON in GraphQL request.'); /** @var HttpRes&MockObject $res */
			$ctxOut = []; /** @var array(string => mixed) $ctxOut */
			$logger = $this->createMock(IL::class); /** @var IL&MockObject $logger */
			$logger->expects(self::once())->method('error')->willReturnCallback(function(string $m, array $ctx = []) use(&$ctxOut):void {$ctxOut = $ctx;});
			$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
			$this->_withNullSinks(function() use($plugin, $ctrl, $res):void {
				$plugin->aroundDispatch($ctrl, function() use($res):HttpRes {return $res;}, $this->_makePostReq('{broken'));
			});
			self::assertSame(400, $ctxOut['code']);
			# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
			# https://github.com/mage2pro/core/issues/519
			self::assertFalse(df_contains(df_json_encode($ctxOut, 0, false), 'dbg-secret-99'));
		}
		finally {
			foreach ($prev as $k => $v) {
				if (null === $v) {unset($_SERVER[$k]);}
				else {$_SERVER[$k] = $v;}
			}
		}
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t12():void {
		$ctrl = self::createStub(IFront::class); /** @var IFront&Stub $ctrl */
		$res = $this->_makeExpectRes('Request body is too large.', 413); /** @var HttpRes&MockObject $res */
		$ctxOut = []; /** @var array(string => mixed) $ctxOut */
		$logger = $this->createMock(IL::class); /** @var IL&MockObject $logger */
		$logger->expects(self::once())->method('error')->willReturnCallback(function(string $m, array $ctx = []) use(&$ctxOut):void {$ctxOut = $ctx;});
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$body = '{{var this.getTemplateFilter()}}' . str_repeat('x', 1048576); /** @var string $body */
		$this->_withNullSinks(function() use($plugin, $ctrl, $res, $body):void {
			$plugin->aroundDispatch($ctrl, function() use($res):HttpRes {return $res;}, $this->_makePostReq($body));
		});
		self::assertSame(413, $ctxOut['code']);
		self::assertSame(strlen($body), $ctxOut['len']);
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		self::assertLessThanOrEqual(512, strlen(df_json_encode($ctxOut, 0, false)));
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t13():void {
		$ctrl = self::createStub(IFront::class); /** @var IFront&Stub $ctrl */
		$res = $this->_makeExpectRes('Invalid JSON in GraphQL request.'); /** @var HttpRes&MockObject $res */
		$logger = self::createStub(IL::class); /** @var IL&Stub $logger */
		$seen = []; /** @var array(string => mixed) $seen */
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		$logData = new class($seen) {
			function __construct(array &$s) {$this->s = &$s;}
			/**
			 * @param mixed $req
			 * @param array(string => mixed) $d
			 * @param mixed $schema
			 * @param mixed $r
			 * @return array(string => int)
			 */
			function getLogData($req, array $d, $schema, $r):array {
				$this->s['getLogData'] = [$req, $d, $schema, $r];
				return ['httpResponseCode' => 400];
			}
			/** @var array(string => mixed) */
			public $s;
		};
		$pool = new class($seen) {
			function __construct(array &$s) {$this->s = &$s;}
			function execute(array $d):void {$this->s['execute'] = $d;}
			/** @var array(string => mixed) */
			public $s;
		};
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$req = $this->_makePostReq('{broken'); /** @var HttpReq&Stub $req */
		$actual = $this->_withNullSinks(function() use($logData, $pool, $plugin, $ctrl, $res, $req):IRes {
			return Plugin::withTelemetry($logData, $pool, function() use($plugin, $ctrl, $res, $req):IRes {
				return $plugin->aroundDispatch($ctrl, function() use($res):HttpRes {return $res;}, $req);
			});
		}); /** @var IRes $actual */
		self::assertSame($res, $actual);
		self::assertSame([$req, [], null, $res], $seen['getLogData']);
		self::assertSame(['httpResponseCode' => 400], $seen['execute']);
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t14():void {
		$ctrl = self::createStub(IFront::class); /** @var IFront&Stub $ctrl */
		$res = $this->_makeExpectRes('Invalid JSON in GraphQL request.'); /** @var HttpRes&MockObject $res */
		$logger = self::createStub(IL::class); /** @var IL&Stub $logger */
		$dataHit = false; /** @var bool $dataHit */
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		$brokenData = new class($dataHit) {
			function __construct(bool &$h) {$this->h = &$h;}
			/** @return array(string => int) */
			function getLogData():array {$this->h = true; throw new \Error('X-Magento-Cache_Id typo');}
			/** @var bool */
			public $h;
		};
		$okPool = new class {
			/** @return void */
			function execute():void {}
		};
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$actual = $this->_withNullSinks(function() use($brokenData, $okPool, $plugin, $ctrl, $res):IRes {
			return Plugin::withTelemetry($brokenData, $okPool, function() use($plugin, $ctrl, $res):IRes {
				return $plugin->aroundDispatch($ctrl, function() use($res):HttpRes {return $res;}, $this->_makePostReq('{broken'));
			});
		}); /** @var IRes $actual */
		self::assertSame($res, $actual);
		self::assertTrue($dataHit);
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @test
	 */
	#[Test]
	function t15():void {
		$ctrl = self::createStub(IFront::class); /** @var IFront&Stub $ctrl */
		$res = $this->_makeExpectRes('Invalid JSON in GraphQL request.'); /** @var HttpRes&MockObject $res */
		$logger = self::createStub(IL::class); /** @var IL&Stub $logger */
		$poolHit = false; /** @var bool $poolHit */
		$okData = new class {
			/** @return array(string => int) */
			function getLogData():array {return ['httpResponseCode' => 400];}
		};
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		$brokenPool = new class($poolHit) {
			function __construct(bool &$h) {$this->h = &$h;}
			/** @return void */
			function execute():void {$this->h = true; throw new RE('LoggerPool down');}
			/** @var bool */
			public $h;
		};
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$actual = $this->_withNullSinks(function() use($okData, $brokenPool, $plugin, $ctrl, $res):IRes {
			return Plugin::withTelemetry($okData, $brokenPool, function() use($plugin, $ctrl, $res):IRes {
				return $plugin->aroundDispatch($ctrl, function() use($res):HttpRes {return $res;}, $this->_makePostReq('{broken'));
			});
		}); /** @var IRes $actual */
		self::assertSame($res, $actual);
		self::assertTrue($poolHit);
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
	 * @used-by self::t04()
	 * @used-by self::t05()
	 */
	private function _assertPass(IReq $req):void {
		$ctrl = self::createStub(IFront::class); /** @var IFront&Stub $ctrl */
		$expected = self::createStub(HttpRes::class); /** @var HttpRes&Stub $expected */
		$res = $this->createMock(HttpRes::class); /** @var HttpRes&MockObject $res */
		$res->expects(self::never())->method('setHttpResponseCode');
		$logger = $this->createMock(IL::class); /** @var IL&MockObject $logger */
		$logger->expects(self::never())->method('error');
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$actual = $plugin->aroundDispatch($ctrl, function() use($expected):HttpRes {return $expected;}, $req); /** @var HttpRes $actual */
		self::assertSame($expected, $actual);
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::t02()
	 * @used-by self::t03()
	 * @used-by self::t04()
	 * @used-by self::t06()
	 * @used-by self::t07()
	 * @param array(string => mixed) $opt [optional]
	 */
	private function _assertReject(IReq $req, string $msg, array $opt = []):void {
		$code = (int)dfa($opt, 'code', 400); /** @var int $code */
		$mode = (string)dfa($opt, 'mode', State::MODE_PRODUCTION); /** @var string $mode */
		$expectLog = (bool)dfa($opt, 'log', false); /** @var bool $expectLog */
		$ctrl = self::createStub(IFront::class); /** @var IFront&Stub $ctrl */
		$res = $this->_makeExpectRes($msg, $code); /** @var HttpRes&MockObject $res */
		$logger = $this->createMock(IL::class); /** @var IL&MockObject $logger */
		$logger->expects($expectLog ? self::once() : self::never())->method('error');
		$plugin = new Plugin($res, $this->_makeState($mode), $logger); /** @var Plugin $plugin */
		$called = false; /** @var bool $called */
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		$actual = $this->_withNullSinks(function() use($plugin, $ctrl, &$called, $res, $req):IRes {
			return $plugin->aroundDispatch($ctrl, function() use(&$called, $res):HttpRes {
				$called = true;
				return $res;
			}, $req);
		}); /** @var IRes $actual */
		self::assertFalse($called);
		self::assertSame($res, $actual);
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::_assertReject()
	 * @used-by self::t09()
	 * @used-by self::t10()
	 * @used-by self::t11()
	 * @used-by self::t12()
	 * @used-by self::t13()
	 * @used-by self::t14()
	 * @used-by self::t15()
	 * @return HttpRes&MockObject
	 */
	private function _makeExpectRes(string $msg, int $code = 400):HttpRes {
		$res = $this->createMock(HttpRes::class); /** @var HttpRes&MockObject $res */
		$res->expects(self::once())->method('setHttpResponseCode')->with($code);
		$res->expects(self::once())->method('setHeader')->with('Content-Type', 'application/json', true);
		$res->expects(self::once())->method('setNoCacheHeaders');
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		$res->expects(self::once())->method('setBody')->with(df_json_encode(['errors' => [['message' => $msg]]], 0, false));
		$res->expects(self::never())->method('clearHeaders');
		return $res;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::t05()
	 * @used-by self::t06()
	 * @param array(string => mixed) $params
	 * @return HttpReq&Stub
	 */
	private function _makeGetReq(array $params):HttpReq {
		$req = self::createStub(HttpReq::class); /** @var HttpReq&Stub $req */
		$req->method('isPost')->willReturn(false);
		$req->method('isGet')->willReturn(true);
		$req->method('getContent')->willReturn('');
		$req->method('getParams')->willReturn($params);
		return $req;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::t01()
	 * @return HttpReq&Stub
	 */
	private function _makeOtherReq():HttpReq {
		$req = self::createStub(HttpReq::class); /** @var HttpReq&Stub $req */
		$req->method('isPost')->willReturn(false);
		$req->method('isGet')->willReturn(false);
		return $req;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::t01()
	 * @used-by self::t02()
	 * @used-by self::t03()
	 * @used-by self::t04()
	 * @used-by self::t07()
	 * @used-by self::t08()
	 * @used-by self::t09()
	 * @used-by self::t10()
	 * @used-by self::t11()
	 * @used-by self::t12()
	 * @used-by self::t13()
	 * @used-by self::t14()
	 * @used-by self::t15()
	 * @return HttpReq&Stub
	 */
	private function _makePostReq(string $body, string $ct = 'application/json; charset=utf-8'):HttpReq {
		$req = self::createStub(HttpReq::class); /** @var HttpReq&Stub $req */
		$req->method('isPost')->willReturn(true);
		$req->method('isGet')->willReturn(false);
		$req->method('getContent')->willReturn($body);
		$req->method('getHeader')->willReturn($ct);
		$req->method('getParams')->willReturn([]);
		return $req;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::_assertPass()
	 * @used-by self::_assertReject()
	 * @used-by self::t08()
	 * @used-by self::t09()
	 * @used-by self::t10()
	 * @used-by self::t11()
	 * @used-by self::t12()
	 * @used-by self::t13()
	 * @used-by self::t14()
	 * @used-by self::t15()
	 * @return State&Stub
	 */
	private function _makeState(string $mode):State {
		$st = self::createStub(State::class); /** @var State&Stub $st */
		$st->method('getMode')->willReturn($mode);
		return $st;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::_assertReject()
	 * @used-by self::t09()
	 * @used-by self::t11()
	 * @used-by self::t12()
	 * @used-by self::t13()
	 * @used-by self::t14()
	 * @used-by self::t15()
	 * @return mixed
	 */
	private function _withNullSinks(F $fn) {
		$cache = self::createStub(ICache::class); /** @var ICache&Stub $cache */
		$cache->method('load')->willReturn('10');
		return GraphQLH::withInfoSink($cache, static function():void {}, function() use($fn) {
			return Plugin::withTelemetry(null, null, $fn);
		});
	}
}
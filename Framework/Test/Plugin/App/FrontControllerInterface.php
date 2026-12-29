<?php
# 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Framework\Test\Plugin\App;
use Df\Core\TestCase as _P;
use Df\Framework\Log\Handler\GraphQL as GraphQLH;
use Df\Framework\Plugin\App\FrontControllerInterface as Plugin;
use Magento\Framework\App\CacheInterface as ICache;
use Magento\Framework\App\FrontControllerInterface as IFront;
use Magento\Framework\App\Request\Http as HttpReq;
use Magento\Framework\App\RequestInterface as IReq;
use Magento\Framework\App\Response\Http as HttpRes;
use Magento\Framework\App\State;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use Psr\Log\LoggerInterface as IL;
use RuntimeException as RE;
/**
 * 2026-12-27
 * "Handle client-safe GraphQL 4xx errors without production log storms":
 * https://github.com/mage2pro/core/issues/492
 * 2026-12-29
 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
 * https://github.com/mage2pro/core/issues/501
 */
final class FrontControllerInterface extends _P {
	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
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
			# 2026-12-29
			# "Extract GraphQL EnvelopeValidator with DeploymentConfig limit":
			# https://github.com/mage2pro/core/issues/507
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
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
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
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @test
	 */
	#[Test]
	function t03():void {
		$cases = [
			['{"query":true}', 'GraphQL "query" must be a string.']
			,['{"query":"{__typename}","variables":"scalar"}', 'GraphQL "variables" must be a JSON object.']
			,['{"query":"{__typename}","variables":[1,2]}', 'GraphQL "variables" must be a JSON object.']
			,['{"query":"{__typename}","operationName":123}', 'GraphQL "operationName" must be a string.']
			# 2026-12-29
			# "Extract GraphQL EnvelopeValidator with DeploymentConfig limit":
			# https://github.com/mage2pro/core/issues/507
			,['{"query":"{__typename}","extensions":[1,2]}', 'GraphQL "extensions" must be a JSON object.']
		]; /** @var array(array(string)) $cases */
		foreach ($cases as $c) {/** @var string[] $c */
			$this->_assertReject($this->_makePostReq($c[0]), $c[1]);
		}
	}

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @test
	 */
	#[Test]
	function t04():void {
		# 2026-12-29
		# "Extract GraphQL EnvelopeValidator with DeploymentConfig limit":
		# https://github.com/mage2pro/core/issues/507
		$this->_assertPass($this->_makePostReq('{broken', 'multipart/form-data; boundary=abc'));
		$this->_assertPass($this->_makePostReq(str_repeat('x', 1048577), 'multipart/form-data; boundary=abc'));
		$this->_assertReject($this->_makePostReq('{"query":"{__typename}"}', 'text/plain'), 'Request content type must be application/json', ['code' => 415]);
		$this->_assertReject($this->_makePostReq('"scalar"', ''), 'Request content type must be application/json', ['code' => 415]);
		# 2026-12-29
		# "Add production GraphQL diagnostics and fix STRING_RULES casing":
		# https://github.com/mage2pro/core/issues/508
		$this->_assertReject($this->_makePostReq('{' . str_repeat(' ', 1048576), 'application/json'), 'Request body is too large.', ['code' => 413]);
	}

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @test
	 */
	#[Test]
	function t05():void {
		$valid = [
			['query' => '{__typename}']
			,['query' => '{__typename}', 'variables' => null]
			# 2026-12-29
			# "Extract GraphQL EnvelopeValidator with DeploymentConfig limit":
			# https://github.com/mage2pro/core/issues/507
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
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @test
	 */
	#[Test]
	function t06():void {
		$cases = [
			# 2026-12-29
			# "Extract GraphQL EnvelopeValidator with DeploymentConfig limit":
			# https://github.com/mage2pro/core/issues/507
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
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @test
	 */
	#[Test]
	function t07():void {
		# 2026-12-29
		# "Extract GraphQL EnvelopeValidator with DeploymentConfig limit":
		# https://github.com/mage2pro/core/issues/507
		$this->_assertReject($this->_makePostReq('"scalar"'), 'Invalid JSON in GraphQL request.', ['log' => true, 'mode' => State::MODE_DEVELOPER]);
		$had = array_key_exists('DF_GRAPHQL_LOG_ALL', $_SERVER); /** @var bool $had */
		$prev = $had ? $_SERVER['DF_GRAPHQL_LOG_ALL'] : null;
		$_SERVER['DF_GRAPHQL_LOG_ALL'] = '1';
		try {$this->_assertReject($this->_makePostReq('{broken'), 'Invalid JSON in GraphQL request.', ['log' => true]);}
		finally {
			if ($had) {
				$_SERVER['DF_GRAPHQL_LOG_ALL'] = $prev;
			}
			else {
				unset($_SERVER['DF_GRAPHQL_LOG_ALL']);
			}
		}
	}

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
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
	 * 2026-12-29
	 * "Add production GraphQL diagnostics and fix STRING_RULES casing":
	 * https://github.com/mage2pro/core/issues/508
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
		$plugin->aroundDispatch($ctrl, function() use($res):HttpRes {return $res;}, $this->_makePostReq('{{var this.getTemplateFilter()}}'));
		self::assertSame('Invalid JSON in GraphQL request.', $captured['msg']);
		self::assertSame(400, $captured['ctx']['code']);
		self::assertLessThanOrEqual(512, strlen((string)json_encode($captured['ctx'])));
	}

	/**
	 * 2026-12-29
	 * "Add production GraphQL diagnostics and fix STRING_RULES casing":
	 * https://github.com/mage2pro/core/issues/508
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
		$cache->method('load')->willReturnCallback(function(string $k) use(&$store) {return array_key_exists($k, $store) ? $store[$k] : false;});
		$cache->method('save')->willReturnCallback(function(string $v, string $k) use(&$store):bool {$store[$k] = $v; return true;});
		$lines = []; /** @var string[] $lines */
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$actual = GraphQLH::withInfoSink($cache, function(string $l) use(&$lines):void {$lines[] = $l;}, function() use($plugin, $ctrl, $res):HttpRes {
			return $plugin->aroundDispatch($ctrl, function() use($res):HttpRes {return $res;}, $this->_makePostReq('{broken'));
		}); /** @var HttpRes $actual */
		self::assertSame($res, $actual);
		self::assertCount(1, $lines);
		self::assertFalse(strpos($lines[0], "\n"));
		$payload = json_decode((string)substr($lines[0], 21), true); /** @var array(string => mixed)|null $payload */
		self::assertTrue(is_array($payload));
		self::assertSame(400, $payload['code']);
		self::assertSame('Invalid JSON in GraphQL request.', $payload['msg']);
	}

	/**
	 * 2026-12-29
	 * "Add production GraphQL diagnostics and fix STRING_RULES casing":
	 * https://github.com/mage2pro/core/issues/508
	 * @test
	 */
	#[Test]
	function t11():void {
		$prev = [
			'DF_GRAPHQL_DEBUG_TOKEN' => array_key_exists('DF_GRAPHQL_DEBUG_TOKEN', $_SERVER) ? $_SERVER['DF_GRAPHQL_DEBUG_TOKEN'] : null
			,'HTTP_X_DF_GRAPHQL_DEBUG' => array_key_exists('HTTP_X_DF_GRAPHQL_DEBUG', $_SERVER) ? $_SERVER['HTTP_X_DF_GRAPHQL_DEBUG'] : null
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
			$plugin->aroundDispatch($ctrl, function() use($res):HttpRes {return $res;}, $this->_makePostReq('{broken'));
			self::assertSame(400, $ctxOut['code']);
			self::assertFalse(strpos((string)json_encode($ctxOut), 'dbg-secret-99'));
		}
		finally {
			foreach ($prev as $k => $v) {
				if (null === $v) {unset($_SERVER[$k]);}
				else {$_SERVER[$k] = $v;}
			}
		}
	}

	/**
	 * 2026-12-29
	 * "Add production GraphQL diagnostics and fix STRING_RULES casing":
	 * https://github.com/mage2pro/core/issues/508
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
		$plugin->aroundDispatch($ctrl, function() use($res):HttpRes {return $res;}, $this->_makePostReq($body));
		self::assertSame(413, $ctxOut['code']);
		self::assertSame(strlen($body), $ctxOut['len']);
		self::assertLessThanOrEqual(512, strlen((string)json_encode($ctxOut)));
	}

	/**
	 * 2026-12-29
	 * "Move GraphQL plugin to sortOrder 1000 and guard HttpVerbValidator":
	 * https://github.com/mage2pro/core/issues/509
	 * @test
	 */
	#[Test]
	function t13():void {
		$ctrl = self::createStub(IFront::class); /** @var IFront&Stub $ctrl */
		$res = $this->_makeExpectRes('Invalid JSON in GraphQL request.'); /** @var HttpRes&MockObject $res */
		$logger = self::createStub(IL::class); /** @var IL&Stub $logger */
		$seen = []; /** @var array(string => mixed) $seen */
		$logData = new class($seen) {
			function __construct(array &$s) {$this->_s = &$s;}
			function getLogData($req, array $d, $schema, $r):array {
				$this->_s['getLogData'] = [$req, $d, $schema, $r];
				return ['httpResponseCode' => 400];
			}
			private $_s;
		};
		$pool = new class($seen) {
			function __construct(array &$s) {$this->_s = &$s;}
			function execute(array $d):void {$this->_s['execute'] = $d;}
			private $_s;
		};
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$req = $this->_makePostReq('{broken'); /** @var HttpReq&Stub $req */
		$actual = Plugin::withTelemetry($logData, $pool, function() use($plugin, $ctrl, $res, $req):HttpRes {
			return $plugin->aroundDispatch($ctrl, function() use($res):HttpRes {return $res;}, $req);
		}); /** @var HttpRes $actual */
		self::assertSame($res, $actual);
		self::assertSame([$req, [], null, $res], $seen['getLogData']);
		self::assertSame(['httpResponseCode' => 400], $seen['execute']);
	}

	/**
	 * 2026-12-29
	 * "Move GraphQL plugin to sortOrder 1000 and guard HttpVerbValidator":
	 * https://github.com/mage2pro/core/issues/509
	 * @test
	 */
	#[Test]
	function t14():void {
		$ctrl = self::createStub(IFront::class); /** @var IFront&Stub $ctrl */
		$res = $this->_makeExpectRes('Invalid JSON in GraphQL request.'); /** @var HttpRes&MockObject $res */
		$logger = self::createStub(IL::class); /** @var IL&Stub $logger */
		$dataHit = false; /** @var bool $dataHit */
		$brokenData = new class($dataHit) {
			function __construct(bool &$h) {$this->_h = &$h;}
			function getLogData($req, array $d, $schema, $r):array {$this->_h = true; throw new \Error('X-Magento-Cache_Id typo');}
			private $_h;
		};
		$okPool = new class {
			function execute(array $d):void {}
		};
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$actual = Plugin::withTelemetry($brokenData, $okPool, function() use($plugin, $ctrl, $res):HttpRes {
			return $plugin->aroundDispatch($ctrl, function() use($res):HttpRes {return $res;}, $this->_makePostReq('{broken'));
		}); /** @var HttpRes $actual */
		self::assertSame($res, $actual);
		self::assertTrue($dataHit);
	}

	/**
	 * 2026-12-29
	 * "Move GraphQL plugin to sortOrder 1000 and guard HttpVerbValidator":
	 * https://github.com/mage2pro/core/issues/509
	 * @test
	 */
	#[Test]
	function t15():void {
		$ctrl = self::createStub(IFront::class); /** @var IFront&Stub $ctrl */
		$res = $this->_makeExpectRes('Invalid JSON in GraphQL request.'); /** @var HttpRes&MockObject $res */
		$logger = self::createStub(IL::class); /** @var IL&Stub $logger */
		$poolHit = false; /** @var bool $poolHit */
		$okData = new class {
			function getLogData($req, array $d, $schema, $r):array {return ['httpResponseCode' => 400];}
		};
		$brokenPool = new class($poolHit) {
			function __construct(bool &$h) {$this->_h = &$h;}
			function execute(array $d):void {$this->_h = true; throw new RE('LoggerPool down');}
			private $_h;
		};
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$actual = Plugin::withTelemetry($okData, $brokenPool, function() use($plugin, $ctrl, $res):HttpRes {
			return $plugin->aroundDispatch($ctrl, function() use($res):HttpRes {return $res;}, $this->_makePostReq('{broken'));
		}); /** @var HttpRes $actual */
		self::assertSame($res, $actual);
		self::assertTrue($poolHit);
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @override
	 * @see \Df\Core\TestCase::setUp()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function setUp():void {}

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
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
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * 2026-12-29
	 * "Extract GraphQL EnvelopeValidator with DeploymentConfig limit":
	 * https://github.com/mage2pro/core/issues/507
	 * @used-by self::t02()
	 * @used-by self::t03()
	 * @used-by self::t04()
	 * @used-by self::t06()
	 * @used-by self::t07()
	 * @param array(string => mixed) $opt [optional]
	 */
	private function _assertReject(IReq $req, string $msg, array $opt = []):void {
		$code = isset($opt['code']) ? (int)$opt['code'] : 400; /** @var int $code */
		$mode = isset($opt['mode']) ? (string)$opt['mode'] : State::MODE_PRODUCTION; /** @var string $mode */
		$expectLog = !empty($opt['log']); /** @var bool $expectLog */
		$ctrl = self::createStub(IFront::class); /** @var IFront&Stub $ctrl */
		$res = $this->_makeExpectRes($msg, $code); /** @var HttpRes&MockObject $res */
		$logger = $this->createMock(IL::class); /** @var IL&MockObject $logger */
		$logger->expects($expectLog ? self::once() : self::never())->method('error');
		$plugin = new Plugin($res, $this->_makeState($mode), $logger); /** @var Plugin $plugin */
		$called = false; /** @var bool $called */
		$actual = $plugin->aroundDispatch($ctrl, function() use(&$called, $res):HttpRes {
			$called = true;
			return $res;
		}, $req); /** @var HttpRes $actual */
		self::assertFalse($called);
		self::assertSame($res, $actual);
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * 2026-12-29
	 * "Extract GraphQL EnvelopeValidator with DeploymentConfig limit":
	 * https://github.com/mage2pro/core/issues/507
	 * @used-by self::_assertReject()
	 * @return HttpRes&MockObject
	 */
	private function _makeExpectRes(string $msg, int $code = 400):HttpRes {
		$res = $this->createMock(HttpRes::class); /** @var HttpRes&MockObject $res */
		$res->expects(self::once())->method('setHttpResponseCode')->with($code);
		$res->expects(self::once())->method('setHeader')->with('Content-Type', 'application/json', true);
		$res->expects(self::once())->method('setNoCacheHeaders');
		$res->expects(self::once())->method('setBody')->with((string)json_encode(['errors' => [['message' => $msg]]]));
		# 2026-12-29
		# "Move GraphQL plugin to sortOrder 1000 and guard HttpVerbValidator":
		# https://github.com/mage2pro/core/issues/509
		$res->expects(self::never())->method('clearHeaders');
		return $res;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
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
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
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
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @used-by self::t01()
	 * @used-by self::t02()
	 * @used-by self::t03()
	 * @used-by self::t04()
	 * @used-by self::t07()
	 * @used-by self::t08()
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
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::_assertPass()
	 * @used-by self::_assertReject()
	 * @used-by self::t08()
	 * @return State&Stub
	 */
	private function _makeState(string $mode):State {
		$st = self::createStub(State::class); /** @var State&Stub $st */
		$st->method('getMode')->willReturn($mode);
		return $st;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * 2026-12-29
	 * "Place non-static methods before static methods across all mage2pro/core classes":
	 * https://github.com/mage2pro/core/issues/505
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
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::setUpBeforeClass()
	 * @var bool
	 */
	private static $_loaded = false;
}
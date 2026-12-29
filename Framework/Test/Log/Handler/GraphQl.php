<?php
# 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Framework\Test\Log\Handler;
use Df\Core\TestCase as _P;
use Df\Framework\Log\Handler\GraphQL as S;
use Df\Framework\Log\Record;
use Exception as E;
use GraphQL\Error\Error as GqlError;
use Magento\Framework\App\CacheInterface as ICache;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException as LE;
use Magento\Framework\Exception\NoSuchEntityException as NSE;
use Magento\Framework\GraphQL\Exception\GraphQLNoSuchEntityException as GqlNSE;
use Magento\Framework\Phrase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\Stub;
use RuntimeException as RE;
/**
 * 2026-12-27
 * "Handle client-safe GraphQL 4xx errors without production log storms":
 * https://github.com/mage2pro/core/issues/492
 */
final class GraphQL extends _P {
	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * 2026-12-29
	 * "Place non-static methods before static methods across all mage2pro/core classes":
	 * https://github.com/mage2pro/core/issues/505
	 * @test
	 */
	#[Test]
	function t01():void {
		$r1 = new Record(['context' => ['exception' => new GqlError('Cannot query field foo')], 'level' => 400, 'message' => 'Cannot query field foo']); /** @var Record $r1 */
		self::assertTrue(S::shouldSuppress($r1, State::MODE_PRODUCTION, ['{"query":"{foo}"}'], []));
		$leaf = new NSE(new Phrase('No such entity')); /** @var NSE $leaf */
		$mid = new GqlNSE(new Phrase('Could not find cart'), $leaf); /** @var GqlNSE $mid */
		$top = new E('Report ID: graph-ql-123', 0, $mid); /** @var E $top */
		$r2 = new Record(['context' => ['exception' => $top], 'level' => 500, 'message' => 'Report ID: graph-ql-123']); /** @var Record $r2 */
		self::assertTrue(S::shouldSuppress($r2, State::MODE_PRODUCTION, ['{"query":"{cart(cart_id:\"x\"){id}}"}'], []));
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * 2026-12-29
	 * "Place non-static methods before static methods across all mage2pro/core classes":
	 * https://github.com/mage2pro/core/issues/505
	 * @test
	 */
	#[Test]
	function t02():void {
		$internal = new GqlError('Internal', null, null, [], null, new RE('DB down')); /** @var GqlError $internal */
		$r1 = new Record(['context' => ['exception' => $internal], 'level' => 400, 'message' => 'DB down']); /** @var Record $r1 */
		self::assertFalse(S::shouldSuppress($r1, State::MODE_PRODUCTION, ['{"query":"{products{items{sku}}}"}'], []));
		$eav = new E('Report ID: graph-ql-500', 0, new LE(new Phrase('Item with the same ID already exists.'))); /** @var E $eav */
		$r2 = new Record(['context' => ['exception' => $eav], 'level' => 500, 'message' => 'Item with the same ID already exists.']); /** @var Record $r2 */
		self::assertFalse(S::shouldSuppress($r2, State::MODE_PRODUCTION, ['{"query":"{products{items{sku}}}"}'], []));
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * 2026-12-29
	 * "Place non-static methods before static methods across all mage2pro/core classes":
	 * https://github.com/mage2pro/core/issues/505
	 * @test
	 */
	#[Test]
	function t03():void {
		$r = new Record(['context' => ['exception' => new GqlError('Cannot query field bar')], 'level' => 400, 'message' => 'Cannot query field bar']); /** @var Record $r */
		self::assertFalse(S::shouldSuppress($r, State::MODE_DEVELOPER, ['{"query":"{bar}"}'], []));
		self::assertFalse(S::shouldSuppress($r, State::MODE_DEFAULT, ['{"query":"{bar}"}'], []));
		self::assertTrue(S::isProduction(State::MODE_PRODUCTION));
		self::assertFalse(S::isProduction(State::MODE_DEVELOPER));
		self::assertTrue(S::isForceLog(['DF_GRAPHQL_LOG_ALL' => '1']));
		self::assertFalse(S::isForceLog(['DF_GRAPHQL_LOG_ALL' => '0']));
		self::assertFalse(S::isForceLog([]));
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * 2026-12-29
	 * "Place non-static methods before static methods across all mage2pro/core classes":
	 * https://github.com/mage2pro/core/issues/505
	 * @test
	 */
	#[Test]
	function t04():void {
		$rStore = new Record(['context' => [], 'level' => 400, 'message' => "The store that was requested wasn't found. Verify the store and try again."]); /** @var Record $rStore */
		$btStore = [['class' => 'Magento\\StoreGraphQL\\Controller\\HttpHeaderProcessor\\StoreProcessor', 'function' => 'processHeaderValue']]; /** @var array $btStore */
		self::assertTrue(S::shouldSuppress($rStore, State::MODE_PRODUCTION, ['default_bad'], $btStore));
		$rCur = new Record(['context' => [], 'level' => 300, 'message' => 'Currency not allowed for store default']); /** @var Record $rCur */
		$btCur = [['class' => 'Magento\\DirectoryGraphQL\\Controller\\HttpHeaderProcessor\\CurrencyProcessor', 'function' => 'processHeaderValue']]; /** @var array $btCur */
		self::assertTrue(S::shouldSuppress($rCur, State::MODE_PRODUCTION, ['ZZZ'], $btCur));
		$rCache = new Record(['context' => [], 'level' => 500, 'message' => 'Request content type must be application/json']); /** @var Record $rCache */
		$btCache = [['class' => 'Magento\\GraphQLCache\\Controller\\Plugin\\GraphQL', 'function' => 'beforeDispatch']]; /** @var array $btCache */
		self::assertTrue(S::shouldSuppress($rCache, State::MODE_PRODUCTION, [''], $btCache));
		$rDb = new Record(['context' => [], 'level' => 400, 'message' => 'SQLSTATE[HY000]: General error']); /** @var Record $rDb */
		self::assertFalse(S::shouldSuppress($rDb, State::MODE_PRODUCTION, [''], $btStore));
		$btOther = [['class' => 'Magento\\Catalog\\Model\\Product', 'function' => 'load']]; /** @var array $btOther */
		self::assertFalse(S::shouldSuppress($rStore, State::MODE_PRODUCTION, [''], $btOther));
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * 2026-12-29
	 * "Place non-static methods before static methods across all mage2pro/core classes":
	 * https://github.com/mage2pro/core/issues/505
	 * @test
	 */
	#[Test]
	function t05():void {
		$ssti = '{"query":"mutation{\\u007b\\u007bvar this.getTemplateFilter()\\u007d\\u007d}"}'; /** @var string $ssti */
		self::assertTrue(S::hasExploitPayload([$ssti]));
		self::assertTrue(S::hasExploitPayload(['\\u005cu007b\\u005cu007b']));
		self::assertTrue(S::hasExploitPayload(['%257B%257Bvar']));
		self::assertTrue(S::hasExploitPayload(['<?php eval(base64_decode("eA=="))']));
		self::assertTrue(S::hasExploitPayload(['dns_get_record("x.test")']));
		self::assertTrue(S::hasExploitPayload(['1; waitfor delay \'0:0:5\'']));
		self::assertFalse(S::hasExploitPayload(['{"query":"{storeConfig{store_code}}"}']));
		$r = new Record(['context' => ['exception' => new GqlError('Syntax Error')], 'level' => 400, 'message' => 'Syntax Error']); /** @var Record $r */
		self::assertFalse(S::shouldSuppress($r, State::MODE_PRODUCTION, [$ssti], []));
		$rStore = new Record(['context' => [], 'level' => 400, 'message' => "The store that was requested wasn't found."]); /** @var Record $rStore */
		$btStore = [['class' => 'Magento\\StoreGraphQL\\Controller\\HttpHeaderProcessor\\StoreProcessor', 'function' => 'processHeaderValue']]; /** @var array $btStore */
		self::assertFalse(S::shouldSuppress($rStore, State::MODE_PRODUCTION, ['<?php system("id"); ?>'], $btStore));
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * 2026-12-29
	 * "Place non-static methods before static methods across all mage2pro/core classes":
	 * https://github.com/mage2pro/core/issues/505
	 * @test
	 */
	#[Test]
	function t06():void {
		$plusSqli = "query=1;+waitfor+delay+'0:0:5'"; /** @var string $plusSqli */
		self::assertTrue(S::hasExploitPayload([$plusSqli]));
		$r = new Record(['context' => ['exception' => new GqlError('Syntax Error')], 'level' => 400, 'message' => 'Syntax Error']); /** @var Record $r */
		self::assertFalse(S::shouldSuppress($r, State::MODE_PRODUCTION, [$plusSqli], []));
		$nonGql = new Record(['context' => [], 'level' => 400, 'message' => 'Unrelated system message']); /** @var Record $nonGql */
		self::assertFalse(S::isClientRecord($nonGql));
	}

	/**
	 * 2026-12-29
	 * "Add production GraphQL diagnostics and fix STRING_RULES casing":
	 * https://github.com/mage2pro/core/issues/508
	 * @test
	 */
	#[Test]
	function t07():void {
		$rStore = new Record(['context' => [], 'level' => 400, 'message' => "The store that was requested wasn't found."]); /** @var Record $rStore */
		$btStore = [['class' => 'Magento\\StoreGraphQl\\Controller\\HttpHeaderProcessor\\StoreProcessor', 'function' => 'processHeaderValue']]; /** @var array $btStore */
		self::assertTrue(S::shouldSuppress($rStore, State::MODE_PRODUCTION, ['bad'], $btStore));
		$rCur = new Record(['context' => [], 'level' => 300, 'message' => 'Currency not allowed for store default']); /** @var Record $rCur */
		$btCur = [['class' => 'Magento\\DirectoryGraphQl\\Controller\\HttpHeaderProcessor\\CurrencyProcessor', 'function' => 'processHeaderValue']]; /** @var array $btCur */
		self::assertTrue(S::shouldSuppress($rCur, State::MODE_PRODUCTION, ['ZZZ'], $btCur));
		$rCache = new Record(['context' => [], 'level' => 500, 'message' => 'Syntax Error: Expected Name']); /** @var Record $rCache */
		$btCache = [['class' => 'Magento\\GraphQlCache\\Controller\\Plugin\\GraphQl', 'function' => 'beforeDispatch']]; /** @var array $btCache */
		self::assertTrue(S::shouldSuppress($rCache, State::MODE_PRODUCTION, [''], $btCache));
		$btLower = [['class' => 'magento\\graphqlcache\\controller\\plugin\\graphql', 'function' => 'beforedispatch']]; /** @var array $btLower */
		self::assertTrue(S::shouldSuppress($rCache, State::MODE_PRODUCTION, [''], $btLower));
	}

	/**
	 * 2026-12-29
	 * "Add production GraphQL diagnostics and fix STRING_RULES casing":
	 * https://github.com/mage2pro/core/issues/508
	 * @test
	 */
	#[Test]
	function t08():void {
		self::assertTrue(S::isDebugRequest(['DF_GRAPHQL_LOG_ALL' => '1']));
		self::assertFalse(S::isDebugRequest(['DF_GRAPHQL_LOG_ALL' => '0']));
		self::assertTrue(S::isDebugRequest(['DF_GRAPHQL_DEBUG_TOKEN' => 'tok-42', 'HTTP_X_DF_GRAPHQL_DEBUG' => 'tok-42']));
		self::assertFalse(S::isDebugRequest(['DF_GRAPHQL_DEBUG_TOKEN' => 'tok-42', 'HTTP_X_DF_GRAPHQL_DEBUG' => 'wrong']));
		self::assertFalse(S::isDebugRequest(['DF_GRAPHQL_DEBUG_TOKEN' => '', 'HTTP_X_DF_GRAPHQL_DEBUG' => '']));
		self::assertTrue(S::isDebugRequest(['DF_GRAPHQL_DEBUG_IPS' => '10.0.0.5, 192.168.1.9', 'REMOTE_ADDR' => '192.168.1.9']));
		self::assertFalse(S::isDebugRequest([
			'DF_GRAPHQL_DEBUG_IPS' => '10.0.0.5'
			,'HTTP_X_FORWARDED_FOR' => '10.0.0.5'
			,'REMOTE_ADDR' => '203.0.113.7'
		]));
	}

	/**
	 * 2026-12-29
	 * "Add production GraphQL diagnostics and fix STRING_RULES casing":
	 * https://github.com/mage2pro/core/issues/508
	 * @test
	 */
	#[Test]
	function t09():void {
		$ctx = S::buildContext([
			'authorization' => 'Bearer secret-jwt'
			,'code' => 400
			,'cookie' => 'PHPSESSID=abc'
			,'msg' => "Bad\r\nJSON " . str_repeat('a', 700)
			,'token' => 'tok-1'
			,'uri' => '/graphql?token=secret&query=1'
		], ['HTTP_STORE' => "default\n", 'REMOTE_ADDR' => '127.0.0.1', 'REQUEST_METHOD' => 'POST']); /** @var array(string => mixed) $ctx */
		$json = (string)json_encode($ctx, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); /** @var string $json */
		self::assertLessThanOrEqual(512, strlen($json));
		self::assertArrayNotHasKey('authorization', $ctx);
		self::assertArrayNotHasKey('cookie', $ctx);
		self::assertArrayNotHasKey('token', $ctx);
		self::assertSame('/graphql', $ctx['uri']);
		self::assertFalse(strpos($json, "\n"));
		self::assertFalse(strpos($json, 'secret'));
	}

	/**
	 * 2026-12-29
	 * "Add production GraphQL diagnostics and fix STRING_RULES casing":
	 * https://github.com/mage2pro/core/issues/508
	 * @test
	 */
	#[Test]
	function t10():void {
		$store = []; /** @var array(string => string) $store */
		$cache = $this->_makeMemCache($store); /** @var ICache&Stub $cache */
		for ($i = 0; 10 > $i; $i++) {
			self::assertTrue(S::allowRateLimitedInfo($cache, 1700000000));
		}
		self::assertFalse(S::allowRateLimitedInfo($cache, 1700000000));
		self::assertTrue(S::allowRateLimitedInfo($cache, 1700000060));
		$failSave = self::createStub(ICache::class); /** @var ICache&Stub $failSave */
		$failSave->method('load')->willReturn(false);
		$failSave->method('save')->willReturn(false);
		self::assertFalse(S::allowRateLimitedInfo($failSave, 1700000000));
		$throwCache = self::createStub(ICache::class); /** @var ICache&Stub $throwCache */
		$throwCache->method('load')->willThrowException(new RE('Cache down'));
		self::assertFalse(S::allowRateLimitedInfo($throwCache, 1700000000));
		$lines = []; /** @var string[] $lines */
		$nested = null; /** @var bool|null $nested */
		$writer = function(string $line) use(&$lines, &$nested, $cache):void {
			$lines[] = $line;
			$nested = S::logInfo('nested', [], $cache);
		};
		self::assertTrue(S::logInfo("err\nline", ['code' => 400], $cache, $writer));
		self::assertCount(1, $lines);
		self::assertFalse($nested);
		self::assertFalse(strpos($lines[0], "\n"));
	}

	/**
	 * 2026-12-29
	 * "Add production GraphQL diagnostics and fix STRING_RULES casing":
	 * https://github.com/mage2pro/core/issues/508
	 * @test
	 */
	#[Test]
	function t11():void {
		$ctx = S::buildContext([
			'code' => 400
			,'ct' => 'application/json; charset=utf-8'
			,'msg' => 'a' . str_repeat('Ж', 40)
			,'src' => 'front'
		], [
			'HTTP_CONTENT_CURRENCY' => str_repeat('C', 80)
			,'HTTP_STORE' => "bad\xFF\xFE" . str_repeat('S', 80)
			,'REMOTE_ADDR' => '2001:db8:85a3:0000:0000:8a2e:0370:7334'
			,'REQUEST_METHOD' => 'POST'
			,'REQUEST_URI' => '/' . str_repeat('u', 120)
		]); /** @var array(string => mixed) $ctx */
		$json = (string)json_encode($ctx, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); /** @var string $json */
		self::assertLessThanOrEqual(512, strlen($json));
		self::assertTrue(is_array(json_decode($json, true)));
		self::assertSame(400, $ctx['code']);
		self::assertArrayHasKey('msg', $ctx);
		self::assertSame('front', $ctx['src']);
		$prev = [
			'DF_GRAPHQL_DEBUG_TOKEN' => array_key_exists('DF_GRAPHQL_DEBUG_TOKEN', $_SERVER) ? $_SERVER['DF_GRAPHQL_DEBUG_TOKEN'] : null
			,'HTTP_X_DF_GRAPHQL_DEBUG' => array_key_exists('HTTP_X_DF_GRAPHQL_DEBUG', $_SERVER) ? $_SERVER['HTTP_X_DF_GRAPHQL_DEBUG'] : null
		]; /** @var array(string => mixed) $prev */
		$_SERVER['DF_GRAPHQL_DEBUG_TOKEN'] = 't-sup';
		$_SERVER['HTTP_X_DF_GRAPHQL_DEBUG'] = 't-sup';
		try {
			$r = new Record(['context' => ['exception' => new GqlError('Cannot query field foo')], 'level' => 400, 'message' => 'Cannot query field foo']); /** @var Record $r */
			self::assertFalse(S::shouldSuppress($r, State::MODE_PRODUCTION, ['{"query":"{foo}"}'], []));
		}
		finally {
			foreach ($prev as $k => $v) {
				if (null === $v) {unset($_SERVER[$k]);}
				else {$_SERVER[$k] = $v;}
			}
		}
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
	 * "Add production GraphQL diagnostics and fix STRING_RULES casing":
	 * https://github.com/mage2pro/core/issues/508
	 * @used-by self::t10()
	 * @param array(string => string) $store
	 * @return ICache&Stub
	 */
	private function _makeMemCache(array &$store):ICache {
		$c = self::createStub(ICache::class); /** @var ICache&Stub $c */
		$c->method('load')->willReturnCallback(function(string $k) use(&$store) {return array_key_exists($k, $store) ? $store[$k] : false;});
		$c->method('save')->willReturnCallback(function(string $v, string $k) use(&$store):bool {
			$store[$k] = $v;
			return true;
		});
		return $c;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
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
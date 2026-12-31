<?php
# 2026-12-30 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\GraphQL\Log;
use Closure as F;
use Df\Framework\Log\Handler as _P;
use Df\Framework\Log\Record;
use GraphQL\Error\ClientAware as CA;
use Magento\DirectoryGraphQl\Controller\HttpHeaderProcessor\CurrencyProcessor;
use Magento\Framework\App\Cache;
use Magento\Framework\App\CacheInterface as ICache;
use Magento\Framework\App\State;
use Magento\GraphQlCache\Controller\Plugin\GraphQl as GraphQlCachePlugin;
use Magento\StoreGraphQl\Controller\HttpHeaderProcessor\StoreProcessor;
use Psr\Log\LoggerInterface as IL;
use Throwable as Th;
/**
 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
 * https://github.com/mage2pro/core/issues/512
 * @used-by \Df\Framework\Log\Dispatcher::handle()
 * @used-by \Df\GraphQL\Plugin\Framework\App\FrontControllerInterface::reject()
 */
final class Handler extends _P {
	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @override
	 * @see _P::_p()
	 * @used-by _P::p()
	 */
	protected function _p():bool {
		$r = false; /** @var bool $r */
		if (self::isProduction() && !self::isDebugRequest() && self::isClientRecord($rec = $this->r())) {
			$rawBody = (string)@file_get_contents('php://input', false, null, 0, 65536); /** @var string $rawBody */
			$inputs = array_merge([(string)$rec->msg()], self::chainMessages($rec->e()), [$rawBody], self::collectServerInputs()); /** @var string[] $inputs */
			if ($r = !self::hasExploitPayload($inputs)) {
				self::logInfo((string)$rec->msg(), ['src' => 'handler']);
			}
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::logInfo()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t10()
	 */
	static function allowRateLimitedInfo(?ICache $cache = null, ?int $now = null):bool {return df_try(function() use($cache, $now):bool {
		$ts = null !== $now ? $now : time(); /** @var int $ts */
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		return self::bumpRateLimit(
			self::infoCache($cache), self::RATE_LIMIT_PREFIX . (int)floor($ts / self::RATE_LIMIT_TTL)
		);
	}, false);}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::logInfo()
	 * @used-by self::recordRejection()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t09()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t11()
	 * @param array(string => mixed) $fields [optional]
	 * @param array(string => mixed)|null $server [optional]
	 * @return array(string => mixed)
	 */
	static function buildContext(array $fields = [], ?array $server = null):array {
		$s = null !== $server ? $server : $_SERVER; /** @var array(string => mixed) $s */
		$r = self::extractServerContext($s); /** @var array(string => mixed) $r */
		foreach ($fields as $k => $v) {
			$ks = (string)$k; /** @var string $ks */
			if ('' === $ks || preg_match('/pass|token|secret|auth|cookie|key|debug/i', $ks)) {
				continue;
			}
			if (is_int($v) || is_float($v) || is_bool($v)) {
				$r[$ks] = $v;
			}
			else {
				$clean = self::normalizeContextField($ks, $v); /** @var string $clean */
				if ('' !== $clean) {
					$r[$ks] = $clean;
				}
			}
		}
		return self::trimContextToBudget($r);
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::_p()
	 * @used-by self::recordRejection()
	 * @param array(string => mixed)|null $server [optional]
	 * @return string[]
	 */
	static function collectServerInputs(?array $server = null):array {
		$s = null !== $server ? $server : $_SERVER; /** @var array(string => mixed) $s */
		$r = []; /** @var string[] $r */
		foreach (self::SERVER_KEYS as $k) {/** @var string $k */
			$v = dfa($s, $k);
			if (is_string($v) && '' !== $v) {
				$r[] = $v;
			}
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::_p()
	 * @used-by self::recordRejection()
	 * @used-by self::shouldSuppress()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t05()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t06()
	 * @param string[] $inputs
	 */
	static function hasExploitPayload(array $inputs):bool {
		$r = false; /** @var bool $r */
		foreach ($inputs as $raw) {
			if (!is_string($raw) || '' === $raw) {
				continue;
			}
			if (df_contains(self::decodePayload($raw), self::EXPLOIT_SIGNATURES)) {
				$r = true;
				break;
			}
		}
		return $r;
	}

	/**
	 * 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/519
	 * @used-by self::allowRateLimitedInfo()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t12()
	 */
	static function infoCache(?ICache $cache = null):ICache {return
		null !== $cache ? $cache : (null !== self::$INFO_CACHE ? self::$INFO_CACHE : df_cache())
	;}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::_p()
	 * @used-by self::shouldSuppress()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t06()
	 * @param array(array(string => mixed))|null $bt [optional]
	 */
	static function isClientRecord(Record $r, ?array $bt = null):bool {
		$e = $r->e(); /** @var Th|null $e */
		return null !== $e ? self::isClientSafeChain($e) : self::isStringClientError($r, $bt);
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::_p()
	 * @used-by self::recordRejection()
	 * @used-by self::shouldSuppress()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t08()
	 * @param array(string => mixed)|null $server [optional]
	 */
	static function isDebugRequest(?array $server = null):bool {
		$r = self::isForceLog($server); /** @var bool $r */
		if (!$r) {
			$tok = self::envVal('DF_GRAPHQL_DEBUG_TOKEN', $server); /** @var string $tok */
			$hdr = self::envVal('HTTP_X_DF_GRAPHQL_DEBUG', $server); /** @var string $hdr */
			$r = '' !== $tok && '' !== $hdr && hash_equals($tok, $hdr);
		}
		if (!$r) {
			$ipsRaw = self::envVal('DF_GRAPHQL_DEBUG_IPS', $server); /** @var string $ipsRaw */
			$remote = trim((string)dfa(null !== $server ? $server : $_SERVER, 'REMOTE_ADDR')); /** @var string $remote */
			if ('' !== $ipsRaw && '' !== $remote) {
				$allowed = df_clean(df_csv_parse($ipsRaw)); /** @var string[] $allowed */
				$r = in_array($remote, $allowed, true);
			}
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::isDebugRequest()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t03()
	 * @param array(string => mixed)|null $server [optional]
	 */
	static function isForceLog(?array $server = null):bool {
		$v = strtolower(self::envVal('DF_GRAPHQL_LOG_ALL', $server)); /** @var string $v */
		return '' !== $v && '0' !== $v && 'false' !== $v;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::_p()
	 * @used-by self::recordRejection()
	 * @used-by self::shouldSuppress()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t03()
	 */
	static function isProduction(?string $mode = null):bool {
		$m = null !== $mode ? $mode : self::currentMode(); /** @var string $m */
		return State::MODE_PRODUCTION === $m;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::_p()
	 * @used-by self::recordRejection()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t10()
	 * @param array(string => mixed) $ctx [optional]
	 */
	static function logInfo(string $msg, array $ctx = [], ?ICache $cache = null, ?callable $writer = null):bool {
		$r = false; /** @var bool $r */
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		if (!self::$IN_INFO) {
			self::$IN_INFO = true;
			try {
				if (self::allowRateLimitedInfo($cache)) {
					$safe = self::buildContext($ctx + ['msg' => $msg]); /** @var array(string => mixed) $safe */
					$line = str_replace(["\r", "\n"], ' ', gmdate('Y-m-d\TH:i:s\Z') . ' ' . self::encodeJson($safe)); /** @var string $line */
					$w = null !== $writer ? $writer : self::$INFO_WRITER;
					$r = df_try(function() use($line, $w):bool {
						if (null !== $w) {
							$w($line);
						}
						else {
							clearstatcache(true, BP . '/var/log/' . self::INFO_LOG);
							df_report(self::INFO_LOG, $line, true);
						}
						return true;
					}, false);
				}
			}
			finally {
				self::$IN_INFO = false;
			}
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by \Df\GraphQL\Plugin\Framework\App\FrontControllerInterface::reject()
	 * @param array(string => mixed) $meta
	 * @param string[] $probeInputs
	 */
	static function recordRejection(IL $logger, string $mode, array $meta, array $probeInputs):bool {
		$err = (string)dfa($meta, 'msg', ''); /** @var string $err */
		$inputs = array_merge([$err], self::collectServerInputs(), $probeInputs); /** @var string[] $inputs */
		if (!self::isProduction($mode) || self::isDebugRequest() || self::hasExploitPayload($inputs)) {
			$logger->error($err, self::buildContext($meta));
			$r = true; /** @var bool $r */
		}
		else {
			$r = self::logInfo($err, $meta);
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by \Df\GraphQL\Test\Log\Handler::t01()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t02()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t03()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t04()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t05()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t06()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t07()
	 * @used-by \Df\GraphQL\Test\Log\Handler::t11()
	 * @param string[] $inputs
	 * @param array(array(string => mixed))|null $bt [optional]
	 */
	static function shouldSuppress(Record $r, string $mode, array $inputs, ?array $bt = null):bool {
		$res = false; /** @var bool $res */
		if (self::isProduction($mode) && !self::isDebugRequest() && self::isClientRecord($r, $bt)) {
			$allInputs = array_merge([(string)$r->msg()], self::chainMessages($r->e()), $inputs); /** @var string[] $allInputs */
			$res = !self::hasExploitPayload($allInputs);
		}
		return $res;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/519
	 * @used-by \Df\GraphQL\Test\Log\Handler::t12()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::_withNullSinks()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t10()
	 * @return mixed
	 */
	static function withInfoSink(?ICache $cache, ?callable $writer, F $fn) {
		$prevCache = self::$INFO_CACHE; /** @var ICache|Cache|null $prevCache */
		$prevWriter = self::$INFO_WRITER; /** @var callable|null $prevWriter */
		self::$INFO_CACHE = $cache;
		self::$INFO_WRITER = $writer;
		try {return $fn();}
		finally {
			self::$INFO_CACHE = $prevCache;
			self::$INFO_WRITER = $prevWriter;
		}
	}

	/**
	 * 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/519
	 * @used-by self::allowRateLimitedInfo()
	 */
	private static function bumpRateLimit(ICache $c, string $key):bool {
		$r = false; /** @var bool $r */
		$raw = $c->load($key); /** @var string|false $raw */
		$n = false === $raw ? 0 : (int)$raw; /** @var int $n */
		if (self::RATE_LIMIT_MAX > $n) {
			$r = false !== $c->save((string)($n + 1), $key, [], self::RATE_LIMIT_TTL);
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::_p()
	 * @used-by self::shouldSuppress()
	 * @return string[]
	 */
	private static function chainMessages(?Th $e):array {
		$r = []; /** @var string[] $r */
		for ($i = 0, $cur = $e; null !== $cur && 20 > $i; $i++, $cur = $cur->getPrevious()) {
			$m = $cur->getMessage(); /** @var string $m */
			if ('' !== $m) {
				$r[] = $m;
			}
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::isProduction()
	 */
	private static function currentMode():string {return df_try(function():string {return (string)df_app_state()->getMode();}, '');}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::hasExploitPayload()
	 */
	private static function decodePayload(string $s):string {
		$r = substr($s, 0, 65536); /** @var string $r */
		for ($i = 0; 2 > $i; $i++) {
			$r = urldecode($r);
			$r = (string)preg_replace_callback('/\\\\u([0-9a-fA-F]{4})/', function(array $m):string {
				# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
				# https://github.com/mage2pro/core/issues/519
				$d = df_json_decode('"\u' . $m[1] . '"', false);
				return is_string($d) ? $d : $m[0];
			}, $r);
		}
		return strtolower($r);
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::logInfo()
	 * @used-by self::trimContextToBudget()
	 * @param array(string => mixed) $data
	 */
	private static function encodeJson(array $data):string {
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		$flags = defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0; /** @var int $flags */
		$r = df_json_encode($data, $flags, false); /** @var string $r */
		return '' !== $r ? $r : '{}';
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::isDebugRequest()
	 * @used-by self::isForceLog()
	 * @param array(string => mixed)|null $server
	 */
	private static function envVal(string $k, ?array $server):string {
		if (null !== $server) {
			$raw = dfa($server, $k);
		}
		else {
			$raw = dfa($_SERVER, $k);
			if (df_nes($raw)) {
				$raw = getenv($k);
			}
		}
		return is_string($raw) || is_int($raw) || is_float($raw) ? trim((string)$raw) : '';
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::buildContext()
	 * @param array(string => mixed) $s
	 * @return array(string => string)
	 */
	private static function extractServerContext(array $s):array {
		$r = []; /** @var array(string => string) $r */
		$map = [
			'HTTP_CONTENT_CURRENCY' => 'currency'
			,'HTTP_STORE' => 'store'
			,'REMOTE_ADDR' => 'ip'
			,'REQUEST_METHOD' => 'method'
			,'REQUEST_URI' => 'uri'
		]; /** @var array(string => string) $map */
		foreach ($map as $sk => $ck) {/** @var string $sk */ /** @var string $ck */
			$clean = self::normalizeContextField($ck, dfa($s, $sk)); /** @var string $clean */
			if ('' !== $clean) {
				$r[$ck] = $clean;
			}
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::isClientRecord()
	 */
	private static function isClientSafeChain(?Th $e):bool {
		$r = false; /** @var bool $r */
		if (null !== $e && interface_exists(CA::class, false)) {
			for ($i = 0, $cur = $e; null !== $cur && 20 > $i; $i++, $cur = $cur->getPrevious()) {
				if ($cur instanceof CA) {
					$r = $cur->isClientSafe();
					break;
				}
			}
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::isClientRecord()
	 * @param array(array(string => mixed))|null $bt
	 */
	private static function isStringClientError(Record $r, ?array $bt):bool {
		$res = false; /** @var bool $res */
		$msg = (string)$r->msg(); /** @var string $msg */
		if ('' !== $msg) {
			$frames = $bt; /** @var array|null $frames */
			foreach (self::STRING_RULES as $rule) {/** @var array $rule */
				if (df_starts_with($msg, $rule[2])) {
					if (null === $frames) {
						$frames = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 25);
					}
					if (self::matchesCaller($frames, $rule[0], $rule[1])) {
						$res = true;
						break;
					}
				}
			}
		}
		return $res;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::isStringClientError()
	 * @param array(array(string => mixed)) $frames
	 */
	private static function matchesCaller(array $frames, string $c, string $m):bool {
		$r = false; /** @var bool $r */
		foreach ($frames as $f) {/** @var array $f */
			$fc = dfa($f, 'class');
			$fm = dfa($f, 'function');
			if (is_string($fc) && is_string($fm) && df_strings_are_equal_ci($c, $fc) && df_strings_are_equal_ci($m, $fm)) {
				$r = true;
				break;
			}
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::buildContext()
	 * @used-by self::extractServerContext()
	 * @param mixed $v
	 */
	private static function normalizeContextField(string $k, $v):string {
		$r = is_string($v) || is_int($v) || is_float($v) ? (string)$v : ''; /** @var string $r */
		if ('' !== $r) {
			if (function_exists('mb_convert_encoding')) {
				$r = (string)mb_convert_encoding($r, 'UTF-8', 'UTF-8');
			}
			elseif (function_exists('iconv')) {
				$r = (string)@iconv('UTF-8', 'UTF-8//IGNORE', $r);
			}
			if ('uri' === $k) {
				$path = parse_url($r, PHP_URL_PATH);
				$r = is_string($path) ? $path : '';
			}
			elseif ('ct' === $k) {
				# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
				# https://github.com/mage2pro/core/issues/519
				$r = (string)df_first(df_csv_parse($r, ';'));
			}
			$r = (string)preg_replace('/bearer\s+\S+/i', '[redacted]', $r);
			$r = trim((string)preg_replace('/[\x00-\x1F\x7F]+/', ' ', $r));
			$cap = 'msg' === $k ? 160 : ('uri' === $k ? 80 : 64); /** @var int $cap */
			if ($cap < strlen($r)) {
				$r = function_exists('mb_strcut') ? mb_strcut($r, 0, $cap, 'UTF-8') : substr($r, 0, $cap);
			}
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::buildContext()
	 * @param array(string => mixed) $ctx
	 * @return array(string => mixed)
	 */
	private static function trimContextToBudget(array $ctx):array {
		$r = $ctx; /** @var array(string => mixed) $r */
		$keep = ['code' => 1, 'ct' => 1, 'currency' => 1, 'ip' => 1, 'len' => 1, 'method' => 1, 'msg' => 1, 'src' => 1, 'store' => 1, 'uri' => 1]; /** @var array(string => int) $keep */
		foreach (array_keys($r) as $k) {
			if (self::CTX_MAX_BYTES >= strlen(self::encodeJson($r))) {break;}
			if (!isset($keep[$k])) {unset($r[$k]);}
		}
		foreach (['currency', 'store', 'ip', 'ct', 'uri', 'len', 'method'] as $k) {
			if (self::CTX_MAX_BYTES >= strlen(self::encodeJson($r))) {break;}
			unset($r[$k]);
		}
		if (self::CTX_MAX_BYTES < strlen(self::encodeJson($r))) {
			$msg = (string)dfa($ctx, 'msg', ''); /** @var string $msg */
			$r = ['msg' => function_exists('mb_strcut') ? mb_strcut($msg, 0, 160, 'UTF-8') : substr($msg, 0, 160)];
			if (isset($ctx['code'])) {$r['code'] = $ctx['code'];}
			if (isset($ctx['src'])) {$r['src'] = $ctx['src'];}
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/519
	 * @used-by self::logInfo()
	 * @var bool
	 */
	private static $IN_INFO = false;

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/519
	 * @used-by self::infoCache()
	 * @used-by self::withInfoSink()
	 * @var ICache|Cache|null
	 */
	private static $INFO_CACHE;

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/519
	 * @used-by self::logInfo()
	 * @used-by self::withInfoSink()
	 * @var callable|null
	 */
	private static $INFO_WRITER;

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::trimContextToBudget()
	 */
	private const CTX_MAX_BYTES = 512;

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::hasExploitPayload()
	 */
	private const EXPLOIT_SIGNATURES = [
		'<?='
		,'<?php'
		,'base64_decode'
		,'dns_get_record'
		,'eval('
		,'gettemplatefilter'
		,'proc_open'
		,'shell_exec'
		,'sleep('
		,'waitfor delay'
		,'{{'
	];

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::logInfo()
	 */
	private const INFO_LOG = 'mage2.pro/info/df-graphql.log';

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::allowRateLimitedInfo()
	 */
	private const RATE_LIMIT_MAX = 10;

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::allowRateLimitedInfo()
	 */
	private const RATE_LIMIT_PREFIX = 'df_graphql_info_';

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::allowRateLimitedInfo()
	 */
	private const RATE_LIMIT_TTL = 60;

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::collectServerInputs()
	 */
	private const SERVER_KEYS = [
		'HTTP_CONTENT_CURRENCY'
		,'HTTP_STORE'
		,'QUERY_STRING'
		,'REQUEST_URI'
	];

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::isStringClientError()
	 */
	private const STRING_RULES = [
		[
			CurrencyProcessor::class
			,'processHeaderValue'
			,['Currency not allowed for store ', "The store that was requested wasn't found."]
		]
		,[
			GraphQlCachePlugin::class
			,'beforeDispatch'
			,[
				'Mutation requests allowed only for POST requests'
				,'Please correct the target currency'
				,'Request content type must be application/json'
				,'Requested store is not found'
				,'Syntax Error:'
			]
		]
		,[
			StoreProcessor::class
			,'processHeaderValue'
			,["The store that was requested wasn't found."]
		]
	];
}
<?php
# 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Framework\Log\Handler;
use Df\Framework\Log\Handler as _P;
use Df\Framework\Log\Record;
use GraphQL\Error\ClientAware as CA;
use Magento\Framework\App\State;
use Throwable as Th;
/**
 * 2026-12-27
 * "Handle client-safe GraphQL 4xx errors without production log storms":
 * https://github.com/mage2pro/core/issues/492
 * @used-by \Df\Framework\Log\Dispatcher::handle()
 * @used-by \Df\Framework\Plugin\App\FrontControllerInterface::handle()
 * @used-by \Df\Framework\Plugin\App\FrontControllerInterface::inputs()
 */
final class GraphQL extends _P {
	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::_p()
	 * @used-by \Df\Framework\Plugin\App\FrontControllerInterface::inputs()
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
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::_p()
	 * @used-by self::shouldSuppress()
	 * @used-by \Df\Framework\Plugin\App\FrontControllerInterface::handle()
	 * @used-by \Df\Framework\Test\Log\Handler\GraphQL::t05()
	 * @used-by \Df\Framework\Test\Log\Handler\GraphQL::t06()
	 * @param string[] $inputs
	 */
	static function hasExploitPayload(array $inputs):bool {
		$r = false; /** @var bool $r */
		foreach ($inputs as $raw) {
			if (!is_string($raw) || '' === $raw) {
				continue;
			}
			$norm = self::decodePayload($raw); /** @var string $norm */
			foreach (self::EXPLOIT_SIGNATURES as $sig) {/** @var string $sig */
				if (false !== strpos($norm, $sig)) {
					$r = true;
					break 2;
				}
			}
		}
		return $r;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::_p()
	 * @used-by self::shouldSuppress()
	 * @used-by \Df\Framework\Test\Log\Handler\GraphQL::t06()
	 * @param array(array(string => mixed))|null $bt [optional]
	 */
	static function isClientRecord(Record $r, ?array $bt = null):bool {
		$e = $r->e(); /** @var Th|null $e */
		return null !== $e ? self::isClientSafeChain($e) : self::isStringClientError($r, $bt);
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::_p()
	 * @used-by \Df\Framework\Plugin\App\FrontControllerInterface::handle()
	 * @used-by \Df\Framework\Test\Log\Handler\GraphQL::t03()
	 * @param array(string => mixed)|null $server [optional]
	 */
	static function isForceLog(?array $server = null):bool {
		$raw = null !== $server
			? dfa($server, 'DF_GRAPHQL_LOG_ALL')
			: (dfa($_SERVER, 'DF_GRAPHQL_LOG_ALL') ?: getenv('DF_GRAPHQL_LOG_ALL'))
		;
		$v = strtolower(trim((string)$raw)); /** @var string $v */
		return '' !== $v && '0' !== $v && 'false' !== $v;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::_p()
	 * @used-by self::shouldSuppress()
	 * @used-by \Df\Framework\Plugin\App\FrontControllerInterface::handle()
	 * @used-by \Df\Framework\Test\Log\Handler\GraphQL::t03()
	 */
	static function isProduction(?string $mode = null):bool {
		if (null !== $mode) {
			$m = $mode; /** @var string $m */
		}
		else {
			try {$m = (string)df_app_state()->getMode();}
			catch (Th $th) {$m = '';}
		}
		return State::MODE_PRODUCTION === $m;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by \Df\Framework\Test\Log\Handler\GraphQL::t01()
	 * @used-by \Df\Framework\Test\Log\Handler\GraphQL::t02()
	 * @used-by \Df\Framework\Test\Log\Handler\GraphQL::t03()
	 * @used-by \Df\Framework\Test\Log\Handler\GraphQL::t04()
	 * @used-by \Df\Framework\Test\Log\Handler\GraphQL::t05()
	 * @used-by \Df\Framework\Test\Log\Handler\GraphQL::t06()
	 * @param string[] $inputs
	 * @param array(array(string => mixed))|null $bt [optional]
	 */
	static function shouldSuppress(Record $r, string $mode, array $inputs, ?array $bt = null):bool {
		$res = false; /** @var bool $res */
		if (self::isProduction($mode) && self::isClientRecord($r, $bt)) {
			$allInputs = array_merge([(string)$r->msg()], self::chainMessages($r->e()), $inputs); /** @var string[] $allInputs */
			$res = !self::hasExploitPayload($allInputs);
		}
		return $res;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @override
	 * @see \Df\Framework\Log\Handler::_p()
	 * @used-by \Df\Framework\Log\Handler::p()
	 */
	protected function _p():bool {
		$r = false; /** @var bool $r */
		if (self::isProduction() && !self::isForceLog() && self::isClientRecord($rec = $this->r())) {
			$rawBody = (string)@file_get_contents('php://input', false, null, 0, 65536); /** @var string $rawBody */
			$inputs = array_merge([(string)$rec->msg()], self::chainMessages($rec->e()), [$rawBody], self::collectServerInputs()); /** @var string[] $inputs */
			$r = !self::hasExploitPayload($inputs);
		}
		return $r;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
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
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::hasExploitPayload()
	 */
	private static function decodePayload(string $s):string {
		$r = substr($s, 0, 65536); /** @var string $r */
		for ($i = 0; 2 > $i; $i++) {
			$r = urldecode($r);
			$r = (string)preg_replace_callback('/\\\\u([0-9a-fA-F]{4})/', function(array $m):string {
				$d = json_decode('"\u' . $m[1] . '"');
				return is_string($d) ? $d : $m[0];
			}, $r);
		}
		return strtolower($r);
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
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
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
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
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::isStringClientError()
	 * @param array(array(string => mixed)) $frames
	 */
	private static function matchesCaller(array $frames, string $c, string $m):bool {
		$r = false; /** @var bool $r */
		foreach ($frames as $f) {/** @var array $f */
			if ($c === dfa($f, 'class') && $m === dfa($f, 'function')) {
				$r = true;
				break;
			}
		}
		return $r;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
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
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::collectServerInputs()
	 */
	private const SERVER_KEYS = [
		'HTTP_CONTENT_CURRENCY'
		,'HTTP_STORE'
		,'QUERY_STRING'
		,'REQUEST_URI'
	];

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::isStringClientError()
	 */
	private const STRING_RULES = [
		[
			'Magento\DirectoryGraphQL\Controller\HttpHeaderProcessor\CurrencyProcessor'
			,'processHeaderValue'
			,['Currency not allowed for store ', "The store that was requested wasn't found."]
		]
		,[
			'Magento\GraphQLCache\Controller\Plugin\GraphQL'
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
			'Magento\StoreGraphQL\Controller\HttpHeaderProcessor\StoreProcessor'
			,'processHeaderValue'
			,["The store that was requested wasn't found."]
		]
	];
}
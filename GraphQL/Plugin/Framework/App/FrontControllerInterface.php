<?php
# 2026-12-30 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\GraphQL\Plugin\Framework\App;
use Closure as F;
use Df\GraphQL\EnvelopeValidator;
use Df\GraphQL\Log\Handler as GraphQLH;
use Magento\Framework\App\FrontControllerInterface as Sb;
use Magento\Framework\App\Request\Http as HttpReq;
use Magento\Framework\App\RequestInterface as IReq;
use Magento\Framework\App\Response\Http as HttpRes;
use Magento\Framework\App\ResponseInterface as IRes;
use Magento\Framework\App\State;
use Magento\GraphQl\Helper\Query\Logger\LogData;
use Magento\GraphQl\Model\Query\Logger\LoggerPool;
use Psr\Log\LoggerInterface as IL;
/**
 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
 * https://github.com/mage2pro/core/issues/512
 */
final class FrontControllerInterface {
	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::_assertPass()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::_assertReject()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t08()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t09()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t10()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t11()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t12()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t13()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t14()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t15()
	 */
	function __construct(HttpRes $res, State $state, IL $logger, ?EnvelopeValidator $validator = null) {
		$this->_res = $res;
		$this->_state = $state;
		$this->_logger = $logger;
		$this->_validator = $validator ?: new EnvelopeValidator;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/519
	 * @see Sb::dispatch()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::_assertPass()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::_assertReject()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t08()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t09()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t10()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t11()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t12()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t13()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t14()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t15()
	 */
	function aroundDispatch(Sb $sb, F $f, IReq $req):IRes {
		if (!($req instanceof HttpReq && ($err = $this->_validator->validate($req)))) {
			$r = $f($req); /** @var IRes $r */
		}
		else {
			$r = $this->reject($req, (string)$err[1], (int)$err[0]);
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::reject()
	 * @return string[]
	 */
	private function extractProbeInputs(HttpReq $req, string $body):array {
		$r = []; /** @var string[] $r */
		if ('' !== $body) {
			$r[] = substr($body, 0, 65536);
		}
		foreach (array_slice($req->getParams(), 0, 32) as $v) {
			if (is_string($v) && '' !== $v) {
				$r[] = substr($v, 0, 4096);
			}
			elseif (is_array($v)) {
				# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
				# https://github.com/mage2pro/core/issues/519
				$r[] = substr(df_json_encode($v, 0, false), 0, 4096);
			}
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * 1) Error prevented: `setup:di:compile` missing-type errors on Magento 2.0–2.4.2 (where `Magento_GraphQl`
	 *    or `LogData`/`LoggerPool` may not exist) and uncaught `\Error` from Magento 2.4-develop
	 *    `LogData::gatherResponseInformation()` (`X-Magento-Cache_Id` typo) or third-party `LoggerPool` failures.
	 * 2) Uses native `class_exists(LogData::class)` + `class_exists(LoggerPool::class)` (not `df_class_exists()`,
	 *    which calls `ObjectManager::getInstance()`) with `df_o()` inside `df_try()`.
	 * @used-by self::reject()
	 */
	private function notifyTelemetry(HttpReq $req):void {df_try(function() use($req):void {
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		if (null !== self::$TELEMETRY) {
			[$logData, $pool] = self::$TELEMETRY;
		}
		elseif (class_exists(LogData::class) && class_exists(LoggerPool::class)) {
			$logData = df_o(LogData::class);
			$pool = df_o(LoggerPool::class);
		}
		else {
			[$logData, $pool] = [null, null];
		}
		if (null !== $logData && null !== $pool) {
			$data = $logData->getLogData($req, [], null, $this->_res);
			$pool->execute(is_array($data) ? $data : []);
		}
	});}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::aroundDispatch()
	 */
	private function reject(HttpReq $req, string $err, int $code = 400):IRes {
		$body = (string)$req->getContent(); /** @var string $body */
		$len = '' !== $body ? strlen($body) : (int)$req->getHeader('Content-Length'); /** @var int $len */
		GraphQLH::recordRejection($this->_logger, $this->_state->getMode(), [
			'code' => $code
			,'ct' => (string)$req->getHeader('Content-Type')
			,'len' => $len
			,'method' => $req->isPost() ? 'POST' : ($req->isGet() ? 'GET' : '')
			,'msg' => $err
			,'src' => 'front'
		], $this->extractProbeInputs($req, $body));
		$this->_res->setHttpResponseCode($code);
		$this->_res->setHeader('Content-Type', 'application/json', true);
		$this->_res->setNoCacheHeaders();
		# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
		# https://github.com/mage2pro/core/issues/519
		$this->_res->setBody(df_json_encode(['errors' => [['message' => $err]]], 0, false));
		$this->notifyTelemetry($req);
		return $this->_res;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/519
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::_withNullSinks()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t10()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t13()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t14()
	 * @used-by \Df\GraphQL\Test\Plugin\Framework\App\FrontControllerInterface::t15()
	 * @param object|null $logData
	 * @param object|null $pool
	 * @return mixed
	 */
	static function withTelemetry($logData, $pool, F $fn) {
		$prev = self::$TELEMETRY; /** @var array|null $prev */
		self::$TELEMETRY = [$logData, $pool];
		try {return $fn();}
		finally {self::$TELEMETRY = $prev;}
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::__construct()
	 * @used-by self::reject()
	 * @var IL
	 */
	private $_logger;

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::__construct()
	 * @used-by self::reject()
	 * @var HttpRes
	 */
	private $_res;

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::__construct()
	 * @used-by self::reject()
	 * @var State
	 */
	private $_state;

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::__construct()
	 * @used-by self::aroundDispatch()
	 * @var EnvelopeValidator
	 */
	private $_validator;

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/519
	 * @used-by self::notifyTelemetry()
	 * @used-by self::withTelemetry()
	 * @var array|null
	 */
	private static $TELEMETRY;
}
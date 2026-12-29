<?php
# 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Framework\Plugin\App;
use Df\Framework\Log\Handler\GraphQL as GraphQLH;
use Magento\Framework\App\FrontControllerInterface as Sb;
use Magento\Framework\App\Request\Http as HttpReq;
use Magento\Framework\App\RequestInterface as IReq;
use Magento\Framework\App\Response\Http as HttpRes;
use Magento\Framework\App\ResponseInterface as IRes;
use Magento\Framework\App\State;
use Psr\Log\LoggerInterface as IL;
use stdClass as SC;
/**
 * 2026-12-27
 * "Handle client-safe GraphQL 4xx errors without production log storms":
 * https://github.com/mage2pro/core/issues/492
 * @used-by Framework/etc/graphql/di.xml
 */
final class FrontControllerInterface {
	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::_assertPass()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::_assertReject()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t08()
	 * @used-by Framework/etc/graphql/di.xml
	 */
	function __construct(HttpRes $res, State $state, IL $logger) {
		$this->_res = $res;
		$this->_state = $state;
		$this->_logger = $logger;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @see \Magento\Framework\App\FrontControllerInterface::dispatch()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::_assertPass()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::_assertReject()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t08()
	 * @used-by Framework/etc/graphql/di.xml
	 */
	function aroundDispatch(Sb $sb, \Closure $f, IReq $req):IRes {
		# 2026-12-29
		# "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
		# https://github.com/mage2pro/core/issues/501
		$err = $req instanceof HttpReq ? $this->validate($req) : ''; /** @var string $err */
		return '' === $err ? $f($req) : $this->reject($err);
	}

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @used-by self::aroundDispatch()
	 */
	private function reject(string $err):IRes {
		if (!GraphQLH::isProduction($this->_state->getMode()) || GraphQLH::isForceLog()) {
			$this->_logger->error($err);
		}
		$this->_res->setHttpResponseCode(400);
		$this->_res->setHeader('Content-Type', 'application/json', true);
		$this->_res->setNoCacheHeaders();
		$this->_res->setBody((string)json_encode(['errors' => [['message' => $err]]]));
		return $this->_res;
	}

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @used-by self::aroundDispatch()
	 */
	private function validate(HttpReq $req):string {
		if ($req->isPost()) {
			$r = $this->validatePost($req); /** @var string $r */
		}
		elseif ($req->isGet()) {
			$r = $this->validateGet($req);
		}
		else {
			$r = '';
		}
		return $r;
	}

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @used-by self::validate()
	 */
	private function validateGet(HttpReq $req):string {
		$p = $req->getParams(); /** @var array(string => mixed) $p */
		$r = ''; /** @var string $r */
		if (self::isInvalidStringField($p, 'query')) {
			$r = self::ERR_QUERY;
		}
		elseif (self::isInvalidStringField($p, 'operationName')) {
			$r = self::ERR_OP;
		}
		elseif (array_key_exists('variables', $p)) {
			$r = self::validateGetVariables($p['variables']);
		}
		return $r;
	}

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * 2026-12-29
	 * "Place non-static methods before static methods across all mage2pro/core classes":
	 * https://github.com/mage2pro/core/issues/505
	 * @used-by self::validate()
	 */
	private function validatePost(HttpReq $req):string {
		$r = ''; /** @var string $r */
		$body = (string)$req->getContent(); /** @var string $body */
		$ct = (string)$req->getHeader('Content-Type'); /** @var string $ct */
		if (self::MAX_BODY_BYTES >= strlen($body) && false === stripos($ct, 'multipart/form-data')) {
			$trim = ltrim($body, " \t\r\n"); /** @var string $trim */
			if ('' === $trim || '{' !== $trim[0]) {
				$r = self::ERR_JSON;
			}
			else {
				$data = json_decode($trim, false);
				$r = JSON_ERROR_NONE !== json_last_error() || !$data instanceof SC
					? self::ERR_JSON
					: self::validateFields($data)
				;
			}
		}
		return $r;
	}

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * 2026-12-29
	 * "Place non-static methods before static methods across all mage2pro/core classes":
	 * https://github.com/mage2pro/core/issues/505
	 * @used-by self::validateGet()
	 * @param array(string => mixed) $d
	 */
	private static function isInvalidStringField(array $d, string $k):bool {return
		array_key_exists($k, $d) && null !== $d[$k] && !is_string($d[$k])
	;}

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @used-by self::validatePost()
	 */
	private static function validateFields(SC $d):string {
		$r = ''; /** @var string $r */
		if (property_exists($d, 'query') && null !== $d->query && !is_string($d->query)) {
			$r = self::ERR_QUERY;
		}
		elseif (property_exists($d, 'variables') && null !== $d->variables && !$d->variables instanceof SC) {
			$r = self::ERR_VARS;
		}
		elseif (property_exists($d, 'operationName') && null !== $d->operationName && !is_string($d->operationName)) {
			$r = self::ERR_OP;
		}
		return $r;
	}

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @used-by self::validateGet()
	 * @param mixed $raw
	 */
	private static function validateGetVariables($raw):string {
		$r = ''; /** @var string $r */
		if (null !== $raw) {
			if (!is_string($raw)) {
				$r = self::ERR_VARS;
			}
			elseif (self::MAX_BODY_BYTES >= strlen($raw)) {
				$r = self::validateJsonVars($raw);
			}
		}
		return $r;
	}

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @used-by self::validateGetVariables()
	 */
	private static function validateJsonVars(string $raw):string {
		$trim = ltrim($raw, " \t\r\n"); /** @var string $trim */
		if ('' === $trim) {
			$r = self::ERR_JSON; /** @var string $r */
		}
		else {
			$v = json_decode($trim, false);
			$r = JSON_ERROR_NONE !== json_last_error()
				? self::ERR_JSON
				: (null !== $v && !$v instanceof SC ? self::ERR_VARS : '')
			;
		}
		return $r;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::__construct()
	 * @used-by self::reject()
	 * @var IL
	 */
	private $_logger;

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::__construct()
	 * @used-by self::reject()
	 * @var HttpRes
	 */
	private $_res;

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::__construct()
	 * @used-by self::reject()
	 * @var State
	 */
	private $_state;

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @used-by self::validateJsonVars()
	 * @used-by self::validatePost()
	 */
	private const ERR_JSON = 'Invalid JSON in GraphQL request.';

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @used-by self::validateFields()
	 * @used-by self::validateGet()
	 */
	private const ERR_OP = 'GraphQL "operationName" must be a string.';

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @used-by self::validateFields()
	 * @used-by self::validateGet()
	 */
	private const ERR_QUERY = 'GraphQL "query" must be a string.';

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @used-by self::validateFields()
	 * @used-by self::validateGetVariables()
	 * @used-by self::validateJsonVars()
	 */
	private const ERR_VARS = 'GraphQL "variables" must be a JSON object.';

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * @used-by self::validateGetVariables()
	 * @used-by self::validatePost()
	 */
	private const MAX_BODY_BYTES = 1048576;
}
<?php
# 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Framework\Plugin\App;
# 2026-12-29
# "Extract GraphQL EnvelopeValidator with DeploymentConfig limit":
# https://github.com/mage2pro/core/issues/507
use Df\Framework\GraphQL\EnvelopeValidator;
use Df\Framework\Log\Handler\GraphQL as GraphQLH;
use Magento\Framework\App\FrontControllerInterface as Sb;
use Magento\Framework\App\Request\Http as HttpReq;
use Magento\Framework\App\RequestInterface as IReq;
use Magento\Framework\App\Response\Http as HttpRes;
use Magento\Framework\App\ResponseInterface as IRes;
use Magento\Framework\App\State;
use Psr\Log\LoggerInterface as IL;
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
	 * 2026-12-29
	 * "Extract GraphQL EnvelopeValidator with DeploymentConfig limit":
	 * https://github.com/mage2pro/core/issues/507
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::_assertPass()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::_assertReject()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t08()
	 * @used-by Framework/etc/graphql/di.xml
	 */
	function __construct(HttpRes $res, State $state, IL $logger, ?EnvelopeValidator $validator = null) {
		$this->_res = $res;
		$this->_state = $state;
		$this->_logger = $logger;
		$this->_validator = $validator ?: new EnvelopeValidator;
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
		# 2026-12-29
		# "Extract GraphQL EnvelopeValidator with DeploymentConfig limit":
		# https://github.com/mage2pro/core/issues/507
		$err = $req instanceof HttpReq ? $this->_validator->validate($req) : []; /** @var array(int|string) $err */
		return !$err ? $f($req) : $this->reject((string)$err[1], (int)$err[0]);
	}

	/**
	 * 2026-12-29
	 * "Validate GraphQL-over-HTTP JSON envelope pre-dispatch in Df\Framework\Plugin\App\FrontControllerInterface":
	 * https://github.com/mage2pro/core/issues/501
	 * 2026-12-29
	 * "Extract GraphQL EnvelopeValidator with DeploymentConfig limit":
	 * https://github.com/mage2pro/core/issues/507
	 * @used-by self::aroundDispatch()
	 */
	private function reject(string $err, int $code = 400):IRes {
		if (!GraphQLH::isProduction($this->_state->getMode()) || GraphQLH::isForceLog()) {
			$this->_logger->error($err);
		}
		$this->_res->setHttpResponseCode($code);
		$this->_res->setHeader('Content-Type', 'application/json', true);
		$this->_res->setNoCacheHeaders();
		$this->_res->setBody((string)json_encode(['errors' => [['message' => $err]]]));
		return $this->_res;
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
	 * "Extract GraphQL EnvelopeValidator with DeploymentConfig limit":
	 * https://github.com/mage2pro/core/issues/507
	 * @used-by self::__construct()
	 * @used-by self::aroundDispatch()
	 * @var EnvelopeValidator
	 */
	private $_validator;
}
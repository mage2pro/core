<?php
# 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Framework\Plugin\App;
use Df\Framework\Log\Handler\GraphQl as GraphQlH;
use InvalidArgumentException as IAE;
use Magento\Framework\App\FrontControllerInterface as Sb;
use Magento\Framework\App\Request\Http as HttpReq;
use Magento\Framework\App\RequestInterface as IReq;
use Magento\Framework\App\Response\Http as HttpRes;
use Magento\Framework\App\ResponseInterface as IRes;
use Magento\Framework\App\State;
use Psr\Log\LoggerInterface as IL;
use Throwable as Th;
use TypeError as TE;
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
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t01()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t02()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t03()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t04()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t05()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t06()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t07()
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
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t01()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t02()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t03()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t04()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t05()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t06()
	 * @used-by \Df\Framework\Test\Plugin\App\FrontControllerInterface::t07()
	 * @used-by Framework/etc/graphql/di.xml
	 */
	function aroundDispatch(Sb $sb, \Closure $f, IReq $req):IRes {
		try {$r = $f($req);}
		catch (IAE|TE $e) {$r = $this->handle($e, $req);}
		return $r;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::collectParamStrings()
	 * @used-by self::inputs()
	 * @param array(string|int => mixed) $params
	 * @return string[]
	 */
	private function collectParamStrings(array $params, int $depth = 0):array {
		$r = []; /** @var string[] $r */
		if (4 > $depth) {
			foreach ($params as $v) {
				if (64 <= count($r)) {
					break;
				}
				if (is_string($v) && '' !== $v) {
					$r[] = $v;
				}
				elseif (is_array($v)) {
					$r = array_merge($r, $this->collectParamStrings($v, $depth + 1));
				}
			}
		}
		return $r;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::aroundDispatch()
	 */
	private function handle(Th $e, IReq $req):IRes {
		if (!$this->isGetDataError($e)) {
			throw $e;
		}
		if (
			!GraphQlH::isProduction($this->_state->getMode())
			|| GraphQlH::isForceLog()
			|| GraphQlH::hasExploitPayload($this->inputs($e, $req))
		) {
			$this->_logger->error($e);
		}
		$this->_res->setHttpResponseCode(400);
		$this->_res->setHeader('Content-Type', 'application/json', true);
		$this->_res->setNoCacheHeaders();
		$this->_res->setBody((string)json_encode(['errors' => [['message' => 'Invalid JSON in GraphQL request.']]]));
		return $this->_res;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::handle()
	 * @return string[]
	 */
	private function inputs(Th $e, IReq $req):array {
		$body = $req instanceof HttpReq ? (string)$req->getContent() : ''; /** @var string $body */
		$params = $req instanceof HttpReq ? $this->collectParamStrings($req->getParams()) : []; /** @var string[] $params */
		return array_merge([$e->getMessage(), $body], $params, GraphQlH::collectServerInputs());
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::handle()
	 */
	private function isGetDataError(Th $e):bool {return
		df_bt_has(self::CTRL, self::METHOD, $e)
		|| ($e instanceof TE && false !== strpos($e->getMessage(), self::CTRL . '::' . self::METHOD . '('))
	;}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::__construct()
	 * @used-by self::handle()
	 * @var IL
	 */
	private $_logger;

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::__construct()
	 * @used-by self::handle()
	 * @var HttpRes
	 */
	private $_res;

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::__construct()
	 * @used-by self::handle()
	 * @var State
	 */
	private $_state;

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::isGetDataError()
	 */
	private const CTRL = 'Magento\GraphQl\Controller\GraphQl';

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::isGetDataError()
	 */
	private const METHOD = 'getDataFromRequest';
}
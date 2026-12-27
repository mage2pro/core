<?php
# 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Framework\Test\Plugin\App;
use Df\Core\TestCase as _P;
use Df\Framework\Plugin\App\FrontControllerInterface as Plugin;
use InvalidArgumentException as IAE;
use Magento\Framework\App\AreaInterface;
use Magento\Framework\App\AreaList;
use Magento\Framework\App\FrontControllerInterface as IFront;
use Magento\Framework\App\Request\Http as HttpReq;
use Magento\Framework\App\RequestInterface as IReq;
use Magento\Framework\App\Response\Http as HttpRes;
use Magento\Framework\App\State;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\GraphQl\Exception\ExceptionFormatter;
use Magento\Framework\GraphQl\Query\Fields as QueryFields;
use Magento\Framework\GraphQl\Query\QueryParser;
use Magento\Framework\GraphQl\Query\QueryProcessor;
use Magento\Framework\GraphQl\Query\Resolver\ContextInterface;
use Magento\Framework\GraphQl\Schema\SchemaGeneratorInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Webapi\Response as WebapiRes;
use Magento\GraphQl\Controller\GraphQl as GraphQlCtrl;
use Magento\GraphQl\Controller\HttpRequestProcessor;
use Magento\GraphQl\Helper\Query\Logger\LogData;
use Magento\GraphQl\Model\Query\ContextFactoryInterface;
use Magento\GraphQl\Model\Query\Logger\LoggerPool;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\LoggerInterface as IL;
use TypeError as TE;
/**
 * 2026-12-27
 * "Handle client-safe GraphQL 4xx errors without production log storms":
 * https://github.com/mage2pro/core/issues/492
 */
final class FrontControllerInterface extends _P {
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
	 * @test
	 */
	function t01():void {
		$ctrl = $this->createMock(IFront::class); /** @var IFront&MockObject $ctrl */
		$expected = $this->createMock(HttpRes::class); /** @var HttpRes&MockObject $expected */
		$res = $this->createMock(HttpRes::class); /** @var HttpRes&MockObject $res */
		$res->expects(self::never())->method('setHttpResponseCode');
		$logger = $this->createMock(IL::class); /** @var IL&MockObject $logger */
		$logger->expects(self::never())->method('error');
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$req = $this->_makeReq('{"query":"{__typename}"}'); /** @var HttpReq&MockObject $req */
		$actual = $plugin->aroundDispatch($ctrl, function() use($expected):HttpRes {return $expected;}, $req); /** @var HttpRes $actual */
		self::assertSame($expected, $actual);
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @test
	 */
	function t02():void {
		$ctrl = $this->_makeCtrl(); /** @var GraphQlCtrl $ctrl */
		$res = $this->_makeExpect400Res(); /** @var HttpRes&MockObject $res */
		$logger = $this->createMock(IL::class); /** @var IL&MockObject $logger */
		$logger->expects(self::never())->method('error');
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$req = $this->_makeReq('{broken'); /** @var HttpReq&MockObject $req */
		$actual = $plugin->aroundDispatch($ctrl, function(IReq $r) use($ctrl) {return $ctrl->dispatch($r);}, $req); /** @var HttpRes $actual */
		self::assertSame($res, $actual);
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @test
	 */
	function t03():void {
		$ctrl = $this->_makeCtrl(); /** @var GraphQlCtrl $ctrl */
		$res = $this->_makeExpect400Res(); /** @var HttpRes&MockObject $res */
		$logger = $this->createMock(IL::class); /** @var IL&MockObject $logger */
		$logger->expects(self::once())->method('error');
		$plugin = new Plugin($res, $this->_makeState(State::MODE_DEVELOPER), $logger); /** @var Plugin $plugin */
		$req = $this->_makeReq('"scalar"'); /** @var HttpReq&MockObject $req */
		$actual = $plugin->aroundDispatch($ctrl, function(IReq $r) use($ctrl) {return $ctrl->dispatch($r);}, $req); /** @var HttpRes $actual */
		self::assertSame($res, $actual);
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @test
	 */
	function t04():void {
		$ctrl = $this->_makeCtrl(); /** @var GraphQlCtrl $ctrl */
		$res = $this->_makeExpect400Res(); /** @var HttpRes&MockObject $res */
		$logger = $this->createMock(IL::class); /** @var IL&MockObject $logger */
		$logger->expects(self::once())->method('error');
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$req = $this->_makeReq('{"broken":"\\u007b\\u007bvar this.getTemplateFilter()\\u007d\\u007d"'); /** @var HttpReq&MockObject $req */
		$actual = $plugin->aroundDispatch($ctrl, function(IReq $r) use($ctrl) {return $ctrl->dispatch($r);}, $req); /** @var HttpRes $actual */
		self::assertSame($res, $actual);
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @test
	 */
	function t05():void {
		$ctrl = $this->createMock(IFront::class); /** @var IFront&MockObject $ctrl */
		$res = $this->createMock(HttpRes::class); /** @var HttpRes&MockObject $res */
		$logger = $this->createMock(IL::class); /** @var IL&MockObject $logger */
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$req = $this->_makeReq('{}'); /** @var HttpReq&MockObject $req */
		$caught = false; /** @var bool $caught */
		try {$plugin->aroundDispatch($ctrl, function():void {throw new IAE('Other failure');}, $req);}
		catch (IAE $e) {$caught = 'Other failure' === $e->getMessage();}
		self::assertTrue($caught);
		$caughtTe = false; /** @var bool $caughtTe */
		try {$plugin->aroundDispatch($ctrl, function():void {throw new TE('Other type error');}, $req);}
		catch (TE $e) {$caughtTe = 'Other type error' === $e->getMessage();}
		self::assertTrue($caughtTe);
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @test
	 */
	function t06():void {
		$ctrl = $this->_makeCtrl(); /** @var GraphQlCtrl $ctrl */
		$res = $this->_makeExpect400Res(); /** @var HttpRes&MockObject $res */
		$logger = $this->createMock(IL::class); /** @var IL&MockObject $logger */
		$logger->expects(self::never())->method('error');
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$req = $this->_makeGetReq(['query' => '{__typename}', 'variables' => '{broken']); /** @var HttpReq&MockObject $req */
		$actual = $plugin->aroundDispatch($ctrl, function(IReq $r) use($ctrl) {return $ctrl->dispatch($r);}, $req); /** @var HttpRes $actual */
		self::assertSame($res, $actual);
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @test
	 */
	function t07():void {
		$ctrl = $this->_makeCtrl(); /** @var GraphQlCtrl $ctrl */
		$res = $this->_makeExpect400Res(); /** @var HttpRes&MockObject $res */
		$logger = $this->createMock(IL::class); /** @var IL&MockObject $logger */
		$logger->expects(self::once())->method('error');
		$plugin = new Plugin($res, $this->_makeState(State::MODE_PRODUCTION), $logger); /** @var Plugin $plugin */
		$req = $this->_makeGetReq(['query' => '{__typename}', 'variables' => '{"x":"\\u007b\\u007bvar this.getTemplateFilter()\\u007d\\u007d"']); /** @var HttpReq&MockObject $req */
		$actual = $plugin->aroundDispatch($ctrl, function(IReq $r) use($ctrl) {return $ctrl->dispatch($r);}, $req); /** @var HttpRes $actual */
		self::assertSame($res, $actual);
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
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::t02()
	 * @used-by self::t03()
	 * @used-by self::t04()
	 * @used-by self::t06()
	 * @used-by self::t07()
	 */
	private function _makeCtrl():GraphQlCtrl {
		$area = $this->createMock(AreaInterface::class); /** @var AreaInterface&MockObject $area */
		$areaList = $this->createMock(AreaList::class); /** @var AreaList&MockObject $areaList */
		$areaList->method('getArea')->willReturn($area);
		return new GraphQlCtrl(
			$this->createMock(WebapiRes::class)
			,$this->createMock(SchemaGeneratorInterface::class)
			,new Json()
			,$this->createMock(QueryProcessor::class)
			,$this->createMock(ExceptionFormatter::class)
			,$this->createMock(ContextInterface::class)
			,$this->createMock(HttpRequestProcessor::class)
			,$this->createMock(QueryFields::class)
			,$this->createMock(JsonFactory::class)
			,$this->createMock(HttpRes::class)
			,$this->createMock(ContextFactoryInterface::class)
			,$this->createMock(LogData::class)
			,$this->createMock(LoggerPool::class)
			,$areaList
			,$this->createMock(QueryParser::class)
		);
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::t02()
	 * @used-by self::t03()
	 * @used-by self::t04()
	 * @used-by self::t06()
	 * @used-by self::t07()
	 * @return HttpRes&MockObject
	 */
	private function _makeExpect400Res():HttpRes {
		$res = $this->createMock(HttpRes::class); /** @var HttpRes&MockObject $res */
		$res->expects(self::once())->method('setHttpResponseCode')->with(400);
		$res->expects(self::once())->method('setHeader')->with('Content-Type', 'application/json', true);
		$res->expects(self::once())->method('setNoCacheHeaders');
		$res->expects(self::once())->method('setBody')->with('{"errors":[{"message":"Invalid JSON in GraphQL request."}]}');
		return $res;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::t06()
	 * @used-by self::t07()
	 * @param array(string => mixed) $params
	 * @return HttpReq&MockObject
	 */
	private function _makeGetReq(array $params):HttpReq {
		$req = $this->createMock(HttpReq::class); /** @var HttpReq&MockObject $req */
		$req->method('isPost')->willReturn(false);
		$req->method('isGet')->willReturn(true);
		$req->method('getContent')->willReturn('');
		$req->method('getParams')->willReturn($params);
		return $req;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::t01()
	 * @used-by self::t02()
	 * @used-by self::t03()
	 * @used-by self::t04()
	 * @used-by self::t05()
	 * @return HttpReq&MockObject
	 */
	private function _makeReq(string $body):HttpReq {
		$req = $this->createMock(HttpReq::class); /** @var HttpReq&MockObject $req */
		$req->method('isPost')->willReturn(true);
		$req->method('getContent')->willReturn($body);
		$req->method('getParams')->willReturn([]);
		return $req;
	}

	/**
	 * 2026-12-27
	 * "Handle client-safe GraphQL 4xx errors without production log storms":
	 * https://github.com/mage2pro/core/issues/492
	 * @used-by self::t01()
	 * @used-by self::t02()
	 * @used-by self::t03()
	 * @used-by self::t04()
	 * @used-by self::t05()
	 * @used-by self::t06()
	 * @used-by self::t07()
	 * @return State&MockObject
	 */
	private function _makeState(string $mode):State {
		$st = $this->createMock(State::class); /** @var State&MockObject $st */
		$st->method('getMode')->willReturn($mode);
		return $st;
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
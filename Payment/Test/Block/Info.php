<?php
# 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Payment\Test\Block;
use Closure as Cl;
use Df\Core\TestCase as _P;
use Df\Payment\Block\Info as B;
use Df\Payment\Method as M;
use Magento\Framework\App\Area;
use Magento\Framework\App\ObjectManager as OM;
use Magento\Framework\App\Request\Http as RequestHttp;
use Magento\Framework\App\RequestInterface as IRequest;
use Magento\Framework\App\State;
use Magento\Framework\ObjectManagerInterface as IOM;
use Magento\Framework\View\Element\Context;
use Magento\Payment\Model\InfoInterface as II;
use Magento\Payment\Model\MethodInterface as IM;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\Stub;
/**
 * 2026-12-27
 * "Fix TypeError in Df\Payment\Block\Info::m() on checkout success for non-Df payment methods":
 * https://github.com/mage2pro/core/issues/489
 * 2026-12-28
 * "Document Df\Payment\Block\Info::m() MethodInterface return contract":
 * https://github.com/mage2pro/core/issues/496
 * 2026-12-29
 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
 * https://github.com/mage2pro/core/issues/502
 */
final class Info extends _P {
	/**
	 * 2026-12-28
	 * "Document Df\Payment\Block\Info::m() MethodInterface return contract":
	 * https://github.com/mage2pro/core/issues/496
	 * @test
	 */
	#[Test]
	function t00():void {self::assertTrue(class_exists(B::class));}
	/**
	 * 2026-12-27
	 * "Fix TypeError in Df\Payment\Block\Info::m() on checkout success for non-Df payment methods":
	 * https://github.com/mage2pro/core/issues/489
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @test
	 */
	#[Test]
	function t01():void {
		$m = self::createStub(M::class); /** @var M&Stub $m */
		$k = $this->blockWithMethod($m)->getCacheKeyInfo();
		self::assertCount(5, $k);
		self::assertSame(df_cts($m), $k[1]);
	}
	/**
	 * 2026-12-27
	 * "Fix TypeError in Df\Payment\Block\Info::m() on checkout success for non-Df payment methods":
	 * https://github.com/mage2pro/core/issues/489
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @test
	 */
	#[Test]
	function t02():void {
		$m = self::createStub(M::class); /** @var M&Stub $m */
		self::assertSame($m, $this->blockWithMethod($m)->getMethod());
	}
	/**
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @test
	 */
	#[Test]
	function t03():void {
		$im = self::createStub(IM::class); /** @var IM&Stub $im */
		$this->expectException(\TypeError::class);
		$this->blockWithMethod($im)->getMethod();
	}
	/**
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @test
	 */
	#[Test]
	function t04():void {
		$m = self::createStub(M::class); /** @var M&Stub $m */
		$b = $this->blockWithMethod($m);
		$msg = Cl::bind(function(B $b):string {return $b->msgCheckoutSuccess();}, null, B::class)($b);
		self::assertSame('', $msg);
	}
	/**
	 * 2026-12-28
	 * "Document Df\Payment\Block\Info::m() MethodInterface return contract":
	 * https://github.com/mage2pro/core/issues/496
	 * @override
	 * @see _P::setUp()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function setUp():void {
		$this->_prevOm = self::readOm();
		$st = self::createStub(State::class); /** @var State&Stub $st */
		$st->method('getAreaCode')->willReturn(Area::AREA_FRONTEND);
		$req = self::createStub(RequestHttp::class); /** @var RequestHttp&Stub $req */
		$req->method('isXmlHttpRequest')->willReturn(false);
		$om = self::createStub(IOM::class); /** @var IOM&Stub $om */
		$om->method('get')->willReturnMap([[State::class, $st], [IRequest::class, $req]]);
		OM::setInstance($om);
		df_ram()->reset();
	}
	/**
	 * 2026-12-28
	 * "Document Df\Payment\Block\Info::m() MethodInterface return contract":
	 * https://github.com/mage2pro/core/issues/496
	 * @override
	 * @see \PHPUnit\Framework\TestCase::tearDown()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function tearDown():void {
		df_ram()->reset();
		if (null !== $this->_prevOm) {
			OM::setInstance($this->_prevOm);
		}
		else {
			self::clearOm();
		}
	}
	/**
	 * 2026-12-27
	 * "Fix TypeError in Df\Payment\Block\Info::m() on checkout success for non-Df payment methods":
	 * https://github.com/mage2pro/core/issues/489
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @used-by self::t01()
	 * @used-by self::t02()
	 * @used-by self::t03()
	 * @used-by self::t04()
	 */
	private function blockWithMethod(IM $im):B {
		$ii = self::createStub(II::class); /** @var II&Stub $ii */
		$ii->method('getMethodInstance')->willReturn($im);
		$ii->method('getAdditionalInformation')->willReturn([]);
		$r = new class(self::createStub(Context::class)) extends B {};
		$r->setInfo($ii);
		return $r;
	}
	/**
	 * 2026-12-28
	 * "Document Df\Payment\Block\Info::m() MethodInterface return contract":
	 * https://github.com/mage2pro/core/issues/496
	 * @used-by self::tearDown()
	 */
	private static function clearOm():void {Cl::bind(function():void {OM::$_instance = null;}, null, OM::class)();}
	/**
	 * 2026-12-28
	 * "Document Df\Payment\Block\Info::m() MethodInterface return contract":
	 * https://github.com/mage2pro/core/issues/496
	 * @used-by self::setUp()
	 * @return IOM|null
	 */
	private static function readOm() {return Cl::bind(function() {return OM::$_instance;}, null, OM::class)();}
	/**
	 * 2026-12-28
	 * "Document Df\Payment\Block\Info::m() MethodInterface return contract":
	 * https://github.com/mage2pro/core/issues/496
	 * @used-by self::setUp()
	 * @used-by self::tearDown()
	 * @var IOM|null
	 */
	private $_prevOm;
	/**
	 * 2026-12-28
	 * "Document Df\Payment\Block\Info::m() MethodInterface return contract":
	 * https://github.com/mage2pro/core/issues/496
	 * @override
	 * @see \PHPUnit\Framework\TestCase::setUpBeforeClass()
	 * @used-by \PHPUnit\Framework\TestCase::run()
	 */
	static function setUpBeforeClass():void {
		class_exists(B::class);
		class_exists(Context::class);
		class_exists(M::class);
		class_exists(OM::class);
		class_exists(RequestHttp::class);
		class_exists(State::class);
		interface_exists(II::class);
		interface_exists(IM::class);
		interface_exists(IOM::class);
		interface_exists(IRequest::class);
	}
}
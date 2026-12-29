<?php
# 2026-12-29 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Payment\Test\Block;
use Closure as Cl;
use Df\Core\TestCase as _P;
use Df\Payment\Block\CheckoutSuccess as CS;
use Df\Payment\Block\Info as B;
use Df\Payment\Method as M;
use Magento\Checkout\Model\Session;
use Magento\Framework\App\ObjectManager as OM;
use Magento\Framework\ObjectManagerInterface as IOM;
use Magento\Framework\View\Element\Context;
use Magento\Framework\View\LayoutInterface as ILayout;
use Magento\Payment\Model\MethodInterface as IM;
use Magento\Sales\Model\Order as O;
use Magento\Sales\Model\Order\Payment as OP;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use ReflectionClass as RC;
/**
 * 2026-12-29
 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
 * https://github.com/mage2pro/core/issues/502
 */
final class CheckoutSuccess extends _P {
	/**
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @test
	 */
	#[Test]
	function t00():void {
		$this->bindSession(null, self::createStub(ILayout::class));
		self::assertSame('', $this->render());
	}
	/**
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @test
	 */
	#[Test]
	function t01():void {
		$layout = $this->createMock(ILayout::class); /** @var ILayout&MockObject $layout */
		$layout->expects(self::never())->method('createBlock');
		$this->bindSession($this->orderWithMethod(self::createStub(IM::class)), $layout);
		self::assertSame('', $this->render());
	}
	/**
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @test
	 */
	#[Test]
	function t02():void {
		$m = self::createStub(M::class); /** @var M&Stub $m */
		$m->method('getInfoBlockType')->willReturn(B::class);
		$o = $this->orderWithMethod($m);
		$info = new class(self::createStub(Context::class)) extends B {
			function toHtml():string {return '<div class="df-checkout-success">OK</div>';}
		};
		$layout = $this->createMock(ILayout::class); /** @var ILayout&MockObject $layout */
		$layout->expects(self::once())->method('createBlock')->with(B::class, null, ['data' => []])->willReturn($info);
		$this->bindSession($o, $layout);
		self::assertSame('<div class="df-checkout-success">OK</div>', $this->render());
		self::assertSame($m, $info->getMethod());
	}
	/**
	 * 2026-12-29
	 * "Remove final modifier from Df\Payment\Block\CheckoutSuccess for Magento 2 DI Interceptor generation":
	 * https://github.com/mage2pro/core/issues/510
	 * @test
	 */
	#[Test]
	function t03():void {self::assertFalse((new RC(CS::class))->isFinal());}
	/**
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @override
	 * @see _P::setUp()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function setUp():void {
		$this->_prevOm = self::readOm();
		df_ram()->reset();
	}
	/**
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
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
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @used-by self::t00()
	 * @used-by self::t01()
	 * @used-by self::t02()
	 * @param O|null $o
	 */
	private function bindSession($o, ILayout $layout):void {
		$sess = new class($o) extends Session {
			function __construct($o) {$this->_o = $o;}
			function getLastRealOrder() {return $this->_o;}
			function getLastRealOrderId():?string {return null !== $this->_o ? '000000001' : null;}
			private $_o;
		};
		$om = self::createStub(IOM::class); /** @var IOM&Stub $om */
		$om->method('get')->willReturnMap([[Session::class, $sess], [ILayout::class, $layout]]);
		OM::setInstance($om);
	}
	/**
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @used-by self::t01()
	 * @used-by self::t02()
	 */
	private function orderWithMethod(IM $im):O {
		$p = self::createStub(OP::class); /** @var OP&Stub $p */
		$p->method('getMethodInstance')->willReturn($im);
		$o = self::createStub(O::class); /** @var O&Stub $o */
		$o->method('getPayment')->willReturn($p);
		return $o;
	}
	/**
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @used-by self::t00()
	 * @used-by self::t01()
	 * @used-by self::t02()
	 */
	private function render():string {
		$b = new CS(self::createStub(Context::class));
		return Cl::bind(function(CS $b):string {return $b->_toHtml();}, null, CS::class)($b);
	}
	/**
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @used-by self::tearDown()
	 */
	private static function clearOm():void {Cl::bind(function():void {OM::$_instance = null;}, null, OM::class)();}
	/**
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @used-by self::setUp()
	 * @return IOM|null
	 */
	private static function readOm() {return Cl::bind(function() {return OM::$_instance;}, null, OM::class)();}
	/**
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @used-by self::setUp()
	 * @used-by self::tearDown()
	 * @var IOM|null
	 */
	private $_prevOm;
	/**
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @override
	 * @see \PHPUnit\Framework\TestCase::setUpBeforeClass()
	 * @used-by \PHPUnit\Framework\TestCase::run()
	 */
	static function setUpBeforeClass():void {
		class_exists(B::class);
		class_exists(CS::class);
		class_exists(Context::class);
		class_exists(M::class);
		class_exists(O::class);
		class_exists(OM::class);
		class_exists(OP::class);
		class_exists(Session::class);
		interface_exists(ILayout::class);
		interface_exists(IM::class);
		interface_exists(IOM::class);
	}
}
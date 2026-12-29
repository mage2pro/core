<?php
# 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Payment\Test;
use Closure as Cl;
use Df\Core\TestCase as _P;
use Df\Payment\Method as M;
use Magento\Framework\App\Area; # 2026-12-29 https://github.com/mage2pro/core/issues/504
use Magento\Framework\App\ObjectManager as OM; # 2026-12-29 https://github.com/mage2pro/core/issues/504
use Magento\Framework\App\Request\Http as RequestHttp; # 2026-12-29 https://github.com/mage2pro/core/issues/504
use Magento\Framework\App\RequestInterface as IRequest; # 2026-12-29 https://github.com/mage2pro/core/issues/504
use Magento\Framework\App\State; # 2026-12-29 https://github.com/mage2pro/core/issues/504
use Magento\Framework\ObjectManagerInterface as IOM; # 2026-12-29 https://github.com/mage2pro/core/issues/504
use Magento\Payment\Model\InfoInterface as II;
use Magento\Quote\Model\Quote as Q;
use Magento\Quote\Model\Quote\Payment as QP;
use Magento\Sales\Model\Order as O;
use Magento\Sales\Model\Order\Payment as OP;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\Stub;
/**
 * 2026-12-27
 * "Guard null quote and order in Df\Payment\Method::setInfoInstance()":
 * https://github.com/mage2pro/core/issues/490
 * 2026-12-27
 * "Harden Df\Payment\Method::setInfoInstance() singleton store reset":
 * https://github.com/mage2pro/core/issues/494
 */
final class Method extends _P {
	/**
	 * 2026-12-28
	 * "Harden Df\Payment\Method::setInfoInstance() singleton store reset":
	 * https://github.com/mage2pro/core/issues/494
	 * @test
	 */
	#[Test]
	function t00():void {self::assertTrue(class_exists(M::class));}

	/**
	 * 2026-12-27
	 * "Guard null quote and order in Df\Payment\Method::setInfoInstance()":
	 * https://github.com/mage2pro/core/issues/490
	 * 2026-12-27
	 * "Harden Df\Payment\Method::setInfoInstance() singleton store reset":
	 * https://github.com/mage2pro/core/issues/494
	 * @test
	 */
	#[Test]
	function t01():void {
		$m = $this->newMethod();
		$o = self::createStub(O::class); /** @var O&Stub $o */
		$o->method('getStoreId')->willReturn(7);
		$op = self::createStub(OP::class); /** @var OP&Stub $op */
		$op->method('getOrder')->willReturn($o);
		$m->setInfoInstance($op);
		self::assertSame($op, $m->getInfoInstance());
		self::assertSame(7, $m->getStore());
	}

	/**
	 * 2026-12-27
	 * "Guard null quote and order in Df\Payment\Method::setInfoInstance()":
	 * https://github.com/mage2pro/core/issues/490
	 * 2026-12-27
	 * "Harden Df\Payment\Method::setInfoInstance() singleton store reset":
	 * https://github.com/mage2pro/core/issues/494
	 * @test
	 */
	#[Test]
	function t02():void {
		$m = $this->newMethod();
		$q = self::createStub(Q::class); /** @var Q&Stub $q */
		$q->method('getStoreId')->willReturn(3);
		$qp = self::createStub(QP::class); /** @var QP&Stub $qp */
		$qp->method('getQuote')->willReturn($q);
		$m->setInfoInstance($qp);
		self::assertSame($qp, $m->getInfoInstance());
		self::assertSame(3, $m->getStore());
	}

	/**
	 * 2026-12-27
	 * "Guard null quote and order in Df\Payment\Method::setInfoInstance()":
	 * https://github.com/mage2pro/core/issues/490
	 * 2026-12-27
	 * "Harden Df\Payment\Method::setInfoInstance() singleton store reset":
	 * https://github.com/mage2pro/core/issues/494
	 * @test
	 */
	#[Test]
	function t03():void {
		$m = $this->newMethod();
		$op = self::createStub(OP::class); /** @var OP&Stub $op */
		$op->method('getOrder')->willReturn(null);
		$m->setInfoInstance($op);
		self::assertSame($op, $m->getInfoInstance());
		self::assertNull($m->getStore());
	}

	/**
	 * 2026-12-27
	 * "Guard null quote and order in Df\Payment\Method::setInfoInstance()":
	 * https://github.com/mage2pro/core/issues/490
	 * 2026-12-27
	 * "Harden Df\Payment\Method::setInfoInstance() singleton store reset":
	 * https://github.com/mage2pro/core/issues/494
	 * @test
	 */
	#[Test]
	function t04():void {
		$m = $this->newMethod();
		$qp = self::createStub(QP::class); /** @var QP&Stub $qp */
		$qp->method('getQuote')->willReturn(null);
		$m->setInfoInstance($qp);
		self::assertSame($qp, $m->getInfoInstance());
		self::assertNull($m->getStore());
	}

	/**
	 * 2026-12-27
	 * "Harden Df\Payment\Method::setInfoInstance() singleton store reset":
	 * https://github.com/mage2pro/core/issues/494
	 * @test
	 */
	#[Test]
	function t05():void {
		$m = $this->newMethod();
		$o = self::createStub(O::class); /** @var O&Stub $o */
		$o->method('getStoreId')->willReturn(7);
		$op1 = self::createStub(OP::class); /** @var OP&Stub $op1 */
		$op1->method('getOrder')->willReturn($o);
		$m->setInfoInstance($op1);
		$op2 = self::createStub(OP::class); /** @var OP&Stub $op2 */
		$op2->method('getOrder')->willReturn(null);
		$m->setInfoInstance($op2);
		self::assertSame($op2, $m->getInfoInstance());
		self::assertNull($m->getStore());
	}

	/**
	 * 2026-12-27
	 * "Harden Df\Payment\Method::setInfoInstance() singleton store reset":
	 * https://github.com/mage2pro/core/issues/494
	 * @test
	 */
	#[Test]
	function t06():void {
		$m = $this->newMethod();
		$q = self::createStub(Q::class); /** @var Q&Stub $q */
		$q->method('getStoreId')->willReturn(3);
		$qp1 = self::createStub(QP::class); /** @var QP&Stub $qp1 */
		$qp1->method('getQuote')->willReturn($q);
		$m->setInfoInstance($qp1);
		$qp2 = self::createStub(QP::class); /** @var QP&Stub $qp2 */
		$qp2->method('getQuote')->willReturn(null);
		$m->setInfoInstance($qp2);
		self::assertSame($qp2, $m->getInfoInstance());
		self::assertNull($m->getStore());
	}

	/**
	 * 2026-12-27
	 * "Harden Df\Payment\Method::setInfoInstance() singleton store reset":
	 * https://github.com/mage2pro/core/issues/494
	 * @test
	 */
	#[Test]
	function t07():void {
		$m = $this->newMethod();
		$o1 = self::createStub(O::class); /** @var O&Stub $o1 */
		$o1->method('getStoreId')->willReturn(7);
		$op1 = self::createStub(OP::class); /** @var OP&Stub $op1 */
		$op1->method('getOrder')->willReturn($o1);
		$m->setInfoInstance($op1);
		$o2 = self::createStub(O::class); /** @var O&Stub $o2 */
		$o2->method('getStoreId')->willReturn(null);
		$op2 = self::createStub(OP::class); /** @var OP&Stub $op2 */
		$op2->method('getOrder')->willReturn($o2);
		$m->setInfoInstance($op2);
		self::assertNull($m->getStore());
		$m->setInfoInstance($op1);
		$ii = self::createStub(II::class); /** @var II&Stub $ii */
		$m->setInfoInstance($ii);
		self::assertSame($ii, $m->getInfoInstance());
		self::assertNull($m->getStore());
	}

	/**
	 * 2026-12-29
	 * "Scope Df\Payment\Method::getTitle() to bound info instance via hasInfoInstance()":
	 * https://github.com/mage2pro/core/issues/504
	 * @test
	 */
	#[Test]
	function t08():void {
		$m = $this->newMethod();
		$has = Cl::bind(function(M $m):bool {return $m->hasInfoInstance();}, null, M::class);
		self::assertFalse($has($m));
		$m->setInfoInstance(self::createStub(II::class));
		self::assertTrue($has($m));
	}

	/**
	 * 2026-12-29
	 * "Scope Df\Payment\Method::getTitle() to bound info instance via hasInfoInstance()":
	 * https://github.com/mage2pro/core/issues/504
	 * @test
	 */
	#[Test]
	function t09():void {
		$this->bindFrontendOm();
		$m = Cl::bind(function():M {return new class extends M {
			/**
			 * 2026-12-29 https://github.com/mage2pro/core/issues/504
			 * @override
			 * @see M::amountLimits()
			 * @used-by M::isAvailable()
			 */
			protected function amountLimits() {return null;}
			/**
			 * 2026-12-29 https://github.com/mage2pro/core/issues/504
			 * @override
			 * @see M::titleF()
			 * @used-by M::getTitle()
			 */
			protected function titleF():string {return $this->hasInfoInstance() ? 'Boleto' : 'Generic';}
		};}, null, M::class)();
		self::assertSame('Generic', $m->getTitle());
		$m->setInfoInstance(self::createStub(II::class));
		self::assertSame('Boleto', $m->getTitle());
	}

	/**
	 * 2026-12-27
	 * "Harden Df\Payment\Method::setInfoInstance() singleton store reset":
	 * https://github.com/mage2pro/core/issues/494
	 * @override
	 * @see _P::setUp()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function setUp():void {}

	/**
	 * 2026-12-29
	 * "Scope Df\Payment\Method::getTitle() to bound info instance via hasInfoInstance()":
	 * https://github.com/mage2pro/core/issues/504
	 * @override
	 * @see \PHPUnit\Framework\TestCase::tearDown()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function tearDown():void {
		if ($this->_omBound) {
			df_ram()->reset();
			if (null !== $this->_prevOm) {
				OM::setInstance($this->_prevOm);
			}
			else {
				Cl::bind(function():void {OM::$_instance = null;}, null, OM::class)();
			}
			$this->_omBound = false;
			$this->_prevOm = null;
		}
	}

	/**
	 * 2026-12-29
	 * "Scope Df\Payment\Method::getTitle() to bound info instance via hasInfoInstance()":
	 * https://github.com/mage2pro/core/issues/504
	 * @used-by self::t09()
	 */
	private function bindFrontendOm():void {
		$this->_prevOm = Cl::bind(function() {return OM::$_instance;}, null, OM::class)();
		$this->_omBound = true;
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
	 * 2026-12-27
	 * "Guard null quote and order in Df\Payment\Method::setInfoInstance()":
	 * https://github.com/mage2pro/core/issues/490
	 * 2026-12-27
	 * "Harden Df\Payment\Method::setInfoInstance() singleton store reset":
	 * https://github.com/mage2pro/core/issues/494
	 * @used-by self::t01()
	 * @used-by self::t02()
	 * @used-by self::t03()
	 * @used-by self::t04()
	 * @used-by self::t05()
	 * @used-by self::t06()
	 * @used-by self::t07()
	 * @used-by self::t08()
	 */
	private function newMethod():M {return Cl::bind(function():M {return new class extends M {
		/**
		 * 2026-12-27
		 * "Harden Df\Payment\Method::setInfoInstance() singleton store reset":
		 * https://github.com/mage2pro/core/issues/494
		 * @override
		 * @see M::amountLimits()
		 * @used-by M::isAvailable()
		 */
		protected function amountLimits() {return null;}
	};}, null, M::class)();}

	/**
	 * 2026-12-29
	 * "Scope Df\Payment\Method::getTitle() to bound info instance via hasInfoInstance()":
	 * https://github.com/mage2pro/core/issues/504
	 * @used-by self::bindFrontendOm()
	 * @used-by self::tearDown()
	 * @var bool
	 */
	private $_omBound = false;

	/**
	 * 2026-12-29
	 * "Scope Df\Payment\Method::getTitle() to bound info instance via hasInfoInstance()":
	 * https://github.com/mage2pro/core/issues/504
	 * @used-by self::bindFrontendOm()
	 * @used-by self::tearDown()
	 * @var IOM|null
	 */
	private $_prevOm;

	/**
	 * 2026-12-27
	 * "Harden Df\Payment\Method::setInfoInstance() singleton store reset":
	 * https://github.com/mage2pro/core/issues/494
	 * @override
	 * @see \PHPUnit\Framework\TestCase::setUpBeforeClass()
	 * @used-by \PHPUnit\Framework\TestCase::run()
	 */
	static function setUpBeforeClass():void {
		class_exists(M::class);
		class_exists(O::class);
		class_exists(OM::class); # 2026-12-29 https://github.com/mage2pro/core/issues/504
		class_exists(OP::class);
		class_exists(Q::class);
		class_exists(QP::class);
		class_exists(RequestHttp::class); # 2026-12-29 https://github.com/mage2pro/core/issues/504
		class_exists(State::class); # 2026-12-29 https://github.com/mage2pro/core/issues/504
		interface_exists(II::class);
		interface_exists(IOM::class); # 2026-12-29 https://github.com/mage2pro/core/issues/504
		interface_exists(IRequest::class); # 2026-12-29 https://github.com/mage2pro/core/issues/504
	}
}
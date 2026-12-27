<?php
# 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Payment\Test;
use Df\Core\TestCase as TC;
use Df\Payment\Method as M;
use Magento\Quote\Model\Quote as Q;
use Magento\Quote\Model\Quote\Payment as QP;
use Magento\Sales\Model\Order as O;
use Magento\Sales\Model\Order\Payment as OP;
# 2026-12-27 "Guard null quote and order in Df\Payment\Method::setInfoInstance()": https://github.com/mage2pro/core/issues/490
final class MethodTest extends TC {
	/** 2026-12-27 "Guard null quote and order in Df\Payment\Method::setInfoInstance()": https://github.com/mage2pro/core/issues/490 */
	function testSetInfoInstanceSetsStoreWhenOrderPaymentHasOrder():void {
		$m = $this->newMethod(); /** @var M $m */
		$o = $this->createStub(O::class); /** @var O $o */
		$o->method('getStoreId')->willReturn(7);
		$op = $this->createStub(OP::class); /** @var OP $op */
		$op->method('getOrder')->willReturn($o);
		$m->setInfoInstance($op);
		$this->assertSame($op, $m->getInfoInstance());
		$this->assertSame(7, $m->getStore());
	}
	/** 2026-12-27 "Guard null quote and order in Df\Payment\Method::setInfoInstance()": https://github.com/mage2pro/core/issues/490 */
	function testSetInfoInstanceSetsStoreWhenQuotePaymentHasQuote():void {
		$m = $this->newMethod(); /** @var M $m */
		$q = $this->createStub(Q::class); /** @var Q $q */
		$q->method('getStoreId')->willReturn(3);
		$qp = $this->createStub(QP::class); /** @var QP $qp */
		$qp->method('getQuote')->willReturn($q);
		$m->setInfoInstance($qp);
		$this->assertSame($qp, $m->getInfoInstance());
		$this->assertSame(3, $m->getStore());
	}
	/**
	 * 2026-12-27
	 * "Guard null quote and order in Df\Payment\Method::setInfoInstance()":
	 * https://github.com/mage2pro/core/issues/490
	 */
	function testSetInfoInstanceSkipsStoreWhenOrderPaymentHasNoOrder():void {
		$m = $this->newMethod(); /** @var M $m */
		$op = $this->createStub(OP::class); /** @var OP $op */
		$op->method('getOrder')->willReturn(null);
		$m->setInfoInstance($op);
		$this->assertSame($op, $m->getInfoInstance());
		$this->assertNull($m->getStore());
	}
	/** 2026-12-27 "Guard null quote and order in Df\Payment\Method::setInfoInstance()": https://github.com/mage2pro/core/issues/490 */
	function testSetInfoInstanceSkipsStoreWhenQuotePaymentHasNoQuote():void {
		$m = $this->newMethod(); /** @var M $m */
		$qp = $this->createStub(QP::class); /** @var QP $qp */
		$qp->method('getQuote')->willReturn(null);
		$m->setInfoInstance($qp);
		$this->assertSame($qp, $m->getInfoInstance());
		$this->assertNull($m->getStore());
	}
	/**
	 * 2026-12-27 "Guard null quote and order in Df\Payment\Method::setInfoInstance()": https://github.com/mage2pro/core/issues/490
	 * @used-by self::testSetInfoInstanceSetsStoreWhenOrderPaymentHasOrder()
	 * @used-by self::testSetInfoInstanceSetsStoreWhenQuotePaymentHasQuote()
	 * @used-by self::testSetInfoInstanceSkipsStoreWhenOrderPaymentHasNoOrder()
	 * @used-by self::testSetInfoInstanceSkipsStoreWhenQuotePaymentHasNoQuote()
	 */
	private function newMethod():M {return new class extends M {
		function __construct() {}
		protected function amountLimits() {return null;}
	};}
}
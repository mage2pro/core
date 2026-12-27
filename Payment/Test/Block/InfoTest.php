<?php
# 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Payment\Test\Block;
use Df\Core\TestCase as TC;
use Df\Payment\Block\Info;
use Magento\Payment\Model\InfoInterface as II;
use Magento\Payment\Model\MethodInterface as IM;
# 2026-12-27 "Fix TypeError in Df\Payment\Block\Info::m() on checkout success for non-Df payment methods": https://github.com/mage2pro/core/issues/489
final class InfoTest extends TC {
	/** 2026-12-27 "Fix TypeError in Df\Payment\Block\Info::m() on checkout success for non-Df payment methods": https://github.com/mage2pro/core/issues/489 */
	function testGetCacheKeyInfoWorksForNonDfPaymentMethod():void {
		$im = $this->createStub(IM::class); /** @var IM $im */
		$b = $this->blockWithMethod($im); /** @var Info $b */
		$k = $b->getCacheKeyInfo(); /** @var array $k */
		$this->assertCount(5, $k);
		$this->assertSame(df_cts($im), $k[1]);
	}
	/** 2026-12-27 "Fix TypeError in Df\Payment\Block\Info::m() on checkout success for non-Df payment methods": https://github.com/mage2pro/core/issues/489 */
	function testGetMethodReturnsNonDfMethodInterface():void {
		$im = $this->createStub(IM::class); /** @var IM $im */
		$b = $this->blockWithMethod($im); /** @var Info $b */
		$this->assertSame($im, $b->getMethod());
	}
	/** 2026-12-27 "Fix TypeError in Df\Payment\Block\Info::m() on checkout success for non-Df payment methods": https://github.com/mage2pro/core/issues/489 */
	function testToHtmlReturnsEmptyStringForNonDfPaymentMethod():void {
		$im = $this->createStub(IM::class); /** @var IM $im */
		$b = $this->blockWithMethod($im); /** @var Info $b */
		$this->assertSame('', $b->renderHtml());
	}
	/**
	 * 2026-12-27 "Fix TypeError in Df\Payment\Block\Info::m() on checkout success for non-Df payment methods": https://github.com/mage2pro/core/issues/489
	 * @used-by self::testGetCacheKeyInfoWorksForNonDfPaymentMethod()
	 * @used-by self::testGetMethodReturnsNonDfMethodInterface()
	 * @used-by self::testToHtmlReturnsEmptyStringForNonDfPaymentMethod()
	 */
	private function blockWithMethod(IM $im):Info {
		$ii = $this->createStub(II::class); /** @var II $ii */
		$ii->method('getMethodInstance')->willReturn($im);
		$ii->method('getAdditionalInformation')->willReturn([]);
		$r = new class extends Info {
			function __construct() {}
			function renderHtml():string {return $this->_toHtml();}
		}; /** @var Info $r */
		$r->setInfo($ii);
		return $r;
	}
}
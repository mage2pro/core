<?php
# 2026-12-29 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Payment\Block;
use Df\Payment\Method as M;
use Magento\Framework\View\Element\AbstractBlock as _P;
use Magento\Sales\Model\Order as O;
use Magento\Sales\Model\Order\Payment as OP;
/**
 * 2026-12-29
 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
 * https://github.com/mage2pro/core/issues/502
 * 2026-12-29
 * "Remove final modifier from Df\Payment\Block\CheckoutSuccess for Magento 2 DI Interceptor generation":
 * https://github.com/mage2pro/core/issues/510
 * 2026-12-31
 * "Fix @final wording and @used-by path in Payment CheckoutSuccess block":
 * https://github.com/mage2pro/core/issues/520
 * @final Unable to use the PHP «final» keyword here because of the M2 code generation.
 * @used-by vendor/mage2pro/core/Payment/view/frontend/layout/checkout_onepage_success.xml
 */
class CheckoutSuccess extends _P {
	/**
	 * 2026-12-29
	 * "Decouple checkout_onepage_success dispatch from Df\Payment\Block\Info and restore strict :M types":
	 * https://github.com/mage2pro/core/issues/502
	 * @override
	 * @see _P::_toHtml()
	 * @used-by _P::toHtml()
	 */
	protected function _toHtml():string {
		$r = '';
		if (($o = df_order_last(false)) instanceof O
			&& ($p = $o->getPayment()) instanceof OP
			&& ($m = dfpm($p)) instanceof M
		) {
			$b = df_block($m->getInfoBlockType());
			if ($b instanceof Info) {
				$b->setInfo($p);
				$r = $b->toHtml();
			}
		}
		return $r;
	}
}
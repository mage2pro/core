<?php
# 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Payment\Test;
use Df\Core\TestCase as TC;
use Df\Payment\ConfigProvider as CP;
use Df\StripeClone\ConfigProvider as SCP;
use ReflectionProperty as RP;
# 2026-12-27 "Df\Payment\ConfigProvider::__construct() renames $module to $m and breaks virtualType DI on checkout": https://github.com/mage2pro/core/issues/487
final class ConfigProviderTest extends TC {
	/** 2026-12-27 "Df\Payment\ConfigProvider::__construct() renames $module to $m and breaks virtualType DI on checkout": https://github.com/mage2pro/core/issues/487 */
	function testObjectManagerBindsModuleArgumentForPaymentConfigProvider():void {
		$p = df_om()->create(CP::class, ['module' => 'Dfe_Dragonpay']); /** @var CP $p */
		$this->assertSame('Dfe\\Dragonpay', $this->mc($p));
	}
	/** 2026-12-27 "Df\Payment\ConfigProvider::__construct() renames $module to $m and breaks virtualType DI on checkout": https://github.com/mage2pro/core/issues/487 */
	function testObjectManagerBindsModuleArgumentForStripeCloneConfigProvider():void {
		$p = df_om()->create(SCP::class, ['module' => 'Dfe_CheckoutCom']); /** @var SCP $p */
		$this->assertSame('Dfe\\CheckoutCom', $this->mc($p));
	}
	/** 2026-12-27 "Df\Payment\ConfigProvider::__construct() renames $module to $m and breaks virtualType DI on checkout": https://github.com/mage2pro/core/issues/487 */
	function testObjectManagerDefaultsModuleToClassWhenOmitted():void {
		$p = df_om()->create(CP::class); /** @var CP $p */
		$this->assertSame('Df\\Payment', $this->mc($p));
	}
	/**
	 * 2026-12-27 "Df\Payment\ConfigProvider::__construct() renames $module to $m and breaks virtualType DI on checkout": https://github.com/mage2pro/core/issues/487
	 * @used-by self::testObjectManagerBindsModuleArgumentForPaymentConfigProvider()
	 * @used-by self::testObjectManagerBindsModuleArgumentForStripeCloneConfigProvider()
	 * @used-by self::testObjectManagerDefaultsModuleToClassWhenOmitted()
	 */
	private function mc(CP $p):string {
		$rp = new RP(CP::class, '_mc'); /** @var RP $rp */
		$rp->setAccessible(true);
		return $rp->getValue($p);
	}
}
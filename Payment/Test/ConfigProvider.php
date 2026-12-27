<?php
# 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Payment\Test;
use Closure as Cl;
use Df\Core\TestCase as _P;
use Df\Payment\ConfigProvider as CP;
use Df\StripeClone\ConfigProvider as SCP;
use Magento\Framework\ObjectManager\Config\Config as Cfg;
use Magento\Framework\ObjectManager\Factory\Dynamic\Developer as Dev;
use Magento\Framework\ObjectManager\ObjectManager as OM;
use PHPUnit\Framework\Attributes\Test;
/**
 * 2026-12-27
 * "Df\Payment\ConfigProvider::__construct() renames $module to $m and breaks virtualType DI on checkout":
 * https://github.com/mage2pro/core/issues/487
 * 2026-12-28
 * "Document Df\Payment\ConfigProvider::__construct() DI contract":
 * https://github.com/mage2pro/core/issues/495
 */
final class ConfigProvider extends _P {
	/**
	 * 2026-12-28
	 * "Document Df\Payment\ConfigProvider::__construct() DI contract":
	 * https://github.com/mage2pro/core/issues/495
	 * @test
	 */
	#[Test]
	function t00():void {self::assertTrue(class_exists(CP::class));}

	/**
	 * 2026-12-27
	 * "Df\Payment\ConfigProvider::__construct() renames $module to $m and breaks virtualType DI on checkout":
	 * https://github.com/mage2pro/core/issues/487
	 * 2026-12-28
	 * "Document Df\Payment\ConfigProvider::__construct() DI contract":
	 * https://github.com/mage2pro/core/issues/495
	 * @test
	 */
	#[Test]
	function t01():void {
		$p = self::om()->create(CP::class, ['module' => 'Dfe_Dragonpay']); /** @var CP $p */
		self::assertSame('Dfe\\Dragonpay', self::mc($p));
	}

	/**
	 * 2026-12-27
	 * "Df\Payment\ConfigProvider::__construct() renames $module to $m and breaks virtualType DI on checkout":
	 * https://github.com/mage2pro/core/issues/487
	 * 2026-12-28
	 * "Document Df\Payment\ConfigProvider::__construct() DI contract":
	 * https://github.com/mage2pro/core/issues/495
	 * @test
	 */
	#[Test]
	function t02():void {
		$p = self::om()->create(SCP::class, ['module' => 'Dfe_CheckoutCom']); /** @var SCP $p */
		self::assertSame('Dfe\\CheckoutCom', self::mc($p));
	}

	/**
	 * 2026-12-28
	 * "Document Df\Payment\ConfigProvider::__construct() DI contract":
	 * https://github.com/mage2pro/core/issues/495
	 * @test
	 */
	#[Test]
	function t03():void {
		$om = self::om();
		$dp = $om->create('Dfe\\Dragonpay\\ConfigProvider'); /** @var CP $dp */
		$cc = $om->create('Dfe\\CheckoutCom\\ConfigProvider'); /** @var SCP $cc */
		self::assertSame('Dfe\\Dragonpay', self::mc($dp));
		self::assertSame('Dfe\\CheckoutCom', self::mc($cc));
	}

	/**
	 * 2026-12-27
	 * "Df\Payment\ConfigProvider::__construct() renames $module to $m and breaks virtualType DI on checkout":
	 * https://github.com/mage2pro/core/issues/487
	 * 2026-12-28
	 * "Document Df\Payment\ConfigProvider::__construct() DI contract":
	 * https://github.com/mage2pro/core/issues/495
	 * @test
	 */
	#[Test]
	function t04():void {
		$p = self::om()->create(CP::class); /** @var CP $p */
		self::assertSame('Df\\Payment', self::mc($p));
	}

	/**
	 * 2026-12-28
	 * "Document Df\Payment\ConfigProvider::__construct() DI contract":
	 * https://github.com/mage2pro/core/issues/495
	 * @override
	 * @see _P::setUp()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function setUp():void {}

	/**
	 * 2026-12-28
	 * "Document Df\Payment\ConfigProvider::__construct() DI contract":
	 * https://github.com/mage2pro/core/issues/495
	 * @used-by self::t01()
	 * @used-by self::t02()
	 * @used-by self::t03()
	 * @used-by self::t04()
	 */
	private static function mc(CP $p):string {return Cl::bind(function(CP $p):string {return $p->_mc;}, null, CP::class)($p);}

	/**
	 * 2026-12-28
	 * "Document Df\Payment\ConfigProvider::__construct() DI contract":
	 * https://github.com/mage2pro/core/issues/495
	 * @used-by self::t01()
	 * @used-by self::t02()
	 * @used-by self::t03()
	 * @used-by self::t04()
	 */
	private static function om():OM {
		$cfg = new Cfg;
		$cfg->extend([
			'Dfe\\CheckoutCom\\ConfigProvider' => ['arguments' => ['module' => 'Dfe_CheckoutCom'], 'type' => SCP::class]
			,'Dfe\\Dragonpay\\ConfigProvider' => ['arguments' => ['module' => 'Dfe_Dragonpay'], 'type' => CP::class]
		]);
		$f = new Dev($cfg);
		$r = new OM($f, $cfg);
		$f->setObjectManager($r);
		return $r;
	}

	/**
	 * 2026-12-28
	 * "Document Df\Payment\ConfigProvider::__construct() DI contract":
	 * https://github.com/mage2pro/core/issues/495
	 * @override
	 * @see \PHPUnit\Framework\TestCase::setUpBeforeClass()
	 * @used-by \PHPUnit\Framework\TestCase::run()
	 */
	static function setUpBeforeClass():void {
		class_exists(CP::class);
		class_exists(SCP::class);
		class_exists(Cfg::class);
		class_exists(Dev::class);
		class_exists(OM::class);
	}
}
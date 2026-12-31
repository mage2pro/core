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
		# 2026-12-30
		# "Replace stringified class names with ::class in Payment and Qa tests":
		# https://github.com/mage2pro/core/issues/514
		# 2026-12-31
		# "Remove obsolete setUpBeforeClass preloading walls in Payment tests":
		# https://github.com/mage2pro/core/issues/521
		$dp = $om->create(self::vt('Dragonpay')); /** @var CP $dp */
		$cc = $om->create(self::vt('CheckoutCom')); /** @var SCP $cc */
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
		# 2026-12-30
		# "Replace stringified class names with ::class in Payment and Qa tests":
		# https://github.com/mage2pro/core/issues/514
		# 2026-12-31
		# "Remove obsolete setUpBeforeClass preloading walls in Payment tests":
		# https://github.com/mage2pro/core/issues/521
		$cfg->extend([
			self::vt('CheckoutCom') => ['arguments' => ['module' => 'Dfe_CheckoutCom'], 'type' => SCP::class]
			,self::vt('Dragonpay') => ['arguments' => ['module' => 'Dfe_Dragonpay'], 'type' => CP::class]
		]);
		return new OM(new Dev($cfg), $cfg);
	}

	/**
	 * 2026-12-31
	 * "Remove obsolete setUpBeforeClass preloading walls in Payment tests":
	 * https://github.com/mage2pro/core/issues/521
	 * @used-by self::om()
	 * @used-by self::t03()
	 */
	private static function vt(string $m):string {return df_cc_class('Dfe', $m, 'ConfigProvider');}
}
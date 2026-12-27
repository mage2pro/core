<?php
# 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Qa\Test\Trace;
use Df\Qa\Trace as T;
use Df\Qa\Trace\Formatter as F;
# 2026-12-27 "Fix Frame::url non-module handling and harden Trace Formatter test for 11.6.3": https://github.com/mage2pro/core/issues/486
final class Formatter extends \Df\Core\TestCase {
	/**
	 * 2026-12-27 "Fix Frame::url non-module handling and harden Trace Formatter test for 11.6.3": https://github.com/mage2pro/core/issues/486
	 * @override
	 * @see \Df\Core\TestCase::setUp()
	 */
	protected function setUp():void {
		parent::setUp();
		df_ram()->reset();
		$this->_logDir = BP . '/var/log/mage2.pro';
		$this->_preLogs = is_dir($this->_logDir) ? glob($this->_logDir . '/*.log') ?: [] : [];
	}

	/**
	 * 2026-12-27 "Fix Frame::url non-module handling and harden Trace Formatter test for 11.6.3": https://github.com/mage2pro/core/issues/486
	 * @override
	 * @see \PHPUnit\Framework\TestCase::tearDown()
	 */
	protected function tearDown():void {
		df_ram()->reset();
		if (is_dir($this->_logDir)) {
			foreach (array_diff(glob($this->_logDir . '/*.log') ?: [], $this->_preLogs) as $f) { /** @var string $f */
				@unlink($f);
			}
		}
		parent::tearDown();
	}

	/** 2026-12-27 "Fix Frame::url non-module handling and harden Trace Formatter test for 11.6.3": https://github.com/mage2pro/core/issues/486 */
	function t00():void {}

	/**
	 * 2026-12-27 "Fix Frame::url non-module handling and harden Trace Formatter test for 11.6.3": https://github.com/mage2pro/core/issues/486
	 * @test
	 */
	function t01():void {
		$out = F::p(new T([
			['file' => 'vendor/magento/magento2-base/index.php', 'function' => 'runBase', 'line' => 42]
			,['file' => 'vendor/magento/zendframework1/library/Zend/Db.php', 'function' => 'connect', 'line' => 15]
			,['file' => '', 'function' => 'noFileFunc', 'line' => 7]
		])); /** @var string $out */
		$this->assertTrue(false !== strpos($out, 'runBase'));
		$this->assertTrue(false !== strpos($out, 'vendor/magento/magento2-base/index.php:42'));
		$this->assertTrue(false !== strpos($out, 'vendor/magento/zendframework1/library/Zend/Db.php:15'));
		$this->assertTrue(false !== strpos($out, "3\tnoFileFunc\n\t7"));
		$after = is_dir($this->_logDir) ? glob($this->_logDir . '/*.log') ?: [] : []; /** @var string[] $after */
		$this->assertSame([], array_values(array_diff($after, $this->_preLogs)));
	}

	/**
	 * 2026-12-27 "Fix Frame::url non-module handling and harden Trace Formatter test for 11.6.3": https://github.com/mage2pro/core/issues/486
	 * @test
	 */
	function t02():void {
		$t = new T([['class' => ['bad'], 'file' => 'a.php', 'function' => 'boom', 'line' => 1]]); /** @var T $t */
		$out = F::p($t); /** @var string $out */
		$this->assertTrue(is_string($out) && '' !== $out);
		$this->assertTrue(false !== strpos($out, 'Df\\Qa\\Trace\\Frame'));
		$after = is_dir($this->_logDir) ? glob($this->_logDir . '/*.log') ?: [] : []; /** @var string[] $after */
		$this->assertNotEmpty(array_values(array_diff($after, $this->_preLogs)));
	}

	/** @var string */
	private $_logDir = '';

	/** @var string[] */
	private $_preLogs = [];
}
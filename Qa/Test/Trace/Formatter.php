<?php
# 2026-12-27 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Qa\Test\Trace;
use Closure as Cl;
use Df\Core\TestCase as _P;
use Df\Qa\Trace as T;
use Df\Qa\Trace\Formatter as F;
# 2026-12-30
# "Replace stringified class names with ::class in Payment and Qa tests":
# https://github.com/mage2pro/core/issues/514
use Df\Qa\Trace\Frame;
use Df\Sentry\Client as Sentry;
use Magento\Framework\App\Filesystem\DirectoryList as DL;
use Magento\Framework\App\ObjectManager as OM;
use Magento\Framework\App\ProductMetadataInterface as IMetadata;
use Magento\Framework\App\ScopeInterface as IScope;
use Magento\Framework\App\ScopeResolverInterface as IScopeResolver;
use Magento\Framework\App\ScopeResolverPool;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\ReadInterface as IDirRead;
use Magento\Framework\Filesystem\Directory\WriteInterface as IDirWrite;
use Magento\Framework\Filesystem\File\WriteInterface as IFileWrite;
use Magento\Framework\Module\Dir\Reader;
use Magento\Framework\Module\Manager as MM;
use Magento\Framework\ObjectManagerInterface as IOM;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\Stub;
/**
 * 2026-12-27
 * "Fix Frame::url non-module handling and harden Trace Formatter test for 11.6.3":
 * https://github.com/mage2pro/core/issues/486
 * 2026-12-28
 * "Isolate Df\Qa\Test\Trace\Formatter from live var/log/mage2.pro":
 * https://github.com/mage2pro/core/issues/498
 */
final class Formatter extends _P {
	/**
	 * 2026-12-27
	 * "Fix Frame::url non-module handling and harden Trace Formatter test for 11.6.3":
	 * https://github.com/mage2pro/core/issues/486
	 * 2026-12-28
	 * "Isolate Df\Qa\Test\Trace\Formatter from live var/log/mage2.pro":
	 * https://github.com/mage2pro/core/issues/498
	 * @test
	 */
	#[Test]
	function t00():void {self::assertTrue(class_exists(F::class));}

	/**
	 * 2026-12-27
	 * "Fix Frame::url non-module handling and harden Trace Formatter test for 11.6.3":
	 * https://github.com/mage2pro/core/issues/486
	 * 2026-12-28
	 * "Isolate Df\Qa\Test\Trace\Formatter from live var/log/mage2.pro":
	 * https://github.com/mage2pro/core/issues/498
	 * @test
	 */
	#[Test]
	function t01():void {
		$out = F::p(new T([
			['file' => 'vendor/magento/magento2-base/index.php', 'function' => 'runBase', 'line' => 42]
			,['file' => 'vendor/magento/zendframework1/library/Zend/Db.php', 'function' => 'connect', 'line' => 15]
			,['file' => '', 'function' => 'noFileFunc', 'line' => 7]
		]));
		# 2026-12-30
		# "Reuse df_contains() and df_starts_with() in Qa Trace Formatter test":
		# https://github.com/mage2pro/core/issues/515
		self::assertTrue(df_contains($out, 'runBase'));
		self::assertTrue(df_contains($out, 'vendor/magento/magento2-base/index.php:42'));
		self::assertTrue(df_contains($out, 'vendor/magento/zendframework1/library/Zend/Db.php:15'));
		self::assertTrue(df_contains($out, "3\tnoFileFunc\n\t7"));
		self::assertSame([], $this->_written);
	}

	/**
	 * 2026-12-27
	 * "Fix Frame::url non-module handling and harden Trace Formatter test for 11.6.3":
	 * https://github.com/mage2pro/core/issues/486
	 * 2026-12-28
	 * "Isolate Df\Qa\Test\Trace\Formatter from live var/log/mage2.pro":
	 * https://github.com/mage2pro/core/issues/498
	 * @test
	 */
	#[Test]
	function t02():void {
		$out = F::p(new T([['class' => ['bad'], 'file' => 'a.php', 'function' => 'boom', 'line' => 1]]));
		self::assertTrue('' !== $out);
		# 2026-12-30
		# "Replace stringified class names with ::class in Payment and Qa tests":
		# https://github.com/mage2pro/core/issues/514
		# "Reuse df_contains() and df_starts_with() in Qa Trace Formatter test":
		# https://github.com/mage2pro/core/issues/515
		self::assertTrue(df_contains($out, Frame::class));
		self::assertNotEmpty($this->_written);
		self::assertTrue(df_starts_with($this->_written[0][0], 'var/log/mage2.pro/'));
	}

	/**
	 * 2026-12-27
	 * "Fix Frame::url non-module handling and harden Trace Formatter test for 11.6.3":
	 * https://github.com/mage2pro/core/issues/486
	 * 2026-12-28
	 * "Isolate Df\Qa\Test\Trace\Formatter from live var/log/mage2.pro":
	 * https://github.com/mage2pro/core/issues/498
	 * @override
	 * @see _P::setUp()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function setUp():void {
		$this->_prevOm = self::readOm();
		$this->_written = [];
		$dirR = self::createStub(IDirRead::class); /** @var IDirRead&Stub $dirR */
		$dirR->method('getAbsolutePath')->willReturn(df_path_n(BP) . '/');
		$dirW = self::createStub(IDirWrite::class); /** @var IDirWrite&Stub $dirW */
		$dirW->method('openFile')->willReturnCallback(function(string $rel):IFileWrite {
			$fw = self::createStub(IFileWrite::class); /** @var IFileWrite&Stub $fw */
			$fw->method('write')->willReturnCallback(function(string $data) use($rel):int {
				$this->_written[] = [$rel, $data];
				return strlen($data);
			});
			return $fw;
		});
		$fs = self::createStub(Filesystem::class); /** @var Filesystem&Stub $fs */
		$fs->method('getDirectoryRead')->willReturn($dirR);
		$fs->method('getDirectoryWrite')->willReturn($dirW);
		$meta = self::createStub(IMetadata::class); /** @var IMetadata&Stub $meta */
		$meta->method('getVersion')->willReturn('2.4-develop');
		$mm = self::createStub(MM::class); /** @var MM&Stub $mm */
		$mm->method('isEnabled')->willReturn(true);
		$reader = self::createStub(Reader::class); /** @var Reader&Stub $reader */
		$reader->method('getModuleDir')->willReturnCallback(function(string $type, string $m):string {return
			dirname(__DIR__, 3) . '/' . substr($m, 3) . ('' === $type ? '' : "/$type")
		;});
		$scope = self::createStub(IScope::class); /** @var IScope&Stub $scope */
		$scope->method('getCode')->willReturn('default');
		$resolver = self::createStub(IScopeResolver::class); /** @var IScopeResolver&Stub $resolver */
		$resolver->method('getScope')->willReturn($scope);
		$pool = self::createStub(ScopeResolverPool::class); /** @var ScopeResolverPool&Stub $pool */
		$pool->method('get')->willReturn($resolver);
		$om = self::createStub(IOM::class); /** @var IOM&Stub $om */
		$om->method('get')->willReturnMap([
			[Filesystem::class, $fs]
			,[IMetadata::class, $meta]
			,[MM::class, $mm]
			,[Reader::class, $reader]
			,[ScopeResolverPool::class, $pool]
		]);
		OM::setInstance($om);
		df_ram()->reset();
		df_ram()->set('df_domain_current', 'example.com');
		df_ram()->set('df_sentry_m--' . df_hash_a(['Df_Qa']), self::offlineSentry());
	}

	/**
	 * 2026-12-27
	 * "Fix Frame::url non-module handling and harden Trace Formatter test for 11.6.3":
	 * https://github.com/mage2pro/core/issues/486
	 * 2026-12-28
	 * "Isolate Df\Qa\Test\Trace\Formatter from live var/log/mage2.pro":
	 * https://github.com/mage2pro/core/issues/498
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
	 * 2026-12-28
	 * "Isolate Df\Qa\Test\Trace\Formatter from live var/log/mage2.pro":
	 * https://github.com/mage2pro/core/issues/498
	 * @used-by self::tearDown()
	 */
	private static function clearOm():void {Cl::bind(function():void {OM::$_instance = null;}, null, OM::class)();}

	/**
	 * 2026-12-28
	 * "Isolate Df\Qa\Test\Trace\Formatter from live var/log/mage2.pro":
	 * https://github.com/mage2pro/core/issues/498
	 * @used-by self::setUp()
	 */
	private static function offlineSentry():Sentry {
		$r = new Sentry(0, '', '');
		Cl::bind(function(Sentry $s):void {$s->_projectId = "0\n";}, null, Sentry::class)($r);
		return $r;
	}

	/**
	 * 2026-12-28
	 * "Isolate Df\Qa\Test\Trace\Formatter from live var/log/mage2.pro":
	 * https://github.com/mage2pro/core/issues/498
	 * @used-by self::setUp()
	 * @return IOM|null
	 */
	private static function readOm() {return Cl::bind(function() {return OM::$_instance;}, null, OM::class)();}

	/**
	 * 2026-12-28
	 * "Isolate Df\Qa\Test\Trace\Formatter from live var/log/mage2.pro":
	 * https://github.com/mage2pro/core/issues/498
	 * @used-by self::setUp()
	 * @used-by self::tearDown()
	 * @var IOM|null
	 */
	private $_prevOm;

	/**
	 * 2026-12-28
	 * "Isolate Df\Qa\Test\Trace\Formatter from live var/log/mage2.pro":
	 * https://github.com/mage2pro/core/issues/498
	 * @used-by self::setUp()
	 * @used-by self::t01()
	 * @used-by self::t02()
	 * @var array<int, array{0: string, 1: string}>
	 */
	private $_written = [];

	/**
	 * 2026-12-28
	 * "Isolate Df\Qa\Test\Trace\Formatter from live var/log/mage2.pro":
	 * https://github.com/mage2pro/core/issues/498
	 * @override
	 * @see \PHPUnit\Framework\TestCase::setUpBeforeClass()
	 * @used-by \PHPUnit\Framework\TestCase::run()
	 */
	static function setUpBeforeClass():void {
		class_exists(DL::class);
		class_exists(F::class);
		class_exists(Filesystem::class);
		class_exists(MM::class);
		class_exists(OM::class);
		class_exists(Reader::class);
		class_exists(ScopeResolverPool::class);
		class_exists(Sentry::class);
		class_exists(T::class);
		interface_exists(IDirRead::class);
		interface_exists(IDirWrite::class);
		interface_exists(IFileWrite::class);
		interface_exists(IMetadata::class);
		interface_exists(IOM::class);
		interface_exists(IScope::class);
		interface_exists(IScopeResolver::class);
	}
}
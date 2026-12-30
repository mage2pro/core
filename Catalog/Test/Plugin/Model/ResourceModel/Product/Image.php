<?php
# 2026-12-30 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Catalog\Test\Plugin\Model\ResourceModel\Product;
use Df\Catalog\Plugin\Model\ResourceModel\Product\Image as Plugin;
use Df\Core\TestCase as _P;
use Magento\Catalog\Api\Data\ProductInterface as IProduct;
use Magento\Framework\App\ResourceConnection as RC;
use Magento\Framework\DB\Adapter\AdapterInterface as IAdapter;
use Magento\Framework\DB\Select;
use Magento\Framework\EntityManager\EntityMetadataInterface as IMetadata;
use Magento\Framework\EntityManager\MetadataPool as MP;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
/**
 * 2026-12-30
 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
 * https://github.com/mage2pro/core/issues/511
 */
final class Image extends _P {
	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * @test
	 */
	#[Test]
	function t01():void {
		/** @var RC&MockObject $rc */
		$rc = $this->createMock(RC::class);
		$rc->expects(self::never())->method('getConnection');
		/** @var MP&Stub $mp */
		$mp = self::createStub(MP::class);
		$p = new Plugin($rc, $mp); /** @var Plugin $p */
		self::assertSame([1], $p->afterGetRelatedWebsiteIds(new \stdClass, [1], '/f/u/full_height_frameless.png'));
	}

	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * @test
	 */
	#[Test]
	function t02():void {
		$wheres = []; /** @var array<int, array{0: string, 1: mixed}> $wheres */
		$joins = []; /** @var string[] $joins */
		$p = $this->_pluginWithRows(['2', '1', '1'], $wheres, $joins); /** @var Plugin $p */
		$r = $p->afterGetRelatedWebsiteIds(new \stdClass, [], '/f/u/full_height_frameless.png'); /** @var int[] $r */
		self::assertSame([1, 2], $r);
		self::assertSame([
			['images.disabled = 0', null]
			,['images.value = ?', '/f/u/full_height_frameless.png']
		], $wheres);
	}

	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * @test
	 */
	#[Test]
	function t03():void {
		$wheres = []; /** @var array<int, array{0: string, 1: mixed}> $wheres */
		$joins = []; /** @var string[] $joins */
		$p = $this->_pluginWithRows([], $wheres, $joins); /** @var Plugin $p */
		self::assertSame([], $p->afterGetRelatedWebsiteIds(new \stdClass, [], '/d/e/deleted.png'));
	}

	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * @test
	 */
	#[Test]
	function t04():void {
		/** @var RC&MockObject $rc */
		$rc = $this->createMock(RC::class);
		$rc->expects(self::never())->method('getConnection');
		/** @var MP&Stub $mp */
		$mp = self::createStub(MP::class);
		$p = new Plugin($rc, $mp); /** @var Plugin $p */
		self::assertSame([], $p->afterGetRelatedWebsiteIds(new \stdClass, [], ''));
	}

	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * @test
	 */
	#[Test]
	function t05():void {
		$wheres = []; /** @var array<int, array{0: string, 1: mixed}> $wheres */
		$joins = []; /** @var string[] $joins */
		$p = $this->_pluginWithRows(['3'], $wheres, $joins, 'row_id'); /** @var Plugin $p */
		self::assertSame([3], $p->afterGetRelatedWebsiteIds(new \stdClass, [], '/e/e/img.png'));
		self::assertContains('image_value.row_id = products.row_id', $joins);
		self::assertContains('products.entity_id = websites.product_id', $joins);
	}

	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * @test
	 */
	#[Test]
	function t06():void {
		$rc = new \ReflectionClass(Plugin::class); /** @var \ReflectionClass $rc */
		$ctor = $rc->getConstructor(); /** @var \ReflectionMethod|null $ctor */
		self::assertNotNull($ctor);
		self::assertSame(0, $ctor->getNumberOfRequiredParameters());
		foreach ($ctor->getParameters() as $param) {/** @var \ReflectionParameter $param */
			self::assertNull($param->getType());
		}
		$m = $rc->getMethod('afterGetRelatedWebsiteIds'); /** @var \ReflectionMethod $m */
		self::assertNull($m->getParameters()[0]->getType());
	}

	/**
	 * 2026-12-30
	 * "Reuse df_int_simple() and df_sort() in Catalog Image plugin":
	 * https://github.com/mage2pro/core/issues/513
	 * @test
	 */
	#[Test]
	function t07():void {
		$wheres = []; /** @var array<int, array{0: string, 1: mixed}> $wheres */
		$joins = []; /** @var string[] $joins */
		$p = $this->_pluginWithRows(['10', '', null, '2', '1', '1'], $wheres, $joins); /** @var Plugin $p */
		self::assertSame([1, 2, 10], $p->afterGetRelatedWebsiteIds(new \stdClass, [], '/f/u/img.png'));
	}

	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * @override
	 * @see \Df\Core\TestCase::setUp()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function setUp():void {}

	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * @used-by self::_pluginWithRows()
	 * @param array<int, array{0: string, 1: mixed}> $wheres
	 * @param string[] $joins
	 * @return Select&Stub
	 */
	private function _makeSelect(array &$wheres, array &$joins):Select {
		/** @var Select&Stub $select */
		$select = self::createStub(Select::class);
		$select->method('distinct')->willReturnSelf();
		$select->method('from')->willReturnSelf();
		$select->method('joinInner')->willReturnCallback(
			function($name, string $cond) use($select, &$joins):Select {
				$joins[] = $cond;
				return $select;
			}
		);
		$select->method('where')->willReturnCallback(
			function(string $cond, $val = null) use($select, &$wheres):Select {
				$wheres[] = [$cond, $val];
				return $select;
			}
		);
		return $select;
	}

	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * @used-by self::t02()
	 * @used-by self::t03()
	 * @used-by self::t05()
	 * @used-by self::t07()
	 * @param string[] $rows
	 * @param array<int, array{0: string, 1: mixed}> $wheres
	 * @param string[] $joins
	 */
	private function _pluginWithRows(array $rows, array &$wheres, array &$joins, string $link = 'entity_id'):Plugin {
		$select = $this->_makeSelect($wheres, $joins); /** @var Select&Stub $select */
		/** @var IAdapter&Stub $conn */
		$conn = self::createStub(IAdapter::class);
		$conn->method('select')->willReturn($select);
		$conn->method('fetchCol')->with($select)->willReturn($rows);
		/** @var RC&Stub $rc */
		$rc = self::createStub(RC::class);
		$rc->method('getConnection')->willReturn($conn);
		$rc->method('getTableName')->willReturnCallback(function(string $t):string {return $t;});
		/** @var IMetadata&Stub $meta */
		$meta = self::createStub(IMetadata::class);
		$meta->method('getLinkField')->willReturn($link);
		$meta->method('getIdentifierField')->willReturn('entity_id');
		/** @var MP&Stub $mp */
		$mp = self::createStub(MP::class);
		$mp->method('getMetadata')->with(IProduct::class)->willReturn($meta);
		return new Plugin($rc, $mp);
	}

	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * @override
	 * @see \PHPUnit\Framework\TestCase::setUpBeforeClass()
	 * @used-by \PHPUnit\Framework\TestSuite::run()
	 */
	static function setUpBeforeClass():void {
		if (!self::$_loaded) {
			self::$_loaded = true;
			$base = dirname(__DIR__, 6) . DIRECTORY_SEPARATOR; /** @var string $base */
			spl_autoload_register(function(string $c) use($base):void {
				if (0 === strpos($c, 'Df\\')) {
					$f = $base . str_replace('\\', DIRECTORY_SEPARATOR, substr($c, 3)) . '.php'; /** @var string $f */
					if (is_file($f)) {
						require_once $f;
					}
				}
			}, true, true);
		}
	}

	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * @used-by self::setUpBeforeClass()
	 * @var bool
	 */
	private static $_loaded = false;
}
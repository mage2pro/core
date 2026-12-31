<?php
# 2026-12-30 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Catalog\Test\Plugin\Model\ResourceModel\Product;
use Closure as Cl;
use Df\Catalog\Plugin\Model\ResourceModel\Product\Image as Plugin;
use Df\Core\TestCase as _P;
use Magento\Catalog\Api\Data\ProductInterface as IProduct;
use Magento\Catalog\Model\ResourceModel\Product\Image as Sb;
use Magento\Framework\App\ObjectManager as OM;
use Magento\Framework\App\ResourceConnection as RC;
use Magento\Framework\DB\Adapter\AdapterInterface as IAdapter;
use Magento\Framework\DB\Select;
use Magento\Framework\EntityManager\EntityMetadata;
use Magento\Framework\EntityManager\MetadataPool as MP;
use Magento\Framework\ObjectManagerInterface as IOM;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
/**
 * 2026-12-30
 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
 * https://github.com/mage2pro/core/issues/511
 * 2026-12-31
 * "Refactor Catalog Image plugin and test to mage2pro conventions":
 * https://github.com/mage2pro/core/issues/517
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
		$rc = $this->createMock(RC::class); /** @var RC&MockObject $rc */
		$rc->expects(self::never())->method('getConnection');
		$this->_bindOm($rc, self::createStub(MP::class));
		$sb = self::createStub(Sb::class); /** @var Sb&Stub $sb */
		self::assertSame([1], (new Plugin)->afterGetRelatedWebsiteIds($sb, [1], '/f/u/full_height_frameless.png'));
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
		$sb = self::createStub(Sb::class); /** @var Sb&Stub $sb */
		$r = $p->afterGetRelatedWebsiteIds($sb, [], '/f/u/full_height_frameless.png'); /** @var int[] $r */
		self::assertSame([1, 2], $r);
		self::assertSame([
			['0 = images.disabled', null]
			,['? = images.value', '/f/u/full_height_frameless.png']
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
		$sb = self::createStub(Sb::class); /** @var Sb&Stub $sb */
		self::assertSame([], $p->afterGetRelatedWebsiteIds($sb, [], '/d/e/deleted.png'));
	}

	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * @test
	 */
	#[Test]
	function t04():void {
		$rc = $this->createMock(RC::class); /** @var RC&MockObject $rc */
		$rc->expects(self::never())->method('getConnection');
		$this->_bindOm($rc, self::createStub(MP::class));
		$sb = self::createStub(Sb::class); /** @var Sb&Stub $sb */
		self::assertSame([], (new Plugin)->afterGetRelatedWebsiteIds($sb, [], ''));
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
		$sb = self::createStub(Sb::class); /** @var Sb&Stub $sb */
		self::assertSame([3], $p->afterGetRelatedWebsiteIds($sb, [], '/e/e/img.png'));
		self::assertContains('image_value.row_id = products.row_id', $joins);
		self::assertContains('products.entity_id = websites.product_id', $joins);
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
		$sb = self::createStub(Sb::class); /** @var Sb&Stub $sb */
		self::assertSame([1, 2, 10], $p->afterGetRelatedWebsiteIds($sb, [], '/f/u/img.png'));
	}

	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * 2026-12-31
	 * "Refactor Catalog Image plugin and test to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/517
	 * @override
	 * @see _P::setUp()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function setUp():void {
		$this->_prevOm = self::readOm();
		df_ram()->reset();
	}

	/**
	 * 2026-12-31
	 * "Refactor Catalog Image plugin and test to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/517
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
	 * 2026-12-31
	 * "Refactor Catalog Image plugin and test to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/517
	 * @used-by self::_pluginWithRows()
	 * @used-by self::t01()
	 * @used-by self::t04()
	 */
	private function _bindOm(RC $rc, MP $mp):void {
		$om = self::createStub(IOM::class); /** @var IOM&Stub $om */
		$om->method('get')->willReturnMap([[MP::class, $mp], [RC::class, $rc]]);
		OM::setInstance($om);
	}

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
		$select = self::createStub(Select::class); /** @var Select&Stub $select */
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
		$conn = self::createStub(IAdapter::class); /** @var IAdapter&Stub $conn */
		$conn->method('select')->willReturn($select);
		$conn->method('fetchCol')->with($select)->willReturn($rows);
		$rc = self::createStub(RC::class); /** @var RC&Stub $rc */
		$rc->method('getConnection')->willReturn($conn);
		$rc->method('getTableName')->willReturnCallback(function(string $t):string {return $t;});
		$meta = self::createStub(EntityMetadata::class); /** @var EntityMetadata&Stub $meta */
		$meta->method('getLinkField')->willReturn($link);
		$meta->method('getIdentifierField')->willReturn('entity_id');
		$mp = self::createStub(MP::class); /** @var MP&Stub $mp */
		$mp->method('getMetadata')->with(IProduct::class)->willReturn($meta);
		$this->_bindOm($rc, $mp);
		return new Plugin;
	}

	/**
	 * 2026-12-31
	 * "Refactor Catalog Image plugin and test to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/517
	 * @used-by self::tearDown()
	 */
	private static function clearOm():void {Cl::bind(function($v):void {$p = '_instance'; OM::$$p = $v;}, null, OM::class)(null);}

	/**
	 * 2026-12-31
	 * "Refactor Catalog Image plugin and test to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/517
	 * @used-by self::setUp()
	 * @return IOM|null
	 */
	private static function readOm() {return Cl::bind(function() {$p = '_instance'; return OM::$$p;}, null, OM::class)();}

	/**
	 * 2026-12-31
	 * "Refactor Catalog Image plugin and test to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/517
	 * @used-by self::setUp()
	 * @used-by self::tearDown()
	 * @var IOM|null
	 */
	private $_prevOm;
}
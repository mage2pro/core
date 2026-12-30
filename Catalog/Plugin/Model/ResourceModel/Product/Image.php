<?php
# 2026-12-30 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Catalog\Plugin\Model\ResourceModel\Product;
use Magento\Catalog\Api\Data\ProductInterface as IProduct;
use Magento\Catalog\Model\ResourceModel\Product\Gallery;
use Magento\Framework\App\ResourceConnection as RC;
use Magento\Framework\DB\Adapter\AdapterInterface as IAdapter;
use Magento\Framework\DB\Select;
use Magento\Framework\EntityManager\EntityMetadataInterface as IMetadata;
use Magento\Framework\EntityManager\MetadataPool as MP;
/**
 * 2026-12-30
 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
 * https://github.com/mage2pro/core/issues/511
 * 1) In Magento 2.4.9 (Adobe ACP2E-3927, https://github.com/magento/magento2/commit/65c602f6ef,
 *    combined with AC-12682, https://github.com/magento/magento2/commit/8dfb43fbbc),
 *    @see \Magento\MediaStorage\App\Media::createLocalCopy() passes `$skipHiddenImages = true`
 *    into @see \Magento\MediaStorage\Service\ImageResize::resizeFromImageName(), which calls
 *    @see \Magento\Catalog\Model\ResourceModel\Product\Image::getRelatedWebsiteIds() whose
 *    `getUsedImagesSelect()` filters `images.disabled = 0 AND image_value.disabled = 0`.
 * 2) Products using "Hide from Product Page" (`catalog_product_entity_media_gallery_value.disabled = 1`)
 *    on images still assigned to `image`/`small_image`/`thumbnail`/`swatch_image` roles receive `[]`,
 *    causing `pub/get.php` to skip resizing and serve the Magento placeholder image.
 * 3) Both `$sb` in `afterGetRelatedWebsiteIds()` and the optional constructor parameters `$rc`/`$mp`
 *    are intentionally untyped because `Magento\Catalog\Model\ResourceModel\Product\Image` was added in
 *    Magento 2.2, `Magento\Framework\EntityManager\MetadataPool` in Magento 2.1, and
 *    `getRelatedWebsiteIds()` in Magento 2.4.9; typing them would break `setup:di:compile` on older
 *    Magento 2.x releases while this plugin must remain safe across Magento 2.0–2.4.9+ and PHP >= 7.1.0.
 * @used-by Catalog/etc/di.xml
 */
final class Image {
	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * @used-by \Df\Catalog\Test\Plugin\Model\ResourceModel\Product\Image::_pluginWithRows()
	 * @used-by \Df\Catalog\Test\Plugin\Model\ResourceModel\Product\Image::t01()
	 * @used-by \Df\Catalog\Test\Plugin\Model\ResourceModel\Product\Image::t04()
	 * @param RC|null $rc
	 * @param MP|null $mp
	 */
	function __construct($rc = null, $mp = null) {$this->_mp = $mp; $this->_rc = $rc;}

	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * @see \Magento\Catalog\Model\ResourceModel\Product\Image::getRelatedWebsiteIds()
	 * @used-by \Df\Catalog\Test\Plugin\Model\ResourceModel\Product\Image::t01()
	 * @used-by \Df\Catalog\Test\Plugin\Model\ResourceModel\Product\Image::t02()
	 * @used-by \Df\Catalog\Test\Plugin\Model\ResourceModel\Product\Image::t03()
	 * @used-by \Df\Catalog\Test\Plugin\Model\ResourceModel\Product\Image::t04()
	 * @used-by \Df\Catalog\Test\Plugin\Model\ResourceModel\Product\Image::t05()
	 * @used-by \Df\Catalog\Test\Plugin\Model\ResourceModel\Product\Image::t07()
	 * @used-by Catalog/etc/di.xml
	 * @param object $sb
	 * @param int[] $r
	 * @return int[]
	 */
	function afterGetRelatedWebsiteIds($sb, array $r, string $filepath):array {
		if (!$r && '' !== $filepath) {
			$rc = $this->_rc ?: df_db_resource(); /** @var RC $rc */
			$mp = $this->_mp ?: df_o(MP::class); /** @var MP $mp */
			$meta = $mp->getMetadata(IProduct::class); /** @var IMetadata $meta */
			$linkField = $meta->getLinkField(); /** @var string $linkField */
			$idField = $meta->getIdentifierField(); /** @var string $idField */
			$conn = $rc->getConnection(); /** @var IAdapter $conn */
			$select = $conn->select()->distinct()
				->from(['images' => $rc->getTableName(Gallery::GALLERY_TABLE)], [])
				->joinInner(
					['image_value' => $rc->getTableName(Gallery::GALLERY_VALUE_TABLE)]
					,'images.value_id = image_value.value_id'
					,[]
				)
				->joinInner(
					['products' => $rc->getTableName('catalog_product_entity')]
					,"image_value.$linkField = products.$linkField"
					,[]
				)
				->joinInner(
					['websites' => $rc->getTableName('catalog_product_website')]
					,"products.$idField = websites.product_id"
					,['websites.website_id']
				)
				->where('images.disabled = 0')
				->where('images.value = ?', $filepath)
			; /** @var Select $select */
			# 2026-12-30
			# "Reuse df_int_simple() and df_sort() in Catalog Image plugin":
			# https://github.com/mage2pro/core/issues/513
			$r = dfa_unique_fast(df_int_simple(df_clean($conn->fetchCol($select))));
			sort($r);
		}
		return $r;
	}

	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * @used-by self::__construct()
	 * @used-by self::afterGetRelatedWebsiteIds()
	 * @var MP|null
	 */
	private $_mp;

	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * @used-by self::__construct()
	 * @used-by self::afterGetRelatedWebsiteIds()
	 * @var RC|null
	 */
	private $_rc;
}
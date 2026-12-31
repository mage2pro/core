<?php
# 2026-12-30 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Catalog\Plugin\Model\ResourceModel\Product;
use Magento\Catalog\Api\Data\ProductInterface as IProduct;
use Magento\Catalog\Model\ResourceModel\Product\Gallery;
use Magento\Catalog\Model\ResourceModel\Product\Image as Sb;
use Magento\Framework\DB\Select;
use Magento\Framework\EntityManager\EntityMetadata;
use Magento\Framework\EntityManager\EntityMetadataInterface as IMetadata;
/**
 * 2026-12-30
 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
 * https://github.com/mage2pro/core/issues/511
 * 2026-12-31
 * "Refactor Catalog Image plugin and test to mage2pro conventions":
 * https://github.com/mage2pro/core/issues/517
 * 1) In Magento 2.4.9 (Adobe ACP2E-3927, https://github.com/magento/magento2/commit/65c602f6ef,
 *    combined with AC-12682, https://github.com/magento/magento2/commit/8dfb43fbbc),
 *    @see \Magento\MediaStorage\App\Media::createLocalCopy() passes `$skipHiddenImages = true`
 *    into @see \Magento\MediaStorage\Service\ImageResize::resizeFromImageName(), which calls
 *    @see Sb::getRelatedWebsiteIds() whose
 *    `getUsedImagesSelect()` filters `images.disabled = 0 AND image_value.disabled = 0`.
 * 2) Products using "Hide from Product Page" (`catalog_product_entity_media_gallery_value.disabled = 1`)
 *    on images still assigned to `image`/`small_image`/`thumbnail`/`swatch_image` roles receive `[]`,
 *    causing `pub/get.php` to skip resizing and serve the Magento placeholder image.
 */
final class Image {
	/**
	 * 2026-12-30
	 * "Preserve website IDs for hidden product gallery images on Magento 2.4.9":
	 * https://github.com/mage2pro/core/issues/511
	 * 2026-12-31
	 * "Refactor Catalog Image plugin and test to mage2pro conventions":
	 * https://github.com/mage2pro/core/issues/517
	 * @see Sb::getRelatedWebsiteIds()
	 * @used-by \Df\Catalog\Test\Plugin\Model\ResourceModel\Product\Image::t01()
	 * @used-by \Df\Catalog\Test\Plugin\Model\ResourceModel\Product\Image::t02()
	 * @used-by \Df\Catalog\Test\Plugin\Model\ResourceModel\Product\Image::t03()
	 * @used-by \Df\Catalog\Test\Plugin\Model\ResourceModel\Product\Image::t04()
	 * @used-by \Df\Catalog\Test\Plugin\Model\ResourceModel\Product\Image::t05()
	 * @used-by \Df\Catalog\Test\Plugin\Model\ResourceModel\Product\Image::t07()
	 * @param int[] $r
	 * @return int[]
	 */
	function afterGetRelatedWebsiteIds(Sb $sb, array $r, string $filepath):array {
		if (!$r && '' !== $filepath) {
			$meta = df_entity_metadata(IProduct::class); /** @var IMetadata|EntityMetadata $meta */
			$linkField = $meta->getLinkField(); /** @var string $linkField */
			$idField = $meta->getIdentifierField(); /** @var string $idField */
			$select = df_db_from(['images' => df_table(Gallery::GALLERY_TABLE)], [])->distinct()
				->joinInner(
					['image_value' => df_table(Gallery::GALLERY_VALUE_TABLE)]
					,'images.value_id = image_value.value_id'
					,[]
				)
				->joinInner(
					['products' => df_table('catalog_product_entity')]
					,"image_value.$linkField = products.$linkField"
					,[]
				)
				->joinInner(
					['websites' => df_table('catalog_product_website')]
					,"products.$idField = websites.product_id"
					,['websites.website_id']
				)
				->where('0 = images.disabled')
				->where('? = images.value', $filepath)
			; /** @var Select $select */
			# 2026-12-30
			# "Reuse df_int_simple() and df_sort() in Catalog Image plugin":
			# https://github.com/mage2pro/core/issues/513
			$r = df_sort(dfa_unique_fast(df_int_simple(df_clean(df_conn()->fetchCol($select)))));
		}
		return $r;
	}
}
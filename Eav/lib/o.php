<?php
use Magento\Eav\Model\Config;
use Magento\Eav\Setup\EavSetup;
use Magento\Framework\EntityManager\EntityMetadata;
use Magento\Framework\EntityManager\EntityMetadataInterface as IMetadata;
use Magento\Framework\EntityManager\MetadataPool;

/**
 * 2015-10-12
 * @used-by df_customer_att()
 * @used-by df_eav_type()
 * @used-by Df\Customer\AddAttribute\Address::p()
 * @used-by Sharapov\Cabinetsbay\Setup\InstallData::install() (https://github.com/cabinetsbay/site/issues/98)
 */
function df_eav_config():Config {return df_o(Config::class);}

/**
 * 2015-10-06
 * @used-by Df\Customer\AddAttribute\Address::p()
 * @used-by Df\Customer\AddAttribute\Customer::p()
 * @used-by KingPalm\B2B\Setup\UpgradeSchema::_process()
 */
function df_eav_setup():EavSetup {return df_o(EavSetup::class);}

/**
 * 2026-12-31
 * "Refactor Catalog Image plugin and test to mage2pro conventions":
 * https://github.com/mage2pro/core/issues/517
 * @used-by \Df\Catalog\Plugin\Model\ResourceModel\Product\Image::afterGetRelatedWebsiteIds()
 * @return IMetadata|EntityMetadata
 */
function df_entity_metadata(string $c):IMetadata {return df_metadata_pool()->getMetadata($c);}

/**
 * 2021-03-26
 * @used-by df_entity_metadata()
 * @used-by CanadaSatellite\Theme\Plugin\Model\LinkManagement::aroundSaveChild(canadasatellite.ca, https://github.com/canadasatellite-ca/site/issues/44)
 */
function df_metadata_pool():MetadataPool {return df_o(MetadataPool::class);}
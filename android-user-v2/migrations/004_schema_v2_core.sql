-- =============================================================================
-- Mubbi schema v2 (core) — run once after 001–003
-- Goals: fewer joins, freeform product specs, business locations (no shops)
-- Legacy tbl_shop / tbl_product_shop kept for rollback until APIs are updated.
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- Product images (replaces input_name 0–5 in tbl_product_details)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tbl_product_image` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `product` varchar(20) NOT NULL COMMENT 'tbl_product.product (PID-…)',
  `sort_order` tinyint(3) UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = cover',
  `file_name` varchar(255) NOT NULL,
  `created` int(11) UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product_sort` (`product`, `sort_order`),
  KEY `idx_product` (`product`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Product specs — label + value (e.g. Phone Model → Samsung)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tbl_product_spec` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `product` varchar(20) NOT NULL,
  `spec_label` varchar(120) NOT NULL,
  `spec_value` varchar(500) NOT NULL,
  `sort_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `created` int(11) UNSIGNED NOT NULL,
  `updated` int(11) UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_product_sort` (`product`, `sort_order`),
  KEY `idx_product_label` (`product`, `spec_label`(60))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Business locations (replaces tbl_shop)
-- Sellers pick where they operate: State + LGA (city/area) + optional town/address
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tbl_business_location` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `location` varchar(20) NOT NULL COMMENT 'LOC-… public id',
  `business` varchar(20) NOT NULL COMMENT 'tbl_business.business',
  `state` varchar(50) NOT NULL,
  `lga` varchar(100) NOT NULL COMMENT 'LGA / city area (matches Nigerian addressing in app)',
  `town` varchar(100) DEFAULT NULL COMMENT 'Optional locality e.g. Awka, Onitsha',
  `address` varchar(255) DEFAULT NULL COMMENT 'Optional street / landmark',
  `phone` varchar(20) DEFAULT NULL COMMENT 'Optional contact for this area',
  `is_primary` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = main listing location',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 active, 0 inactive',
  `legacy_shop` varchar(20) DEFAULT NULL COMMENT 'Old SHP-… id for cart/order migration',
  `created` int(11) UNSIGNED NOT NULL,
  `updated` int(11) UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_location` (`location`),
  UNIQUE KEY `uq_business_place` (`business`, `state`, `lga`, `town`(80)),
  KEY `idx_business_status` (`business`, `status`),
  KEY `idx_state_lga` (`state`, `lga`),
  KEY `idx_legacy_shop` (`legacy_shop`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- tbl_product — denormalized for list/search (no product_shop join)
-- -----------------------------------------------------------------------------
ALTER TABLE `tbl_product`
  ADD COLUMN `business` varchar(20) DEFAULT NULL
    COMMENT 'Owning business; replaces tbl_product_shop for new code',
  ADD COLUMN `cover_image` varchar(255) DEFAULT NULL,
  ADD COLUMN `category_id` int(11) DEFAULT NULL
    COMMENT 'Mirror of sub_cat';

-- -----------------------------------------------------------------------------
-- tbl_business — fulfillment/payment at business level (not per shop)
-- -----------------------------------------------------------------------------
ALTER TABLE `tbl_business`
  ADD COLUMN `pay_on_delivery` tinyint(1) NOT NULL DEFAULT 1,
  ADD COLUMN `free_shipping` tinyint(1) NOT NULL DEFAULT 0,
  ADD COLUMN `primary_location` varchar(20) DEFAULT NULL
    COMMENT 'tbl_business_location.location (LOC-…)';

-- -----------------------------------------------------------------------------
-- Cart / orders — link to business (+ optional location), not shop
-- -----------------------------------------------------------------------------
ALTER TABLE `tbl_cart`
  ADD COLUMN `business` varchar(20) DEFAULT NULL
    COMMENT 'Seller business for this line item',
  ADD COLUMN `location` varchar(20) DEFAULT NULL
    COMMENT 'Optional LOC-… fulfillment area';

ALTER TABLE `tbl_order`
  ADD COLUMN `business` varchar(20) DEFAULT NULL
    COMMENT 'Seller business for this order',
  ADD COLUMN `location` varchar(20) DEFAULT NULL
    COMMENT 'Optional LOC-… seller area at time of order';

-- -----------------------------------------------------------------------------
-- Categories — freeform specs
-- -----------------------------------------------------------------------------
ALTER TABLE `tbl_category`
  ADD COLUMN `use_simple_specs` tinyint(1) NOT NULL DEFAULT 1;

SET FOREIGN_KEY_CHECKS = 1;

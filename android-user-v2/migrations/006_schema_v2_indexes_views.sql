-- =============================================================================
-- Indexes + views (v2) — run AFTER 005 and 008
-- =============================================================================

SET NAMES utf8mb4;

ALTER TABLE `tbl_product`
  ADD KEY `idx_product_business_status` (`business`, `status`),
  ADD KEY `idx_product_category_status` (`category_id`, `status`),
  ADD KEY `idx_product_cover` (`cover_image`(100));

ALTER TABLE `tbl_cart`
  ADD KEY `idx_cart_business` (`business`);

ALTER TABLE `tbl_order`
  ADD KEY `idx_order_business` (`business`);

-- -----------------------------------------------------------------------------
-- Product card (lists / search / home)
-- -----------------------------------------------------------------------------
CREATE OR REPLACE VIEW `v_product_card` AS
SELECT
  p.`product`,
  p.`name`,
  p.`price`,
  p.`old_price`,
  p.`slug`,
  p.`views`,
  p.`status`,
  p.`business`,
  p.`cover_image`,
  p.`category_id`,
  p.`sub_cat`,
  p.`created`,
  p.`updated`,
  b.`name` AS `business_name`,
  b.`slug` AS `business_slug`,
  b.`logo` AS `business_logo`,
  b.`pay_on_delivery`,
  b.`free_shipping`,
  c.`name` AS `category_name`,
  loc.`state` AS `business_state`,
  loc.`lga` AS `business_lga`,
  loc.`town` AS `business_town`
FROM `tbl_product` p
LEFT JOIN `tbl_business` b ON b.`business` = p.`business`
LEFT JOIN `tbl_business_location` loc
  ON loc.`location` = b.`primary_location` AND loc.`status` = 1
LEFT JOIN `tbl_category` c ON c.`id` = p.`category_id`;

CREATE OR REPLACE VIEW `v_product_specs` AS
SELECT `product`, `spec_label`, `spec_value`, `sort_order`
FROM `tbl_product_spec`
ORDER BY `product`, `sort_order`, `id`;

CREATE OR REPLACE VIEW `v_product_images` AS
SELECT `product`, `sort_order`, `file_name`
FROM `tbl_product_image`
ORDER BY `product`, `sort_order`;

-- -----------------------------------------------------------------------------
-- Business with all active locations (single query for store page)
-- -----------------------------------------------------------------------------
CREATE OR REPLACE VIEW `v_business_with_locations` AS
SELECT
  b.`business`,
  b.`name`,
  b.`slug`,
  b.`logo`,
  b.`banner`,
  b.`description`,
  b.`phone`,
  b.`phone2`,
  b.`email`,
  b.`cart`,
  b.`payment_method`,
  b.`pay_on_delivery`,
  b.`free_shipping`,
  b.`primary_location`,
  b.`status` AS `business_status`,
  bl.`location`,
  bl.`state`,
  bl.`lga`,
  bl.`town`,
  bl.`address`,
  bl.`phone` AS `location_phone`,
  bl.`is_primary`
FROM `tbl_business` b
LEFT JOIN `tbl_business_location` bl
  ON bl.`business` = b.`business` AND bl.`status` = 1
ORDER BY b.`business`, bl.`is_primary` DESC, bl.`state`, bl.`lga`, bl.`id`;

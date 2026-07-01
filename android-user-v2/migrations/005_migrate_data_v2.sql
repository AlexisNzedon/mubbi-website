-- =============================================================================
-- Data migration v2 — preserves every meaningful row from tbl_product_details
-- Idempotent: safe to re-run (uses INSERT IGNORE / ON DUPLICATE KEY UPDATE).
-- Run AFTER 004_schema_v2_core.sql on a backup first.
-- =============================================================================

SET NAMES utf8mb4;
SET @now = UNIX_TIMESTAMP();

-- -----------------------------------------------------------------------------
-- 1) Images: legacy numeric keys 0–5 (+ optional video keys stay in details)
-- -----------------------------------------------------------------------------
INSERT INTO `tbl_product_image` (`product`, `sort_order`, `file_name`, `created`)
SELECT
  d.`product_id`,
  CAST(d.`input_name` AS UNSIGNED),
  d.`input_value`,
  @now
FROM `tbl_product_details` d
WHERE d.`input_name` REGEXP '^[0-5]$'
  AND d.`input_value` IS NOT NULL
  AND TRIM(d.`input_value`) <> ''
  AND LOWER(TRIM(d.`input_value`)) <> 'null'
ON DUPLICATE KEY UPDATE
  `file_name` = VALUES(`file_name`);

-- -----------------------------------------------------------------------------
-- 2) Specs: everything else that is not media / internal video metadata
-- Label priority: placeholder → humanized input_name
-- -----------------------------------------------------------------------------
INSERT INTO `tbl_product_spec` (`product`, `spec_label`, `spec_value`, `sort_order`, `created`, `updated`)
SELECT
  d.`product_id`,
  LEFT(
    COALESCE(
      NULLIF(TRIM(d.`placeholder`), ''),
      CONCAT(
        UPPER(LEFT(REPLACE(d.`input_name`, '_', ' '), 1)),
        SUBSTRING(REPLACE(d.`input_name`, '_', ' '), 2)
      )
    ),
    120
  ),
  LEFT(d.`input_value`, 500),
  d.`id`,
  @now,
  @now
FROM `tbl_product_details` d
WHERE d.`input_name` NOT REGEXP '^[0-5]$'
  AND d.`input_name` NOT IN (
    'video_platform', 'original_video_link', 'embed_video_link', 'brand'
  )
  AND d.`input_value` IS NOT NULL
  AND TRIM(d.`input_value`) <> ''
  AND LOWER(TRIM(d.`input_value`)) <> 'null'
  AND NOT EXISTS (
    SELECT 1 FROM `tbl_product_spec` s
    WHERE s.`product` = d.`product_id`
      AND s.`spec_label` = LEFT(
        COALESCE(
          NULLIF(TRIM(d.`placeholder`), ''),
          CONCAT(
            UPPER(LEFT(REPLACE(d.`input_name`, '_', ' '), 1)),
            SUBSTRING(REPLACE(d.`input_name`, '_', ' '), 2)
          )
        ),
        120
      )
  );

-- Video embed (single row per product when present)
INSERT INTO `tbl_product_spec` (`product`, `spec_label`, `spec_value`, `sort_order`, `created`, `updated`)
SELECT
  d.`product_id`,
  'Video',
  LEFT(d.`input_value`, 500),
  9990,
  @now,
  @now
FROM `tbl_product_details` d
WHERE d.`input_name` = 'embed_video_link'
  AND d.`input_value` IS NOT NULL
  AND TRIM(d.`input_value`) <> ''
  AND LOWER(TRIM(d.`input_value`)) <> 'null'
  AND NOT EXISTS (
    SELECT 1 FROM `tbl_product_spec` s
    WHERE s.`product` = d.`product_id` AND s.`spec_label` = 'Video'
  );

-- -----------------------------------------------------------------------------
-- 3) Denormalize tbl_product.cover_image from sort_order 0
-- -----------------------------------------------------------------------------
UPDATE `tbl_product` p
INNER JOIN `tbl_product_image` i ON i.`product` = p.`product` AND i.`sort_order` = 0
SET p.`cover_image` = i.`file_name`
WHERE p.`cover_image` IS NULL OR p.`cover_image` = '';

-- Fallback: any lowest sort_order image
UPDATE `tbl_product` p
INNER JOIN (
  SELECT `product`, MIN(`sort_order`) AS `so`
  FROM `tbl_product_image`
  GROUP BY `product`
) x ON x.`product` = p.`product`
INNER JOIN `tbl_product_image` i ON i.`product` = x.`product` AND i.`sort_order` = x.`so`
SET p.`cover_image` = i.`file_name`
WHERE p.`cover_image` IS NULL OR p.`cover_image` = '';

-- -----------------------------------------------------------------------------
-- 4) Denormalize tbl_product.business + category_id from legacy tables
-- -----------------------------------------------------------------------------
UPDATE `tbl_product` p
INNER JOIN (
  SELECT ps.`product`, ps.`business`
  FROM `tbl_product_shop` ps
  INNER JOIN (
    SELECT `product`, MIN(`id`) AS `min_id`
    FROM `tbl_product_shop`
    WHERE `status` = 1
    GROUP BY `product`
  ) pick ON pick.`product` = ps.`product` AND pick.`min_id` = ps.`id`
) src ON src.`product` = p.`product`
SET p.`business` = src.`business`
WHERE p.`business` IS NULL OR p.`business` = '';

UPDATE `tbl_product`
SET `category_id` = CAST(NULLIF(TRIM(`sub_cat`), '') AS UNSIGNED)
WHERE (`category_id` IS NULL OR `category_id` = 0)
  AND `sub_cat` REGEXP '^[0-9]+$';

-- -----------------------------------------------------------------------------
-- 5) Enable simple specs on all categories (legacy inputs column kept for rollback)
-- Shops → tbl_business_location: run 008_migrate_shops_to_locations.sql next.
-- -----------------------------------------------------------------------------
UPDATE `tbl_category` SET `use_simple_specs` = 1;

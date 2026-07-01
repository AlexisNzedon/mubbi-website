-- =============================================================================
-- Shops → business locations (no more tbl_shop for new features)
-- Run AFTER 005_migrate_data_v2.sql (or after 004 if 005 not run yet — run both).
-- Preserves every shop row as at least one location; dedupes same state+lga+town.
-- =============================================================================

SET NAMES utf8mb4;
SET @now = UNIX_TIMESTAMP();

-- -----------------------------------------------------------------------------
-- 1) Import active shops into tbl_business_location
--    location id: LOC-{shop numeric tail} keeps traceability
-- -----------------------------------------------------------------------------
INSERT INTO `tbl_business_location` (
  `location`, `business`, `state`, `lga`, `town`, `address`, `phone`,
  `is_primary`, `status`, `legacy_shop`, `created`, `updated`
)
SELECT
  CONCAT('LOC-', SUBSTRING(s.`shop`, 5)) AS `location`,
  s.`business`,
  TRIM(s.`state`),
  TRIM(s.`lga`),
  NULLIF(TRIM(s.`town`), ''),
  NULLIF(TRIM(s.`address`), ''),
  NULLIF(TRIM(s.`phone`), ''),
  0,
  CASE WHEN s.`status` = 1 THEN 1 ELSE 0 END,
  s.`shop`,
  CAST(NULLIF(TRIM(s.`created`), '') AS UNSIGNED),
  CAST(NULLIF(TRIM(s.`updated`), '') AS UNSIGNED)
FROM `tbl_shop` s
WHERE TRIM(s.`state`) <> ''
  AND TRIM(s.`lga`) <> ''
  AND NOT EXISTS (
    SELECT 1 FROM `tbl_business_location` bl
    WHERE bl.`legacy_shop` = s.`shop`
  )
ON DUPLICATE KEY UPDATE
  `address` = COALESCE(VALUES(`address`), `tbl_business_location`.`address`),
  `phone` = COALESCE(VALUES(`phone`), `tbl_business_location`.`phone`),
  `updated` = @now;

-- Merge duplicate places (same business + state + lga + town): keep lowest id
UPDATE `tbl_business_location` bl
INNER JOIN (
  SELECT `business`, `state`, `lga`, COALESCE(`town`, '') AS `town_key`, MIN(`id`) AS `keep_id`
  FROM `tbl_business_location`
  GROUP BY `business`, `state`, `lga`, COALESCE(`town`, '')
  HAVING COUNT(*) > 1
) d ON d.`business` = bl.`business`
  AND d.`state` = bl.`state`
  AND d.`lga` = bl.`lga`
  AND COALESCE(bl.`town`, '') = d.`town_key`
  AND bl.`id` <> d.`keep_id`
SET bl.`status` = 0, bl.`updated` = @now;

-- -----------------------------------------------------------------------------
-- 2) Primary location per business (first active shop by id)
-- -----------------------------------------------------------------------------
UPDATE `tbl_business_location` bl
INNER JOIN (
  SELECT s.`business`, MIN(bl2.`id`) AS `loc_id`
  FROM `tbl_shop` s
  INNER JOIN `tbl_business_location` bl2 ON bl2.`legacy_shop` = s.`shop` AND bl2.`status` = 1
  WHERE s.`status` = 1
  GROUP BY s.`business`
) pick ON pick.`loc_id` = bl.`id`
SET bl.`is_primary` = 1;

UPDATE `tbl_business` b
INNER JOIN `tbl_business_location` bl ON bl.`business` = b.`business` AND bl.`is_primary` = 1
SET b.`primary_location` = bl.`location`;

-- -----------------------------------------------------------------------------
-- 3) Business-level pay_on_delivery / free_shipping (from primary shop)
-- -----------------------------------------------------------------------------
UPDATE `tbl_business` b
INNER JOIN `tbl_business_location` bl ON bl.`business` = b.`business` AND bl.`is_primary` = 1
INNER JOIN `tbl_shop` s ON s.`shop` = bl.`legacy_shop`
SET
  b.`pay_on_delivery` = COALESCE(s.`pay_on_delivery`, 1),
  b.`free_shipping` = COALESCE(s.`free_shipping`, 0),
  b.`payment_method` = COALESCE(NULLIF(TRIM(s.`payment_method`), ''), b.`payment_method`);

-- Fallback: any active shop for businesses still missing primary
UPDATE `tbl_business` b
INNER JOIN (
  SELECT s.`business`, MIN(s.`id`) AS `min_id`
  FROM `tbl_shop` s
  WHERE s.`status` = 1
  GROUP BY s.`business`
) pick ON pick.`business` = b.`business`
INNER JOIN `tbl_shop` s ON s.`business` = pick.`business` AND s.`id` = pick.`min_id`
LEFT JOIN `tbl_business_location` bl ON bl.`legacy_shop` = s.`shop`
SET
  b.`pay_on_delivery` = COALESCE(s.`pay_on_delivery`, b.`pay_on_delivery`, 1),
  b.`free_shipping` = COALESCE(s.`free_shipping`, b.`free_shipping`, 0)
WHERE b.`primary_location` IS NULL OR b.`primary_location` = '';

-- -----------------------------------------------------------------------------
-- 4) Products → business only (drop need for product_shop in new code)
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
  ) x ON x.`product` = ps.`product` AND x.`min_id` = ps.`id`
) src ON src.`product` = p.`product`
SET p.`business` = src.`business`
WHERE p.`business` IS NULL OR p.`business` = '';

-- -----------------------------------------------------------------------------
-- 5) Cart / orders: business + location from legacy shop id
-- -----------------------------------------------------------------------------
UPDATE `tbl_cart` c
INNER JOIN `tbl_shop` s ON s.`shop` = c.`shop`
LEFT JOIN `tbl_business_location` bl ON bl.`legacy_shop` = s.`shop` AND bl.`status` = 1
SET
  c.`business` = s.`business`,
  c.`location` = bl.`location`
WHERE c.`shop` IS NOT NULL AND c.`shop` <> '';

UPDATE `tbl_order` o
INNER JOIN `tbl_shop` s ON s.`shop` = o.`shop`
LEFT JOIN `tbl_business_location` bl ON bl.`legacy_shop` = s.`shop` AND bl.`status` = 1
SET
  o.`business` = s.`business`,
  o.`location` = bl.`location`
WHERE o.`shop` IS NOT NULL AND o.`shop` <> '';

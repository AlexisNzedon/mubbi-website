-- =============================================================================
-- 010 — One business per merchant (dedupe multi-business accounts)
-- =============================================================================
-- Targets users with more than one row in tbl_business (9 users in wajuc_mubbi.sql).
-- For each such user, KEEPS exactly one business and permanently deletes the rest
-- plus all data tied only to the removed businesses.
--
-- KEEP rule (per user):
--   1) status = 1 (active) first
--   2) then status != 3 (not soft-deleted)
--   3) then most product_shop listings
--   4) then earliest created timestamp
--   5) then lowest tbl_business.id
--
-- ⚠️  DESTRUCTIVE. Back up the database before running the EXECUTE section.
-- ⚠️  Orders, chats, carts, and products linked only to removed businesses are deleted.
--
-- Recommended: run SECTION A (preview) first, review output, then SECTION B (execute).
-- Requires MySQL 8+ / MariaDB 10.2+ (window functions). Run after migrations 001–008 if applied.
-- =============================================================================

SET NAMES utf8mb4;
SET @db := DATABASE();

-- -----------------------------------------------------------------------------
-- SECTION A — PREVIEW (safe; no deletes)
-- -----------------------------------------------------------------------------
DROP TEMPORARY TABLE IF EXISTS tmp_biz_rank;
CREATE TEMPORARY TABLE tmp_biz_rank AS
SELECT
  b.id,
  b.business,
  b.`user`,
  b.name,
  b.status,
  b.created,
  COALESCE(ps.cnt, 0) AS product_shop_cnt,
  ROW_NUMBER() OVER (
    PARTITION BY b.`user`
    ORDER BY
      CASE WHEN b.status = 1 THEN 0 WHEN b.status = 3 THEN 2 ELSE 1 END,
      COALESCE(ps.cnt, 0) DESC,
      CAST(b.created AS UNSIGNED) ASC,
      b.id ASC
  ) AS rn
FROM tbl_business b
LEFT JOIN (
  SELECT business, COUNT(*) AS cnt
  FROM tbl_product_shop
  WHERE status <> 3
  GROUP BY business
) ps ON ps.business = b.business
WHERE b.`user` IN (
  SELECT `user` FROM tbl_business GROUP BY `user` HAVING COUNT(*) > 1
);

SELECT '=== KEEP (one per user) ===' AS section;
SELECT business, `user`, name, status, product_shop_cnt, created
FROM tmp_biz_rank
WHERE rn = 1
ORDER BY `user`;

SELECT '=== DELETE (extras) ===' AS section;
SELECT business, `user`, name, status, product_shop_cnt, created
FROM tmp_biz_rank
WHERE rn > 1
ORDER BY `user`, rn;

SELECT '=== Counts to delete ===' AS section;
SELECT
  (SELECT COUNT(*) FROM tmp_biz_rank WHERE rn > 1) AS businesses,
  (SELECT COUNT(*) FROM tbl_shop s
     INNER JOIN tmp_biz_rank d ON d.business = s.business AND d.rn > 1) AS shops,
  (SELECT COUNT(DISTINCT ps.product) FROM tbl_product_shop ps
     INNER JOIN tmp_biz_rank d ON d.business = ps.business AND d.rn > 1) AS product_shop_rows,
  (SELECT COUNT(*) FROM tbl_chat c
     INNER JOIN tmp_biz_rank d ON d.business = c.business AND d.rn > 1) AS chats;

DROP TEMPORARY TABLE IF EXISTS tmp_biz_rank;

-- =============================================================================
-- SECTION B — EXECUTE (uncomment the block below after reviewing SECTION A)
-- =============================================================================
/*
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;

-- Rank & split keep vs drop
DROP TEMPORARY TABLE IF EXISTS tmp_biz_rank;
CREATE TEMPORARY TABLE tmp_biz_rank AS
SELECT
  b.id,
  b.business,
  b.`user`,
  b.name,
  b.status,
  b.created,
  COALESCE(ps.cnt, 0) AS product_shop_cnt,
  ROW_NUMBER() OVER (
    PARTITION BY b.`user`
    ORDER BY
      CASE WHEN b.status = 1 THEN 0 WHEN b.status = 3 THEN 2 ELSE 1 END,
      COALESCE(ps.cnt, 0) DESC,
      CAST(b.created AS UNSIGNED) ASC,
      b.id ASC
  ) AS rn
FROM tbl_business b
LEFT JOIN (
  SELECT business, COUNT(*) AS cnt
  FROM tbl_product_shop
  WHERE status <> 3
  GROUP BY business
) ps ON ps.business = b.business
WHERE b.`user` IN (
  SELECT `user` FROM tbl_business GROUP BY `user` HAVING COUNT(*) > 1
);

DROP TEMPORARY TABLE IF EXISTS tmp_keep_business;
CREATE TEMPORARY TABLE tmp_keep_business AS
SELECT business, `user` FROM tmp_biz_rank WHERE rn = 1;

DROP TEMPORARY TABLE IF EXISTS tmp_drop_business;
CREATE TEMPORARY TABLE tmp_drop_business AS
SELECT business, `user` FROM tmp_biz_rank WHERE rn > 1;

DROP TEMPORARY TABLE IF EXISTS tmp_drop_shop;
CREATE TEMPORARY TABLE tmp_drop_shop AS
SELECT s.shop, s.business
FROM tbl_shop s
INNER JOIN tmp_drop_business d ON d.business = s.business;

DROP TEMPORARY TABLE IF EXISTS tmp_drop_location;
CREATE TEMPORARY TABLE tmp_drop_location (
  location VARCHAR(20) PRIMARY KEY,
  business VARCHAR(20) NOT NULL
);

SET @has_bl := (
  SELECT COUNT(*) FROM information_schema.tables
  WHERE table_schema = @db AND table_name = 'tbl_business_location'
);
SET @sql_bl := IF(@has_bl > 0,
  'INSERT INTO tmp_drop_location (location, business)
   SELECT bl.location, bl.business
   FROM tbl_business_location bl
   INNER JOIN tmp_drop_business d ON d.business = bl.business',
  'SELECT 1');
PREPARE stmt_bl FROM @sql_bl;
EXECUTE stmt_bl;
DEALLOCATE PREPARE stmt_bl;

-- Products: listed only under dropped businesses (no listing on kept business)
DROP TEMPORARY TABLE IF EXISTS tmp_drop_product;
CREATE TEMPORARY TABLE tmp_drop_product (
  product VARCHAR(20) PRIMARY KEY
);

INSERT INTO tmp_drop_product (product)
SELECT DISTINCT ps.product
FROM tbl_product_shop ps
INNER JOIN tmp_drop_business d ON d.business = ps.business
WHERE NOT EXISTS (
  SELECT 1
  FROM tbl_product_shop ps2
  INNER JOIN tmp_keep_business k ON k.business = ps2.business AND k.`user` = d.`user`
  WHERE ps2.product = ps.product
);

SET @has_pbiz := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'tbl_product' AND column_name = 'business'
);
SET @sql_pbiz := IF(@has_pbiz > 0,
  'INSERT IGNORE INTO tmp_drop_product (product)
   SELECT p.product FROM tbl_product p
   INNER JOIN tmp_drop_business d ON d.business = p.business',
  'SELECT 1');
PREPARE stmt_pbiz FROM @sql_pbiz;
EXECUTE stmt_pbiz;
DEALLOCATE PREPARE stmt_pbiz;

-- Clear primary_location on KEPT business if it pointed at a removed location
SET @sql_pl := IF(@has_bl > 0,
  'UPDATE tbl_business b
   INNER JOIN tmp_keep_business k ON k.business = b.business
   SET b.primary_location = NULL
   WHERE b.primary_location IN (SELECT location FROM tmp_drop_location)',
  'SELECT 1');
PREPARE stmt_pl FROM @sql_pl;
EXECUTE stmt_pl;
DEALLOCATE PREPARE stmt_pl;

-- Orders (via shop and optional v2 business/location)
DELETE oci FROM tbl_order_cart_item oci
INNER JOIN tbl_order o ON o.order_id = oci.order_id
INNER JOIN tmp_drop_shop ds ON ds.shop = o.shop;

DELETE o FROM tbl_order o
INNER JOIN tmp_drop_shop ds ON ds.shop = o.shop;

SET @has_obiz := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'tbl_order' AND column_name = 'business'
);
SET @sql_obiz := IF(@has_obiz > 0,
  'DELETE o FROM tbl_order o INNER JOIN tmp_drop_business d ON d.business = o.business',
  'SELECT 1');
PREPARE stmt_obiz FROM @sql_obiz;
EXECUTE stmt_obiz;
DEALLOCATE PREPARE stmt_obiz;

SET @sql_oloc := IF(@has_obiz > 0 AND @has_bl > 0,
  'DELETE o FROM tbl_order o INNER JOIN tmp_drop_location dl ON dl.location = o.location',
  'SELECT 1');
PREPARE stmt_oloc FROM @sql_oloc;
EXECUTE stmt_oloc;
DEALLOCATE PREPARE stmt_oloc;

-- Cart / wishlist lines for dropped shops
DELETE c FROM tbl_cart c
INNER JOIN tmp_drop_shop ds ON ds.shop = c.shop;

SET @has_cbiz := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'tbl_cart' AND column_name = 'business'
);
SET @sql_cbiz := IF(@has_cbiz > 0,
  'DELETE c FROM tbl_cart c INNER JOIN tmp_drop_business d ON d.business = c.business',
  'SELECT 1');
PREPARE stmt_cbiz FROM @sql_cbiz;
EXECUTE stmt_cbiz;
DEALLOCATE PREPARE stmt_cbiz;

SET @sql_cloc := IF(@has_cbiz > 0 AND @has_bl > 0,
  'DELETE c FROM tbl_cart c INNER JOIN tmp_drop_location dl ON dl.location = c.location',
  'SELECT 1');
PREPARE stmt_cloc FROM @sql_cloc;
EXECUTE stmt_cloc;
DEALLOCATE PREPARE stmt_cloc;

-- Messaging & disputes
DELETE c FROM tbl_chat c
INNER JOIN tmp_drop_business d ON d.business = c.business;

DELETE dpt FROM tbl_dispute dpt
INNER JOIN tmp_drop_business db ON db.business = dpt.business;

-- Reviews
DELETE r FROM tbl_reviews r
INNER JOIN tmp_drop_business d ON d.business = r.review_id AND r.type = 'business';

DELETE r FROM tbl_reviews r
INNER JOIN tmp_drop_product p ON p.product = r.review_id AND r.type = 'product';

-- Shipment rates per dropped shop
DELETE sh FROM tbl_shipment sh
INNER JOIN tmp_drop_shop ds ON ds.shop = sh.shop;

-- Marketer referrals tied to dropped business
DELETE mr FROM tbl_marketer_referrals mr
INNER JOIN tmp_drop_business d ON d.business = mr.business_id;

-- Sub-accounts (Paystack etc.)
DELETE sa FROM tbl_sub_accounts sa
INNER JOIN tmp_drop_business d ON d.business = sa.business;

-- Business followers & policies (if migrated)
SET @has_bf := (
  SELECT COUNT(*) FROM information_schema.tables
  WHERE table_schema = @db AND table_name = 'tbl_business_follow'
);
SET @sql_bf := IF(@has_bf > 0,
  'DELETE f FROM tbl_business_follow f INNER JOIN tmp_drop_business d ON d.business = f.business',
  'SELECT 1');
PREPARE stmt_bf FROM @sql_bf;
EXECUTE stmt_bf;
DEALLOCATE PREPARE stmt_bf;

SET @has_bp := (
  SELECT COUNT(*) FROM information_schema.tables
  WHERE table_schema = @db AND table_name = 'tbl_business_policy'
);
SET @sql_bp := IF(@has_bp > 0,
  'DELETE p FROM tbl_business_policy p INNER JOIN tmp_drop_business d ON d.business = p.business',
  'SELECT 1');
PREPARE stmt_bp FROM @sql_bp;
EXECUTE stmt_bp;
DEALLOCATE PREPARE stmt_bp;

-- Product children then products
DELETE pd FROM tbl_product_details pd
INNER JOIN tmp_drop_product p ON p.product = pd.product_id;

SET @has_pi := (
  SELECT COUNT(*) FROM information_schema.tables
  WHERE table_schema = @db AND table_name = 'tbl_product_image'
);
SET @sql_pi := IF(@has_pi > 0,
  'DELETE i FROM tbl_product_image i INNER JOIN tmp_drop_product p ON p.product = i.product',
  'SELECT 1');
PREPARE stmt_pi FROM @sql_pi;
EXECUTE stmt_pi;
DEALLOCATE PREPARE stmt_pi;

SET @has_ps := (
  SELECT COUNT(*) FROM information_schema.tables
  WHERE table_schema = @db AND table_name = 'tbl_product_spec'
);
SET @sql_ps := IF(@has_ps > 0,
  'DELETE s FROM tbl_product_spec s INNER JOIN tmp_drop_product p ON p.product = s.product',
  'SELECT 1');
PREPARE stmt_ps FROM @sql_ps;
EXECUTE stmt_ps;
DEALLOCATE PREPARE stmt_ps;

DELETE ps FROM tbl_product_shop ps
INNER JOIN tmp_drop_business d ON d.business = ps.business;

DELETE pr FROM tbl_product pr
INNER JOIN tmp_drop_product p ON p.product = pr.product;

-- v2 locations, legacy shops, businesses
SET @sql_dl := IF(@has_bl > 0,
  'DELETE bl FROM tbl_business_location bl INNER JOIN tmp_drop_business d ON d.business = bl.business',
  'SELECT 1');
PREPARE stmt_dl FROM @sql_dl;
EXECUTE stmt_dl;
DEALLOCATE PREPARE stmt_dl;

DELETE s FROM tbl_shop s
INNER JOIN tmp_drop_business d ON d.business = s.business;

DELETE b FROM tbl_business b
INNER JOIN tmp_drop_business d ON d.business = b.business;

COMMIT;
SET FOREIGN_KEY_CHECKS = 1;

-- Post-check: no user should have >1 business
SELECT `user`, COUNT(*) AS business_count
FROM tbl_business
GROUP BY `user`
HAVING COUNT(*) > 1;

DROP TEMPORARY TABLE IF EXISTS tmp_biz_rank;
DROP TEMPORARY TABLE IF EXISTS tmp_keep_business;
DROP TEMPORARY TABLE IF EXISTS tmp_drop_business;
DROP TEMPORARY TABLE IF EXISTS tmp_drop_shop;
DROP TEMPORARY TABLE IF EXISTS tmp_drop_location;
DROP TEMPORARY TABLE IF EXISTS tmp_drop_product;

SELECT 'Dedupe complete.' AS result;
*/

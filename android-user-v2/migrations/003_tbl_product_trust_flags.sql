-- Run once on the Mubbi database (phpMyAdmin / mysql CLI).
-- Product-level trust badges for the buyer app product detail screen.
-- Sellers toggle these per product in the seller app (see migrations/SELLER_APP_TODO.md).
--
-- If you re-run and columns already exist, MySQL will error — skip this file or drop columns first.

ALTER TABLE `tbl_product`
  ADD COLUMN `flag_fast_delivery` tinyint(1) NOT NULL DEFAULT 0
    COMMENT '1 = show Fast delivery trust badge',
  ADD COLUMN `flag_authentic` tinyint(1) NOT NULL DEFAULT 0
    COMMENT '1 = show Authentic trust badge',
  ADD COLUMN `flag_verified` tinyint(1) NOT NULL DEFAULT 0
    COMMENT '1 = show Verified trust badge (product-level, not shop verified)';

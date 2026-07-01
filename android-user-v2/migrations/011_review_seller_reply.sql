-- Seller responses to buyer reviews (shop + product).
-- Run once on the shared Mubbi database.

ALTER TABLE `tbl_reviews`
  ADD COLUMN `seller_reply` TEXT NULL DEFAULT NULL AFTER `review`,
  ADD COLUMN `seller_reply_at` VARCHAR(20) NULL DEFAULT NULL AFTER `seller_reply`;

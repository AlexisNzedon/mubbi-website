-- Seller responses to buyer reviews. Same as android-user-v2/migrations/011_review_seller_reply.sql
-- Run once on the shared Mubbi database.

ALTER TABLE `tbl_reviews`
  ADD COLUMN `seller_reply` TEXT NULL DEFAULT NULL AFTER `review`,
  ADD COLUMN `seller_reply_at` VARCHAR(20) NULL DEFAULT NULL AFTER `seller_reply`;

-- Optional storefront banner: product whose cover image is shown when no banner file is set.
ALTER TABLE `tbl_business`
  ADD COLUMN `banner_product` varchar(32) DEFAULT NULL AFTER `banner`;

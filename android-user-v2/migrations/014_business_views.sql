-- Shop page view counter (product views already on tbl_product.views).
ALTER TABLE `tbl_business`
  ADD COLUMN `views` INT(11) NOT NULL DEFAULT 0 AFTER `status`;

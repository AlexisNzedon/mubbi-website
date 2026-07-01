-- Rename verification fee column: store amount in Naira (not kobo).

ALTER TABLE `tbl_business_verification_config`
  CHANGE COLUMN `price_kobo` `price_ngn` INT UNSIGNED NOT NULL DEFAULT 0;

-- Convert existing kobo values to Naira (skip tiny values already in Naira).
UPDATE `tbl_business_verification_config`
SET `price_ngn` = FLOOR(`price_ngn` / 100)
WHERE `price_ngn` >= 100;

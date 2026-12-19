-- Multi-app AdMob settings (Mubbi Market & Mubbi Merchant) + dynamic placements

CREATE TABLE IF NOT EXISTS `tbl_ad_settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `app_key` VARCHAR(32) NOT NULL DEFAULT 'merchant',
  `setting_key` VARCHAR(50) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_app_setting` (`app_key`, `setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Upgrade existing single-app tbl_ad_settings safely if app_key is missing
SET @has_app_key := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_ad_settings' AND COLUMN_NAME = 'app_key'
);
SET @sql_add_col := IF(@has_app_key = 0,
  'ALTER TABLE `tbl_ad_settings` ADD COLUMN `app_key` VARCHAR(32) NOT NULL DEFAULT ''merchant'' AFTER `id`',
  'SELECT 1'
);
PREPARE stmt FROM @sql_add_col; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_old_idx := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_ad_settings' AND INDEX_NAME = 'setting_key'
);
SET @sql_drop_idx := IF(@has_old_idx > 0,
  'ALTER TABLE `tbl_ad_settings` DROP INDEX `setting_key`',
  'SELECT 1'
);
PREPARE stmt FROM @sql_drop_idx; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_new_idx := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_ad_settings' AND INDEX_NAME = 'uniq_app_setting'
);
SET @sql_add_idx := IF(@has_new_idx = 0,
  'ALTER TABLE `tbl_ad_settings` ADD UNIQUE KEY `uniq_app_setting` (`app_key`, `setting_key`)',
  'SELECT 1'
);
PREPARE stmt FROM @sql_add_idx; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Preserve existing merchant rows and seed missing defaults without overwriting existing DB IDs
INSERT IGNORE INTO `tbl_ad_settings` (`app_key`, `setting_key`, `setting_value`) VALUES
('merchant', 'ads_enabled', '1'),
('merchant', 'test_mode', '1'),
('merchant', 'placement', 'end_of_screen'),
('merchant', 'banner_android_id', 'ca-app-pub-3940256099942544/6300978111'),
('merchant', 'banner_ios_id', 'ca-app-pub-3940256099942544/2934735716'),
('merchant', 'interstitial_enabled', '0'),
('merchant', 'interstitial_android_id', 'ca-app-pub-3940256099942544/1033173712'),
('merchant', 'interstitial_ios_id', 'ca-app-pub-3940256099942544/4411468910'),
('merchant', 'screen_home', '1'),
('merchant', 'screen_products', '1'),
('merchant', 'screen_orders', '1'),
('merchant', 'screen_business', '1'),
('merchant', 'screen_messages', '0'),
('merchant', 'screen_order_detail', '0'),
('merchant', 'screen_settings', '1'),
('merchant', 'screen_global', '0'),
('market', 'ads_enabled', '1'),
('market', 'test_mode', '1'),
('market', 'placement', 'end_of_screen'),
('market', 'banner_android_id', 'ca-app-pub-3940256099942544/6300978111'),
('market', 'banner_ios_id', 'ca-app-pub-3940256099942544/2934735716'),
('market', 'interstitial_enabled', '0'),
('market', 'interstitial_android_id', 'ca-app-pub-3940256099942544/1033173712'),
('market', 'interstitial_ios_id', 'ca-app-pub-3940256099942544/4411468910'),
('market', 'screen_me', '1'),
('market', 'screen_settings', '1'),
('market', 'screen_home', '1'),
('market', 'screen_search', '0'),
('market', 'screen_wishlist', '0'),
('market', 'screen_cart', '0'),
('market', 'screen_products', '0'),
('market', 'screen_product', '0'),
('market', 'screen_businesses', '0'),
('market', 'screen_business', '0'),
('market', 'screen_checkout', '0'),
('market', 'screen_global', '0');

-- Dynamic ad placements table
CREATE TABLE IF NOT EXISTS `tbl_ad_placements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `app_key` VARCHAR(32) NOT NULL,
  `screen_key` VARCHAR(50) NOT NULL,
  `position` VARCHAR(32) NOT NULL DEFAULT 'bottom',
  `format` VARCHAR(32) NOT NULL DEFAULT 'banner',
  `label` VARCHAR(100) NOT NULL DEFAULT '',
  `android_unit_id` VARCHAR(120) NOT NULL DEFAULT '',
  `ios_unit_id` VARCHAR(120) NOT NULL DEFAULT '',
  `repeat_every` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_app_screen` (`app_key`, `screen_key`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

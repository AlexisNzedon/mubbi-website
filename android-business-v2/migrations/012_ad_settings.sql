CREATE TABLE IF NOT EXISTS `tbl_ad_settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(50) NOT NULL UNIQUE,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `tbl_ad_settings` (`setting_key`, `setting_value`) VALUES
('ads_enabled', '1'),
('placement', 'end_of_screen'),
('banner_android_id', 'ca-app-pub-3940256099942544/6300978111'),
('banner_ios_id', 'ca-app-pub-3940256099942544/2934735716'),
('interstitial_enabled', '0'),
('interstitial_android_id', 'ca-app-pub-3940256099942544/1033173712'),
('interstitial_ios_id', 'ca-app-pub-3940256099942544/4411468910'),
('screen_home', '1'),
('screen_products', '1'),
('screen_orders', '1'),
('screen_business', '1')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

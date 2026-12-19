-- AI Settings table
-- Stores separate AI chat and product listing generation configuration.

CREATE TABLE IF NOT EXISTS `tbl_ai_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(64) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Seed with current defaults
INSERT IGNORE INTO `tbl_ai_settings` (`setting_key`, `setting_value`) VALUES
  ('provider', 'gemini'),
  ('api_key', ''),
  ('model', 'gemini-2.0-flash-exp'),
  ('base_url', 'https://generativelanguage.googleapis.com/v1beta'),
  ('show_floating_button', '1'),
  ('daily_quota', '5'),
  ('listing_enabled', '0'),
  ('listing_daily_quota', '15'),
  ('listing_provider', 'anthropic'),
  ('listing_api_key', ''),
  ('listing_model', 'claude-haiku-5-5'),
  ('listing_high_accuracy_model', 'claude-sonnet-5-5'),
  ('listing_base_url', 'https://api.anthropic.com');

CREATE TABLE IF NOT EXISTS `tbl_ai_listing_daily_usage` (
  `user_id` varchar(64) NOT NULL,
  `usage_date` date NOT NULL,
  `generation_count` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`, `usage_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- AI Settings table
-- Stores AI provider configuration (API keys, model, provider, floating button toggle, daily quota)

CREATE TABLE IF NOT EXISTS `tbl_ai_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(64) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Seed with current defaults
INSERT INTO `tbl_ai_settings` (`setting_key`, `setting_value`) VALUES
  ('provider', 'gemini'),
  ('api_key', ''),
  ('model', 'gemini-2.0-flash-exp'),
  ('base_url', 'https://generativelanguage.googleapis.com/v1beta'),
  ('show_floating_button', '1'),
  ('daily_quota', '5')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

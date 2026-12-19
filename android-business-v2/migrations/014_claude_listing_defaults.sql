-- Switch the previous product listing defaults to the requested Claude setup.
-- Keep any administrator-chosen non-default provider/model settings intact.
UPDATE `tbl_ai_settings`
SET `setting_value` = 'anthropic'
WHERE `setting_key` = 'listing_provider' AND `setting_value` = 'gemini';

UPDATE `tbl_ai_settings`
SET `setting_value` = 'claude-haiku-5-5'
WHERE `setting_key` = 'listing_model' AND `setting_value` = 'gemini-2.5-flash';

UPDATE `tbl_ai_settings`
SET `setting_value` = 'claude-sonnet-5-5'
WHERE `setting_key` = 'listing_high_accuracy_model'
  AND (`setting_value` = '' OR `setting_value` IS NULL);

UPDATE `tbl_ai_settings`
SET `setting_value` = 'https://api.anthropic.com'
WHERE `setting_key` = 'listing_base_url'
  AND `setting_value` = 'https://generativelanguage.googleapis.com/v1beta';

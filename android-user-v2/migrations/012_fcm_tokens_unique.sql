-- Max 2 FCM rows per user: one android_user (Market), one android_merchant (Merchant).
-- Same fcm_token string on both rows is OK (one physical device, two apps).

-- Normalize legacy device_type labels.
UPDATE tbl_fcm_tokens SET device_type = 'android_merchant' WHERE device_type IN ('merchant');
UPDATE tbl_fcm_tokens SET device_type = 'android_user' WHERE device_type IN ('user', 'android');

-- Remove duplicate rows (keep highest id per user_id + device_type).
DELETE t1 FROM tbl_fcm_tokens t1
INNER JOIN tbl_fcm_tokens t2
  ON t1.user_id = t2.user_id
  AND t1.device_type = t2.device_type
  AND t1.id < t2.id;

-- Drop stray types (optional: review before running).
-- DELETE FROM tbl_fcm_tokens WHERE device_type NOT IN ('android_user', 'android_merchant');

-- At most one row per app per user.
ALTER TABLE tbl_fcm_tokens
  ADD UNIQUE KEY uniq_user_device (user_id, device_type);

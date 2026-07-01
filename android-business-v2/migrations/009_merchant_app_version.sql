-- Seed merchant app version row (run once on deploy)
INSERT INTO tbl_app_versions (app_type, version_name, version_code, level, message, update_url, force_update, is_active, created_at)
SELECT 'merchant', '1.0.0', 1, 'warning',
       'Welcome to Mubbi Merchant. Keep your app updated for the best experience.',
       'https://play.google.com/store/apps/details?id=com.wajuc.mubbi_merchant',
       0, 1, UNIX_TIMESTAMP()
WHERE NOT EXISTS (
    SELECT 1 FROM tbl_app_versions WHERE app_type = 'merchant' AND version_code = 1 LIMIT 1
);

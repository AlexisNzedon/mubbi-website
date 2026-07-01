-- Post-migration checks (read-only). Run after 005 + 008.

SELECT 'active_shops' AS metric, COUNT(*) AS cnt FROM tbl_shop WHERE status = 1
UNION ALL
SELECT 'business_locations_active', COUNT(*) FROM tbl_business_location WHERE status = 1
UNION ALL
SELECT 'businesses_missing_primary_location', COUNT(*)
FROM tbl_business b
WHERE b.status = 1
  AND (b.primary_location IS NULL OR b.primary_location = '')
  AND EXISTS (SELECT 1 FROM tbl_business_location bl WHERE bl.business = b.business AND bl.status = 1)
UNION ALL
SELECT 'products_missing_business', COUNT(*)
FROM tbl_product p
WHERE p.status = 1 AND (p.business IS NULL OR p.business = '')
UNION ALL
SELECT 'orders_missing_business', COUNT(*)
FROM tbl_order o WHERE o.business IS NULL OR o.business = '';

-- Sample locations per business
SELECT b.name, bl.state, bl.lga, bl.town, bl.is_primary, bl.legacy_shop
FROM tbl_business b
JOIN tbl_business_location bl ON bl.business = b.business AND bl.status = 1
ORDER BY b.name, bl.is_primary DESC
LIMIT 20;

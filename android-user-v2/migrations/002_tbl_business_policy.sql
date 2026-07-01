-- Run once on the Mubbi database (phpMyAdmin / mysql CLI).
-- Per-business shop policies shown on the buyer app (About tab → Shop policies).
-- Sellers manage rows via the seller app (see migrations/SELLER_APP_TODO.md).

CREATE TABLE IF NOT EXISTS `tbl_business_policy` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `business` varchar(64) NOT NULL COMMENT 'tbl_business.business (e.g. BUS-…)',
  `policy_text` varchar(500) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0 COMMENT 'Lower = shown first',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created` int(11) NOT NULL,
  `updated` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_business_active_sort` (`business`, `is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Optional seed example (replace BUSINESS_ID before running):
-- INSERT INTO tbl_business_policy (business, policy_text, sort_order, is_active, created, updated) VALUES
-- ('BUS-EXAMPLE', 'Free returns within 7 days for unopened items', 1, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
-- ('BUS-EXAMPLE', 'Same-day delivery available within Lagos mainland', 2, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
-- ('BUS-EXAMPLE', 'Authenticity guaranteed on every product', 3, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

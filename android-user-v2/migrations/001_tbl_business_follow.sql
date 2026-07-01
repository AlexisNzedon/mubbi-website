-- Run once on the Mubbi database (phpMyAdmin / mysql CLI).
-- Tracks which buyers follow which businesses.

CREATE TABLE IF NOT EXISTS `tbl_business_follow` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user` varchar(64) NOT NULL COMMENT 'tbl_user.unique_id',
  `business` varchar(64) NOT NULL COMMENT 'tbl_business.business',
  `created` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_business` (`user`,`business`),
  KEY `idx_business` (`business`),
  KEY `idx_user` (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

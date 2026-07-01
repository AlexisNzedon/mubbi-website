-- Daily AI question quota per merchant (Mubbi-Seller v2 assistant)
CREATE TABLE IF NOT EXISTS `tbl_ai_daily_usage` (
  `user_id` varchar(64) NOT NULL,
  `usage_date` date NOT NULL,
  `question_count` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`, `usage_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

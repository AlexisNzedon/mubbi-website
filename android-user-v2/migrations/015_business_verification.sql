-- Business verification (shop badge) — run once on wajuc_mubbi

ALTER TABLE `tbl_business`
  ADD COLUMN IF NOT EXISTS `biz_verified` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `verified_at` INT UNSIGNED NULL DEFAULT NULL;

CREATE TABLE IF NOT EXISTS `tbl_business_verification_config` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `is_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `price_ngn` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Verification fee in Naira',
  `currency` VARCHAR(8) NOT NULL DEFAULT 'NGN',
  `auto_approve_mode` ENUM('manual','on_documents','on_payment','on_documents_and_payment') NOT NULL DEFAULT 'manual',
  `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `tbl_business_verification_config` (`id`, `is_enabled`, `price_ngn`, `currency`, `auto_approve_mode`, `updated_at`)
SELECT 1, 0, 0, 'NGN', 'manual', UNIX_TIMESTAMP()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tbl_business_verification_config` WHERE `id` = 1);

CREATE TABLE IF NOT EXISTS `tbl_business_verification_field` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `label` VARCHAR(255) NOT NULL,
  `field_key` VARCHAR(64) NOT NULL,
  `field_type` ENUM('text','textarea','number','date','select','file') NOT NULL DEFAULT 'text',
  `options_json` TEXT NULL,
  `is_required` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `field_key` (`field_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tbl_business_verification_request` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `business` VARCHAR(32) NOT NULL,
  `user_id` VARCHAR(32) NOT NULL,
  `status` ENUM('draft','pending_payment','pending_review','approved','rejected') NOT NULL DEFAULT 'draft',
  `payment_reference` VARCHAR(128) NULL,
  `payment_status` VARCHAR(32) NULL DEFAULT NULL,
  `submitted_at` INT UNSIGNED NULL,
  `reviewed_at` INT UNSIGNED NULL,
  `reviewed_by` VARCHAR(32) NULL,
  `admin_notes` TEXT NULL,
  `auto_approved` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `business` (`business`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tbl_business_verification_answer` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `request_id` INT NOT NULL,
  `field_id` INT NOT NULL,
  `value_text` TEXT NULL,
  `file_path` VARCHAR(512) NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `request_field` (`request_id`,`field_id`),
  KEY `request_id` (`request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

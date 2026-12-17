-- =============================================================================
-- NEX EDU Production -> New LMS Zero-Data-Loss Schema Upgrade Script
-- Generated: 2026-12-11 (100% Additive & Idempotent — ZERO DROP statements)
-- =============================================================================
SET FOREIGN_KEY_CHECKS=0;

-- New table: `api_login_throttles`
CREATE TABLE IF NOT EXISTS `api_login_throttles` (
  `throttle_key` char(64) NOT NULL,
  `failed_attempts` tinyint unsigned NOT NULL DEFAULT '0',
  `last_failed_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`throttle_key`),
  KEY `updated_at` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- New table: `course_media`
CREATE TABLE IF NOT EXISTS `course_media` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_id` int NOT NULL,
  `media_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `video_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_course_media_course` (`course_id`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- New table: `institute_r2_credentials`
CREATE TABLE IF NOT EXISTS `institute_r2_credentials` (
  `admin_id` int NOT NULL,
  `account_id` varchar(120) NOT NULL DEFAULT '',
  `access_key_id` varchar(160) NOT NULL DEFAULT '',
  `secret_access_key` varchar(255) NOT NULL DEFAULT '',
  `bucket_name` varchar(160) NOT NULL DEFAULT '',
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- New table: `material_encryption_keys`
CREATE TABLE IF NOT EXISTS `material_encryption_keys` (
  `material_type` varchar(20) NOT NULL,
  `item_id` int NOT NULL,
  `admin_id` int NOT NULL DEFAULT '0',
  `enc_key` char(64) NOT NULL,
  `enc_iv` char(32) NOT NULL,
  `orig_mime` varchar(100) NOT NULL DEFAULT 'application/pdf',
  `orig_size` bigint NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`material_type`,`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- New table: `media_assets`
CREATE TABLE IF NOT EXISTS `media_assets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_key` varchar(100) NOT NULL DEFAULT 'default',
  `owner_type` varchar(64) NOT NULL,
  `owner_id` varchar(64) NOT NULL,
  `purpose` varchar(64) NOT NULL,
  `storage_path` varchar(512) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `mime_type` varchar(191) NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `checksum_sha256` char(64) DEFAULT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'active',
  `replaced_by_id` bigint unsigned DEFAULT NULL,
  `delete_after` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tenant_key_owner_type_owner_id` (`tenant_key`,`owner_type`,`owner_id`),
  KEY `status_delete_after` (`status`,`delete_after`),
  KEY `checksum_sha256` (`checksum_sha256`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb3;

-- New table: `migrations`
CREATE TABLE IF NOT EXISTS `migrations` (
  `version` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- New table: `notification_deliveries`
CREATE TABLE IF NOT EXISTS `notification_deliveries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_key` char(64) DEFAULT NULL,
  `student_id` int unsigned DEFAULT NULL,
  `device_id` bigint unsigned DEFAULT NULL,
  `batch_id` int unsigned DEFAULT NULL,
  `notification_type` varchar(64) NOT NULL DEFAULT 'general',
  `provider` varchar(24) NOT NULL DEFAULT 'firebase',
  `status` varchar(24) NOT NULL,
  `provider_message_id` varchar(255) DEFAULT NULL,
  `error_code` varchar(96) DEFAULT NULL,
  `payload_hash` char(64) NOT NULL,
  `attempted_at` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `event_key_device_id` (`event_key`,`device_id`),
  KEY `student_id_attempted_at` (`student_id`,`attempted_at`),
  KEY `batch_id_attempted_at` (`batch_id`,`attempted_at`),
  KEY `status_attempted_at` (`status`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- New table: `notification_devices`
CREATE TABLE IF NOT EXISTS `notification_devices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int unsigned NOT NULL,
  `admin_id` int unsigned DEFAULT NULL,
  `token` varchar(512) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `platform` varchar(20) NOT NULL DEFAULT 'android',
  `app_package` varchar(150) DEFAULT NULL,
  `app_version` varchar(32) DEFAULT NULL,
  `device_model` varchar(150) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `last_seen_at` datetime NOT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `token_hash` (`token_hash`),
  KEY `student_id_active` (`student_id`,`active`),
  KEY `admin_id_active` (`admin_id`,`active`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb3;

-- New table: `pdf_view_logs`
CREATE TABLE IF NOT EXISTS `pdf_view_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `pdf_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Type of PDF: book, notes, old_paper, library',
  `pdf_id` int NOT NULL,
  `viewed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_address` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_student_id` (`student_id`),
  KEY `idx_pdf_type` (`pdf_type`),
  KEY `idx_viewed_at` (`viewed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- New table: `soft_copy_entitlements`
CREATE TABLE IF NOT EXISTS `soft_copy_entitlements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int unsigned NOT NULL,
  `product_id` int unsigned NOT NULL,
  `order_id` int unsigned NOT NULL,
  `order_item_id` int unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `download_count` int unsigned NOT NULL DEFAULT '0',
  `last_download_at` datetime DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_item_id` (`order_item_id`),
  KEY `student_id_status` (`student_id`,`status`),
  KEY `product_id_status` (`product_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- New table: `soft_copy_products`
CREATE TABLE IF NOT EXISTS `soft_copy_products` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(191) NOT NULL,
  `description` text,
  `category` varchar(120) DEFAULT NULL,
  `cat_id` int DEFAULT NULL,
  `sub_cat_id` int DEFAULT NULL,
  `cover_image` varchar(512) DEFAULT NULL,
  `storage_path` varchar(512) NOT NULL,
  `external_url` text,
  `original_name` varchar(255) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `checksum_sha256` char(64) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'INR',
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `slug` (`slug`),
  KEY `status_deleted_at` (`status`,`deleted_at`),
  KEY `cat_id` (`cat_id`),
  KEY `sub_cat_id` (`sub_cat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- New table: `video_encryption_keys`
CREATE TABLE IF NOT EXISTS `video_encryption_keys` (
  `video_id` int NOT NULL,
  `admin_id` int NOT NULL DEFAULT '0',
  `enc_key` char(64) NOT NULL,
  `enc_iv` char(32) NOT NULL,
  `orig_mime` varchar(100) NOT NULL DEFAULT 'video/mp4',
  `orig_size` bigint NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`video_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- New table: `video_view_audit`
CREATE TABLE IF NOT EXISTS `video_view_audit` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `action` varchar(24) NOT NULL,
  `student_id` int unsigned DEFAULT NULL,
  `batch_id` int unsigned NOT NULL,
  `video_id` int unsigned DEFAULT NULL,
  `actor_id` int unsigned DEFAULT NULL,
  `details` text,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `batch_id_student_id_created_at` (`batch_id`,`student_id`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb3;

-- New table: `video_view_policies`
CREATE TABLE IF NOT EXISTS `video_view_policies` (
  `batch_id` int unsigned NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT '0',
  `max_views_per_video` int unsigned NOT NULL DEFAULT '0',
  `resume_minutes` smallint unsigned NOT NULL DEFAULT '30',
  `updated_by` int DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- New table: `video_view_student_policies`
CREATE TABLE IF NOT EXISTS `video_view_student_policies` (
  `student_id` int unsigned NOT NULL,
  `batch_id` int unsigned NOT NULL,
  `mode` varchar(12) NOT NULL DEFAULT 'inherit',
  `max_views_per_video` int unsigned NOT NULL DEFAULT '0',
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`student_id`,`batch_id`),
  KEY `batch_id_mode` (`batch_id`,`mode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- New table: `video_view_usage`
CREATE TABLE IF NOT EXISTS `video_view_usage` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int unsigned NOT NULL,
  `batch_id` int unsigned NOT NULL,
  `video_id` int unsigned NOT NULL,
  `views_used` int unsigned NOT NULL DEFAULT '0',
  `session_started_at` datetime DEFAULT NULL,
  `session_expires_at` datetime DEFAULT NULL,
  `session_key_hash` char(64) DEFAULT NULL,
  `reset_generation` int unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_video_view_usage` (`student_id`,`batch_id`,`video_id`),
  KEY `batch_id_student_id` (`batch_id`,`student_id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb3;

-- New table: `website_enquiries`
CREATE TABLE IF NOT EXISTS `website_enquiries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_enquiry_created` (`created_at`),
  KEY `idx_enquiry_ip` (`ip_hash`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- New columns on existing production tables (safe idempotent procedure)
DROP PROCEDURE IF EXISTS _nex_add_col_if_missing;
DELIMITER //
CREATE PROCEDURE _nex_add_col_if_missing(IN p_table VARCHAR(64), IN p_col VARCHAR(64), IN p_def TEXT)
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_col) THEN
    SET @s = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_col, '` ', p_def);
    PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;
END //
DELIMITER ;

CALL _nex_add_col_if_missing('courses', 'promo_video_url', 'varchar(500) NULL DEFAULT NULL');
CALL _nex_add_col_if_missing('devices', 'token_hash', 'varchar(64) NULL DEFAULT NULL');
CALL _nex_add_col_if_missing('homeworks', 'title', 'varchar(255) NOT NULL DEFAULT ''''');
CALL _nex_add_col_if_missing('homeworks', 'topic', 'varchar(255) NOT NULL DEFAULT ''''');
CALL _nex_add_col_if_missing('homeworks', 'file_name', 'varchar(255) NULL DEFAULT NULL');
CALL _nex_add_col_if_missing('homeworks', 'status', 'tinyint(1) NOT NULL DEFAULT ''1''');
CALL _nex_add_col_if_missing('order_items', 'item_type', 'varchar(24) NOT NULL DEFAULT ''course''');
CALL _nex_add_col_if_missing('order_items', 'soft_copy_product_id', 'int NULL DEFAULT NULL');
CALL _nex_add_col_if_missing('student_doubts_class', 'attachment', 'varchar(255) NOT NULL DEFAULT ''''');
CALL _nex_add_col_if_missing('student_doubts_class', 'attachment_type', 'varchar(20) NOT NULL DEFAULT ''''');
CALL _nex_add_col_if_missing('students', 'token_hash', 'char(64) NULL DEFAULT NULL');

DROP PROCEDURE IF EXISTS _nex_add_col_if_missing;
SET FOREIGN_KEY_CHECKS=1;

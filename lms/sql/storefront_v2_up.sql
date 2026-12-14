-- ============================================================
-- storefront_v2_up.sql
-- Nex EDU public storefront — phase 1 schema
-- ------------------------------------------------------------
-- Builds on top of the existing `course_orders` + `courses`
-- columns added by application/helpers/storefront_helper.php
-- (sell_online, online_sale_price, enroll_batch_ids, the four
-- offer_/price_ pairs).  This file adds the catalog metadata,
-- devices add-on, shipping, blog, coupons, webhook log, SPA
-- token table, order_no sequence and per-enrollment overrides.
--
-- The same DDL is also applied idempotently at runtime by
-- application/helpers/storefront_v2_helper.php so it self-heals
-- when the new API or admin Sales pages are first hit.
-- ============================================================

-- ------------------------------------------------------------
-- 1) Courses — catalog metadata, devices add-on, shipping mode
-- ------------------------------------------------------------
ALTER TABLE `courses`
  ADD COLUMN `slug`              VARCHAR(160) NULL,
  ADD COLUMN `short_description` VARCHAR(500) NULL,
  ADD COLUMN `long_description`  TEXT NULL,
  ADD COLUMN `cat_id`            INT(11) NULL,
  ADD COLUMN `sub_cat_id`        INT(11) NULL,
  ADD COLUMN `mrp`               DECIMAL(12,2) NULL,
  ADD COLUMN `sale_price`        DECIMAL(12,2) NULL,
  ADD COLUMN `is_published`      TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN `seo_title`         VARCHAR(180) NULL,
  ADD COLUMN `seo_description`   VARCHAR(300) NULL,
  ADD COLUMN `seo_keywords`      VARCHAR(255) NULL,
  ADD COLUMN `created_at`        TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN `updated_at`        TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  ADD COLUMN `offer_extra_devices`  TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN `extra_devices_count`  INT(11) NOT NULL DEFAULT 0,
  ADD COLUMN `price_extra_devices`  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN `book_shipping_modes` VARCHAR(40) NOT NULL DEFAULT 'self_pickup,home_delivery'
    COMMENT 'CSV of allowed: self_pickup, home_delivery';

ALTER TABLE `courses` ADD UNIQUE KEY `uniq_courses_slug` (`slug`);
CREATE INDEX `idx_courses_published` ON `courses` (`is_published`, `cat_id`, `sub_cat_id`);

-- ------------------------------------------------------------
-- 2) Per-enrollment overrides (validity extension + extra modes)
-- ------------------------------------------------------------
ALTER TABLE `sudent_batchs`
  ADD COLUMN `valid_until`  DATE NULL COMMENT 'Per-enrollment validity override',
  ADD COLUMN `access_modes` VARCHAR(80) NULL COMMENT 'CSV: online,offline,recorded';

-- ------------------------------------------------------------
-- 3) course_orders — extend with order_no + filterable columns
-- ------------------------------------------------------------
ALTER TABLE `course_orders`
  ADD COLUMN `order_no`        VARCHAR(20) NULL COMMENT 'NEX-YYYY-NNNNNN',
  ADD COLUMN `coupon_code`     VARCHAR(40) NULL,
  ADD COLUMN `discount`        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN `tax`             DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN `subtotal`        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN `delivery_mode`   ENUM('self_pickup','home_delivery','none') NOT NULL DEFAULT 'none',
  ADD COLUMN `gateway_status`  VARCHAR(40) NULL,
  ADD COLUMN `client_ip`       VARCHAR(45) NULL,
  ADD COLUMN `user_agent`      VARCHAR(255) NULL,
  ADD COLUMN `notes`           TEXT NULL,
  ADD COLUMN `updated_at`      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

ALTER TABLE `course_orders` ADD UNIQUE KEY `uniq_order_no` (`order_no`);
CREATE INDEX `idx_course_orders_status_created` ON `course_orders` (`status`, `created_at`);
CREATE INDEX `idx_course_orders_delivery` ON `course_orders` (`delivery_mode`, `created_at`);

-- ------------------------------------------------------------
-- 3.5) course_addons (4 types)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `course_addons` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `course_id` INT(11) NOT NULL,
  `type` ENUM('mode','book','validity','device') NOT NULL,
  `sku`   VARCHAR(64) NULL,
  `label` VARCHAR(180) NOT NULL,
  `price` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `quantity` INT(11) NOT NULL DEFAULT 0,
  `meta_json` TEXT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_course_type` (`course_id`, `type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ------------------------------------------------------------
-- 3.6) orders (multi-line storefront orders)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `order_no` VARCHAR(20) NOT NULL,
  `student_id` INT(11) NULL,
  `email` VARCHAR(160) NULL,
  `phone` VARCHAR(32) NULL,
  `name` VARCHAR(160) NULL,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `discount` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `tax`      DECIMAL(12,2) NOT NULL DEFAULT 0,
  `shipping_amount` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `total`    DECIMAL(12,2) NOT NULL DEFAULT 0,
  `currency` VARCHAR(8) NOT NULL DEFAULT 'INR',
  `coupon_code` VARCHAR(40) NULL,
  `status` ENUM('pending','paid','failed','cancelled','refunded') NOT NULL DEFAULT 'pending',
  `delivery_mode` ENUM('self_pickup','home_delivery','none') NOT NULL DEFAULT 'none',
  `gateway` VARCHAR(20) NOT NULL DEFAULT 'zoho',
  `gateway_payment_id` VARCHAR(120) NULL,
  `gateway_session_id` VARCHAR(120) NULL,
  `client_ip` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_order_no_v2` (`order_no`),
  KEY `idx_orders_student` (`student_id`),
  KEY `idx_orders_status_created` (`status`, `created_at`),
  KEY `idx_orders_delivery` (`delivery_mode`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `order_id` INT(11) NOT NULL,
  `course_id` INT(11) NOT NULL,
  `course_name` VARCHAR(200) NOT NULL,
  `course_slug` VARCHAR(200) NULL,
  `mode` VARCHAR(20) NULL,
  `qty` INT(11) NOT NULL DEFAULT 1,
  `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `addons_total` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `line_total` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `selections_json` TEXT NULL,
  `enroll_batch_ids` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order` (`order_id`),
  KEY `idx_course` (`course_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `order_addons` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `order_id` INT(11) NOT NULL,
  `order_item_id` INT(11) NOT NULL,
  `course_addon_id` INT(11) NULL,
  `type` ENUM('mode','book','validity','device') NOT NULL,
  `label` VARCHAR(180) NOT NULL,
  `qty` INT(11) NOT NULL DEFAULT 1,
  `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `total` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `meta_json` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order` (`order_id`),
  KEY `idx_item` (`order_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `order_id` INT(11) NOT NULL,
  `gateway` VARCHAR(20) NOT NULL DEFAULT 'zoho',
  `gateway_payment_id` VARCHAR(120) NULL,
  `gateway_session_id` VARCHAR(120) NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `currency` VARCHAR(8) NOT NULL DEFAULT 'INR',
  `status` VARCHAR(40) NOT NULL DEFAULT 'pending',
  `failure_code` VARCHAR(40) NULL,
  `failure_message` VARCHAR(500) NULL,
  `payload_json` MEDIUMTEXT NULL,
  `received_at` DATETIME NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_payments_order` (`order_id`),
  KEY `idx_payments_pid` (`gateway_payment_id`),
  KEY `idx_payments_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ------------------------------------------------------------
-- 4) Order shipping (only used when delivery_mode = home_delivery
--    OR self_pickup with pickup_location populated)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_shipping` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `order_id` INT(11) NOT NULL,
  `mode` ENUM('self_pickup','home_delivery') NOT NULL,
  `pickup_location` VARCHAR(160) NULL,
  `recipient_name` VARCHAR(120) NULL,
  `phone` VARCHAR(32) NULL,
  `address_line1` VARCHAR(180) NULL,
  `address_line2` VARCHAR(180) NULL,
  `city` VARCHAR(100) NULL,
  `state` VARCHAR(100) NULL,
  `pincode` VARCHAR(12) NULL,
  `country` VARCHAR(2) NOT NULL DEFAULT 'IN',
  `courier` VARCHAR(80) NULL,
  `tracking_no` VARCHAR(80) NULL,
  `shipped_at` DATETIME NULL,
  `delivered_at` DATETIME NULL,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_id` (`order_id`),
  KEY `idx_mode_status` (`mode`, `shipped_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ------------------------------------------------------------
-- 5) Webhook events (idempotency + audit)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `webhook_events` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `provider` VARCHAR(20) NOT NULL,
  `event_id` VARCHAR(120) NOT NULL,
  `signature` VARCHAR(255) NULL,
  `headers_json` MEDIUMTEXT NULL,
  `payload_json` MEDIUMTEXT NULL,
  `verified` TINYINT(1) NOT NULL DEFAULT 0,
  `processed` TINYINT(1) NOT NULL DEFAULT 0,
  `error` TEXT NULL,
  `received_at` DATETIME NOT NULL,
  `processed_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_provider_event` (`provider`, `event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ------------------------------------------------------------
-- 6) Order sequence (race-free order_no per prefix per year)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_sequence` (
  `prefix` VARCHAR(8)  NOT NULL,
  `year`   INT(11)     NOT NULL,
  `seq`    INT(11)     NOT NULL DEFAULT 0,
  PRIMARY KEY (`prefix`, `year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ------------------------------------------------------------
-- 7) Coupons
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(40) NOT NULL,
  `type` ENUM('flat','percent') NOT NULL DEFAULT 'flat',
  `value` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `min_subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `max_discount` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `valid_from` DATE NULL,
  `valid_to`   DATE NULL,
  `max_redemptions` INT(11) NOT NULL DEFAULT 0,
  `redeemed_count`  INT(11) NOT NULL DEFAULT 0,
  `applies_to` ENUM('all','course','category') NOT NULL DEFAULT 'all',
  `applies_ids` VARCHAR(255) NULL COMMENT 'CSV of ids when applies_to in (course,category)',
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ------------------------------------------------------------
-- 8) Blog
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `blog_categories` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `description` VARCHAR(500) NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `blog_tags` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `blog_posts` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `slug`  VARCHAR(220) NOT NULL,
  `excerpt` VARCHAR(500) NULL,
  `content_html` MEDIUMTEXT NULL,
  `content_md`   MEDIUMTEXT NULL,
  `cover_image`  VARCHAR(255) NULL,
  `author_id`    INT(11) NULL,
  `blog_category_id` INT(11) NULL,
  `status`       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  `published_at` DATETIME NULL,
  `seo_title`       VARCHAR(180) NULL,
  `seo_description` VARCHAR(300) NULL,
  `seo_keywords`    VARCHAR(255) NULL,
  `view_count`   INT(11) NOT NULL DEFAULT 0,
  `created_at`   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_slug` (`slug`),
  KEY `idx_status_pub` (`status`, `published_at`),
  KEY `idx_category` (`blog_category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `blog_post_tags` (
  `post_id` INT(11) NOT NULL,
  `tag_id`  INT(11) NOT NULL,
  PRIMARY KEY (`post_id`, `tag_id`),
  KEY `idx_tag_id` (`tag_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ------------------------------------------------------------
-- 9) SPA bearer tokens (separate from students.token used by app)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `student_api_tokens` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `student_id` INT(11) NOT NULL,
  `token` CHAR(64) NOT NULL,
  `source` ENUM('web_spa','app','admin') NOT NULL DEFAULT 'web_spa',
  `expires_at`   DATETIME NULL,
  `last_used_at` DATETIME NULL,
  `created_at`   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_token` (`token`),
  KEY `idx_student`  (`student_id`),
  KEY `idx_expires`  (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ------------------------------------------------------------
-- 10) Storefront defaults (general_settings is key/velue_text)
-- ------------------------------------------------------------
INSERT IGNORE INTO `general_settings` (`key_text`, `velue_text`) VALUES
  ('storefront_order_prefix',          'NEX'),
  ('book_pickup_location',             'Girish Park, Kolkata, WB'),
  ('storefront_public_url',            'https://www.nexedu.org'),
  ('zoho_payments_webhook_secret',     ''),
  ('zoho_payments_webhook_token',      ''),
  ('storefront_currency',              'INR'),
  ('storefront_tax_percent',           '0'),
  ('storefront_invoice_business_name', 'NEX Edu Classes'),
  ('storefront_invoice_address',       'Girish Park, Kolkata, WB'),
  ('storefront_invoice_gstin',         '');

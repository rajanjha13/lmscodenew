<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Storefront v2 schema + utilities.
 *
 * Mirrors the pattern of `storefront_helper.php` (auto-applies schema
 * via DB introspection on first use) but for the v2 catalog/blog/
 * orders extensions described in the plan.
 *
 * Safe to call on every request that touches the storefront API,
 * the admin Sales pages, or course CRUD.
 */

if (!function_exists('storefront_v2_ensure_schema')) {
    function storefront_v2_ensure_schema($CI)
    {
        $db = $CI->db;
        if (!$db->table_exists('courses')) {
            return;
        }

        // ---- 1) courses extensions -------------------------------------------------
        $cols = array_flip($db->list_fields('courses'));
        $course_extra = array(
            'slug'                 => "VARCHAR(160) NULL",
            'short_description'    => "VARCHAR(500) NULL",
            'long_description'     => "TEXT NULL",
            'cat_id'               => "INT(11) NULL",
            'sub_cat_id'           => "INT(11) NULL",
            'mrp'                  => "DECIMAL(12,2) NULL",
            'sale_price'           => "DECIMAL(12,2) NULL",
            'is_published'         => "TINYINT(1) NOT NULL DEFAULT 0",
            'seo_title'            => "VARCHAR(180) NULL",
            'seo_description'      => "VARCHAR(300) NULL",
            'seo_keywords'         => "VARCHAR(255) NULL",
            'created_at'           => "TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP",
            'updated_at'           => "TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
            'offer_extra_devices'  => "TINYINT(1) NOT NULL DEFAULT 0",
            'extra_devices_count'  => "INT(11) NOT NULL DEFAULT 0",
            'price_extra_devices'  => "DECIMAL(12,2) NOT NULL DEFAULT 0.00",
            'book_shipping_modes'  => "VARCHAR(40) NOT NULL DEFAULT 'self_pickup,home_delivery'",
            // v3 — flexible add-on groups (custom checkbox / dropdown sets) authored
            // from the new course editor. Persisted as JSON so the LMS can ship
            // arbitrary structures without further schema migrations.
            'addon_groups_json'    => "MEDIUMTEXT NULL",
            'highlights_json'      => "TEXT NULL",
            'curriculum_json'      => "TEXT NULL",
            'instructor_name'      => "VARCHAR(160) NULL",
            'instructor_bio'       => "TEXT NULL",
            'instructor_photo'     => "VARCHAR(255) NULL",
            'language'             => "VARCHAR(60) NULL",
            'level'                => "VARCHAR(40) NULL",
            // When the course's hard-copy book add-on is enabled AND this is
            // set, the storefront checkout will silently flip delivery_mode to
            // `home_delivery` and require the buyer to fill a shipping address.
            // Lets admins decide per-course whether the books need to be
            // couriered (textbooks) or self-pickup is fine (workbooks etc.).
            'requires_delivery_address' => "TINYINT(1) NOT NULL DEFAULT 0",
            // WooCommerce-style: `digital` = online-only (no physical fulfilment);
            // `shippable` = may include hard-copy books / couriered items.
            'fulfillment_type'       => "VARCHAR(20) NOT NULL DEFAULT 'shippable'",
            // Added to cart shipping when buyer chooses home delivery for hard-copy add-ons (per course; order uses max across lines).
            'physical_home_delivery_fee' => "DECIMAL(12,2) NOT NULL DEFAULT 0.00",
            // Flat per-enrollment fee (e.g. payment convenience) — added to line subtotal, not shipping.
            'convenience_fee'            => "DECIMAL(12,2) NOT NULL DEFAULT 0.00",
            'enroll_batch_ids'           => "TEXT NULL",
            'is_contact_only'            => "TINYINT(1) NOT NULL DEFAULT 0",
            'contact_url'                => "VARCHAR(500) NULL",
            'contact_button_label'       => "VARCHAR(80) NULL",
        );
        foreach ($course_extra as $col => $ddl) {
            $cur = array_flip($db->list_fields('courses'));
            if (!isset($cur[$col])) {
                $db->query("ALTER TABLE `courses` ADD `" . $col . "` " . $ddl);
            }
        }
        storefront_v2_safe_index($db, 'courses', 'uniq_courses_slug', "ALTER TABLE `courses` ADD UNIQUE KEY `uniq_courses_slug` (`slug`)");
        storefront_v2_safe_index($db, 'courses', 'idx_courses_published', "CREATE INDEX `idx_courses_published` ON `courses` (`is_published`, `cat_id`, `sub_cat_id`)");

        // Legacy LMS "course schedule" fields removed from admin — drop DB columns
        // when still present (safe, idempotent; one ALTER per column).
        $legacy_course_cols = array('start_date', 'end_date', 'course_duration', 'class_size', 'time_duration');
        foreach ($legacy_course_cols as $lc) {
            if ($db->field_exists($lc, 'courses')) {
                $db->query('ALTER TABLE `courses` DROP COLUMN `' . $lc . '`');
            }
        }

        // ---- 2) sudent_batchs per-enrollment overrides ----------------------------
        if ($db->table_exists('sudent_batchs')) {
            $sbcols = array_flip($db->list_fields('sudent_batchs'));
            if (!isset($sbcols['valid_until'])) {
                $db->query("ALTER TABLE `sudent_batchs` ADD `valid_until` DATE NULL COMMENT 'Per-enrollment validity override'");
            }
            if (!isset($sbcols['access_modes'])) {
                $db->query("ALTER TABLE `sudent_batchs` ADD `access_modes` VARCHAR(80) NULL COMMENT 'CSV: online,offline,recorded'");
            }
        }

        // ---- 3) course_orders extensions -----------------------------------------
        if ($db->table_exists('course_orders')) {
            $oc = array_flip($db->list_fields('course_orders'));
            $order_extra = array(
                'order_no'        => "VARCHAR(20) NULL",
                'coupon_code'     => "VARCHAR(40) NULL",
                'discount'        => "DECIMAL(12,2) NOT NULL DEFAULT 0.00",
                'tax'             => "DECIMAL(12,2) NOT NULL DEFAULT 0.00",
                'subtotal'        => "DECIMAL(12,2) NOT NULL DEFAULT 0.00",
                'delivery_mode'   => "ENUM('self_pickup','home_delivery','none') NOT NULL DEFAULT 'none'",
                'gateway_status'  => "VARCHAR(40) NULL",
                'client_ip'       => "VARCHAR(45) NULL",
                'user_agent'      => "VARCHAR(255) NULL",
                'notes'           => "TEXT NULL",
                'updated_at'      => "TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
            );
            foreach ($order_extra as $col => $ddl) {
                $cur = array_flip($db->list_fields('course_orders'));
                if (!isset($cur[$col])) {
                    $db->query("ALTER TABLE `course_orders` ADD `" . $col . "` " . $ddl);
                }
            }
            storefront_v2_safe_index($db, 'course_orders', 'uniq_order_no', "ALTER TABLE `course_orders` ADD UNIQUE KEY `uniq_order_no` (`order_no`)");
            storefront_v2_safe_index($db, 'course_orders', 'idx_course_orders_status_created', "CREATE INDEX `idx_course_orders_status_created` ON `course_orders` (`status`, `created_at`)");
            storefront_v2_safe_index($db, 'course_orders', 'idx_course_orders_delivery', "CREATE INDEX `idx_course_orders_delivery` ON `course_orders` (`delivery_mode`, `created_at`)");
        }

        // ---- 3.5) course_addons (4 types) ----------------------------------------
        if (!$db->table_exists('course_addons')) {
            $db->query("CREATE TABLE IF NOT EXISTS `course_addons` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }

        // ---- 3.5b) course_variants (WooCommerce style) ---------------------------
        if (!$db->table_exists('course_variants')) {
            $db->query("CREATE TABLE IF NOT EXISTS `course_variants` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `course_id` INT(11) NOT NULL,
                `title` VARCHAR(200) NOT NULL,
                `price` DECIMAL(12,2) NOT NULL DEFAULT 0,
                `discount` DECIMAL(12,2) NOT NULL DEFAULT 0,
                `enroll_batch_ids` TEXT NULL COMMENT 'JSON array of batch ids for this variant',
                `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_course_id` (`course_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        } else {
            // Self-heal: add any column that is missing from an existing table.
            $cols = array();
            $res = $db->query("SHOW COLUMNS FROM `course_variants`")->result_array();
            foreach ($res as $c) { $cols[] = $c['Field']; }

            // core columns — must all exist
            if (!in_array('course_id', $cols, true)) {
                $db->query("ALTER TABLE `course_variants` ADD `course_id` INT(11) NOT NULL DEFAULT 0 AFTER `id`");
            }
            if (!in_array('title', $cols, true)) {
                $db->query("ALTER TABLE `course_variants` ADD `title` VARCHAR(200) NOT NULL DEFAULT '' AFTER `course_id`");
            }
            if (!in_array('price', $cols, true)) {
                $db->query("ALTER TABLE `course_variants` ADD `price` DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER `title`");
            }
            if (!in_array('discount', $cols, true)) {
                $db->query("ALTER TABLE `course_variants` ADD `discount` DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER `price`");
            }
            if (!in_array('enroll_batch_ids', $cols, true)) {
                $db->query("ALTER TABLE `course_variants` ADD `enroll_batch_ids` TEXT NULL AFTER `discount`");
            }
            if (!in_array('created_at', $cols, true)) {
                $db->query("ALTER TABLE `course_variants` ADD `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP");
            }
            if (!in_array('updated_at', $cols, true)) {
                $db->query("ALTER TABLE `course_variants` ADD `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
            }
        }


        // ---- 3.6) orders / order_items / order_addons / payments -----------------
        if (!$db->table_exists('orders')) {
            $db->query("CREATE TABLE IF NOT EXISTS `orders` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `order_no` VARCHAR(20) NOT NULL,
                `student_id` INT(11) NULL,
                `email` VARCHAR(160) NULL,
                `phone` VARCHAR(32) NULL,
                `name` VARCHAR(160) NULL,
                `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0,
                `discount` DECIMAL(12,2) NOT NULL DEFAULT 0,
                `tax` DECIMAL(12,2) NOT NULL DEFAULT 0,
                `shipping_amount` DECIMAL(12,2) NOT NULL DEFAULT 0,
                `total` DECIMAL(12,2) NOT NULL DEFAULT 0,
                `currency` VARCHAR(8) NOT NULL DEFAULT 'INR',
                `coupon_code` VARCHAR(40) NULL,
                `status` ENUM('pending','paid','failed','cancelled','refunded') NOT NULL DEFAULT 'pending',
                `delivery_mode` ENUM('self_pickup','home_delivery','none') NOT NULL DEFAULT 'none',
                `gateway` VARCHAR(20) NOT NULL DEFAULT 'zoho',
                `gateway_payment_id` VARCHAR(120) NULL,
                `gateway_session_id` VARCHAR(120) NULL,
                `razorpay_order_id` VARCHAR(120) NULL,
                `view_token` CHAR(40) NULL,
                `client_ip` VARCHAR(45) NULL,
                `user_agent` VARCHAR(255) NULL,
                `notes` TEXT NULL,
                `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                `expires_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_order_no` (`order_no`),
                KEY `idx_student` (`student_id`),
                KEY `idx_view_token` (`view_token`),
                KEY `idx_status_created` (`status`, `created_at`),
                KEY `idx_delivery` (`delivery_mode`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }
        if (!$db->table_exists('order_items')) {
            $db->query("CREATE TABLE IF NOT EXISTS `order_items` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `order_id` INT(11) NOT NULL,
                `course_id` INT(11) NOT NULL,
                `course_name` VARCHAR(200) NOT NULL,
                `course_slug` VARCHAR(200) NULL,
                `mode` VARCHAR(20) NULL COMMENT 'live | recorded | offline',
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }
        if (!$db->table_exists('order_addons')) {
            $db->query("CREATE TABLE IF NOT EXISTS `order_addons` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `order_id` INT(11) NOT NULL,
                `order_item_id` INT(11) NOT NULL,
                `course_addon_id` INT(11) NULL,
                `type` ENUM('mode','book','validity','device','convenience') NOT NULL,
                `label` VARCHAR(180) NOT NULL,
                `qty` INT(11) NOT NULL DEFAULT 1,
                `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0,
                `total` DECIMAL(12,2) NOT NULL DEFAULT 0,
                `meta_json` TEXT NULL,
                `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_order` (`order_id`),
                KEY `idx_item` (`order_item_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }
        // Existing installs: widen `order_addons.type` for per-line convenience fees.
        if ($db->table_exists('order_addons')) {
            $col = $db->query("SHOW COLUMNS FROM `order_addons` LIKE 'type'")->row_array();
            $t = isset($col['Type']) ? (string) $col['Type'] : '';
            if ($t !== '' && stripos($t, 'convenience') === false) {
                $db->query("ALTER TABLE `order_addons` MODIFY `type` ENUM('mode','book','validity','device','convenience') NOT NULL");
            }
        }
        if (!$db->table_exists('payments')) {
            $db->query("CREATE TABLE IF NOT EXISTS `payments` (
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
                KEY `idx_order` (`order_id`),
                KEY `idx_gateway_pid` (`gateway_payment_id`),
                KEY `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }

        // ---- 4) order_shipping ----------------------------------------------------
        if (!$db->table_exists('order_shipping')) {
            $db->query("CREATE TABLE IF NOT EXISTS `order_shipping` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }

        // ---- 5) webhook_events ----------------------------------------------------
        if (!$db->table_exists('webhook_events')) {
            $db->query("CREATE TABLE IF NOT EXISTS `webhook_events` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }

        // ---- 6) order_sequence ----------------------------------------------------
        if (!$db->table_exists('order_sequence')) {
            $db->query("CREATE TABLE IF NOT EXISTS `order_sequence` (
                `prefix` VARCHAR(8) NOT NULL,
                `year`   INT(11) NOT NULL,
                `seq`    INT(11) NOT NULL DEFAULT 0,
                PRIMARY KEY (`prefix`, `year`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }

        // ---- 7) coupons — see storefront_v2_upgrade_coupons_schema() + block 8c
        // (A legacy duplicate CREATE used to run here and collide with the v2 schema.)

        // ---- 8) blog --------------------------------------------------------------
        if (!$db->table_exists('blog_categories')) {
            $db->query("CREATE TABLE IF NOT EXISTS `blog_categories` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(120) NOT NULL,
                `slug` VARCHAR(160) NOT NULL,
                `description` VARCHAR(500) NULL,
                `status` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_slug` (`slug`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }
        if (!$db->table_exists('blog_tags')) {
            $db->query("CREATE TABLE IF NOT EXISTS `blog_tags` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(80) NOT NULL,
                `slug` VARCHAR(120) NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_slug` (`slug`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }
        if (!$db->table_exists('blog_posts')) {
            $db->query("CREATE TABLE IF NOT EXISTS `blog_posts` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }
        if (!$db->table_exists('blog_post_tags')) {
            $db->query("CREATE TABLE IF NOT EXISTS `blog_post_tags` (
                `post_id` INT(11) NOT NULL,
                `tag_id`  INT(11) NOT NULL,
                PRIMARY KEY (`post_id`, `tag_id`),
                KEY `idx_tag_id` (`tag_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }

        // ---- 8b) home_gallery_items ----------------------------------------------
        // Two-gallery image board for the public home page:
        //   gallery_key='featured'     → 16:9 YouTube-thumbnail style
        //   gallery_key='achievements' → 4:3  Instagram-style grid
        // Both are admin-managed via /admin/home-gallery.
        if (!$db->table_exists('home_gallery_items')) {
            $db->query("CREATE TABLE IF NOT EXISTS `home_gallery_items` (
                `id`          INT(11) NOT NULL AUTO_INCREMENT,
                `gallery_key` VARCHAR(32) NOT NULL,
                `title`       VARCHAR(200) DEFAULT NULL,
                `caption`     TEXT DEFAULT NULL,
                `image`       VARCHAR(255) NOT NULL,
                `link_url`    VARCHAR(500) DEFAULT NULL,
                `sort_order`  INT(11) NOT NULL DEFAULT 0,
                `is_active`   TINYINT(1) NOT NULL DEFAULT 1,
                `created_at`  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at`  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_gallery_active` (`gallery_key`, `is_active`, `sort_order`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        // ---- 8c) coupons + redemptions -------------------------------------------
        if (!$db->table_exists('coupons')) {
            $db->query("CREATE TABLE IF NOT EXISTS `coupons` (
                `id`              INT(11) NOT NULL AUTO_INCREMENT,
                `code`            VARCHAR(40) NOT NULL,
                `description`     VARCHAR(200) NULL,
                `type`            ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
                `value`           DECIMAL(10,2) NOT NULL DEFAULT 0,
                `max_discount`    DECIMAL(10,2) NOT NULL DEFAULT 0,
                `min_subtotal`    DECIMAL(10,2) NOT NULL DEFAULT 0,
                `max_redemptions` INT(11) NOT NULL DEFAULT 0,
                `max_per_user`    INT(11) NOT NULL DEFAULT 0,
                `redeemed_count`  INT(11) NOT NULL DEFAULT 0,
                `valid_from`      DATE NULL,
                `valid_to`        DATE NULL,
                `status`          TINYINT(1) NOT NULL DEFAULT 1,
                `created_at`      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at`      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_code` (`code`),
                KEY `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }
        if (!$db->table_exists('coupon_redemptions')) {
            $db->query("CREATE TABLE IF NOT EXISTS `coupon_redemptions` (
                `id`           INT(11) NOT NULL AUTO_INCREMENT,
                `coupon_id`    INT(11) NOT NULL,
                `coupon_code`  VARCHAR(40) NOT NULL,
                `order_id`     INT(11) NOT NULL,
                `student_id`   INT(11) NULL,
                `discount`     DECIMAL(10,2) NOT NULL DEFAULT 0,
                `redeemed_at`  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_order` (`order_id`),
                KEY `idx_coupon`  (`coupon_id`),
                KEY `idx_student` (`student_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }

        storefront_v2_upgrade_coupons_schema($db);
        storefront_v2_upgrade_orders_schema($db);

        // ---- 9) student_api_tokens ------------------------------------------------
        if (!$db->table_exists('student_api_tokens')) {
            $db->query("CREATE TABLE IF NOT EXISTS `student_api_tokens` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }

        // ---- 9.5) student_payment_history ----------------------------------------
        if (!$db->table_exists('student_payment_history')) {
            $db->query("CREATE TABLE IF NOT EXISTS `student_payment_history` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `student_id` INT(11) NOT NULL,
                `batch_id` INT(11) NOT NULL,
                `mode` VARCHAR(50) DEFAULT 'offline',
                `transaction_id` VARCHAR(190) DEFAULT NULL,
                `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `admin_id` INT(11) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_student` (`student_id`),
                KEY `idx_batch` (`batch_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }

        // ---- 10) default settings -------------------------------------------------
        $defaults = array(
            'storefront_order_prefix'          => 'ORD',
            'book_pickup_location'             => '',
            'storefront_public_url'            => rtrim(base_url(), '/'),
            'zoho_payments_webhook_secret'     => '',
            'zoho_payments_webhook_token'      => '',
            'storefront_currency'              => 'INR',
            'storefront_tax_percent'           => '0',
            'storefront_invoice_business_name' => 'Online Academy',
            'storefront_invoice_address'       => '',
            'storefront_invoice_gstin'         => '',
        );
        foreach ($defaults as $k => $v) {
            $row = $CI->db_model->select_data('id', 'general_settings', array('key_text' => $k), 1);
            if (empty($row)) {
                $CI->db_model->insert_data('general_settings', array(
                    'key_text' => $k,
                    'velue_text' => $v,
                ));
            }
        }

        // ---- 11) dashboard analytics index optimizations --------------------------
        if ($db->table_exists('student_video_progress')) {
            storefront_v2_safe_index($db, 'student_video_progress', 'idx_progress_updated_at', "CREATE INDEX `idx_progress_updated_at` ON `student_video_progress` (`updated_at`)");
            storefront_v2_safe_index($db, 'student_video_progress', 'idx_progress_student_id', "CREATE INDEX `idx_progress_student_id` ON `student_video_progress` (`student_id`)");
        }
        if ($db->table_exists('mock_result')) {
            storefront_v2_safe_index($db, 'mock_result', 'idx_mock_paper_pct', "CREATE INDEX `idx_mock_paper_pct` ON `mock_result` (`paper_id`, `percentage`)");
        }
        if ($db->table_exists('devices')) {
            storefront_v2_safe_index($db, 'devices', 'idx_devices_web_student', "CREATE INDEX `idx_devices_web_student` ON `devices` (`is_web`, `student_id`)");
        }
        if ($db->table_exists('orders')) {
            storefront_v2_safe_index($db, 'orders', 'idx_orders_created_status', "CREATE INDEX `idx_orders_created_status` ON `orders` (`created_at`, `status`)");
        }
    }
}

if (!function_exists('storefront_v2_upgrade_orders_schema')) {
    /**
     * Add columns the storefront learned to write *after* the `orders` table
     * was first created on the host. We do this lazily (every API request that
     * touches the storefront triggers the heal) so existing installs upgrade
     * without anyone running a migration.
     *
     * Currently:
     *   - `view_token`: opaque random key returned by /checkout/create. Lets a
     *     guest buyer poll their own order from the /return page without
     *     leaking other people's orders. Also used by /checkout/retry so a
     *     buyer can resume a failed/cancelled payment without re-authing.
     *   - `expires_at`: when a pending order is auto-cancelled (so admin
     *     dashboards stop filling up with abandoned carts).
     *   - `razorpay_order_id`: server-created Razorpay Order id for API checkout.
     */
    function storefront_v2_upgrade_orders_schema($db)
    {
        if (!$db->table_exists('orders')) return;
        $cols = array_flip($db->list_fields('orders'));
        if (!isset($cols['razorpay_order_id'])) {
            $db->query("ALTER TABLE `orders` ADD COLUMN `razorpay_order_id` VARCHAR(120) NULL AFTER `gateway_session_id`");
            $cols = array_flip($db->list_fields('orders'));
        }
        if (!isset($cols['view_token'])) {
            $after = isset($cols['razorpay_order_id']) ? 'razorpay_order_id' : 'gateway_session_id';
            $db->query("ALTER TABLE `orders` ADD COLUMN `view_token` CHAR(40) NULL AFTER `" . $after . "`");
            $db->query("ALTER TABLE `orders` ADD INDEX `idx_view_token` (`view_token`)");
        }
        if (!isset($cols['expires_at'])) {
            $db->query("ALTER TABLE `orders` ADD COLUMN `expires_at` DATETIME NULL AFTER `updated_at`");
        }
    }
}

if (!function_exists('storefront_v2_upgrade_coupons_schema')) {
    /**
     * Align legacy `coupons` tables (older installs) with the storefront v2 schema
     * expected by Admin coupons, Ajaxcall::coupon_save, and Order_model.
     */
    function storefront_v2_upgrade_coupons_schema($db)
    {
        if (!$db->table_exists('coupons')) {
            return;
        }
        $coupon_cols = array(
            'description'     => "ADD COLUMN `description` VARCHAR(200) NULL",
            'value'           => "ADD COLUMN `value` DECIMAL(10,2) NOT NULL DEFAULT 0",
            'max_discount'    => "ADD COLUMN `max_discount` DECIMAL(10,2) NOT NULL DEFAULT 0",
            'min_subtotal'    => "ADD COLUMN `min_subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0",
            'max_redemptions' => "ADD COLUMN `max_redemptions` INT(11) NOT NULL DEFAULT 0",
            'max_per_user'    => "ADD COLUMN `max_per_user` INT(11) NOT NULL DEFAULT 0",
            'redeemed_count'  => "ADD COLUMN `redeemed_count` INT(11) NOT NULL DEFAULT 0",
            'valid_from'      => "ADD COLUMN `valid_from` DATE NULL",
            'valid_to'        => "ADD COLUMN `valid_to` DATE NULL",
            'status'          => "ADD COLUMN `status` TINYINT(1) NOT NULL DEFAULT 1",
            'created_at'      => "ADD COLUMN `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP",
            'updated_at'      => "ADD COLUMN `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
        );
        foreach ($coupon_cols as $col => $fragment) {
            $fields = array_flip($db->list_fields('coupons'));
            if (!isset($fields[$col])) {
                $db->query('ALTER TABLE `coupons` ' . $fragment);
            }
        }
        $fields = array_flip($db->list_fields('coupons'));
        if (!isset($fields['type'])) {
            $db->query("ALTER TABLE `coupons` ADD COLUMN `type` ENUM('percent','fixed') NOT NULL DEFAULT 'percent'");
        } else {
            // Widen to VARCHAR, normalize legacy ENUM values (e.g. flat → fixed), then tighten.
            $db->query('ALTER TABLE `coupons` MODIFY `type` VARCHAR(32) NOT NULL DEFAULT \'percent\'');
            $db->query("UPDATE `coupons` SET `type` = 'fixed' WHERE LOWER(TRIM(`type`)) IN ('flat','amount','rupee','inr','rs','fixed_amount')");
            $db->query("UPDATE `coupons` SET `type` = 'percent' WHERE `type` NOT IN ('percent','fixed') OR `type` IS NULL OR TRIM(`type`) = ''");
            $db->query("ALTER TABLE `coupons` MODIFY `type` ENUM('percent','fixed') NOT NULL DEFAULT 'percent'");
        }
        storefront_v2_safe_index($db, 'coupons', 'uniq_code', "ALTER TABLE `coupons` ADD UNIQUE KEY `uniq_code` (`code`)");
    }
}

if (!function_exists('storefront_v2_safe_index')) {
    function storefront_v2_safe_index($db, $table, $index_name, $sql)
    {
        $rows = $db->query("SHOW INDEX FROM `" . $table . "` WHERE Key_name = " . $db->escape($index_name))->result_array();
        if (empty($rows)) {
            $db->query($sql);
        }
    }
}

if (!function_exists('storefront_v2_next_order_no')) {
    /**
     * Race-free generator for human-friendly order numbers.
     * Uses an UPSERT + SELECT against the order_sequence table.
     *
     * @return string e.g. "NEX-2026-000123"
     */
    function storefront_v2_next_order_no($CI, $prefix = null)
    {
        storefront_v2_ensure_schema($CI);
        if ($prefix === null || $prefix === '') {
            $prefix = storefront_gs($CI, 'storefront_order_prefix', 'NEX');
        }
        $prefix = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string) $prefix));
        if ($prefix === '') {
            $prefix = 'NEX';
        }
        $year = (int) date('Y');

        $CI->db->query("INSERT INTO `order_sequence` (`prefix`,`year`,`seq`) VALUES (" . $CI->db->escape($prefix) . "," . $year . ", 1) ON DUPLICATE KEY UPDATE `seq` = `seq` + 1");
        $row = $CI->db->query("SELECT `seq` FROM `order_sequence` WHERE `prefix` = " . $CI->db->escape($prefix) . " AND `year` = " . $year)->row_array();
        $seq = !empty($row['seq']) ? (int) $row['seq'] : 1;

        return $prefix . '-' . $year . '-' . str_pad((string) $seq, 6, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('storefront_v2_csv_to_array')) {
    function storefront_v2_csv_to_array($csv)
    {
        $csv = trim((string) $csv);
        if ($csv === '') {
            return array();
        }
        $parts = array_map('trim', explode(',', $csv));
        $out = array();
        foreach ($parts as $p) {
            if ($p !== '') {
                $out[] = $p;
            }
        }
        return array_values(array_unique($out));
    }
}

if (!function_exists('storefront_v2_array_to_csv')) {
    function storefront_v2_array_to_csv($arr)
    {
        if (!is_array($arr)) {
            return '';
        }
        $clean = array();
        foreach ($arr as $v) {
            $v = trim((string) $v);
            if ($v !== '') {
                $clean[] = $v;
            }
        }
        return implode(',', array_values(array_unique($clean)));
    }
}

if (!function_exists('storefront_v2_make_slug')) {
    function storefront_v2_make_slug($text, $maxLen = 160)
    {
        $text = (string) $text;
        $text = preg_replace('~[^\\pL0-9]+~u', '-', $text);
        $text = trim($text, '-');
        if (function_exists('iconv')) {
            $iconv = @iconv('utf-8', 'us-ascii//TRANSLIT//IGNORE', $text);
            if ($iconv !== false) {
                $text = $iconv;
            }
        }
        $text = strtolower($text);
        $text = preg_replace('~[^-a-z0-9]+~', '', $text);
        $text = preg_replace('~-+~', '-', $text);
        $text = trim($text, '-');
        if ($text === '') {
            $text = 'item-' . substr(md5(uniqid('', true)), 0, 8);
        }
        if (strlen($text) > $maxLen) {
            $text = substr($text, 0, $maxLen);
            $text = trim($text, '-');
        }
        return $text;
    }
}

if (!function_exists('storefront_v2_unique_slug')) {
    /**
     * Returns a slug that does not already exist in $table.$column.
     * Optionally excludes a given id (for edits).
     */
    function storefront_v2_unique_slug($CI, $base, $table, $column = 'slug', $excludeId = 0)
    {
        $base = storefront_v2_make_slug($base);
        $slug = $base;
        $i = 2;
        while (true) {
            $where = $CI->db->escape($slug);
            $excl  = $excludeId > 0 ? (' AND `id` <> ' . (int) $excludeId) : '';
            $row = $CI->db->query("SELECT `id` FROM `" . $table . "` WHERE `" . $column . "` = " . $where . $excl . " LIMIT 1")->row_array();
            if (empty($row)) {
                return $slug;
            }
            $slug = $base . '-' . $i;
            $i++;
            if ($i > 999) {
                return $base . '-' . substr(md5(uniqid('', true)), 0, 6);
            }
        }
        return $base;
    }
}

if (!function_exists('storefront_v2_sanitize_addon_groups')) {
    /**
     * Validate / normalize the dynamic add-on group structure that the new course
     * editor sends as a single JSON blob. Returns a clean array (or empty array)
     * ready to be json_encode'd into `courses.addon_groups_json`.
     *
     * Shape:
     *  [
     *    {
     *      id: "g1",                      // stable client id
     *      label: "Choose your delivery", // shown to buyers
     *      help: "...",                   // optional helper text
     *      type: "single" | "multi",      // single = one-of (radio/dropdown), multi = many (checkboxes)
     *      required: true|false,          // only meaningful for "single"
     *      sort_order: 0,
     *      options: [
     *        { id, label, price_delta, sku, default_selected, sort_order }
     *      ]
     *    }
     *  ]
     */
    function storefront_v2_sanitize_addon_groups($input)
    {
        if (is_string($input)) {
            $input = json_decode($input, true);
        }
        if (!is_array($input)) {
            return array();
        }
        $clean = array();
        $gix = 0;
        foreach ($input as $g) {
            if (!is_array($g)) continue;
            $label = trim((string) (isset($g['label']) ? $g['label'] : ''));
            if ($label === '') continue;
            $type = strtolower((string) (isset($g['type']) ? $g['type'] : 'multi'));
            if (!in_array($type, array('single', 'multi'), true)) {
                $type = 'multi';
            }
            $required = (int) (!empty($g['required']) ? 1 : 0);
            $help = trim((string) (isset($g['help']) ? $g['help'] : ''));
            $dep_g = trim((string) (isset($g['depends_on_group_id']) ? $g['depends_on_group_id'] : ''));
            $dep_o = trim((string) (isset($g['depends_on_option_id']) ? $g['depends_on_option_id'] : ''));
            $sort = isset($g['sort_order']) ? (int) $g['sort_order'] : $gix;
            $opts = isset($g['options']) && is_array($g['options']) ? $g['options'] : array();
            $clean_opts = array();
            $oix = 0;
            foreach ($opts as $o) {
                if (!is_array($o)) continue;
                $olabel = trim((string) (isset($o['label']) ? $o['label'] : ''));
                if ($olabel === '') continue;
                $clean_opts[] = array(
                    'id'                => isset($o['id']) && $o['id'] !== '' ? (string) $o['id'] : 'o' . ($oix + 1),
                    'label'             => $olabel,
                    'price_delta'       => isset($o['price_delta']) ? round((float) $o['price_delta'], 2) : 0,
                    'sku'               => isset($o['sku']) ? substr((string) $o['sku'], 0, 64) : '',
                    'default_selected'  => !empty($o['default_selected']) ? 1 : 0,
                    'sort_order'        => isset($o['sort_order']) ? (int) $o['sort_order'] : $oix,
                );
                $oix++;
            }
            if (empty($clean_opts)) continue;

            // For single-choice required groups, ensure exactly one default; pick first if none.
            if ($type === 'single' && $required) {
                $hasDefault = false;
                foreach ($clean_opts as $co) { if ($co['default_selected']) { $hasDefault = true; break; } }
                if (!$hasDefault) {
                    $clean_opts[0]['default_selected'] = 1;
                }
            }

            $clean[] = array(
                'id'         => isset($g['id']) && $g['id'] !== '' ? (string) $g['id'] : 'g' . ($gix + 1),
                'label'      => $label,
                'help'       => $help,
                'type'       => $type,
                'required'   => $required,
                'sort_order' => $sort,
                'options'    => $clean_opts,
                '_dep_g'     => $dep_g,
                '_dep_o'     => $dep_o,
            );
            $gix++;
        }
        usort($clean, function ($a, $b) { return ($a['sort_order'] - $b['sort_order']); });

        $n = count($clean);
        for ($i = 0; $i < $n; $i++) {
            $dep_g = isset($clean[$i]['_dep_g']) ? trim((string) $clean[$i]['_dep_g']) : '';
            $dep_o = isset($clean[$i]['_dep_o']) ? trim((string) $clean[$i]['_dep_o']) : '';
            unset($clean[$i]['_dep_g'], $clean[$i]['_dep_o']);
            $clean[$i]['depends_on_group_id'] = '';
            $clean[$i]['depends_on_option_id'] = '';
            if ($dep_g === '' || $dep_o === '' || $i === 0) {
                continue;
            }
            $ok = false;
            for ($j = 0; $j < $i; $j++) {
                if ($clean[$j]['id'] !== $dep_g) {
                    continue;
                }
                if ($clean[$j]['type'] !== 'single') {
                    continue;
                }
                foreach ($clean[$j]['options'] as $co) {
                    if ($co['id'] === $dep_o) {
                        $ok = true;
                        break 2;
                    }
                }
            }
            if ($ok) {
                $clean[$i]['depends_on_group_id'] = $dep_g;
                $clean[$i]['depends_on_option_id'] = $dep_o;
            }
        }

        return $clean;
    }
}

if (!function_exists('storefront_v2_option_looks_like_physical_book')) {
    /**
     * Whether an add-on option represents a shippable hard-copy book / kit line.
     * Kept in sync with Order_model pick heuristics.
     *
     * @param array      $option Sanitized option row
     * @param array|null $group  Parent group (for label heuristics)
     */
    function storefront_v2_option_looks_like_physical_book(array $option, $group = null)
    {
        $oid = strtolower(trim((string) (isset($option['id']) ? $option['id'] : '')));
        $sku = strtolower(trim((string) (isset($option['sku']) ? $option['sku'] : '')));
        $lbl = strtolower(trim((string) (isset($option['label']) ? $option['label'] : '')));
        $pd  = isset($option['price_delta']) ? (float) $option['price_delta'] : 0.0;

        if (in_array($oid, array('book', 'book_hardcopy', 'hard_copy', 'hardcopy', 'books', 'hardcopy_books', 'study_books', 'hard-copy'), true)) {
            return true;
        }
        if ($sku === 'book_hardcopy' || $sku === 'book' || strpos($sku, 'book_hard') === 0) {
            return true;
        }
        if ((strpos($lbl, 'hard') !== false && strpos($lbl, 'copy') !== false)
            || (strpos($lbl, 'hard') !== false && strpos($lbl, 'book') !== false)) {
            return true;
        }
        $gl = '';
        if (is_array($group)) {
            $gl = strtolower((string) (isset($group['label']) ? $group['label'] : '') . ' ' . (string) (isset($group['id']) ? $group['id'] : ''));
        }
        if ($pd > 0 && $gl !== '') {
            $bookish = (strpos($gl, 'book') !== false)
                || (strpos($gl, 'hard') !== false && strpos($gl, 'copy') !== false)
                || (strpos($gl, 'study') !== false && strpos($gl, 'material') !== false);
            if ($bookish) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('storefront_v2_course_has_physical_book_in_groups')) {
    /**
     * @param array $groups Sanitized addon groups (same shape as sanitize output)
     */
    function storefront_v2_course_has_physical_book_in_groups(array $groups)
    {
        foreach ($groups as $g) {
            if (!is_array($g) || empty($g['options']) || !is_array($g['options'])) {
                continue;
            }
            foreach ($g['options'] as $o) {
                if (!is_array($o)) {
                    continue;
                }
                if (storefront_v2_option_looks_like_physical_book($o, $g)) {
                    return true;
                }
            }
        }
        return false;
    }
}

if (!function_exists('storefront_v2_derive_offer_columns_from_addon_groups')) {
    /**
     * Maps dynamic addon_groups_json back into legacy `offer_*` / price columns so
     * Order_model::quote_cart, reports, and the REST catalog stay aligned.
     *
     * @param array $groups Output of storefront_v2_sanitize_addon_groups()
     * @return array Partial row for `courses` UPDATE/INSERT
     */
    function storefront_v2_derive_offer_columns_from_addon_groups(array $groups)
    {
        $out = array(
            'offer_delivery_online'    => 0,
            'price_delivery_online'    => 0.0,
            'offer_delivery_recording' => 0,
            'price_delivery_recording' => 0.0,
            'offer_hardcopy_books'     => 0,
            'price_hardcopy_books'     => 0.0,
            'offer_extra_validity'     => 0,
            'price_extra_validity'     => 0.0,
            'extra_validity_days'      => 0,
            'extra_validity_label'     => '',
            'offer_extra_devices'      => 0,
            'extra_devices_count'      => 0,
            'price_extra_devices'      => 0.0,
            'physical_home_delivery_fee' => 0.0,
        );
        $book_price_max = 0.0;
        $has_pick = false;
        $has_home = false;

        foreach ($groups as $g) {
            if (!is_array($g) || empty($g['options']) || !is_array($g['options'])) {
                continue;
            }
            foreach ($g['options'] as $o) {
                if (!is_array($o)) {
                    continue;
                }
                $sku = strtolower(trim((string) (isset($o['sku']) ? $o['sku'] : '')));
                $oid = strtolower(trim((string) (isset($o['id']) ? $o['id'] : '')));
                $pd  = isset($o['price_delta']) ? (float) $o['price_delta'] : 0.0;
                $olbl = (string) (isset($o['label']) ? $o['label'] : '');

                if ($sku === 'mode_online' || $oid === 'live') {
                    $out['offer_delivery_online'] = 1;
                    if ($pd > $out['price_delivery_online']) {
                        $out['price_delivery_online'] = $pd;
                    }
                    continue;
                }
                if ($sku === 'mode_recording' || $sku === 'mode_recorded' || $oid === 'recorded') {
                    $out['offer_delivery_recording'] = 1;
                    if ($pd > $out['price_delivery_recording']) {
                        $out['price_delivery_recording'] = $pd;
                    }
                    continue;
                }
                if ($sku === 'ship_pick' || $sku === 'ship_pickup' || in_array($oid, array('self_pickup', 'pickup', 'collect', 'office', 'branch', 'ship_pick'), true)) {
                    $has_pick = true;
                    continue;
                }
                if ($sku === 'ship_home' || $sku === 'ship_h' || in_array($oid, array('home_delivery', 'delivery', 'home', 'courier', 'shipping', 'ship_home', 'door_delivery'), true)) {
                    $has_home = true;
                    if ($pd > $out['physical_home_delivery_fee']) {
                        $out['physical_home_delivery_fee'] = round($pd, 2);
                    }
                    continue;
                }
                if ($sku === 'validity_extra' || $oid === 'validity_extra') {
                    $out['offer_extra_validity'] = 1;
                    if ($pd > $out['price_extra_validity']) {
                        $out['price_extra_validity'] = $pd;
                    }
                    if ($out['extra_validity_label'] === '' && $olbl !== '') {
                        $out['extra_validity_label'] = $olbl;
                    }
                    if (preg_match('/\+?\s*(\d+)\s*days?/i', $olbl, $m)) {
                        $d = (int) $m[1];
                        if ($d > $out['extra_validity_days']) {
                            $out['extra_validity_days'] = $d;
                        }
                    }
                    continue;
                }
                if (preg_match('/^device_(\d+)$/', $sku, $m)) {
                    $n = (int) $m[1];
                    if ($n > 0) {
                        $out['offer_extra_devices'] = 1;
                        if ($n > $out['extra_devices_count']) {
                            $out['extra_devices_count'] = $n;
                            $out['price_extra_devices'] = $n > 0 ? round($pd / $n, 2) : 0.0;
                        }
                    }
                    continue;
                }
                if (preg_match('/^dev_(\d+)$/', $oid, $m)) {
                    $n = (int) $m[1];
                    if ($n > 0) {
                        $out['offer_extra_devices'] = 1;
                        if ($n > $out['extra_devices_count']) {
                            $out['extra_devices_count'] = $n;
                            $out['price_extra_devices'] = $n > 0 ? round($pd / $n, 2) : 0.0;
                        }
                    }
                    continue;
                }
                if (storefront_v2_option_looks_like_physical_book($o, $g)) {
                    $out['offer_hardcopy_books'] = 1;
                    if ($pd > $book_price_max) {
                        $book_price_max = $pd;
                    }
                }
            }
        }

        if ($out['offer_hardcopy_books']) {
            $out['price_hardcopy_books'] = round($book_price_max, 2);
        }
        if ($out['offer_hardcopy_books']) {
            if ($has_pick && $has_home) {
                $out['book_shipping_modes'] = 'self_pickup,home_delivery';
            } elseif ($has_home) {
                $out['book_shipping_modes'] = 'home_delivery';
            } elseif ($has_pick) {
                $out['book_shipping_modes'] = 'self_pickup';
            }
            // else leave unset — merge in caller keeps DB default / existing
        }

        return $out;
    }
}

if (!function_exists('storefront_v2_course_row_effective_fulfillment_type')) {
    function storefront_v2_course_row_effective_fulfillment_type(array $course_row)
    {
        $ft = isset($course_row['fulfillment_type']) ? strtolower(trim((string) $course_row['fulfillment_type'])) : '';
        if ($ft === 'digital' || $ft === 'virtual') {
            return 'digital';
        }
        return 'shippable';
    }
}

if (!function_exists('storefront_v2_addon_group_is_book_fulfillment')) {
    /**
     * True when a group exists only to sell hard-copy items or choose book courier/pickup.
     * Used to hide those groups on the storefront for virtual (digital-only) courses.
     */
    function storefront_v2_addon_group_is_book_fulfillment(array $grp)
    {
        $gid = strtolower(trim((string) (isset($grp['id']) ? $grp['id'] : '')));
        if ($gid === 'g_books' || $gid === 'g_ship') {
            return true;
        }
        if (empty($grp['options']) || !is_array($grp['options'])) {
            return false;
        }
        foreach ($grp['options'] as $o) {
            if (!is_array($o)) {
                continue;
            }
            if (storefront_v2_option_looks_like_physical_book($o, $grp)) {
                return true;
            }
            $sku = strtolower(trim((string) (isset($o['sku']) ? $o['sku'] : '')));
            if (in_array($sku, array('ship_home', 'ship_h', 'ship_pick', 'ship_pickup'), true)) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('storefront_v2_filter_addon_groups_remove_physical')) {
    /**
     * @param array $groups Raw addon groups from JSON
     * @return array
     */
    function storefront_v2_filter_addon_groups_remove_physical(array $groups)
    {
        $out = array();
        foreach ($groups as $grp) {
            if (!is_array($grp)) {
                continue;
            }
            if (storefront_v2_addon_group_is_book_fulfillment($grp)) {
                continue;
            }
            $out[] = $grp;
        }
        return $out;
    }
}

if (!function_exists('storefront_v2_addon_groups_for_course')) {
    /**
     * Return the add-on groups for a course, falling back to a one-shot conversion
     * of the legacy `offer_*` flags so existing courses still expose options to
     * the storefront until the admin re-saves them through the new editor.
     */
    function storefront_v2_addon_groups_for_course($CI, $course_row)
    {
        $raw = isset($course_row['addon_groups_json']) ? (string) $course_row['addon_groups_json'] : '';
        if ($raw !== '') {
            $g = json_decode($raw, true);
            if (is_array($g) && !empty($g)) {
                if (storefront_v2_course_row_effective_fulfillment_type($course_row) === 'digital') {
                    return storefront_v2_filter_addon_groups_remove_physical($g);
                }
                return $g;
            }
        }
        $derived = array();
        $book_modes = isset($course_row['book_shipping_modes']) && $course_row['book_shipping_modes'] !== ''
            ? storefront_v2_csv_to_array((string) $course_row['book_shipping_modes'])
            : array('self_pickup', 'home_delivery');

        if (!empty($course_row['offer_delivery_online']) || !empty($course_row['offer_delivery_recording'])) {
            $opts = array();
            if (!empty($course_row['offer_delivery_online'])) {
                $opts[] = array('id' => 'live', 'label' => 'Live online classes', 'price_delta' => (float) (isset($course_row['price_delivery_online']) ? $course_row['price_delivery_online'] : 0), 'sku' => 'mode_online', 'default_selected' => 1, 'sort_order' => 0);
            }
            if (!empty($course_row['offer_delivery_recording'])) {
                $opts[] = array('id' => 'recorded', 'label' => 'Recorded only', 'price_delta' => (float) (isset($course_row['price_delivery_recording']) ? $course_row['price_delivery_recording'] : 0), 'sku' => 'mode_recording', 'default_selected' => empty($course_row['offer_delivery_online']) ? 1 : 0, 'sort_order' => 1);
            }
            if (!empty($opts)) {
                $derived[] = array('id'=>'g_mode','label'=>'Choose your delivery mode','help'=>'','type'=>'single','required'=>1,'sort_order'=>0,'options'=>$opts);
            }
        }
        if (!empty($course_row['offer_hardcopy_books'])
            && storefront_v2_course_row_effective_fulfillment_type($course_row) !== 'digital') {
            $derived[] = array('id'=>'g_books','label'=>'Add-on: hard-copy study books','help'=>'Optional','type'=>'multi','required'=>0,'sort_order'=>1,'options'=>array(
                array('id'=>'book','label'=>'Hard-copy study books','price_delta'=>(float)(isset($course_row['price_hardcopy_books']) ? $course_row['price_hardcopy_books'] : 0),'sku'=>'book_hardcopy','default_selected'=>0,'sort_order'=>0),
            ));
            if (count($book_modes) > 1) {
                $book_opts = array();
                if (in_array('self_pickup', $book_modes, true))   $book_opts[] = array('id'=>'self_pickup','label'=>'Self pickup at our office','price_delta'=>0,'sku'=>'ship_pickup','default_selected'=>1,'sort_order'=>0);
                if (in_array('home_delivery', $book_modes, true)) $book_opts[] = array('id'=>'home_delivery','label'=>'Home delivery (address at checkout)','price_delta'=>0,'sku'=>'ship_home','default_selected'=>0,'sort_order'=>1);
                if (!empty($book_opts)) {
                    $derived[] = array('id'=>'g_ship','label'=>'Book shipping mode','help'=>'Pick one if you added the books above','type'=>'single','required'=>0,'sort_order'=>2,'options'=>$book_opts);
                }
            }
        }
        if (!empty($course_row['offer_extra_validity'])) {
            $label = !empty($course_row['extra_validity_label']) ? (string) $course_row['extra_validity_label'] : 'Extend course validity';
            $days  = (int) (isset($course_row['extra_validity_days']) ? $course_row['extra_validity_days'] : 0);
            if ($days > 0) { $label .= " (+{$days} days)"; }
            $derived[] = array('id'=>'g_validity','label'=>'Add-on: extra validity','help'=>'','type'=>'multi','required'=>0,'sort_order'=>3,'options'=>array(
                array('id'=>'validity_extra','label'=>$label,'price_delta'=>(float)(isset($course_row['price_extra_validity']) ? $course_row['price_extra_validity'] : 0),'sku'=>'validity_extra','default_selected'=>0,'sort_order'=>0),
            ));
        }
        if (!empty($course_row['offer_extra_devices']) && (int) (isset($course_row['extra_devices_count']) ? $course_row['extra_devices_count'] : 0) > 0) {
            $max = (int) $course_row['extra_devices_count'];
            $opts = array();
            for ($i = 1; $i <= $max; $i++) {
                $opts[] = array('id'=>'dev_'.$i,'label'=>"+{$i} extra device".($i>1?'s':''),'price_delta'=>$i*(float)(isset($course_row['price_extra_devices']) ? $course_row['price_extra_devices'] : 0),'sku'=>'device_'.$i,'default_selected'=>0,'sort_order'=>$i);
            }
            $derived[] = array('id'=>'g_devices','label'=>'Extra device slots','help'=>'Choose how many additional devices you need','type'=>'single','required'=>0,'sort_order'=>4,'options'=>$opts);
        }
        return $derived;
    }
}

if (!function_exists('student_batch_effective_end_date')) {
    /**
     * Returns the effective access end date for a (student, batch) pair, taking
     * the optional per-enrollment `valid_until` override into account.
     *
     * @return string YYYY-MM-DD or '' if neither side has a date.
     */
    function student_batch_effective_end_date($CI, $student_id, $batch_id)
    {
        $student_id = (int) $student_id;
        $batch_id   = (int) $batch_id;
        if ($student_id <= 0 || $batch_id <= 0) {
            return '';
        }

        $batch_end = '';
        $b = $CI->db_model->select_data('end_date', 'batches use index (id)', array('id' => $batch_id), 1);
        if (!empty($b) && !empty($b[0]['end_date']) && $b[0]['end_date'] !== '0000-00-00') {
            $batch_end = (string) $b[0]['end_date'];
        }

        $override = '';
        $sb = $CI->db_model->select_data('valid_until', 'sudent_batchs', array('student_id' => $student_id, 'batch_id' => $batch_id), 1, array('id', 'desc'));
        if (!empty($sb) && !empty($sb[0]['valid_until']) && $sb[0]['valid_until'] !== '0000-00-00') {
            $override = (string) $sb[0]['valid_until'];
        }

        if ($batch_end === '' && $override === '') {
            return '';
        }
        if ($batch_end === '') {
            return $override;
        }
        if ($override === '') {
            return $batch_end;
        }
        return strtotime($override) > strtotime($batch_end) ? $override : $batch_end;
    }
}

if (!function_exists('student_batch_effective_active')) {
    /**
     * True if the (student, batch) enrollment is still in its access window today.
     */
    function student_batch_effective_active($CI, $student_id, $batch_id, $today_yyyy_mm_dd = null)
    {
        if ($today_yyyy_mm_dd === null) {
            $today_yyyy_mm_dd = date('Y-m-d');
        }
        $end = student_batch_effective_end_date($CI, $student_id, $batch_id);
        if ($end === '') {
            return true; // no end set => open-ended
        }
        return strtotime($end) >= strtotime($today_yyyy_mm_dd);
    }
}

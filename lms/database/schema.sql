CREATE TABLE IF NOT EXISTS `api_login_throttles` (
  `throttle_key` char(64) NOT NULL,
  `failed_attempts` tinyint unsigned NOT NULL DEFAULT '0',
  `last_failed_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`throttle_key`),
  KEY `updated_at` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `app_versions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `latest_version` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `attendance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `added_id` int NOT NULL,
  `date` date NOT NULL,
  `time` varchar(250) NOT NULL,
  `batch_id` int NOT NULL,
  `admin_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`),
  KEY `idx_att_date` (`date`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `batch_category` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `status` int NOT NULL,
  `time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `admin_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`),
  KEY `id_2` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `batch_course_tracking` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL DEFAULT '0',
  `batch_id` int NOT NULL,
  `course_id` int DEFAULT NULL,
  `attendance_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `mandatory_attendance_pct` decimal(5,2) NOT NULL DEFAULT '75.00',
  `certificate_progress_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `certificate_min_progress_pct` decimal(5,2) NOT NULL DEFAULT '80.00',
  `video_weight_pct` decimal(5,2) NOT NULL DEFAULT '50.00',
  `enforce_progress_for_certificate` tinyint(1) NOT NULL DEFAULT '0',
  `auto_issue_certificate` tinyint(1) NOT NULL DEFAULT '1',
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_batch` (`batch_id`),
  KEY `idx_admin` (`admin_id`)
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `batch_fecherd` (
  `id` int NOT NULL AUTO_INCREMENT,
  `batch_id` int NOT NULL,
  `batch_specification_heading` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `batch_fecherd` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=69 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `batch_subcategory` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cat_id` int NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `status` int NOT NULL,
  `time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `admin_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `batch_subjects` (
  `id` int NOT NULL AUTO_INCREMENT,
  `batch_id` int NOT NULL,
  `teacher_id` int NOT NULL,
  `subject_id` int NOT NULL,
  `chapter` varchar(500) NOT NULL,
  `sub_start_date` date NOT NULL,
  `sub_end_date` date NOT NULL,
  `sub_start_time` time NOT NULL,
  `sub_end_time` time NOT NULL,
  `chapter_status` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL COMMENT 'id of completed chapter',
  `chapter_complt_date` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `total_chapter_complt_date` datetime NOT NULL,
  `added_on` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id` (`id`),
  KEY `batch_id` (`batch_id`)
) ENGINE=InnoDB AUTO_INCREMENT=222 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `batches` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `cat_id` int NOT NULL,
  `sub_cat_id` int NOT NULL,
  `batch_name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `validity_type` tinyint(1) DEFAULT '0' COMMENT '0=Fixed Date, 1=Duration Based',
  `validity_months` int DEFAULT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `batch_type` int NOT NULL COMMENT '1= batch free , 2=batch paid',
  `batch_price` varchar(100) NOT NULL,
  `batch_offer_price` varchar(50) NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `batch_image` varchar(200) NOT NULL,
  `no_of_student` int NOT NULL,
  `status` int NOT NULL,
  `pay_mode` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`),
  KEY `idx_batch_admin` (`admin_id`)
) ENGINE=InnoDB AUTO_INCREMENT=104 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `blog` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf32 COLLATE utf32_unicode_ci NOT NULL,
  `image` text CHARACTER SET utf32 COLLATE utf32_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf32 COLLATE utf32_unicode_ci NOT NULL,
  `admin_id` int NOT NULL,
  `added_by` varchar(100) NOT NULL,
  `status` int NOT NULL,
  `create_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `blog_categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `slug` varchar(160) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=65 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `blog_comments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `blog_id` int NOT NULL,
  `admin_id` int NOT NULL,
  `user_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_role` varchar(11) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_name` text CHARACTER SET utf32 COLLATE utf32_unicode_ci NOT NULL,
  `user_email` text CHARACTER SET utf32 COLLATE utf32_unicode_ci NOT NULL,
  `user_mobile` text CHARACTER SET utf32 COLLATE utf32_unicode_ci NOT NULL,
  `user_image` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `comments` text CHARACTER SET utf32 COLLATE utf32_unicode_ci NOT NULL,
  `status` int NOT NULL COMMENT '0 = painding ,1 =complete , 2 = decline',
  `create_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `blog_comments_reply` (
  `id` int NOT NULL AUTO_INCREMENT,
  `comment_id` varchar(11) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` text CHARACTER SET utf32 COLLATE utf32_unicode_ci NOT NULL,
  `email` text CHARACTER SET utf32 COLLATE utf32_unicode_ci NOT NULL,
  `mobile` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reply` text CHARACTER SET utf32 COLLATE utf32_unicode_ci NOT NULL,
  `image` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` int NOT NULL,
  `create_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `blog_post_tags` (
  `post_id` int NOT NULL,
  `tag_id` int NOT NULL,
  PRIMARY KEY (`post_id`,`tag_id`),
  KEY `idx_tag_id` (`tag_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `blog_posts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `excerpt` varchar(500) DEFAULT NULL,
  `content_html` mediumtext,
  `content_md` mediumtext,
  `cover_image` varchar(255) DEFAULT NULL,
  `author_id` int DEFAULT NULL,
  `blog_category_id` int DEFAULT NULL,
  `status` enum('draft','published') NOT NULL DEFAULT 'draft',
  `published_at` datetime DEFAULT NULL,
  `seo_title` varchar(180) DEFAULT NULL,
  `seo_description` varchar(300) DEFAULT NULL,
  `seo_keywords` varchar(255) DEFAULT NULL,
  `view_count` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_slug` (`slug`),
  KEY `idx_status_pub` (`status`,`published_at`),
  KEY `idx_category` (`blog_category_id`)
) ENGINE=InnoDB AUTO_INCREMENT=281 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `blog_tags` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `slug` varchar(120) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=3978 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `book_pdf` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `batch` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `topic` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `subject` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `status` int NOT NULL,
  `added_by` int NOT NULL,
  `added_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `certificate` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `batch_id` int NOT NULL,
  `added_id` int NOT NULL,
  `date` date NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=262 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `certificate_setting` (
  `id` int NOT NULL AUTO_INCREMENT,
  `heading` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `sub_heading` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `title` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `certificate_logo` varchar(500) NOT NULL,
  `signature_image` varchar(500) NOT NULL,
  `template_id` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `chapters` (
  `id` int NOT NULL AUTO_INCREMENT,
  `subject_id` int NOT NULL,
  `chapter_name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `status` int NOT NULL,
  `no_of_questions` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=322 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `ci_sessions` (
  `id` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `timestamp` int unsigned NOT NULL DEFAULT '0',
  `data` blob NOT NULL,
  KEY `ci_sessions_timestamp` (`timestamp`),
  KEY `ci_sessions_id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `coupon_redemptions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `coupon_id` int NOT NULL,
  `coupon_code` varchar(40) NOT NULL,
  `order_id` int NOT NULL,
  `student_id` int DEFAULT NULL,
  `discount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `redeemed_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_order` (`order_id`),
  KEY `idx_coupon` (`coupon_id`),
  KEY `idx_student` (`student_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `coupons` (
  `id` int NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `type` enum('percent','fixed') NOT NULL DEFAULT 'percent',
  `value` decimal(12,2) NOT NULL DEFAULT '0.00',
  `min_subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `max_discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `valid_from` date DEFAULT NULL,
  `valid_to` date DEFAULT NULL,
  `max_redemptions` int NOT NULL DEFAULT '0',
  `redeemed_count` int NOT NULL DEFAULT '0',
  `applies_to` enum('all','course','category') NOT NULL DEFAULT 'all',
  `applies_ids` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `description` varchar(200) DEFAULT NULL,
  `max_per_user` int NOT NULL DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `course_addons` (
  `id` int NOT NULL AUTO_INCREMENT,
  `course_id` int NOT NULL,
  `type` enum('mode','book','validity','device') NOT NULL,
  `sku` varchar(64) DEFAULT NULL,
  `label` varchar(180) NOT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `quantity` int NOT NULL DEFAULT '0',
  `meta_json` text,
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_course_type` (`course_id`,`type`)
) ENGINE=InnoDB AUTO_INCREMENT=213 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `course_media` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_id` int NOT NULL,
  `media_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `video_url` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_course_media_course` (`course_id`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `course_orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `public_token` varchar(64) NOT NULL,
  `course_id` int NOT NULL,
  `admin_id` int NOT NULL DEFAULT '0',
  `buyer_name` varchar(255) NOT NULL,
  `buyer_email` varchar(255) NOT NULL,
  `buyer_mobile` varchar(32) NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `currency` varchar(8) NOT NULL DEFAULT 'INR',
  `gateway` varchar(20) NOT NULL DEFAULT 'razorpay',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `razorpay_order_id` varchar(120) DEFAULT NULL,
  `zoho_payment_session_id` varchar(120) DEFAULT NULL,
  `zoho_access_key` varchar(255) DEFAULT NULL,
  `enroll_snapshot` text COMMENT 'JSON array of batch ids at checkout',
  `student_id` int DEFAULT NULL,
  `transaction_id` varchar(190) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `paid_at` datetime DEFAULT NULL,
  `purchase_options` text COMMENT 'JSON selections + breakdown',
  `order_no` varchar(20) DEFAULT NULL,
  `coupon_code` varchar(40) DEFAULT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax` decimal(12,2) NOT NULL DEFAULT '0.00',
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `delivery_mode` enum('self_pickup','home_delivery','none') NOT NULL DEFAULT 'none',
  `gateway_status` varchar(40) DEFAULT NULL,
  `client_ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `notes` text,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `public_token` (`public_token`),
  UNIQUE KEY `uniq_order_no` (`order_no`),
  KEY `course_id` (`course_id`),
  KEY `buyer_email` (`buyer_email`(100)),
  KEY `status` (`status`),
  KEY `idx_course_orders_status_created` (`status`,`created_at`),
  KEY `idx_course_orders_delivery` (`delivery_mode`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `course_variants` (
  `id` int NOT NULL AUTO_INCREMENT,
  `course_id` int NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `variant_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `enroll_batch_ids` text COLLATE utf8mb4_unicode_ci,
  `discount_price` decimal(10,2) DEFAULT NULL,
  `batch_id` int DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `course_id` (`course_id`)
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `courses` (
  `id` int NOT NULL AUTO_INCREMENT,
  `course_name` varchar(200) COLLATE utf8mb3_unicode_ci NOT NULL,
  `status` int NOT NULL,
  `image` varchar(255) COLLATE utf8mb3_unicode_ci NOT NULL,
  `admin_id` int NOT NULL,
  `description` text COLLATE utf8mb3_unicode_ci NOT NULL,
  `sell_online` tinyint(1) NOT NULL DEFAULT '0',
  `online_sale_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `enroll_batch_ids` text COLLATE utf8mb3_unicode_ci COMMENT 'JSON array of batch ids',
  `price_regular` decimal(12,2) NOT NULL DEFAULT '0.00',
  `offer_delivery_online` tinyint(1) NOT NULL DEFAULT '0',
  `price_delivery_online` decimal(12,2) NOT NULL DEFAULT '0.00',
  `offer_delivery_recording` tinyint(1) NOT NULL DEFAULT '0',
  `price_delivery_recording` decimal(12,2) NOT NULL DEFAULT '0.00',
  `offer_hardcopy_books` tinyint(1) NOT NULL DEFAULT '0',
  `price_hardcopy_books` decimal(12,2) NOT NULL DEFAULT '0.00',
  `offer_extra_validity` tinyint(1) NOT NULL DEFAULT '0',
  `extra_validity_days` int NOT NULL DEFAULT '0',
  `extra_validity_label` varchar(160) COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `price_extra_validity` decimal(12,2) NOT NULL DEFAULT '0.00',
  `slug` varchar(160) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `short_description` varchar(500) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `long_description` text COLLATE utf8mb3_unicode_ci,
  `cat_id` int DEFAULT NULL,
  `sub_cat_id` int DEFAULT NULL,
  `mrp` decimal(12,2) DEFAULT NULL,
  `sale_price` decimal(12,2) DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT '0',
  `seo_title` varchar(180) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `seo_description` varchar(300) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `seo_keywords` varchar(255) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `offer_extra_devices` tinyint(1) NOT NULL DEFAULT '0',
  `extra_devices_count` int NOT NULL DEFAULT '0',
  `price_extra_devices` decimal(12,2) NOT NULL DEFAULT '0.00',
  `book_shipping_modes` varchar(40) COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'self_pickup,home_delivery',
  `addon_groups_json` mediumtext COLLATE utf8mb3_unicode_ci,
  `highlights_json` text COLLATE utf8mb3_unicode_ci,
  `curriculum_json` text COLLATE utf8mb3_unicode_ci,
  `instructor_name` varchar(160) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `instructor_bio` text COLLATE utf8mb3_unicode_ci,
  `instructor_photo` varchar(255) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `language` varchar(60) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `level` varchar(40) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `requires_delivery_address` tinyint(1) NOT NULL DEFAULT '0',
  `fulfillment_type` varchar(20) COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'shippable',
  `physical_home_delivery_fee` decimal(12,2) NOT NULL DEFAULT '0.00',
  `convenience_fee` decimal(12,2) NOT NULL DEFAULT '0.00',
  `promo_video_url` varchar(500) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_courses_slug` (`slug`),
  KEY `id` (`id`),
  KEY `idx_courses_published` (`is_published`,`cat_id`,`sub_cat_id`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `device_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `app_device_setting` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'single_device',
  `web_device_setting` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'single_device',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `devices` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `name` varchar(254) NOT NULL,
  `contact_no` varchar(254) NOT NULL,
  `email` varchar(254) NOT NULL,
  `device_os_version` varchar(100) NOT NULL,
  `device_name` varchar(100) NOT NULL,
  `device_id` text NOT NULL,
  `app_version` varchar(100) NOT NULL,
  `is_web` int NOT NULL DEFAULT '0',
  `time` time NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `token_hash` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`),
  KEY `idx_devices_web_student` (`is_web`,`student_id`),
  KEY `idx_dev_web_stud` (`is_web`,`student_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4094 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `enquiry` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `mobile` varchar(255) NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `subject` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `date` date NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `exam_batches` (
  `exam_id` int NOT NULL,
  `batch_id` int NOT NULL,
  PRIMARY KEY (`exam_id`,`batch_id`),
  KEY `idx_eb_batch` (`batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `exam_test_meta` (
  `id` int NOT NULL AUTO_INCREMENT,
  `exam_id` int NOT NULL,
  `subject_id` int NOT NULL,
  `test_mode` varchar(20) NOT NULL DEFAULT 'mcq',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_exam_id` (`exam_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `exams` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `type` int NOT NULL COMMENT '1 - mock, 2 - practice',
  `format` int NOT NULL COMMENT '1 - Shuffle, 2 - Fix',
  `shuffle_options` tinyint(1) NOT NULL DEFAULT '0',
  `batch_id` int NOT NULL,
  `subject_id` int NOT NULL DEFAULT '0',
  `topic_id` int DEFAULT NULL,
  `folder_id` int DEFAULT NULL,
  `total_question` varchar(255) NOT NULL,
  `time_duration` varchar(255) NOT NULL COMMENT 'In Minute Only',
  `max_attempts` int unsigned DEFAULT NULL,
  `show_exam_review` tinyint(1) NOT NULL DEFAULT '1',
  `passing_percent` decimal(6,2) DEFAULT NULL,
  `question_ids` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `sections_json` longtext,
  `mock_sheduled_date` date NOT NULL,
  `mock_sheduled_time` time NOT NULL,
  `total_marks` text NOT NULL,
  `marking_parcent` varchar(250) NOT NULL DEFAULT '0',
  `status` int NOT NULL,
  `added_by` int NOT NULL,
  `added_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`),
  KEY `idx_exams_folder_id` (`folder_id`),
  KEY `idx_exams_subject_id` (`subject_id`),
  KEY `idx_exams_topic_id` (`topic_id`),
  KEY `idx_exams_admin_subject_topic_type_status` (`admin_id`,`subject_id`,`topic_id`,`type`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `extra_class_attendance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `added_id` int NOT NULL,
  `date` date NOT NULL,
  `time` varchar(250) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `extra_classes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `teacher_id` int NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `status` varchar(255) NOT NULL,
  `batch_id` varchar(500) NOT NULL,
  `added_at` datetime NOT NULL,
  `completed_date_time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `facilities` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `icon` varchar(255) NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `status` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `frontend_details` (
  `id` int NOT NULL,
  `mobile` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `address` varchar(255) NOT NULL,
  `facebook` varchar(255) NOT NULL,
  `youtube` varchar(255) NOT NULL,
  `twitter` varchar(255) NOT NULL,
  `instagram` varchar(255) NOT NULL,
  `linkedin` varchar(255) NOT NULL,
  `map_api` varchar(255) NOT NULL,
  `slider_details` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `cont_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `cont_sub_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `cont_form_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `faci_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `faci_sub_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `frst_crse_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `frst_crse_sub_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `frst_crse_desc` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `sec_crse_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `sec_crse_sub_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `abt_frst_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `abt_frst_sub_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `abt_year` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `abt_frst_desc` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `abt_frst_img` varchar(255) NOT NULL,
  `abt_sec_img` varchar(255) NOT NULL,
  `abt_sec_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `abt_sec_desc` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `abt_secbtn_text` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `abt_secbtn_url` varchar(255) NOT NULL,
  `abt_thrd_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `abt_thrd_sub_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `abt_thrd_desc` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `abt_thrd_img` varchar(255) NOT NULL,
  `total_toppers` int NOT NULL,
  `trusted_students` int NOT NULL,
  `years_of_histry` int NOT NULL,
  `testimonial` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `testi_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `testi_subheading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `selectn_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `selectn_subheading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `selection` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `teacher_heading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `teacher_subheading` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `no_of_teacher` int NOT NULL,
  `header_btn_txt` varchar(255) NOT NULL,
  `header_btn_url` varchar(255) NOT NULL,
  `client_imgs` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `gallery` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `type` varchar(255) NOT NULL,
  `upload` varchar(255) NOT NULL,
  `image` varchar(255) NOT NULL,
  `banner_link` varchar(500) DEFAULT NULL,
  `video_url` varchar(255) NOT NULL,
  `video` varchar(255) NOT NULL,
  `status` int NOT NULL,
  `admin_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `general_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `key_text` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `velue_text` text COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=217 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `home_gallery_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gallery_key` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `caption` text COLLATE utf8mb4_unicode_ci,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `link_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gallery_active` (`gallery_key`,`is_active`,`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `homeworks` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `teacher_id` int NOT NULL,
  `date` date NOT NULL,
  `subject_id` int NOT NULL,
  `batch_id` text NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `added_at` datetime NOT NULL,
  `title` varchar(255) NOT NULL DEFAULT '',
  `topic` varchar(255) NOT NULL DEFAULT '',
  `file_name` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `institute_r2_credentials` (
  `admin_id` int NOT NULL,
  `account_id` varchar(120) NOT NULL DEFAULT '',
  `access_key_id` varchar(160) NOT NULL DEFAULT '',
  `secret_access_key` varchar(255) NOT NULL DEFAULT '',
  `bucket_name` varchar(160) NOT NULL DEFAULT '',
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `inventory_api_tokens` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `device_name` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `last_used_at` datetime DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inventory_token_hash` (`token_hash`),
  KEY `idx_inventory_token_user` (`user_id`,`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventory_course_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `inventory_item_id` int NOT NULL,
  `course_id` int NOT NULL,
  `qty_per_order` int NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inventory_course_map` (`inventory_item_id`,`course_id`),
  KEY `idx_inventory_course` (`course_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventory_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sku` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `current_stock` int NOT NULL DEFAULT '0',
  `low_stock_threshold` int NOT NULL DEFAULT '5',
  `track_orders_from` date NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inventory_admin_sku` (`admin_id`,`sku`),
  KEY `idx_inventory_admin_active` (`admin_id`,`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventory_login_attempts` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `email_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inventory_login_guard` (`email_hash`,`ip_address`,`attempted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventory_order_fulfilments` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `mode` enum('self_pickup','home_delivery') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pickup_done','dispatched') COLLATE utf8mb4_unicode_ci NOT NULL,
  `fulfilled_by` int NOT NULL,
  `fulfilled_at` datetime NOT NULL,
  `notes` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inventory_order_fulfilment` (`order_id`),
  KEY `idx_inventory_fulfilment_mode_date` (`mode`,`fulfilled_at`)
) ENGINE=InnoDB AUTO_INCREMENT=154 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventory_stock_movements` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `inventory_item_id` int NOT NULL,
  `order_id` int DEFAULT NULL,
  `movement_type` enum('opening','adjustment','pickup','dispatch','return') COLLATE utf8mb4_unicode_ci NOT NULL,
  `qty_delta` int NOT NULL,
  `balance_after` int NOT NULL,
  `notes` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inventory_order_movement` (`inventory_item_id`,`order_id`,`movement_type`),
  KEY `idx_inventory_movement_item_date` (`inventory_item_id`,`created_at`),
  KEY `idx_inventory_movement_order` (`order_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jetsi_setting` (
  `id` int NOT NULL AUTO_INCREMENT,
  `batch` int NOT NULL,
  `jetsi_api_key` varchar(500) NOT NULL,
  `jetsi_api_secret` varchar(500) NOT NULL,
  `meeting_number` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `status` int NOT NULL,
  `admin_id` int NOT NULL,
  `added_at` datetime NOT NULL,
  `platform` varchar(50) NOT NULL DEFAULT 'jitsi',
  `zoom_meeting_id` varchar(100) DEFAULT NULL,
  `zoom_meeting_password` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `leave_management` (
  `id` int NOT NULL AUTO_INCREMENT,
  `teacher_id` int NOT NULL,
  `student_id` int NOT NULL,
  `admin_id` int NOT NULL,
  `batch_id` int NOT NULL,
  `subject` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `leave_msg` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `from_date` date NOT NULL,
  `to_date` date NOT NULL,
  `total_days` int NOT NULL,
  `status` int NOT NULL,
  `added_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`teacher_id`),
  KEY `id` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `library_courses` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `icon` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fa-graduation-cap',
  `accent_color` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#facc15',
  `cover_image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `meta_description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `dashboard_title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `dashboard_subtitle` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `footer_note` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `sort_order` int NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `status` (`status`),
  KEY `sort_order` (`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `library_resources` (
  `id` int NOT NULL AUTO_INCREMENT,
  `section_id` int NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tag` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PDF Notes',
  `url` varchar(1000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tooltip` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `sort_order` int NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `download_count` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `section_id` (`section_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `library_sections` (
  `id` int NOT NULL AUTO_INCREMENT,
  `course_id` int NOT NULL,
  `label` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'e.g. Semester 1',
  `short_label` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'e.g. 1 — shown on dashboard buttons',
  `slug` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `sort_order` int NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_slug` (`course_id`,`slug`),
  KEY `course_id` (`course_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `live_class_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `uid` int NOT NULL,
  `batch_id` int NOT NULL,
  `subject_id` int NOT NULL,
  `chapter_id` int NOT NULL,
  `start_time` varchar(500) NOT NULL,
  `end_time` varchar(500) NOT NULL,
  `last_heartbeat_at` datetime DEFAULT NULL,
  `heartbeat_token` varchar(64) DEFAULT NULL,
  `date` date NOT NULL,
  `entry_date_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `admin_id` int NOT NULL,
  `type_class` tinyint DEFAULT NULL COMMENT '1=Zoom and 2=Jetsi',
  `zoom_passcode` varchar(64) DEFAULT NULL,
  `recording_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `recording_file` varchar(512) DEFAULT NULL,
  `platform` varchar(50) NOT NULL DEFAULT 'jitsi',
  `zoom_meeting_id` varchar(100) DEFAULT NULL,
  `zoom_meeting_password` varchar(100) DEFAULT NULL,
  `meeting_number` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=779 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `live_class_setting` (
  `id` int NOT NULL AUTO_INCREMENT,
  `batch` int NOT NULL,
  `zoom_api_key` varchar(500) NOT NULL,
  `zoom_api_secret` varchar(500) NOT NULL,
  `meeting_number` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `status` int NOT NULL,
  `admin_id` int NOT NULL,
  `added_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=latin1;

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

CREATE TABLE IF NOT EXISTS `mcq_answers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `attempt_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `selected_key` char(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_bookmarked` tinyint(1) NOT NULL DEFAULT '0',
  `is_marked_for_review` tinyint(1) NOT NULL DEFAULT '0',
  `answered_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ans` (`attempt_id`,`question_id`),
  KEY `idx_ans_attempt` (`attempt_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mcq_attempts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `test_id` bigint unsigned NOT NULL,
  `student_id` int unsigned NOT NULL,
  `started_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deadline_at` datetime NOT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'IN_PROGRESS',
  `submit_reason` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `score` decimal(8,2) DEFAULT '0.00',
  `max_score` decimal(8,2) DEFAULT '0.00',
  `correct_count` smallint NOT NULL DEFAULT '0',
  `incorrect_count` smallint NOT NULL DEFAULT '0',
  `unanswered_count` smallint NOT NULL DEFAULT '0',
  `time_taken_secs` int NOT NULL DEFAULT '0',
  `violation_count` smallint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_att_student` (`student_id`,`test_id`),
  KEY `idx_att_test` (`test_id`),
  KEY `idx_att_leaderboard` (`test_id`,`status`,`score` DESC,`time_taken_secs`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mcq_questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `test_id` bigint unsigned NOT NULL,
  `section_id` int unsigned DEFAULT NULL,
  `question_text` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `image_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `option_a` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `option_b` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `option_c` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `option_d` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `correct_key` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A',
  `marks` decimal(6,2) NOT NULL DEFAULT '1.00',
  `negative_marks` decimal(6,2) NOT NULL DEFAULT '0.25',
  `display_order` smallint unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `idx_q_test` (`test_id`,`display_order`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mcq_sections` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `test_id` bigint unsigned NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `display_order` tinyint unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sec_order` (`test_id`,`display_order`),
  KEY `idx_sec_test` (`test_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mcq_tests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` int unsigned NOT NULL,
  `batch_id` int unsigned NOT NULL DEFAULT '0',
  `subject_id` int unsigned NOT NULL DEFAULT '0',
  `topic_id` int unsigned NOT NULL DEFAULT '0',
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `instructions` text COLLATE utf8mb4_unicode_ci,
  `type` tinyint(1) NOT NULL DEFAULT '2' COMMENT '1=Mock 2=Practice',
  `scheduled_date` date DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `duration_seconds` int unsigned NOT NULL DEFAULT '3600',
  `negative_marks` decimal(5,2) NOT NULL DEFAULT '0.25',
  `pass_percentage` decimal(5,2) DEFAULT NULL,
  `total_marks` decimal(8,2) NOT NULL DEFAULT '0.00',
  `shuffle_questions` tinyint(1) NOT NULL DEFAULT '0',
  `shuffle_options` tinyint(1) NOT NULL DEFAULT '0',
  `proctoring_enabled` tinyint(1) DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DRAFT',
  `created_by` int unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_test_batch_sub_topic` (`batch_id`,`subject_id`,`topic_id`),
  KEY `idx_test_admin_status` (`admin_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mcq_topics` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` int unsigned NOT NULL,
  `batch_id` int unsigned NOT NULL DEFAULT '0',
  `subject_id` int unsigned NOT NULL DEFAULT '0',
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_topic` (`admin_id`,`batch_id`,`subject_id`,`name`),
  KEY `idx_topic_batch_sub` (`admin_id`,`batch_id`,`subject_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mcq_violations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `attempt_id` bigint unsigned NOT NULL,
  `violation_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `screenshot_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vio_attempt` (`attempt_id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS `migrations` (
  `version` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `mock_result` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `student_id` int NOT NULL,
  `paper_id` int NOT NULL,
  `paper_name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `date` date NOT NULL,
  `start_time` time NOT NULL,
  `submit_time` time NOT NULL,
  `total_question` int NOT NULL,
  `time_duration` varchar(255) NOT NULL,
  `attempted_question` int NOT NULL,
  `question_answer` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `percentage` double NOT NULL,
  `added_on` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id` (`id`),
  KEY `idx_mock_result_paper_student` (`paper_id`,`student_id`),
  KEY `idx_mock_paper_pct` (`paper_id`,`percentage`),
  KEY `idx_mr_paper_pct` (`paper_id`,`percentage`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `notes_pdf` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `batch` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `topic` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `subject` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `status` int NOT NULL,
  `added_by` int NOT NULL,
  `added_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `notices` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `notice_for` varchar(255) NOT NULL,
  `status` int NOT NULL,
  `date` date NOT NULL,
  `admin_id` int NOT NULL,
  `student_id` int NOT NULL,
  `teacher_id` int NOT NULL,
  `added_by` varchar(255) NOT NULL,
  `read_status` int NOT NULL,
  `added_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=latin1;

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

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `batch_id` int NOT NULL,
  `notification_type` varchar(255) NOT NULL,
  `msg` varchar(255) NOT NULL,
  `url` varchar(255) NOT NULL,
  `status` int NOT NULL DEFAULT '0',
  `time` datetime DEFAULT NULL,
  `seen_by` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=81103 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `old_paper_pdf` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `title` varchar(250) CHARACTER SET utf32 COLLATE utf32_unicode_ci NOT NULL,
  `batch` varchar(250) CHARACTER SET utf32 COLLATE utf32_unicode_ci NOT NULL,
  `topic` varchar(250) CHARACTER SET utf32 COLLATE utf32_unicode_ci NOT NULL,
  `subject` varchar(250) CHARACTER SET utf32 COLLATE utf32_unicode_ci NOT NULL,
  `file_name` varchar(250) CHARACTER SET utf32 COLLATE utf32_unicode_ci NOT NULL,
  `status` int NOT NULL,
  `added_by` int NOT NULL,
  `added_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `order_addons` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `order_item_id` int NOT NULL,
  `course_addon_id` int DEFAULT NULL,
  `type` enum('mode','book','validity','device','convenience') NOT NULL,
  `label` varchar(180) NOT NULL,
  `qty` int NOT NULL DEFAULT '1',
  `unit_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `meta_json` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order` (`order_id`),
  KEY `idx_item` (`order_item_id`)
) ENGINE=InnoDB AUTO_INCREMENT=1852 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `order_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `course_id` int NOT NULL,
  `course_name` varchar(200) NOT NULL,
  `course_slug` varchar(200) DEFAULT NULL,
  `mode` varchar(20) DEFAULT NULL COMMENT 'live | recorded | offline',
  `qty` int NOT NULL DEFAULT '1',
  `unit_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `addons_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `line_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `selections_json` text,
  `enroll_batch_ids` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `item_type` varchar(24) NOT NULL DEFAULT 'course',
  `soft_copy_product_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order` (`order_id`),
  KEY `idx_course` (`course_id`)
) ENGINE=InnoDB AUTO_INCREMENT=1676 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `order_lms_fulfilment` (
  `order_id` int NOT NULL,
  `state` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `completed_at` datetime NOT NULL,
  PRIMARY KEY (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_sequence` (
  `prefix` varchar(8) NOT NULL,
  `year` int NOT NULL,
  `seq` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`prefix`,`year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `order_shipping` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `mode` enum('self_pickup','home_delivery') NOT NULL,
  `pickup_location` varchar(160) DEFAULT NULL,
  `recipient_name` varchar(120) DEFAULT NULL,
  `phone` varchar(32) DEFAULT NULL,
  `address_line1` varchar(180) DEFAULT NULL,
  `address_line2` varchar(180) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `pincode` varchar(12) DEFAULT NULL,
  `country` varchar(2) NOT NULL DEFAULT 'IN',
  `courier` varchar(80) DEFAULT NULL,
  `tracking_no` varchar(80) DEFAULT NULL,
  `shipped_at` datetime DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_id` (`order_id`),
  KEY `idx_mode_status` (`mode`,`shipped_at`)
) ENGINE=InnoDB AUTO_INCREMENT=385 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_no` varchar(20) NOT NULL,
  `student_id` int DEFAULT NULL,
  `email` varchar(160) DEFAULT NULL,
  `phone` varchar(32) DEFAULT NULL,
  `name` varchar(160) DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax` decimal(12,2) NOT NULL DEFAULT '0.00',
  `shipping_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `currency` varchar(8) NOT NULL DEFAULT 'INR',
  `coupon_code` varchar(40) DEFAULT NULL,
  `status` enum('pending','paid','failed','cancelled','refunded') NOT NULL DEFAULT 'pending',
  `delivery_mode` enum('self_pickup','home_delivery','none') NOT NULL DEFAULT 'none',
  `gateway` varchar(20) NOT NULL DEFAULT 'zoho',
  `gateway_payment_id` varchar(120) DEFAULT NULL,
  `gateway_session_id` varchar(120) DEFAULT NULL,
  `razorpay_order_id` varchar(120) DEFAULT NULL,
  `view_token` char(40) DEFAULT NULL,
  `client_ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `expires_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_order_no` (`order_no`),
  KEY `idx_student` (`student_id`),
  KEY `idx_status_created` (`status`,`created_at`),
  KEY `idx_delivery` (`delivery_mode`,`created_at`),
  KEY `idx_view_token` (`view_token`),
  KEY `idx_orders_created_status` (`created_at`,`status`),
  KEY `idx_ord_created_status` (`created_at`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=1572 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `payments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `gateway` varchar(20) NOT NULL DEFAULT 'zoho',
  `gateway_payment_id` varchar(120) DEFAULT NULL,
  `gateway_session_id` varchar(120) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `currency` varchar(8) NOT NULL DEFAULT 'INR',
  `status` varchar(40) NOT NULL DEFAULT 'pending',
  `failure_code` varchar(40) DEFAULT NULL,
  `failure_message` varchar(500) DEFAULT NULL,
  `payload_json` mediumtext,
  `received_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order` (`order_id`),
  KEY `idx_gateway_pid` (`gateway_payment_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=783 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `pdf_view_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `pdf_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Type of PDF: book, notes, old_paper, library',
  `pdf_id` int NOT NULL,
  `viewed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_address` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_student_id` (`student_id`),
  KEY `idx_pdf_type` (`pdf_type`),
  KEY `idx_viewed_at` (`viewed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `practice_result` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `student_id` int NOT NULL,
  `paper_id` int NOT NULL,
  `paper_name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `date` date NOT NULL,
  `start_time` time NOT NULL,
  `submit_time` time NOT NULL,
  `total_question` int NOT NULL,
  `time_duration` varchar(255) NOT NULL,
  `attempted_question` int NOT NULL,
  `question_answer` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `percentage` double NOT NULL,
  `added_on` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id` (`id`),
  KEY `idx_practice_result_paper_student` (`paper_id`,`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `privacy_policy_data` (
  `id` int NOT NULL AUTO_INCREMENT,
  `description` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `questions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `subject_id` int NOT NULL,
  `chapter_id` int NOT NULL,
  `question` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `options` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `answer` varchar(255) NOT NULL,
  `question_mask` text NOT NULL,
  `added_by` int NOT NULL,
  `status` int NOT NULL,
  `category` int NOT NULL,
  `added_on` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `site_details` (
  `id` int NOT NULL AUTO_INCREMENT,
  `site_title` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `site_favicon` varchar(255) NOT NULL,
  `site_logo` varchar(255) NOT NULL,
  `site_minilogo` varchar(255) NOT NULL,
  `site_loader` varchar(255) NOT NULL,
  `site_author` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `site_keywords` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `site_description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `enrollment_word` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `copyright_text` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `timezone` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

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

CREATE TABLE IF NOT EXISTS `student_api_tokens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `token` char(64) NOT NULL,
  `source` enum('web_spa','app','admin') NOT NULL DEFAULT 'web_spa',
  `expires_at` datetime DEFAULT NULL,
  `last_used_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_token` (`token`),
  KEY `idx_student` (`student_id`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=233276 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `student_batch_progress` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `batch_id` int NOT NULL,
  `video_pct` decimal(6,2) NOT NULL DEFAULT '0.00',
  `mock_pct` decimal(6,2) NOT NULL DEFAULT '0.00',
  `live_pct` decimal(6,2) NOT NULL DEFAULT '0.00',
  `attendance_pct` decimal(6,2) NOT NULL DEFAULT '0.00',
  `overall_progress_pct` decimal(6,2) NOT NULL DEFAULT '0.00',
  `meets_attendance` tinyint(1) NOT NULL DEFAULT '0',
  `certificate_ready` tinyint(1) NOT NULL DEFAULT '0',
  `login_days` int NOT NULL DEFAULT '0',
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_sb` (`student_id`,`batch_id`),
  KEY `idx_batch` (`batch_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2217 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `student_daily_attendance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `batch_id` int NOT NULL DEFAULT '0',
  `attended_date` date NOT NULL,
  `source` varchar(10) NOT NULL DEFAULT 'web',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_stu_batch_date` (`student_id`,`batch_id`,`attended_date`),
  KEY `idx_batch_student` (`batch_id`,`student_id`)
) ENGINE=InnoDB AUTO_INCREMENT=847549 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `student_device_overrides` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `app_device_setting` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'single_device',
  `web_device_setting` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'single_device',
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_student_id` (`student_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_doubts_class` (
  `doubt_id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `teacher_id` int NOT NULL,
  `batch_id` int NOT NULL,
  `subjects_id` varchar(100) NOT NULL,
  `chapters_id` varchar(500) NOT NULL,
  `users_description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `teacher_description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` varchar(100) NOT NULL,
  `create_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` int NOT NULL COMMENT '0 = pending, 1 = approve, 2 = decline',
  `admin_id` int NOT NULL,
  `attachment` varchar(255) NOT NULL DEFAULT '',
  `attachment_type` varchar(20) NOT NULL DEFAULT '',
  PRIMARY KEY (`doubt_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `student_live_attendance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `live_history_id` int NOT NULL,
  `batch_id` int NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_live` (`student_id`,`live_history_id`),
  KEY `idx_batch` (`batch_id`,`student_id`)
) ENGINE=InnoDB AUTO_INCREMENT=952 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `student_payment_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `batch_id` int NOT NULL,
  `mode` varchar(50) DEFAULT 'offline',
  `transaction_id` varchar(190) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `admin_id` int NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_batch` (`batch_id`)
) ENGINE=InnoDB AUTO_INCREMENT=1786 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `student_video_progress` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `video_lecture_id` int NOT NULL,
  `batch_id` int NOT NULL,
  `progress_pct` decimal(6,2) NOT NULL DEFAULT '0.00',
  `watch_seconds` int NOT NULL DEFAULT '0',
  `completed` tinyint(1) NOT NULL DEFAULT '0',
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_stud_vid_batch` (`student_id`,`video_lecture_id`,`batch_id`),
  KEY `idx_batch_student` (`batch_id`,`student_id`),
  KEY `idx_progress_updated_at` (`updated_at`),
  KEY `idx_progress_student_id` (`student_id`),
  KEY `idx_vp_updated` (`updated_at`),
  KEY `idx_vp_student` (`student_id`)
) ENGINE=InnoDB AUTO_INCREMENT=14194 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `students` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `enrollment_id` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `multi_batch` text NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `image` varchar(255) NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `contact_no` varchar(255) NOT NULL,
  `gender` varchar(255) NOT NULL,
  `dob` date NOT NULL,
  `father_name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `father_designtn` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `address` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `batch_id` text NOT NULL,
  `login_status` int NOT NULL,
  `admission_date` date NOT NULL,
  `status` int NOT NULL,
  `payment_status` int NOT NULL COMMENT '(0 unpaid ) (1 paid)',
  `brewers_check` varchar(50) NOT NULL,
  `token` varchar(500) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `app_version` varchar(100) NOT NULL,
  `added_by` varchar(50) NOT NULL,
  `last_login_app` datetime NOT NULL,
  `pay_mode` int NOT NULL,
  `google_token` text NOT NULL,
  `token_hash` char(64) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`),
  KEY `idx_stud_batch` (`batch_id`(3072)),
  KEY `idx_stud_admin` (`admin_id`)
) ENGINE=InnoDB AUTO_INCREMENT=233277 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `subjective_test_submissions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `test_id` int NOT NULL,
  `student_id` int NOT NULL,
  `admin_id` int NOT NULL,
  `answer_text` longtext NOT NULL,
  `submitted_at` datetime NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'submitted',
  `score` decimal(10,2) DEFAULT NULL,
  `review_note` text,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_test_student` (`test_id`,`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `subjective_tests` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `batch_id` int NOT NULL,
  `subject_id` int NOT NULL,
  `title` varchar(255) NOT NULL,
  `question_text` text NOT NULL,
  `questions_json` longtext,
  `time_duration` int NOT NULL DEFAULT '60',
  `total_marks` decimal(10,2) NOT NULL DEFAULT '100.00',
  `due_date` date DEFAULT NULL,
  `due_time` time DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `added_by` int NOT NULL,
  `added_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `subjects` (
  `id` int NOT NULL AUTO_INCREMENT,
  `subject_name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `status` int NOT NULL,
  `no_of_questions` int NOT NULL,
  `admin_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=86 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `sudent_batchs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `batch_id` int NOT NULL,
  `status` int NOT NULL,
  `create_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `added_by` varchar(100) NOT NULL,
  `admin_id` int NOT NULL,
  `valid_until` date DEFAULT NULL COMMENT 'Per-enrollment validity override',
  `access_modes` varchar(80) DEFAULT NULL COMMENT 'CSV: online,offline,recorded',
  PRIMARY KEY (`id`),
  KEY `idx_sb_student` (`student_id`),
  KEY `idx_sb_batch` (`batch_id`),
  KEY `idx_sb_admin` (`admin_id`)
) ENGINE=InnoDB AUTO_INCREMENT=238484 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `temp_data` (
  `id` int NOT NULL AUTO_INCREMENT,
  `temp` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1232899 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `term_condition_data` (
  `id` int NOT NULL AUTO_INCREMENT,
  `description` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `test_folders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL DEFAULT '0',
  `batch_id` int NOT NULL DEFAULT '0',
  `subject_id` int DEFAULT NULL,
  `parent_id` int DEFAULT NULL,
  `exam_type` tinyint(1) NOT NULL DEFAULT '2' COMMENT '1=mock 2=practice',
  `name` varchar(255) NOT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `added_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_batch_type_parent` (`batch_id`,`exam_type`,`parent_id`),
  KEY `idx_admin_batch` (`admin_id`,`batch_id`),
  KEY `idx_tf_subject` (`subject_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `test_topics` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL DEFAULT '0',
  `batch_id` int NOT NULL DEFAULT '0',
  `subject_id` int NOT NULL DEFAULT '0',
  `name` varchar(255) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `added_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tt_admin_batch_sub` (`admin_id`,`batch_id`,`subject_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `theme_color` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `admin_themes` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `teacher_themes` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_themes` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `frontend_themes` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `login_themes` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` bigint NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `id` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` text NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `email` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `role` int NOT NULL COMMENT '1 - admin, 3 - teacher',
  `teach_education` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `teach_image` varchar(255) NOT NULL,
  `teach_batch` varchar(255) NOT NULL,
  `teach_subject` varchar(255) NOT NULL,
  `teach_gender` varchar(255) NOT NULL,
  `parent_id` int NOT NULL,
  `status` int NOT NULL,
  `token` text NOT NULL,
  `brewers_check` varchar(500) NOT NULL,
  `super_admin` text NOT NULL,
  `access` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=79 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `vacancy` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `last_date` date NOT NULL,
  `mode` varchar(255) NOT NULL,
  `files` varchar(255) NOT NULL,
  `status` int NOT NULL,
  `admin_id` int NOT NULL,
  `added_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `verification_login` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` text NOT NULL,
  `otp` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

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

CREATE TABLE IF NOT EXISTS `video_lectures` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `batch` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `topic` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `subject` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf32 COLLATE utf32_unicode_ci NOT NULL,
  `url` varchar(255) NOT NULL,
  `video_type` varchar(255) NOT NULL,
  `preview_type` varchar(100) NOT NULL,
  `status` int NOT NULL,
  `added_by` int NOT NULL,
  `added_at` datetime NOT NULL,
  `display_order` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1589 DEFAULT CHARSET=latin1;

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

CREATE TABLE IF NOT EXISTS `views_notification_student` (
  `n_id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `notice_type` varchar(100) NOT NULL,
  `views_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`n_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3123 DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `webhook_events` (
  `id` int NOT NULL AUTO_INCREMENT,
  `provider` varchar(20) NOT NULL,
  `event_id` varchar(120) NOT NULL,
  `signature` varchar(255) DEFAULT NULL,
  `headers_json` mediumtext,
  `payload_json` mediumtext,
  `verified` tinyint(1) NOT NULL DEFAULT '0',
  `processed` tinyint(1) NOT NULL DEFAULT '0',
  `error` text,
  `received_at` datetime NOT NULL,
  `processed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_provider_event` (`provider`,`event_id`)
) ENGINE=InnoDB AUTO_INCREMENT=1291 DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `website_enquiries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_hash` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_enquiry_created` (`created_at`),
  KEY `idx_enquiry_ip` (`ip_hash`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `zoom_api_credentials` (
  `id` int NOT NULL AUTO_INCREMENT,
  `android_api_key` varchar(250) NOT NULL,
  `android_api_secret` varchar(250) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;


-- Upgrade schema to new LMS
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

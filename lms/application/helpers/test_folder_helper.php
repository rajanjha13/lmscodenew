<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Ensures test_folders table and exams.folder_id exist (idempotent).
 */
if (!function_exists('test_folder_ensure_schema')) {
    function test_folder_ensure_schema($db)
    {
        if (!$db) {
            return;
        }
        $db->query("CREATE TABLE IF NOT EXISTS `test_folders` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `admin_id` INT(11) NOT NULL DEFAULT 0,
            `batch_id` INT(11) NOT NULL DEFAULT 0,
            `parent_id` INT(11) DEFAULT NULL,
            `exam_type` TINYINT(1) NOT NULL DEFAULT 2 COMMENT '1=mock 2=practice',
            `name` VARCHAR(255) NOT NULL,
            `sort_order` INT(11) NOT NULL DEFAULT 0,
            `added_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_batch_type_parent` (`batch_id`,`exam_type`,`parent_id`),
            KEY `idx_admin_batch` (`admin_id`,`batch_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        $q = $db->query("SHOW COLUMNS FROM `exams` LIKE 'folder_id'");
        if ($q && $q->num_rows() === 0) {
            $db->query("ALTER TABLE `exams` ADD COLUMN `folder_id` INT(11) DEFAULT NULL AFTER `batch_id`");
            $db->query("ALTER TABLE `exams` ADD KEY `idx_exams_folder_id` (`folder_id`)");
        }

        $q2 = $db->query("SHOW COLUMNS FROM `test_folders` LIKE 'subject_id'");
        if ($q2 && $q2->num_rows() === 0) {
            $db->query("ALTER TABLE `test_folders` ADD COLUMN `subject_id` INT(11) DEFAULT NULL AFTER `batch_id`");
            $db->query("ALTER TABLE `test_folders` ADD KEY `idx_tf_subject` (`subject_id`)");
        }
    }
}

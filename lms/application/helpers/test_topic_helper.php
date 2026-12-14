<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Ensures optional test-topic schema used to group exams under a subject.
 */
if (!function_exists('test_topic_ensure_schema')) {
    function test_topic_ensure_schema($db)
    {
        if (!$db) {
            return;
        }

        $db->query("CREATE TABLE IF NOT EXISTS `test_topics` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `admin_id` INT(11) NOT NULL DEFAULT 0,
            `batch_id` INT(11) NOT NULL DEFAULT 0,
            `subject_id` INT(11) NOT NULL DEFAULT 0,
            `name` VARCHAR(255) NOT NULL,
            `status` TINYINT(1) NOT NULL DEFAULT 1,
            `added_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_tt_admin_batch_sub` (`admin_id`,`batch_id`,`subject_id`,`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        $q = $db->query("SHOW COLUMNS FROM `exams` LIKE 'topic_id'");
        if ($q && $q->num_rows() === 0) {
            $db->query("ALTER TABLE `exams` ADD COLUMN `topic_id` INT(11) DEFAULT NULL AFTER `subject_id`");
            $db->query("ALTER TABLE `exams` ADD KEY `idx_exams_topic_id` (`topic_id`)");
        }
    }
}


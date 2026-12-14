<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Add an ordered multi-image / YouTube gallery to course products. */
class Migration_Add_course_media_gallery extends CI_Migration
{
    public function up()
    {
        if ($this->db->table_exists('course_media')) return;
        $this->db->query("CREATE TABLE `course_media` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `course_id` INT NOT NULL,
            `media_type` VARCHAR(20) NOT NULL,
            `file_name` VARCHAR(255) NULL,
            `video_url` VARCHAR(500) NULL,
            `sort_order` INT NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_course_media_course` (`course_id`, `sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down()
    {
        if ($this->db->table_exists('course_media')) {
            $this->db->query('DROP TABLE `course_media`');
        }
    }
}

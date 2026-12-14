<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration 015:
 * 1. Upgrade `homeworks` table to support the full Video-style hierarchy
 *    (multi-batch JSON in `batch_id`, `subject_id`, `topic` chapter ID, `title`,
 *    optional `file_name` attachment, and `status`).
 * 2. Add safe read-performance indexes for lightweight background app sync
 *    and content delta checks.
 */
class Migration_Upgrade_homework_and_sync extends CI_Migration
{
    public function up()
    {
        if ($this->db->table_exists('homeworks')) {
            if (!$this->db->field_exists('title', 'homeworks')) {
                $this->db->query("ALTER TABLE `homeworks` ADD COLUMN `title` VARCHAR(255) NOT NULL DEFAULT '' AFTER `teacher_id`");
            }
            if (!$this->db->field_exists('topic', 'homeworks')) {
                $this->db->query("ALTER TABLE `homeworks` ADD COLUMN `topic` VARCHAR(255) NOT NULL DEFAULT '' AFTER `subject_id`");
            }
            if (!$this->db->field_exists('file_name', 'homeworks')) {
                $this->db->query("ALTER TABLE `homeworks` ADD COLUMN `file_name` VARCHAR(255) NULL DEFAULT NULL AFTER `description`");
            }
            if (!$this->db->field_exists('status', 'homeworks')) {
                $this->db->query("ALTER TABLE `homeworks` ADD COLUMN `status` TINYINT(1) NOT NULL DEFAULT 1 AFTER `file_name`");
            }
            $this->ensureIndex('homeworks', 'idx_homeworks_admin_status_id', '(`admin_id`, `status`, `id`)');
            $this->ensureIndex('homeworks', 'idx_homeworks_subject_date', '(`subject_id`, `date`)');
        }

        if ($this->db->table_exists('video_lectures')) {
            $this->ensureIndex('video_lectures', 'idx_video_admin_status_id', '(`admin_id`, `status`, `id`)');
        }
        if ($this->db->table_exists('book_pdf')) {
            $this->ensureIndex('book_pdf', 'idx_book_admin_status_id', '(`admin_id`, `status`, `id`)');
        }
        if ($this->db->table_exists('notes_pdf')) {
            $this->ensureIndex('notes_pdf', 'idx_notes_admin_status_id', '(`admin_id`, `status`, `id`)');
        }
    }

    public function down()
    {
        // Additive schema columns and read indexes are retained safely on rollback.
    }

    private function ensureIndex($table, $indexName, $columnsSql)
    {
        $exists = $this->db->query(
            "SELECT INDEX_NAME FROM information_schema.STATISTICS
              WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = ?
                AND INDEX_NAME = ?
              LIMIT 1",
            array($table, $indexName)
        )->row_array();

        if (!$exists) {
            $this->db->query("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` {$columnsSql}");
        }
    }
}

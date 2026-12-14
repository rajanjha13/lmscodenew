<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Guarantee one mutable counter row per student, batch and lecture.
 *
 * Migration 007 created a normal composite index because CI3's dbforge does
 * not support the attempted third "unique" argument. Merge any historical
 * duplicates first, then replace it with a real unique key.
 */
class Migration_Make_video_view_usage_unique extends CI_Migration
{
    public function up()
    {
        if (!$this->db->table_exists('video_view_usage')) return;

        $index = $this->db->query(
            "SELECT NON_UNIQUE FROM information_schema.STATISTICS
              WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'video_view_usage'
                AND INDEX_NAME = 'uq_video_view_usage'
              LIMIT 1"
        )->row_array();
        if ($index && (int)$index['NON_UNIQUE'] === 0) return;

        $this->db->query(
            "CREATE TEMPORARY TABLE vv_usage_merge AS
             SELECT MIN(id) AS keep_id, student_id, batch_id, video_id,
                    MAX(views_used) AS views_used,
                    MAX(session_started_at) AS session_started_at,
                    MAX(session_expires_at) AS session_expires_at,
                    MAX(reset_generation) AS reset_generation,
                    MIN(created_at) AS created_at,
                    MAX(updated_at) AS updated_at
               FROM video_view_usage
              GROUP BY student_id, batch_id, video_id"
        );
        $this->db->query(
            "UPDATE video_view_usage u
               JOIN vv_usage_merge m ON m.keep_id = u.id
                SET u.views_used = m.views_used,
                    u.session_started_at = m.session_started_at,
                    u.session_expires_at = m.session_expires_at,
                    u.reset_generation = m.reset_generation,
                    u.created_at = m.created_at,
                    u.updated_at = m.updated_at"
        );
        $this->db->query(
            "DELETE u FROM video_view_usage u
             LEFT JOIN vv_usage_merge m ON m.keep_id = u.id
             WHERE m.keep_id IS NULL"
        );
        $this->db->query('DROP TEMPORARY TABLE vv_usage_merge');

        $old = $this->db->query(
            "SELECT INDEX_NAME FROM information_schema.STATISTICS
              WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'video_view_usage'
                AND INDEX_NAME = 'student_id_batch_id_video_id'
              LIMIT 1"
        )->row_array();
        if ($old) {
            $this->db->query('ALTER TABLE video_view_usage DROP INDEX student_id_batch_id_video_id');
        }
        $this->db->query(
            'ALTER TABLE video_view_usage ADD UNIQUE KEY uq_video_view_usage (student_id,batch_id,video_id)'
        );
    }

    public function down()
    {
        // Uniqueness is a data-integrity requirement and is preserved.
    }
}

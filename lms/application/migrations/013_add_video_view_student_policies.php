<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Per-student overrides for the batch-level video view policy.
 *
 * Rows are sparse: a student gets a row only when an administrator overrides
 * the batch default. Playback itself is stored in the existing compact
 * video_view_usage table (one row per student/batch/video).
 */
class Migration_Add_video_view_student_policies extends CI_Migration
{
    public function up()
    {
        $this->load->dbforge();

        if (!$this->db->table_exists('video_view_student_policies')) {
            $this->dbforge->add_field(array(
                'student_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE),
                'batch_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE),
                'mode' => array('type' => 'VARCHAR', 'constraint' => 12, 'default' => 'inherit'),
                'max_views_per_video' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'default' => 0),
                'updated_by' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => TRUE),
                'created_at' => array('type' => 'DATETIME'),
                'updated_at' => array('type' => 'DATETIME'),
            ));
            $this->dbforge->add_key(array('student_id', 'batch_id'), TRUE);
            $this->dbforge->add_key(array('batch_id', 'mode'));
            $this->dbforge->create_table('video_view_student_policies', TRUE);
        }
    }

    public function down()
    {
        // Additive audit/security data is deliberately preserved on rollback.
    }
}

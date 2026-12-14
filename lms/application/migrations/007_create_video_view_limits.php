<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Optional per-batch lecture view limits. An absent/disabled policy means the
 * legacy unlimited behaviour. This migration creates no policies or usage.
 */
class Migration_Create_video_view_limits extends CI_Migration
{
    public function up()
    {
        $this->load->dbforge();

        if (!$this->db->table_exists('video_view_policies')) {
            $this->dbforge->add_field(array(
                'batch_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE),
                'enabled' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 0),
                'max_views_per_video' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'default' => 0),
                'resume_minutes' => array('type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => TRUE, 'default' => 30),
                'updated_by' => array('type' => 'INT', 'constraint' => 11, 'null' => TRUE),
                'created_at' => array('type' => 'DATETIME'),
                'updated_at' => array('type' => 'DATETIME'),
            ));
            $this->dbforge->add_key('batch_id', TRUE);
            $this->dbforge->create_table('video_view_policies', TRUE);
        }

        if (!$this->db->table_exists('video_view_usage')) {
            $this->dbforge->add_field(array(
                'id' => array('type' => 'BIGINT', 'constraint' => 20, 'unsigned' => TRUE, 'auto_increment' => TRUE),
                'student_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE),
                'batch_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE),
                'video_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE),
                'views_used' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'default' => 0),
                'session_started_at' => array('type' => 'DATETIME', 'null' => TRUE),
                'session_expires_at' => array('type' => 'DATETIME', 'null' => TRUE),
                'session_key_hash' => array('type' => 'CHAR', 'constraint' => 64, 'null' => TRUE),
                'reset_generation' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'default' => 0),
                'created_at' => array('type' => 'DATETIME'),
                'updated_at' => array('type' => 'DATETIME'),
            ));
            $this->dbforge->add_key('id', TRUE);
            $this->dbforge->add_key(array('student_id', 'batch_id', 'video_id'), FALSE, TRUE);
            $this->dbforge->add_key(array('batch_id', 'student_id'));
            $this->dbforge->create_table('video_view_usage', TRUE);
        }

        if (!$this->db->table_exists('video_view_audit')) {
            $this->dbforge->add_field(array(
                'id' => array('type' => 'BIGINT', 'constraint' => 20, 'unsigned' => TRUE, 'auto_increment' => TRUE),
                'action' => array('type' => 'VARCHAR', 'constraint' => 24),
                'student_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => TRUE),
                'batch_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE),
                'video_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => TRUE),
                'actor_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => TRUE),
                'details' => array('type' => 'TEXT', 'null' => TRUE),
                'created_at' => array('type' => 'DATETIME'),
            ));
            $this->dbforge->add_key('id', TRUE);
            $this->dbforge->add_key(array('batch_id', 'student_id', 'created_at'));
            $this->dbforge->create_table('video_view_audit', TRUE);
        }
    }

    public function down()
    {
        // Preserve usage and audit records during rollback.
    }
}

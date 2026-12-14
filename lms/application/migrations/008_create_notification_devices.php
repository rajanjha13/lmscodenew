<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Firebase device registry and per-device delivery audit.
 *
 * This is additive. The historical player_id request field remains accepted by
 * the Android API, but tokens are stored only in this provider-neutral registry.
 */
class Migration_Create_notification_devices extends CI_Migration
{
    public function up()
    {
        $this->load->dbforge();

        if (!$this->db->table_exists('notification_devices')) {
            $this->dbforge->add_field(array(
                'id' => array('type' => 'BIGINT', 'constraint' => 20, 'unsigned' => TRUE, 'auto_increment' => TRUE),
                'student_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE),
                'admin_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => TRUE),
                'token' => array('type' => 'VARCHAR', 'constraint' => 512),
                'token_hash' => array('type' => 'CHAR', 'constraint' => 64),
                'platform' => array('type' => 'VARCHAR', 'constraint' => 20, 'default' => 'android'),
                'app_package' => array('type' => 'VARCHAR', 'constraint' => 150, 'null' => TRUE),
                'app_version' => array('type' => 'VARCHAR', 'constraint' => 32, 'null' => TRUE),
                'device_model' => array('type' => 'VARCHAR', 'constraint' => 150, 'null' => TRUE),
                'active' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 1),
                'last_seen_at' => array('type' => 'DATETIME'),
                'revoked_at' => array('type' => 'DATETIME', 'null' => TRUE),
                'created_at' => array('type' => 'DATETIME'),
                'updated_at' => array('type' => 'DATETIME'),
            ));
            $this->dbforge->add_key('id', TRUE);
            $this->dbforge->add_key('token_hash', FALSE, TRUE);
            $this->dbforge->add_key(array('student_id', 'active'));
            $this->dbforge->add_key(array('admin_id', 'active'));
            $this->dbforge->create_table('notification_devices', TRUE);
        }

        if (!$this->db->table_exists('notification_deliveries')) {
            $this->dbforge->add_field(array(
                'id' => array('type' => 'BIGINT', 'constraint' => 20, 'unsigned' => TRUE, 'auto_increment' => TRUE),
                'event_key' => array('type' => 'CHAR', 'constraint' => 64, 'null' => TRUE),
                'student_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => TRUE),
                'device_id' => array('type' => 'BIGINT', 'constraint' => 20, 'unsigned' => TRUE, 'null' => TRUE),
                'batch_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => TRUE),
                'notification_type' => array('type' => 'VARCHAR', 'constraint' => 64, 'default' => 'general'),
                'provider' => array('type' => 'VARCHAR', 'constraint' => 24, 'default' => 'firebase'),
                'status' => array('type' => 'VARCHAR', 'constraint' => 24),
                'provider_message_id' => array('type' => 'VARCHAR', 'constraint' => 255, 'null' => TRUE),
                'error_code' => array('type' => 'VARCHAR', 'constraint' => 96, 'null' => TRUE),
                'payload_hash' => array('type' => 'CHAR', 'constraint' => 64),
                'attempted_at' => array('type' => 'DATETIME'),
                'created_at' => array('type' => 'DATETIME'),
            ));
            $this->dbforge->add_key('id', TRUE);
            $this->dbforge->add_key(array('event_key', 'device_id'), FALSE, TRUE);
            $this->dbforge->add_key(array('student_id', 'attempted_at'));
            $this->dbforge->add_key(array('batch_id', 'attempted_at'));
            $this->dbforge->add_key(array('status', 'attempted_at'));
            $this->dbforge->create_table('notification_deliveries', TRUE);
        }
    }

    public function down()
    {
        // Preserve registered devices and delivery history during code rollback.
    }
}

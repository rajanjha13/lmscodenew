<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Server-side login throttling storage.
 *
 * Keys are SHA-256 hashes of normalized identifiers and request addresses; raw
 * email addresses, enrollment IDs and IP addresses are never stored here.
 */
class Migration_Create_login_throttles extends CI_Migration
{
    public function up()
    {
        $this->load->dbforge();
        if (!$this->db->table_exists('api_login_throttles')) {
            $this->dbforge->add_field(array(
                'throttle_key' => array('type' => 'CHAR', 'constraint' => 64),
                'failed_attempts' => array('type' => 'TINYINT', 'constraint' => 3, 'unsigned' => TRUE, 'default' => 0),
                'last_failed_at' => array('type' => 'DATETIME'),
                'updated_at' => array('type' => 'DATETIME'),
            ));
            $this->dbforge->add_key('throttle_key', TRUE);
            $this->dbforge->add_key('updated_at');
            $this->dbforge->create_table('api_login_throttles', TRUE);
            return;
        }

        $indexes = $this->db->query("SHOW INDEX FROM api_login_throttles WHERE Key_name = 'updated_at'")->result_array();
        if (empty($indexes)) {
            $this->db->query('ALTER TABLE api_login_throttles ADD INDEX updated_at (updated_at)');
        }
    }

    public function down()
    {
        // Keep security audit state during a code rollback.
    }
}

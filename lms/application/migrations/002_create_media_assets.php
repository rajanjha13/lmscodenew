<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Media registry foundation.
 *
 * This migration is intentionally additive. Existing uploads continue to work
 * unchanged until an individual feature is moved to Media_lifecycle_service.
 * It must be run only by the deployment migration runner, never by a visitor
 * request or an API call.
 */
class Migration_Create_media_assets extends CI_Migration
{
    public function up()
    {
        if ($this->db->table_exists('media_assets')) {
            return;
        }

        $this->load->dbforge();
        $this->dbforge->add_field(array(
            'id' => array('type' => 'BIGINT', 'constraint' => 20, 'unsigned' => TRUE, 'auto_increment' => TRUE),
            // Future white-label installs can provide their own tenant key.
            'tenant_key' => array('type' => 'VARCHAR', 'constraint' => 100, 'default' => 'default'),
            'owner_type' => array('type' => 'VARCHAR', 'constraint' => 64),
            'owner_id' => array('type' => 'VARCHAR', 'constraint' => 64),
            'purpose' => array('type' => 'VARCHAR', 'constraint' => 64),
            // Relative path only; never store a filesystem path supplied by a browser.
            'storage_path' => array('type' => 'VARCHAR', 'constraint' => 512),
            'original_name' => array('type' => 'VARCHAR', 'constraint' => 255, 'null' => TRUE),
            'mime_type' => array('type' => 'VARCHAR', 'constraint' => 191),
            'size_bytes' => array('type' => 'BIGINT', 'constraint' => 20, 'unsigned' => TRUE),
            'checksum_sha256' => array('type' => 'CHAR', 'constraint' => 64, 'null' => TRUE),
            // active -> pending_delete -> deleted. archived supports retained records.
            'status' => array('type' => 'VARCHAR', 'constraint' => 24, 'default' => 'active'),
            'replaced_by_id' => array('type' => 'BIGINT', 'constraint' => 20, 'unsigned' => TRUE, 'null' => TRUE),
            'delete_after' => array('type' => 'DATETIME', 'null' => TRUE),
            'created_at' => array('type' => 'DATETIME'),
            'updated_at' => array('type' => 'DATETIME'),
            'deleted_at' => array('type' => 'DATETIME', 'null' => TRUE),
        ));
        $this->dbforge->add_key('id', TRUE);
        $this->dbforge->add_key(array('tenant_key', 'owner_type', 'owner_id'));
        $this->dbforge->add_key(array('status', 'delete_after'));
        $this->dbforge->add_key('checksum_sha256');
        $this->dbforge->create_table('media_assets', TRUE);
    }

    public function down()
    {
        // Rollback removes only metadata. It never removes physical uploads.
        if ($this->db->table_exists('media_assets')) {
            $this->load->dbforge();
            $this->dbforge->drop_table('media_assets', TRUE);
        }
    }
}

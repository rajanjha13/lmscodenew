<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Paid Soft Copy catalogue and ownership records.
 *
 * Files are deliberately stored outside the public uploads directory.  This
 * migration only adds data structures; it does not modify existing course
 * checkout rows or remove any legacy library PDFs.
 */
class Migration_Create_soft_copy_selling extends CI_Migration
{
    public function up()
    {
        $this->load->dbforge();

        if (!$this->db->table_exists('soft_copy_products')) {
            $this->dbforge->add_field(array(
                'id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'auto_increment' => TRUE),
                'title' => array('type' => 'VARCHAR', 'constraint' => 255),
                'slug' => array('type' => 'VARCHAR', 'constraint' => 191),
                'description' => array('type' => 'TEXT', 'null' => TRUE),
                'cover_image' => array('type' => 'VARCHAR', 'constraint' => 512, 'null' => TRUE),
                // Relative private path only. Never expose this value in an API response.
                'storage_path' => array('type' => 'VARCHAR', 'constraint' => 512),
                'original_name' => array('type' => 'VARCHAR', 'constraint' => 255),
                'mime_type' => array('type' => 'VARCHAR', 'constraint' => 100),
                'size_bytes' => array('type' => 'BIGINT', 'constraint' => 20, 'unsigned' => TRUE),
                'checksum_sha256' => array('type' => 'CHAR', 'constraint' => 64),
                'price' => array('type' => 'DECIMAL', 'constraint' => '12,2'),
                'currency' => array('type' => 'CHAR', 'constraint' => 3, 'default' => 'INR'),
                'status' => array('type' => 'VARCHAR', 'constraint' => 20, 'default' => 'draft'),
                'created_by' => array('type' => 'INT', 'constraint' => 11, 'null' => TRUE),
                'created_at' => array('type' => 'DATETIME'),
                'updated_at' => array('type' => 'DATETIME'),
                'deleted_at' => array('type' => 'DATETIME', 'null' => TRUE),
            ));
            $this->dbforge->add_key('id', TRUE);
            $this->dbforge->add_key('slug', FALSE, TRUE);
            $this->dbforge->add_key(array('status', 'deleted_at'));
            $this->dbforge->create_table('soft_copy_products', TRUE);
        }

        if (!$this->db->table_exists('soft_copy_entitlements')) {
            $this->dbforge->add_field(array(
                'id' => array('type' => 'BIGINT', 'constraint' => 20, 'unsigned' => TRUE, 'auto_increment' => TRUE),
                'student_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE),
                'product_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE),
                'order_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE),
                'order_item_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE),
                'status' => array('type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'),
                'download_count' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'default' => 0),
                'last_download_at' => array('type' => 'DATETIME', 'null' => TRUE),
                'revoked_at' => array('type' => 'DATETIME', 'null' => TRUE),
                'created_at' => array('type' => 'DATETIME'),
                'updated_at' => array('type' => 'DATETIME'),
            ));
            $this->dbforge->add_key('id', TRUE);
            // One entitlement per paid order item makes webhook and return-page retries harmless.
            $this->dbforge->add_key('order_item_id', FALSE, TRUE);
            $this->dbforge->add_key(array('student_id', 'status'));
            $this->dbforge->add_key(array('product_id', 'status'));
            $this->dbforge->create_table('soft_copy_entitlements', TRUE);
        }

        // Item type keeps legacy course orders fully compatible while allowing
        // one payment record to represent a protected PDF purchase.
        $item_cols = array_flip($this->db->list_fields('order_items'));
        if (!isset($item_cols['item_type'])) {
            $this->db->query("ALTER TABLE `order_items` ADD `item_type` VARCHAR(24) NOT NULL DEFAULT 'course' AFTER `order_id`");
        }
        if (!isset($item_cols['soft_copy_product_id'])) {
            $this->db->query("ALTER TABLE `order_items` ADD `soft_copy_product_id` INT NULL AFTER `course_id`");
        }
        // Course id used to be required. A soft-copy line has no course, so it
        // must be nullable. Existing course rows and their indexes are retained.
        $this->db->query("ALTER TABLE `order_items` MODIFY `course_id` INT NULL");
        $indexes = $this->db->query("SHOW INDEX FROM `order_items`")->result_array();
        $has_index = false;
        foreach ($indexes as $index) {
            if ((string) $index['Key_name'] === 'idx_soft_copy_product') {
                $has_index = true;
                break;
            }
        }
        if (!$has_index) {
            $this->db->query("ALTER TABLE `order_items` ADD INDEX `idx_soft_copy_product` (`soft_copy_product_id`)");
        }
    }

    public function down()
    {
        // A rollback never deletes buyer entitlements or files: financial and
        // download records are retained for audit and support.
    }
}

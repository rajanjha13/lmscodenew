<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Optional, additive PDF product grouping; no course or order table changes. */
class Migration_Add_soft_copy_category extends CI_Migration
{
    public function up()
    {
        if (!$this->db->table_exists('soft_copy_products')) {
            throw new RuntimeException('Soft Copy Selling schema is missing.');
        }
        if (!in_array('category', $this->db->list_fields('soft_copy_products'), true)) {
            if (!$this->db->query("ALTER TABLE `soft_copy_products` ADD `category` VARCHAR(120) NULL AFTER `description`")) {
                throw new RuntimeException('Could not add PDF category.');
            }
        }
    }

    public function down()
    {
        // Preserve merchant-authored categories. An explicit, reviewed rollback
        // may drop the column only after confirming no live category data exists.
    }
}

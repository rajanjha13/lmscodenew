<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Add link delivery without changing or deleting existing private PDF files. */
class Migration_Add_soft_copy_external_url extends CI_Migration
{
    public function up()
    {
        if (!$this->db->table_exists('soft_copy_products')) {
            throw new RuntimeException('Soft copy products table is missing.');
        }
        if (!in_array('external_url', $this->db->list_fields('soft_copy_products'), true)) {
            if (!$this->db->query('ALTER TABLE `soft_copy_products` ADD `external_url` TEXT NULL AFTER `storage_path`')) {
                throw new RuntimeException('Could not add external_url.');
            }
        }
    }

    public function down()
    {
        // Retain buyer delivery data during rollback.
    }
}

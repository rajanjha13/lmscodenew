<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Add an optional, validated YouTube promo video to storefront products.
 * Existing courses remain unchanged because the column is nullable.
 */
class Migration_Add_course_product_video extends CI_Migration
{
    public function up()
    {
        if (!$this->db->table_exists('courses')) {
            return;
        }
        $fields = $this->db->list_fields('courses');
        if (!in_array('promo_video_url', $fields, true)) {
            $this->db->query('ALTER TABLE `courses` ADD `promo_video_url` VARCHAR(500) NULL AFTER `image`');
        }
    }

    public function down()
    {
        if ($this->db->table_exists('courses') && in_array('promo_video_url', $this->db->list_fields('courses'), true)) {
            $this->db->query('ALTER TABLE `courses` DROP COLUMN `promo_video_url`');
        }
    }
}

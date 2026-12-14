<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Reuse the course taxonomy for paid PDFs and centralise home-delivery pricing.
 * All changes are additive; legacy category text and per-course fees are kept.
 */
class Migration_Unify_catalog_taxonomy_and_delivery extends CI_Migration
{
    public function up()
    {
        $fields = $this->db->list_fields('soft_copy_products');
        if (!in_array('cat_id', $fields, true)) {
            $this->db->query('ALTER TABLE `soft_copy_products` ADD `cat_id` INT NULL AFTER `category`, ADD INDEX `cat_id` (`cat_id`)');
        }
        $fields = $this->db->list_fields('soft_copy_products');
        if (!in_array('sub_cat_id', $fields, true)) {
            $this->db->query('ALTER TABLE `soft_copy_products` ADD `sub_cat_id` INT NULL AFTER `cat_id`, ADD INDEX `sub_cat_id` (`sub_cat_id`)');
        }

        // Best-effort mapping for old free-text categories; unmatched text remains intact.
        $this->db->query("UPDATE soft_copy_products p INNER JOIN batch_category c ON LOWER(TRIM(c.name)) = LOWER(TRIM(p.category)) SET p.cat_id = c.id WHERE p.cat_id IS NULL AND p.category IS NOT NULL AND p.category <> ''");

        // Reuse the dominant existing course delivery fee as the institute-wide default.
        $existing = $this->db->get_where('general_settings', array('key_text' => 'storefront_shipping_charge_home_delivery'), 1)->row_array();
        if (!$existing) {
            $fee = 0.0;
            if ($this->db->table_exists('courses') && in_array('physical_home_delivery_fee', $this->db->list_fields('courses'), true)) {
                $row = $this->db->query('SELECT physical_home_delivery_fee AS fee, COUNT(*) AS uses_count FROM courses WHERE physical_home_delivery_fee > 0 GROUP BY physical_home_delivery_fee ORDER BY uses_count DESC, physical_home_delivery_fee DESC LIMIT 1')->row_array();
                if ($row) $fee = max(0.0, (float) $row['fee']);
            }
            $this->db->insert('general_settings', array(
                'key_text' => 'storefront_shipping_charge_home_delivery',
                'velue_text' => number_format($fee, 2, '.', ''),
            ));
        }
    }

    public function down()
    {
        // Keep catalogue assignments and delivery configuration on rollback.
    }
}

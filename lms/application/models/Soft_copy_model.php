<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Owns paid-PDF catalogue visibility and entitlement checks.
 * Private paths never leave this model/controller boundary.
 */
class Soft_copy_model extends CI_Model
{
    /** Student purchase history includes pending orders, but never grants a download until paid. */
    public function purchase_history_for_student($student_id)
    {
        if (!$this->db->table_exists('soft_copy_entitlements') || !$this->db->table_exists('orders')) return array();
        return $this->db->query("SELECT o.id AS order_id, o.order_no, o.status AS order_status,
                    o.currency, o.created_at AS ordered_at, oi.course_name AS title,
                    oi.line_total, e.id AS entitlement_id
                FROM `orders` o
                INNER JOIN `order_items` oi ON oi.order_id = o.id AND oi.item_type = 'soft_copy'
                LEFT JOIN `soft_copy_entitlements` e ON e.order_item_id = oi.id
                    AND e.student_id = o.student_id AND e.status = 'active'
                WHERE o.student_id = ? ORDER BY o.id DESC, oi.id DESC LIMIT 100",
            array((int) $student_id))->result_array();
    }

    public function public_catalog()
    {
        if (!$this->db->table_exists('soft_copy_products')) return array();
        $rows = $this->db->query("SELECT p.id, p.title, p.slug, p.description,
                p.cat_id, p.sub_cat_id, COALESCE(c.name, p.category) AS category,
                s.name AS subcategory, p.cover_image, p.price, p.currency
            FROM `soft_copy_products` p
            LEFT JOIN `batch_category` c ON c.id = p.cat_id AND c.status = 1
            LEFT JOIN `batch_subcategory` s ON s.id = p.sub_cat_id AND s.cat_id = p.cat_id AND s.status = 1
            WHERE p.`status` = 'published' AND p.`deleted_at` IS NULL
            ORDER BY p.id DESC")->result_array();
        foreach ($rows as &$row) {
            $path = (string) $row['cover_image'];
            $row['cover_url'] = strpos($path, 'uploads/soft-copy-covers/') === 0
                ? base_url($path) : null;
        }
        unset($row);
        return $rows;
    }

    public function entitlements_for_student($student_id)
    {
        if (!$this->db->table_exists('soft_copy_entitlements')) return array();
        return $this->db->query("SELECT e.id, e.order_id, e.download_count, e.last_download_at, e.created_at,
                    p.title, p.slug, p.cover_image, p.original_name
             FROM `soft_copy_entitlements` e
             INNER JOIN `soft_copy_products` p ON p.id = e.product_id
             INNER JOIN `orders` o ON o.id = e.order_id
             WHERE e.student_id = ? AND e.status = 'active' AND p.deleted_at IS NULL AND o.status = 'paid'
             ORDER BY e.id DESC", array((int) $student_id))->result_array();
    }

    public function find_download_for_owner($entitlement_id, $student_id)
    {
        if (!$this->db->table_exists('soft_copy_entitlements')) return null;
        $row = $this->db->query("SELECT e.*, p.storage_path, p.original_name, p.mime_type, p.title, p.external_url
             FROM `soft_copy_entitlements` e
             INNER JOIN `soft_copy_products` p ON p.id = e.product_id
             INNER JOIN `orders` o ON o.id = e.order_id
             WHERE e.id = ? AND e.student_id = ? AND e.status = 'active' AND p.deleted_at IS NULL AND o.status = 'paid'
             LIMIT 1", array((int) $entitlement_id, (int) $student_id))->row_array();
        return $row ?: null;
    }

    /** A browser link expires quickly and never contains a storage path. */
    public function signed_download_url($entitlement_id, $student_id)
    {
        $key = (string) $this->config->item('encryption_key');
        if ($key === '') return null;
        $expires = time() + 300;
        $message = (int) $entitlement_id . '|' . (int) $student_id . '|' . $expires;
        $signature = hash_hmac('sha256', $message, $key);
        return base_url('api/v1/soft-copies/download/' . (int) $entitlement_id)
            . '?e=' . $expires . '&s=' . $signature;
    }

    public function signed_download_is_valid(array $row, $expires, $signature)
    {
        $key = (string) $this->config->item('encryption_key');
        if ($key === '' || !ctype_digit((string) $expires) || (int) $expires < time()
            || (int) $expires > time() + 300 || !preg_match('/^[a-f0-9]{64}$/', (string) $signature)) return false;
        $message = (int) $row['id'] . '|' . (int) $row['student_id'] . '|' . (int) $expires;
        return hash_equals(hash_hmac('sha256', $message, $key), (string) $signature);
    }

    public function find_paid_download($entitlement_id)
    {
        if (!$this->db->table_exists('soft_copy_entitlements')) return null;
        $row = $this->db->query("SELECT e.*, p.storage_path, p.original_name, p.mime_type, p.title, p.external_url
            FROM `soft_copy_entitlements` e
            INNER JOIN `soft_copy_products` p ON p.id = e.product_id
            INNER JOIN `orders` o ON o.id = e.order_id
            WHERE e.id = ? AND e.status = 'active' AND p.deleted_at IS NULL AND o.status = 'paid' LIMIT 1",
            array((int) $entitlement_id))->row_array();
        return $row ?: null;
    }

    /** Grant exactly once for a paid line; safe when both a webhook and return flow run. */
    public function grant_for_paid_item($student_id, $order_id, array $item)
    {
        if (!$this->db->table_exists('soft_copy_entitlements')) return false;
        $product_id = (int) ($item['soft_copy_product_id'] ?? 0);
        $item_id = (int) ($item['id'] ?? 0);
        if ($student_id <= 0 || $order_id <= 0 || $product_id <= 0 || $item_id <= 0) return false;

        $exists = $this->db->query('SELECT id FROM `soft_copy_entitlements` WHERE order_item_id = ? LIMIT 1', array($item_id))->row_array();
        if ($exists) return true;
        return (bool) $this->db->insert('soft_copy_entitlements', array(
            'student_id' => $student_id,
            'product_id' => $product_id,
            'order_id' => $order_id,
            'order_item_id' => $item_id,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
    }

    /** Update only after file access has been authorised and opened. */
    public function record_download($entitlement_id)
    {
        $this->db->set('download_count', 'download_count + 1', FALSE)
                 ->set('last_download_at', date('Y-m-d H:i:s'))
                 ->set('updated_at', date('Y-m-d H:i:s'))
                 ->where('id', (int) $entitlement_id)
                 ->update('soft_copy_entitlements');
    }
}

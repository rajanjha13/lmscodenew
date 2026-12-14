<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Additive registry for managed uploads.
 *
 * No existing screen calls this service yet. New callers must first finish the
 * database write, then retire a replaced asset. This ordering prevents broken
 * course images or files if a form submission fails halfway through.
 */
class Media_lifecycle_service
{
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->database();
    }

    public function register_active(array $asset)
    {
        $required = array('owner_type', 'owner_id', 'purpose', 'storage_path', 'mime_type', 'size_bytes');
        foreach ($required as $field) {
            if (!array_key_exists($field, $asset) || $asset[$field] === '') {
                throw new InvalidArgumentException('Missing media asset field: ' . $field);
            }
        }

        $path = $this->normalise_relative_path($asset['storage_path']);
        $now = date('Y-m-d H:i:s');
        $record = array(
            'tenant_key' => isset($asset['tenant_key']) ? (string) $asset['tenant_key'] : 'default',
            'owner_type' => (string) $asset['owner_type'],
            'owner_id' => (string) $asset['owner_id'],
            'purpose' => (string) $asset['purpose'],
            'storage_path' => $path,
            'original_name' => isset($asset['original_name']) ? basename((string) $asset['original_name']) : null,
            'mime_type' => (string) $asset['mime_type'],
            'size_bytes' => (int) $asset['size_bytes'],
            'checksum_sha256' => isset($asset['checksum_sha256']) ? (string) $asset['checksum_sha256'] : null,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        );
        $this->CI->db->insert('media_assets', $record);
        return (int) $this->CI->db->insert_id();
    }

    public function retire_after_replacement($old_asset_id, $replacement_asset_id, $grace_days = 7)
    {
        $old_asset_id = (int) $old_asset_id;
        $replacement_asset_id = (int) $replacement_asset_id;
        if ($old_asset_id < 1 || $replacement_asset_id < 1 || $old_asset_id === $replacement_asset_id) {
            throw new InvalidArgumentException('Invalid media replacement relationship.');
        }

        $now = date('Y-m-d H:i:s');
        $delete_after = date('Y-m-d H:i:s', time() + (max(1, (int) $grace_days) * 86400));
        $this->CI->db->where('id', $old_asset_id)->where('status', 'active')->update('media_assets', array(
            'status' => 'pending_delete',
            'replaced_by_id' => $replacement_asset_id,
            'delete_after' => $delete_after,
            'updated_at' => $now,
        ));
        return $this->CI->db->affected_rows() === 1;
    }

    /**
     * Mark a previously registered active file as pending deletion after the
     * caller has safely moved it to the recovery area. This never deletes a
     * physical file; the caller supplies the new recovery-relative path.
     */
    public function retire_replaced_path($owner_type, $owner_id, $purpose, $active_path, $retired_path, $replacement_asset_id, $grace_days = 7)
    {
        $owner_id = (string) $owner_id;
        $replacement_asset_id = (int) $replacement_asset_id;
        $active_path = $this->normalise_relative_path($active_path);
        $retired_path = $this->normalise_relative_path($retired_path);
        if ($owner_id === '' || $replacement_asset_id < 1 || $active_path === $retired_path) {
            throw new InvalidArgumentException('Invalid media replacement path relationship.');
        }

        $old = $this->CI->db->select('id')
            ->where('owner_type', (string) $owner_type)
            ->where('owner_id', $owner_id)
            ->where('purpose', (string) $purpose)
            ->where('storage_path', $active_path)
            ->where('status', 'active')
            ->order_by('id', 'DESC')
            ->get('media_assets', 1)
            ->row_array();
        if (empty($old['id'])) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $delete_after = date('Y-m-d H:i:s', time() + (max(1, (int) $grace_days) * 86400));
        $this->CI->db->where('id', (int) $old['id'])->where('status', 'active')->update('media_assets', array(
            'storage_path' => $retired_path,
            'status' => 'pending_delete',
            'replaced_by_id' => $replacement_asset_id,
            'delete_after' => $delete_after,
            'updated_at' => $now,
        ));
        return $this->CI->db->affected_rows() === 1;
    }

    private function normalise_relative_path($path)
    {
        $path = ltrim(str_replace('\\', '/', (string) $path), '/');
        if ($path === '' || strpos($path, '../') !== false || strpos($path, "\0") !== false) {
            throw new InvalidArgumentException('Invalid media storage path.');
        }
        return $path;
    }
}

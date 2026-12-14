<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** CLI-only lifecycle cleanup for files explicitly retired after replacement. */
class Storage_maintenance extends CI_Controller
{
    /** Legacy cron entry retained, but age alone must never authorize deletion. */
    public function purge_retired()
    {
        if (!$this->input->is_cli_request()) { show_404(); return; }
        echo "Legacy age-only cleanup disabled. Use registry-managed cleanup after review. No files deleted.\n";
    }

    /** Require an existing replacement inside active uploads, not a retired file. */
    private function replacementFileExists($root, $storagePath)
    {
        $relative = str_replace('\\', '/', (string) $storagePath);
        if (strpos($relative, 'uploads/') !== 0 || strpos($relative, "\0") !== false ||
            preg_match('~(^|/)\.{1,2}(/|$)~', $relative)) { return false; }
        $uploads = realpath($root.'/uploads');
        $resolved = realpath($root.'/'.$relative);
        if ($uploads === false || $resolved === false || !is_file($resolved)) { return false; }
        $prefix = rtrim(str_replace('\\', '/', $uploads), '/').'/';
        $resolved = str_replace('\\', '/', $resolved);
        return strpos($resolved, $prefix) === 0 && strpos($resolved, $prefix.'_retired/') !== 0;
    }

    /**
     * Read-only registry overview for the scheduled-maintenance operator.
     * This never changes files or database rows and remains CLI-only.
     */
    public function media_registry_report()
    {
        if (!$this->input->is_cli_request()) { show_404(); return; }
        $this->load->database();
        if (!$this->db->table_exists('media_assets')) {
            echo "Media registry is not installed. Run the controlled migration first.\n";
            return;
        }

        $rows = $this->db->select('status, COUNT(*) AS total, COALESCE(SUM(size_bytes), 0) AS bytes')
            ->from('media_assets')
            ->group_by('status')
            ->order_by('status', 'ASC')
            ->get()->result_array();
        $due = (int) $this->db->where('status', 'pending_delete')
            ->where('delete_after <=', date('Y-m-d H:i:s'))
            ->count_all_results('media_assets');

        echo json_encode(array(
            'generated_at' => date('c'),
            'by_status' => $rows,
            'pending_delete_due' => $due,
            'note' => 'Read-only report. Registry-managed retired files are purged only by the scheduled CLI worker after their grace period.',
        ), JSON_UNESCAPED_SLASHES) . "\n";
    }

    /**
     * Finds registry records created before replacement linking was available.
     *
     * Default is a strict dry run. A candidate is reported only when its active
     * file is gone, exactly one matching recovery file exists, and a newer
     * active replacement exists for the same owner and purpose. This method
     * never deletes a file. Passing `apply` updates only the registry state;
     * physical cleanup remains a separate future worker.
     *
     * Usage:
     *   php index.php storage_maintenance reconcile_retired_registry
     *   php index.php storage_maintenance reconcile_retired_registry apply
     */
    public function reconcile_retired_registry($mode = 'dry-run')
    {
        if (!$this->input->is_cli_request()) { show_404(); return; }
        $this->load->database();
        if (!$this->db->table_exists('media_assets')) {
            echo "Media registry is not installed. Run the controlled migration first.\n";
            return;
        }

        $apply = ((string) $mode === 'apply');
        $root = rtrim(FCPATH, '/');
        $recoveryRoot = $root.'/uploads/_retired/';
        $rows = $this->db->where('status', 'active')->order_by('id', 'ASC')->get('media_assets')->result_array();
        $candidates = array();
        $skipped = array('active_file_present' => 0, 'no_recovery_match' => 0, 'ambiguous_recovery_match' => 0, 'no_active_replacement' => 0, 'replacement_file_unavailable' => 0);
        $applied = 0;

        foreach ($rows as $row) {
            $activePath = ltrim(str_replace('\\', '/', (string) $row['storage_path']), '/');
            if ($activePath === '' || strpos($activePath, '../') !== false) {
                $skipped['no_recovery_match']++;
                continue;
            }
            if (is_file($root.'/'.$activePath)) {
                $skipped['active_file_present']++;
                continue;
            }

            $baseName = basename($activePath);
            if ($baseName === '' || !is_dir($recoveryRoot)) {
                $skipped['no_recovery_match']++;
                continue;
            }
            $matches = array();
            $suffix = '_'.$baseName;
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($recoveryRoot, FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $item) {
                if (!$item->isFile()) {
                    continue;
                }
                $candidateName = $item->getFilename();
                if (strlen($candidateName) > strlen($suffix) && substr($candidateName, -strlen($suffix)) === $suffix) {
                    $matches[] = $item->getPathname();
                }
            }
            if (count($matches) === 0) {
                $skipped['no_recovery_match']++;
                continue;
            }
            if (count($matches) !== 1) {
                $skipped['ambiguous_recovery_match']++;
                continue;
            }

            $replacement = $this->db->select('id, storage_path')
                ->where('owner_type', (string) $row['owner_type'])
                ->where('owner_id', (string) $row['owner_id'])
                ->where('purpose', (string) $row['purpose'])
                ->where('status', 'active')
                ->where('id >', (int) $row['id'])
                ->order_by('id', 'DESC')
                ->get('media_assets', 1)
                ->row_array();
            if (empty($replacement['id'])) {
                $skipped['no_active_replacement']++;
                continue;
            }
            if (!$this->replacementFileExists($root, $replacement['storage_path'])) {
                $skipped['replacement_file_unavailable']++;
                continue;
            }

            $retiredPath = ltrim(str_replace('\\', '/', substr($matches[0], strlen($root) + 1)), '/');
            $candidate = array(
                'asset_id' => (int) $row['id'],
                'replacement_asset_id' => (int) $replacement['id'],
                'from' => $activePath,
                'to' => $retiredPath,
            );
            $candidates[] = $candidate;

            if ($apply) {
                $this->db->where('id', (int) $row['id'])->where('status', 'active')->update('media_assets', array(
                    'storage_path' => $retiredPath,
                    'status' => 'pending_delete',
                    'replaced_by_id' => (int) $replacement['id'],
                    'delete_after' => date('Y-m-d H:i:s', time() + (7 * 86400)),
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
                if ($this->db->affected_rows() === 1) {
                    $applied++;
                }
            }
        }

        echo json_encode(array(
            'mode' => $apply ? 'apply' : 'dry-run',
            'candidates' => $candidates,
            'candidate_count' => count($candidates),
            'applied_count' => $applied,
            'skipped' => $skipped,
            'note' => 'No physical files are deleted by this command.',
        ), JSON_UNESCAPED_SLASHES) . "\n";
    }

    /**
     * Deletes only registry-managed files that have completed their recovery
     * grace period. Default mode is read-only; scheduled runs must pass apply.
     *
     * A path is accepted only when it is inside uploads/_retired after resolving
     * symlinks. This protects active uploads even if a malformed DB record exists.
     *
     * Usage:
     *   php index.php storage_maintenance purge_due_media_assets
     *   php index.php storage_maintenance purge_due_media_assets apply
     */
    public function purge_due_media_assets($mode = 'dry-run')
    {
        if (!$this->input->is_cli_request()) { show_404(); return; }
        $this->load->database();
        if (!$this->db->table_exists('media_assets')) {
            echo "Media registry is not installed.\n";
            return;
        }

        $apply = ((string) $mode === 'apply');
        $root = rtrim(FCPATH, '/');
        $retiredRoot = realpath($root.'/uploads/_retired');
        if ($retiredRoot === false || !is_dir($retiredRoot)) {
            echo json_encode(array('mode' => $apply ? 'apply' : 'dry-run', 'due' => 0, 'deleted' => 0, 'skipped' => 0, 'note' => 'Retired upload directory is unavailable.')) . "\n";
            return;
        }
        $retiredPrefix = rtrim(str_replace('\\', '/', $retiredRoot), '/').'/';
        $rows = $this->db->where('status', 'pending_delete')
            ->where('delete_after <=', date('Y-m-d H:i:s'))
            ->order_by('id', 'ASC')
            ->get('media_assets')->result_array();

        $deleted = 0;
        $skipped = 0;
        $candidates = array();
        foreach ($rows as $row) {
            $relative = ltrim(str_replace('\\', '/', (string) $row['storage_path']), '/');
            if (strpos($relative, 'uploads/_retired/') !== 0 || strpos($relative, '../') !== false || strpos($relative, "\0") !== false) {
                $skipped++;
                continue;
            }
            $fullPath = $root.'/'.$relative;
            $resolved = realpath($fullPath);
            // A missing file can safely be finalised: it no longer occupies storage.
            $missing = ($resolved === false);
            if (!$missing && (strpos(str_replace('\\', '/', $resolved), $retiredPrefix) !== 0 || !is_file($resolved))) {
                $skipped++;
                continue;
            }
            $candidates[] = array('asset_id' => (int) $row['id'], 'path' => $relative, 'missing' => $missing);
            if (!$apply) {
                continue;
            }
            if (!$missing && !@unlink($resolved)) {
                $skipped++;
                continue;
            }
            $this->db->where('id', (int) $row['id'])->where('status', 'pending_delete')->update('media_assets', array(
                'status' => 'deleted',
                'deleted_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            if ($this->db->affected_rows() === 1) {
                $deleted++;
            }
        }
        echo json_encode(array(
            'mode' => $apply ? 'apply' : 'dry-run',
            'due' => count($rows),
            'candidates' => $candidates,
            'deleted' => $deleted,
            'skipped' => $skipped,
        ), JSON_UNESCAPED_SLASHES) . "\n";
    }
}

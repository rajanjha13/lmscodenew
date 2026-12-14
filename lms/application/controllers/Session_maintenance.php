<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * CLI-only maintenance for CodeIgniter database sessions.
 * Run daily: php index.php session_maintenance cleanup
 */
class Session_maintenance extends CI_Controller
{
    private $batch_size = 5000;

    public function cleanup()
    {
        if (!$this->input->is_cli_request()) {
            show_404();
            return;
        }

        if (!$this->db->table_exists('ci_sessions')) {
            echo "ci_sessions table not found\n";
            return;
        }

        $has_index = $this->db->query("SHOW INDEX FROM `ci_sessions` WHERE Key_name = 'ci_sessions_id'")->num_rows() > 0;
        if (!$has_index) {
            $this->db->query('ALTER TABLE `ci_sessions` ADD INDEX `ci_sessions_id` (`id`)');
        }

        // Respect the LMS's own login-session lifetime. This avoids making a
        // device or browser sign in again sooner than the site is configured to.
        $retention_seconds = (int) $this->config->item('sess_expiration');
        if ($retention_seconds <= 0) {
            echo "No finite session expiry is configured; cleanup skipped\n";
            return;
        }

        $cutoff = time() - $retention_seconds;
        $deleted = 0;
        do {
            $this->db->query('DELETE FROM `ci_sessions` WHERE `timestamp` < ? LIMIT ' . (int) $this->batch_size, array($cutoff));
            $batch_deleted = $this->db->affected_rows();
            $deleted += $batch_deleted;
            if ($batch_deleted > 0) {
                sleep(1);
            }
        } while ($batch_deleted > 0);

        echo "Expired sessions removed: {$deleted}\n";
    }
}

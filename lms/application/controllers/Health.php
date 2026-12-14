<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Read-only readiness endpoint for the isolated staging service.
 * It intentionally exposes no hostnames, credentials, paths, versions or data.
 */
class Health extends CI_Controller
{
    public function index()
    {
        $checks = array(
            'application' => 'ok',
            'database' => 'failed',
            'runtime_storage' => 'failed',
            'uploads' => 'failed',
            'schema' => 'failed',
        );

        try {
            $query = $this->db->query('SELECT 1 AS ready');
            if ($query && (int) $query->row()->ready === 1) {
                $checks['database'] = 'ok';
            }
            if ($this->db->table_exists('migrations')) {
                $row = $this->db->select('version')->limit(1)->get('migrations')->row_array();
                if (isset($row['version']) && (int) $row['version'] >= 8) {
                    $checks['schema'] = 'ok';
                }
            }
        } catch (Throwable $error) {
            log_message('error', 'Staging readiness database check failed.');
        }

        if (is_dir(APPPATH . 'cache') && is_writable(APPPATH . 'cache')) {
            $checks['runtime_storage'] = 'ok';
        }
        if (is_dir(FCPATH . 'uploads') && is_writable(FCPATH . 'uploads')) {
            $checks['uploads'] = 'ok';
        }

        $healthy = !in_array('failed', $checks, true);
        $payload = array(
            'status' => $healthy ? 'ok' : 'degraded',
            'service' => 'nexedu-lms-staging',
            'checks' => $checks,
            'timestamp' => gmdate('c'),
        );

        $this->output
            ->set_status_header($healthy ? 200 : 503)
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, max-age=0')
            ->set_header('X-Robots-Tag: noindex, nofollow')
            ->set_output(json_encode($payload));
    }
}

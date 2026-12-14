<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/Api_v1_Controller.php';

/** Public catalogue and authenticated purchase-library download endpoints. */
class Soft_copies extends Api_v1_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Soft_copy_model');
    }

    public function index()
    {
        $this->load->helper('website_builder');
        if (wb_storefront_mode() !== 'commerce') $this->fail('disabled', 'Soft Copy Selling is unavailable.', 403);
        $this->ok(array('items' => $this->Soft_copy_model->public_catalog()));
    }

    public function mine()
    {
        $auth = $this->require_auth();
        $items = $this->Soft_copy_model->entitlements_for_student((int) $auth['student']['id']);
        foreach ($items as &$item) {
            $item['download_url'] = $this->Soft_copy_model->signed_download_url((int) $item['id'], (int) $auth['student']['id']);
        }
        unset($item);
        $this->ok(array('items' => $items));
    }

    public function download($entitlement_id = 0)
    {
        $row = $this->Soft_copy_model->find_paid_download((int) $entitlement_id);
        if (!$row) $this->fail('not_found', 'This download is not available for your account.', 404);

        $auth = $this->optional_auth();
        $is_owner = $auth && (int) $auth['student']['id'] === (int) $row['student_id'];
        $expires = (string) $this->query_param('e', '');
        $signature = (string) $this->query_param('s', '');
        if (!$is_owner && !$this->Soft_copy_model->signed_download_is_valid($row, $expires, $signature)) {
            $this->fail('forbidden', 'This download link is expired or invalid.', 403);
        }

        if (!empty($row['external_url'])) {
            // The LMS grants access only after payment. The external host controls
            // whether its URL can subsequently be shared or downloaded again.
            $url = (string) $row['external_url'];
            $parts = parse_url($url);
            if (!filter_var($url, FILTER_VALIDATE_URL) || !$parts
                || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
                || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
                || preg_match('/[\x00-\x1F\x7F]/', $url)) {
                log_message('error', 'Invalid soft copy URL for entitlement ' . (int) $row['id']);
                $this->fail('file_unavailable', 'This link is temporarily unavailable. Please contact support.', 503);
            }
            $this->Soft_copy_model->record_download((int) $row['id']);
            header('Referrer-Policy: no-referrer');
            header('Cache-Control: private, no-store, max-age=0');
            header('Location: ' . $url, true, 302);
            exit;
        }

        // A product record stores a relative name; basename prevents directory traversal
        // even if a legacy admin record is malformed.
        $path = '/uploads/soft-copies/' . basename((string) $row['storage_path']);
        if (!is_file($path) || !is_readable($path)) {
            log_message('error', 'Soft copy file missing for entitlement ' . (int) $row['id']);
            $this->fail('file_unavailable', 'This file is temporarily unavailable. Please contact support.', 503);
        }
        $safe_name = preg_replace('/[^A-Za-z0-9._ -]/', '_', (string) $row['original_name']);
        $mime = strtolower((string) $row['mime_type']) === 'application/pdf' ? 'application/pdf' : 'application/octet-stream';
        $this->Soft_copy_model->record_download((int) $row['id']);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="' . $safe_name . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        readfile($path);
        exit;
    }
}

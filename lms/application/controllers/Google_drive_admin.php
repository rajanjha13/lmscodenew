<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Admin controller for per-institute Google Drive Video Storage configuration,
 * OAuth 2.0 connection, folder provisioning, and live verification.
 */
class Google_drive_admin extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('GoogleDriveCredentialManager', null, 'gdrive');

        $role = (int) $this->session->userdata('role');
        if ($role !== 1 || (int) $this->session->userdata('uid') <= 0) {
            redirect(base_url('login'));
        }
    }

    private function admin_id()
    {
        return (int) $this->session->userdata('uid');
    }

    private function callback_uri()
    {
        return rtrim(base_url(), '/') . '/admin/google-drive-settings/callback';
    }

    private function origin_uri()
    {
        $parts = parse_url(base_url());
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return rtrim(base_url(), '/');
        }
        $port = !empty($parts['port']) ? ':' . (int) $parts['port'] : '';
        return strtolower($parts['scheme']) . '://' . strtolower($parts['host']) . $port;
    }

    private function json(array $payload, $status = 200)
    {
        return $this->output
            ->set_status_header((int) $status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public function index()
    {
        $header['title'] = 'Google Drive Video Storage';
        $data['gdrive_status']   = $this->gdrive->status($this->admin_id());
        $data['redirect_uri']    = $this->callback_uri();
        $data['js_origin']       = $this->origin_uri();
        $data['flash_success']   = $this->session->flashdata('gdrive_success');
        $data['flash_error']     = $this->session->flashdata('gdrive_error');

        $this->load->view('common/admin_header', $header);
        $this->load->view('admin/front/google_drive_settings', $data);
        $this->load->view('common/admin_footer');
    }

    public function save()
    {
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        try {
            $status = $this->gdrive->saveSettings($this->admin_id(), array(
                'client_id'            => $this->input->post('client_id', false),
                'client_secret'        => $this->input->post('client_secret', false),
                'root_folder_name'     => $this->input->post('root_folder_name', true),
                'root_folder_id'       => $this->input->post('root_folder_id', true),
                'use_shared_drive'     => $this->input->post('use_shared_drive') ? 1 : 0,
                'shared_drive_id'      => $this->input->post('shared_drive_id', true),
                'playback_surface'     => $this->input->post('playback_surface', true),
                'manual_refresh_token' => $this->input->post('manual_refresh_token', false),
            ));

            return $this->json(array(
                'success' => true,
                'message' => 'Google Drive configuration saved securely.',
                'status'  => $status,
            ));
        } catch (Throwable $e) {
            return $this->json(array(
                'success' => false,
                'message' => $e->getMessage(),
            ), 422);
        }
    }

    public function connect()
    {
        try {
            $state = bin2hex(random_bytes(24));
            $this->session->set_userdata('gdrive_oauth_state', array(
                'token'      => $state,
                'admin_id'   => $this->admin_id(),
                'expires_at' => time() + 900,
            ));

            $authUrl = $this->gdrive->buildAuthorizationUrl(
                $this->admin_id(),
                $this->callback_uri(),
                $state
            );
            redirect($authUrl);
        } catch (Throwable $e) {
            $this->session->set_flashdata('gdrive_error', $e->getMessage());
            redirect(base_url('admin/google-drive-settings'));
        }
    }

    public function callback()
    {
        $savedState = $this->session->userdata('gdrive_oauth_state');
        $this->session->unset_userdata('gdrive_oauth_state');

        $oauthError = trim((string) $this->input->get('error', true));
        if ($oauthError !== '') {
            $this->session->set_flashdata('gdrive_error', 'Google authorization was cancelled or denied (' . $oauthError . ').');
            redirect(base_url('admin/google-drive-settings'));
            return;
        }

        $returnedState = trim((string) $this->input->get('state', true));
        if (
            !is_array($savedState)
            || empty($savedState['token'])
            || (int) $savedState['admin_id'] !== $this->admin_id()
            || (int) $savedState['expires_at'] < time()
            || !hash_equals((string) $savedState['token'], $returnedState)
        ) {
            $this->session->set_flashdata('gdrive_error', 'Google OAuth security state expired or did not match. Please try connecting again.');
            redirect(base_url('admin/google-drive-settings'));
            return;
        }

        try {
            $code = (string) $this->input->get('code', false);
            $status = $this->gdrive->completeAuthorizationCode(
                $this->admin_id(),
                $code,
                $this->callback_uri()
            );

            $acct = !empty($status['connected_email']) ? ' (' . $status['connected_email'] . ')' : '';
            $this->session->set_flashdata(
                'gdrive_success',
                'Google Drive connected and verified' . $acct . '. Root folder "' . $status['root_folder_name'] . '" is ready.'
            );
        } catch (Throwable $e) {
            log_message('error', 'Google Drive OAuth callback failed for admin ' . $this->admin_id() . ': ' . $e->getMessage());
            $this->session->set_flashdata('gdrive_error', $e->getMessage());
        }

        redirect(base_url('admin/google-drive-settings'));
    }

    public function test_connection()
    {
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        try {
            $status = $this->gdrive->verifyAndProvision($this->admin_id());
            $acct = !empty($status['connected_email']) ? $status['connected_email'] : 'connected account';
            return $this->json(array(
                'success' => true,
                'message' => 'Verified Google Drive (' . $acct . ') and confirmed root folder "' . $status['root_folder_name'] . '".',
                'status'  => $status,
            ));
        } catch (Throwable $e) {
            return $this->json(array(
                'success' => false,
                'message' => $e->getMessage(),
            ), 422);
        }
    }

    public function disconnect()
    {
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        try {
            $purgeAll = (bool) $this->input->post('purge_credentials');
            $status = $this->gdrive->disconnect($this->admin_id(), $purgeAll);
            return $this->json(array(
                'success' => true,
                'message' => $purgeAll
                    ? 'Google Drive connection and saved OAuth credentials were removed.'
                    : 'Google Drive account disconnected. OAuth Client ID & Secret were retained.',
                'status'  => $status,
            ));
        } catch (Throwable $e) {
            return $this->json(array(
                'success' => false,
                'message' => $e->getMessage(),
            ), 422);
        }
    }

}
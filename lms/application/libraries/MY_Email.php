<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Extended CodeIgniter Email library:
 *  - Auto-populates missing SMTP settings from general_settings so every
 *    mail call across the LMS authenticates reliably.
 *  - Normalizes legacy 'tlc' encryption value to 'tls'.
 *  - Trims SMTP host/user and strips accidental spaces from Gmail app passwords.
 *  - Enforces RFC-compliant CRLF line endings (\r\n) required by Gmail/SMTP.
 *  - Guarantees _smtp_auth is enabled whenever SMTP credentials are present.
 */
class MY_Email extends CI_Email
{
    public function initialize(array $config = array())
    {
        $CI = function_exists('get_instance') ? @get_instance() : null;
        $gs = function ($key) use ($CI) {
            if (!$CI || !isset($CI->db)) return '';
            $q = $CI->db->select('velue_text')->get_where('general_settings', array('key_text' => $key), 1);
            if ($q && $q->num_rows() > 0) {
                return trim((string) $q->row()->velue_text);
            }
            return '';
        };

        $proto = isset($config['protocol']) ? trim((string) $config['protocol']) : '';
        if ($proto === '' || $proto === 'server_mail') {
            $dbProto = $gs('server_type');
            if ($dbProto === 'smtp') {
                $proto = 'smtp';
            }
        }
        if ($proto !== '') {
            $config['protocol'] = $proto;
        }

        if (($config['protocol'] ?? $this->protocol) === 'smtp') {
            if (empty($config['smtp_host'])) {
                $config['smtp_host'] = $gs('smtp_host');
            }
            if (empty($config['smtp_port'])) {
                $config['smtp_port'] = $gs('smtp_port');
            }
            if (empty($config['smtp_user'])) {
                $config['smtp_user'] = $gs('smtp_mail');
            }
            if (empty($config['smtp_pass'])) {
                $config['smtp_pass'] = $gs('smtp_pwd');
            }
            if (!isset($config['smtp_crypto']) || $config['smtp_crypto'] === '') {
                $config['smtp_crypto'] = $gs('smtp_encryption');
            }

            $config['smtp_host'] = trim((string) ($config['smtp_host'] ?? ''));
            $config['smtp_user'] = trim((string) ($config['smtp_user'] ?? ''));
            $config['smtp_pass'] = trim((string) ($config['smtp_pass'] ?? ''));
            if (stripos($config['smtp_host'], 'gmail.com') !== false && strpos($config['smtp_pass'], ' ') !== false) {
                $config['smtp_pass'] = str_replace(' ', '', $config['smtp_pass']);
            }
            if (isset($config['smtp_port']) && $config['smtp_port'] !== '') {
                $config['smtp_port'] = (int) $config['smtp_port'];
            }

            $crypto = strtolower(trim((string) ($config['smtp_crypto'] ?? '')));
            if ($crypto === 'tlc') {
                $crypto = 'tls';
            }
            if ($crypto === '' && (int) ($config['smtp_port'] ?? 0) === 465) {
                $crypto = 'ssl';
            } elseif ($crypto === '' && (int) ($config['smtp_port'] ?? 0) === 587) {
                $crypto = 'tls';
            }
            $config['smtp_crypto'] = $crypto;

            $config['newline'] = "\r\n";
            $config['crlf']    = "\r\n";
            if (empty($config['smtp_timeout'])) {
                $config['smtp_timeout'] = 15;
            }
        }

        parent::initialize($config);

        if ($this->protocol === 'smtp' && $this->smtp_user !== '' && $this->smtp_pass !== '') {
            $this->_smtp_auth = TRUE;
        }

        return $this;
    }
}

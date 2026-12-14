<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Bearer-token auth for the public storefront API.
 *
 * Tokens live in `student_api_tokens` (created by storefront_v2_helper).
 * They are independent from `students.token`, which is used by the
 * Android app to track per-device sessions.
 */

if (!function_exists('api_v1_extract_bearer')) {
    /**
     * Find the bearer token across every place Apache/Nginx/PHP-FPM might
     * stash it. Order matters: try the cleanest source first, then fall
     * back to the various rewrite/CGI shims.
     */
    function api_v1_extract_bearer()
    {
        $candidates = array(
            isset($_SERVER['HTTP_AUTHORIZATION'])           ? $_SERVER['HTTP_AUTHORIZATION']           : '',
            isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])  ? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']  : '',
            isset($_SERVER['Authorization'])                ? $_SERVER['Authorization']                : '',
            isset($_SERVER['REDIRECT_REDIRECT_HTTP_AUTHORIZATION']) ? $_SERVER['REDIRECT_REDIRECT_HTTP_AUTHORIZATION'] : '',
        );
        if (function_exists('getallheaders')) {
            $hs = getallheaders();
            if (is_array($hs)) {
                foreach ($hs as $k => $v) {
                    if (strcasecmp($k, 'Authorization') === 0) {
                        $candidates[] = $v;
                        break;
                    }
                }
            }
        }
        if (function_exists('apache_request_headers')) {
            $hs = apache_request_headers();
            if (is_array($hs)) {
                foreach ($hs as $k => $v) {
                    if (strcasecmp($k, 'Authorization') === 0) {
                        $candidates[] = $v;
                        break;
                    }
                }
            }
        }

        foreach ($candidates as $h) {
            $h = trim((string) $h);
            if ($h === '') {
                continue;
            }
            if (stripos($h, 'Bearer ') === 0) {
                return trim(substr($h, 7));
            }
            // A bare hex/JWT-ish string is also accepted (e.g. PHP-FPM forwarding).
            if (preg_match('/^[A-Za-z0-9._\-]{16,256}$/', $h)) {
                return $h;
            }
        }
        return '';
    }
}

if (!function_exists('api_v1_token_lookup')) {
    /**
     * Resolve a bearer token to (token row + student row) or null.
     *
     * @return array|null  array('token'=>row, 'student'=>row) or null when invalid/expired/student inactive
     */
    function api_v1_token_lookup($CI, $token)
    {
        $token = trim((string) $token);
        if ($token === '' || strlen($token) > 96) {
            return null;
        }
        if (!$CI->db->table_exists('student_api_tokens')) {
            return null;
        }
        $rows = $CI->db_model->select_data('*', 'student_api_tokens', array('token' => $token), 1);
        if (empty($rows)) {
            return null;
        }
        $tok = $rows[0];
        if (!empty($tok['expires_at']) && $tok['expires_at'] !== '0000-00-00 00:00:00') {
            if (strtotime($tok['expires_at']) < time()) {
                return null;
            }
        }
        $student_id = (int) $tok['student_id'];
        if ($student_id <= 0) {
            return null;
        }
        $st = $CI->db_model->select_data(
            'id,name,email,enrollment_id,contact_no,batch_id,admin_id,image,status,login_status',
            'students use index (id)',
            array('id' => $student_id),
            1
        );
        if (empty($st) || (int) $st[0]['status'] !== 1) {
            return null;
        }
        $CI->db->query("UPDATE `student_api_tokens` SET `last_used_at` = NOW() WHERE `id` = " . (int) $tok['id']);
        return array('token' => $tok, 'student' => $st[0]);
    }
}

if (!function_exists('api_v1_issue_token')) {
    /**
     * Mint and persist a 64-char hex token for a student.
     *
     * @param int    $student_id
     * @param string $source     'web_spa', 'app' or 'admin'
     * @param int    $ttl_days   0 = no expiry
     * @return string|null
     */
    function api_v1_issue_token($CI, $student_id, $source = 'web_spa', $ttl_days = 30)
    {
        $student_id = (int) $student_id;
        if ($student_id <= 0) {
            return null;
        }
        if (!$CI->db->table_exists('student_api_tokens')) {
            $CI->load->helper('storefront_v2');
            storefront_v2_ensure_schema($CI);
        }
        // Cryptographic random; fall back to mt_rand-based hex if openssl missing.
        try {
            $token = bin2hex(random_bytes(32));
        } catch (Exception $e) {
            $token = '';
            for ($i = 0; $i < 64; $i++) {
                $token .= dechex(mt_rand(0, 15));
            }
        }
        $expires = null;
        if ((int) $ttl_days > 0) {
            $expires = date('Y-m-d H:i:s', time() + ((int) $ttl_days * 86400));
        }
        $CI->db_model->insert_data('student_api_tokens', array(
            'student_id'   => $student_id,
            'token'        => $token,
            'source'       => in_array($source, array('web_spa', 'app', 'admin'), true) ? $source : 'web_spa',
            'expires_at'   => $expires,
            'last_used_at' => date('Y-m-d H:i:s'),
        ));
        return $token;
    }
}

if (!function_exists('api_v1_revoke_token')) {
    function api_v1_revoke_token($CI, $token)
    {
        $token = trim((string) $token);
        if ($token === '') {
            return false;
        }
        $CI->db->query("DELETE FROM `student_api_tokens` WHERE `token` = " . $CI->db->escape($token));
        return true;
    }
}

if (!function_exists('api_v1_revoke_all_for_student')) {
    function api_v1_revoke_all_for_student($CI, $student_id, $source = '')
    {
        $student_id = (int) $student_id;
        if ($student_id <= 0) {
            return false;
        }
        $sql = "DELETE FROM `student_api_tokens` WHERE `student_id` = " . $student_id;
        if ($source !== '') {
            $sql .= " AND `source` = " . $CI->db->escape($source);
        }
        $CI->db->query($sql);
        return true;
    }
}

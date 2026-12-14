<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Shared server-side login backoff used by web and API authentication.
 */
class LoginThrottleService
{
    private $ci;
    private $maxAttempts = 5;
    private $windowSeconds = 900;

    public function __construct()
    {
        $this->ci =& get_instance();
    }

    public function isBlocked($identifier, $ipAddress = '')
    {
        if (!$this->available()) {
            return false;
        }
        $row = $this->ci->db->select('failed_attempts,last_failed_at')
            ->where('throttle_key', $this->key($identifier, $ipAddress))
            ->limit(1)
            ->get('api_login_throttles')
            ->row_array();

        return !empty($row)
            && (int) $row['failed_attempts'] >= $this->maxAttempts
            && strtotime((string) $row['last_failed_at']) > (time() - $this->windowSeconds);
    }

    public function recordFailure($identifier, $ipAddress = '')
    {
        if (!$this->available()) {
            return false;
        }
        $key = $this->key($identifier, $ipAddress);
        $now = date('Y-m-d H:i:s');
        return $this->ci->db->query(
            "INSERT INTO api_login_throttles (throttle_key,failed_attempts,last_failed_at,updated_at)
             VALUES (?,1,?,?)
             ON DUPLICATE KEY UPDATE
               failed_attempts = IF(last_failed_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 15 MINUTE),1,LEAST(failed_attempts + 1,255)),
               last_failed_at = VALUES(last_failed_at),
               updated_at = VALUES(updated_at)",
            array($key, $now, $now)
        );
    }

    public function clear($identifier, $ipAddress = '')
    {
        if (!$this->available()) {
            return false;
        }
        return $this->ci->db->delete('api_login_throttles', array(
            'throttle_key' => $this->key($identifier, $ipAddress),
        ));
    }

    private function available()
    {
        if ($this->ci->db->table_exists('api_login_throttles')) {
            return true;
        }
        log_message('error', 'Login throttling schema is missing; run migration 009.');
        return false;
    }

    private function key($identifier, $ipAddress)
    {
        $identifier = strtolower(trim((string) $identifier));
        $ipAddress = trim((string) $ipAddress);
        return hash('sha256', 'login|' . $identifier . '|' . $ipAddress);
    }
}

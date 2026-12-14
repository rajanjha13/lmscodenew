<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Firebase Cloud Messaging HTTP v1 provider.
 *
 * Credentials are read from a service-account JSON file mounted outside the
 * web root. Never commit that file or place it in application/config.
 */
class FirebaseMessagingService
{
    private $ci;
    private $credentialsPath;
    private $projectId;
    private $channelId = 'nexedu_alerts_v2';
    private $maxRecipients = 5000;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->credentialsPath = trim((string) getenv('FIREBASE_SERVICE_ACCOUNT_PATH'));
        if ($this->credentialsPath === '') {
            $this->credentialsPath = rtrim(FCPATH . 'uploads/.secrets', '/\\') . '/firebase-service-account.json';
        }
        $this->projectId = trim((string) getenv('FIREBASE_PROJECT_ID'));
    }

    public function validateConfiguration()
    {
        try {
            $credentials = $this->credentials();
            return array(
                'success' => true,
                'provider' => 'firebase',
                'project_id' => $credentials['project_id'],
                'credentials_path_configured' => true,
            );
        } catch (Throwable $error) {
            return array(
                'success' => false,
                'provider' => 'firebase',
                'error' => 'firebase_not_configured',
                'message' => $error->getMessage(),
            );
        }
    }

    public function isConfigured()
    {
        $result = $this->validateConfiguration();
        return !empty($result['success']);
    }

    public function sendToStudents($studentIds, $title, $message, array $data = array())
    {
        $studentIds = array_values(array_unique(array_filter(array_map('intval', (array) $studentIds))));
        if (empty($studentIds)) {
            return $this->emptyResult('no_students');
        }

        $this->ci->db->select('id');
        $this->ci->db->from('students');
        $this->ci->db->where('status', 1);
        $this->ci->db->where_in('id', $studentIds);
        return $this->sendToRows($this->ci->db->get()->result_array(), $title, $message, $data);
    }

    public function sendToBatch($batchId, $title, $message, array $data = array())
    {
        $batchId = trim((string) $batchId);
        if ($batchId === '') {
            return $this->emptyResult('missing_batch');
        }

        // 1) Students whose primary students.batch_id column matches this batch
        $this->ci->db->select('id, batch_id');
        $this->ci->db->from('students');
        $this->ci->db->where('status', 1);
        $this->ci->db->group_start();
        $this->ci->db->where('batch_id', $batchId);
        $this->ci->db->or_like('batch_id', $batchId);
        $this->ci->db->group_end();

        $matchedIds = array();
        foreach ($this->ci->db->get()->result_array() as $row) {
            if ($this->studentHasExactBatch(isset($row['batch_id']) ? $row['batch_id'] : '', $batchId)) {
                $sid = (int) ($row['id'] ?? 0);
                if ($sid > 0) {
                    $matchedIds[$sid] = array('id' => $sid);
                }
            }
        }

        // 2) Students enrolled via the multi-batch sudent_batchs join table
        if (ctype_digit($batchId) && $this->ci->db->table_exists('sudent_batchs')) {
            $sbRows = $this->ci->db->query(
                "SELECT DISTINCT s.id
                   FROM sudent_batchs sb
                   JOIN students s ON s.id = sb.student_id
                  WHERE s.status = 1 AND sb.batch_id = ?",
                array((int) $batchId)
            )->result_array();
            foreach ($sbRows as $sr) {
                $sid = (int) ($sr['id'] ?? 0);
                if ($sid > 0) {
                    $matchedIds[$sid] = array('id' => $sid);
                }
            }
        }

        $rows = array_values($matchedIds);
        $data['batch_id'] = $batchId;
        return $this->sendToRows($rows, $title, $message, $data);
    }

    public function sendToAllStudents($title, $message, array $data = array(), $adminId = null)
    {
        $this->ci->db->select('id');
        $this->ci->db->from('students');
        $this->ci->db->where('status', 1);
        if ($adminId !== null && $adminId !== '') {
            $this->ci->db->where('admin_id', (int) $adminId);
        }
        return $this->sendToRows($this->ci->db->get()->result_array(), $title, $message, $data);
    }

    public function registerDeviceToken($studentId, $token, array $metadata = array())
    {
        $studentId = (int) $studentId;
        $token = trim((string) $token);
        if ($studentId <= 0 || !$this->looksLikeFcmToken($token)) {
            return array('success' => false, 'provider' => 'firebase', 'error' => 'invalid_device_registration');
        }
        if (!$this->ci->db->table_exists('notification_devices')) {
            return array('success' => false, 'provider' => 'firebase', 'error' => 'device_registry_not_installed');
        }

        $student = $this->ci->db->select('id, admin_id')->where('id', $studentId)
            ->where('status', 1)->limit(1)->get('students')->row_array();
        if (empty($student)) {
            return array('success' => false, 'provider' => 'firebase', 'error' => 'student_not_found');
        }

        $now = date('Y-m-d H:i:s');
        $tokenHash = hash('sha256', $token);
        $record = array(
            'student_id' => $studentId,
            'admin_id' => !empty($student['admin_id']) ? (int) $student['admin_id'] : null,
            'token' => $token,
            'platform' => $this->metadataValue($metadata, 'platform', 'android', 20),
            'app_package' => $this->metadataValue($metadata, 'app_package', null, 150),
            'app_version' => $this->metadataValue($metadata, 'app_version', null, 32),
            'device_model' => $this->metadataValue($metadata, 'device_model', null, 150),
            'active' => 1,
            'last_seen_at' => $now,
            'revoked_at' => null,
            'updated_at' => $now,
        );
        $existing = $this->ci->db->select('id')->where('token_hash', $tokenHash)
            ->limit(1)->get('notification_devices')->row_array();
        if (!empty($existing['id'])) {
            $ok = $this->ci->db->where('id', (int) $existing['id'])->update('notification_devices', $record);
            $deviceId = (int) $existing['id'];
        } else {
            $record['token_hash'] = $tokenHash;
            $record['created_at'] = $now;
            $ok = $this->ci->db->insert('notification_devices', $record);
            $deviceId = $ok ? (int) $this->ci->db->insert_id() : 0;
        }

        return array(
            'success' => (bool) $ok,
            'provider' => 'firebase',
            'device_id' => $deviceId,
        );
    }

    private function sendToRows(array $rows, $title, $message, array $data)
    {
        $devices = array_slice($this->targetDevices($rows), 0, $this->maxRecipients);
        if (empty($devices)) {
            return $this->emptyResult('no_fcm_tokens');
        }

        try {
            $accessToken = $this->accessToken();
        } catch (Throwable $error) {
            log_message('error', 'Firebase configuration/token error: ' . $error->getMessage());
            return array(
                'success' => false,
                'provider' => 'firebase',
                'attempted' => 0,
                'sent' => 0,
                'failed' => count($devices),
                'error' => 'firebase_auth_failed',
            );
        }

        $sent = 0;
        $failed = 0;
        $skipped = 0;
        $invalidTokenHashes = array();
        $eventKey = $this->eventKey(isset($data['event_key']) ? $data['event_key'] : null);
        $pending = array();
        foreach ($devices as $device) {
            $deviceId = isset($device['device_id']) ? (int) $device['device_id'] : 0;
            if ($eventKey !== null && $deviceId > 0 && $this->alreadyDelivered($eventKey, $deviceId)) {
                $skipped++;
                continue;
            }
            $pending[] = $device;
        }

        // Send in parallel batches of 35 via curl_multi (~35x faster than sequential sends)
        $url = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($this->resolvedProjectId()) . '/messages:send';
        $stringData = array();
        foreach ($data as $key => $value) {
            if ($value === null) { continue; }
            $stringData[(string) $key] = is_scalar($value) ? (string) $value : json_encode($value);
        }
        $stringData['notification_title'] = (string) $title;
        $stringData['notification_body'] = (string) $message;

        foreach (array_chunk($pending, 35) as $chunk) {
            $mh = curl_multi_init();
            $handles = array();
            foreach ($chunk as $idx => $device) {
                $payload = array('message' => array(
                    'token' => $device['token'],
                    'notification' => array('title' => (string) $title, 'body' => (string) $message),
                    'data' => $stringData,
                    'android' => array(
                        'priority' => 'high',
                        'notification' => array('channel_id' => $this->channelId, 'sound' => 'default'),
                    ),
                ));
                $ch = curl_init($url);
                curl_setopt_array($ch, array(
                    CURLOPT_POST => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HEADER => false,
                    CURLOPT_POSTFIELDS => json_encode($payload),
                    CURLOPT_HTTPHEADER => array(
                        'Authorization: Bearer ' . $accessToken,
                        'Content-Type: application/json; charset=utf-8',
                    ),
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_TIMEOUT => 12,
                ));
                curl_multi_add_handle($mh, $ch);
                $handles[$idx] = array('ch' => $ch, 'device' => $device);
            }

            $running = null;
            do {
                $mrc = curl_multi_exec($mh, $running);
                if ($running) {
                    curl_multi_select($mh, 0.2);
                }
            } while ($running > 0 && $mrc === CURLM_OK);

            foreach ($handles as $entry) {
                $ch = $entry['ch'];
                $device = $entry['device'];
                $token = $device['token'];
                $body = curl_multi_getcontent($ch);
                $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);

                $decoded = is_string($body) ? json_decode($body, true) : null;
                $fcmStatus = isset($decoded['error']['status']) ? (string) $decoded['error']['status'] : '';
                $fcmErrorCode = $this->fcmErrorCode($decoded);
                $invalidToken = in_array($fcmStatus, array('NOT_FOUND', 'UNREGISTERED'), true)
                    || $fcmErrorCode === 'UNREGISTERED';

                $result = array(
                    'success' => ($status >= 200 && $status < 300),
                    'http_status' => $status,
                    'invalid_token' => $invalidToken,
                    'message_id' => isset($decoded['name']) ? (string) $decoded['name'] : null,
                    'error_code' => $fcmErrorCode !== '' ? $fcmErrorCode : ($fcmStatus !== '' ? $fcmStatus : ($curlError !== '' ? 'CURL_ERROR' : null)),
                );

                if ($result['success']) {
                    $sent++;
                } else {
                    $failed++;
                    if ($result['invalid_token']) {
                        $invalidTokenHashes[] = substr(hash('sha256', $token), 0, 12);
                        $this->deactivateDevice($device, $token);
                    }
                }
                $this->recordDelivery($eventKey, $device, $data, $title, $message, $result);
            }
            curl_multi_close($mh);
        }

        log_message(
            $failed === 0 ? 'info' : 'error',
            'Firebase delivery summary attempted=' . count($devices) . ' sent=' . $sent .
            ' failed=' . $failed . ' skipped=' . $skipped
        );

        return array(
            'success' => $failed === 0 && $sent > 0,
            'provider' => 'firebase',
            'attempted' => count($devices),
            'sent' => $sent,
            'failed' => $failed,
            'skipped' => $skipped,
            'invalid_token_hashes' => $invalidTokenHashes,
        );
    }

    private function sendOne($accessToken, $token, $title, $message, array $data)
    {
        $stringData = array();
        foreach ($data as $key => $value) {
            if ($value === null) {
                continue;
            }
            $stringData[(string) $key] = is_scalar($value) ? (string) $value : json_encode($value);
        }
        $stringData['notification_title'] = (string) $title;
        $stringData['notification_body'] = (string) $message;

        $payload = array('message' => array(
            'token' => $token,
            'notification' => array('title' => (string) $title, 'body' => (string) $message),
            'data' => $stringData,
            'android' => array(
                'priority' => 'high',
                'notification' => array('channel_id' => $this->channelId, 'sound' => 'default'),
            ),
        ));

        $url = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($this->resolvedProjectId()) . '/messages:send';
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => false,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json; charset=utf-8',
            ),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
        ));
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        $decoded = is_string($body) ? json_decode($body, true) : null;
        $fcmStatus = isset($decoded['error']['status']) ? (string) $decoded['error']['status'] : '';
        $fcmErrorCode = $this->fcmErrorCode($decoded);
        $invalidToken = in_array($fcmStatus, array('NOT_FOUND', 'UNREGISTERED'), true)
            || $fcmErrorCode === 'UNREGISTERED';
        if ($status < 200 || $status >= 300) {
            log_message(
                'error',
                'Firebase send failed HTTP=' . $status . ' status=' . $fcmStatus .
                ' token_hash=' . substr(hash('sha256', $token), 0, 12) .
                ($curlError !== '' ? ' curl=' . $curlError : '')
            );
        }

        return array(
            'success' => $status >= 200 && $status < 300,
            'invalid_token' => $invalidToken,
            'message_id' => isset($decoded['name']) ? (string) $decoded['name'] : null,
            'error_code' => $fcmErrorCode !== '' ? $fcmErrorCode : ($fcmStatus !== '' ? $fcmStatus : null),
        );
    }

    private function targetDevices(array $studentRows)
    {
        $studentIds = array();
        foreach ($studentRows as $row) {
            $studentId = isset($row['id']) ? (int) $row['id'] : 0;
            if ($studentId <= 0) {
                continue;
            }
            $studentIds[$studentId] = true;
        }

        $devices = array();
        if (!empty($studentIds) && $this->ci->db->table_exists('notification_devices')) {
            $rows = $this->ci->db->select('id, student_id, token')
                ->where('active', 1)
                ->where_in('student_id', array_keys($studentIds))
                ->order_by('last_seen_at', 'DESC')
                ->order_by('id', 'DESC')
                ->get('notification_devices')->result_array();
            foreach ($rows as $row) {
                $token = trim((string) $row['token']);
                if (!$this->looksLikeFcmToken($token)) {
                    continue;
                }
                $tokenHash = hash('sha256', $token);
                $devices[$tokenHash] = array(
                    'token' => $token,
                    'device_id' => (int) $row['id'],
                    'student_id' => (int) $row['student_id'],
                );
            }
        }
        return array_values($devices);
    }

    private function metadataValue(array $metadata, $key, $default, $maxLength)
    {
        if (!isset($metadata[$key]) || trim((string) $metadata[$key]) === '') {
            return $default;
        }
        return mb_substr(trim((string) $metadata[$key]), 0, (int) $maxLength, 'UTF-8');
    }

    private function eventKey($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        return preg_match('/^[a-f0-9]{64}$/i', $value) ? strtolower($value) : hash('sha256', $value);
    }

    private function alreadyDelivered($eventKey, $deviceId)
    {
        if (!$this->ci->db->table_exists('notification_deliveries')) {
            return false;
        }
        return $this->ci->db->where('event_key', $eventKey)
            ->where('device_id', (int) $deviceId)
            ->where('status', 'sent')
            ->limit(1)->count_all_results('notification_deliveries') > 0;
    }

    private function recordDelivery($eventKey, array $device, array $data, $title, $message, array $result)
    {
        if (!$this->ci->db->table_exists('notification_deliveries')) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $record = array(
            'event_key' => $eventKey,
            'student_id' => !empty($device['student_id']) ? (int) $device['student_id'] : null,
            'device_id' => !empty($device['device_id']) ? (int) $device['device_id'] : null,
            'batch_id' => !empty($data['batch_id']) ? (int) $data['batch_id'] : null,
            'notification_type' => !empty($data['type']) ? mb_substr((string) $data['type'], 0, 64, 'UTF-8') : 'general',
            'provider' => 'firebase',
            'status' => !empty($result['success']) ? 'sent' : 'failed',
            'provider_message_id' => !empty($result['message_id']) ? (string) $result['message_id'] : null,
            'error_code' => !empty($result['error_code']) ? mb_substr((string) $result['error_code'], 0, 96, 'UTF-8') : null,
            'payload_hash' => hash('sha256', json_encode(array($title, $message, $data))),
            'attempted_at' => $now,
            'created_at' => $now,
        );
        if ($eventKey !== null && !empty($device['device_id'])) {
            $existing = $this->ci->db->select('id')
                ->where('event_key', $eventKey)
                ->where('device_id', (int) $device['device_id'])
                ->limit(1)->get('notification_deliveries')->row_array();
            if (!empty($existing['id'])) {
                unset($record['created_at']);
                $this->ci->db->where('id', (int) $existing['id'])->update('notification_deliveries', $record);
                return;
            }
        }
        $this->ci->db->insert('notification_deliveries', $record);
    }

    private function deactivateDevice(array $device, $token)
    {
        $deviceId = !empty($device['device_id']) ? (int) $device['device_id'] : 0;
        if ($deviceId <= 0) {
            return;
        }
        if (!$this->ci->db->table_exists('notification_devices')) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->ci->db->where('id', (int) $deviceId)->update('notification_devices', array(
            'active' => 0,
            'revoked_at' => $now,
            'updated_at' => $now,
        ));
    }

    private function fcmErrorCode($decoded)
    {
        if (!is_array($decoded) || empty($decoded['error']['details']) || !is_array($decoded['error']['details'])) {
            return '';
        }
        foreach ($decoded['error']['details'] as $detail) {
            if (is_array($detail) && !empty($detail['errorCode'])) {
                return (string) $detail['errorCode'];
            }
        }
        return '';
    }

    private function accessToken()
    {
        $cachePath = APPPATH . 'cache/fcm_access_token.json';
        if (is_file($cachePath)) {
            $cached = json_decode((string) file_get_contents($cachePath), true);
            if (!empty($cached['access_token']) && !empty($cached['expires_at']) && (int) $cached['expires_at'] > time() + 120) {
                return $cached['access_token'];
            }
        }

        $credentials = $this->credentials();
        $now = time();
        $header = $this->base64Url(json_encode(array('alg' => 'RS256', 'typ' => 'JWT')));
        $claims = $this->base64Url(json_encode(array(
            'iss' => $credentials['client_email'],
            'sub' => $credentials['client_email'],
            'aud' => $credentials['token_uri'],
            'iat' => $now,
            'exp' => $now + 3600,
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        )));
        $unsigned = $header . '.' . $claims;
        $signature = '';
        if (!openssl_sign($unsigned, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Unable to sign Firebase OAuth assertion.');
        }

        $ch = curl_init($credentials['token_uri']);
        curl_setopt_array($ch, array(
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => http_build_query(array(
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $unsigned . '.' . $this->base64Url($signature),
            )),
            CURLOPT_HTTPHEADER => array('Content-Type: application/x-www-form-urlencoded'),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
        ));
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        $decoded = is_string($body) ? json_decode($body, true) : null;
        if ($status < 200 || $status >= 300 || empty($decoded['access_token'])) {
            throw new RuntimeException('Firebase OAuth failed (HTTP ' . $status . ($curlError ? ', ' . $curlError : '') . ').');
        }

        $cache = json_encode(array(
            'access_token' => $decoded['access_token'],
            'expires_at' => $now + max(300, (int) $decoded['expires_in']),
        ));
        @file_put_contents($cachePath, $cache, LOCK_EX);
        @chmod($cachePath, 0600);
        return $decoded['access_token'];
    }

    private function credentials()
    {
        if ($this->credentialsPath === '' || !is_file($this->credentialsPath) || !is_readable($this->credentialsPath)) {
            throw new RuntimeException('FIREBASE_SERVICE_ACCOUNT_PATH is missing or unreadable.');
        }
        $credentials = json_decode((string) file_get_contents($this->credentialsPath), true);
        foreach (array('project_id', 'client_email', 'private_key', 'token_uri') as $required) {
            if (empty($credentials[$required])) {
                throw new RuntimeException('Firebase service account is missing ' . $required . '.');
            }
        }
        if ($this->projectId !== '' && !hash_equals($this->projectId, (string) $credentials['project_id'])) {
            throw new RuntimeException('Firebase project ID does not match the service account.');
        }
        return $credentials;
    }

    private function resolvedProjectId()
    {
        if ($this->projectId !== '') {
            return $this->projectId;
        }
        $credentials = $this->credentials();
        return $credentials['project_id'];
    }

    private function studentHasExactBatch($stored, $expected)
    {
        if (trim((string) $stored) === (string) $expected) {
            return true;
        }
        $decoded = json_decode((string) $stored, true);
        if (is_array($decoded)) {
            return in_array((string) $expected, array_map('strval', $decoded), true);
        }
        $parts = preg_split('/[^0-9]+/', (string) $stored, -1, PREG_SPLIT_NO_EMPTY);
        return in_array((string) $expected, array_map('strval', $parts ?: array()), true);
    }

    private function looksLikeFcmToken($token)
    {
        return $token !== '' && strlen($token) >= 40 && strpos($token, 'device_') !== 0;
    }

    private function emptyResult($reason)
    {
        return array(
            'success' => false,
            'provider' => 'firebase',
            'attempted' => 0,
            'sent' => 0,
            'failed' => 0,
            'error' => $reason,
        );
    }

    private function base64Url($value)
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}

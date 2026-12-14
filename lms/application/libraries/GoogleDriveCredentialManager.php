<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Secure per-institute Google Drive OAuth 2.0 credential & folder manager.
 *
 * Security model:
 * - Stores OAuth client secret and refresh token outside the web root (mode 0600),
 *   isolated per institute (admin_id), never inside Git or public uploads.
 * - Never returns client_secret, refresh_token, or access_token to browser views
 *   or student devices.
 * - Uses OAuth scopes `drive.file` + `drive.readonly` so the LMS can both upload
 *   into managed subject folders and stream private manually-uploaded Drive lectures
 *   without requiring public link sharing or broad delete/write permissions.
 */
class GoogleDriveCredentialManager
{
    const OAUTH_AUTH_URL  = 'https://accounts.google.com/o/oauth2/v2/auth';
    const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';
    const DRIVE_API_BASE  = 'https://www.googleapis.com/drive/v3';
    const DRIVE_UPLOAD_URL = 'https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable';
    const OAUTH_SCOPE     = 'https://www.googleapis.com/auth/drive.file https://www.googleapis.com/auth/drive.readonly email profile';

    /** @var string */
    private $storageDir;

    public function __construct()
    {
        $configuredDir = trim((string) getenv('GDRIVE_CREDENTIALS_DIR'));
        if ($configuredDir !== '') {
            $this->storageDir = rtrim($configuredDir, '/\\');
            return;
        }

        $firebasePath = trim((string) getenv('FIREBASE_SERVICE_ACCOUNT_PATH'));
        if ($firebasePath !== '') {
            $this->storageDir = dirname($firebasePath);
            return;
        }

        $secretsDir = rtrim(FCPATH . 'uploads/.secrets', '/\\');
        if (!is_dir($secretsDir)) {
            @mkdir($secretsDir, 0755, true);
        }
        if (is_dir($secretsDir) && !file_exists($secretsDir . '/.htaccess')) {
            @file_put_contents($secretsDir . '/.htaccess', "Deny from all\n");
        }
        $this->storageDir = $secretsDir;
    }

    /**
     * Fast boolean check whether OAuth Client ID, Client Secret, and Refresh Token exist for an institute.
     */
    public function isConnected($adminId)
    {
        $adminId = max(1, (int) $adminId);
        $record  = $this->readRecord($adminId);
        return !empty($record['client_id'])
            && !empty($record['client_secret'])
            && !empty($record['refresh_token']);
    }

    /**
     * Return institute playback surface policy: 'apps_only' or 'allow_browser'.
     */
    public function getPlaybackSurface($adminId)
    {
        $adminId = max(1, (int) $adminId);
        $record  = $this->readRecord($adminId);
        $surface = isset($record['playback_surface']) ? trim((string) $record['playback_surface']) : 'apps_only';
        return in_array($surface, array('apps_only', 'allow_browser'), true) ? $surface : 'apps_only';
    }

    /**
     * Whether Shared Drive support is enabled for this institute.
     */
    public function isUsingSharedDrive($adminId)
    {
        $adminId = max(1, (int) $adminId);
        $record  = $this->readRecord($adminId);
        return !empty($record['use_shared_drive']);
    }

    /**
     * Initialize a Google Drive resumable upload session so the browser can PUT 5 MB chunks directly to Google.
     *
     * @return array{upload_url:string, folder_id:string}
     */
    public function createResumableUploadSession($adminId, $subjectName, $fileName, $mimeType, $fileSize, $browserOrigin, $chapterName = '')
    {
        $adminId = max(1, (int) $adminId);
        $record  = $this->readRecord($adminId);
        if (empty($record['client_id']) || empty($record['client_secret']) || empty($record['refresh_token'])) {
            throw new RuntimeException('Google Drive is not connected for this institute.');
        }

        $cleanName = trim((string) preg_replace('/[\x00-\x1F\x7F\\\\\/]+/', '_', (string) $fileName));
        if ($cleanName === '' || $cleanName === '.' || $cleanName === '..') {
            $cleanName = 'lecture_' . date('Ymd_His') . '.mp4';
        }
        if (strlen($cleanName) > 200) {
            $ext = pathinfo($cleanName, PATHINFO_EXTENSION);
            $base = substr(pathinfo($cleanName, PATHINFO_FILENAME), 0, 185);
            $cleanName = $ext !== '' ? ($base . '.' . substr($ext, 0, 10)) : $base;
        }

        $cleanMime = trim(str_replace(array("\r", "\n"), '', (string) $mimeType));
        $allowedMime = (
            $cleanMime !== ''
            && preg_match('/^(video\/[A-Za-z0-9.+-]+|image\/[A-Za-z0-9.+-]+|application\/pdf|application\/octet-stream|application\/msword|application\/vnd\.ms-[A-Za-z0-9.+-]+|application\/vnd\.openxmlformats-officedocument\.[A-Za-z0-9.+-]+|text\/plain)$/i', $cleanMime)
        );
        if (!$allowedMime) {
            throw new RuntimeException('Invalid file MIME type.');
        }

        $sizeStr = trim((string) $fileSize);
        if (!preg_match('/^[1-9][0-9]{0,12}$/', $sizeStr)) {
            throw new RuntimeException('Invalid video file size.');
        }

        $cleanOrigin = trim(str_replace(array("\r", "\n"), '', (string) $browserOrigin));
        if ($cleanOrigin !== '' && !preg_match('#^https?://[A-Za-z0-9.-]+(?::[0-9]{1,5})?$#i', $cleanOrigin)) {
            $cleanOrigin = '';
        }

        $subjectFolderId = $this->ensureSubjectFolder($adminId, $subjectName, $chapterName);
        $accessToken     = $this->getValidAccessToken($adminId);
        $useShared       = !empty($record['use_shared_drive']);

        $uploadEndpoint = self::DRIVE_UPLOAD_URL . ($useShared ? '&supportsAllDrives=true' : '');
        $headers = array(
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json; charset=UTF-8',
            'X-Upload-Content-Type: ' . $cleanMime,
            'X-Upload-Content-Length: ' . $sizeStr,
        );
        if ($cleanOrigin !== '') {
            $headers[] = 'Origin: ' . $cleanOrigin;
        }

        $body = json_encode(array(
            'name'    => $cleanName,
            'parents' => array($subjectFolderId),
        ), JSON_UNESCAPED_SLASHES);

        $responseHeaders = array();
        $ch = curl_init($uploadEndpoint);
        if ($ch === false) {
            throw new RuntimeException('cURL initialization failed.');
        }

        curl_setopt_array($ch, array(
            CURLOPT_CUSTOMREQUEST  => 'POST',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => function ($curl, $headerLine) use (&$responseHeaders) {
                $len = strlen($headerLine);
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $name = strtolower(trim($parts[0]));
                    $val  = trim($parts[1]);
                    if ($name !== '') {
                        $responseHeaders[$name] = $val;
                    }
                }
                return $len;
            },
        ));

        $raw  = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException('Network error initializing Google Drive upload: ' . ($err !== '' ? $err : 'unknown error'));
        }

        $decoded = json_decode((string) $raw, true);
        $json    = is_array($decoded) ? $decoded : array();

        if ($code < 200 || $code >= 300) {
            throw new RuntimeException($this->extractGoogleError($json, 'Google Drive rejected the upload session request.'));
        }

        $locationUri = isset($responseHeaders['location']) ? trim((string) $responseHeaders['location']) : '';
        if ($locationUri === '' || stripos($locationUri, 'https://') !== 0) {
            throw new RuntimeException('Google Drive did not return a valid resumable upload URL.');
        }

        return array(
            'upload_url' => $locationUri,
            'folder_id'  => $subjectFolderId,
        );
    }

    /**
     * Extract a clean Google Drive file ID from a full Drive link or raw ID string.
     * Supports:
     * - https://drive.google.com/file/d/{ID}/view?usp=sharing
     * - https://drive.google.com/file/d/{ID}/preview
     * - https://drive.google.com/open?id={ID}
     * - https://drive.google.com/uc?id={ID}&export=download
     * - https://drive.usercontent.google.com/download?id={ID}
     * - Raw Drive File ID ({ID})
     *
     * @param string $input
     * @return string Clean file ID or '' if invalid
     */
    public static function extractDriveFileId($input)
    {
        $str = trim((string) $input);
        if ($str === '') {
            return '';
        }

        // Raw file ID
        if (preg_match('/^[A-Za-z0-9_-]{15,120}$/', $str)) {
            return $str;
        }

        // /file/d/{id} or /d/{id} on google domains
        if (preg_match('#(?:drive\.google\.com|docs\.google\.com)/(?:u/\d+/)?(?:file/)?d/([A-Za-z0-9_-]{15,120})(?:[/?\#&]|$)#i', $str, $m)) {
            return $m[1];
        }

        // /drive/folders/{id} on google domains (for multi-quality HLS folders)
        if (preg_match('#drive\.google\.com/(?:drive/)?(?:u/\d+/)?folders/([A-Za-z0-9_-]{15,120})(?:[/?\#&]|$)#i', $str, $m)) {
            return $m[1];
        }

        // ?id={id} or &id={id} on google domains
        if (preg_match('#(?:drive\.google\.com|drive\.usercontent\.google\.com|docs\.google\.com)/[^\#]*[?&]id=([A-Za-z0-9_-]{15,120})(?:[&\#]|$)#i', $str, $m)) {
            return $m[1];
        }

        // Fallback short ID check (10..120 chars) if strictly alphanumeric/_/-
        if (preg_match('/^[A-Za-z0-9_-]{10,120}$/', $str)) {
            return $str;
        }

        return '';
    }

    /**
     * Confirm a Drive file exists in the institute's Google Drive and is not trashed.
     */
    public function verifyDriveFile($adminId, $fileId)
    {
        $adminId = max(1, (int) $adminId);
        $fileId  = self::extractDriveFileId($fileId);
        if ($fileId === '') {
            throw new RuntimeException('Invalid Google Drive link or file ID format.');
        }

        $record      = $this->readRecord($adminId);
        $useShared   = !empty($record['use_shared_drive']);
        $accessToken = $this->getValidAccessToken($adminId);

        $url = self::DRIVE_API_BASE . '/files/' . rawurlencode($fileId)
            . '?fields=id,name,size,mimeType,trashed'
            . ($useShared ? '&supportsAllDrives=true' : '');

        $resp = $this->httpRequest('GET', $url, array('Authorization: Bearer ' . $accessToken));
        if ($resp['status'] < 200 || $resp['status'] >= 300 || empty($resp['json']['id'])) {
            throw new RuntimeException($this->extractGoogleError($resp['json'], 'Could not verify uploaded file in Google Drive.'));
        }
        if (!empty($resp['json']['trashed'])) {
            throw new RuntimeException('The Google Drive file is in Trash.');
        }

        $mime = isset($resp['json']['mimeType']) ? (string) $resp['json']['mimeType'] : '';
        $isHlsFolder = ($mime === 'application/vnd.google-apps.folder');
        if ($isHlsFolder) {
            $index = $this->getHlsFolderIndex($adminId, (string) $resp['json']['id'], true);
            if (empty($index['master.m3u8'])) {
                throw new RuntimeException('This Google Drive folder does not contain master.m3u8.');
            }
        }

        $meta = array(
            'id'            => (string) $resp['json']['id'],
            'name'          => isset($resp['json']['name']) ? (string) $resp['json']['name'] : '',
            'size'          => isset($resp['json']['size']) ? (string) $resp['json']['size'] : '0',
            'mimeType'      => $mime,
            'is_hls_folder' => $isHlsFolder,
            'trashed'       => false,
        );
        @file_put_contents($this->hlsMetaCachePath((string) $resp['json']['id']), json_encode($meta));
        return $meta;
    }

    public function getDriveFileMetaCached($adminId, $fileId)
    {
        $cleanId = self::extractDriveFileId($fileId);
        if ($cleanId === '') {
            return null;
        }
        $cachePath = $this->hlsMetaCachePath($cleanId);
        if (is_file($cachePath) && (time() - @filemtime($cachePath)) < 600) {
            $raw = @file_get_contents($cachePath);
            $dec = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($dec) && !empty($dec['id'])) {
                return $dec;
            }
        }
        try {
            return $this->verifyDriveFile($adminId, $cleanId);
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Index a Google Drive HLS folder (master.m3u8 + quality subfolders) and cache for 10 min
     * so segment requests resolve instantly without hitting Drive list API on every .ts chunk.
     */
    public function getHlsFolderIndex($adminId, $folderId, $forceRefresh = false)
    {
        $cachePath = APPPATH . 'cache/gdrive_hls_idx_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $folderId) . '.json';
        if (!$forceRefresh && is_file($cachePath) && (time() - @filemtime($cachePath)) < 600) {
            $raw = @file_get_contents($cachePath);
            $dec = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($dec)) {
                return $dec;
            }
        }

        $record      = $this->readRecord($adminId);
        $useShared   = !empty($record['use_shared_drive']);
        $accessToken = $this->getValidAccessToken($adminId);

        $map = array();
        $top = $this->listFolderChildren($accessToken, $folderId, $useShared);
        foreach ($top as $child) {
            $name = isset($child['name']) ? (string) $child['name'] : '';
            $cid  = isset($child['id']) ? (string) $child['id'] : '';
            $mime = isset($child['mimeType']) ? (string) $child['mimeType'] : '';
            if ($name === '' || $cid === '') {
                continue;
            }
            if ($mime === 'application/vnd.google-apps.folder') {
                $subItems = $this->listFolderChildren($accessToken, $cid, $useShared);
                foreach ($subItems as $sub) {
                    $sname = isset($sub['name']) ? (string) $sub['name'] : '';
                    $sid   = isset($sub['id']) ? (string) $sub['id'] : '';
                    if ($sname !== '' && $sid !== '') {
                        $map[$name . '/' . $sname] = $sid;
                    }
                }
            } else {
                $map[$name] = $cid;
            }
        }

        if (!empty($map)) {
            @file_put_contents($cachePath, json_encode($map));
        }
        return $map;
    }

    private function listFolderChildren($accessToken, $folderId, $useShared)
    {
        $items = array();
        $pageToken = '';
        do {
            $q = "'" . str_replace("'", "\\'", $folderId) . "' in parents and trashed = false";
            $url = self::DRIVE_API_BASE . '/files?q=' . rawurlencode($q)
                . '&fields=nextPageToken,files(id,name,mimeType)&pageSize=1000'
                . ($useShared ? '&supportsAllDrives=true&includeItemsFromAllDrives=true' : '')
                . ($pageToken !== '' ? '&pageToken=' . rawurlencode($pageToken) : '');
            $resp = $this->httpRequest('GET', $url, array('Authorization: Bearer ' . $accessToken));
            if ($resp['status'] < 200 || $resp['status'] >= 300 || empty($resp['json']['files'])) {
                break;
            }
            foreach ($resp['json']['files'] as $f) {
                $items[] = $f;
            }
            $pageToken = isset($resp['json']['nextPageToken']) ? (string) $resp['json']['nextPageToken'] : '';
        } while ($pageToken !== '');
        return $items;
    }

    private function hlsMetaCachePath($fileId)
    {
        return APPPATH . 'cache/gdrive_meta_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $fileId) . '.json';
    }

    /**
     * Build a short-lived HMAC-SHA256 signed proxy stream URL (never exposes Drive file ID or OAuth token).
     */
    public function buildSignedStreamUrl($adminId, $videoId, $studentId = 0, $batchId = 0, $ttlSeconds = 7200)
    {
        $payload = array(
            'a' => max(1, (int) $adminId),
            'v' => max(1, (int) $videoId),
            's' => max(0, (int) $studentId),
            'b' => max(0, (int) $batchId),
            'e' => time() + max(60, (int) $ttlSeconds),
        );

        $payloadJson = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $payloadB64  = $this->base64UrlEncode($payloadJson);
        $secret      = $this->getStreamHmacSecret();
        $sigB64      = $this->base64UrlEncode(hash_hmac('sha256', $payloadB64, $secret, true));
        $token       = $payloadB64 . '.' . $sigB64;

        if (!function_exists('base_url')) {
            $CI =& get_instance();
            $CI->load->helper('url');
        }

        $suffix = '';
        $flagPath = APPPATH . 'cache/gdrive_hls_video_' . max(1, (int) $videoId) . '.flag';
        if (is_file($flagPath)) {
            $suffix = '/master.m3u8';
        }
        return base_url('gdrive_stream/play/' . $token . $suffix);
    }

    public function ensureVideoEncryptionTable()
    {
        $flag = APPPATH . 'cache/video_enc_table_v1.flag';
        if (is_file($flag)) {
            return;
        }
        $CI =& get_instance();
        if (!$CI || !isset($CI->db)) {
            return;
        }
        if (!$CI->db->table_exists('video_encryption_keys')) {
            $CI->db->query(
                "CREATE TABLE IF NOT EXISTS video_encryption_keys (
                    video_id INT NOT NULL PRIMARY KEY,
                    admin_id INT NOT NULL DEFAULT 0,
                    enc_key CHAR(64) NOT NULL,
                    enc_iv CHAR(32) NOT NULL,
                    orig_mime VARCHAR(100) NOT NULL DEFAULT 'video/mp4',
                    orig_size BIGINT NOT NULL DEFAULT 0,
                    created_at DATETIME NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
            );
        }
        if (!$CI->db->table_exists('material_encryption_keys')) {
            $CI->db->query(
                "CREATE TABLE IF NOT EXISTS material_encryption_keys (
                    material_type VARCHAR(20) NOT NULL,
                    item_id INT NOT NULL,
                    admin_id INT NOT NULL DEFAULT 0,
                    enc_key CHAR(64) NOT NULL,
                    enc_iv CHAR(32) NOT NULL,
                    orig_mime VARCHAR(100) NOT NULL DEFAULT 'application/pdf',
                    orig_size BIGINT NOT NULL DEFAULT 0,
                    created_at DATETIME NOT NULL,
                    PRIMARY KEY (material_type, item_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
            );
        }
        @file_put_contents($flag, '1');
    }

    /**
     * Issue a per-video random AES-256-CTR key + 128-bit IV wrapped inside an
     * authenticated AES-256-GCM upload ticket for the admin uploader browser.
     */
    public function issueUploadEncryptionTicket($adminId)
    {
        $adminId = max(1, (int) $adminId);
        $keyBytes = random_bytes(32);
        $ivBytes  = random_bytes(16);
        // Clear MSB of the 64-bit low counter half so 64-bit WebCrypto CTR and 128-bit
        // OpenSSL/Node/Java CTR produce bit-for-bit identical counters across any file size.
        $ivBytes[8] = chr(ord($ivBytes[8]) & 0x7F);

        $keyHex = bin2hex($keyBytes);
        $ivHex  = bin2hex($ivBytes);

        $payload = json_encode(array(
            'a' => $adminId,
            'k' => $keyHex,
            'v' => $ivHex,
            'e' => time() + 43200,
        ), JSON_UNESCAPED_SLASHES);

        $sealKey = hash('sha256', 'nexedu_enc_ticket|' . $this->getStreamHmacSecret(), true);
        $nonce   = random_bytes(12);
        $tag     = '';
        $ct      = openssl_encrypt($payload, 'aes-256-gcm', $sealKey, OPENSSL_RAW_DATA, $nonce, $tag);
        if ($ct === false) {
            throw new RuntimeException('Unable to seal upload encryption ticket.');
        }

        $ticket = $this->base64UrlEncode($nonce) . '.' . $this->base64UrlEncode($tag) . '.' . $this->base64UrlEncode($ct);
        return array(
            'enc_key'    => $keyHex,
            'enc_iv'     => $ivHex,
            'enc_ticket' => $ticket,
        );
    }

    public function verifyUploadEncryptionTicket($adminId, $ticket)
    {
        $adminId = max(1, (int) $adminId);
        $parts = explode('.', trim((string) $ticket), 3);
        if (count($parts) !== 3) {
            return null;
        }
        $nonce = $this->base64UrlDecode($parts[0]);
        $tag   = $this->base64UrlDecode($parts[1]);
        $ct    = $this->base64UrlDecode($parts[2]);
        if (!is_string($nonce) || strlen($nonce) !== 12 || !is_string($tag) || strlen($tag) !== 16 || !is_string($ct)) {
            return null;
        }
        $sealKey = hash('sha256', 'nexedu_enc_ticket|' . $this->getStreamHmacSecret(), true);
        $raw = openssl_decrypt($ct, 'aes-256-gcm', $sealKey, OPENSSL_RAW_DATA, $nonce, $tag);
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || (int) ($data['a'] ?? 0) !== $adminId || (int) ($data['e'] ?? 0) < time()) {
            return null;
        }
        $k = isset($data['k']) ? strtolower(trim((string) $data['k'])) : '';
        $v = isset($data['v']) ? strtolower(trim((string) $data['v'])) : '';
        if (!preg_match('/^[0-9a-f]{64}$/', $k) || !preg_match('/^[0-9a-f]{32}$/', $v)) {
            return null;
        }
        return array('key' => $k, 'iv' => $v);
    }

    public function saveVideoEncryptionKey($videoId, $adminId, $keyHex, $ivHex, $origMime = 'video/mp4', $origSize = 0)
    {
        $this->ensureVideoEncryptionTable();
        $CI =& get_instance();
        $videoId = (int) $videoId;
        if ($videoId <= 0) return false;
        $sql = "INSERT INTO video_encryption_keys (video_id, admin_id, enc_key, enc_iv, orig_mime, orig_size, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE admin_id = VALUES(admin_id), enc_key = VALUES(enc_key), enc_iv = VALUES(enc_iv),
                orig_mime = VALUES(orig_mime), orig_size = VALUES(orig_size)";
        return $CI->db->query($sql, array(
            $videoId,
            max(1, (int) $adminId),
            strtolower((string) $keyHex),
            strtolower((string) $ivHex),
            substr(trim((string) $origMime) ?: 'video/mp4', 0, 100),
            max(0, (int) $origSize),
            date('Y-m-d H:i:s'),
        ));
    }

    public function getVideoEncryptionKey($videoId)
    {
        $this->ensureVideoEncryptionTable();
        $CI =& get_instance();
        if (!$CI || !$CI->db->table_exists('video_encryption_keys')) {
            return null;
        }
        return $CI->db->get_where('video_encryption_keys', array('video_id' => (int) $videoId), 1)->row_array();
    }

    /**
     * Direct-to-Google-Drive download/stream metadata + temporary Bearer token + per-video decryption keys
     * for pre-encrypted `gdrive_enc` lectures (0 bytes pass through VPS).
     */
    public function getDirectEncryptedPlaySpec($adminId, $rawUrlOrId, $videoId)
    {
        $adminId = max(1, (int) $adminId);
        $fileId = self::extractDriveFileId((string) $rawUrlOrId);
        if ($fileId === '') {
            throw new RuntimeException('Invalid Google Drive file ID.');
        }
        $keyRow = $this->getVideoEncryptionKey($videoId);
        if (empty($keyRow['enc_key']) || empty($keyRow['enc_iv'])) {
            throw new RuntimeException('Encryption keys unavailable for this lecture.');
        }
        $accessToken = $this->getValidAccessToken($adminId);
        $useShared = $this->isUsingSharedDrive($adminId);
        $streamUrl = 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId)
            . '?alt=media'
            . ($useShared ? '&supportsAllDrives=true' : '');

        return array(
            'stream_url'     => $streamUrl,
            'stream_headers' => array('Authorization' => 'Bearer ' . $accessToken),
            'dec_key'        => (string) $keyRow['enc_key'],
            'dec_iv'         => (string) $keyRow['enc_iv'],
            'orig_mime'      => !empty($keyRow['orig_mime']) ? (string) $keyRow['orig_mime'] : 'video/mp4',
        );
    }

    public function ensureMaterialEncryptionTable()
    {
        $flag = APPPATH . 'cache/material_enc_table_v1.flag';
        if (is_file($flag)) return;
        $CI =& get_instance();
        if ($CI && isset($CI->db) && !$CI->db->table_exists('material_encryption_keys')) {
            $CI->db->query(
                "CREATE TABLE IF NOT EXISTS material_encryption_keys (
                    material_type VARCHAR(20) NOT NULL,
                    item_id INT NOT NULL,
                    admin_id INT NOT NULL DEFAULT 0,
                    enc_key CHAR(64) NOT NULL,
                    enc_iv CHAR(32) NOT NULL,
                    orig_mime VARCHAR(100) NOT NULL DEFAULT 'application/pdf',
                    orig_size BIGINT NOT NULL DEFAULT 0,
                    created_at DATETIME NOT NULL,
                    PRIMARY KEY (material_type, item_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
            );
        }
        @file_put_contents($flag, '1');
    }

    public function saveMaterialEncryptionKey($materialType, $itemId, $adminId, $keyHex, $ivHex, $origMime = 'application/pdf', $origSize = 0)
    {
        $this->ensureMaterialEncryptionTable();
        $CI =& get_instance();
        $materialType = strtolower(trim((string) $materialType));
        $itemId = (int) $itemId;
        if (!in_array($materialType, array('book', 'notes', 'homework'), true) || $itemId <= 0) return false;
        $sql = "INSERT INTO material_encryption_keys (material_type, item_id, admin_id, enc_key, enc_iv, orig_mime, orig_size, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE admin_id = VALUES(admin_id), enc_key = VALUES(enc_key), enc_iv = VALUES(enc_iv),
                orig_mime = VALUES(orig_mime), orig_size = VALUES(orig_size)";
        return $CI->db->query($sql, array(
            $materialType,
            $itemId,
            max(1, (int) $adminId),
            strtolower((string) $keyHex),
            strtolower((string) $ivHex),
            substr(trim((string) $origMime) ?: 'application/pdf', 0, 100),
            max(0, (int) $origSize),
            date('Y-m-d H:i:s'),
        ));
    }

    public function getMaterialEncryptionKey($materialType, $itemId)
    {
        $this->ensureMaterialEncryptionTable();
        $CI =& get_instance();
        if (!$CI || !$CI->db->table_exists('material_encryption_keys')) return null;
        return $CI->db->get_where('material_encryption_keys', array(
            'material_type' => strtolower(trim((string) $materialType)),
            'item_id' => (int) $itemId,
        ), 1)->row_array();
    }

    public function getDirectEncryptedMaterialSpec($adminId, $rawFileName, $materialType, $itemId, $cachedAccessToken = '')
    {
        $adminId = max(1, (int) $adminId);
        $clean = preg_replace('/^gdrive_enc:/', '', trim((string) $rawFileName));
        $fileId = self::extractDriveFileId($clean);
        if ($fileId === '') {
            throw new RuntimeException('Invalid Google Drive file ID.');
        }
        $keyRow = $this->getMaterialEncryptionKey($materialType, $itemId);
        if (empty($keyRow['enc_key']) || empty($keyRow['enc_iv'])) {
            throw new RuntimeException('Encryption keys unavailable for this PDF.');
        }
        $accessToken = $cachedAccessToken !== '' ? $cachedAccessToken : $this->getValidAccessToken($adminId);
        $useShared = $this->isUsingSharedDrive($adminId);
        $streamUrl = 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId)
            . '?alt=media'
            . ($useShared ? '&supportsAllDrives=true' : '');

        return array(
            'stream_url'     => $streamUrl,
            'stream_headers' => array('Authorization' => 'Bearer ' . $accessToken),
            'dec_key'        => (string) $keyRow['enc_key'],
            'dec_iv'         => (string) $keyRow['enc_iv'],
            'orig_mime'      => !empty($keyRow['orig_mime']) ? (string) $keyRow['orig_mime'] : 'application/pdf',
        );
    }

    /**
     * Verify HMAC-SHA256 signed stream token and expiry; returns payload array or null.
     */
    public function verifySignedStreamToken($token)
    {
        if (!is_string($token)) {
            return null;
        }
        $token = trim($token);
        if ($token === '' || strpos($token, '.') === false) {
            return null;
        }

        $parts = explode('.', $token, 2);
        if (count($parts) !== 2) {
            return null;
        }

        list($payloadB64, $sigB64) = $parts;
        if ($payloadB64 === '' || $sigB64 === ''
            || !preg_match('/^[A-Za-z0-9_-]+$/', $payloadB64)
            || !preg_match('/^[A-Za-z0-9_-]+$/', $sigB64)) {
            return null;
        }

        $secret         = $this->getStreamHmacSecret();
        $expectedSigB64 = $this->base64UrlEncode(hash_hmac('sha256', $payloadB64, $secret, true));
        if (!hash_equals($expectedSigB64, $sigB64)) {
            return null;
        }

        $rawJson = $this->base64UrlDecode($payloadB64);
        if (!is_string($rawJson) || $rawJson === '') {
            return null;
        }

        $payload = json_decode($rawJson, true);
        if (!is_array($payload) || json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }

        $adminId   = isset($payload['a']) ? (int) $payload['a'] : 0;
        $videoId   = isset($payload['v']) ? (int) $payload['v'] : 0;
        $studentId = isset($payload['s']) ? (int) $payload['s'] : 0;
        $batchId   = isset($payload['b']) ? (int) $payload['b'] : 0;
        $expiresAt = isset($payload['e']) ? (int) $payload['e'] : 0;

        if ($adminId <= 0 || $videoId <= 0 || $expiresAt < time()) {
            return null;
        }

        return array(
            'a' => $adminId,
            'v' => $videoId,
            's' => max(0, $studentId),
            'b' => max(0, $batchId),
            'e' => $expiresAt,
        );
    }

    /**
     * Sign a short-lived HMAC-SHA256 token for streaming a Book / Notes / Homework PDF from Google Drive.
     */
    public function signMaterialToken($adminId, $materialType, $itemId, $studentId = 0, $ttlSeconds = 7200)
    {
        $payload = array(
            'a' => max(1, (int) $adminId),
            'm' => (string) $materialType,
            'i' => (int) $itemId,
            's' => max(0, (int) $studentId),
            'e' => time() + max(60, (int) $ttlSeconds),
        );
        $json = json_encode($payload);
        $payloadB64 = $this->base64UrlEncode($json);
        $sigB64 = $this->base64UrlEncode(hash_hmac('sha256', $payloadB64, $this->getStreamHmacSecret(), true));
        return $payloadB64 . '.' . $sigB64;
    }

    /**
     * Verify HMAC-SHA256 material token; returns payload array or null.
     */
    public function verifySignedMaterialToken($token)
    {
        if (!is_string($token)) return null;
        $token = trim($token);
        if ($token === '' || strpos($token, '.') === false) return null;
        list($payloadB64, $sigB64) = explode('.', $token, 2);
        if ($payloadB64 === '' || $sigB64 === ''
            || !preg_match('/^[A-Za-z0-9_-]+$/', $payloadB64)
            || !preg_match('/^[A-Za-z0-9_-]+$/', $sigB64)) {
            return null;
        }
        $expectedSigB64 = $this->base64UrlEncode(hash_hmac('sha256', $payloadB64, $this->getStreamHmacSecret(), true));
        if (!hash_equals($expectedSigB64, $sigB64)) return null;
        $rawJson = $this->base64UrlDecode($payloadB64);
        $payload = json_decode((string) $rawJson, true);
        if (!is_array($payload)) return null;
        $adminId = isset($payload['a']) ? (int) $payload['a'] : 0;
        $itemId  = isset($payload['i']) ? (int) $payload['i'] : 0;
        $mType   = isset($payload['m']) ? (string) $payload['m'] : '';
        $exp     = isset($payload['e']) ? (int) $payload['e'] : 0;
        if ($adminId <= 0 || $itemId <= 0 || !in_array($mType, array('book', 'notes', 'homework'), true) || $exp < time()) {
            return null;
        }
        return array('a' => $adminId, 'm' => $mType, 'i' => $itemId, 's' => max(0, (int) ($payload['s'] ?? 0)), 'e' => $exp);
    }

    /**
     * Safe metadata for Admin UI rendering (secrets are never included).
     */

    public function saveWorkerRelayConfig($adminId, $workerUrl, $workerSecret)
    {
        $adminId = max(1, (int) $adminId);
        $this->assertStorageWritable();
        $record = $this->readRecord($adminId);
        if (!is_array($record)) {
            $record = array();
        }
        $cleanUrl = trim((string) $workerUrl);
        if ($cleanUrl !== '') {
            if (!preg_match('#^https://[a-zA-Z0-9.-]+(?:/.*)?$#i', $cleanUrl)) {
                throw new RuntimeException('Worker URL must start with https:// (e.g. https://nexedu-drive.yourname.workers.dev).');
            }
            $cleanUrl = rtrim($cleanUrl, '/');
        }
        $cleanSecret = trim((string) $workerSecret);
        if ($cleanSecret === '') {
            $cleanSecret = !empty($record['worker_secret']) ? (string) $record['worker_secret'] : bin2hex(random_bytes(24));
        }
        if (strlen($cleanSecret) < 16) {
            throw new RuntimeException('Worker Secret must be at least 16 characters.');
        }
        $record['worker_url']    = $cleanUrl;
        $record['worker_secret'] = $cleanSecret;
        $record['updated_at']    = date('Y-m-d H:i:s');
        $this->writeRecord($adminId, $record);
        return $this->status($adminId);
    }

    public function sealWorkerUrl($adminId, $driveFileId, $mimeType = 'video/mp4', $ttlSeconds = 3300)
    {
        $adminId = max(1, (int) $adminId);
        $fileId = self::extractDriveFileId($driveFileId);
        if ($fileId === '') return '';
        $record = $this->readRecord($adminId);
        $workerUrl = isset($record['worker_url']) ? trim((string) $record['worker_url']) : '';
        $workerSecret = isset($record['worker_secret']) ? trim((string) $record['worker_secret']) : '';
        if ($workerUrl === '' || $workerSecret === '' || empty($record['refresh_token'])) {
            return '';
        }
        try {
            $accessToken = $this->getValidAccessToken($adminId);
        } catch (Exception $e) {
            return '';
        }
        if ($accessToken === '') return '';

        $payload = json_encode(array(
            'f' => $fileId,
            't' => $accessToken,
            'e' => time() + max(60, min(3300, (int) $ttlSeconds)),
            'm' => (string) ($mimeType ?: 'video/mp4'),
        ), JSON_UNESCAPED_SLASHES);

        $key = hash('sha256', $workerSecret, true);
        $iv  = random_bytes(12);
        $tag = '';
        $ct  = openssl_encrypt($payload, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        if ($ct === false) return '';

        // Native WebCrypto AES-GCM order: iv(12) + ciphertext + tag(16)
        $sealed = $this->base64UrlEncode($iv . $ct . $tag);
        return rtrim($workerUrl, '/') . '/stream/' . $sealed;
    }

    public function buildSignedMaterialUrl($adminId, $materialType, $itemId, $studentId = 0, $ttlSeconds = 7200)
    {
        $adminId = max(1, (int) $adminId);
        return base_url('gdrive_material/' . $this->signMaterialToken($adminId, $materialType, $itemId, $studentId, $ttlSeconds));
    }

    public function status($adminId)
    {
        $adminId = max(1, (int) $adminId);
        $path = $this->credentialPath($adminId);
        $storageWritable = is_dir($this->storageDir) && is_writable($this->storageDir);

        $default = array(
            'storage_ready'       => $storageWritable,
            'configured'          => false,
            'connected'           => false,
            'client_id'           => '',
            'has_client_secret'   => false,
            'has_refresh_token'   => false,
            'connected_email'     => '',
            'connected_name'      => '',
            'root_folder_name'    => 'LMS_Master_Videos',
            'root_folder_id'      => '',
            'use_shared_drive'    => false,
            'shared_drive_id'     => '',
            'playback_surface'    => 'apps_only',
            'quota_limit_bytes'   => null,
            'quota_usage_bytes'   => null,
            'last_verified_at'    => '',
            'worker_url'          => '',
            'worker_secret'       => '',
            'updated_at'          => '',
        );

        if (!is_file($path)) {
            return $default;
        }

        $record = $this->readRecord($adminId);
        if (empty($record)) {
            $default['invalid'] = true;
            return $default;
        }

        $hasClientId     = !empty($record['client_id']);
        $hasClientSecret = !empty($record['client_secret']);
        $hasRefreshToken = !empty($record['refresh_token']);

        return array(
            'storage_ready'       => $storageWritable,
            'configured'          => ($hasClientId && $hasClientSecret),
            'connected'           => ($hasClientId && $hasClientSecret && $hasRefreshToken),
            'client_id'           => isset($record['client_id']) ? (string) $record['client_id'] : '',
            'has_client_secret'   => $hasClientSecret,
            'has_refresh_token'   => $hasRefreshToken,
            'connected_email'     => isset($record['connected_email']) ? (string) $record['connected_email'] : '',
            'connected_name'      => isset($record['connected_name']) ? (string) $record['connected_name'] : '',
            'root_folder_name'    => !empty($record['root_folder_name']) ? (string) $record['root_folder_name'] : 'LMS_Master_Videos',
            'root_folder_id'      => isset($record['root_folder_id']) ? (string) $record['root_folder_id'] : '',
            'use_shared_drive'    => !empty($record['use_shared_drive']),
            'shared_drive_id'     => isset($record['shared_drive_id']) ? (string) $record['shared_drive_id'] : '',
            'playback_surface'    => !empty($record['playback_surface']) ? (string) $record['playback_surface'] : 'apps_only',
            'quota_limit_bytes'   => isset($record['quota_limit_bytes']) ? $record['quota_limit_bytes'] : null,
            'quota_usage_bytes'   => isset($record['quota_usage_bytes']) ? $record['quota_usage_bytes'] : null,
            'last_verified_at'    => isset($record['last_verified_at']) ? (string) $record['last_verified_at'] : '',
            'worker_url'          => isset($record['worker_url']) ? (string) $record['worker_url'] : '',
            'worker_secret'       => !empty($record['worker_secret']) ? (string) $record['worker_secret'] : bin2hex(random_bytes(16)),
            'updated_at'          => !empty($record['updated_at']) ? (string) $record['updated_at'] : date('Y-m-d H:i:s', (int) filemtime($path)),
        );
    }

    /**
     * Save or update per-institute OAuth settings while preserving existing secrets if left blank.
     */
    public function saveSettings($adminId, array $input)
    {
        $adminId = max(1, (int) $adminId);
        $this->assertStorageWritable();

        $existing = $this->readRecord($adminId);
        if (!is_array($existing)) {
            $existing = array();
        }

        $clientId = trim((string) (isset($input['client_id']) ? $input['client_id'] : ''));
        if ($clientId === '') {
            throw new RuntimeException('Enter your Google OAuth 2.0 Client ID.');
        }
        if (strlen($clientId) > 220 || !preg_match('/^[A-Za-z0-9._-]+$/', $clientId)) {
            throw new RuntimeException('Google OAuth Client ID format is invalid.');
        }

        $clientSecretInput = trim((string) (isset($input['client_secret']) ? $input['client_secret'] : ''));
        $clientSecret = $clientSecretInput !== ''
            ? $clientSecretInput
            : (isset($existing['client_secret']) ? (string) $existing['client_secret'] : '');

        if ($clientSecret === '') {
            throw new RuntimeException('Enter your Google OAuth 2.0 Client Secret.');
        }
        if (strlen($clientSecret) < 10 || strlen($clientSecret) > 256) {
            throw new RuntimeException('Google OAuth Client Secret length is invalid.');
        }

        $rootFolderName = trim((string) (isset($input['root_folder_name']) ? $input['root_folder_name'] : 'LMS_Master_Videos'));
        if ($rootFolderName === '') {
            $rootFolderName = 'LMS_Master_Videos';
        }
        $rootFolderName = preg_replace('/[\\\\\/:\*\?"<>\|]+/', '_', $rootFolderName);
        $rootFolderName = substr(trim((string) $rootFolderName), 0, 100);
        if ($rootFolderName === '') {
            $rootFolderName = 'LMS_Master_Videos';
        }

        $rootFolderId = trim((string) (isset($input['root_folder_id']) ? $input['root_folder_id'] : ''));
        if ($rootFolderId !== '' && !preg_match('/^[A-Za-z0-9_-]{10,120}$/', $rootFolderId)) {
            throw new RuntimeException('Root Folder ID must be a valid Google Drive folder ID (not a full URL).');
        }

        $useSharedDrive = !empty($input['use_shared_drive']);
        $sharedDriveId  = trim((string) (isset($input['shared_drive_id']) ? $input['shared_drive_id'] : ''));
        if ($useSharedDrive && $sharedDriveId !== '' && !preg_match('/^[A-Za-z0-9_-]{10,120}$/', $sharedDriveId)) {
            throw new RuntimeException('Shared Drive ID format is invalid.');
        }

        $playbackSurface = isset($input['playback_surface']) ? trim((string) $input['playback_surface']) : 'apps_only';
        if (!in_array($playbackSurface, array('apps_only', 'allow_browser'), true)) {
            $playbackSurface = 'apps_only';
        }

        // If Client ID changed, discard old refresh token unless a new manual token was explicitly supplied.
        $clientChanged = !empty($existing['client_id']) && !hash_equals((string) $existing['client_id'], $clientId);
        $manualRefresh = trim((string) (isset($input['manual_refresh_token']) ? $input['manual_refresh_token'] : ''));

        $refreshToken = isset($existing['refresh_token']) ? (string) $existing['refresh_token'] : '';
        if ($manualRefresh !== '') {
            if (strlen($manualRefresh) < 20 || strlen($manualRefresh) > 512) {
                throw new RuntimeException('Manual Refresh Token format looks invalid.');
            }
            $refreshToken = $manualRefresh;
        } elseif ($clientChanged) {
            $refreshToken = '';
        }

        // If root folder name changed and no explicit manual ID was entered, keep existing folder ID only if unchanged.
        $savedRootId = $rootFolderId;
        if ($savedRootId === '' && !$clientChanged && isset($existing['root_folder_id']) && isset($existing['root_folder_name']) && $existing['root_folder_name'] === $rootFolderName) {
            $savedRootId = (string) $existing['root_folder_id'];
        }

        $record = array(
            'client_id'         => $clientId,
            'client_secret'     => $clientSecret,
            'refresh_token'     => $refreshToken,
            'connected_email'   => ($clientChanged && $manualRefresh === '') ? '' : (isset($existing['connected_email']) ? (string) $existing['connected_email'] : ''),
            'connected_name'    => ($clientChanged && $manualRefresh === '') ? '' : (isset($existing['connected_name']) ? (string) $existing['connected_name'] : ''),
            'root_folder_name'  => $rootFolderName,
            'root_folder_id'    => $savedRootId,
            'use_shared_drive'  => $useSharedDrive ? 1 : 0,
            'shared_drive_id'   => $useSharedDrive ? $sharedDriveId : '',
            'playback_surface'  => $playbackSurface,
            'quota_limit_bytes' => ($clientChanged && $manualRefresh === '') ? null : (isset($existing['quota_limit_bytes']) ? $existing['quota_limit_bytes'] : null),
            'quota_usage_bytes' => ($clientChanged && $manualRefresh === '') ? null : (isset($existing['quota_usage_bytes']) ? $existing['quota_usage_bytes'] : null),
            'last_verified_at'  => ($clientChanged && $manualRefresh === '') ? '' : (isset($existing['last_verified_at']) ? (string) $existing['last_verified_at'] : ''),
            'updated_at'        => date('Y-m-d H:i:s'),
        );

        $this->writeRecord($adminId, $record);
        $this->clearTokenCache($adminId);

        return $this->status($adminId);
    }

    /**
     * Build the Google OAuth 2.0 Consent Screen URL for one-click institute Drive connection.
     */
    public function buildAuthorizationUrl($adminId, $redirectUri, $stateToken)
    {
        $record = $this->readRecord($adminId);
        if (empty($record['client_id']) || empty($record['client_secret'])) {
            throw new RuntimeException('Save your Google OAuth Client ID and Client Secret first.');
        }

        $params = array(
            'client_id'              => (string) $record['client_id'],
            'redirect_uri'           => (string) $redirectUri,
            'response_type'          => 'code',
            'scope'                  => self::OAUTH_SCOPE,
            'access_type'            => 'offline',
            'prompt'                 => 'consent',
            'include_granted_scopes' => 'true',
            'state'                  => (string) $stateToken,
        );

        return self::OAUTH_AUTH_URL . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Exchange OAuth authorization code for a refresh token, verify Drive quota, and ensure root folder.
     */
    public function completeAuthorizationCode($adminId, $code, $redirectUri)
    {
        $adminId = max(1, (int) $adminId);
        $record  = $this->readRecord($adminId);
        if (empty($record['client_id']) || empty($record['client_secret'])) {
            throw new RuntimeException('Google OAuth Client ID and Secret are not configured.');
        }

        $code = trim((string) $code);
        if ($code === '') {
            throw new RuntimeException('Authorization code was missing from Google callback.');
        }

        $tokenResp = $this->httpRequest('POST', self::OAUTH_TOKEN_URL, array(
            'Content-Type: application/x-www-form-urlencoded',
        ), http_build_query(array(
            'code'          => $code,
            'client_id'     => (string) $record['client_id'],
            'client_secret' => (string) $record['client_secret'],
            'redirect_uri'  => (string) $redirectUri,
            'grant_type'    => 'authorization_code',
        )));

        if ($tokenResp['status'] < 200 || $tokenResp['status'] >= 300) {
            $errMsg = $this->extractGoogleError($tokenResp['json'], 'Failed to exchange Google authorization code.');
            throw new RuntimeException($errMsg);
        }

        $payload = $tokenResp['json'];
        $accessToken = isset($payload['access_token']) ? trim((string) $payload['access_token']) : '';
        $refreshToken = isset($payload['refresh_token']) ? trim((string) $payload['refresh_token']) : '';

        if ($accessToken === '') {
            throw new RuntimeException('Google did not return an access token.');
        }
        if ($refreshToken === '' && !empty($record['refresh_token'])) {
            $refreshToken = (string) $record['refresh_token'];
        }
        if ($refreshToken === '') {
            throw new RuntimeException('Google did not return a refresh token. Please reconnect and approve offline access.');
        }

        $record['refresh_token'] = $refreshToken;
        $record['updated_at']    = date('Y-m-d H:i:s');
        $this->writeRecord($adminId, $record);

        $expiresIn = isset($payload['expires_in']) ? max(60, (int) $payload['expires_in']) : 3500;
        $this->cacheAccessToken($adminId, $accessToken, $expiresIn);

        return $this->verifyAndProvision($adminId);
    }

    /**
     * Test refresh token exchange, read Drive account/quota info, and create/verify the root LMS folder.
     */
    public function verifyAndProvision($adminId)
    {
        $adminId = max(1, (int) $adminId);
        $record  = $this->readRecord($adminId);
        if (empty($record['client_id']) || empty($record['client_secret'])) {
            throw new RuntimeException('Save your OAuth Client ID and Client Secret first.');
        }
        if (empty($record['refresh_token'])) {
            throw new RuntimeException('Google Drive is not authorized yet. Click "Connect with Google" (or provide a Refresh Token) first.');
        }

        $this->clearTokenCache($adminId);
        $accessToken = $this->getValidAccessToken($adminId);

        // 1. Fetch Drive account & storage quota
        $aboutResp = $this->httpRequest(
            'GET',
            self::DRIVE_API_BASE . '/about?fields=user(displayName,emailAddress),storageQuota(limit,usage,usageInDrive)',
            array('Authorization: Bearer ' . $accessToken)
        );
        if ($aboutResp['status'] < 200 || $aboutResp['status'] >= 300) {
            throw new RuntimeException($this->extractGoogleError($aboutResp['json'], 'Could not query Google Drive account info. Confirm Google Drive API is enabled in Google Cloud Console.'));
        }

        $about = $aboutResp['json'];
        $email = isset($about['user']['emailAddress']) ? (string) $about['user']['emailAddress'] : '';
        $name  = isset($about['user']['displayName']) ? (string) $about['user']['displayName'] : '';
        $limit = isset($about['storageQuota']['limit']) ? (string) $about['storageQuota']['limit'] : null;
        $usage = isset($about['storageQuota']['usage']) ? (string) $about['storageQuota']['usage'] : null;

        // 2. Ensure or verify Root LMS folder in Drive
        $rootFolderId = $this->ensureRootFolderWithToken($record, $accessToken);

        $record['connected_email']   = $email;
        $record['connected_name']    = $name;
        $record['quota_limit_bytes'] = $limit;
        $record['quota_usage_bytes'] = $usage;
        $record['root_folder_id']    = $rootFolderId;
        $record['last_verified_at']  = date('Y-m-d H:i:s');
        $record['updated_at']        = date('Y-m-d H:i:s');

        $this->writeRecord($adminId, $record);

        return $this->status($adminId);
    }

    /**
     * Disconnect the linked Google account (removes refresh token & cached access token) while keeping Client ID/Secret optionally or clearing token state.
     */
    public function disconnect($adminId, $removeClientCredentials = false)
    {
        $adminId = max(1, (int) $adminId);
        $path = $this->credentialPath($adminId);
        $this->clearTokenCache($adminId);

        if (!is_file($path)) {
            return $this->status($adminId);
        }

        $record = $this->readRecord($adminId);
        if (!empty($record['refresh_token'])) {
            // Best-effort revoke at Google
            $this->httpRequest(
                'POST',
                'https://oauth2.googleapis.com/revoke',
                array('Content-Type: application/x-www-form-urlencoded'),
                http_build_query(array('token' => (string) $record['refresh_token']))
            );
        }

        if ($removeClientCredentials) {
            @unlink($path);
            return $this->status($adminId);
        }

        $record['refresh_token']     = '';
        $record['connected_email']   = '';
        $record['connected_name']    = '';
        $record['root_folder_id']    = '';
        $record['quota_limit_bytes'] = null;
        $record['quota_usage_bytes'] = null;
        $record['last_verified_at']  = '';
        $record['updated_at']        = date('Y-m-d H:i:s');
        $this->writeRecord($adminId, $record);

        return $this->status($adminId);
    }

    /**
     * Return a valid cached or freshly refreshed OAuth2 access token (server-side only).
     */
    public function getValidAccessToken($adminId)
    {
        $adminId = max(1, (int) $adminId);
        $cacheFile = $this->tokenCachePath($adminId);
        if (is_file($cacheFile)) {
            $raw = @file_get_contents($cacheFile);
            $cached = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($cached) && !empty($cached['access_token']) && !empty($cached['expires_at'])) {
                if ((int) $cached['expires_at'] > (time() + 180)) {
                    return (string) $cached['access_token'];
                }
            }
        }

        $record = $this->readRecord($adminId);
        if (empty($record['client_id']) || empty($record['client_secret']) || empty($record['refresh_token'])) {
            throw new RuntimeException('Google Drive is not connected for this institute.');
        }

        $resp = $this->httpRequest('POST', self::OAUTH_TOKEN_URL, array(
            'Content-Type: application/x-www-form-urlencoded',
        ), http_build_query(array(
            'client_id'     => (string) $record['client_id'],
            'client_secret' => (string) $record['client_secret'],
            'refresh_token' => (string) $record['refresh_token'],
            'grant_type'    => 'refresh_token',
        )));

        if ($resp['status'] < 200 || $resp['status'] >= 300 || empty($resp['json']['access_token'])) {
            throw new RuntimeException($this->extractGoogleError($resp['json'], 'Unable to refresh Google Drive access token. Please reconnect Google Drive.'));
        }

        $token = (string) $resp['json']['access_token'];
        $expiresIn = isset($resp['json']['expires_in']) ? max(60, (int) $resp['json']['expires_in']) : 3500;
        $this->cacheAccessToken($adminId, $token, $expiresIn);

        return $token;
    }

    /**
     * Ensure `{Root_Folder}/{Subject_Name}` (and optional `{Chapter_Name}`) exists in Google Drive.
     */
    public function ensureSubjectFolder($adminId, $subjectName, $chapterName = '')
    {
        $adminId = max(1, (int) $adminId);
        $record  = $this->readRecord($adminId);
        $token   = $this->getValidAccessToken($adminId);
        $rootId  = $this->ensureRootFolderWithToken($record, $token);

        if (empty($record['root_folder_id']) || $record['root_folder_id'] !== $rootId) {
            $record['root_folder_id'] = $rootId;
            $this->writeRecord($adminId, $record);
        }

        $cleanSubject = trim((string) preg_replace('/[\\\\\/:\*\?"<>\|]+/', '_', (string) $subjectName));
        if ($cleanSubject === '') {
            $cleanSubject = 'General_Lectures';
        }

        $useShared = !empty($record['use_shared_drive']);
        $sharedId  = isset($record['shared_drive_id']) ? (string) $record['shared_drive_id'] : '';
        $subjectFolderId = $this->findOrCreateFolder($token, $cleanSubject, $rootId, $useShared, $sharedId);

        $cleanChapter = trim((string) preg_replace('/[\\\\\/:\*\?"<>\|]+/', '_', (string) $chapterName));
        if ($cleanChapter !== '') {
            return $this->findOrCreateFolder($token, $cleanChapter, $subjectFolderId, $useShared, $sharedId);
        }
        return $subjectFolderId;
    }

    private function ensureRootFolderWithToken(array $record, $accessToken)
    {
        $useShared = !empty($record['use_shared_drive']);
        $sharedId  = isset($record['shared_drive_id']) ? trim((string) $record['shared_drive_id']) : '';
        $existingId = isset($record['root_folder_id']) ? trim((string) $record['root_folder_id']) : '';

        if ($existingId !== '') {
            $url = self::DRIVE_API_BASE . '/files/' . rawurlencode($existingId) . '?fields=id,name,mimeType,trashed'
                . ($useShared ? '&supportsAllDrives=true' : '');
            $check = $this->httpRequest('GET', $url, array('Authorization: Bearer ' . $accessToken));
            if ($check['status'] >= 200 && $check['status'] < 300 && empty($check['json']['trashed'])) {
                return (string) $check['json']['id'];
            }
        }

        $folderName = !empty($record['root_folder_name']) ? (string) $record['root_folder_name'] : 'LMS_Master_Videos';
        $parentId   = ($useShared && $sharedId !== '') ? $sharedId : '';

        return $this->findOrCreateFolder($accessToken, $folderName, $parentId, $useShared, $sharedId);
    }

    private function findOrCreateFolder($accessToken, $folderName, $parentId = '', $useShared = false, $sharedDriveId = '')
    {
        $escapedName = str_replace(array('\\', "'"), array('\\\\', "\\'"), $folderName);
        $q = "mimeType='application/vnd.google-apps.folder' and trashed=false and name='" . $escapedName . "'";
        if ($parentId !== '') {
            $escapedParent = str_replace(array('\\', "'"), array('\\\\', "\\'"), $parentId);
            $q .= " and '" . $escapedParent . "' in parents";
        }

        $params = array(
            'q'        => $q,
            'fields'   => 'files(id,name)',
            'pageSize' => 5,
        );
        if ($useShared) {
            $params['supportsAllDrives']         = 'true';
            $params['includeItemsFromAllDrives'] = 'true';
            if ($sharedDriveId !== '') {
                $params['corpora'] = 'drive';
                $params['driveId'] = $sharedDriveId;
            }
        }

        $listResp = $this->httpRequest(
            'GET',
            self::DRIVE_API_BASE . '/files?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986),
            array('Authorization: Bearer ' . $accessToken)
        );

        if ($listResp['status'] >= 200 && $listResp['status'] < 300 && !empty($listResp['json']['files'][0]['id'])) {
            return (string) $listResp['json']['files'][0]['id'];
        }

        $meta = array(
            'name'     => $folderName,
            'mimeType' => 'application/vnd.google-apps.folder',
        );
        if ($parentId !== '') {
            $meta['parents'] = array($parentId);
        }

        $createUrl = self::DRIVE_API_BASE . '/files?fields=id,name' . ($useShared ? '&supportsAllDrives=true' : '');
        $createResp = $this->httpRequest(
            'POST',
            $createUrl,
            array(
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json; charset=UTF-8',
            ),
            json_encode($meta, JSON_UNESCAPED_SLASHES)
        );

        if ($createResp['status'] < 200 || $createResp['status'] >= 300 || empty($createResp['json']['id'])) {
            throw new RuntimeException($this->extractGoogleError($createResp['json'], 'Unable to create root LMS folder in Google Drive.'));
        }

        return (string) $createResp['json']['id'];
    }

    private function assertStorageWritable()
    {
        if (!is_dir($this->storageDir) || !is_writable($this->storageDir)) {
            throw new RuntimeException('Secure Google Drive credential directory is unavailable on this server.');
        }
        @chmod($this->storageDir, 0700);
    }

    private function credentialPath($adminId)
    {
        return $this->storageDir . '/gdrive_institute_' . max(1, (int) $adminId) . '.json';
    }

    private function tokenCachePath($adminId)
    {
        return rtrim(APPPATH . 'cache', '/\\') . '/gdrive_access_token_' . max(1, (int) $adminId) . '.json';
    }

    private function readRecord($adminId)
    {
        $path = $this->credentialPath($adminId);
        if (!is_file($path)) {
            return array();
        }
        $raw = @file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return (is_array($decoded) && json_last_error() === JSON_ERROR_NONE) ? $decoded : array();
    }

    private function writeRecord($adminId, array $record)
    {
        $this->assertStorageWritable();
        $target = $this->credentialPath($adminId);
        $json = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if (!is_string($json)) {
            throw new RuntimeException('Unable to serialize Google Drive credentials.');
        }

        $tmp = tempnam($this->storageDir, '.gdrive-');
        if ($tmp === false) {
            throw new RuntimeException('Unable to allocate temporary credential storage.');
        }

        try {
            if (file_put_contents($tmp, $json . "\n", LOCK_EX) === false) {
                throw new RuntimeException('Unable to write Google Drive credential file.');
            }
            @chmod($tmp, 0600);
            if (!rename($tmp, $target)) {
                throw new RuntimeException('Unable to activate Google Drive credential file.');
            }
            @chmod($target, 0600);
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }

    private function cacheAccessToken($adminId, $accessToken, $expiresIn)
    {
        $cachePath = $this->tokenCachePath($adminId);
        $cacheDir  = dirname($cachePath);
        if (!is_dir($cacheDir) || !is_writable($cacheDir)) {
            return;
        }
        $payload = json_encode(array(
            'access_token' => (string) $accessToken,
            'expires_at'   => time() + max(60, (int) $expiresIn),
        ), JSON_UNESCAPED_SLASHES);
        if (is_string($payload)) {
            @file_put_contents($cachePath, $payload, LOCK_EX);
            @chmod($cachePath, 0600);
        }
    }

    private function clearTokenCache($adminId)
    {
        $cachePath = $this->tokenCachePath($adminId);
        if (is_file($cachePath)) {
            @unlink($cachePath);
        }
    }

    private function httpRequest($method, $url, array $headers = array(), $body = null)
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('cURL initialization failed.');
        }

        $opts = array(
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        );
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($ch, $opts);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException('Network error contacting Google API: ' . ($err !== '' ? $err : 'unknown error'));
        }

        $decoded = json_decode((string) $raw, true);
        return array(
            'status' => $code,
            'raw'    => (string) $raw,
            'json'   => is_array($decoded) ? $decoded : array(),
        );
    }

    private function extractGoogleError(array $json, $fallback)
    {
        if (!empty($json['error_description']) && is_string($json['error_description'])) {
            return $fallback . ' (' . trim($json['error_description']) . ')';
        }
        if (!empty($json['error']['message']) && is_string($json['error']['message'])) {
            return $fallback . ' (' . trim($json['error']['message']) . ')';
        }
        if (!empty($json['error']) && is_string($json['error'])) {
            return $fallback . ' (' . trim($json['error']) . ')';
        }
        return $fallback;
    }

    /**
     * Load or auto-generate a persistent 32-byte server HMAC secret key (mode 0600).
     */
    private function getStreamHmacSecret()
    {
        $keyPath = $this->storageDir . '/gdrive_stream_hmac.key';
        if (is_file($keyPath)) {
            $raw = @file_get_contents($keyPath);
            if (is_string($raw)) {
                $trimmed = trim($raw);
                if (strlen($trimmed) === 64 && ctype_xdigit($trimmed)) {
                    return hex2bin($trimmed);
                }
                if (strlen($raw) >= 32) {
                    return substr($raw, 0, 32);
                }
            }
        }

        if (function_exists('random_bytes')) {
            $bytes = random_bytes(32);
        } elseif (function_exists('openssl_random_pseudo_bytes')) {
            $bytes = openssl_random_pseudo_bytes(32);
        } else {
            $bytes = hash('sha256', uniqid((string) mt_rand(), true) . microtime(true), true);
        }

        $hex = bin2hex($bytes);
        $targetDir = is_dir($this->storageDir) && is_writable($this->storageDir)
            ? $this->storageDir
            : rtrim(APPPATH . 'cache', '/\\');

        $targetFile = $targetDir . '/gdrive_stream_hmac.key';
        if (is_file($targetFile)) {
            $existing = trim((string) @file_get_contents($targetFile));
            if (strlen($existing) === 64 && ctype_xdigit($existing)) {
                return hex2bin($existing);
            }
        }

        $tmp = @tempnam($targetDir, '.gdhmac-');
        if ($tmp !== false) {
            if (@file_put_contents($tmp, $hex . "\n", LOCK_EX) !== false) {
                @chmod($tmp, 0600);
                if (!@rename($tmp, $targetFile)) {
                    @copy($tmp, $targetFile);
                    @unlink($tmp);
                }
                @chmod($targetFile, 0600);
            } else {
                @unlink($tmp);
            }
        } else {
            @file_put_contents($targetFile, $hex . "\n", LOCK_EX);
            @chmod($targetFile, 0600);
        }

        $saved = is_file($targetFile) ? trim((string) @file_get_contents($targetFile)) : '';
        if (strlen($saved) === 64 && ctype_xdigit($saved)) {
            return hex2bin($saved);
        }

        return $bytes;
    }

    private function base64UrlEncode($data)
    {
        return rtrim(strtr(base64_encode((string) $data), '+/', '-_'), '=');
    }

    private function base64UrlDecode($data)
    {
        $remainder = strlen((string) $data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr((string) $data, '-_', '+/'), true);
    }
}

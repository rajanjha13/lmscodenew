<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Secure per-institute Firebase Admin credential storage.
 */
class FirebaseCredentialManager
{
    private $credentialsPath;
    private $maxBytes = 65536;

    public function __construct()
    {
        $this->credentialsPath = trim((string) getenv('FIREBASE_SERVICE_ACCOUNT_PATH'));
        if ($this->credentialsPath === '') {
            $secretsDir = rtrim(FCPATH . 'uploads/.secrets', '/\\');
            if (!is_dir($secretsDir)) {
                @mkdir($secretsDir, 0755, true);
            }
            if (is_dir($secretsDir) && !file_exists($secretsDir . '/.htaccess')) {
                @file_put_contents($secretsDir . '/.htaccess', "Deny from all\n");
            }
            $this->credentialsPath = $secretsDir . '/firebase-service-account.json';
        }
    }

    public function status()
    {
        if ($this->credentialsPath === '' || !is_file($this->credentialsPath)) {
            return array('configured' => false);
        }
        try {
            $credentials = $this->readAndValidate($this->credentialsPath);
            return array(
                'configured' => true,
                'project_id' => (string) $credentials['project_id'],
                'client_email' => $this->maskEmail((string) $credentials['client_email']),
                'updated_at' => date('Y-m-d H:i:s', (int) filemtime($this->credentialsPath)),
            );
        } catch (Throwable $error) {
            log_message('error', 'Firebase credential status failed: ' . $error->getMessage());
            return array('configured' => false, 'invalid' => true);
        }
    }

    public function installUploadedFile(array $upload)
    {
        if ($this->credentialsPath === '') {
            throw new RuntimeException('Firebase credential storage is not configured for this institute.');
        }
        if (!isset($upload['error']) || (int) $upload['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->uploadError(isset($upload['error']) ? (int) $upload['error'] : UPLOAD_ERR_NO_FILE));
        }
        if (empty($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])) {
            throw new RuntimeException('The Firebase credential upload is invalid.');
        }
        $size = isset($upload['size']) ? (int) $upload['size'] : (int) filesize($upload['tmp_name']);
        if ($size < 2 || $size > $this->maxBytes) {
            throw new RuntimeException('Firebase credential JSON must be smaller than 64 KB.');
        }

        $credentials = $this->readAndValidate($upload['tmp_name']);
        $directory = dirname($this->credentialsPath);
        if (!is_dir($directory) || !is_writable($directory)) {
            throw new RuntimeException('Firebase credential storage is unavailable.');
        }
        @chmod($directory, 0700);

        $json = json_encode($credentials, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if (!is_string($json)) {
            throw new RuntimeException('Unable to encode the Firebase credential.');
        }
        $temporary = tempnam($directory, '.firebase-');
        if ($temporary === false) {
            throw new RuntimeException('Unable to prepare secure Firebase credential storage.');
        }

        try {
            if (file_put_contents($temporary, $json . "\n", LOCK_EX) === false) {
                throw new RuntimeException('Unable to write the Firebase credential.');
            }
            @chmod($temporary, 0600);
            if (!rename($temporary, $this->credentialsPath)) {
                throw new RuntimeException('Unable to activate the Firebase credential.');
            }
            @chmod($this->credentialsPath, 0600);
            $this->clearAccessTokenCache();
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }

        return array(
            'project_id' => (string) $credentials['project_id'],
            'client_email' => (string) $credentials['client_email'],
        );
    }

    private function readAndValidate($path)
    {
        $raw = file_get_contents($path);
        $credentials = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($credentials) || json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Select a valid Firebase service-account JSON file.');
        }
        foreach (array('type', 'project_id', 'private_key_id', 'private_key', 'client_email', 'token_uri') as $required) {
            if (empty($credentials[$required]) || !is_string($credentials[$required])) {
                throw new RuntimeException('Firebase credential is missing ' . $required . '.');
            }
        }
        if ($credentials['type'] !== 'service_account') {
            throw new RuntimeException('The selected JSON is not a Firebase service account.');
        }
        if (!preg_match('/^[a-z0-9][a-z0-9-]{3,60}$/', $credentials['project_id'])) {
            throw new RuntimeException('Firebase project ID is invalid.');
        }
        if (!filter_var($credentials['client_email'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Firebase service-account email is invalid.');
        }
        if (!hash_equals('https://oauth2.googleapis.com/token', $credentials['token_uri'])) {
            throw new RuntimeException('Firebase token endpoint is invalid.');
        }
        $privateKey = openssl_pkey_get_private($credentials['private_key']);
        if ($privateKey === false) {
            throw new RuntimeException('Firebase private key is invalid.');
        }
        if (is_resource($privateKey)) {
            openssl_free_key($privateKey);
        }
        return $credentials;
    }

    private function clearAccessTokenCache()
    {
        $cachePath = APPPATH . 'cache/fcm_access_token.json';
        if (is_file($cachePath)) {
            @unlink($cachePath);
        }
    }

    private function maskEmail($email)
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return 'configured';
        }
        $local = $parts[0];
        $visible = substr($local, 0, min(4, strlen($local)));
        return $visible . str_repeat('*', max(3, strlen($local) - strlen($visible))) . '@' . $parts[1];
    }

    private function uploadError($code)
    {
        if ($code === UPLOAD_ERR_NO_FILE) {
            return 'Select the Firebase service-account JSON file.';
        }
        if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
            return 'Firebase credential JSON is too large.';
        }
        return 'Firebase credential upload failed. Please try again.';
    }
}

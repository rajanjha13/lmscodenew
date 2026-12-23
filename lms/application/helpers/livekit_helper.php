<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * LiveKit Self-Hosted Helper for Web LMS
 *
 * Stores provider configuration in `general_settings` so admins can switch
 * between `jitsi` (default, unchanged) and `livekit` without removing Jitsi.
 * Generates LiveKit HS256 JWT access tokens with zero external dependencies.
 */

if (!function_exists('nexedu_livekit_b64url')) {
    function nexedu_livekit_b64url($data)
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}

if (!function_exists('nexedu_livekit_get_setting')) {
    function nexedu_livekit_get_setting($ci, $key, $default = '')
    {
        if (!$ci || !isset($ci->db)) {
            return $default;
        }
        $row = $ci->db->select('velue_text')
            ->from('general_settings')
            ->where('key_text', (string)$key)
            ->limit(1)
            ->get()
            ->row_array();
        if (empty($row) || !isset($row['velue_text'])) {
            return $default;
        }
        return trim((string)$row['velue_text']);
    }
}

if (!function_exists('nexedu_livekit_upsert_setting')) {
    function nexedu_livekit_upsert_setting($ci, $key, $value)
    {
        if (!$ci || !isset($ci->db)) {
            return false;
        }
        $key = trim((string)$key);
        $value = trim((string)$value);
        $exists = $ci->db->select('id')
            ->from('general_settings')
            ->where('key_text', $key)
            ->limit(1)
            ->get()
            ->row_array();
        if (!empty($exists)) {
            return (bool)$ci->db->where('id', (int)$exists['id'])->update('general_settings', array(
                'velue_text' => $value,
            ));
        }
        return (bool)$ci->db->insert('general_settings', array(
            'key_text'   => $key,
            'velue_text' => $value,
        ));
    }
}

if (!function_exists('nexedu_livekit_get_config')) {
    /**
     * Returns normalized live class provider settings from `general_settings`.
     * Uses `livekit` only when selected (or defaulted while configured);
     * falls back cleanly to `jitsi` when selected or when LiveKit keys are missing.
     */
    function nexedu_livekit_get_config($ci)
    {
        $envWs = trim((string)(getenv('LIVEKIT_WS_URL') ?: ''));
        $envKey = trim((string)(getenv('LIVEKIT_API_KEY') ?: ''));
        $envSecret = trim((string)(getenv('LIVEKIT_API_SECRET') ?: ''));

        $dbWs = nexedu_livekit_get_setting($ci, 'livekit_ws_url', '');
        $dbKey = nexedu_livekit_get_setting($ci, 'livekit_api_key', '');
        $dbSecret = nexedu_livekit_get_setting($ci, 'livekit_api_secret', '');

        $wsUrl = $dbWs !== '' ? $dbWs : ($envWs !== '' ? $envWs : 'wss://live.classbackupapp.in');
        $apiKey = $dbKey !== '' ? $dbKey : $envKey;
        $apiSecret = $dbSecret !== '' ? $dbSecret : $envSecret;

        $isConfigured = ($wsUrl !== '' && preg_match('/^wss:\/\/[^\/\s]+/i', $wsUrl) && $apiKey !== '' && strlen($apiSecret) >= 16);

        $rawProvider = strtolower(trim((string)nexedu_livekit_get_setting($ci, 'live_class_provider', '')));
        if (!in_array($rawProvider, array('jitsi', 'livekit'), true)) {
            $provider = $isConfigured ? 'livekit' : 'jitsi';
        } else {
            $provider = $rawProvider;
        }
        $effectiveProvider = ($provider === 'livekit' && $isConfigured) ? 'livekit' : 'jitsi';

        return array(
            'provider'          => $provider,
            'effectiveProvider' => $effectiveProvider,
            'wsUrl'             => $wsUrl,
            'apiKey'            => $apiKey,
            'apiSecret'         => $apiSecret,
            'hasSecret'         => ($apiSecret !== ''),
            'usingEnvKeys'      => ($dbKey === '' && $envKey !== '' && $dbSecret === '' && $envSecret !== ''),
            'isConfigured'      => $isConfigured,
        );
    }
}

if (!function_exists('nexedu_livekit_active_provider')) {
    function nexedu_livekit_active_provider($ci)
    {
        $cfg = nexedu_livekit_get_config($ci);
        return $cfg['effectiveProvider'];
    }
}

if (!function_exists('nexedu_livekit_room_name')) {
    /** Builds a deterministic LiveKit room name per batch so Teacher, Web, and Mobile always match. */
    function nexedu_livekit_room_name($batchId, $meetingNumber = '')
    {
        unset($meetingNumber);
        return 'batch_' . (int)$batchId . '_live';
    }
}

if (!function_exists('nexedu_livekit_create_token')) {
    /**
     * Generates a LiveKit HS256 JWT access token.
     *
     * @param string $apiKey
     * @param string $apiSecret
     * @param array  $options   identity, name, room, canPublish, canSubscribe, canPublishData, roomAdmin, ttlSeconds
     * @return string
     */
    function nexedu_livekit_create_token($apiKey, $apiSecret, array $options)
    {
        $apiKey = trim((string)$apiKey);
        $apiSecret = trim((string)$apiSecret);
        $identity = trim((string)($options['identity'] ?? ''));
        $room = trim((string)($options['room'] ?? ''));

        if ($apiKey === '' || $apiSecret === '' || $identity === '' || $room === '') {
            return '';
        }

        $now = isset($options['now']) ? (int)$options['now'] : time();
        $ttl = isset($options['ttlSeconds']) ? max(60, min(21600, (int)$options['ttlSeconds'])) : 7200;

        $header = array(
            'alg' => 'HS256',
            'typ' => 'JWT',
        );

        $videoGrant = array(
            'roomJoin'       => true,
            'room'           => $room,
            'canPublish'     => !empty($options['canPublish']),
            'canSubscribe'   => array_key_exists('canSubscribe', $options) ? (bool)$options['canSubscribe'] : true,
            'canPublishData' => array_key_exists('canPublishData', $options) ? (bool)$options['canPublishData'] : true,
        );
        if (!empty($options['canPublishSources']) && is_array($options['canPublishSources'])) {
            $videoGrant['canPublishSources'] = array_values($options['canPublishSources']);
        }
        if (!empty($options['roomAdmin'])) {
            $videoGrant['roomAdmin'] = true;
            $videoGrant['roomCreate'] = true;
        }

        $payload = array(
            'iss'   => $apiKey,
            'sub'   => $identity,
            'name'  => trim((string)($options['name'] ?? $identity)),
            'nbf'   => $now - 10,
            'exp'   => $now + $ttl,
            'video' => $videoGrant,
        );

        $h64 = nexedu_livekit_b64url(json_encode($header, JSON_UNESCAPED_SLASHES));
        $p64 = nexedu_livekit_b64url(json_encode($payload, JSON_UNESCAPED_SLASHES));
        $sig = hash_hmac('sha256', $h64 . '.' . $p64, $apiSecret, true);
        return $h64 . '.' . $p64 . '.' . nexedu_livekit_b64url($sig);
    }
}

if (!function_exists('nexedu_livekit_room_service')) {
    /**
     * Calls LiveKit RoomService Twirp API (RemoveParticipant, UpdateParticipant, MutePublishedTrack, ListParticipants).
     */
    function nexedu_livekit_room_service($ci, $method, $roomName, array $body = array())
    {
        $cfg = nexedu_livekit_get_config($ci);
        if (empty($cfg['wsUrl']) || empty($cfg['apiKey']) || empty($cfg['apiSecret'])) {
            return array('ok' => false, 'error' => 'LiveKit not configured');
        }
        $httpBase = preg_replace('/^wss:/i', 'https:', rtrim($cfg['wsUrl'], '/'));
        $httpBase = preg_replace('/^ws:/i', 'http:', $httpBase);
        $url = $httpBase . '/twirp/livekit.RoomService/' . ltrim((string)$method, '/');

        $adminToken = nexedu_livekit_create_token($cfg['apiKey'], $cfg['apiSecret'], array(
            'identity'   => 'lms_server_admin',
            'name'       => 'LMS Admin',
            'room'       => (string)$roomName,
            'roomAdmin'  => true,
            'ttlSeconds' => 120,
        ));

        $payload = array_merge(array('room' => (string)$roomName), $body);
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_HTTPHEADER     => array(
                'Content-Type: application/json',
                'Authorization: Bearer ' . $adminToken,
            ),
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_SLASHES),
        ));
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        $decoded = is_string($resp) ? json_decode($resp, true) : null;
        return array(
            'ok'     => ($code >= 200 && $code < 300),
            'status' => $code,
            'data'   => $decoded,
            'error'  => $err ?: ($decoded['msg'] ?? ''),
        );
    }
}

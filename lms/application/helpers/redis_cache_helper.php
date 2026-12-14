<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Lightweight Redis Cache Helper with graceful fallback.
 * Reads REDIS_HOST / REDIS_PORT / REDIS_PASSWORD from environment.
 * If Redis is not configured or unreachable, all calls safely no-op.
 */

if (!function_exists('nexedu_redis_client')) {
    function nexedu_redis_client()
    {
        static $client = null;
        static $attempted = false;

        if ($attempted) {
            return $client;
        }
        $attempted = true;

        $host = trim((string)(getenv('REDIS_HOST') ?: ''));
        if ($host === '' || !class_exists('Redis')) {
            return null;
        }

        $port = (int)(getenv('REDIS_PORT') ?: 6379);
        $pass = trim((string)(getenv('REDIS_PASSWORD') ?: ''));

        try {
            $r = new Redis();
            if (!$r->connect($host, $port, 1.0)) {
                return null;
            }
            if ($pass !== '' && !$r->auth($pass)) {
                return null;
            }
            $client = $r;
            return $client;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('nexedu_cache_get')) {
    function nexedu_cache_get($key, $default = null)
    {
        $r = nexedu_redis_client();
        if (!$r) {
            return $default;
        }
        try {
            $raw = $r->get((string)$key);
            if ($raw === false) {
                return $default;
            }
            $decoded = json_decode($raw, true);
            return ($decoded !== null || $raw === 'null') ? $decoded : $raw;
        } catch (Throwable $e) {
            return $default;
        }
    }
}

if (!function_exists('nexedu_cache_set')) {
    function nexedu_cache_set($key, $value, $ttl = 120)
    {
        $r = nexedu_redis_client();
        if (!$r) {
            return false;
        }
        try {
            $payload = is_string($value) ? $value : json_encode($value);
            return (bool)$r->setex((string)$key, max(1, (int)$ttl), $payload);
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('nexedu_cache_del')) {
    function nexedu_cache_del($key)
    {
        $r = nexedu_redis_client();
        if (!$r) {
            return false;
        }
        try {
            return (bool)$r->del((string)$key);
        } catch (Throwable $e) {
            return false;
        }
    }
}

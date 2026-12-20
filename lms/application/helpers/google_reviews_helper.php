<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Google Business Profile reviews helper.
 *
 * The cleanest public-API path to Google Business Profile reviews on a
 * shared-hosting LMS is the **Places API → Place Details** endpoint.
 *
 *   https://maps.googleapis.com/maps/api/place/details/json
 *     ?place_id=<id>
 *     &fields=name,rating,user_ratings_total,reviews,url
 *     &reviews_sort=newest
 *     &key=<server-side-key>
 *
 * It returns the up-to-five most recent reviews as exposed by Google. We
 * cache the normalised payload in `general_settings` (key
 * `google_reviews_cache`) so the storefront API hit is one DB row, never an
 * outbound HTTP call.
 *
 * IMPORTANT: Place Details is a **billed** API call. To keep costs strictly
 * predictable we only ever hit Google when the admin manually clicks
 * "Refresh now" in Website Builder. Read-path callers always serve the
 * cached payload as-is (or empty if the admin has never refreshed).
 *
 * Only reviews that include actual text are kept — rating-only reviews are
 * dropped because they look empty on the storefront card.
 *
 * Fields returned to the storefront:
 *   - rating (overall, 0–5)
 *   - total  (user_ratings_total)
 *   - place_url (link to the Google listing)
 *   - reviews: [{author_name, author_url, profile_photo_url, rating, text,
 *               relative_time, time_iso}]
 */

if (!function_exists('google_reviews_cache_read')) {
    function google_reviews_cache_read()
    {
        $CI =& get_instance();
        if (!$CI->db->table_exists('general_settings')) return null;
        $row = $CI->db_model->select_data('velue_text', 'general_settings', array('key_text' => 'google_reviews_cache'), 1);
        if (empty($row)) return null;
        $j = json_decode((string) $row[0]['velue_text'], true);
        return is_array($j) ? $j : null;
    }
}

if (!function_exists('google_reviews_cache_write')) {
    function google_reviews_cache_write(array $payload)
    {
        $CI =& get_instance();
        $payload['cached_at'] = date('Y-m-d H:i:s');
        $val = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $row = $CI->db_model->select_data('id', 'general_settings', array('key_text' => 'google_reviews_cache'), 1);
        if (empty($row)) {
            $CI->db_model->insert_data('general_settings', array(
                'key_text'   => 'google_reviews_cache',
                'velue_text' => $val,
            ));
        } else {
            $CI->db->where('key_text', 'google_reviews_cache')->update('general_settings', array('velue_text' => $val));
        }
    }
}

if (!function_exists('google_reviews_fetch_new_api')) {
    /**
     * Fallback using Google Places API (New): GET https://places.googleapis.com/v1/places/{place_id}
     * Required for Google Cloud projects created after Oct 2026 where Places API (Legacy) is disabled.
     */
    function google_reviews_fetch_new_api($api_key, $place_id, $min_stars = 0)
    {
        $url = 'https://places.googleapis.com/v1/places/' . rawurlencode($place_id);
        $headers = array(
            'X-Goog-Api-Key: ' . $api_key,
            'X-Goog-FieldMask: displayName,rating,userRatingCount,googleMapsUri,reviews',
        );
        $body = google_reviews_http_get($url, $headers);
        if ($body === false) {
            return array('error' => 'Could not reach Google Places API (New).');
        }
        $j = json_decode($body, true);
        if (!is_array($j)) {
            return array('error' => 'Invalid JSON from Google Places API (New).');
        }
        if (isset($j['error']['message'])) {
            return array('error' => 'Google (New): ' . (string) $j['error']['message']);
        }

        $min = (int) $min_stars;
        $reviews = array();
        $all_reviews = array();
        if (!empty($j['reviews']) && is_array($j['reviews'])) {
            foreach ($j['reviews'] as $rv) {
                if (!is_array($rv)) continue;
                $rating = isset($rv['rating']) ? (int) $rv['rating'] : 0;
                $text = '';
                if (isset($rv['originalText']['text'])) {
                    $text = trim((string) $rv['originalText']['text']);
                } elseif (isset($rv['text']['text'])) {
                    $text = trim((string) $rv['text']['text']);
                }
                if ($text === '') continue;
                $attr = isset($rv['authorAttribution']) && is_array($rv['authorAttribution']) ? $rv['authorAttribution'] : array();
                $entry = array(
                    'author_name'       => isset($attr['displayName']) ? (string) $attr['displayName'] : '',
                    'author_url'        => isset($attr['uri']) ? (string) $attr['uri'] : '',
                    'profile_photo_url' => isset($attr['photoUri']) ? (string) $attr['photoUri'] : '',
                    'rating'            => $rating,
                    'text'              => $text,
                    'relative_time'     => isset($rv['relativePublishTimeDescription']) ? (string) $rv['relativePublishTimeDescription'] : '',
                    'time_iso'          => isset($rv['publishTime']) ? (string) $rv['publishTime'] : '',
                );
                $all_reviews[] = $entry;
                if ($min <= 0 || $rating >= $min) {
                    $reviews[] = $entry;
                }
            }
        }
        if (empty($reviews) && !empty($all_reviews)) {
            $reviews = $all_reviews;
        }
        return array(
            'rating'      => isset($j['rating']) ? (float) $j['rating'] : 0.0,
            'total'       => isset($j['userRatingCount']) ? (int) $j['userRatingCount'] : 0,
            'place_url'   => isset($j['googleMapsUri']) ? (string) $j['googleMapsUri'] : '',
            'place_name'  => isset($j['displayName']['text']) ? (string) $j['displayName']['text'] : '',
            'reviews'     => $reviews,
            'raw_count'   => count($all_reviews),
            'shown_count' => count($reviews),
        );
    }
}

if (!function_exists('google_reviews_merge_dedup')) {
    /**
     * Merge review lists without duplicates (keyed by author + text snippet),
     * sort newest-first, and cap at $limit (default 10).
     */
    function google_reviews_merge_dedup(array $lists, $limit = 10)
    {
        $seen = array();
        $merged = array();
        foreach ($lists as $list) {
            if (!is_array($list)) continue;
            foreach ($list as $rv) {
                if (!is_array($rv)) continue;
                $text = isset($rv['text']) ? trim((string) $rv['text']) : '';
                if ($text === '') continue;
                $author = strtolower(trim((string) (isset($rv['author_name']) ? $rv['author_name'] : '')));
                $key = md5($author . '|' . strtolower(substr($text, 0, 80)));
                if (isset($seen[$key])) continue;
                $seen[$key] = true;
                $merged[] = $rv;
            }
        }
        usort($merged, function ($a, $b) {
            $ta = !empty($a['time_iso']) ? @strtotime($a['time_iso']) : 0;
            $tb = !empty($b['time_iso']) ? @strtotime($b['time_iso']) : 0;
            return $tb <=> $ta;
        });
        return array_slice($merged, 0, max(1, (int) $limit));
    }
}

if (!function_exists('google_reviews_get_api_key')) {
    /**
     * Resolve the Google Places API key purely server-side.
     * Priority: GOOGLE_PLACES_API_KEY env -> GOOGLE_API_KEY env -> legacy DB setting.
     * Never sent to the admin UI or public storefront.
     */
    function google_reviews_get_api_key()
    {
        foreach (array('GOOGLE_PLACES_API_KEY', 'GOOGLE_API_KEY') as $envName) {
            $val = getenv($envName);
            if ($val === false || trim((string) $val) === '') {
                if (isset($_ENV[$envName])) $val = $_ENV[$envName];
                elseif (isset($_SERVER[$envName])) $val = $_SERVER[$envName];
            }
            if ($val !== false && trim((string) $val) !== '') {
                return trim((string) $val);
            }
        }
        if (function_exists('wb_get')) {
            return trim((string) wb_get('google_places_api_key', ''));
        }
        return '';
    }
}

if (!function_exists('google_reviews_fetch_remote')) {
    /**
     * Hit the Places API (Legacy newest + most_relevant to gather up to 10 unique reviews,
     * with automatic fallback to Places API (New)).
     */
    function google_reviews_fetch_remote($api_key, $place_id, $min_stars = 0)
    {
        $api_key  = trim((string) $api_key);
        $place_id = trim((string) $place_id);
        if ($api_key === '' || $place_id === '') {
            return array('error' => $api_key === '' ? 'Google Places API key is not configured on the server (set GOOGLE_PLACES_API_KEY).' : 'Missing Google Place ID.');
        }

        // Google caps Places API at 5 reviews per request; fetching both `newest`
        // and `most_relevant` yields up to ~8–10 unique real reviews per refresh.
        $baseUrl = 'https://maps.googleapis.com/maps/api/place/details/json'
                 . '?place_id=' . urlencode($place_id)
                 . '&fields=' . urlencode('name,rating,user_ratings_total,reviews,url')
                 . '&key=' . urlencode($api_key);

        $body = google_reviews_http_get($baseUrl . '&reviews_sort=newest');
        if ($body === false) {
            return google_reviews_fetch_new_api($api_key, $place_id, $min_stars);
        }
        $j = json_decode($body, true);
        if (!is_array($j)) {
            return google_reviews_fetch_new_api($api_key, $place_id, $min_stars);
        }
        $status = isset($j['status']) ? (string) $j['status'] : 'UNKNOWN';
        if ($status !== 'OK') {
            $newRes = google_reviews_fetch_new_api($api_key, $place_id, $min_stars);
            if (!isset($newRes['error'])) {
                return $newRes;
            }
            $msg = isset($j['error_message']) ? (string) $j['error_message'] : $status;
            return array('error' => 'Google: ' . $msg);
        }
        $r = isset($j['result']) && is_array($j['result']) ? $j['result'] : array();

        // Second call with `most_relevant` to collect additional unique reviews beyond the 5 newest.
        $rawList = (!empty($r['reviews']) && is_array($r['reviews'])) ? $r['reviews'] : array();
        $bodyRel = google_reviews_http_get($baseUrl . '&reviews_sort=most_relevant');
        if ($bodyRel !== false) {
            $jRel = json_decode($bodyRel, true);
            if (is_array($jRel) && isset($jRel['status']) && $jRel['status'] === 'OK' && !empty($jRel['result']['reviews']) && is_array($jRel['result']['reviews'])) {
                $rawList = array_merge($rawList, $jRel['result']['reviews']);
            }
        }
        $r['reviews'] = $rawList;

        $min = (int) $min_stars;
        $reviews     = array();
        $all_reviews = array(); // all reviews with text, regardless of star rating

        if (!empty($r['reviews']) && is_array($r['reviews'])) {
            foreach ($r['reviews'] as $rv) {
                if (!is_array($rv)) continue;
                $rating = isset($rv['rating']) ? (int) $rv['rating'] : 0;

                /* Only keep reviews that include written text — rating-only
                 * reviews render as a blank card on the storefront. */
                $text = isset($rv['text']) ? trim((string) $rv['text']) : '';
                if ($text === '') continue;

                $time   = isset($rv['time']) ? (int) $rv['time'] : 0;
                $entry  = array(
                    'author_name'       => isset($rv['author_name']) ? (string) $rv['author_name'] : '',
                    'author_url'        => isset($rv['author_url'])  ? (string) $rv['author_url']  : '',
                    'profile_photo_url' => isset($rv['profile_photo_url']) ? (string) $rv['profile_photo_url'] : '',
                    'rating'            => $rating,
                    'text'              => $text,
                    'relative_time'     => isset($rv['relative_time_description']) ? (string) $rv['relative_time_description'] : '',
                    'time_iso'          => $time > 0 ? date('c', $time) : '',
                );

                $all_reviews[] = $entry;
                if ($min <= 0 || $rating >= $min) {
                    $reviews[] = $entry;
                }
            }
        }

        // Deduplicate & cap at 10 unique reviews (newest first).
        $all_reviews = google_reviews_merge_dedup(array($all_reviews), 10);
        $reviews     = google_reviews_merge_dedup(array($reviews), 10);

        // Fallback: if the star-rating filter removed ALL text reviews, show
        // all text reviews regardless of rating.
        if (empty($reviews) && !empty($all_reviews)) {
            $reviews = $all_reviews;
        }

        return array(
            'rating'      => isset($r['rating']) ? (float) $r['rating'] : 0.0,
            'total'       => isset($r['user_ratings_total']) ? (int) $r['user_ratings_total'] : 0,
            'place_url'   => isset($r['url']) ? (string) $r['url'] : '',
            'place_name'  => isset($r['name']) ? (string) $r['name'] : '',
            'reviews'     => $reviews,
            'raw_count'   => count($all_reviews),   // for admin diagnostics
            'shown_count' => count($reviews),
        );

    }
}

if (!function_exists('google_reviews_http_get')) {
    /**
     * Use cURL when available, otherwise file_get_contents. Always 6 s timeout.
     */
    function google_reviews_http_get($url, array $headers = array())
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            $opts = array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT        => 6,
                CURLOPT_USERAGENT      => 'WhiteLabelLMSStorefront/1.0',
                CURLOPT_SSL_VERIFYPEER => true,
            );
            if (!empty($headers)) {
                $opts[CURLOPT_HTTPHEADER] = $headers;
            }
            curl_setopt_array($ch, $opts);
            $body = curl_exec($ch);
            $err  = curl_errno($ch);
            curl_close($ch);
            if ($err !== 0 || $body === false) return false;
            return $body;
        }
        $headerStr = "User-Agent: WhiteLabelLMSStorefront/1.0\r\n";
        foreach ($headers as $h) {
            $headerStr .= $h . "\r\n";
        }
        $ctx = stream_context_create(array('http' => array('timeout' => 6, 'header' => $headerStr)));
        $body = @file_get_contents($url, false, $ctx);
        return $body === false ? false : $body;
    }
}

if (!function_exists('google_reviews_resolve')) {
    /**
     * Returns the cached payload, or empty if the admin has never refreshed.
     *
     * IMPORTANT: this function does NOT contact Google in the read path
     * (i.e. when `$force === false`). Place Details is a paid call —
     * we only ever hit it when the admin clicks "Refresh now" in the
     * Website Builder, which calls this function with `$force = true`.
     *
     * @param bool $force  When true, bypass the cache and fetch from the
     *                     Places API. Otherwise return cached payload as-is.
     */
    function google_reviews_resolve($force = false)
    {
        $CI =& get_instance();
        $CI->load->helper('website_builder');

        $enabled = (string) wb_get('google_reviews_enabled', '0') === '1';
        $cached  = google_reviews_cache_read();

        // Read path: never call Google. Just return whatever's cached
        // (filtered by the current "enabled" toggle so disabling the
        // feature in the admin hides the block immediately).
        if (!$force) {
            if (!$enabled) {
                return array(
                    'enabled'   => false,
                    'rating'    => 0.0, 'total' => 0, 'reviews' => array(),
                    'place_url' => '', 'place_name' => '',
                );
            }
            if (is_array($cached)) {
                $cached['enabled'] = true;
                return $cached;
            }
            return array(
                'enabled'    => true,
                'rating'     => 0.0, 'total' => 0, 'reviews' => array(),
                'place_url'  => '', 'place_name' => '',
                'never_refreshed' => true,
            );
        }

        // Forced refresh — only happens from the admin "Refresh now" button.
        // We still respect the disabled flag so an admin can't accidentally
        // burn quota by hitting the AJAX endpoint while the toggle is off.
        if (!$enabled) {
            return array(
                'enabled' => false,
                'error'   => 'Google reviews are disabled. Enable the toggle in the Google Reviews tab and save first.',
                'rating'  => 0.0, 'total' => 0, 'reviews' => array(),
                'place_url' => '', 'place_name' => '',
            );
        }

        $featurable_id = trim((string) wb_get('featurable_widget_id', ''));
        $min_stars = (int) wb_get('google_reviews_min_stars', '4');

        if ($featurable_id !== '') {
            $fUrl = 'https://api.featurable.com/v1/widgets/' . rawurlencode($featurable_id);
            $fBody = google_reviews_http_get($fUrl);
            $fJson = $fBody !== false ? json_decode($fBody, true) : null;
            if (is_array($fJson) && (!isset($fJson['success']) || $fJson['success'] !== false) && isset($fJson['reviews'])) {
                $reviews = array();
                $raw_count = 0;
                foreach ((array) $fJson['reviews'] as $r) {
                    if (!is_array($r)) continue;
                    $text = trim((string) (isset($r['comment']) ? $r['comment'] : (isset($r['text']) ? $r['text'] : '')));
                    $stars = isset($r['starRating']) ? (int) $r['starRating'] : (isset($r['rating']) ? (int) $r['rating'] : 5);
                    if ($text === '') continue;
                    $raw_count++;
                    if ($min_stars > 0 && $stars < $min_stars) continue;
                    $rev = isset($r['reviewer']) && is_array($r['reviewer']) ? $r['reviewer'] : array();
                    $reviews[] = array(
                        'author_name'       => (string) (isset($rev['displayName']) ? $rev['displayName'] : 'Student'),
                        'author_url'        => (string) (isset($r['reviewReplyUrl']) ? $r['reviewReplyUrl'] : ''),
                        'profile_photo_url' => (string) (isset($rev['profilePhotoUrl']) ? $rev['profilePhotoUrl'] : ''),
                        'rating'            => $stars,
                        'text'              => $text,
                        'relative_time'     => '',
                        'time_iso'          => (string) (isset($r['createTime']) ? $r['createTime'] : ''),
                    );
                }
                $fresh = array(
                    'rating'     => isset($fJson['averageRating']) ? round((float) $fJson['averageRating'], 1) : 0.0,
                    'total'      => isset($fJson['totalReviewCount']) ? (int) $fJson['totalReviewCount'] : count($reviews),
                    'place_url'  => (string) (isset($fJson['profileUrl']) ? $fJson['profileUrl'] : ''),
                    'place_name' => '',
                    'reviews'    => $reviews,
                    'raw_count'  => $raw_count,
                );
            } else {
                $fresh = array('error' => 'Could not fetch reviews from Featurable widget.');
            }
        } else {
            $fresh = google_reviews_fetch_remote(
                google_reviews_get_api_key(),
                wb_get('google_place_id', ''),
                $min_stars
            );
        }
        if (isset($fresh['error'])) {
            // Serve stale cache on error to keep the home page populated.
            if (is_array($cached)) {
                $cached['enabled'] = true;
                $cached['stale']   = true;
                $cached['error']   = $fresh['error'];
                return $cached;
            }
            return array(
                'enabled' => true, 'error' => $fresh['error'],
                'rating'  => 0.0, 'total' => 0, 'reviews' => array(),
                'place_url' => '', 'place_name' => '',
            );
        }
        // Preserve previously cached unique reviews alongside newly fetched ones, capped at 10.
        if (is_array($cached) && !empty($cached['reviews']) && !empty($fresh['reviews'])) {
            $samePlace = empty($cached['place_name']) || empty($fresh['place_name']) || $cached['place_name'] === $fresh['place_name'];
            if ($samePlace) {
                $combined = google_reviews_merge_dedup(array($fresh['reviews'], $cached['reviews']), 10);
                if ($min_stars > 0) {
                    $filtered = array_values(array_filter($combined, function ($rv) use ($min_stars) {
                        return (int) (isset($rv['rating']) ? $rv['rating'] : 0) >= $min_stars;
                    }));
                    $fresh['reviews'] = !empty($filtered) ? $filtered : $combined;
                } else {
                    $fresh['reviews'] = $combined;
                }
                $fresh['shown_count'] = count($fresh['reviews']);
            }
        } elseif (!empty($fresh['reviews'])) {
            $fresh['reviews'] = array_slice($fresh['reviews'], 0, 10);
            $fresh['shown_count'] = count($fresh['reviews']);
        }
        google_reviews_cache_write($fresh);
        $fresh['enabled']   = true;
        $fresh['cached_at'] = date('Y-m-d H:i:s');
        return $fresh;
    }
}

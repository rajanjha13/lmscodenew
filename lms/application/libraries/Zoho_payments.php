<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Zoho Payments — Hosted Checkout integration.
 *
 * Implements the official "Hosted Payment Page" flow exactly as documented at:
 *   • https://www.zoho.com/in/payments/api/v1/payment-session/
 *   • https://www.zoho.com/in/payments/developerdocs/web-integration/hosted-payment-page/
 *   • https://www.zoho.com/in/payments/api/v1/oauth/
 *
 * Steps the storefront performs at checkout:
 *
 *   1. Refresh OAuth access token (Step 4 of the OAuth doc).
 *      POST https://accounts.zoho.in/oauth/v2/token
 *      params: refresh_token, client_id, client_secret, grant_type=refresh_token
 *      Required scope on the original code: ZohoPay.payments.CREATE,ZohoPay.payments.READ
 *
 *   2. Create a Payment Session (Step 2 of the hosted-page doc).
 *      POST https://payments.zoho.in/api/v1/paymentsessions?account_id={id}
 *      Authorization: Zoho-oauthtoken <access_token>
 *      Body MUST include `description` AND `configurations.hosted_page_parameters`
 *      with `success_url`, `failure_url`, `description` (required by Zoho).
 *
 *   3. Redirect customer to:
 *      https://payments.zoho.in/hostedpages/<access_key>
 *
 *   4. After payment Zoho redirects back to success_url with these params:
 *        payments_session_id, payment_session_status, payment_id,
 *        payment_status, amount, mandate_id, udf1..udf5, signature
 *      We verify `signature` (HMAC-SHA256 of the dot-joined fields) using the
 *      signing key configured under Settings → Developer Space.
 *
 *   5. Webhooks POST with header `X-Zoho-Webhook-Signature` like
 *      `t=<unix_ms>,v=<hex>` per
 *      https://www.zoho.com/in/payments/developerdocs/webhooks/verification/
 *      — HMAC-SHA256( signing_key, t + '.' + raw_body ) must equal v.
 *
 * Settings keys (general_settings):
 *   zoho_client_id              OAuth client id (Self Client)
 *   zoho_client_secret          OAuth client secret
 *   zoho_refresh_token          Long-lived refresh token (offline scope)
 *   zoho_account_id             Zoho Payments merchant id (account_id query param)
 *   zoho_api_domain             https://payments.zoho.in (or .com / .eu)
 *   zoho_accounts_domain        https://accounts.zoho.in
 *   zoho_signing_key            (Optional) Signing key from Developer Space.
 *                               Used to verify return-URL signatures.
 *   zoho_payments_webhook_secret  Webhook signing secret.
 *   storefront_public_url / wb_storefront_public_url  Used to build success / failure callbacks.
 *
 * Cached access tokens live in:
 *   zoho_access_token
 *   zoho_access_token_expires_at
 */
class Zoho_payments
{
    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->database();
        $this->CI->load->model('db_model');
        $this->CI->load->helper(array('storefront', 'storefront_v2'));
    }

    // -------------------------------------------------------- public API

    /**
     * Create a hosted-checkout session for an order.
     *
     * @param array $order  orders row (must include id, order_no, total,
     *                      currency, email, name, phone)
     * @param array $extra  Optional metadata propagated as Zoho `meta_data`
     *                      (max 5 entries, key ≤ 20 chars, value ≤ 500 chars).
     * @return array        ['session_id' => '...', 'redirect_url' => '...',
     *                       'access_key' => '...', 'raw' => $resp]
     * @throws Exception    on any failure (caller should fail the API)
     */
    /**
     * @param array  $order         orders row.
     * @param array  $extra         meta_data extras.
     * @param string $return_origin Optional. The exact origin of the buyer
     *                              (e.g. https://demo.nexedu.org). When
     *                              supplied it overrides `storefront_public_url`
     *                              for building success_url / failure_url so
     *                              multi-tenant installs return the buyer to
     *                              the same domain they paid from.
     */
    public function widget_config()
    {
        $api_key    = trim((string) storefront_gs($this->CI, 'zoho_api_key', ''));
        $account_id = trim((string) storefront_gs($this->CI, 'zoho_account_id', ''));
        if ($api_key === '' || $account_id === '') {
            return null;
        }
        $host = strtolower(trim((string) storefront_gs($this->CI, 'zoho_payments_host', 'https://payments.zoho.in')));
        $domain = 'IN';
        if (strpos($host, '.zoho.eu') !== false) {
            $domain = 'EU';
        } elseif (strpos($host, '.zoho.com') !== false) {
            $domain = 'US';
        }
        return array(
            'api_key'    => $api_key,
            'account_id' => $account_id,
            'domain'     => $domain,
        );
    }

    public function create_session($order, $extra = array(), $return_origin = '')
    {
        $return_origin = trim((string) $return_origin);
        if ($return_origin !== '' && !preg_match('~^https?://[^/]+$~i', $return_origin)) {
            // Defensive — never trust an arbitrary string. If it doesn't look
            // like an origin, ignore it and fall back to the configured
            // public URL.
            $return_origin = '';
        }
        $public = $return_origin !== ''
            ? $return_origin
            : (string) storefront_resolved_public_url($this->CI, rtrim(base_url(), '/'));
        $public  = rtrim($public, '/');
        $order_no = (string) ($order['order_no'] ?? '');
        $amount   = (float)  ($order['total']    ?? 0);
        $currency = (string) ($order['currency'] ?? 'INR');
        $name     = (string) ($order['name']     ?? '');
        $email    = (string) ($order['email']    ?? '');
        $phone    = (string) ($order['phone']    ?? '');

        if ($order_no === '' || $amount <= 0) {
            throw new Exception('Cannot create payment session — missing order_no or amount.');
        }

        // Zoho enforces:
        //   - amount: numeric (decimal allowed)
        //   - currency: 3-letter ISO
        //   - description: required (top-level AND inside hosted_page_parameters)
        //   - max_retry_count: 1 by default for hosted pages (allow up to 3
        //     so a network blip doesn't burn the session immediately)
        //   - hosted_page_parameters.success_url / failure_url: HTTPS URIs
        //   - meta_data: max 5 items, no PII
        $description = 'Order ' . $order_no;

        $meta = array();
        $meta[] = array('key' => 'order_no',   'value' => $order_no);
        $meta[] = array('key' => 'order_id',   'value' => (string) (int) ($order['id'] ?? 0));
        if (!empty($order['student_id'])) {
            $meta[] = array('key' => 'student_id', 'value' => (string) (int) $order['student_id']);
        }
        // Merge admin-supplied extras while honouring Zoho's 5-item ceiling.
        foreach ((array) $extra as $k => $v) {
            if (count($meta) >= 5) break;
            $meta[] = array(
                'key'   => substr((string) $k, 0, 20),
                'value' => substr((string) $v, 0, 500),
            );
        }

        // Optional phone country code (stripped from leading '+91' style prefixes).
        $hp_phone = preg_replace('/\D+/', '', (string) $phone);

        $payload = array(
            'amount'           => number_format((float) $amount, 2, '.', ''),
            'currency'         => strtoupper($currency),
            'description'      => $description,
            'invoice_number'   => substr($order_no, 0, 50),
            'reference_number' => substr($order_no, 0, 50),
            'max_retry_count'  => 3,
            'meta_data'        => $meta,
            'configurations'   => array(
                'hosted_page_parameters' => array(
                    'success_url' => $public . '/return?o=' . urlencode($order_no),
                    'failure_url' => $public . '/cancel?o=' . urlencode($order_no),
                    'description' => $description,
                    'name'        => $name !== ''  ? substr($name,  0, 100) : null,
                    'email'       => ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) ? $email : null,
                    'phone'       => $hp_phone !== '' ? $hp_phone : null,
                    'phone_country_code' => 'IN',
                    // udf1 mirrors order_no so the return URL signature can be
                    // recomputed even if Zoho re-orders other params.
                    'udf1'        => $order_no,
                ),
            ),
        );

        // Strip nulls — Zoho rejects empty `email`/`phone` strings.
        $payload['configurations']['hosted_page_parameters'] = array_filter(
            $payload['configurations']['hosted_page_parameters'],
            function ($v) { return $v !== null && $v !== ''; }
        );

        $resp = $this->call('POST', '/paymentsessions', $payload);

        // Zoho responses come in two shapes; handle both.
        //   { "code": 0, "message": "success", "payments_session": { ... } }
        //   { "payments_session": { ... } }                          (older)
        $session = isset($resp['payments_session']) ? $resp['payments_session']
                  : (isset($resp['payment_session']) ? $resp['payment_session'] : null);
        if (!is_array($session) || empty($session['payments_session_id']) || empty($session['access_key'])) {
            throw new Exception('Zoho did not return a valid payment session: ' . json_encode($resp));
        }

        $session_id = (string) $session['payments_session_id'];
        $access_key = (string) $session['access_key'];
        $hosted_root = $this->hosted_pages_root();
        $redirect = rtrim($hosted_root, '/') . '/' . rawurlencode($access_key);

        return array(
            'session_id'   => $session_id,
            'access_key'   => $access_key,
            'redirect_url' => $redirect,
            'raw'          => $resp,
        );
    }

    /**
     * Retrieve a payment session (used as a fallback when webhook + return
     * URL both fail to deliver the final status).
     *
     * GET /api/v1/paymentsessions/{id}?account_id=...
     */
    public function retrieve_session($session_id)
    {
        $session_id = (string) $session_id;
        if ($session_id === '') {
            throw new Exception('retrieve_session: empty session id.');
        }
        return $this->call('GET', '/paymentsessions/' . rawurlencode($session_id));
    }

    /**
     * Verify the signature attached to a hosted-page return URL.
     *
     * Per Zoho doc:
     *   message = payments_session_id . payment_session_status . payment_id .
     *             payment_status . amount . mandate_id . udf1 . udf2 . udf3 .
     *             udf4 . udf5
     *   (joined with '.', empty string for absent fields, but the dots stay)
     *   signature = HMAC-SHA256(message, signing_key)
     *
     * @param array $params $_GET-style associative array from the return URL.
     * @return bool         true when signature matches (or no key configured
     *                      and the caller passed `allow_missing_key=true`).
     */
    public function verify_return_signature(array $params, $allow_missing_key = false)
    {
        $key = (string) storefront_gs($this->CI, 'zoho_signing_key', '');
        $sig = (string) ($params['signature'] ?? '');
        if ($key === '') {
            return $allow_missing_key && $sig === '';
        }
        if ($sig === '') return false;

        $msg = implode('.', array(
            (string) ($params['payments_session_id']     ?? ''),
            (string) ($params['payment_session_status']  ?? ''),
            (string) ($params['payment_id']              ?? ''),
            (string) ($params['payment_status']          ?? ''),
            (string) ($params['amount']                  ?? ''),
            (string) ($params['mandate_id']              ?? ''),
            (string) ($params['udf1']                    ?? ''),
            (string) ($params['udf2']                    ?? ''),
            (string) ($params['udf3']                    ?? ''),
            (string) ($params['udf4']                    ?? ''),
            (string) ($params['udf5']                    ?? ''),
        ));
        $expected = hash_hmac('sha256', $msg, $key);
        return hash_equals($expected, strtolower($sig));
    }

    /**
     * Verify a webhook signature.
     *
     * Zoho Payments (current API) sends:
     *   X-Zoho-Webhook-Signature: t=<ms>,v=<hex>
     * and expects HMAC-SHA256( webhook_signing_key, t + '.' + raw_body ) === v
     * (see official verification doc). Older integrations sometimes sent a bare
     * hex digest of the raw body only — we still accept that if t/v are absent.
     */
    public function verify_webhook($raw_body, $headers)
    {
        $secret = trim((string) storefront_gs($this->CI, 'zoho_payments_webhook_secret', ''));
        if ($secret === '') {
            return false;
        }
        $sigHeader = '';
        foreach ((array) $headers as $k => $v) {
            if (strcasecmp($k, 'X-Zoho-Webhook-Signature') === 0) {
                $sigHeader = trim((string) $v);
                break;
            }
        }
        if ($sigHeader === '') {
            return false;
        }
        $raw = (string) $raw_body;
        // Preferred: t=...,v=... (Zoho Payments webhooks)
        if (preg_match('/\bt=(\d+)/', $sigHeader, $mT) && preg_match('/\bv=([a-f0-9]+)/i', $sigHeader, $mV)) {
            $t = $mT[1];
            $v = strtolower($mV[1]);
            $payload = $t . '.' . $raw;
            $expected = hash_hmac('sha256', $payload, $secret);
            return hash_equals(strtolower($expected), $v);
        }
        // Legacy fallback: header is a single hex HMAC of raw body only
        if (preg_match('/^[a-f0-9]+$/i', $sigHeader)) {
            $expected = hash_hmac('sha256', $raw, $secret);
            return hash_equals(strtolower($expected), strtolower($sigHeader));
        }
        return false;
    }

    /**
     * Best-effort lookup of the access token (refreshes if missing/expired).
     * Public so admin diagnostics can reuse it.
     */
    public function ensure_access_token()
    {
        $tok = (string) storefront_gs($this->CI, 'zoho_access_token', '');
        $exp = (int)    storefront_gs($this->CI, 'zoho_access_token_expires_at', '0');
        if ($tok !== '' && $exp > (time() + 60)) {
            return $tok;
        }
        return $this->refresh_token();
    }

    // -------------------------------------------------------- internals

    private function refresh_token()
    {
        $refresh   = (string) storefront_gs($this->CI, 'zoho_refresh_token', '');
        $client_id = (string) storefront_gs($this->CI, 'zoho_client_id',     '');
        $secret    = (string) storefront_gs($this->CI, 'zoho_client_secret', '');
        $accounts  = rtrim((string) storefront_gs($this->CI, 'zoho_accounts_domain', 'https://accounts.zoho.in'), '/');
        if ($refresh === '' || $client_id === '' || $secret === '') {
            throw new Exception('Zoho OAuth credentials are not configured. Set Client ID, Client Secret and Refresh Token in Admin → Zoho Payments.');
        }
        $url = $accounts . '/oauth/v2/token';
        $body = http_build_query(array(
            'refresh_token' => $refresh,
            'client_id'     => $client_id,
            'client_secret' => $secret,
            'grant_type'    => 'refresh_token',
        ));
        $resp = $this->http($url, 'POST', $body, array('Content-Type: application/x-www-form-urlencoded'));
        if (!isset($resp['access_token'])) {
            $detail = isset($resp['error']) ? (string) $resp['error'] : json_encode($resp);
            throw new Exception('Zoho refresh-token call failed: ' . $detail);
        }
        $access     = (string) $resp['access_token'];
        $expires_in = isset($resp['expires_in']) ? (int) $resp['expires_in'] : 3600;
        $this->set_general('zoho_access_token', $access);
        $this->set_general('zoho_access_token_expires_at', (string) (time() + $expires_in));
        return $access;
    }

    private function call($method, $path, $payload = null)
    {
        $token      = $this->ensure_access_token();
        $api_domain = rtrim((string) storefront_gs($this->CI, 'zoho_api_domain', 'https://payments.zoho.in'), '/');
        $account_id = (string) storefront_gs($this->CI, 'zoho_account_id', '');
        if ($account_id === '') {
            throw new Exception('Zoho Payments account ID is not configured. Set it in Admin → Zoho Payments.');
        }
        $url = $api_domain . '/api/v1' . $path;
        $url .= (strpos($url, '?') === false ? '?' : '&') . 'account_id=' . urlencode($account_id);

        $headers = array(
            'Authorization: Zoho-oauthtoken ' . $token,
            'Content-Type: application/json',
            'Accept: application/json',
        );
        $body = $payload === null ? null : json_encode($payload, JSON_UNESCAPED_SLASHES);
        $resp = $this->http($url, $method, $body, $headers);

        // If access token was rejected (e.g. revoked elsewhere), refresh once
        // and retry — fresh token covers transient cache mismatches without
        // making the buyer click "Pay" again.
        if (isset($resp['code']) && (int) $resp['code'] === 57 /* invalid_token */) {
            $this->refresh_token();
            $headers[0] = 'Authorization: Zoho-oauthtoken ' . $this->ensure_access_token();
            $resp = $this->http($url, $method, $body, $headers);
        }

        // Zoho wraps success as { code: 0, message: "success", ... }.
        // Anything non-zero is an error.
        if (isset($resp['code']) && (int) $resp['code'] !== 0) {
            $msg = isset($resp['message']) ? (string) $resp['message'] : 'unknown';
            throw new Exception('Zoho API error (code ' . (int) $resp['code'] . '): ' . $msg);
        }
        return $resp;
    }

    private function http($url, $method, $body, $headers)
    {
        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL            => $url,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER     => $headers,
        ));
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $raw  = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($raw === false) {
            throw new Exception('Zoho HTTP error: ' . $err);
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new Exception('Zoho returned non-JSON (HTTP ' . $code . '): ' . substr((string) $raw, 0, 200));
        }
        if ($code >= 400) {
            $msg = isset($decoded['message']) ? (string) $decoded['message']
                 : (isset($decoded['error']) ? (string) $decoded['error'] : 'unknown');
            throw new Exception('Zoho API error (HTTP ' . $code . '): ' . $msg);
        }
        return $decoded;
    }

    /**
     * Hosted pages live at the same root domain as the API but on /hostedpages/
     *   API:    https://payments.zoho.in/api/v1/...
     *   Hosted: https://payments.zoho.in/hostedpages/<access_key>
     */
    private function hosted_pages_root()
    {
        $api = rtrim((string) storefront_gs($this->CI, 'zoho_api_domain', 'https://payments.zoho.in'), '/');
        return $api . '/hostedpages';
    }

    private function set_general($key, $value)
    {
        $row = $this->CI->db_model->select_data('id', 'general_settings', array('key_text' => $key), 1);
        if (empty($row)) {
            $this->CI->db_model->insert_data('general_settings', array('key_text' => $key, 'velue_text' => (string) $value));
        } else {
            $this->CI->db_model->update_data_limit('general_settings', array('velue_text' => (string) $value), array('id' => (int) $row[0]['id']), 1);
        }
    }
}

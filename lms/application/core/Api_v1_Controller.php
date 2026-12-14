<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Base controller for /api/v1/* endpoints.
 *
 * - CORS for the public Next.js site at https://www.nexedu.org
 * - JSON request body parsing
 * - Uniform JSON error envelopes
 * - Optional bearer-token auth via api_auth_helper
 *
 * Concrete controllers in application/controllers/api/v1/*.php must:
 *   require_once APPPATH . 'core/Api_v1_Controller.php';
 *   class Foo extends Api_v1_Controller { ... }
 */
class Api_v1_Controller extends CI_Controller
{
    /** @var array|null Parsed JSON body (lazy). */
    protected $jsonBody = null;

    /** @var array|null Resolved (token,student) when require_auth() succeeds. */
    protected $authCtx = null;

    /** @var array<string,bool> Origins allowed to hit /api/v1/*. */
    protected $allowedOrigins = array();

    /** @var string[] Regex patterns derived from the configured storefront/extra origins. */
    protected $allowedOriginPatterns = array();

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->model('db_model');
        $this->load->helper(array('url', 'storefront', 'storefront_v2', 'api_auth', 'website_builder'));

        // CORS first, BEFORE any DB/schema work — so even if the schema heal or a
        // downstream query fails, the browser still sees the Access-Control-Allow-Origin
        // header and surfaces a real error message instead of "Failed to fetch".
        $this->allowedOrigins = $this->resolve_allowed_origins();
        $this->cors_set_response_headers();
        $this->cors_handle_preflight();

        // Schema changes belong to explicit deployment migrations, never ordinary requests.
        // Emergency auto-heal is opt-in for a short supervised maintenance window.
        if (defined("STOREFRONT_V2_SCHEMA_AUTOHEAL") && STOREFRONT_V2_SCHEMA_AUTOHEAL) {
            try {
                storefront_v2_ensure_schema($this);
            } catch (Throwable $e) {
                log_message("error", "storefront_v2_ensure_schema failed: " . $e->getMessage());
            }
        }
    }

    // ---------------------------------------------------------------- CORS

    /**
     * Build the CORS allowlist for THIS install — without any hardcoded brand
     * domain, so the same codebase ships safely to any white-label customer.
     *
     * Sources, in order:
     *   1. The admin-configured storefront URL (Website Builder → Storefront →
     *      Public site URL). Apex + www variants + every subdomain are auto-allowed.
     *   2. The LMS's own host (so admin-side fetch() calls always work).
     *   3. `general_settings.api_extra_origins` (CSV) for stage/preview hosts.
     *      Each entry can be an exact origin (`https://foo.example.com`),
     *      a bare host (`foo.example.com` → both schemes auto-added), or a
     *      wildcard form (`*.example.com` → matches every subdomain).
     *   4. Standard local-dev origins (localhost & 127.0.0.1 on common ports).
     */
    protected function resolve_allowed_origins()
    {
        $defaults = array();
        $patterns = array();

        // --- 1) The configured storefront URL ---------------------------------
        // Website Builder (`wb_storefront_public_url`) + legacy `storefront_public_url`.
        $storefront = storefront_resolved_public_url($this, '');
        $this->_register_origin_source($storefront, $defaults, $patterns);

        // --- 2) The LMS's own host (admin AJAX, server-to-server callbacks) ---
        $self_origin = $this->_self_origin();
        if ($self_origin !== '') {
            $defaults[$self_origin] = true;
            $this->_register_origin_source($self_origin, $defaults, $patterns);
        }

        // --- 3) Admin-managed extra origins (CSV) -----------------------------
        // Same precedence: Website Builder first, then legacy plain key.
        $extra = '';
        if (function_exists('wb_get')) {
            $extra = trim((string) wb_get('api_extra_origins', ''));
        }
        if ($extra === '') {
            $extra = trim((string) storefront_gs($this, 'api_extra_origins', ''));
        }
        if ($extra !== '') {
            foreach (preg_split('~[\s,;]+~', $extra) as $entry) {
                $entry = trim((string) $entry);
                if ($entry === '') continue;
                $this->_register_origin_source($entry, $defaults, $patterns);
            }
        }

        // --- 4) Local development hosts (always safe — only the dev box can
        //         reach them anyway, since "localhost" is loopback only). -----
        foreach (array('localhost', '127.0.0.1') as $h) {
            foreach (array('', ':3000', ':3001', ':4173', ':5173', ':8080', ':8000') as $p) {
                $defaults['http://'  . $h . $p] = true;
                $defaults['https://' . $h . $p] = true;
            }
        }

        $this->allowedOriginPatterns = $patterns;
        return $defaults;
    }

    /**
     * Parse one configured origin entry and register both an exact match in
     * $defaults and a subdomain-wildcard pattern in $patterns.
     *
     * Accepted entry forms:
     *   - https://www.example.com
     *   - example.com                       (both schemes added)
     *   - *.example.com                     (wildcard subdomain)
     *   - https://*.staging.example.com     (wildcard with explicit scheme)
     */
    protected function _register_origin_source($entry, array &$defaults, array &$patterns)
    {
        $entry = trim((string) $entry);
        if ($entry === '') return;

        // Strip trailing slash / path — origins must be just scheme://host[:port].
        $entry = preg_replace('~/.*$~', '', $entry);
        if ($entry === null || $entry === '') return;

        $hasScheme = (bool) preg_match('~^https?://~i', $entry);
        $isWild    = (strpos($entry, '*') !== false);

        if ($isWild) {
            // Build a regex from the wildcard form.
            $tmp = $hasScheme ? $entry : ('https?://' . $entry);
            // Escape everything, then turn \* into a subdomain-safe wildcard.
            $rx  = preg_quote($tmp, '~');
            $rx  = str_replace('\*', '[a-z0-9-]+', $rx);
            $patterns[] = '~^' . $rx . '$~i';
            return;
        }

        $host = $hasScheme ? preg_replace('~^https?://~i', '', $entry) : $entry;
        $host = preg_replace('~/.*$~', '', $host);
        if ($host === '' || $host === null) return;

        if ($hasScheme) {
            $defaults[$entry] = true;
        } else {
            // No scheme given → register both for safety.
            $defaults['https://' . $host] = true;
            $defaults['http://'  . $host] = true;
        }

        // Derive the registrable domain from the host and allow:
        //   - the apex      (example.com)
        //   - www variant   (www.example.com)
        //   - any subdomain (any.depth.example.com) via regex
        $apex = $this->_registrable_domain($host);
        if ($apex !== '' && $apex !== 'localhost') {
            $defaults['https://' . $apex] = true;
            $defaults['http://'  . $apex] = true;
            $defaults['https://www.' . $apex] = true;
            $defaults['http://www.'  . $apex] = true;
            $patterns[] = '~^https?://([a-z0-9-]+(\.[a-z0-9-]+)*\.)?' . preg_quote($apex, '~') . '(:\d+)?$~i';
        }
    }

    /**
     * Cheap "registrable domain" extractor: takes the last two labels.
     * Good enough for the .com/.in/.org/.net domains the LMS ships into.
     * For more exotic TLDs the admin can add a wildcard via api_extra_origins.
     */
    protected function _registrable_domain($host)
    {
        $host = strtolower(trim((string) $host));
        // Strip the port if present.
        $host = preg_replace('~:\d+$~', '', $host);
        if ($host === '' || $host === 'localhost' || filter_var($host, FILTER_VALIDATE_IP)) return $host;
        $parts = explode('.', $host);
        $n = count($parts);
        if ($n <= 2) return $host;
        return $parts[$n - 2] . '.' . $parts[$n - 1];
    }

    /** Return the request's own scheme://host[:port] so the admin can hit /api/v1/* too. */
    protected function _self_origin()
    {
        $scheme = 'http';
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') $scheme = 'https';
        elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) $scheme = strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']);
        $host = !empty($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : '';
        return $host !== '' ? $scheme . '://' . $host : '';
    }

    protected function cors_set_response_headers()
    {
        // Read Origin from $_SERVER first, falling back to apache_request_headers()
        // because some Hostinger / hCDN paths strip HTTP_* before reaching CGI.
        $origin = '';
        if (!empty($_SERVER['HTTP_ORIGIN'])) {
            $origin = trim((string) $_SERVER['HTTP_ORIGIN']);
        } elseif (function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            if (is_array($headers)) {
                foreach ($headers as $k => $v) {
                    if (strcasecmp($k, 'origin') === 0) { $origin = trim((string) $v); break; }
                }
            }
        } elseif (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                foreach ($headers as $k => $v) {
                    if (strcasecmp($k, 'origin') === 0) { $origin = trim((string) $v); break; }
                }
            }
        }

        // Always advertise that responses depend on the Origin header — even
        // when no match — so caches don't poison cross-origin clients.
        header('Vary: Origin');

        $allow = false;
        if ($origin !== '') {
            // 1) Exact match against the allowlist (storefront URL, LMS host,
            //    api_extra_origins entries, local-dev origins).
            if (isset($this->allowedOrigins[$origin])) {
                $allow = true;
            }
            // 2) Wildcard / subdomain patterns derived from the configured
            //    storefront URL and any api_extra_origins entries. This is
            //    what lets stage/preview/demo subdomains work without an
            //    admin re-edit when the apex is already registered.
            if (!$allow && !empty($this->allowedOriginPatterns)) {
                foreach ($this->allowedOriginPatterns as $rx) {
                    if (preg_match($rx, $origin)) { $allow = true; break; }
                }
            }
            // 3) Local-dev hosts on any port — always safe (loopback only).
            if (!$allow && preg_match('~^https?://(localhost|127\.0\.0\.1)(:\d+)?$~i', $origin)) {
                $allow = true;
            }
        }

        if ($allow) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Access-Control-Allow-Credentials: true');
        } else {
            // No Origin header (server-to-server, curl, app webview…) — serve
            // the wildcard so non-browser callers still work. Browsers ignore
            // the wildcard when credentials are needed, which is the desired
            // failure mode for a disallowed origin.
            header('Access-Control-Allow-Origin: *');
        }

        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Requested-With, X-Idempotency-Key, X-Client-Version, Accept, Origin');
        header('Access-Control-Expose-Headers: Content-Length, Content-Type');
        header('Access-Control-Max-Age: 86400');
    }

    protected function cors_handle_preflight()
    {
        if (isset($_SERVER['REQUEST_METHOD']) && strtoupper($_SERVER['REQUEST_METHOD']) === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }

    // ---------------------------------------------------------------- JSON I/O

    protected function json_input()
    {
        if ($this->jsonBody !== null) {
            return $this->jsonBody;
        }
        $raw = file_get_contents('php://input');
        if ($raw === false || $raw === '') {
            $this->jsonBody = array();
            return $this->jsonBody;
        }
        $arr = json_decode($raw, true);
        $this->jsonBody = is_array($arr) ? $arr : array();
        return $this->jsonBody;
    }

    /**
     * Pull a value from JSON body or x-www-form-urlencoded POST.
     */
    protected function input_param($key, $default = null)
    {
        $j = $this->json_input();
        if (array_key_exists($key, $j)) {
            return $j[$key];
        }
        $v = $this->input->post($key);
        return $v !== null ? $v : $default;
    }

    protected function query_param($key, $default = null)
    {
        $v = $this->input->get($key);
        return $v !== null ? $v : $default;
    }

    /**
     * Send a uniform success envelope.
     *
     * @param array|object $data
     * @param int          $status
     * @param array        $extra Top-level keys to merge (e.g. {meta:{...}})
     */
    protected function ok($data = array(), $status = 200, $extra = array())
    {
        $payload = array_merge(
            array('ok' => true, 'data' => $data),
            is_array($extra) ? $extra : array()
        );
        $this->emit_json($payload, $status);
    }

    /**
     * Send a uniform error envelope.
     *
     * @param string $code   short machine code, e.g. 'unauthorized'
     * @param string $msg    human-readable message
     * @param int    $status HTTP status
     * @param array  $extra  optional details merged at top level
     */
    protected function fail($code, $msg, $status = 400, $extra = array())
    {
        $payload = array_merge(
            array(
                'ok'    => false,
                'error' => array('code' => (string) $code, 'message' => (string) $msg),
            ),
            is_array($extra) ? $extra : array()
        );
        $this->emit_json($payload, $status);
    }

    private function emit_json($payload, $status = 200)
    {
        if (!headers_sent()) {
            http_response_code((int) $status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    // ---------------------------------------------------------------- Auth

    /**
     * Returns auth context if a valid bearer token is present, else null.
     * Does NOT terminate the request.
     */
    protected function optional_auth()
    {
        if ($this->authCtx !== null) {
            return $this->authCtx;
        }
        $tok = api_v1_extract_bearer();
        if ($tok === '') {
            return null;
        }
        $ctx = api_v1_token_lookup($this, $tok);
        if (!empty($ctx)) {
            $this->authCtx = $ctx;
        }
        return $this->authCtx;
    }

    /**
     * Requires a valid bearer; fails the request with 401 otherwise.
     */
    protected function require_auth()
    {
        $ctx = $this->optional_auth();
        if (!$ctx) {
            $this->fail('unauthorized', 'Sign in to continue.', 401);
        }
        return $ctx;
    }

    /**
     * Convenience: returns student row if signed in, else null.
     */
    protected function current_student()
    {
        $ctx = $this->optional_auth();
        return $ctx ? $ctx['student'] : null;
    }

    // ---------------------------------------------------------------- Helpers

    protected function client_ip()
    {
        $candidates = array('HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR');
        foreach ($candidates as $k) {
            if (!empty($_SERVER[$k])) {
                $v = trim(explode(',', $_SERVER[$k])[0]);
                if ($v !== '') {
                    return substr($v, 0, 45);
                }
            }
        }
        return '';
    }

    protected function user_agent_short()
    {
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
        return substr($ua, 0, 250);
    }

    /**
     * Validate and normalise pagination input.
     * @return array{page:int, per_page:int, offset:int}
     */
    protected function pagination($default_per_page = 20, $max_per_page = 100)
    {
        $page = (int) $this->query_param('page', 1);
        if ($page < 1) {
            $page = 1;
        }
        $perPage = (int) $this->query_param('per_page', $default_per_page);
        if ($perPage < 1) {
            $perPage = $default_per_page;
        }
        if ($perPage > $max_per_page) {
            $perPage = $max_per_page;
        }
        return array(
            'page' => $page,
            'per_page' => $perPage,
            'offset' => ($page - 1) * $perPage,
        );
    }
}

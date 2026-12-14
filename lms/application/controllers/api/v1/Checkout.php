<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/Api_v1_Controller.php';

/**
 * POST /api/v1/checkout/create — recompute, persist a pending order and
 * start payment via Zoho Pay (hosted page) or Razorpay (Order API + client Checkout).
 *
 * Request body:
 *   {
 *     "lines": [...],
 *     "coupon_code": "...",
 *     "shipping": { "address_line1", ..., "pincode", ... }   // when cart needs home delivery
 *   }
 *
 * Response (Zoho): { gateway:'zoho', order_no, redirect_url, session_id, total, currency, view_token, ... }
 * Response (Razorpay): { gateway:'razorpay', key_id, razorpay_order_id, amount, amount_paise, currency, order_no, order_id, view_token }
 *
 * Quote payloads from `Order_model::quote_cart` include `needs_shipping_address` when home book delivery applies.
 *
 * Buyer identity always comes from the signed-in student (Bearer token).
 */
class Checkout extends Api_v1_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Order_model');
        $this->load->helper(array('storefront', 'storefront_v2'));
        storefront_v2_ensure_schema($this);
    }

    /**
     * POST /api/v1/checkout/quote — preview totals and validate a coupon
     * without persisting anything. Used by the cart UI.
     */
    public function quote()
    {
        $body = $this->json_input();
        if (!is_array($body)) {
            $this->fail('bad_input', 'Invalid JSON body.', 422);
        }
        $auth = $this->optional_auth();
        $student_id = $auth ? (int) $auth['student']['id'] : 0;
        $quote = $this->Order_model->quote_cart(array(
            'lines'         => isset($body['lines']) && is_array($body['lines']) ? $body['lines'] : array(),
            'coupon_code'   => isset($body['coupon_code']) ? (string) $body['coupon_code'] : '',
            'student_id'    => $student_id,
            'delivery_mode' => isset($body['delivery_mode']) ? (string) $body['delivery_mode'] : '',
        ));
        $this->ok($quote);
    }

    public function create()
    {
        $body = $this->json_input();
        if (!is_array($body)) {
            $this->fail('bad_input', 'Invalid JSON body.', 422);
        }

        $auth = $this->require_auth();
        $student_id = (int) $auth['student']['id'];
        $stu = $auth['student'];

        $name  = trim((string) ($stu['name'] ?? ''));
        $email = trim((string) ($stu['email'] ?? ''));
        $phone = trim((string) ($stu['contact_no'] ?? ''));

        if ($name === '' || $email === '' || $phone === '') {
            $this->fail('incomplete_profile', 'Your account is missing name, email or phone. Update your profile in the LMS, then try checkout again.', 422);
        }

        $quote = $this->Order_model->quote_cart(array(
            'lines'         => isset($body['lines']) && is_array($body['lines']) ? $body['lines'] : array(),
            'coupon_code'   => isset($body['coupon_code']) ? (string) $body['coupon_code'] : '',
            'student_id'    => $student_id,
            'delivery_mode' => isset($body['delivery_mode']) ? (string) $body['delivery_mode'] : '',
        ));
        if (!empty($quote['coupon_input']) && $quote['coupon_status'] !== 'applied') {
            $this->fail('coupon_invalid', $quote['coupon_message'] ?: 'Coupon could not be applied.', 422, array(
                'coupon_status' => $quote['coupon_status'],
            ));
        }
        if (empty($quote['lines'])) {
            $this->fail('empty_cart', 'Your cart is empty.', 422);
        }
        if ($quote['total'] <= 0) {
            $this->fail('zero_total', 'Cart total is zero — please review your selections.', 422);
        }

        $shipping_in = isset($body['shipping']) && is_array($body['shipping']) ? $body['shipping'] : array();
        if ($quote['delivery_mode'] === 'home_delivery') {
            $required = array('address_line1', 'city', 'state', 'pincode');
            $missing  = array();
            foreach ($required as $f) {
                if (!isset($shipping_in[$f]) || trim((string) $shipping_in[$f]) === '') {
                    $missing[] = $f;
                }
            }
            if (!empty($missing)) {
                $this->fail('missing_address',
                    'Please provide a complete delivery address (' . implode(', ', $missing) . ').',
                    422,
                    array('missing' => $missing)
                );
            }
        }

        $order = $this->Order_model->create_pending(
            $quote,
            array(
                'student_id' => $student_id,
                'name'       => $name,
                'email'      => $email,
                'phone'      => $phone,
                'client_ip'  => $this->client_ip(),
                'user_agent' => $this->user_agent_short(),
            ),
            $shipping_in
        );
        if (!$order) {
            $this->fail('order_failed', 'Could not create your order. Please retry.', 500);
        }

        $row = $this->Order_model->find_by_order_no($order['order_no']);
        if (empty($row)) {
            $this->fail('order_failed', 'Order was created but could not be reloaded.', 500);
        }

        $gw = isset($row['gateway']) ? strtolower((string) $row['gateway']) : 'razorpay';
        if ($gw !== 'zoho') {
            $gw = 'razorpay';
        }

        $base_out = array(
            'order_no'   => $order['order_no'],
            'order_id'   => (int) $order['order_id'],
            'total'      => (float) $quote['total'],
            'currency'   => (string) $quote['currency'],
            'view_token' => isset($order['view_token']) ? (string) $order['view_token'] : null,
        );

        if ($gw === 'razorpay') {
            try {
                $rp = storefront_razorpay_create_order(
                    $this,
                    (float) $row['total'],
                    (string) $row['currency'],
                    'ord_' . $row['order_no']
                );
                $this->Order_model->attach_razorpay_order((int) $row['id'], (string) $rp['id']);
                $key_id = method_exists($this->common, 'general_settings')
                    ? (string) $this->common->general_settings('razorpay_key_id')
                    : '';
                if ($key_id === '') {
                    throw new Exception('Razorpay key id is not configured.');
                }
                $this->ok(array_merge($base_out, array(
                    'gateway'            => 'razorpay',
                    'key_id'             => $key_id,
                    'razorpay_order_id'  => (string) $rp['id'],
                    'amount'             => (float) $row['total'],
                    'amount_paise'       => (int) $rp['amount_paise'],
                )));
            } catch (Exception $e) {
                log_message('error', 'Checkout::create Razorpay order failed: ' . $e->getMessage());
                $this->fail('gateway_error', 'Could not start payment. ' . $e->getMessage(), 502, array(
                    'order_no'    => $order['order_no'],
                    'dev_message' => (string) $e->getMessage(),
                ));
            }
            return;
        }

        $this->load->library('Zoho_payments');
        try {
            $return_origin = $this->_resolve_return_origin(
                isset($body['return_origin']) ? (string) $body['return_origin'] : ''
            );
            $session = $this->zoho_payments->create_session($row, array(), $return_origin);
            $this->db->query("UPDATE `orders` SET `gateway_session_id` = " . $this->db->escape($session['session_id']) . " WHERE `id` = " . (int) $order['order_id']);
            $this->ok(array_merge($base_out, array(
                'gateway'      => 'zoho',
                'session_id'   => $session['session_id'],
                'redirect_url' => $session['redirect_url'],
                'zoho_widget'  => $this->zoho_payments->widget_config(),
            )));
        } catch (Exception $e) {
            $real = (string) $e->getMessage();
            log_message('error', 'Checkout::create Zoho session failed: ' . $real);
            $hint = 'Could not start payment. ' . $real;
            if (stripos($real, 'OAuth credentials are not configured') !== false
                || stripos($real, 'invalid_client') !== false
                || stripos($real, 'invalid_code') !== false) {
                $hint = 'Payments are not fully set up yet. Please contact support — the Zoho Payments credentials are missing or incorrect.';
            } elseif (stripos($real, 'invalid grant') !== false || stripos($real, 'expired') !== false) {
                $hint = 'The payment gateway connection has expired. Please contact support to reconnect Zoho Payments.';
            } elseif (stripos($real, 'HTTP 401') !== false || stripos($real, 'HTTP 403') !== false) {
                $hint = 'Payment gateway rejected our credentials. Please contact support to reconnect Zoho Payments.';
            } elseif (stripos($real, 'curl') !== false || stripos($real, 'HTTP error') !== false) {
                $hint = 'Could not reach the payment gateway. Please retry in a moment.';
            }
            $this->fail('gateway_error', $hint, 502, array(
                'order_no'    => $order['order_no'],
                'dev_message' => $real,
            ));
        }
    }

    /** POST /api/v1/soft-copy-checkout/create — creates one protected PDF order. */
    public function soft_copy_create()
    {
        $body = $this->json_input();
        if (!is_array($body)) $this->fail('bad_input', 'Invalid JSON body.', 422);
        $this->load->helper('website_builder');
        if (wb_storefront_mode() !== 'commerce') $this->fail('disabled', 'Soft Copy Selling is not enabled.', 403);
        $auth = $this->require_auth(); $stu = $auth['student'];
        $name = trim((string) ($stu['name'] ?? '')); $email = trim((string) ($stu['email'] ?? '')); $phone = trim((string) ($stu['contact_no'] ?? ''));
        if ($name === '' || $email === '' || $phone === '') $this->fail('incomplete_profile', 'Update your name, email and phone before checkout.', 422);
        $pending = $this->Order_model->create_soft_copy_pending((int) ($body['product_id'] ?? 0), array('student_id' => (int) $stu['id'], 'name' => $name, 'email' => $email, 'phone' => $phone, 'client_ip' => $this->client_ip(), 'user_agent' => $this->user_agent_short()));
        if (!$pending) $this->fail('product_unavailable', 'This PDF is unavailable or could not be ordered.', 422);
        $order = $this->Order_model->find_by_order_no($pending['order_no']);
        $out = array('order_no' => $pending['order_no'], 'order_id' => (int) $pending['order_id'], 'total' => (float) $order['total'], 'currency' => (string) $order['currency'], 'view_token' => $pending['view_token']);
        if ($pending['gateway'] === 'razorpay') {
            try { $rp = storefront_razorpay_create_order($this, (float) $order['total'], (string) $order['currency'], 'ord_' . $order['order_no']); $this->Order_model->attach_razorpay_order((int) $order['id'], (string) $rp['id']); $key = (string) $this->common->general_settings('razorpay_key_id'); if ($key === '') throw new Exception('Razorpay is not configured.'); $this->ok(array_merge($out, array('gateway' => 'razorpay', 'key_id' => $key, 'razorpay_order_id' => (string) $rp['id'], 'amount_paise' => (int) $rp['amount_paise']))); }
            catch (Exception $e) { $this->fail('gateway_error', 'Could not start payment.', 502); }
            return;
        }
        $this->load->library('Zoho_payments');
        try { $session = $this->zoho_payments->create_session($order, array(), $this->_resolve_return_origin((string) ($body['return_origin'] ?? ''))); $this->db->where('id', (int) $order['id'])->update('orders', array('gateway_session_id' => $session['session_id'])); $this->ok(array_merge($out, array('gateway' => 'zoho', 'session_id' => $session['session_id'], 'redirect_url' => $session['redirect_url'], 'zoho_widget' => $this->zoho_payments->widget_config()))); }
        catch (Exception $e) { $this->fail('gateway_error', 'Could not start payment.', 502); }
    }

    /**
     * POST /api/v1/checkout/retry
     */
    public function retry()
    {
        $body = $this->json_input();
        if (!is_array($body)) {
            $this->fail('bad_input', 'Invalid JSON body.', 422);
        }

        $order_no = trim((string) ($body['order_no'] ?? ''));
        $token    = trim((string) ($body['view_token'] ?? ''));
        if ($order_no === '') {
            $this->fail('missing_order', 'order_no is required.', 422);
        }

        $order = $this->Order_model->find_by_order_no($order_no);
        if (empty($order)) {
            $this->fail('not_found', 'Order not found.', 404);
        }

        $auth = $this->optional_auth();
        $authorised =
            ($auth && (int) $order['student_id'] === (int) $auth['student']['id'])
            || ($token !== '' && !empty($order['view_token']) && hash_equals((string) $order['view_token'], $token));
        if (!$authorised) {
            $this->fail('forbidden', 'You cannot retry this order.', 403);
        }

        if ((string) $order['status'] === 'paid') {
            $this->fail('already_paid', 'This order is already paid.', 409);
        }
        if ((string) $order['status'] === 'refunded') {
            $this->fail('refunded', 'This order has been refunded — please start a new checkout.', 409);
        }

        $gw = isset($order['gateway']) ? strtolower((string) $order['gateway']) : 'razorpay';
        if ($gw !== 'zoho') {
            $gw = 'razorpay';
        }

        $base_out = array(
            'order_no'   => (string) $order['order_no'],
            'total'      => (float) $order['total'],
            'currency'   => (string) $order['currency'],
            'view_token' => isset($order['view_token']) ? (string) $order['view_token'] : null,
        );

        if ($gw === 'razorpay') {
            try {
                $rp = storefront_razorpay_create_order(
                    $this,
                    (float) $order['total'],
                    (string) $order['currency'],
                    'ord_' . $order['order_no'] . '_r'
                );
                $this->Order_model->attach_razorpay_order((int) $order['id'], (string) $rp['id']);
                $key_id = method_exists($this->common, 'general_settings')
                    ? (string) $this->common->general_settings('razorpay_key_id')
                    : '';
                if ($key_id === '') {
                    throw new Exception('Razorpay key id is not configured.');
                }
                $this->ok(array_merge($base_out, array(
                    'gateway'            => 'razorpay',
                    'key_id'             => $key_id,
                    'razorpay_order_id'  => (string) $rp['id'],
                    'amount'             => (float) $order['total'],
                    'amount_paise'       => (int) $rp['amount_paise'],
                )));
            } catch (Exception $e) {
                log_message('error', 'Checkout::retry Razorpay order failed: ' . $e->getMessage());
                $this->fail('gateway_error',
                    'Could not start payment. ' . $e->getMessage(), 502,
                    array('order_no' => (string) $order['order_no'])
                );
            }
            return;
        }

        $this->load->library('Zoho_payments');
        try {
            $return_origin = $this->_resolve_return_origin(
                isset($body['return_origin']) ? (string) $body['return_origin'] : ''
            );
            $session = $this->zoho_payments->create_session($order, array(), $return_origin);
            $this->Order_model->attach_new_session((int) $order['id'], (string) $session['session_id']);
            $this->ok(array_merge($base_out, array(
                'gateway'      => 'zoho',
                'session_id'   => (string) $session['session_id'],
                'redirect_url' => (string) $session['redirect_url'],
                'zoho_widget'  => $this->zoho_payments->widget_config(),
            )));
        } catch (Exception $e) {
            log_message('error', 'Checkout::retry Zoho session failed: ' . $e->getMessage());
            $this->fail('gateway_error',
                'Could not start payment. ' . $e->getMessage(), 502,
                array('order_no' => (string) $order['order_no'])
            );
        }
    }

    /**
     * POST /api/v1/checkout/razorpay-verify
     *
     * Body: order_no, view_token (optional if Bearer matches owner), razorpay_order_id,
     *       razorpay_payment_id, razorpay_signature
     */
    public function razorpay_verify()
    {
        $body = $this->json_input();
        if (!is_array($body)) {
            $this->fail('bad_input', 'Invalid JSON body.', 422);
        }

        $order_no           = trim((string) ($body['order_no'] ?? ''));
        $view_token         = trim((string) ($body['view_token'] ?? ''));
        $razorpay_order_id  = trim((string) ($body['razorpay_order_id'] ?? ''));
        $razorpay_payment_id = trim((string) ($body['razorpay_payment_id'] ?? ''));
        $razorpay_signature  = trim((string) ($body['razorpay_signature'] ?? ''));

        if ($order_no === '' || $razorpay_order_id === '' || $razorpay_payment_id === '' || $razorpay_signature === '') {
            $this->fail('missing_fields', 'order_no, razorpay_order_id, razorpay_payment_id and razorpay_signature are required.', 422);
        }

        $order = $this->Order_model->find_by_order_no($order_no);
        if (empty($order)) {
            $this->fail('not_found', 'Order not found.', 404);
        }

        $auth = $this->optional_auth();
        $authorised =
            ($auth && (int) $order['student_id'] === (int) $auth['student']['id'])
            || ($view_token !== '' && !empty($order['view_token']) && hash_equals((string) $order['view_token'], $view_token));
        if (!$authorised) {
            $this->fail('forbidden', 'You cannot confirm this order.', 403);
        }

        if ((string) ($order['gateway'] ?? '') !== 'razorpay') {
            $this->fail('wrong_gateway', 'This order does not use Razorpay.', 409);
        }
        $stored_rp = isset($order['razorpay_order_id']) ? (string) $order['razorpay_order_id'] : '';
        if ($stored_rp === '' || !hash_equals($stored_rp, $razorpay_order_id)) {
            $this->fail('order_mismatch', 'Razorpay order id does not match this checkout.', 409);
        }

        $secret = method_exists($this->common, 'general_settings')
            ? (string) $this->common->general_settings('razorpay_secret_key')
            : '';
        if ($secret === '') {
            $this->fail('server_misconfigured', 'Razorpay is not configured on the server.', 500);
        }
        $expected = hash_hmac('sha256', $razorpay_order_id . '|' . $razorpay_payment_id, $secret);
        if (!hash_equals($expected, $razorpay_signature)) {
            $this->fail('invalid_signature', 'Payment signature verification failed.', 400);
        }

        $flipped = $this->Order_model->mark_paid((int) $order['id'], array(
            'gateway'    => 'razorpay',
            'payment_id' => $razorpay_payment_id,
            'amount'     => (float) $order['total'],
            'currency'   => (string) ($order['currency'] ?? 'INR'),
            'session_id' => null,
            'event'      => 'razorpay_checkout',
        ));

        if ($flipped) {
            $this->Order_model->apply_post_payment((int) $order['id']);
            $order = $this->Order_model->find_by_order_no($order_no) ?: $order;
            $this->load->library('Storefront_notifications');
            $this->storefront_notifications->notify_order_paid($order);
            $this->storefront_notifications->fire_meta_capi_purchase(
                $order,
                $razorpay_payment_id,
                (float) $order['total'],
                (string) ($order['currency'] ?? 'INR')
            );
        } else {
            $order = $this->Order_model->find_by_order_no($order_no) ?: $order;
        }

        $this->ok(array(
            'order_no' => (string) $order['order_no'],
            'status'   => (string) ($order['status'] ?? 'pending'),
            'view_token' => isset($order['view_token']) ? (string) $order['view_token'] : null,
        ));
    }

    private function _resolve_return_origin($body_origin)
    {
        $candidates = array();
        if ($body_origin !== '') {
            $candidates[] = $body_origin;
        }
        if (!empty($_SERVER['HTTP_ORIGIN'])) {
            $candidates[] = (string) $_SERVER['HTTP_ORIGIN'];
        }
        if (!empty($_SERVER['HTTP_REFERER'])) {
            $u = parse_url((string) $_SERVER['HTTP_REFERER']);
            if (!empty($u['scheme']) && !empty($u['host'])) {
                $candidates[] = strtolower($u['scheme']) . '://' . strtolower($u['host'])
                              . (isset($u['port']) ? ':' . (int) $u['port'] : '');
            }
        }

        foreach ($candidates as $c) {
            // Parse the origin structurally. Stripping at the first slash also
            // strips the // after "https:", silently discarding valid hosts.
            $parts = parse_url(trim((string) $c));
            if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])
                || !in_array(strtolower($parts['scheme']), array('http', 'https'), true)
                || isset($parts['user']) || isset($parts['pass']) || isset($parts['query'])
                || isset($parts['fragment']) || (isset($parts['path']) && $parts['path'] !== '' && $parts['path'] !== '/')) {
                continue;
            }
            $origin = strtolower($parts['scheme']) . '://' . strtolower($parts['host'])
                    . (isset($parts['port']) ? ':' . (int) $parts['port'] : '');
            if ($this->_origin_is_allowed($origin)) {
                return $origin;
            }
        }
        return '';
    }

    private function _origin_is_allowed($origin)
    {
        if (isset($this->allowedOrigins[$origin])) {
            return true;
        }
        if (!empty($this->allowedOriginPatterns)) {
            foreach ($this->allowedOriginPatterns as $rx) {
                if (preg_match($rx, $origin)) {
                    return true;
                }
            }
        }
        if (preg_match('~^https?://(localhost|127\.0\.0\.1)(:\d+)?$~i', $origin)) {
            return true;
        }
        return false;
    }
}

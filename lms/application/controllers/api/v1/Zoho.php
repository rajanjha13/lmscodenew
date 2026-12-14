<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/Api_v1_Controller.php';

/**
 * /api/v1/zoho/webhook — receives Zoho Payments hosted-checkout callbacks.
 *
 * Workflow:
 *   1. Read the raw POST body (HMAC verifies that exact payload).
 *   2. Verify HMAC; reject 401 on mismatch.
 *   3. Extract a stable `event_id` (Zoho `payments.id` or webhook id).
 *   4. INSERT into `webhook_events` (UNIQUE on provider+event_id) — duplicate
 *      keys are treated as "already processed" and return 200 immediately.
 *   5. For payment_session.* + payment.success events:
 *        - locate the order by reference_number (= order_no),
 *        - mark paid via Order_model::mark_paid,
 *        - apply enrollment / add-ons via Order_model::apply_post_payment,
 *        - send confirmation email + optional OneSignal push.
 *   6. Always 200 on a verified+stored event so Zoho stops retrying.
 */
class Zoho extends Api_v1_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Order_model');
        $this->load->library('Zoho_payments');
    }

    /**
     * GET /api/v1/zoho/confirm?o={order_no}&payments_session_id=...&signature=...
     *
     * Safety net used by the storefront `/return` page. Zoho redirects buyers
     * back to our success_url with the parameters described at
     * https://www.zoho.com/in/payments/developerdocs/web-integration/hosted-payment-page/#5-verify-signature
     *
     * We:
     *   1. Verify the HMAC-SHA256 signature with the configured signing key.
     *   2. If `payment_session_status=succeeded`, mark the order paid and run
     *      post-payment fulfilment immediately — no need to wait for webhooks.
     *   3. Always reply with the latest order status so the UI can render it.
     *
     * Idempotency: `Order_model::mark_paid` no-ops on already-paid orders.
     */
    public function confirm()
    {
        $params = array_merge($_GET, $_POST);
        $order_no = (string) ($params['o'] ?? $params['udf1'] ?? $params['reference_number'] ?? '');
        if ($order_no === '') $this->fail('missing_order', 'Order reference is missing.', 400);

        $order = $this->Order_model->find_by_order_no($order_no);
        if (empty($order)) $this->fail('not_found', 'Order not found.', 404);

        $signature_ok = false;
        $has_sig = isset($params['signature']) && $params['signature'] !== '';
        if ($has_sig) {
            try {
                $signature_ok = $this->zoho_payments->verify_return_signature($params, true);
            } catch (Throwable $e) {
                log_message('error', 'Zoho return-signature verify failed: ' . $e->getMessage());
            }
        }

        // What status did Zoho hint at via the redirect?
        $status_param = strtolower((string) ($params['payment_session_status']
                                          ?? $params['payment_status']
                                          ?? ''));

        // Three independent confirmations are accepted:
        //   A. Signature verified AND status=succeeded — trust the redirect.
        //   B. Server-to-server check via /paymentsessions/{id} returns
        //      `succeeded`. Used when no signing key is configured (so step A
        //      can't run) or when signature verification failed.
        //   C. Webhook-driven update (no-op here — it runs out-of-band).
        $session_id = (string) ($params['payments_session_id'] ?? $params['payment_session_id'] ?? '');
        $api_status = '';
        $api_payment_id = '';
        $api_amount = 0.0;

        $needs_api_check = (string) ($order['status'] ?? '') !== 'paid'
            && (!$signature_ok || $status_param !== 'succeeded');
        if ($needs_api_check && ($session_id !== '' || !empty($order['gateway_session_id']))) {
            $sid = $session_id !== '' ? $session_id : (string) $order['gateway_session_id'];
            try {
                $resp = $this->zoho_payments->retrieve_session($sid);
                $sess = isset($resp['payments_session']) ? $resp['payments_session']
                       : (isset($resp['payment_session']) ? $resp['payment_session'] : null);
                if (is_array($sess)) {
                    $api_status = strtolower((string) ($sess['status']
                                  ?? $sess['payment_session_status']
                                  ?? ''));
                    $payments = isset($sess['payments']) && is_array($sess['payments']) ? $sess['payments'] : array();
                    foreach ($payments as $p) {
                        $ps = strtolower((string) ($p['status'] ?? ''));
                        if (in_array($ps, array('succeeded', 'success', 'captured', 'completed'), true)) {
                            $api_status = 'succeeded';
                            $api_payment_id = (string) ($p['payment_id'] ?? $p['id'] ?? '');
                            $api_amount = (float) ($p['amount'] ?? 0);
                            break;
                        }
                    }
                }
            } catch (Throwable $e) {
                log_message('error', 'Zoho confirm: retrieve_session failed: ' . $e->getMessage());
            }
        }

        $confirmed_succeeded = (
            ($signature_ok && $status_param === 'succeeded')
            || $api_status === 'succeeded'
        );

        if ($confirmed_succeeded && (string) ($order['status'] ?? '') !== 'paid') {
            try {
                $flipped = $this->Order_model->mark_paid((int) $order['id'], array(
                    'gateway'    => 'zoho',
                    'payment_id' => (string) ($params['payment_id'] ?? $api_payment_id),
                    'amount'     => (float)  ($params['amount']     ?? ($api_amount > 0 ? $api_amount : $order['total'])),
                    'currency'   => (string) ($order['currency']    ?? 'INR'),
                    'session_id' => $session_id !== '' ? $session_id : (string) ($order['gateway_session_id'] ?? ''),
                    'event'      => 'return_url',
                ));
                // The webhook and return URL may race. Only the winner of the
                // atomic paid transition sends a receipt or applies fulfilment.
                if ($flipped) {
                    $this->Order_model->apply_post_payment((int) $order['id']);
                    $order = $this->Order_model->find_by_order_no($order_no);
                    $this->load->library('Storefront_notifications');
                    $this->storefront_notifications->notify_order_paid($order);
                } else {
                    $order = $this->Order_model->find_by_order_no($order_no) ?: $order;
                }
            } catch (Throwable $e) {
                log_message('error', 'Zoho confirm: post-payment apply failed: ' . $e->getMessage());
            }
        } elseif ((string) ($order['status'] ?? '') !== 'paid'
                  && (in_array($status_param, array('failed','cancelled','expired'), true)
                      || in_array($api_status,    array('failed','cancelled','expired'), true))) {
            // Mark explicit failures so the order stops looking "pending"
            // forever in the admin grid.
            $this->db->where('id', (int) $order['id'])->where('status <>', 'paid')->update('orders', array(
                'status' => $status_param === 'cancelled' || $api_status === 'cancelled' ? 'cancelled' : 'failed',
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            $order = $this->Order_model->find_by_order_no($order_no);
        }

        $this->ok(array(
            'order_no'        => (string) $order['order_no'],
            'status'          => (string) ($order['status'] ?? 'pending'),
            'signature_valid' => $signature_ok,
            'has_signature'   => $has_sig,
            'api_status'      => $api_status,
            'payment_session_status' => $status_param,
            // Frontend re-uses this token to fetch the full order detail
            // without requiring the buyer to sign in (see Orders::show).
            'view_token'      => isset($order['view_token']) ? (string) $order['view_token'] : null,
        ));
    }

    public function webhook()
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'POST') !== 'POST') {
            $this->fail('method_not_allowed', 'POST only.', 405);
        }
        $raw = file_get_contents('php://input');
        $headers = $this->collect_headers();

        if (!$this->zoho_payments->verify_webhook($raw, $headers)) {
            log_message('error', 'Zoho webhook signature mismatch.');
            $this->fail('invalid_signature', 'Webhook signature mismatch.', 401);
        }
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            $this->fail('bad_payload', 'Could not decode payload.', 400);
        }

        $event_type = (string) ($payload['event_type'] ?? $payload['type'] ?? 'unknown');
        // Zoho's current webhook schema uses event_object; data is kept for
        // earlier payloads already accepted by this LMS.
        $event_id   = (string) ($payload['event_id']
                              ?? $payload['event_object']['payment']['payment_id']
                              ?? $payload['event_object']['payment']['id']
                              ?? $payload['event_object']['payment_session']['id']
                              ?? $payload['data']['payment']['payment_id']
                              ?? $payload['data']['payment_session']['id']
                              ?? '');
        if ($event_id === '') {
            $event_id = sha1($raw);
        }

        if (!$this->db->table_exists('webhook_events')) {
            // Schema heal already ran in __construct via Api_v1_Controller.
            $this->fail('schema_missing', 'webhook_events table missing.', 500);
        }

        // INSERT-IGNORE for idempotency. If duplicate, skip work but return 200.
        $existing = $this->db_model->select_data('id,processed', 'webhook_events',
            array('provider' => 'zoho', 'event_id' => $event_id), 1);
        if (!empty($existing)) {
            $this->ok(array('duplicate' => true, 'event_id' => $event_id));
        }
        $row_id = $this->db_model->insert_data('webhook_events', array(
            'provider'     => 'zoho',
            'event_id'     => $event_id,
            'signature'    => substr((string) ($headers['X-Zoho-Webhook-Signature'] ?? ''), 0, 250),
            'headers_json' => json_encode($headers),
            'payload_json' => $raw,
            'verified'     => 1,
            'processed'    => 0,
            'received_at'  => date('Y-m-d H:i:s'),
        ));

        try {
            $this->dispatch_event($event_type, $payload);
            $this->db_model->update_data_limit('webhook_events',
                array('processed' => 1, 'processed_at' => date('Y-m-d H:i:s')),
                array('id' => (int) $row_id), 1);
        } catch (Throwable $e) {
            log_message('error', 'Zoho webhook processing failed: ' . $e->getMessage());
            $this->db_model->update_data_limit('webhook_events',
                array('error' => substr($e->getMessage(), 0, 1000)),
                array('id' => (int) $row_id), 1);
            // We still 200 so Zoho doesn't hammer us — admins can replay from the table.
        }

        $this->ok(array('event_id' => $event_id, 'event_type' => $event_type));
    }

    // --------------------------------------------------------------- internals

    private function dispatch_event($event_type, $payload)
    {
        // Zoho commonly sends one of:
        //   payment.success, payment.captured, payment_session.completed
        // and corresponding failure events.
        $is_success = preg_match('/(success|captured|completed)$/i', $event_type) === 1;
        $is_failure = preg_match('/(failed|cancelled|expired)$/i', $event_type) === 1;

        // Current Zoho payloads put payment details in event_object. Older
        // deliveries used data. Normalize both before resolving the order.
        $event_object = is_array($payload['event_object'] ?? null)
            ? $payload['event_object']
            : (is_array($payload['data'] ?? null) ? $payload['data'] : array());
        $payment = is_array($event_object['payment'] ?? null) ? $event_object['payment'] : array();
        $payment_session = is_array($event_object['payment_session'] ?? null) ? $event_object['payment_session'] : array();

        $ref = (string) ($payment['reference_number']
                       ?? $payment_session['reference_number']
                       ?? $event_object['reference_number']
                       ?? $payload['reference_number']
                       ?? '');
        $session_id = (string) ($payment['payments_session_id']
                              ?? $payment['payment_session_id']
                              ?? $payment_session['id']
                              ?? $event_object['payments_session_id']
                              ?? '');
        $order = $ref !== '' ? $this->Order_model->find_by_order_no($ref) : null;
        // Hosted Checkout always gives us a provider session identifier. It is
        // server-created and stored on the order, so it is a safe fallback when
        // Zoho omits reference_number in a webhook delivery.
        if (empty($order) && $session_id !== '') {
            $rows = $this->db_model->select_data('*', 'orders', array('gateway_session_id' => $session_id), 1);
            $order = !empty($rows) ? $rows[0] : null;
        }
        if (empty($order)) {
            log_message('error', 'Zoho webhook could not resolve order for event ' . $event_type
                . ' (reference=' . ($ref !== '' ? $ref : 'none')
                . ', session=' . ($session_id !== '' ? $session_id : 'none') . ')');
            return;
        }
        if (empty($order)) {
            log_message('error', 'Zoho webhook: order not found for reference ' . $ref);
            return;
        }

        if ($is_success) {
            $payment_id = (string) ($payment['payment_id']
                                  ?? $payment['id']
                                  ?? $payment_session['id']
                                  ?? '');
            $amount     = (float) ($payment['amount']
                                ?? $event_object['amount']
                                ?? $order['total']);
            $currency   = (string) ($payment['currency']
                                  ?? $event_object['currency']
                                  ?? $order['currency']
                                  ?? 'INR');
            // Only run notify + analytics when WE flipped the order to paid
            // here. mark_paid() now returns false on a no-op so we don't
            // double-send the confirmation email when the return URL has
            // already settled the order.
            $flipped = $this->Order_model->mark_paid((int) $order['id'], array(
                'gateway'    => 'zoho',
                'payment_id' => $payment_id,
                'amount'     => $amount,
                'currency'   => $currency,
                'session_id' => $session_id,
                'event'      => $event_type,
            ));
            if ($flipped) {
                $this->Order_model->apply_post_payment((int) $order['id']);
                $order = $this->Order_model->find_by_order_no((string) $order['order_no']) ?: $order;
                $this->load->library('Storefront_notifications');
                $this->storefront_notifications->notify_order_paid($order);
                $this->storefront_notifications->fire_meta_capi_purchase($order, $payment_id, $amount, $currency);
            }
        } elseif ($is_failure) {
            // A delayed failure event must never undo a verified paid order.
            $this->db->where('id', (int) $order['id'])->where('status <>', 'paid')->update('orders', array(
                'status' => preg_match('/cancelled/i', $event_type) ? 'cancelled' : 'failed',
                'gateway_payment_id' => (string) ($payment['payment_id'] ?? $payment['id'] ?? ''),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    private function collect_headers()
    {
        if (function_exists('apache_request_headers')) {
            $h = apache_request_headers();
            if (is_array($h)) return $h;
        }
        $headers = array();
        foreach ($_SERVER as $k => $v) {
            if (strpos($k, 'HTTP_') === 0) {
                $name = str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($k, 5)))));
                $headers[$name] = (string) $v;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) $headers['Content-Type'] = (string) $_SERVER['CONTENT_TYPE'];
        return $headers;
    }
}

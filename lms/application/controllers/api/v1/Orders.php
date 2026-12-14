<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/Api_v1_Controller.php';

/**
 * /api/v1/orders, /api/v1/orders/{order_no}, /api/v1/orders/track
 *
 * - GET /orders       — paginated list for the signed-in student
 * - GET /orders/{no}  — full detail (auth-only or order-no + matching email)
 * - GET /orders/track — guest tracker (order_no + email)
 */
class Orders extends Api_v1_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Order_model');
        $this->load->model('Soft_copy_model');
    }

    public function index()
    {
        $auth = $this->require_auth();
        $student_id = (int) $auth['student']['id'];
        $p = $this->pagination(20, 50);

        if (!$this->db->table_exists('orders')) {
            $this->ok(array('items' => array(), 'meta' => array('page' => 1, 'per_page' => 0, 'total' => 0)));
        }

        $rows = $this->db->query("
            SELECT o.id, o.order_no, o.status, o.total, o.delivery_mode, o.created_at,
                   (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS items_count
            FROM `orders` o
            WHERE o.student_id = " . $student_id . "
            ORDER BY o.id DESC
            LIMIT " . (int) $p['offset'] . ", " . (int) $p['per_page'] . "
        ")->result_array();

        $items = array();
        foreach ($rows as $r) {
            $items[] = array(
                'order_no'      => (string) $r['order_no'],
                'status'        => (string) $r['status'],
                'amount'        => (float) $r['total'],
                'delivery_mode' => (string) $r['delivery_mode'],
                'created_at'    => date('d M Y, H:i', strtotime((string) $r['created_at'])),
                'items_count'   => (int) $r['items_count'],
            );
        }
        $this->ok(array('items' => $items));
    }

    public function show($order_no = null)
    {
        $auth = $this->optional_auth();
        $order = $this->Order_model->find_by_order_no((string) $order_no);
        if (empty($order)) {
            $this->fail('not_found', 'Order not found.', 404);
        }

        // Authorisation: in priority order:
        //   1. Signed-in student who owns the order.
        //   2. Anyone presenting the per-order `view_token` returned by
        //      /checkout/create — used by guest buyers on /return so they can
        //      see "Order paid" without an LMS account.
        $token = trim((string) $this->query_param('t', $this->query_param('view_token', '')));
        $is_owner = $auth && (int) $order['student_id'] === (int) $auth['student']['id'];
        $token_ok = $token !== '' && !empty($order['view_token'])
                    && hash_equals((string) $order['view_token'], $token);

        if (!$is_owner && !$token_ok) {
            if (!$auth) {
                $this->fail('unauthorized', 'Sign in to view this order.', 401);
            }
            $this->fail('forbidden', 'You do not have access to this order.', 403);
        }
        $this->ok($this->shape_detail($order, !$is_owner));
    }

    public function track()
    {
        $no    = trim((string) $this->query_param('order_no', ''));
        $email = trim((string) $this->query_param('email', ''));
        if ($no === '' || $email === '') {
            $this->fail('missing_fields', 'Provide both order_no and email.', 422);
        }
        $order = $this->Order_model->find_by_order_no($no);
        if (empty($order) || strcasecmp((string) $order['email'], $email) !== 0) {
            $this->fail('not_found', 'No matching order. Double-check your details.', 404);
        }
        $this->ok($this->shape_detail($order, true));
    }

    private function shape_detail($order, $guest = false)
    {
        $items = $this->Order_model->items_for($order['id']);
        $addons = $this->Order_model->addons_for($order['id']);
        $shipping = $this->Order_model->shipping_for($order['id']);

        $by_item = array();
        foreach ((array) $addons as $a) {
            $by_item[(int) $a['order_item_id']][] = array(
                'type'  => (string) $a['type'],
                'label' => (string) $a['label'],
                'qty'   => (int) $a['qty'],
                'total' => (float) $a['total'],
            );
        }
        $shaped_items = array();
        foreach ((array) $items as $it) {
            $sel = $it['selections_json'] ? json_decode($it['selections_json'], true) : null;
            $is_soft_copy = isset($it['item_type']) && (string) $it['item_type'] === 'soft_copy';
            $item = array(
                'type'       => $is_soft_copy ? 'soft_copy' : 'course',
                'name'       => (string) ($is_soft_copy ? ($it['course_name'] ?: 'Soft copy') : $it['course_name']),
                'qty'        => (int) $it['qty'],
                'price'      => (float) $it['line_total'],
                'unit_price' => (float) $it['unit_price'],
                'addons'     => isset($by_item[(int) $it['id']]) ? $by_item[(int) $it['id']] : array(),
                'selections' => is_array($sel) ? $sel : null,
            );
            // Only the signed-in owner receives a download endpoint. Guest
            // order-tracking links can show the purchase but never expose it.
            if ($is_soft_copy && !$guest && (string) $order['status'] === 'paid' && $this->db->table_exists('soft_copy_entitlements')) {
                $grant = $this->db->query('SELECT id FROM `soft_copy_entitlements` WHERE order_item_id = ? AND status = ? LIMIT 1', array((int) $it['id'], 'active'))->row_array();
                if ($grant) {
                    $item['download_url'] = $this->Soft_copy_model->signed_download_url((int) $grant['id'], (int) $order['student_id']);
                }
            }
            $shaped_items[] = $item;
        }
        $resp = array(
            'order_no'   => (string) $order['order_no'],
            'status'     => (string) $order['status'],
            'created_at' => date('d M Y, H:i', strtotime((string) $order['created_at'])),
            'subtotal'   => (float) $order['subtotal'],
            'discount'   => (float) $order['discount'],
            'tax'        => (float) $order['tax'],
            'amount'     => (float) $order['total'],
            'currency'   => (string) $order['currency'],
            'items'      => $shaped_items,
        );
        if ($shipping) {
            $resp['shipping'] = array(
                'mode'         => (string) $shipping['mode'],
                'status'       => $shipping['shipped_at'] ? 'shipped' : ($shipping['delivered_at'] ? 'delivered' : 'pending'),
                'address_line' => trim(implode(', ', array_filter(array(
                    $shipping['address_line1'], $shipping['address_line2'],
                    $shipping['city'], $shipping['state'], $shipping['pincode'],
                )))),
                'tracking_url' => $shipping['tracking_no']
                                  ? 'https://www.google.com/search?q=' . urlencode($shipping['courier'] . ' ' . $shipping['tracking_no'])
                                  : null,
            );
        }
        if ($guest) {
            // Strip identifiers that aren't needed in the public tracker view.
            unset($resp['discount'], $resp['tax']);
        }
        return $resp;
    }
}

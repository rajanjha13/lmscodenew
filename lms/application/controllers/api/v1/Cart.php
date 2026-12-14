<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/Api_v1_Controller.php';

/**
 * POST /api/v1/cart/quote — server-side recompute of a cart's total.
 *
 * Request body:
 *   {
 *     "lines": [
 *       { "course_id": 12, "selections": { "mode": "live", "add_books": true, "book_shipping": "home_delivery" } },
 *       { "course_id": 12, "selections": { "mode": "live", "g_books": ["book"], "g_ship": "home_delivery" } },
 *       ...
 *     ],
 *     "coupon_code": "WELCOME10",
 *     "delivery_mode": "home_delivery"
 *   }
 *
 * Response: full quote (subtotal, discount, tax, shipping, total, lines, currency,
 * delivery_mode, needs_shipping_address when home book delivery applies).
 */
class Cart extends Api_v1_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Order_model');
    }

    public function quote()
    {
        $body = $this->json_input();
        if (!is_array($body)) {
            $this->fail('bad_input', 'Invalid JSON body.', 422);
        }
        $auth = $this->optional_auth();
        $student_id = $auth ? (int) $auth['student']['id'] : 0;
        $quote = $this->Order_model->quote_cart(array(
            'lines'       => isset($body['lines']) && is_array($body['lines']) ? $body['lines'] : array(),
            'coupon_code' => isset($body['coupon_code']) ? (string) $body['coupon_code'] : '',
            'student_id'  => $student_id,
            'delivery_mode' => isset($body['delivery_mode']) ? (string) $body['delivery_mode'] : '',
        ));
        $this->ok($quote);
    }
}

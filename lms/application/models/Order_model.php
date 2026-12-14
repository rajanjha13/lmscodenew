<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Order_model
 *
 * Persists multi-line storefront orders into the v2 schema:
 *   orders → order_items → order_addons (+ order_shipping, payments)
 *
 * Pricing is recomputed server-side from the live `courses` + `course_addons`
 * rows so a tampered cart cannot under-pay.
 */
class Order_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->model('db_model');
        $this->load->helper(array('storefront_v2', 'storefront'));
    }

    /**
     * Quote a cart. Pure function — no DB writes.
     *
     * @param array $cart  ['lines' => [{course_id, course_slug, qty, selections:{...}}, ...], 'coupon_code' => '?', 'student_id' => '?']
     * @return array       ['lines' => [...], 'subtotal','discount','tax','total','delivery_mode','currency','coupon_status','coupon_message']
     */
    public function quote_cart($cart)
    {
        $student_id = isset($cart['student_id']) ? (int) $cart['student_id'] : 0;
        $lines = isset($cart['lines']) && is_array($cart['lines']) ? $cart['lines'] : array();
        $out_lines  = array();
        $subtotal   = 0.0;
        // Extra home-delivery fee from add-on option `price_delta` (SPA shows
        // this next to “Delivery”). Summed across lines; added to global ship fee.
        $picks_shipping_delta_sum = 0.0;
        // Delivery mode is derived from the cart contents (and optional
        // `delivery_mode` hint below). Hard-copy books may use legacy keys
        // (`add_books`) or Website Builder addon groups (`g_books`, `g_ship`).
        $delivery = 'none';
        $cart_top_dm = isset($cart['delivery_mode']) ? $this->_canonical_book_shipping_mode($cart['delivery_mode']) : '';
        // Per-line ship-home price_delta from picks; only counted if that line ends up on home delivery.
        $line_pick_ship_meta = array();
        $book_offer_pick = false;
        $book_offer_home = false;

        foreach ($lines as $L) {
            $cid = (int) ($L['course_id'] ?? 0);
            if ($cid <= 0) continue;
            $course = $this->db_model->select_data('*', 'courses', array('id' => $cid, 'is_published' => 1), 1);
            if (empty($course)) continue;
            $c = $course[0];
            $rawSelections = isset($L['selections']) && is_array($L['selections']) ? $L['selections'] : array();
            $sel = $this->normalize_cart_selections($rawSelections);
            // Admin editor often saves opaque option ids (o_g1_1); resolve SKUs
            // and prices from the live addon_groups JSON so quote matches PDP.
            $this->_augment_selections_from_course_addon_groups($c, $rawSelections, $sel);
            $hasExplicitBookChoiceGroup = false;
            if (!empty($c['addon_groups_json'])) {
                $decodedGroups = json_decode((string) $c['addon_groups_json'], true);
                if (is_array($decodedGroups) && function_exists('storefront_v2_course_has_physical_book_in_groups')) {
                    $hasExplicitBookChoiceGroup = storefront_v2_course_has_physical_book_in_groups(
                        storefront_v2_sanitize_addon_groups($decodedGroups)
                    );
                }
            }
            if (!$hasExplicitBookChoiceGroup
                && storefront_v2_course_row_effective_fulfillment_type($c) !== 'digital'
                && (int) (isset($c['requires_delivery_address']) ? $c['requires_delivery_address'] : 0) === 1) {
                // Base product itself includes a physical item (no optional PDF vs Hard Copy choice).
                $sel['add_books'] = true;
            }
            if (storefront_v2_course_row_effective_fulfillment_type($c) === 'digital') {
                $sel['add_books'] = false;
                unset($sel['book_shipping'], $sel['_picks_shipping_delta']);
            }
            $pick_ship_delta_line = 0.0;
            if (isset($sel['_picks_shipping_delta'])) {
                $pick_ship_delta_line = max(0.0, (float) $sel['_picks_shipping_delta']);
                unset($sel['_picks_shipping_delta']);
            }
            if (!empty($sel['book_shipping'])) {
                $sel['book_shipping'] = $this->_canonical_book_shipping_mode($sel['book_shipping']);
            }

            $base = $this->base_price_for($c, $sel);
            // Dynamic Website Builder add-on groups (custom options) carry price_delta on
            // each option; quote_cart must include them — not only legacy offer_* rows.
            $pickExtras = $this->_addon_groups_pick_delta_total($c, $rawSelections, $sel);
            $unit = $base + $pickExtras;

            $addons = array();
            $addons_total = 0.0;
            $line_book_addon_fee = 0.0;

            // Books (legacy `offer_*` columns + JSON-derived flags stay in sync via course_save_v2)
            if (!empty($sel['add_books']) && $this->_course_supports_hardcopy_checkout($c)) {
                $line_book_addon_fee = max(0.0, (float) (isset($c['physical_home_delivery_fee']) ? $c['physical_home_delivery_fee'] : 0));
                $price = (float) $c['price_hardcopy_books'];
                if ($price <= 0) {
                    $price = $this->_course_hardcopy_price_fallback_from_json($c);
                }
                $book_modes = isset($c['book_shipping_modes']) && $c['book_shipping_modes'] !== ''
                    ? storefront_v2_csv_to_array((string) $c['book_shipping_modes'])
                    : array('self_pickup', 'home_delivery');
                $allow_home  = in_array('home_delivery', $book_modes, true);
                $allow_pick  = in_array('self_pickup', $book_modes, true);
                $book_offer_pick = $book_offer_pick || $allow_pick;
                $book_offer_home = $book_offer_home || $allow_home;

                $explicit = isset($sel['book_shipping']) ? $this->_canonical_book_shipping_mode($sel['book_shipping']) : '';
                $line_delivery = 'self_pickup';
                if ($explicit === 'home_delivery' && $allow_home) {
                    $line_delivery = 'home_delivery';
                } elseif ($explicit === 'self_pickup' && $allow_pick) {
                    $line_delivery = 'self_pickup';
                } elseif ($explicit === '') {
                    if ($cart_top_dm === 'home_delivery' && $allow_home) {
                        $line_delivery = 'home_delivery';
                    } elseif ($cart_top_dm === 'self_pickup' && $allow_pick) {
                        $line_delivery = 'self_pickup';
                    } elseif ($allow_pick) {
                        $line_delivery = 'self_pickup';
                    } elseif ($allow_home) {
                        $line_delivery = 'home_delivery';
                    }
                } elseif ($explicit === 'home_delivery' && !$allow_home && $allow_pick) {
                    $line_delivery = 'self_pickup';
                } elseif ($explicit === 'self_pickup' && !$allow_pick && $allow_home) {
                    $line_delivery = 'home_delivery';
                }

                $addons[] = array(
                    'type' => 'book',
                    'label' => 'Hard-copy books',
                    'qty' => 1,
                    'unit_price' => $price,
                    'total' => $price,
                    'meta_json' => json_encode(array('shipping' => $line_delivery)),
                );
                $addons_total += $price;
                if ($line_delivery === 'home_delivery') {
                    $delivery = 'home_delivery';
                } elseif ($delivery !== 'home_delivery') {
                    $delivery = 'self_pickup';
                }
            }
            // Validity
            if (!empty($sel['add_validity']) && (int) $c['offer_extra_validity'] === 1) {
                $price = (float) $c['price_extra_validity'];
                $addons[] = array(
                    'type' => 'validity',
                    'label' => $c['extra_validity_label'] !== '' ? $c['extra_validity_label'] : 'Extra validity',
                    'qty' => 1,
                    'unit_price' => $price,
                    'total' => $price,
                    'meta_json' => json_encode(array('days' => (int) $c['extra_validity_days'])),
                );
                $addons_total += $price;
            }
            // Devices
            $extra_devices = isset($sel['extra_devices']) ? max(0, (int) $sel['extra_devices']) : 0;
            if ($extra_devices > 0 && (int) $c['offer_extra_devices'] === 1) {
                $extra_devices = min($extra_devices, (int) $c['extra_devices_count']);
                if ($extra_devices > 0) {
                    $unit_d = (float) $c['price_extra_devices'];
                    $tot_d = $unit_d * $extra_devices;
                    $addons[] = array(
                        'type' => 'device',
                        'label' => 'Extra device slot',
                        'qty' => $extra_devices,
                        'unit_price' => $unit_d,
                        'total' => $tot_d,
                        'meta_json' => json_encode(array('count' => $extra_devices)),
                    );
                    $addons_total += $tot_d;
                }
            }

            $convenience = max(0.0, (float) (isset($c['convenience_fee']) ? $c['convenience_fee'] : 0));
            if ($convenience > 0) {
                $addons[] = array(
                    'type' => 'convenience',
                    'label' => 'Convenience fee',
                    'qty' => 1,
                    'unit_price' => $convenience,
                    'total' => $convenience,
                    'meta_json' => json_encode(array('source' => 'course')),
                );
                $addons_total += $convenience;
            }

            $line_total = $unit + $addons_total;
            $subtotal += $line_total;

            $line_pick_ship_meta[] = array(
                'delta' => $pick_ship_delta_line,
                'physical_fee' => $line_book_addon_fee,
            );

            $variant_batch_ids = '';
            if (isset($sel['variant']) && is_array($sel['variant']) && !empty($sel['variant']['id'])) {
                if ($this->db->table_exists('course_variants')) {
                    $vrow = $this->db_model->select_data('enroll_batch_ids', 'course_variants', array('id' => (int) $sel['variant']['id']), 1);
                    if (!empty($vrow)) {
                        $variant_batch_ids = (string) $vrow[0]['enroll_batch_ids'];
                    }
                }
            }

            $out_lines[] = array(
                'course_id'       => $cid,
                'course_name'     => (string) $c['course_name'],
                'course_slug'     => (string) ($c['slug'] ?? ''),
                'image'           => !empty($c['image']) ? base_url('uploads/courses/' . $c['image']) : '',
                'mode'            => isset($sel['mode']) ? (string) $sel['mode'] : null,
                'qty'             => 1,
                'unit_price'      => round($unit, 2),
                'addons'          => $addons,
                'addons_total'    => round($addons_total, 2),
                'line_total'      => round($line_total, 2),
                'enroll_batch_ids' => $variant_batch_ids !== '' ? $variant_batch_ids : (isset($c['enroll_batch_ids']) ? (string) $c['enroll_batch_ids'] : ''),
                'selections'      => $sel,
            );
        }

        // Cart-level delivery hint (checkout / cart UI) — can upgrade or downgrade book fulfilment.
        $top_dm = $cart_top_dm;
        $had_book_line = false;
        foreach ($out_lines as $ol) {
            foreach ($ol['addons'] as $ad) {
                if ($ad['type'] === 'book') {
                    $had_book_line = true;
                    break 2;
                }
            }
        }

        if ($had_book_line && $top_dm === 'self_pickup') {
            $delivery = 'self_pickup';
            foreach ($out_lines as $i => $ol) {
                foreach ($ol['addons'] as $j => $ad) {
                    if ($ad['type'] !== 'book') {
                        continue;
                    }
                    $meta = json_decode($ad['meta_json'], true);
                    if (!is_array($meta)) {
                        $meta = array();
                    }
                    $meta['shipping'] = 'self_pickup';
                    $out_lines[$i]['addons'][$j]['meta_json'] = json_encode($meta);
                }
            }
        }

        if ($top_dm === 'home_delivery' && $delivery !== 'home_delivery') {
            if ($had_book_line) {
                $home_enabled = (string) storefront_gs($this, 'storefront_home_delivery_enabled', '1');
                if ($home_enabled !== '0' && strtolower($home_enabled) !== 'false') {
                    $delivery = 'home_delivery';
                    foreach ($out_lines as $i => $ol) {
                        foreach ($ol['addons'] as $j => $ad) {
                            if ($ad['type'] !== 'book') {
                                continue;
                            }
                            $meta = json_decode($ad['meta_json'], true);
                            if (!is_array($meta)) {
                                $meta = array();
                            }
                            $meta['shipping'] = 'home_delivery';
                            $out_lines[$i]['addons'][$j]['meta_json'] = json_encode($meta);
                        }
                    }
                }
            }
        }

        // Re-sync per-line pick deltas + physical surcharges to final book shipping (after top_dm rewrites).
        $picks_shipping_delta_sum = 0.0;
        $physical_delivery_fee_order = 0.0;
        foreach ($out_lines as $i => $ol) {
            $meta_row = isset($line_pick_ship_meta[$i]) ? $line_pick_ship_meta[$i] : array('delta' => 0.0, 'physical_fee' => 0.0);
            $book_home_final = false;
            foreach ($ol['addons'] as $ad) {
                if ($ad['type'] !== 'book') {
                    continue;
                }
                $mj = json_decode($ad['meta_json'], true);
                $book_home_final = is_array($mj) && isset($mj['shipping']) && $mj['shipping'] === 'home_delivery';
                break;
            }
            if ($book_home_final) {
                $pick_fee = max(0.0, (float) ($meta_row['delta'] ?? 0));
                $picks_shipping_delta_sum += $pick_fee;
                // Dynamic add-ons store their home-delivery charge in the
                // selected shipping option. The mirrored course column exists
                // for the legacy checkout, so never charge both representations.
                if ($pick_fee <= 0) {
                    $physical_delivery_fee_order += max(0.0, (float) ($meta_row['physical_fee'] ?? 0));
                }
            }
        }

        // Coupon
        $discount        = 0.0;
        $coupon_status   = 'none';   // none | applied | invalid | expired | min_unmet | exhausted | per_user_limit | unknown
        $coupon_message  = '';
        $coupon_code = isset($cart['coupon_code']) ? strtoupper(trim((string) $cart['coupon_code'])) : '';
        if ($coupon_code !== '' && $this->db->table_exists('coupons')) {
            $crow = $this->db_model->select_data('*', 'coupons', array('code' => $coupon_code), 1);
            if (empty($crow)) {
                $coupon_status  = 'unknown';
                $coupon_message = 'Coupon code not recognised.';
            } else {
                $cp = $crow[0];
                if ((int) $cp['status'] !== 1) {
                    $coupon_status  = 'invalid';
                    $coupon_message = 'This coupon is no longer active.';
                } else {
                    $today = date('Y-m-d');
                    if (!empty($cp['valid_from']) && $today < $cp['valid_from']) {
                        $coupon_status  = 'expired';
                        $coupon_message = 'This coupon is not yet valid.';
                    } elseif (!empty($cp['valid_to']) && $today > $cp['valid_to']) {
                        $coupon_status  = 'expired';
                        $coupon_message = 'This coupon has expired.';
                    } elseif ((float) $cp['min_subtotal'] > 0 && $subtotal < (float) $cp['min_subtotal']) {
                        $coupon_status  = 'min_unmet';
                        $coupon_message = 'Add items worth at least ' . number_format((float) $cp['min_subtotal'], 0) . ' to use this coupon.';
                    } elseif ((int) $cp['max_redemptions'] > 0 && (int) $cp['redeemed_count'] >= (int) $cp['max_redemptions']) {
                        $coupon_status  = 'exhausted';
                        $coupon_message = 'This coupon has been fully redeemed.';
                    } else {
                        $per_user_ok = true;
                        if ((int) $cp['max_per_user'] > 0 && $student_id > 0 && $this->db->table_exists('coupon_redemptions')) {
                            $used = (int) $this->db->query(
                                "SELECT COUNT(*) AS c FROM `coupon_redemptions` WHERE `coupon_id` = " . (int) $cp['id'] .
                                " AND `student_id` = " . (int) $student_id
                            )->row()->c;
                            if ($used >= (int) $cp['max_per_user']) {
                                $per_user_ok    = false;
                                $coupon_status  = 'per_user_limit';
                                $coupon_message = 'You have already used this coupon the maximum number of times.';
                            }
                        }
                        if ($per_user_ok) {
                            if ($cp['type'] === 'percent') {
                                $discount = $subtotal * ((float) $cp['value'] / 100.0);
                                if ((float) $cp['max_discount'] > 0 && $discount > (float) $cp['max_discount']) {
                                    $discount = (float) $cp['max_discount'];
                                }
                            } else {
                                $discount = min($subtotal, (float) $cp['value']);
                            }
                            $coupon_status  = 'applied';
                            $coupon_message = 'Coupon applied — you save ' . number_format($discount, 2) . '.';
                        }
                    }
                }
            }
        }
        // Tax (single % on (subtotal - discount))
        $tax_pct = (float) storefront_gs($this, 'storefront_tax_percent', '0');
        $tax = max(0.0, ($subtotal - $discount)) * ($tax_pct / 100.0);

        // Shipping (only when the cart actually needs to be delivered).
        // Reads the admin-configured fixed charge and waives it above an
        // optional free-delivery threshold. Always 0 for self-pickup or none.
        $shipping_amount = 0.0;
        $shipping_label  = (string) storefront_gs($this, 'storefront_shipping_charge_label', 'Shipping');
        $shipping_free_above = (float) storefront_gs($this, 'storefront_shipping_free_above', '0');
        if ($delivery === 'home_delivery') {
            // Honour the admin-side toggle: if home delivery is disabled
            // (e.g. shipping vendor not set up yet), fall back to self-pickup.
            $home_enabled = (string) storefront_gs($this, 'storefront_home_delivery_enabled', '1');
            if ($home_enabled === '0' || strtolower($home_enabled) === 'false') {
                $delivery = 'self_pickup';
            } else {
                $waive_shipping = ($shipping_free_above > 0 && $subtotal >= $shipping_free_above);
                // Charges belong to the selected physical product/add-on. A
                // self-pickup choice never reaches this branch. Multiple physical
                // lines are summed so each configured item keeps its own charge.
                $shipping_amount = $waive_shipping ? 0.0
                    : max(0.0, $physical_delivery_fee_order) + max(0.0, $picks_shipping_delta_sum);
            }
        }

        $total = max(0.0, ($subtotal - $discount) + $tax + $shipping_amount);

        return array(
            'lines'         => $out_lines,
            'subtotal'      => round($subtotal, 2),
            'discount'      => round($discount, 2),
            'tax'           => round($tax, 2),
            'shipping'      => round($shipping_amount, 2),
            'shipping_label'=> $shipping_label,
            'total'         => round($total, 2),
            'delivery_mode' => $delivery,
            'needs_shipping_address' => ($delivery === 'home_delivery'),
            'currency'      => (string) storefront_gs($this, 'storefront_currency', 'INR'),
            'coupon_code'   => ($coupon_status === 'applied') ? $coupon_code : '',
            'coupon_input'  => $coupon_code,
            'coupon_status' => $coupon_status,
            'coupon_message'=> $coupon_message,
            'physical_fulfillment' => array(
                'has_books'    => $had_book_line,
                'offer_pickup' => $book_offer_pick,
                'offer_home'   => $book_offer_home,
            ),
        );
    }

    /**
     * Persist a quote into orders / order_items / order_addons / order_shipping.
     * Returns the new orders.id.
     */
    public function create_pending($quote, $buyer, $shipping_form)
    {
        // Sweep abandoned pending orders so admin grids stay clean. Done
        // lazily here (every checkout triggers it) instead of cron — keeps
        // shared-host installs zero-config.
        $this->expire_stale_pending();

        $gw = strtolower(trim((string) storefront_gs($this, 'storefront_payment_gateway', 'razorpay')));
        if ($gw !== 'zoho') {
            $gw = 'razorpay';
        }

        $now = date('Y-m-d H:i:s');
        $this->db->trans_begin();
        try {
            $order_no = storefront_v2_next_order_no($this);
            // Opaque token returned to the buyer's browser. Lets a guest poll
            // /orders/{no}?t=... and retry payment without an LMS account.
            $view_token = $this->_generate_view_token();
            $order = array(
                'order_no'      => $order_no,
                'student_id'    => isset($buyer['student_id']) ? (int) $buyer['student_id'] : null,
                'email'         => isset($buyer['email']) ? (string) $buyer['email'] : null,
                'phone'         => isset($buyer['phone']) ? (string) $buyer['phone'] : null,
                'name'          => isset($buyer['name'])  ? (string) $buyer['name']  : null,
                'subtotal'      => $quote['subtotal'],
                'discount'      => $quote['discount'],
                'tax'           => $quote['tax'],
                'shipping_amount' => isset($quote['shipping']) ? $quote['shipping'] : 0,
                'total'         => $quote['total'],
                'currency'      => $quote['currency'],
                'coupon_code'   => $quote['coupon_code'] ?: null,
                'status'        => 'pending',
                'delivery_mode' => $quote['delivery_mode'],
                'gateway'       => $gw,
                'view_token'    => $view_token,
                'client_ip'     => isset($buyer['client_ip']) ? (string) $buyer['client_ip'] : null,
                'user_agent'    => isset($buyer['user_agent']) ? (string) $buyer['user_agent'] : null,
                'created_at'    => $now,
                'updated_at'    => $now,
                // Buyer has 24 h to complete payment before the order auto-cancels.
                'expires_at'    => date('Y-m-d H:i:s', strtotime('+24 hours')),
            );
            // The orders table may not yet have view_token / expires_at on
            // installs that ran the heal *after* the first request. Drop the
            // missing columns silently so insert still works.
            $live_cols = array_flip($this->db->list_fields('orders'));
            foreach (array('view_token', 'expires_at', 'razorpay_order_id') as $opt_col) {
                if (!isset($live_cols[$opt_col])) unset($order[$opt_col]);
            }
            $order_id = $this->db_model->insert_data('orders', $order);
            if (!$order_id) throw new Exception('Could not insert order.');

            foreach ($quote['lines'] as $L) {
                $item = array(
                    'order_id'        => $order_id,
                    'course_id'       => $L['course_id'],
                    'course_name'     => $L['course_name'],
                    'course_slug'     => $L['course_slug'],
                    'mode'            => $L['mode'],
                    'qty'             => $L['qty'],
                    'unit_price'      => $L['unit_price'],
                    'addons_total'    => $L['addons_total'],
                    'line_total'      => $L['line_total'],
                    'selections_json' => json_encode($L['selections']),
                    'enroll_batch_ids' => $L['enroll_batch_ids'],
                    'created_at'      => $now,
                );
                $item_id = $this->db_model->insert_data('order_items', $item);
                foreach ($L['addons'] as $A) {
                    $A['order_id']      = $order_id;
                    $A['order_item_id'] = $item_id;
                    $A['created_at']    = $now;
                    $this->db_model->insert_data('order_addons', $A);
                }
            }

            // Shipping row
            if ($quote['delivery_mode'] !== 'none' && is_array($shipping_form)) {
                $ship = array(
                    'order_id'        => $order_id,
                    'mode'            => $quote['delivery_mode'],
                    'pickup_location' => $quote['delivery_mode'] === 'self_pickup'
                                          ? (string) storefront_gs($this, 'book_pickup_location', '')
                                          : null,
                    'recipient_name'  => isset($shipping_form['recipient_name']) ? (string) $shipping_form['recipient_name'] : (isset($buyer['name']) ? (string) $buyer['name'] : null),
                    'phone'           => isset($shipping_form['phone']) ? (string) $shipping_form['phone'] : (isset($buyer['phone']) ? (string) $buyer['phone'] : null),
                    'address_line1'   => isset($shipping_form['address_line1']) ? (string) $shipping_form['address_line1'] : null,
                    'address_line2'   => isset($shipping_form['address_line2']) ? (string) $shipping_form['address_line2'] : null,
                    'city'            => isset($shipping_form['city']) ? (string) $shipping_form['city'] : null,
                    'state'           => isset($shipping_form['state']) ? (string) $shipping_form['state'] : null,
                    'pincode'         => isset($shipping_form['pincode']) ? (string) $shipping_form['pincode'] : null,
                    'country'         => isset($shipping_form['country']) ? (string) $shipping_form['country'] : 'IN',
                    'notes'           => isset($shipping_form['notes']) ? (string) $shipping_form['notes'] : null,
                    'created_at'      => $now,
                );
                $this->db_model->insert_data('order_shipping', $ship);
            }

            $this->db->trans_commit();
            return array(
                'order_id'   => (int) $order_id,
                'order_no'   => $order_no,
                'view_token' => $view_token,
            );
        } catch (Exception $e) {
            $this->db->trans_rollback();
            log_message('error', 'Order_model::create_pending failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Creates an isolated paid-PDF order. Course cart pricing, coupons,
     * shipping, and batch enrolment are deliberately not reused here.
     */
    public function create_soft_copy_pending($product_id, array $buyer)
    {
        if (!$this->db->table_exists('soft_copy_products')) return null;
        $product = $this->db->query("SELECT * FROM `soft_copy_products` WHERE id = ? AND status = 'published' AND deleted_at IS NULL LIMIT 1", array((int) $product_id))->row_array();
        if (!$product) return null;
        $now = date('Y-m-d H:i:s');
        $gateway = strtolower(trim((string) storefront_gs($this, 'storefront_payment_gateway', 'razorpay')));
        if ($gateway !== 'zoho') $gateway = 'razorpay';
        $this->db->trans_begin();
        try {
            $token = $this->_generate_view_token();
            $order_no = storefront_v2_next_order_no($this);
            $this->db->insert('orders', array(
                'order_no' => $order_no, 'student_id' => (int) $buyer['student_id'],
                'email' => (string) $buyer['email'], 'phone' => (string) $buyer['phone'], 'name' => (string) $buyer['name'],
                'subtotal' => (float) $product['price'], 'discount' => 0, 'tax' => 0, 'shipping_amount' => 0,
                'total' => (float) $product['price'], 'currency' => (string) $product['currency'],
                'status' => 'pending', 'delivery_mode' => 'none', 'gateway' => $gateway, 'view_token' => $token,
                'client_ip' => (string) ($buyer['client_ip'] ?? ''), 'user_agent' => (string) ($buyer['user_agent'] ?? ''),
                'created_at' => $now, 'updated_at' => $now, 'expires_at' => date('Y-m-d H:i:s', strtotime('+24 hours')),
            ));
            $order_id = (int) $this->db->insert_id();
            if ($order_id <= 0) throw new Exception('Could not create soft-copy order.');
            $this->db->insert('order_items', array(
                'order_id' => $order_id, 'item_type' => 'soft_copy', 'course_id' => null,
                'soft_copy_product_id' => (int) $product['id'], 'course_name' => (string) $product['title'],
                'course_slug' => (string) $product['slug'], 'mode' => null, 'qty' => 1,
                'unit_price' => (float) $product['price'], 'addons_total' => 0, 'line_total' => (float) $product['price'],
                'selections_json' => null, 'enroll_batch_ids' => null, 'created_at' => $now,
            ));
            $this->db->trans_commit();
            return array('order_id' => $order_id, 'order_no' => $order_no, 'view_token' => $token, 'gateway' => $gateway, 'product' => $product);
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            log_message('error', 'Soft-copy pending order failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * 40-char hex token. Cryptographically random when available, falls back
     * to mt_rand on ancient PHP. Both are unguessable in practice.
     */
    protected function _generate_view_token()
    {
        if (function_exists('random_bytes')) {
            try { return bin2hex(random_bytes(20)); } catch (Throwable $e) { /* fall through */ }
        }
        if (function_exists('openssl_random_pseudo_bytes')) {
            $b = openssl_random_pseudo_bytes(20, $secure);
            if ($b !== false) return bin2hex($b);
        }
        return substr(hash('sha1', uniqid('', true) . mt_rand() . microtime(true)), 0, 40);
    }

    /**
     * Verify a view-token presented by an unauthenticated buyer (e.g. on
     * /return after a guest checkout). Returns the order row when the token
     * matches, null otherwise. Constant-time compare to avoid timing leaks.
     */
    public function find_by_token($order_no, $view_token)
    {
        $view_token = trim((string) $view_token);
        if ($view_token === '') return null;
        $order = $this->find_by_order_no($order_no);
        if (empty($order) || empty($order['view_token'])) return null;
        if (!hash_equals((string) $order['view_token'], $view_token)) return null;
        return $order;
    }

    /**
     * Auto-cancel orders whose `expires_at` has passed and that never reached
     * `paid`. Idempotent and safe to call on every checkout — the WHERE clause
     * is index-friendly (idx_status_created) and bounded to the affected rows.
     *
     * Returns the number of rows flipped to `cancelled`.
     */
    public function expire_stale_pending()
    {
        if (!$this->db->table_exists('orders')) return 0;
        $cols = array_flip($this->db->list_fields('orders'));
        if (!isset($cols['expires_at'])) return 0;
        $now = date('Y-m-d H:i:s');
        $sql = "UPDATE `orders`
                SET `status` = 'cancelled', `updated_at` = " . $this->db->escape($now) . "
                WHERE `status` = 'pending' AND `expires_at` IS NOT NULL AND `expires_at` < " . $this->db->escape($now);
        $this->db->query($sql);
        return (int) $this->db->affected_rows();
    }

    /**
     * Stamp a brand-new Zoho session against an existing pending/failed/
     * cancelled order. Used by /checkout/retry. Pushes `expires_at` forward
     * so the buyer has another full window, and re-opens cancelled rows.
     */
    public function attach_new_session($order_id, $session_id)
    {
        $cols = array_flip($this->db->list_fields('orders'));
        $upd = array(
            'gateway_session_id' => (string) $session_id,
            'status'             => 'pending',
            'updated_at'         => date('Y-m-d H:i:s'),
        );
        if (isset($cols['razorpay_order_id'])) {
            $upd['razorpay_order_id'] = null;
        }
        if (isset($cols['expires_at'])) {
            $upd['expires_at'] = date('Y-m-d H:i:s', strtotime('+24 hours'));
        }
        $this->db_model->update_data_limit('orders', $upd, array('id' => (int) $order_id), 1);
    }

    /**
     * Persist Razorpay Order id and clear Zoho session id (retry / fresh checkout).
     */
    public function attach_razorpay_order($order_id, $razorpay_order_id)
    {
        $cols = array_flip($this->db->list_fields('orders'));
        if (!isset($cols['razorpay_order_id'])) {
            return;
        }
        $upd = array(
            'razorpay_order_id'  => (string) $razorpay_order_id,
            'gateway_session_id' => null,
            'status'             => 'pending',
            'updated_at'         => date('Y-m-d H:i:s'),
        );
        if (isset($cols['expires_at'])) {
            $upd['expires_at'] = date('Y-m-d H:i:s', strtotime('+24 hours'));
        }
        $this->db_model->update_data_limit('orders', $upd, array('id' => (int) $order_id), 1);
    }

    /**
     * Record a coupon redemption for a paid order. Idempotent — the
     * `coupon_redemptions.uniq_order` index makes a duplicate call a no-op.
     */
    protected function _record_coupon_redemption($order_id)
    {
        if (!$this->db->table_exists('coupons') || !$this->db->table_exists('coupon_redemptions')) return;
        $rows = $this->db_model->select_data('id, coupon_code, discount, student_id', 'orders', array('id' => (int) $order_id), 1);
        if (empty($rows)) return;
        $o = $rows[0];
        $code = trim((string) $o['coupon_code']);
        if ($code === '' || (float) $o['discount'] <= 0) return;
        $cp = $this->db_model->select_data('id', 'coupons', array('code' => $code), 1);
        if (empty($cp)) return;
        $exists = $this->db_model->select_data('id', 'coupon_redemptions', array('order_id' => (int) $order_id), 1);
        if (!empty($exists)) return;
        $this->db_model->insert_data('coupon_redemptions', array(
            'coupon_id'   => (int) $cp[0]['id'],
            'coupon_code' => $code,
            'order_id'    => (int) $order_id,
            'student_id'  => !empty($o['student_id']) ? (int) $o['student_id'] : null,
            'discount'    => (float) $o['discount'],
        ));
        $this->db->query("UPDATE `coupons` SET `redeemed_count` = `redeemed_count` + 1 WHERE `id` = " . (int) $cp[0]['id']);
    }

    public function mark_paid($order_id, $payment_payload)
    {
        $order_id = (int) $order_id;
        // Idempotent: skip when the order is already paid. Both `confirm()`
        // (return URL) and the webhook can race for the same order — without
        // this guard we would record duplicate payments rows and re-fire
        // confirmation emails / push notifications.
        $cur = $this->db_model->select_data('status', 'orders', array('id' => $order_id), 1);
        if (!empty($cur) && (string) $cur[0]['status'] === 'paid') {
            return false;
        }
        $pay_gw = isset($payment_payload['gateway']) ? strtolower(trim((string) $payment_payload['gateway'])) : '';
        if ($pay_gw !== 'razorpay' && $pay_gw !== 'zoho') {
            $orow = $this->db_model->select_data('gateway', 'orders', array('id' => $order_id), 1);
            $pay_gw = !empty($orow) ? strtolower(trim((string) $orow[0]['gateway'])) : 'zoho';
        }
        if ($pay_gw !== 'razorpay' && $pay_gw !== 'zoho') {
            $pay_gw = 'zoho';
        }

        // Make the paid transition atomic. The payment return URL and an
        // independently delivered webhook can arrive together; a prior read
        // followed by an unconditional update allowed both requests to think
        // they won. Only the request that changes a non-paid row may continue
        // to create a payment record, enrol the learner, or send confirmation.
        $this->db->where('id', $order_id);
        $this->db->where('status <>', 'paid');
        $this->db->update('orders', array(
            'status'             => 'paid',
            'gateway_payment_id' => isset($payment_payload['payment_id']) ? (string) $payment_payload['payment_id'] : null,
            'updated_at'         => date('Y-m-d H:i:s'),
        ));
        if ((int) $this->db->affected_rows() !== 1) {
            return false;
        }
        $this->_record_coupon_redemption($order_id);
        $this->db_model->insert_data('payments', array(
            'order_id'           => $order_id,
            'gateway'            => $pay_gw,
            'gateway_payment_id' => isset($payment_payload['payment_id']) ? (string) $payment_payload['payment_id'] : null,
            'gateway_session_id' => isset($payment_payload['session_id']) ? (string) $payment_payload['session_id'] : null,
            'amount'             => isset($payment_payload['amount']) ? (float) $payment_payload['amount'] : 0,
            'currency'           => isset($payment_payload['currency']) ? (string) $payment_payload['currency'] : 'INR',
            'status'             => 'succeeded',
            'payload_json'       => json_encode($payment_payload),
            'received_at'        => date('Y-m-d H:i:s'),
        ));
        return true;
    }

    public function find_by_order_no($order_no)
    {
        if (!$this->db->table_exists('orders')) return null;
        $rows = $this->db_model->select_data('*', 'orders', array('order_no' => (string) $order_no), 1);
        return !empty($rows) ? $rows[0] : null;
    }

    public function items_for($order_id)
    {
        return $this->db_model->select_data('*', 'order_items', array('order_id' => (int) $order_id), '', array('id', 'asc'));
    }
    public function addons_for($order_id)
    {
        return $this->db_model->select_data('*', 'order_addons', array('order_id' => (int) $order_id), '', array('id', 'asc'));
    }
    public function shipping_for($order_id)
    {
        if (!$this->db->table_exists('order_shipping')) return null;
        $r = $this->db_model->select_data('*', 'order_shipping', array('order_id' => (int) $order_id), 1);
        return !empty($r) ? $r[0] : null;
    }

    /**
     * Apply a paid order to the LMS:
     * - upsert sudent_batchs for each course's enroll_batch_ids,
     * - apply mode access, validity extension and device overrides.
     * Idempotent.
     */
    public function apply_post_payment($order_id)
    {
        $this->load->helper(array('storefront_v2'));
        storefront_v2_ensure_schema($this);

        $order = $this->db_model->select_data('*', 'orders', array('id' => (int) $order_id), 1);
        if (empty($order)) return false;
        $order = $order[0];
        $student_id = (int) $order['student_id'];
        if ($student_id <= 0) return false;
        $admin_id = 1;

        $items = $this->items_for($order['id']);
        $item_columns = array_flip($this->db->list_fields('order_items'));
        $has_soft_copy_items = isset($item_columns['item_type']) && isset($item_columns['soft_copy_product_id']);
        if ($has_soft_copy_items) {
            $this->load->model('Soft_copy_model');
        }
        $addons = $this->addons_for($order['id']);
        $addons_by_item = array();
        foreach ((array) $addons as $a) {
            $addons_by_item[(int) $a['order_item_id']][] = $a;
        }

        foreach ((array) $items as $it) {
            // Soft copies never enrol a student into a batch. They receive a
            // separately auditable entitlement instead, keyed uniquely to this
            // order item so a payment webhook and return-page retry cannot
            // create duplicate download rights.
            if ($has_soft_copy_items && (string) ($it['item_type'] ?? 'course') === 'soft_copy') {
                if (!$this->Soft_copy_model->grant_for_paid_item($student_id, (int) $order['id'], $it)) {
                    log_message('error', 'Soft-copy entitlement grant failed for order item ' . (int) $it['id']);
                }
                continue;
            }
            $bids = array();
            if (!empty($it['enroll_batch_ids'])) {
                $raw = trim((string) $it['enroll_batch_ids']);
                $dec = json_decode($raw, true);
                if (is_array($dec)) {
                    foreach ($dec as $bid) {
                        $bid = (int) $bid;
                        if ($bid > 0) $bids[] = $bid;
                    }
                } else {
                    $clean = str_replace(array('[', ']', '"', "'"), '', $raw);
                    $parts = explode(',', $clean);
                    foreach ($parts as $p) {
                        $bid = (int) trim($p);
                        if ($bid > 0) {
                            $bids[] = $bid;
                        }
                    }
                }
            }
            $bids = array_values(array_unique($bids));
            // Compute mode access + validity from item + addons.
            $modes = array();
            if (!empty($it['mode']) && in_array($it['mode'], array('live', 'recorded', 'offline', 'online'), true)) {
                $modes[] = $it['mode'] === 'live' ? 'online' : $it['mode'];
            }
            $extra_days = 0;
            $extra_devices = 0;
            $book_ship = null;
            foreach ((array) ($addons_by_item[(int) $it['id']] ?? array()) as $a) {
                if ($a['type'] === 'validity') {
                    $meta = $a['meta_json'] ? json_decode($a['meta_json'], true) : array();
                    if (is_array($meta) && isset($meta['days'])) $extra_days += (int) $meta['days'];
                }
                if ($a['type'] === 'device') {
                    $extra_devices += (int) $a['qty'];
                }
                if ($a['type'] === 'book') {
                    $meta = $a['meta_json'] ? json_decode($a['meta_json'], true) : array();
                    if (isset($meta['shipping'])) $book_ship = (string) $meta['shipping'];
                }
            }
            $modes_csv = storefront_v2_array_to_csv(array_values(array_unique($modes)));

            foreach ($bids as $bid) {
                $batch = $this->db_model->select_data('*', 'batches', array('id' => $bid), 1);
                if (empty($batch)) continue;
                $batch_admin_id = (int) ($batch[0]['admin_id'] ?? 1);
                $exists = $this->db_model->select_data('id,valid_until,access_modes', 'sudent_batchs', array('student_id' => $student_id, 'batch_id' => $bid), 1);
                $valid_until = null;
                if ($extra_days > 0) {
                    $base_end = !empty($batch[0]['end_date']) && $batch[0]['end_date'] !== '0000-00-00' ? $batch[0]['end_date'] : date('Y-m-d');
                    $valid_until = date('Y-m-d', strtotime($base_end . ' +' . $extra_days . ' days'));
                }
                if (empty($exists)) {
                    $this->db_model->insert_data('sudent_batchs', array(
                        'student_id'   => $student_id,
                        'batch_id'     => $bid,
                        'admin_id'     => $batch_admin_id,
                        'added_by'     => 'storefront',
                        'access_modes' => $modes_csv,
                        'valid_until'  => $valid_until,
                    ));
                    if ((int) ($batch[0]['batch_type'] ?? 0) === 2) {
                        $this->db_model->insert_data('student_payment_history', array(
                            'student_id'     => $student_id,
                            'batch_id'       => $bid,
                            'transaction_id' => (string) $order['gateway_payment_id'],
                            'amount'         => (string) $order['total'],
                            'admin_id'       => $batch_admin_id,
                        ));
                        $this->db_model->update_data_limit('students', array('payment_status' => 1), array('id' => $student_id), 1);
                    }
                } else {
                    $update = array();
                    if ($modes_csv !== '') {
                        $merged = array_values(array_unique(array_merge(
                            storefront_v2_csv_to_array((string) ($exists[0]['access_modes'] ?? '')),
                            storefront_v2_csv_to_array($modes_csv)
                        )));
                        $update['access_modes'] = storefront_v2_array_to_csv($merged);
                    }
                    if ($valid_until && (empty($exists[0]['valid_until']) || $exists[0]['valid_until'] < $valid_until)) {
                        $update['valid_until'] = $valid_until;
                    }
                    if (!empty($update)) {
                        $this->db_model->update_data_limit('sudent_batchs', $update, array('id' => (int) $exists[0]['id']), 1);
                    }
                }
            }

            // Extra-device override (best-effort: persist into student_device_overrides if it exists)
            if ($extra_devices > 0 && $this->db->table_exists('student_device_overrides')) {
                $row = $this->db_model->select_data('id,extra_devices', 'student_device_overrides', array('student_id' => $student_id), 1);
                if (empty($row)) {
                    $this->db_model->insert_data('student_device_overrides', array(
                        'student_id'    => $student_id,
                        'extra_devices' => $extra_devices,
                        'created_at'    => date('Y-m-d H:i:s'),
                    ));
                } else {
                    $this->db_model->update_data_limit('student_device_overrides',
                        array('extra_devices' => max((int) $row[0]['extra_devices'], $extra_devices)),
                        array('id' => (int) $row[0]['id']), 1);
                }
            }
        }

        return true;
    }

    // ---- internals -------------------------------------------------------------

    /**
     * Resolve storefront `picks` using the course's addon_groups definition.
     * Custom option ids (e.g. o_g_books_1) and missing client SKUs still map to
     * books, shipping, validity, and devices for server-side pricing.
     *
     * @param array $course_row courses row
     * @param array $rawSelections original cart selections (must include picks when using SPA)
     * @param array $sel         normalized selections (merged in place)
     */
    private function _augment_selections_from_course_addon_groups(array $course_row, array $rawSelections, array &$sel)
    {
        $picks = array();
        if (!empty($rawSelections['picks']) && is_array($rawSelections['picks'])) {
            $picks = $rawSelections['picks'];
        } elseif (!empty($sel['picks']) && is_array($sel['picks'])) {
            $picks = $sel['picks'];
        }
        if (empty($picks) || !function_exists('storefront_v2_addon_groups_for_course')) {
            return;
        }
        $groups = storefront_v2_addon_groups_for_course($this, $course_row);
        if (empty($groups) || !is_array($groups)) {
            return;
        }
        $byGid = array();
        foreach ($groups as $g) {
            if (!empty($g['id'])) {
                $byGid[(string) $g['id']] = $g;
            }
        }
        $hardPrice = (float) (isset($course_row['price_hardcopy_books']) ? $course_row['price_hardcopy_books'] : 0);
        $validPrice = (float) (isset($course_row['price_extra_validity']) ? $course_row['price_extra_validity'] : 0);
        $booksCatalogActive = $this->_course_supports_hardcopy_checkout($course_row);

        foreach ($picks as $gid => $block) {
            if (!is_array($block)) {
                continue;
            }
            $g = isset($byGid[(string) $gid]) ? $byGid[(string) $gid] : null;
            $typ = strtolower(trim((string) ($block['type'] ?? '')));
            if ($typ === 'single' && isset($block['choice']) && is_array($block['choice'])) {
                $this->_apply_pick_choice_to_selections($course_row, $g, $block['choice'], $sel, $hardPrice, $validPrice, $booksCatalogActive);
            } elseif ($typ === 'multi' && isset($block['choices']) && is_array($block['choices'])) {
                foreach ($block['choices'] as $ch) {
                    if (is_array($ch)) {
                        $this->_apply_pick_choice_to_selections($course_row, $g, $ch, $sel, $hardPrice, $validPrice, $booksCatalogActive);
                    }
                }
            }
        }
    }

    /**
     * @param array|null $group addon group or null if gid mismatch
     */
    private function _apply_pick_choice_to_selections(
        array $course_row,
        $group,
        array $ch,
        array &$sel,
        $hardPrice,
        $validPrice,
        $booksCatalogActive
    ) {
        $oid = strtolower(trim((string) ($ch['id'] ?? '')));
        $optRow = null;
        if (is_array($group) && !empty($group['options']) && is_array($group['options'])) {
            $want = trim((string) ($ch['id'] ?? ''));
            foreach ($group['options'] as $o) {
                if (!is_array($o)) {
                    continue;
                }
                $oidCmp = trim((string) ($o['id'] ?? ''));
                if ($oidCmp !== '' && ($oidCmp === $want || strtolower($oidCmp) === strtolower($want))) {
                    $optRow = $o;
                    break;
                }
            }
        }
        $sku = strtolower(trim((string) ($ch['sku'] ?? '')));
        if ($optRow !== null) {
            $rsku = strtolower(trim((string) ($optRow['sku'] ?? '')));
            if ($rsku !== '') {
                $sku = $rsku;
            }
        }
        $pdCh = isset($ch['price_delta']) && is_numeric($ch['price_delta']) ? (float) $ch['price_delta'] : null;
        $pdRow = ($optRow !== null && isset($optRow['price_delta']) && is_numeric($optRow['price_delta']))
            ? (float) $optRow['price_delta'] : null;
        $pd = $pdCh !== null ? $pdCh : ($pdRow !== null ? $pdRow : 0.0);

        $gl = '';
        if (is_array($group)) {
            $gl = strtolower((string) ($group['label'] ?? '') . ' ' . (string) ($group['id'] ?? ''));
        }

        // Course access mode (live / recorded) — sku, canonical ids, or admin option row id
        if ($optRow !== null) {
            $rid = strtolower(trim((string) ($optRow['id'] ?? '')));
            if ($rid === 'live') {
                if (empty($sel['mode'])) {
                    $sel['mode'] = 'live';
                }
                return;
            }
            if ($rid === 'recorded') {
                if (empty($sel['mode'])) {
                    $sel['mode'] = 'recorded';
                }
                return;
            }
        }
        if ($sku === 'mode_online' || $oid === 'live') {
            if (empty($sel['mode'])) {
                $sel['mode'] = 'live';
            }
            return;
        }
        if ($sku === 'mode_recording' || $sku === 'mode_recorded' || $oid === 'recorded') {
            if (empty($sel['mode'])) {
                $sel['mode'] = 'recorded';
            }
            return;
        }

        // Book hard-copy
        if ($sku === 'book_hardcopy' || $sku === 'book' || strpos($sku, 'book_hard') === 0) {
            $sel['add_books'] = true;
            return;
        }
        if ($hardPrice > 0 && $pd > 0 && abs($pd - $hardPrice) < 0.02 && $booksCatalogActive) {
            $sel['add_books'] = true;
            return;
        }
        if ($booksCatalogActive) {
            $bookish = (strpos($gl, 'book') !== false)
                || (strpos($gl, 'hard') !== false && strpos($gl, 'copy') !== false)
                || (strpos($gl, 'study') !== false && strpos($gl, 'material') !== false);
            if ($bookish && $pd > 0) {
                $sel['add_books'] = true;
                return;
            }
        }
        $lbl = strtolower((string) ($ch['label'] ?? ($optRow['label'] ?? '')));
        if ($booksCatalogActive) {
            if ((strpos($lbl, 'hard') !== false && strpos($lbl, 'copy') !== false)
                || (strpos($lbl, 'hard') !== false && strpos($lbl, 'book') !== false)) {
                $sel['add_books'] = true;
                return;
            }
        }

        // Book fulfilment (shipping row)
        if ($sku === 'ship_home' || $sku === 'ship_h') {
            $sel['book_shipping'] = 'home_delivery';
            if ($pd > 0) {
                $sel['_picks_shipping_delta'] = max((float) ($sel['_picks_shipping_delta'] ?? 0), $pd);
            }
            return;
        }
        if ($sku === 'ship_pick' || $sku === 'ship_pickup') {
            $sel['book_shipping'] = 'self_pickup';
            return;
        }

        // Opaque access-mode options: match configured mode prices
        if ((int) ($course_row['offer_delivery_online'] ?? 0) === 1) {
            $pOn = (float) ($course_row['price_delivery_online'] ?? 0);
            if ($pOn > 0 && abs($pd - $pOn) < 0.02) {
                if (empty($sel['mode'])) {
                    $sel['mode'] = 'live';
                }
                return;
            }
        }
        if ((int) ($course_row['offer_delivery_recording'] ?? 0) === 1) {
            $pRec = (float) ($course_row['price_delivery_recording'] ?? 0);
            if ($pRec > 0 && abs($pd - $pRec) < 0.02) {
                if (empty($sel['mode'])) {
                    $sel['mode'] = 'recorded';
                }
                return;
            }
        }

        $ship = $this->_pick_choice_book_ship_mode(array('id' => $oid, 'sku' => $sku));
        if ($ship !== '') {
            $sel['book_shipping'] = $ship;
            if ($ship === 'home_delivery' && $pd > 0) {
                $sel['_picks_shipping_delta'] = max((float) ($sel['_picks_shipping_delta'] ?? 0), $pd);
            }
            return;
        }

        // Extra validity
        if ($sku === 'validity_extra') {
            if ((int) ($course_row['offer_extra_validity'] ?? 0) === 1) {
                $sel['add_validity'] = true;
            }
            return;
        }
        if ($validPrice > 0 && $pd > 0 && abs($pd - $validPrice) < 0.02 && (int) ($course_row['offer_extra_validity'] ?? 0) === 1) {
            $sel['add_validity'] = true;
            return;
        }

        // Extra devices (single-choice group: dev_1, dev_2, …)
        if (preg_match('/^device_(\d+)$/', $sku, $m)) {
            $n = (int) $m[1];
            if ($n > 0 && (int) ($course_row['offer_extra_devices'] ?? 0) === 1) {
                $sel['extra_devices'] = max((int) ($sel['extra_devices'] ?? 0), $n);
            }
            return;
        }
        if (preg_match('/^dev_(\d+)$/', $oid, $m)) {
            $n = (int) $m[1];
            if ($n > 0 && (int) ($course_row['offer_extra_devices'] ?? 0) === 1) {
                $sel['extra_devices'] = max((int) ($sel['extra_devices'] ?? 0), $n);
            }
        }
    }

    /**
     * Sum price_delta for storefront `selections.picks` using the live addon_groups
     * definition, excluding amounts already represented in base_price_for() or in
     * legacy order_addons (books, validity, devices, home-delivery surcharges).
     *
     * @param array $course_row DB courses row
     * @param array $rawSelections Cart line selections (may contain picks)
     * @param array $sel         Normalised selections after _augment_selections_from_course_addon_groups
     * @return float              Non-negative rupee amount to add to the line unit
     */
    private function _addon_groups_pick_delta_total(array $course_row, array $rawSelections, array $sel)
    {
        if (!function_exists('storefront_v2_addon_groups_for_course')) {
            return 0.0;
        }
        $picks = array();
        if (!empty($rawSelections['picks']) && is_array($rawSelections['picks'])) {
            $picks = $rawSelections['picks'];
        } elseif (!empty($sel['picks']) && is_array($sel['picks'])) {
            $picks = $sel['picks'];
        }
        if (empty($picks)) {
            return 0.0;
        }
        $groups = storefront_v2_addon_groups_for_course($this, $course_row);
        if (empty($groups) || !is_array($groups)) {
            return 0.0;
        }
        $byGid = array();
        foreach ($groups as $g) {
            if (!empty($g['id'])) {
                $byGid[(string) $g['id']] = $g;
            }
        }
        $sum = 0.0;
        foreach ($picks as $gidKey => $block) {
            if (!is_array($block)) {
                continue;
            }
            $gid = (string) $gidKey;
            $g = isset($byGid[$gid]) ? $byGid[$gid] : null;
            if ($g === null || !$this->_library_pick_group_visible_for_picks($g, $byGid, $picks)) {
                continue;
            }
            $typ = strtolower(trim((string) ($block['type'] ?? '')));
            if ($typ === 'single' && isset($block['choice']) && is_array($block['choice'])) {
                $sum += $this->_library_pick_choice_delta_amount($course_row, $g, $block['choice'], $sel);
            } elseif ($typ === 'multi' && isset($block['choices']) && is_array($block['choices'])) {
                foreach ($block['choices'] as $ch) {
                    if (is_array($ch)) {
                        $sum += $this->_library_pick_choice_delta_amount($course_row, $g, $ch, $sel);
                    }
                }
            }
        }
        return max(0.0, $sum);
    }

    /**
     * Same visibility rules as the storefront AddOnsPicker (depends_on_*).
     */
    private function _library_pick_group_visible_for_picks(array $g, array $byGid, array $picks)
    {
        $dg = trim((string) ($g['depends_on_group_id'] ?? ''));
        $dopt = trim((string) ($g['depends_on_option_id'] ?? ''));
        if ($dg === '' || $dopt === '') {
            return true;
        }
        if (!isset($byGid[$dg])) {
            return true;
        }
        $parent = $byGid[$dg];
        if (strtolower(trim((string) ($parent['type'] ?? ''))) !== 'single') {
            return true;
        }
        $block = null;
        if (isset($picks[$dg]) && is_array($picks[$dg])) {
            $block = $picks[$dg];
        } elseif (isset($picks[(int) $dg]) && is_array($picks[(int) $dg])) {
            $block = $picks[(int) $dg];
        }
        if (!is_array($block) || empty($block['choice']) || !is_array($block['choice'])) {
            return false;
        }
        $chosen = trim((string) ($block['choice']['id'] ?? ''));
        return $chosen !== '' && $chosen === trim($dopt);
    }

    /**
     * Trusted price_delta for one pick choice (server JSON wins over client body).
     */
    private function _library_pick_choice_delta_amount(array $course_row, $group, array $ch, array $sel)
    {
        $optRow = null;
        if (is_array($group) && !empty($group['options']) && is_array($group['options'])) {
            $want = trim((string) ($ch['id'] ?? ''));
            foreach ($group['options'] as $o) {
                if (!is_array($o)) {
                    continue;
                }
                $oid = trim((string) ($o['id'] ?? ''));
                if ($oid !== '' && ($oid === $want || strtolower($oid) === strtolower($want))) {
                    $optRow = $o;
                    break;
                }
            }
        }
        $pdCh = isset($ch['price_delta']) && is_numeric($ch['price_delta']) ? (float) $ch['price_delta'] : null;
        $pdRow = ($optRow !== null && isset($optRow['price_delta']) && is_numeric($optRow['price_delta']))
            ? (float) $optRow['price_delta'] : null;
        $pd = $pdRow !== null ? $pdRow : ($pdCh !== null ? $pdCh : 0.0);
        if ($pd <= 0) {
            return 0.0;
        }
        // When live/recorded mode prices are stored in legacy columns, base_price_for()
        // already swaps the line base to that amount — skip the matching option delta
        // even if the option id is opaque (not literally "live"/"recorded").
        $mode = isset($sel['mode']) ? strtolower(trim((string) $sel['mode'])) : '';
        $pOn = (float) ($course_row['price_delivery_online'] ?? 0);
        $pRec = (float) ($course_row['price_delivery_recording'] ?? 0);
        if ($mode === 'live' && $pOn > 0 && abs($pd - $pOn) < 0.02) {
            return 0.0;
        }
        if ($mode === 'recorded' && $pRec > 0 && abs($pd - $pRec) < 0.02) {
            return 0.0;
        }
        if ($this->_library_pick_delta_already_in_legacy_quote($course_row, $group, $ch, $optRow, $sel, $pd)) {
            return 0.0;
        }
        return $pd;
    }

    /**
     * Avoid double counting: base_price_for + legacy addons + shipping surcharges.
     */
    private function _library_pick_delta_already_in_legacy_quote(
        array $course_row,
        $group,
        array $ch,
        $optRow,
        array $sel,
        $pd
    ) {
        $oid = strtolower(trim((string) ($ch['id'] ?? '')));
        $sku = strtolower(trim((string) ($ch['sku'] ?? '')));
        if ($optRow !== null && is_array($optRow)) {
            $rsku = strtolower(trim((string) ($optRow['sku'] ?? '')));
            if ($rsku !== '') {
                $sku = $rsku;
            }
            $rid = strtolower(trim((string) ($optRow['id'] ?? '')));
            if ($rid !== '') {
                $oid = $rid;
            }
        }
        $pOn = (float) ($course_row['price_delivery_online'] ?? 0);
        $pRec = (float) ($course_row['price_delivery_recording'] ?? 0);
        // Live / recorded canonical ids / skus when legacy columns price the mode.
        if (($oid === 'live' || $sku === 'mode_online') && $pOn > 0) {
            return true;
        }
        if (($oid === 'recorded' || $sku === 'mode_recording' || $sku === 'mode_recorded') && $pRec > 0) {
            return true;
        }
        // Hard-copy books — priced via order_addons book line from course columns / JSON derive.
        if (!empty($sel['add_books']) && $this->_course_supports_hardcopy_checkout($course_row)) {
            $chkOpt = ($optRow !== null && is_array($optRow)) ? $optRow : $ch;
            if (function_exists('storefront_v2_option_looks_like_physical_book')
                && storefront_v2_option_looks_like_physical_book($chkOpt, is_array($group) ? $group : null)) {
                return true;
            }
            if ($sku === 'book_hardcopy' || $sku === 'book' || strpos($sku, 'book_hard') === 0) {
                return true;
            }
        }
        // Book shipping surcharges — aggregated into order shipping, not line unit.
        if ($this->_pick_choice_book_ship_mode($ch) !== '' && $pd > 0) {
            return true;
        }
        // Extra validity — legacy addon line when offer_extra_validity is on.
        if (!empty($sel['add_validity']) && (int) ($course_row['offer_extra_validity'] ?? 0) === 1) {
            if ($sku === 'validity_extra') {
                return true;
            }
        }
        // Extra devices — legacy addon line when offer_extra_devices is on.
        if ((int) ($sel['extra_devices'] ?? 0) > 0 && (int) ($course_row['offer_extra_devices'] ?? 0) === 1) {
            if (preg_match('/^device_/', $sku) || preg_match('/^dev_/', $oid)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Map storefront addon-group selections (g_books, g_ship) and nested
     * payloads into the legacy keys quote_cart already understands.
     *
     * @return array
     */
    private function normalize_cart_selections($sel)
    {
        if (!is_array($sel)) {
            return array();
        }
        $out = $sel;
        if (isset($out['selections']) && is_array($out['selections'])) {
            $out = array_merge($out, $this->normalize_cart_selections($out['selections']));
        }
        if (isset($out['addons']) && is_array($out['addons'])) {
            $out = array_merge($out, $this->normalize_cart_selections($out['addons']));
        }
        // Next.js `AddOnsPicker` stores addon groups as `picks[groupId]` objects
        // (type single|multi, choice.id / choices[].id) — not flat g_books/g_ship.
        if (!empty($out['picks']) && is_array($out['picks'])) {
            foreach ($out['picks'] as $block) {
                if (!is_array($block)) {
                    continue;
                }
                $typ = strtolower(trim((string) ($block['type'] ?? '')));
                if ($typ === 'single' && isset($block['choice']) && is_array($block['choice'])) {
                    $ch  = $block['choice'];
                    $cid = strtolower(trim((string) ($ch['id'] ?? '')));
                    if (in_array($cid, array('live', 'recorded'), true)) {
                        if (!isset($out['mode']) || trim((string) $out['mode']) === '') {
                            $out['mode'] = $cid;
                        }
                    } elseif ($this->_pick_choice_is_book_addon($ch)) {
                        $out['add_books'] = true;
                    } else {
                        $ship = $this->_pick_choice_book_ship_mode($ch);
                        if ($ship !== '') {
                            $out['book_shipping'] = $ship;
                            if ($ship === 'home_delivery') {
                                $pd = $this->_pick_choice_price_delta($ch);
                                if ($pd > 0) {
                                    $out['_picks_shipping_delta'] = max((float) ($out['_picks_shipping_delta'] ?? 0), $pd);
                                }
                            }
                        }
                    }
                }
                if ($typ === 'multi' && isset($block['choices']) && is_array($block['choices'])) {
                    foreach ($block['choices'] as $ch) {
                        if (!is_array($ch)) {
                            continue;
                        }
                        if ($this->_pick_choice_is_book_addon($ch)) {
                            $out['add_books'] = true;
                            break;
                        }
                    }
                }
            }
        }
        $truthy = function ($v) {
            return $v === true || $v === 1 || $v === '1' || $v === 'true';
        };
        if (!empty($out['add_books']) && $truthy($out['add_books'])) {
            $out['add_books'] = true;
        }
        if (!empty($out['books']) && $truthy($out['books'])) {
            $out['add_books'] = true;
        }
        if (!empty($out['g_books'])) {
            $gb = $out['g_books'];
            if (!is_array($gb)) {
                $gb = array($gb);
            }
            foreach ($gb as $v) {
                $vs = is_string($v) ? strtolower(trim($v)) : $v;
                if ($vs === 'book' || $vs === 'hard_copy' || $vs === 'hardcopy' || $vs === 'book_hardcopy' || $truthy($v)) {
                    $out['add_books'] = true;
                    break;
                }
            }
        }
        if (!empty($out['g_ship'])) {
            $ship = strtolower(trim((string) $out['g_ship']));
            if (in_array($ship, array('home_delivery', 'delivery', 'home', 'ship', 'courier', 'shipping'), true)) {
                $out['book_shipping'] = 'home_delivery';
            } elseif (in_array($ship, array('self_pickup', 'pickup', 'collect', 'office', 'self'), true)) {
                $out['book_shipping'] = 'self_pickup';
            }
        }
        if (isset($out['book_ship']) && !isset($out['book_shipping'])) {
            $out['book_shipping'] = strtolower(trim((string) $out['book_ship']));
        }
        if (!empty($out['book_shipping'])) {
            $out['book_shipping'] = $this->_canonical_book_shipping_mode($out['book_shipping']);
        }
        return $out;
    }

    /**
     * Map labels / custom option ids (e.g. "delivery") to canonical book-fulfilment modes.
     */
    private function _canonical_book_shipping_mode($raw)
    {
        $s = strtolower(trim((string) $raw));
        if ($s === '') {
            return '';
        }
        if ($s === 'home_delivery' || $s === 'self_pickup') {
            return $s;
        }
        if (in_array($s, array('delivery', 'home', 'ship', 'courier', 'shipping', 'door_delivery', 'doorstep'), true)) {
            return 'home_delivery';
        }
        if (in_array($s, array('pickup', 'collect', 'self-pickup', 'office', 'self', 'branch'), true)) {
            return 'self_pickup';
        }
        return $s;
    }

    /**
     * @param array $ch pick choice { id, sku?, price_delta?, ... }
     */
    private function _pick_choice_is_book_addon(array $ch)
    {
        $id  = strtolower(trim((string) ($ch['id'] ?? '')));
        $sku = strtolower(trim((string) ($ch['sku'] ?? '')));
        if (in_array($id, array('book', 'book_hardcopy', 'hard_copy', 'hardcopy', 'books', 'hardcopy_books', 'study_books', 'hard-copy'), true)) {
            return true;
        }
        if ($sku === 'book_hardcopy' || strpos($sku, 'book_hard') === 0) {
            return true;
        }
        return false;
    }

    /**
     * Book shipping row (not course access mode).
     *
     * @return string home_delivery|self_pickup|''
     */
    private function _pick_choice_book_ship_mode(array $ch)
    {
        $id  = strtolower(trim((string) ($ch['id'] ?? '')));
        $sku = strtolower(trim((string) ($ch['sku'] ?? '')));
        if ($sku === 'ship_home' || $sku === 'ship_h') {
            return 'home_delivery';
        }
        if ($sku === 'ship_pick' || $sku === 'ship_pickup') {
            return 'self_pickup';
        }
        if (in_array($id, array('home_delivery', 'delivery', 'home', 'courier', 'shipping', 'ship_home', 'door_delivery'), true)) {
            return 'home_delivery';
        }
        if (in_array($id, array('self_pickup', 'pickup', 'self-pickup', 'collect', 'office', 'branch', 'ship_pick'), true)) {
            return 'self_pickup';
        }
        return '';
    }

    private function _pick_choice_price_delta(array $ch)
    {
        foreach (array('price_delta', 'priceDelta', 'price', 'amount') as $k) {
            if (isset($ch[$k]) && is_numeric($ch[$k])) {
                return max(0.0, (float) $ch[$k]);
            }
        }
        return 0.0;
    }

    /**
     * Hard-copy add-ons apply only to shippable products and when the DB (or JSON) says books exist.
     */
    private function _course_supports_hardcopy_checkout(array $c)
    {
        if (storefront_v2_course_row_effective_fulfillment_type($c) === 'digital') {
            return false;
        }
        if ((int) ($c['offer_hardcopy_books'] ?? 0) === 1) {
            return true;
        }
        $raw = isset($c['addon_groups_json']) ? (string) $c['addon_groups_json'] : '';
        if ($raw === '') {
            return false;
        }
        $g = json_decode($raw, true);
        if (!is_array($g) || empty($g)) {
            return false;
        }
        return storefront_v2_course_has_physical_book_in_groups(storefront_v2_sanitize_addon_groups($g));
    }

    /**
     * When offer_hardcopy_books was never synced, infer list price from live JSON.
     */
    private function _course_hardcopy_price_fallback_from_json(array $c)
    {
        $raw = isset($c['addon_groups_json']) ? (string) $c['addon_groups_json'] : '';
        if ($raw === '') {
            return 0.0;
        }
        $g = json_decode($raw, true);
        if (!is_array($g)) {
            return 0.0;
        }
        $d = storefront_v2_derive_offer_columns_from_addon_groups(storefront_v2_sanitize_addon_groups($g));
        return isset($d['price_hardcopy_books']) ? (float) $d['price_hardcopy_books'] : 0.0;
    }

    private function base_price_for($c, $sel)
    {
        if (isset($sel['variant']) && is_array($sel['variant'])) {
            $vp = (float) (isset($sel['variant']['price']) ? $sel['variant']['price'] : 0);
            $vd = (float) (isset($sel['variant']['discount']) ? $sel['variant']['discount'] : 0);
            if ($vp > 0) {
                return max(0.0, $vp - $vd);
            }
        }

        $mode = isset($sel['mode']) ? (string) $sel['mode'] : '';
        $base = isset($c['sale_price']) && (float) $c['sale_price'] > 0
            ? (float) $c['sale_price']
            : (float) $c['online_sale_price'];
        if ($base <= 0) {
            $base = isset($c['mrp']) && (float) $c['mrp'] > 0 ? (float) $c['mrp'] : (float) $c['price_regular'];
        }
        if ($mode === 'live'     && (float) $c['price_delivery_online']    > 0) $base = (float) $c['price_delivery_online'];
        if ($mode === 'recorded' && (float) $c['price_delivery_recording'] > 0) $base = (float) $c['price_delivery_recording'];
        return max(0.0, $base);
    }
}

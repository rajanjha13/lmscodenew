<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('storefront_ensure_schema')) {
    /**
     * Columns on courses + course_orders table + optional general_settings rows for Zoho / storefront gateway.
     */
    function storefront_ensure_schema($CI)
    {
        $db = $CI->db;
        if (!$db->table_exists('courses')) {
            return;
        }
        $cols = array_flip($db->list_fields('courses'));
        if (!isset($cols['sell_online'])) {
            $db->query("ALTER TABLE `courses` ADD `sell_online` TINYINT(1) NOT NULL DEFAULT 0");
        }
        if (!isset($cols['online_sale_price'])) {
            $db->query("ALTER TABLE `courses` ADD `online_sale_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00");
        }
        if (!isset($cols['enroll_batch_ids'])) {
            $db->query("ALTER TABLE `courses` ADD `enroll_batch_ids` TEXT NULL COMMENT 'JSON array of batch ids'");
        }
        $course_extra = array(
            'price_regular' => "DECIMAL(12,2) NOT NULL DEFAULT 0.00",
            'offer_delivery_online' => "TINYINT(1) NOT NULL DEFAULT 0",
            'price_delivery_online' => "DECIMAL(12,2) NOT NULL DEFAULT 0.00",
            'offer_delivery_recording' => "TINYINT(1) NOT NULL DEFAULT 0",
            'price_delivery_recording' => "DECIMAL(12,2) NOT NULL DEFAULT 0.00",
            'offer_hardcopy_books' => "TINYINT(1) NOT NULL DEFAULT 0",
            'price_hardcopy_books' => "DECIMAL(12,2) NOT NULL DEFAULT 0.00",
            'offer_extra_validity' => "TINYINT(1) NOT NULL DEFAULT 0",
            'extra_validity_days' => "INT(11) NOT NULL DEFAULT 0",
            'extra_validity_label' => "VARCHAR(160) NOT NULL DEFAULT ''",
            'price_extra_validity' => "DECIMAL(12,2) NOT NULL DEFAULT 0.00",
        );
        foreach ($course_extra as $col => $ddl) {
            $cold = array_flip($db->list_fields('courses'));
            if (!isset($cold[$col])) {
                $db->query('ALTER TABLE `courses` ADD `' . $col . '` ' . $ddl);
            }
        }

        if (!$db->table_exists('course_orders')) {
            $db->query("CREATE TABLE IF NOT EXISTS `course_orders` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `public_token` VARCHAR(64) NOT NULL,
                `course_id` INT(11) NOT NULL,
                `admin_id` INT(11) NOT NULL DEFAULT 0,
                `buyer_name` VARCHAR(255) NOT NULL,
                `buyer_email` VARCHAR(255) NOT NULL,
                `buyer_mobile` VARCHAR(32) NOT NULL,
                `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `currency` VARCHAR(8) NOT NULL DEFAULT 'INR',
                `gateway` VARCHAR(20) NOT NULL DEFAULT 'razorpay',
                `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
                `razorpay_order_id` VARCHAR(120) DEFAULT NULL,
                `zoho_payment_session_id` VARCHAR(120) DEFAULT NULL,
                `zoho_access_key` VARCHAR(255) DEFAULT NULL,
                `enroll_snapshot` TEXT NULL COMMENT 'JSON array of batch ids at checkout',
                `student_id` INT(11) DEFAULT NULL,
                `transaction_id` VARCHAR(190) DEFAULT NULL,
                `created_at` DATETIME NOT NULL,
                `paid_at` DATETIME DEFAULT NULL,
                `purchase_options` TEXT NULL COMMENT 'JSON selections + breakdown',
                PRIMARY KEY (`id`),
                UNIQUE KEY `public_token` (`public_token`),
                KEY `course_id` (`course_id`),
                KEY `buyer_email` (`buyer_email`(100)),
                KEY `status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        }
        if ($db->table_exists('course_orders')) {
            $co_cols = array_flip($db->list_fields('course_orders'));
            if (!isset($co_cols['purchase_options'])) {
                $db->query("ALTER TABLE `course_orders` ADD `purchase_options` TEXT NULL COMMENT 'JSON selections + breakdown'");
            }
        }

        $keys = array(
            'storefront_payment_gateway' => 'razorpay',
            'razorpay_key_id' => '',
            'razorpay_secret_key' => '',
            'zoho_client_id' => '',
            'zoho_client_secret' => '',
            'zoho_refresh_token' => '',
            'zoho_account_id' => '',
            'zoho_accounts_domain' => 'https://accounts.zoho.in',
            'zoho_payments_host' => 'https://payments.zoho.in',
        );
        foreach ($keys as $k => $def) {
            $row = $CI->db_model->select_data('id', 'general_settings', array('key_text' => $k), 1);
            if (empty($row)) {
                $CI->db_model->insert_data('general_settings', array(
                    'key_text' => $k,
                    'velue_text' => $def,
                ));
            }
        }
    }
}

if (!function_exists('storefront_gs')) {
    function storefront_gs($CI, $key, $default = '')
    {
        $r = $CI->db_model->select_data('velue_text', 'general_settings', array('key_text' => $key), 1);
        if (empty($r)) {
            return $default;
        }
        return trim((string) $r[0]['velue_text']);
    }
}

/**
 * Create a Razorpay order (server-side). Amount is in major units (e.g. INR rupees).
 *
 * @return array{id:string,amount_paise:int,currency:string}
 * @throws Exception on missing keys or API error
 */
if (!function_exists('storefront_razorpay_create_order')) {
    function storefront_razorpay_create_order($CI, $amount_major, $currency, $receipt)
    {
        $key_id = method_exists($CI->common, 'general_settings')
            ? (string) $CI->common->general_settings('razorpay_key_id')
            : '';
        $secret = method_exists($CI->common, 'general_settings')
            ? (string) $CI->common->general_settings('razorpay_secret_key')
            : '';
        if ($key_id === '' || $secret === '') {
            throw new Exception('Razorpay API keys are not configured.');
        }
        $cur = strtoupper(trim((string) $currency));
        if ($cur === '') {
            $cur = 'INR';
        }
        $paise = (int) round((float) $amount_major * 100);
        if ($paise < 1) {
            throw new Exception('Order amount is too small for Razorpay.');
        }
        $receipt = preg_replace('/[^a-zA-Z0-9_\-]/', '_', substr((string) $receipt, 0, 36));
        if ($receipt === '') {
            $receipt = 'rcpt_' . time();
        }
        $ch = curl_init('https://api.razorpay.com/v1/orders');
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_USERPWD        => $key_id . ':' . $secret,
            CURLOPT_HTTPHEADER     => array('Content-Type: application/json'),
            CURLOPT_POSTFIELDS     => json_encode(array(
                'amount'   => $paise,
                'currency' => $cur,
                'receipt'  => $receipt,
            )),
            CURLOPT_TIMEOUT        => 30,
        ));
        $result = curl_exec($ch);
        $err    = curl_error($ch);
        curl_close($ch);
        if ($result === false) {
            throw new Exception('Razorpay request failed: ' . $err);
        }
        $res = json_decode($result, true);
        if (empty($res['id'])) {
            $msg = isset($res['error']['description']) ? (string) $res['error']['description'] : substr($result, 0, 200);
            throw new Exception('Razorpay: ' . $msg);
        }
        return array(
            'id'           => (string) $res['id'],
            'amount_paise' => $paise,
            'currency'     => $cur,
        );
    }
}

if (!function_exists('storefront_resolved_public_url')) {
    /**
     * Canonical storefront base URL (no trailing slash) for payment return URLs,
     * emails, admin preview links, SEO, etc.
     *
     * Order of precedence:
     *   1. Website Builder value (`wb_storefront_public_url` — what the admin saves
     *      under Storefront → Public site URL).
     *   2. Legacy `general_settings.storefront_public_url` (older installs).
     *   3. `wb_get('storefront_public_url', $default)` so schema defaults apply on
     *      fresh installs when neither row exists.
     *
     * @param object      $CI      CodeIgniter instance (controller).
     * @param string      $default Last-resort default when everything is empty (often '').
     */
    function storefront_resolved_public_url($CI, $default = '')
    {
        $CI->load->helper('website_builder');
        $u = '';
        if (function_exists('wb_get_stored')) {
            $u = trim((string) wb_get_stored('storefront_public_url'));
        }
        if ($u === '') {
            $u = trim((string) storefront_gs($CI, 'storefront_public_url', ''));
        }
        if ($u === '' && function_exists('wb_get')) {
            $u = trim((string) wb_get('storefront_public_url', $default));
        }
        if ($u === '') {
            $u = trim((string) $default);
        }
        if ($u === '') {
            return '';
        }
        return rtrim($u, '/');
    }
}

if (!function_exists('storefront_course_enroll_batch_ids')) {
    /** @return int[] */
    function storefront_course_enroll_batch_ids($course_row)
    {
        if (empty($course_row['enroll_batch_ids'])) {
            return array();
        }
        $raw = trim((string) $course_row['enroll_batch_ids']);
        $arr = json_decode($raw, true);
        if (!is_array($arr)) {
            return array();
        }
        $out = array();
        foreach ($arr as $v) {
            $id = (int) $v;
            if ($id > 0) {
                $out[] = $id;
            }
        }
        return array_values(array_unique($out));
    }
}

if (!function_exists('storefront_course_pricing_defaults')) {
    /** @return array */
    function storefront_course_pricing_defaults($course_row)
    {
        $defaults = array(
            'price_regular' => 0,
            'online_sale_price' => 0,
            'offer_delivery_online' => 0,
            'price_delivery_online' => 0,
            'offer_delivery_recording' => 0,
            'price_delivery_recording' => 0,
            'offer_hardcopy_books' => 0,
            'price_hardcopy_books' => 0,
            'offer_extra_validity' => 0,
            'extra_validity_days' => 0,
            'extra_validity_label' => '',
            'price_extra_validity' => 0,
        );
        return array_merge($defaults, is_array($course_row) ? $course_row : array());
    }
}

if (!function_exists('storefront_default_delivery_choice')) {
    /** When both live and recording are sold, default UI selection (online first). */
    function storefront_default_delivery_choice($course_row)
    {
        $c = storefront_course_pricing_defaults($course_row);
        $on = !empty($c['offer_delivery_online']);
        $rec = !empty($c['offer_delivery_recording']);
        if ($on && $rec) {
            return 'online';
        }
        if ($on) {
            return 'online';
        }
        if ($rec) {
            return 'recording';
        }
        return '';
    }
}

if (!function_exists('storefront_compute_checkout_amount')) {
    /**
     * @param string $delivery '', 'online', or 'recording'
     * @param int|bool $opt_books
     * @param int|bool $opt_validity
     * @return array{ok:bool,amount:float,breakdown:array,msg:string,delivery:string}
     */
    function storefront_compute_checkout_amount($course_row, $delivery, $opt_books, $opt_validity, $book_shipping = '')
    {
        $c = storefront_course_pricing_defaults($course_row);
        $delivery = (string) $delivery;
        $on = !empty($c['offer_delivery_online']);
        $rec = !empty($c['offer_delivery_recording']);
        $base = 0.0;
        $used_delivery = '';

        if ($on && $rec) {
            if ($delivery !== 'online' && $delivery !== 'recording') {
                return array(
                    'ok' => false,
                    'amount' => 0.0,
                    'breakdown' => array(),
                    'msg' => 'Select live online or recording-only access.',
                    'delivery' => '',
                );
            }
            $used_delivery = $delivery;
            if ($delivery === 'online') {
                $base = (float) $c['price_delivery_online'];
            } else {
                $base = (float) $c['price_delivery_recording'];
            }
            if ($base <= 0) {
                $base = (float) $c['online_sale_price'];
            }
        } elseif ($on) {
            $used_delivery = 'online';
            $base = (float) $c['price_delivery_online'];
            if ($base <= 0) {
                $base = (float) $c['online_sale_price'];
            }
        } elseif ($rec) {
            $used_delivery = 'recording';
            $base = (float) $c['price_delivery_recording'];
            if ($base <= 0) {
                $base = (float) $c['online_sale_price'];
            }
        } else {
            $base = (float) $c['online_sale_price'];
        }

        if ($base <= 0) {
            return array(
                'ok' => false,
                'amount' => 0.0,
                'breakdown' => array(),
                'msg' => 'Sale price is not set for this course.',
                'delivery' => $used_delivery,
            );
        }

        $lines = array(array('code' => 'course', 'label' => 'Course access', 'amount' => round($base, 2)));
        $total = $base;

        if (!empty($c['offer_hardcopy_books']) && $opt_books) {
            $p = (float) $c['price_hardcopy_books'];
            if ($p > 0) {
                $lines[] = array('code' => 'books', 'label' => 'Hard copy books', 'amount' => round($p, 2));
                $total += $p;
            }
            if (strtolower(trim((string) $book_shipping)) === 'home_delivery') {
                $ship = max(0.0, (float) (isset($c['physical_home_delivery_fee']) ? $c['physical_home_delivery_fee'] : 0));
                if ($ship > 0) {
                    $lines[] = array('code' => 'shipping', 'label' => 'Home delivery', 'amount' => round($ship, 2));
                    $total += $ship;
                }
            }
        }
        if (!empty($c['offer_extra_validity']) && $opt_validity) {
            $p = (float) $c['price_extra_validity'];
            $suffix = trim((string) $c['extra_validity_label']) !== '' ? ' (' . $c['extra_validity_label'] . ')' : '';
            if ($p > 0) {
                $lines[] = array('code' => 'validity', 'label' => 'Extra access' . $suffix, 'amount' => round($p, 2));
                $total += $p;
            }
        }

        return array(
            'ok' => true,
            'amount' => round($total, 2),
            'breakdown' => $lines,
            'msg' => '',
            'delivery' => $used_delivery,
        );
    }
}

if (!function_exists('storefront_course_can_checkout')) {
    function storefront_course_can_checkout($course_row)
    {
        $del = storefront_default_delivery_choice($course_row);
        foreach (array(array(0, 0), array(1, 0), array(0, 1), array(1, 1)) as $combo) {
            $r = storefront_compute_checkout_amount($course_row, $del, $combo[0], $combo[1]);
            if ($r['ok'] && $r['amount'] > 0) {
                return true;
            }
        }
        if (!empty($course_row['offer_delivery_online']) && !empty($course_row['offer_delivery_recording'])) {
            $r2 = storefront_compute_checkout_amount($course_row, 'recording', 0, 0);
            if ($r2['ok'] && $r2['amount'] > 0) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('storefront_shop_book_shipping_modes')) {
    /**
     * Book fulfilment modes enabled for the course (admin storefront settings).
     *
     * @return string[] e.g. ['self_pickup','home_delivery']
     */
    function storefront_shop_book_shipping_modes($course_row)
    {
        $raw = isset($course_row['book_shipping_modes']) ? trim((string) $course_row['book_shipping_modes']) : '';
        if ($raw === '') {
            return array('self_pickup', 'home_delivery');
        }
        $parts = array_map('trim', explode(',', $raw));
        $out = array();
        foreach ($parts as $p) {
            if ($p === 'self_pickup' || $p === 'home_delivery') {
                $out[] = $p;
            }
        }
        $out = array_values(array_unique($out));
        return !empty($out) ? $out : array('self_pickup', 'home_delivery');
    }
}

if (!function_exists('storefront_shop_resolve_book_shipping')) {
    /**
     * Decide book shipping mode for legacy /shop checkout and whether a delivery address is required.
     *
     * @return array{book_shipping:string,needs_address:bool,error?:string}
     */
    function storefront_shop_resolve_book_shipping($course_row, $opt_books, $post_choice)
    {
        $modes = storefront_shop_book_shipping_modes($course_row);
        $has_self = in_array('self_pickup', $modes, true);
        $has_home = in_array('home_delivery', $modes, true);
        if (!$opt_books) {
            return array('book_shipping' => 'none', 'needs_address' => false);
        }
        if ($has_home && !$has_self) {
            return array('book_shipping' => 'home_delivery', 'needs_address' => true);
        }
        if ($has_self && !$has_home) {
            return array('book_shipping' => 'self_pickup', 'needs_address' => false);
        }
        if ($has_self && $has_home) {
            $c = strtolower(trim((string) $post_choice));
            if ($c !== 'home_delivery' && $c !== 'self_pickup') {
                return array('book_shipping' => '', 'needs_address' => false, 'error' => 'Choose self pickup or home delivery for your books.');
            }
            return array(
                'book_shipping' => $c,
                'needs_address' => ($c === 'home_delivery'),
            );
        }
        return array('book_shipping' => 'none', 'needs_address' => false);
    }
}

if (!function_exists('storefront_zoho_refresh_access_token')) {
    /**
     * @return array{ok:bool, access_token?:string, error?:string}
     */
    function storefront_zoho_refresh_access_token($CI)
    {
        $client_id = storefront_gs($CI, 'zoho_client_id');
        $client_secret = storefront_gs($CI, 'zoho_client_secret');
        $refresh = storefront_gs($CI, 'zoho_refresh_token');
        $domain = rtrim(storefront_gs($CI, 'zoho_accounts_domain', 'https://accounts.zoho.in'), '/');
        if ($client_id === '' || $client_secret === '' || $refresh === '') {
            return array('ok' => false, 'error' => 'Zoho OAuth is not configured.');
        }
        $url = $domain . '/oauth/v2/token?refresh_token=' . urlencode($refresh)
            . '&client_id=' . urlencode($client_id)
            . '&client_secret=' . urlencode($client_secret)
            . '&grant_type=refresh_token';
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25,
        ));
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false || $code < 200 || $code >= 300) {
            return array('ok' => false, 'error' => 'Zoho token request failed.');
        }
        $json = json_decode($body, true);
        if (!empty($json['access_token'])) {
            return array('ok' => true, 'access_token' => $json['access_token']);
        }
        return array('ok' => false, 'error' => !empty($json['error']) ? (string) $json['error'] : 'Zoho token invalid response.');
    }
}

if (!function_exists('storefront_zoho_create_payment_session')) {
    /**
     * @return array{ok:bool, access_key?:string, payment_session_id?:string, hosted_url?:string, error?:string}
     */
    function storefront_zoho_create_payment_session($CI, $amount, $currency, $email, $phone, $description, $success_url, $failure_url, $udf1 = '')
    {
        $tok = storefront_zoho_refresh_access_token($CI);
        if (!$tok['ok']) {
            return $tok;
        }
        $host = rtrim(storefront_gs($CI, 'zoho_payments_host', 'https://payments.zoho.in'), '/');
        $account_id = storefront_gs($CI, 'zoho_account_id');
        if ($account_id === '') {
            return array('ok' => false, 'error' => 'Zoho account ID is not set.');
        }
        $digits = preg_replace('/\D+/', '', $phone);
        if ($digits === '') {
            $digits = '9999999999';
        }
        $payload = array(
            'amount' => number_format((float) $amount, 2, '.', ''),
            'currency' => $currency,
            'configurations' => array(
                'hosted_page_parameters' => array(
                    'phone_country_code' => 'IN',
                    'phone' => $digits,
                    'email' => $email,
                    'description' => $description,
                    'success_url' => $success_url,
                    'failure_url' => $failure_url,
                    'udf1' => (string) $udf1,
                ),
            ),
        );
        $url = $host . '/api/v1/payment-sessions?account_id=' . urlencode($account_id);
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => array(
                'Authorization: Zoho-oauthtoken ' . $tok['access_token'],
                'Content-Type: application/json',
            ),
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 40,
        ));
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $json = json_decode($body, true);
        if ($code >= 200 && $code < 300 && !empty($json['access_key'])) {
            return array(
                'ok' => true,
                'access_key' => $json['access_key'],
                'payment_session_id' => !empty($json['payment_session_id']) ? (string) $json['payment_session_id'] : '',
                'hosted_url' => $host . '/hostedpages/' . $json['access_key'],
            );
        }
        $err = is_array($json) && !empty($json['message']) ? (string) $json['message'] : 'Zoho payment session failed.';
        return array('ok' => false, 'error' => $err);
    }
}

if (!function_exists('storefront_fulfill_course_order')) {
    /**
     * Create/update student, assign batches, payment rows. Idempotent if order already paid.
     *
     * @return array{ok:bool, student_id?:int, msg?:string}
     */
    function storefront_fulfill_course_order($CI, $order_id, $transaction_id, $payment_mode)
    {
        storefront_ensure_schema($CI);
        $order_id = (int) $order_id;
        $ord = $CI->db_model->select_data('*', 'course_orders', array('id' => $order_id), 1);
        if (empty($ord)) {
            return array('ok' => false, 'msg' => 'Order not found.');
        }
        $ord = $ord[0];
        if ($ord['status'] === 'paid') {
            return array('ok' => true, 'student_id' => (int) $ord['student_id'], 'msg' => 'Already paid.');
        }
        $course = $CI->db_model->select_data('*', 'courses use index (id)', array('id' => $ord['course_id']), 1);
        if (empty($course)) {
            return array('ok' => false, 'msg' => 'Course missing.');
        }
        $course = $course[0];
        $admin_id = (int) $course['admin_id'];
        $batch_ids = json_decode((string) $ord['enroll_snapshot'], true);
        if (!is_array($batch_ids)) {
            $batch_ids = array();
        }
        $batch_ids = array_values(array_unique(array_map('intval', $batch_ids)));
        if (empty($batch_ids)) {
            return array('ok' => false, 'msg' => 'No batches mapped for this course.');
        }

        $name = trim((string) $ord['buyer_name']);
        $email = trim((string) $ord['buyer_email']);
        $mobile = trim((string) $ord['buyer_mobile']);

        $prevRecd = $CI->db_model->select_data(
            'id as studentId,email as userEmail,name as fullName,enrollment_id as enrollmentId,contact_no as mobile,batch_id as batchId,admin_id as adminId,multi_batch',
            'students use index (id)',
            array('email' => $email),
            1
        );
        $prevMobile = $CI->db_model->select_data('id,email', 'students use index (id)', array('contact_no' => $mobile), 1);
        if (empty($prevRecd) && !empty($prevMobile)) {
            return array('ok' => false, 'msg' => $CI->lang->line('ltr_mobile_already_msg'));
        }

        $siteData = array('word_for_enroll' => $CI->common->enrollWord);
        $student_id = 0;

        if (empty($prevRecd)) {
            $check_users = $CI->db_model->select_data('id', 'users', array('email' => $email), 1);
            if (!empty($check_users)) {
                return array('ok' => false, 'msg' => $CI->lang->line('ltr_email_already_msg'));
            }
            $lastrecord = $CI->db_model->select_data('id', 'students use index (id)', array('admin_id' => $admin_id), 1, array('id', 'desc'), '', '', '', array(array('students.admin_id', 0)));
            $last_id = !empty($lastrecord) ? (int) $lastrecord[0]['id'] : 0;
            $password = $siteData['word_for_enroll'] . $admin_id . $last_id . rand(1000, 5000);
            $enrolid = $siteData['word_for_enroll'] . $admin_id . $last_id . rand(10, 100);
            $data_arr = array(
                'admin_id' => $admin_id,
                'login_status' => 0,
                'name' => $name,
                'email' => $email,
                'batch_id' => $batch_ids[0],
                'added_by' => 'student',
                'status' => 1,
                'enrollment_id' => $enrolid,
                'password' => nex_hash_password($password),
                'admission_date' => date('Y-m-d'),
                'image' => 'student_img.png',
                'contact_no' => $mobile,
                'last_login_app' => date('Y-m-d H:i:s'),
                'payment_status' => 1,
            );
            $data_arr = $CI->security->xss_clean($data_arr);
            $ins = $CI->db_model->insert_data('students', $data_arr);
            if (!$ins) {
                return array('ok' => false, 'msg' => 'Could not create student.');
            }
            $student_id = (int) $ins;
            $title = $CI->db_model->select_data('site_title', 'site_details', '', 1, array('id', 'desc'))[0]['site_title'];
            $subj = $title . '- ' . $CI->lang->line('ltr_credentials');
            $em_msg = $CI->lang->line('ltr_hey') . ' ' . ucwords($name) . ', ' . $CI->lang->line('ltr_congratulation') . ' <br/><br/>' . $CI->lang->line('ltr_successfully_enrolled') . '<br/><br/>' . $CI->lang->line('ltr_login_details') . '<br/><br/> ' . $CI->lang->line('ltr_enrolment_id') . ' : ' . $enrolid . '<br/><br/>' . $CI->lang->line('ltr_password') . ' : ' . $password . '';
            if (method_exists($CI, 'SendMail')) {
                @$CI->SendMail($email, $subj, $em_msg);
            }
        } else {
            $student_id = (int) $prevRecd[0]['studentId'];
            $data_arr = array(
                'name' => $name,
                'batch_id' => $batch_ids[0],
                'added_by' => 'student',
                'status' => 1,
                'contact_no' => $mobile,
                'last_login_app' => date('Y-m-d H:i:s'),
                'payment_status' => 1,
            );
            $data_arr = $CI->security->xss_clean($data_arr);
            $CI->db_model->update_data_limit('students', $data_arr, array('id' => $student_id), 1);
            $tempArray = json_decode((string) $prevRecd[0]['multi_batch'], true);
            if (!is_array($tempArray)) {
                $tempArray = array();
            }
        }

        $payment_recorded = false;
        foreach ($batch_ids as $bid) {
            $bid = (int) $bid;
            if ($bid <= 0) {
                continue;
            }
            $batch_row = $CI->db_model->select_data('*', 'batches use index (id)', array('id' => $bid), 1);
            if (empty($batch_row)) {
                continue;
            }
            $b = $batch_row[0];
            $exists = $CI->db_model->select_data('id', 'sudent_batchs', array('student_id' => $student_id, 'batch_id' => $bid), 1);
            if (empty($exists)) {
                $CI->db_model->insert_data('sudent_batchs', $CI->security->xss_clean(array(
                    'student_id' => $student_id,
                    'batch_id' => $bid,
                    'added_by' => 'student',
                    'admin_id' => (int) $b['admin_id'],
                )));
            }
            if ((int) $b['batch_type'] === 2 && !$payment_recorded) {
                $dup = $CI->db_model->select_data('id', 'student_payment_history', array('student_id' => $student_id, 'batch_id' => $bid, 'transaction_id' => $transaction_id), 1);
                if (empty($dup)) {
                    $CI->db_model->insert_data('student_payment_history', $CI->security->xss_clean(array(
                        'student_id' => $student_id,
                        'batch_id' => $bid,
                        'mode' => $payment_mode,
                        'transaction_id' => $transaction_id,
                        'amount' => $ord['amount'],
                        'admin_id' => (int) $b['admin_id'],
                    )));
                    $payment_recorded = true;
                }
            }
            if (!empty($prevRecd)) {
                $aid = (int) $b['admin_id'];
                if ($aid > 0 && !in_array($aid, $tempArray, true)) {
                    $tempArray[] = $aid;
                }
            }
        }

        if (!empty($prevRecd) && isset($tempArray)) {
            $CI->db_model->update_data_limit('students', array('multi_batch' => json_encode($tempArray)), array('id' => $student_id), 1);
        }

        $CI->db_model->update_data_limit('course_orders', array(
            'status' => 'paid',
            'student_id' => $student_id,
            'transaction_id' => $transaction_id,
            'paid_at' => date('Y-m-d H:i:s'),
        ), array('id' => $order_id), 1);

        return array('ok' => true, 'student_id' => $student_id);
    }
}

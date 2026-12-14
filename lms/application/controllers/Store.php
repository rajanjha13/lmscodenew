<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Public storefront: purchasable courses (sell_online) with Razorpay / Zoho Pay.
 */
class Store extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper(array('language', 'storefront', 'storefront_v2'));
        $this->lang->load('english_lang', 'english');
        storefront_ensure_schema($this);
        storefront_v2_ensure_schema($this);
    }

    private function general_settings($key_text = '')
    {
        $data = $this->db_model->select_data('*', 'general_settings', array('key_text' => $key_text), 1);
        if (empty($data)) {
            return '';
        }
        return $data[0]['velue_text'];
    }

    public function SendMail($tomail = '', $subject = '', $msg = '')
    {
        $frommail = $this->general_settings('smtp_mail');
        $frompwd = $this->general_settings('smtp_pwd');
        $title = $this->db_model->select_data('site_title', 'site_details', '', 1, array('id', 'desc'))[0]['site_title'];
        $this->load->library('email');
        $config = array(
            'protocol' => $this->general_settings('server_type'),
            'smtp_host' => $this->general_settings('smtp_host'),
            'smtp_port' => $this->general_settings('smtp_port'),
            'smtp_user' => $frommail,
            'smtp_pass' => $frompwd,
            'charset' => 'utf-8',
            'mailtype' => 'html',
            'smtp_crypto' => $this->general_settings('smtp_encryption'),
            'newline' => "\r\n",
        );
        $this->email->initialize($config);
        $this->email->from($frommail, $title);
        $this->email->to($tomail);
        $this->email->subject($subject);
        $this->email->message($msg);
        @$this->email->send();
        return true;
    }

    private function front_shell($title, $inner_view, $inner_data = array())
    {
        $inner_data['title'] = $title;
        $inner_data['frontend_details'] = $this->db_model->select_data('*', 'frontend_details', array('id' => '1'), 1);
        $inner_data['courses'] = $this->db_model->select_data('course_name', 'courses use index (id)', array('status' => '1', 'admin_id' => '1'), 5);
        $inner_data['facilities'] = $this->db_model->select_data('title', 'facilities use index (id)', array('status' => '1'), 5);
        $inner_data['site_Details'] = $this->db_model->select_data('*', 'site_details', array('id' => '1'), 1);
        $inner_data['currency_decimal'] = $this->general_settings('currency_decimal_code');
        $this->load->view('common/front_header', $inner_data);
        $this->load->view($inner_view, $inner_data);
        $this->load->view('common/front_footer', $inner_data);
    }

    /**
     * Track recently viewed /shop/course/* ids for on-site recommendations (cookie).
     */
    private function bump_recent_shop_courses($course_id)
    {
        $course_id = (int) $course_id;
        if ($course_id <= 0) {
            return;
        }
        $raw = isset($_COOKIE['nex_shop_recent']) ? preg_replace('~[^0-9,]~', '', (string) $_COOKIE['nex_shop_recent']) : '';
        $ids = array_filter(array_map('intval', explode(',', $raw)));
        array_unshift($ids, $course_id);
        $ids = array_values(array_unique($ids));
        $ids = array_slice($ids, 0, 14);
        $val = implode(',', $ids);
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie('nex_shop_recent', $val, time() + (60 * 86400), '/', '', $secure, false);
        $_COOKIE['nex_shop_recent'] = $val;
    }

    private function shop_recent_ids_from_cookie()
    {
        $raw = isset($_COOKIE['nex_shop_recent']) ? preg_replace('~[^0-9,]~', '', (string) $_COOKIE['nex_shop_recent']) : '';
        $ids = array_filter(array_map('intval', explode(',', $raw)));
        return array_slice(array_values(array_unique($ids)), 0, 24);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function shop_recommended_courses($limit = 8)
    {
        $limit = max(1, min(16, (int) $limit));
        $recent = $this->shop_recent_ids_from_cookie();
        if (empty($recent)) {
            return array();
        }
        $in = implode(',', $recent);
        $meta = $this->db->query(
            "SELECT DISTINCT cat_id, sub_cat_id FROM `courses` WHERE `id` IN ({$in}) AND `status` = 1 AND `sell_online` = 1"
        )->result_array();
        $cat_ids = array();
        $sub_ids = array();
        foreach ((array) $meta as $row) {
            if (!empty($row['cat_id'])) {
                $cat_ids[] = (int) $row['cat_id'];
            }
            if (!empty($row['sub_cat_id'])) {
                $sub_ids[] = (int) $row['sub_cat_id'];
            }
        }
        $cat_ids = array_values(array_unique($cat_ids));
        $sub_ids = array_values(array_unique($sub_ids));

        $picked = array();
        $picked_ids = array();
        $exclude_sql = ' AND c.id NOT IN (' . $in . ')';

        if (!empty($cat_ids) || !empty($sub_ids)) {
            $tax = array();
            if (!empty($cat_ids)) {
                $tax[] = 'c.cat_id IN (' . implode(',', $cat_ids) . ')';
            }
            if (!empty($sub_ids)) {
                $tax[] = 'c.sub_cat_id IN (' . implode(',', $sub_ids) . ')';
            }
            $tax_sql = '(' . implode(' OR ', $tax) . ')';
            $rows = $this->db->query(
                "SELECT c.*, bc.name AS cat_name
                 FROM `courses` c
                 LEFT JOIN `batch_category` bc ON bc.id = c.cat_id
                 WHERE c.status = 1 AND c.sell_online = 1 {$exclude_sql} AND {$tax_sql}
                 ORDER BY c.id DESC
                 LIMIT " . ($limit * 3)
            )->result_array();
            foreach ($rows as $r) {
                $cid = (int) $r['id'];
                if (isset($picked_ids[$cid])) {
                    continue;
                }
                $picked_ids[$cid] = true;
                $picked[] = $r;
                if (count($picked) >= $limit) {
                    return $picked;
                }
            }
        }

        $already = array_merge($recent, array_keys($picked_ids));
        $already = array_values(array_unique(array_filter(array_map('intval', $already))));
        $fill_ex = '';
        if (!empty($already)) {
            $fill_ex = ' AND c.id NOT IN (' . implode(',', $already) . ')';
        }
        $need = $limit - count($picked);
        if ($need <= 0) {
            return $picked;
        }
        $rows = $this->db->query(
            "SELECT c.*, bc.name AS cat_name
             FROM `courses` c
             LEFT JOIN `batch_category` bc ON bc.id = c.cat_id
             WHERE c.status = 1 AND c.sell_online = 1 {$fill_ex}
             ORDER BY c.id DESC
             LIMIT " . ($need * 2)
        )->result_array();
        foreach ($rows as $r) {
            $cid = (int) $r['id'];
            if (isset($picked_ids[$cid])) {
                continue;
            }
            $picked_ids[$cid] = true;
            $picked[] = $r;
            if (count($picked) >= $limit) {
                break;
            }
        }
        return $picked;
    }

    public function index()
    {
        $q = trim((string) $this->input->get('q'));
        $cat = (int) $this->input->get('cat');
        $sub = (int) $this->input->get('sub');
        $sort = strtolower(trim((string) $this->input->get('sort')));
        if ($sort === '') {
            $sort = 'newest';
        }
        $price_min = (float) $this->input->get('price_min');
        $price_max = (float) $this->input->get('price_max');
        $mode = strtolower(trim((string) $this->input->get('mode')));
        $books_only = trim((string) $this->input->get('books')) === '1';

        $where = 'c.status = 1 AND c.sell_online = 1';
        if ($cat > 0) {
            $where .= ' AND c.cat_id = ' . (int) $cat;
        }
        if ($sub > 0 && $this->db->field_exists('sub_cat_id', 'courses')) {
            $where .= ' AND c.sub_cat_id = ' . (int) $sub;
        }
        if ($q !== '') {
            $like = $this->db->escape_like_str($q);
            $where .= " AND (c.course_name LIKE '%{$like}%' OR c.description LIKE '%{$like}%')";
        }
        if ($books_only) {
            $where .= ' AND c.offer_hardcopy_books = 1';
        }
        if ($mode === 'live') {
            $where .= ' AND c.offer_delivery_online = 1';
        } elseif ($mode === 'recorded') {
            $where .= ' AND c.offer_delivery_recording = 1';
        }
        $eff = 'COALESCE(NULLIF(c.sale_price,0), NULLIF(c.online_sale_price,0), 0)';
        if ($price_min > 0) {
            $where .= ' AND ' . $eff . ' >= ' . (float) $price_min;
        }
        if ($price_max > 0) {
            $where .= ' AND ' . $eff . ' <= ' . (float) $price_max;
        }

        $order = 'c.id DESC';
        if ($sort === 'price-asc') {
            $order = 'COALESCE(NULLIF(c.sale_price,0), c.online_sale_price) ASC, c.id DESC';
        } elseif ($sort === 'price-desc') {
            $order = 'COALESCE(NULLIF(c.sale_price,0), c.online_sale_price) DESC, c.id DESC';
        } elseif ($sort === 'name') {
            $order = 'c.course_name ASC';
        }

        $data['shop_courses'] = $this->db->query(
            "SELECT c.*, bc.name AS cat_name
             FROM `courses` c
             LEFT JOIN `batch_category` bc ON bc.id = c.cat_id
             WHERE {$where}
             ORDER BY {$order}"
        )->result_array();
        if (!is_array($data['shop_courses'])) {
            $data['shop_courses'] = array();
        }

        $data['shop_categories'] = $this->db_model->select_data('id,name', 'batch_category', array('status' => 1), '', array('name', 'asc'));
        if (!is_array($data['shop_categories'])) {
            $data['shop_categories'] = array();
        }
        $data['shop_subcategories'] = array();
        if ($this->db->table_exists('batch_subcategory')) {
            $subs = $this->db_model->select_data('id,name,cat_id', 'batch_subcategory', array('status' => 1), '', array('name', 'asc'));
            foreach ((array) $subs as $s) {
                $cid = (int) $s['cat_id'];
                if (!isset($data['shop_subcategories'][$cid])) {
                    $data['shop_subcategories'][$cid] = array();
                }
                $data['shop_subcategories'][$cid][] = $s;
            }
        }

        $data['filter_q'] = $q;
        $data['filter_cat'] = $cat;
        $data['filter_sub'] = $sub;
        $data['filter_sort'] = $sort;
        $data['filter_price_min'] = $price_min;
        $data['filter_price_max'] = $price_max;
        $data['filter_mode'] = $mode;
        $data['filter_books'] = $books_only;
        $data['shop_recommended'] = $this->shop_recommended_courses(8);

        $this->front_shell('Online courses', 'frontend/shop_home', $data);
    }

    public function course($id = 0)
    {
        $id = (int) $id;
        $row = $this->db_model->select_data('*', 'courses use index (id)', array('id' => $id, 'status' => 1, 'sell_online' => 1), 1);
        if (empty($row)) {
            show_404();
        }
        $data['course'] = $row[0];
        $data['cp'] = storefront_course_pricing_defaults($row[0]);
        $data['can_buy'] = storefront_course_can_checkout($row[0]);
        $batch_ids = storefront_course_enroll_batch_ids($row[0]);
        $data['mapped_batches'] = array();
        foreach ($batch_ids as $bid) {
            $b = $this->db_model->select_data('id,batch_name,start_date,end_date,batch_price,batch_offer_price', 'batches use index (id)', array('id' => $bid, 'status' => 1), 1);
            if (!empty($b)) {
                $data['mapped_batches'][] = $b[0];
            }
        }
        $this->bump_recent_shop_courses($id);
        $this->front_shell($row[0]['course_name'], 'frontend/shop_course', $data);
    }

    public function checkout($id = 0)
    {
        $id = (int) $id;
        $row = $this->db_model->select_data('*', 'courses use index (id)', array('id' => $id, 'status' => 1, 'sell_online' => 1), 1);
        if (empty($row)) {
            show_404();
        }
        $batch_ids = storefront_course_enroll_batch_ids($row[0]);
        if (empty($batch_ids)) {
            redirect(base_url('shop/course/' . $id));
        }
        if (!storefront_course_can_checkout($row[0])) {
            redirect(base_url('shop/course/' . $id));
        }
        $this->load->library('session');
        $role = $this->session->userdata('role');
        $uid = (int) $this->session->userdata('uid');
        if ($role !== 'student' || $uid <= 0) {
            redirect(base_url('login?next=' . rawurlencode('shop/checkout/' . $id)));
        }
        $student = $this->db_model->select_data('id,name,email,contact_no', 'students use index (id)', array('id' => $uid, 'status' => 1), 1);
        if (empty($student)) {
            redirect(base_url('login?next=' . rawurlencode('shop/checkout/' . $id)));
        }
        $gateway = storefront_gs($this, 'storefront_payment_gateway', 'razorpay');
        if ($gateway !== 'zoho') {
            $gateway = 'razorpay';
        }
        $data['course'] = $row[0];
        $data['cp'] = storefront_course_pricing_defaults($row[0]);
        $data['default_delivery'] = storefront_default_delivery_choice($row[0]);
        $data['default_quote'] = storefront_compute_checkout_amount($row[0], $data['default_delivery'], 0, 0);
        $data['checkout_gateway'] = $gateway;
        $data['shop_student'] = $student[0];
        $data['shop_book_modes'] = storefront_shop_book_shipping_modes($row[0]);
        $data['mapped_batches'] = array();
        foreach ($batch_ids as $bid) {
            $b = $this->db_model->select_data('id,batch_name', 'batches use index (id)', array('id' => $bid, 'status' => 1), 1);
            if (!empty($b)) {
                $data['mapped_batches'][] = $b[0];
            }
        }
        $this->front_shell('Checkout', 'frontend/shop_checkout', $data);
    }
}

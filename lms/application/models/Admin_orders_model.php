<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin_orders_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * WordPress imports often arrive with mixed encodings.
     * Extracts safe utf8 string.
     */
    private function _safe_utf8($s)
    {
        if ($s === '' || $s === null) return '';
        if (function_exists('mb_check_encoding') && mb_check_encoding($s, 'UTF-8')) return $s;
        if (function_exists('mb_convert_encoding')) {
            $conv = @mb_convert_encoding($s, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
            if ($conv !== false && $conv !== '') return $conv;
        }
        // Last-resort: drop any byte that isn't valid UTF-8.
        return @iconv('UTF-8', 'UTF-8//IGNORE', $s) ?: '';
    }

    /**
     * DataTables 1.10+ sends `draw` in the POST body.
     */
    private function _datatable_draw()
    {
        $raw = $this->input->post('draw');
        if ($raw === null || $raw === '') {
            $raw = $this->input->post('sEcho');
        }
        if (($raw === null || $raw === '') && isset($_POST['draw'])) {
            $raw = $_POST['draw'];
        }
        if (($raw === null || $raw === '') && isset($_POST['sEcho'])) {
            $raw = $_POST['sEcho'];
        }
        $d = (int) $raw;
        if ($d < 1 && $this->input->raw_input_stream !== '') {
            $ct = isset($_SERVER['CONTENT_TYPE']) ? (string) $_SERVER['CONTENT_TYPE'] : '';
            if (stripos($ct, 'application/x-www-form-urlencoded') !== false) {
                $parsed = array();
                parse_str($this->input->raw_input_stream, $parsed);
                if (isset($parsed['draw'])) {
                    $d = (int) $parsed['draw'];
                } elseif (isset($parsed['sEcho'])) {
                    $d = (int) $parsed['sEcho'];
                }
            }
        }
        return $d > 0 ? $d : 1;
    }

    private function _sales_filters_to_where()
    {
        $where = "1=1";
        $status   = trim((string) $this->input->post('status'));
        $delivery = trim((string) $this->input->post('delivery_mode'));
        $from     = trim((string) $this->input->post('from_date'));
        $to       = trim((string) $this->input->post('to_date'));
        $q        = trim((string) $this->input->post('q'));
        if ($status   !== '') $where .= " AND o.status="        . $this->db->escape($status);
        if ($delivery !== '') $where .= " AND o.delivery_mode=" . $this->db->escape($delivery);
        if ($from     !== '') $where .= " AND o.created_at >= " . $this->db->escape($from . ' 00:00:00');
        if ($to       !== '') $where .= " AND o.created_at <= " . $this->db->escape($to   . ' 23:59:59');
        if ($q        !== '') {
            $qe = $this->db->escape_like_str($q);
            $where .= " AND (o.order_no LIKE '%{$qe}%' OR o.email LIKE '%{$qe}%' OR o.name LIKE '%{$qe}%' OR o.phone LIKE '%{$qe}%')";
        }
        return $where;
    }

    /**
     * Shared orders query for admin list + legacy DataTables endpoint.
     */
    private function _sales_orders_fetch_raw($start, $length, &$total, &$filtered)
    {
        $total    = 0;
        $filtered = 0;
        $where    = $this->_sales_filters_to_where();
        $row_total = $this->db->query("SELECT COUNT(*) AS n FROM orders o")->row_array();
        $row_filt  = $this->db->query("SELECT COUNT(*) AS n FROM orders o WHERE $where")->row_array();
        $total     = (int) ($row_total['n'] ?? 0);
        $filtered  = (int) ($row_filt['n']  ?? 0);

        $cols = $this->db->list_fields('orders');
        $has_delivery = in_array('delivery_mode', $cols, true);
        $has_order_items = $this->db->table_exists('order_items');
        $items_sub = $has_order_items
            ? '(SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id)'
            : '0';

        $start  = (int) $start;
        $length = (int) $length;
        return $this->db->query("
            SELECT o.id, o.order_no, o.created_at, o.name, o.email,
                   " . ($has_delivery ? 'o.delivery_mode' : "'none' AS delivery_mode") . ",
                   o.status, o.total,
                   " . $items_sub . " AS items_count
            FROM orders o
            WHERE $where
            ORDER BY o.created_at DESC
            LIMIT $start, $length
        ")->result_array();
    }

    private function _sales_orders_compile_items_html(array $orders)
    {
        if (empty($orders)) return array();
        $order_ids = array_map(function ($o) { return (int) $o['id']; }, $orders);
        $ids_in = implode(',', $order_ids);

        // Fetch items
        $items = $this->db->query("
            SELECT id, order_id, course_name
            FROM order_items
            WHERE order_id IN ($ids_in)
            ORDER BY id ASC
        ")->result_array();

        $item_ids = array();
        $items_by_order = array();
        foreach ($items as $it) {
            $item_ids[] = (int) $it['id'];
            $items_by_order[(int) $it['order_id']][] = $it;
        }

        // Fetch addons
        $addons_by_item = array();
        if (!empty($item_ids)) {
            $addons_in = implode(',', $item_ids);
            $addons = $this->db->query("
                SELECT order_item_id, label
                FROM order_addons
                WHERE order_item_id IN ($addons_in)
                ORDER BY id ASC
            ")->result_array();
            foreach ($addons as $ad) {
                $addons_by_item[(int) $ad['order_item_id']][] = $this->_safe_utf8((string)$ad['label']);
            }
        }

        $compiled = array();
        foreach ($orders as $o) {
            $oid = (int) $o['id'];
            $lines = array();
            $plain_lines = array();
            if (isset($items_by_order[$oid])) {
                foreach ($items_by_order[$oid] as $it) {
                    $c_name = $this->_safe_utf8((string)$it['course_name']);
                    $ads = isset($addons_by_item[(int) $it['id']]) ? $addons_by_item[(int) $it['id']] : array();
                    if (!empty($ads)) {
                        $lines[] = '<strong>' . html_escape($c_name) . '</strong><br/><small class="text-muted" style="padding-left:8px; display:inline-block;">+ ' . implode('<br/>+ ', array_map('html_escape', $ads)) . '</small>';
                        $plain_lines[] = $c_name . ' (' . implode(', ', $ads) . ')';
                    } else {
                        $lines[] = '<strong>' . html_escape($c_name) . '</strong>';
                        $plain_lines[] = $c_name;
                    }
                }
            }
            $compiled[$oid] = array(
                'html' => !empty($lines) ? implode('<br/>', $lines) : '—',
                'plain' => !empty($plain_lines) ? implode('; ', $plain_lines) : '—'
            );
        }
        return $compiled;
    }

    public function sales_orders_feed()
    {
        try {
            $this->load->helper(array('storefront_v2'));
            if (function_exists('storefront_v2_ensure_schema')) {
                storefront_v2_ensure_schema($this);
            }
            if (!$this->db->table_exists('orders')) {
                echo json_encode(array(
                    'ok' => true, 'page' => 1, 'per_page' => 25, 'total' => 0, 'filtered' => 0, 'page_count' => 1, 'rows' => array(),
                ));
                return;
            }
            $page = (int) ($this->input->post('page') ?: $this->input->get('page'));
            $per  = (int) ($this->input->post('per_page') ?: $this->input->get('per_page'));
            if ($page < 1) {
                $page = 1;
            }
            if ($per < 1) {
                $per = 25;
            }
            if ($per > 100) {
                $per = 100;
            }
            $start = ($page - 1) * $per;
            $total = 0;
            $filtered = 0;
            $rows = $this->_sales_orders_fetch_raw($start, $per, $total, $filtered);
            $items_compiled = $this->_sales_orders_compile_items_html($rows);
            $out = array();
            foreach ($rows as $r) {
                $st = strtolower((string) ($r['status'] ?? 'pending'));
                $nm = $this->_safe_utf8((string) ($r['name']  ?? ''));
                $em = $this->_safe_utf8((string) ($r['email'] ?? ''));
                $on = $this->_safe_utf8((string) ($r['order_no'] ?? ''));
                $ca = (string) ($r['created_at'] ?? '');
                $oid = (int)$r['id'];
                $out[] = array(
                    'order_no'       => $on,
                    'created_at'     => $ca,
                    'created_label'  => $ca !== '' ? date('d M Y H:i', strtotime($ca)) : '—',
                    'buyer_name'     => $nm,
                    'buyer_email'    => $em,
                    'items_count'    => (int) ($r['items_count'] ?? 0),
                    'items_html'     => isset($items_compiled[$oid]) ? $items_compiled[$oid]['html'] : html_escape((string) ($r['items_count'] ?? 0)),
                    'delivery_mode'  => (string) ($r['delivery_mode'] ?? 'none'),
                    'status'         => $st,
                    'total'          => round((float) ($r['total'] ?? 0), 2),
                );
            }
            $page_count = $per > 0 ? (int) ceil(max(0, $filtered) / $per) : 1;
            if ($page_count < 1) {
                $page_count = 1;
            }
            echo json_encode(array(
                'ok'         => true,
                'page'       => $page,
                'per_page'   => $per,
                'total'      => $total,
                'filtered'   => $filtered,
                'page_count' => $page_count,
                'rows'       => $out,
            ));
        } catch (Exception $e) {
            echo json_encode(array('ok' => false, 'error' => $e->getMessage()));
        }
    }

    public function sales_orders_table()
    {
        // Always reply with valid JSON.
        header('Content-Type: application/json; charset=utf-8');
        $draw = $this->_datatable_draw();

        try {
            $this->load->helper(array('storefront_v2'));
            if (function_exists('storefront_v2_ensure_schema')) storefront_v2_ensure_schema($this);
            if (!$this->db->table_exists('orders')) {
                echo json_encode(array('draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => array()));
                return;
            }
            $start  = max(0, (int) $this->input->post('start'));
            $length = max(1, min(100, (int) $this->input->post('length')));
            $total = 0;
            $filtered = 0;
            $rows = $this->_sales_orders_fetch_raw($start, $length, $total, $filtered);

            $status_class = array(
                'paid'      => 'badge-success',
                'pending'   => 'badge-warning',
                'failed'    => 'badge-danger',
                'cancelled' => 'badge-dark',
                'refunded'  => 'badge-info',
            );

            $data = array();
            foreach ($rows as $r) {
                $st  = strtolower((string) ($r['status'] ?? 'pending'));
                $cls = $status_class[$st] ?? 'badge-secondary';
                $nm  = $this->_safe_utf8((string) ($r['name']  ?? ''));
                $em  = $this->_safe_utf8((string) ($r['email'] ?? ''));
                $on  = $this->_safe_utf8((string) ($r['order_no'] ?? ''));
                $data[] = array(
                    '<a href="' . base_url('admin/sales-order/' . urlencode($on)) . '"><strong>' . html_escape($on) . '</strong></a>',
                    $r['created_at'] ? date('d M Y H:i', strtotime((string) $r['created_at'])) : '—',
                    ($nm !== '' ? html_escape($nm) : '<span class="text-muted">guest</span>')
                        . ($em !== '' ? '<br/><small class="text-muted">' . html_escape($em) . '</small>' : ''),
                    (int) $r['items_count'],
                    html_escape((string) ($r['delivery_mode'] ?? 'none')),
                    '<span class="badge ' . $cls . '">' . html_escape(strtoupper($st)) . '</span>',
                    '₹ ' . number_format((float) $r['total'], 2),
                    '<a class="btn btn-xs btn-outline-primary" href="' . base_url('admin/sales-order/' . urlencode($on)) . '">View</a> '
                        . '<a class="btn btn-xs btn-outline-secondary" target="_blank" href="' . base_url('admin/sales-invoice/' . urlencode($on)) . '">Invoice</a>',
                );
            }

            $payload = array('draw' => $draw, 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data);
            $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
            if ($json === false) {
                $json = json_encode(array(
                    'draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0,
                    'data' => array(), 'error' => 'json_encode failed: ' . json_last_error_msg(),
                ));
            }
            echo $json;
        } catch (Throwable $e) {
            log_message('error', 'sales_orders_table failed: ' . $e->getMessage());
            echo json_encode(array(
                'draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0,
                'data' => array(), 'error' => $e->getMessage(),
            ));
        }
    }

    public function sales_deliveries_table()
    {
        header('Content-Type: application/json; charset=utf-8');
        $draw = $this->_datatable_draw();
        try {
            $this->load->helper(array('storefront_v2'));
            if (!$this->db->table_exists('orders') || !$this->db->table_exists('order_shipping')) {
                echo json_encode(array('draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => array()));
                return;
            }
            $start  = max(0, (int) $this->input->post('start'));
            $length = max(1, min(100, (int) $this->input->post('length')));
            $where  = $this->_sales_filters_to_where();

            $row_total = $this->db->query("SELECT COUNT(*) AS n FROM orders o WHERE o.delivery_mode='home_delivery' AND o.status='paid'")->row_array();
            $row_filt  = $this->db->query("SELECT COUNT(*) AS n FROM orders o WHERE $where")->row_array();
            $total     = (int) ($row_total['n'] ?? 0);
            $filtered  = (int) ($row_filt['n']  ?? 0);

            $rows = $this->db->query("
                SELECT o.id, o.order_no, o.created_at, o.name, o.email, o.total,
                       sh.address_line1, sh.address_line2, sh.city, sh.state, sh.pincode
                FROM orders o
                LEFT JOIN order_shipping sh ON sh.order_id = o.id
                WHERE $where
                ORDER BY o.created_at DESC
                LIMIT $start, $length
            ")->result_array();

            $items_compiled = $this->_sales_orders_compile_items_html($rows);

            $data = array();
            foreach ($rows as $r) {
                $nm = $this->_safe_utf8((string) ($r['name']  ?? ''));
                $em = $this->_safe_utf8((string) ($r['email'] ?? ''));
                $on = $this->_safe_utf8((string) ($r['order_no'] ?? ''));
                $oid = (int)$r['id'];
                $addr = trim(implode(', ', array_filter(array(
                    $this->_safe_utf8((string) ($r['address_line1'] ?? '')),
                    $this->_safe_utf8((string) ($r['address_line2'] ?? '')),
                ))));
                $data[] = array(
                    '<a href="' . base_url('admin/sales-order/' . urlencode($on)) . '"><strong>' . html_escape($on) . '</strong></a>',
                    $r['created_at'] ? date('d M Y H:i', strtotime((string) $r['created_at'])) : '—',
                    html_escape($nm) . '<br/><small class="text-muted">' . html_escape($em) . '</small>',
                    isset($items_compiled[$oid]) ? $items_compiled[$oid]['html'] : '—',
                    html_escape($addr),
                    html_escape($this->_safe_utf8((string) ($r['city'] ?? ''))) . ', '
                        . html_escape($this->_safe_utf8((string) ($r['state'] ?? ''))) . ' — '
                        . html_escape((string) ($r['pincode'] ?? '')),
                    '₹ ' . number_format((float) $r['total'], 2),
                    '<a class="btn btn-xs btn-outline-primary" href="' . base_url('admin/sales-order/' . urlencode($on)) . '">View</a>',
                );
            }

            $json = json_encode(array(
                'draw' => $draw, 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data,
            ), JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
            if ($json === false) {
                $json = json_encode(array(
                    'draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0,
                    'data' => array(), 'error' => 'json_encode failed: ' . json_last_error_msg(),
                ));
            }
            echo $json;
        } catch (Throwable $e) {
            log_message('error', 'sales_deliveries_table failed: ' . $e->getMessage());
            echo json_encode(array(
                'draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0,
                'data' => array(), 'error' => $e->getMessage(),
            ));
        }
    }

    public function sales_orders_export()
    {
        $this->load->helper(array('storefront_v2'));
        // Allow the GET-friendly export to share the POST filter helper.
        foreach (array('status','delivery_mode','from_date','to_date','q','scope') as $k) {
            $_POST[$k] = $this->input->get($k);
        }
        $where = $this->_sales_filters_to_where();
        $scope = (string) $this->input->get('scope');
        if (!$this->db->table_exists('orders')) { show_404(); return; }

        $rows = $this->db->query("
            SELECT o.id, o.order_no, o.created_at, o.status, o.delivery_mode,
                   o.name, o.email, o.phone,
                   o.subtotal, o.discount, o.tax, o.total, o.gateway, o.gateway_payment_id,
                   sh.recipient_name, sh.address_line1, sh.address_line2, sh.city, sh.state, sh.pincode, sh.courier, sh.tracking_no
            FROM orders o
            LEFT JOIN order_shipping sh ON sh.order_id = o.id
            WHERE $where
            ORDER BY o.created_at DESC
            LIMIT 10000
        ")->result_array();

        $items_compiled = $this->_sales_orders_compile_items_html($rows);

        $filename = 'orders_' . ($scope ? $scope . '_' : '') . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fputcsv($out, array('Order #','Date','Status','Delivery','Buyer','Email','Phone','Products / Addons','Subtotal','Discount','Tax','Total','Gateway','Payment ID','Ship name','Address1','Address2','City','State','Pincode','Courier','Tracking'));
        foreach ($rows as $r) {
            $products_plain = isset($items_compiled[(int)$r['id']]) ? $items_compiled[(int)$r['id']]['plain'] : '—';
            fputcsv($out, array(
                $r['order_no'], $r['created_at'], $r['status'], $r['delivery_mode'],
                $r['name'], $r['email'], $r['phone'],
                $products_plain,
                $r['subtotal'], $r['discount'], $r['tax'], $r['total'], $r['gateway'], $r['gateway_payment_id'],
                $r['recipient_name'], $r['address_line1'], $r['address_line2'], $r['city'], $r['state'], $r['pincode'],
                $r['courier'], $r['tracking_no']
            ));
        }
        fclose($out);
        exit;
    }
}

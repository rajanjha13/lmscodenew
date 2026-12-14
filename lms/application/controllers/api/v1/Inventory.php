<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/Api_v1_Controller.php';

/**
 * Inventory companion app API.
 *
 * Isolated from student/storefront auth. It accepts only active LMS admins,
 * issues hashed 30-day device tokens, and exposes confirmed physical orders.
 */
class Inventory extends Api_v1_Controller
{
    private $inventoryAdmin = null;
    private $bearer = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Inventory_model', 'inventory');
    }

    private function schema_ready()
    {
        foreach (array('inventory_items','inventory_course_items','inventory_order_fulfilments','inventory_stock_movements','inventory_api_tokens','inventory_login_attempts') as $table) {
            if (!$this->db->table_exists($table)) return false;
        }
        return true;
    }

    private function token_from_request()
    {
        $header = '';
        if (!empty($_SERVER['HTTP_AUTHORIZATION'])) $header = (string) $_SERVER['HTTP_AUTHORIZATION'];
        elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) $header = (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        elseif (function_exists('apache_request_headers')) {
            foreach ((array) apache_request_headers() as $k=>$v) if (strcasecmp($k,'Authorization')===0) { $header=(string)$v; break; }
        }
        return preg_match('/^Bearer\s+(.+)$/i', trim($header), $m) ? trim($m[1]) : '';
    }

    private function require_inventory_admin()
    {
        if (!$this->schema_ready()) $this->fail('inventory_unavailable','Inventory service is not initialized.',503);
        $this->bearer = $this->token_from_request();
        if ($this->bearer === '') $this->fail('unauthorized','Sign in to continue.',401);
        $this->inventoryAdmin = $this->inventory->admin_for_token($this->bearer);
        if (!$this->inventoryAdmin) $this->fail('unauthorized','Your session has expired. Sign in again.',401);
        $this->inventoryAdmin['effective_admin_id'] = (int)$this->inventoryAdmin['parent_id'] > 0
            ? (int)$this->inventoryAdmin['parent_id'] : (int)$this->inventoryAdmin['id'];
        return $this->inventoryAdmin;
    }

    private function method($expected)
    {
        if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== strtoupper($expected)) {
            $this->fail('method_not_allowed','Method not allowed.',405);
        }
    }

    private function valid_date($raw, $required=false)
    {
        $v = trim((string)$raw);
        if ($v === '' && !$required) return '';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$v) || date('Y-m-d',strtotime($v)) !== $v) {
            $this->fail('invalid_date','Use dates in YYYY-MM-DD format.',422);
        }
        return $v;
    }

    public function login()
    {
        $this->method('POST');
        if (!$this->schema_ready()) $this->fail('inventory_unavailable','Inventory service is not initialized.',503);
        $email = strtolower(trim((string)$this->input_param('email','')));
        $password = (string)$this->input_param('password','');
        $device = trim((string)$this->input_param('device_name','Android inventory app'));
        if ($email === '' || $password === '') $this->fail('missing_fields','Email and password are required.',422);
        $ip = (string)$this->input->ip_address();
        if ($this->inventory->login_guard_blocked($email,$ip)) $this->fail('too_many_attempts','Too many attempts. Try again in 15 minutes.',429);
        $user = $this->inventory->authenticate_admin($email,$password);
        if (!$user) {
            $this->inventory->record_login_failure($email,$ip);
            usleep(250000);
            $this->fail('invalid_credentials','Invalid admin email or password.',401);
        }
        $this->inventory->clear_login_failures($email,$ip);
        $token = $this->inventory->issue_token((int)$user['id'],$device);
        $this->ok(array(
            'token'=>$token,
            'expires_in_days'=>30,
            'admin'=>array('id'=>(int)$user['id'],'name'=>(string)$user['name'],'email'=>(string)$user['email']),
        ));
    }

    public function logout()
    {
        $this->method('POST');
        $this->require_inventory_admin();
        $this->inventory->revoke_token($this->bearer);
        $this->ok(array('signed_out'=>true));
    }

    public function bootstrap()
    {
        $admin = $this->require_inventory_admin();
        $aid = (int)$admin['effective_admin_id'];
        $this->ok(array(
            'admin'=>array('id'=>(int)$admin['id'],'name'=>(string)$admin['name'],'email'=>(string)$admin['email']),
            'dashboard'=>$this->inventory->dashboard($aid),
            'courses'=>$this->inventory->courses($aid),
        ));
    }

    public function items()
    {
        $admin = $this->require_inventory_admin();
        $this->ok(array('items'=>$this->inventory->items((int)$admin['effective_admin_id'])));
    }

    public function item_save()
    {
        $this->method('POST');
        $admin = $this->require_inventory_admin();
        $result = $this->inventory->save_item((int)$admin['effective_admin_id'],(int)$admin['id'],$this->json_input());
        if (empty($result['ok'])) $this->fail('save_failed',(string)($result['message'] ?? 'Could not save item.'),422);
        $this->ok($result);
    }

    public function item_adjust($id=null)
    {
        $this->method('POST');
        $admin = $this->require_inventory_admin();
        $result = $this->inventory->adjust_stock((int)$admin['effective_admin_id'],(int)$admin['id'],(int)$id,(int)$this->input_param('delta',0),(string)$this->input_param('notes',''));
        if (empty($result['ok'])) $this->fail('adjust_failed',(string)($result['message'] ?? 'Could not adjust stock.'),422);
        $this->ok($result);
    }

    public function item_archive($id=null)
    {
        $this->method('POST');
        $admin = $this->require_inventory_admin();
        if (!$this->inventory->archive_item((int)$admin['effective_admin_id'],(int)$id)) $this->fail('not_found','Item not found.',404);
        $this->ok(array('archived'=>true));
    }

    private function feed($mode)
    {
        $this->require_inventory_admin();
        $status = strtolower(trim((string)$this->query_param('status','pending')));
        if (!in_array($status,array('pending','done','all'),true)) $status='pending';
        $filters = array(
            'status'=>$status,
            'from'=>$this->valid_date($this->query_param('from','')),
            'to'=>$this->valid_date($this->query_param('to','')),
            'q'=>substr(trim((string)$this->query_param('q','')),0,120),
            'limit'=>(int)$this->query_param('limit',30),
            'offset'=>(int)$this->query_param('offset',0),
        );
        $page = $this->inventory->orders_feed($mode,$filters);
        $this->output->set_header('Cache-Control: private, no-store, max-age=0');
        $this->ok(array(
            'orders'=>$page['orders'],
            'pagination'=>array(
                'limit'=>(int)$page['limit'],
                'offset'=>(int)$page['offset'],
                'has_more'=>(bool)$page['has_more'],
                'next_offset'=>(int)$page['offset'] + count($page['orders']),
            ),
            'filters'=>$filters,
        ));
    }

    public function pickups() { $this->feed('self_pickup'); }
    public function deliveries() { $this->feed('home_delivery'); }

    public function order($id=null)
    {
        $this->require_inventory_admin();
        $order = $this->inventory->order_detail((int)$id);
        if (!$order) $this->fail('not_found','Confirmed physical order not found.',404);
        $this->ok($order);
    }

    public function pickup_complete($id=null)
    {
        $this->method('POST');
        $admin = $this->require_inventory_admin();
        $result = $this->inventory->fulfil_order((int)$id,'self_pickup',(int)$admin['id'],(string)$this->input_param('notes',''));
        if (empty($result['ok'])) $this->fail('pickup_failed',(string)($result['message'] ?? 'Could not complete pickup.'),422);
        $this->ok($result);
    }

    public function delivery_dispatch($id=null)
    {
        $this->method('POST');
        $admin = $this->require_inventory_admin();
        $result = $this->inventory->fulfil_order((int)$id,'home_delivery',(int)$admin['id'],(string)$this->input_param('notes',''));
        if (empty($result['ok'])) $this->fail('dispatch_failed',(string)($result['message'] ?? 'Could not mark dispatched.'),422);
        $this->ok($result);
    }

    public function delivery_bulk_dispatch()
    {
        $this->method('POST');
        $admin = $this->require_inventory_admin();
        $body = $this->json_input();
        $ids = array();
        if (!empty($body['order_ids']) && is_array($body['order_ids'])) {
            foreach ($body['order_ids'] as $id) if ((int)$id>0) $ids[(int)$id]=(int)$id;
            $ids = array_values($ids);
        } else {
            $from = $this->valid_date($body['from'] ?? '',true);
            $to = $this->valid_date($body['to'] ?? '',true);
            if ($from>$to) $this->fail('invalid_range','From date cannot be after to date.',422);
            $ids = $this->inventory->pending_delivery_ids($from,$to,500);
        }
        if (!$ids) $this->fail('nothing_to_dispatch','No pending confirmed home-delivery orders matched.',422);
        if (count($ids)>500) $this->fail('too_many_orders','Process at most 500 orders at a time.',422);
        $done=array(); $failed=array(); $notes=(string)($body['notes'] ?? 'Bulk dispatch');
        foreach ($ids as $order_id) {
            $r=$this->inventory->fulfil_order((int)$order_id,'home_delivery',(int)$admin['id'],$notes);
            if (!empty($r['ok'])) $done[]=(int)$order_id;
            else $failed[]=array('order_id'=>(int)$order_id,'message'=>(string)($r['message'] ?? 'Failed'));
        }
        $this->ok(array('dispatched_count'=>count($done),'dispatched_order_ids'=>$done,'failed'=>$failed));
    }
}

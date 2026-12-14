<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Inventory_model extends CI_Model
{
    public function login_guard_blocked($email, $ip)
    {
        $cutoff = date('Y-m-d H:i:s', time() - 900);
        $hash = hash('sha256', strtolower(trim((string) $email)));
        $row = $this->db->query(
            "SELECT COUNT(*) AS n FROM inventory_login_attempts WHERE email_hash=? AND ip_address=? AND attempted_at>=?",
            array($hash, (string) $ip, $cutoff)
        )->row_array();
        return (int) ($row['n'] ?? 0) >= 5;
    }

    public function record_login_failure($email, $ip)
    {
        $this->db->insert('inventory_login_attempts', array(
            'email_hash' => hash('sha256', strtolower(trim((string) $email))),
            'ip_address' => substr((string) $ip, 0, 45),
        ));
        if (mt_rand(1, 20) === 1) {
            $this->db->query("DELETE FROM inventory_login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 2 DAY)");
        }
    }

    public function clear_login_failures($email, $ip)
    {
        $this->db->where('email_hash', hash('sha256', strtolower(trim((string) $email))))
            ->where('ip_address', substr((string) $ip, 0, 45))
            ->delete('inventory_login_attempts');
    }

    public function authenticate_admin($email, $password)
    {
        return $this->db->select('id,name,email,role,status,parent_id,super_admin')
            ->from('users')
            ->where('email', trim((string) $email))
            ->where('password', md5((string) $password))
            ->where('role', 1)
            ->where('status', 1)
            ->limit(1)->get()->row_array();
    }

    public function issue_token($user_id, $device_name)
    {
        $plain = bin2hex(random_bytes(32));
        $this->db->insert('inventory_api_tokens', array(
            'user_id' => (int) $user_id,
            'token_hash' => hash('sha256', $plain),
            'device_name' => substr(trim((string) $device_name), 0, 160),
            'expires_at' => date('Y-m-d H:i:s', strtotime('+30 days')),
        ));
        return $plain;
    }

    public function admin_for_token($plain)
    {
        $row = $this->db->query(
            "SELECT t.id AS token_id,u.id,u.name,u.email,u.parent_id,u.super_admin
             FROM inventory_api_tokens t JOIN users u ON u.id=t.user_id
             WHERE t.token_hash=? AND t.revoked_at IS NULL AND t.expires_at>NOW()
               AND u.role=1 AND u.status=1 LIMIT 1",
            array(hash('sha256', (string) $plain))
        )->row_array();
        if ($row) {
            $this->db->where('id', (int) $row['token_id'])->update('inventory_api_tokens', array('last_used_at' => date('Y-m-d H:i:s')));
        }
        return $row;
    }

    public function revoke_token($plain)
    {
        return $this->db->where('token_hash', hash('sha256', (string) $plain))
            ->update('inventory_api_tokens', array('revoked_at' => date('Y-m-d H:i:s')));
    }

    public function dashboard($admin_id)
    {
        $items = $this->db->query(
            "SELECT COUNT(*) AS total, COALESCE(SUM(current_stock<=low_stock_threshold),0) AS low
             FROM inventory_items WHERE admin_id=? AND is_active=1", array((int) $admin_id)
        )->row_array();
        $physical = $this->db->query(
            "SELECT
               COALESCE(SUM(o.delivery_mode='self_pickup' AND f.id IS NULL AND sh.delivered_at IS NULL),0) AS pickup_pending,
               COALESCE(SUM(o.delivery_mode='home_delivery' AND f.id IS NULL AND sh.shipped_at IS NULL),0) AS delivery_pending
             FROM orders o
             LEFT JOIN order_shipping sh ON sh.order_id=o.id
             LEFT JOIN inventory_order_fulfilments f ON f.order_id=o.id
             WHERE o.status='paid' AND o.delivery_mode IN ('self_pickup','home_delivery')"
        )->row_array();
        return array(
            'items' => (int) ($items['total'] ?? 0),
            'low_stock' => (int) ($items['low'] ?? 0),
            'pickup_pending' => (int) ($physical['pickup_pending'] ?? 0),
            'delivery_pending' => (int) ($physical['delivery_pending'] ?? 0),
        );
    }

    public function courses($admin_id)
    {
        return $this->db->select('id,course_name,status,fulfillment_type')
            ->from('courses')->where('admin_id', (int) $admin_id)
            ->order_by('status', 'DESC')->order_by('course_name', 'ASC')->get()->result_array();
    }

    public function items($admin_id)
    {
        $rows = $this->db->query(
            "SELECT i.*,
               COALESCE((SELECT SUM(oi.qty*m.qty_per_order)
                 FROM inventory_course_items m
                 JOIN order_items oi ON oi.course_id=m.course_id
                 JOIN orders o ON o.id=oi.order_id
                 LEFT JOIN order_shipping sh ON sh.order_id=o.id
                 LEFT JOIN inventory_order_fulfilments f ON f.order_id=o.id
                 WHERE m.inventory_item_id=i.id AND o.status='paid'
                   AND o.delivery_mode IN ('self_pickup','home_delivery')
                   AND DATE(o.created_at)>=i.track_orders_from
                   AND f.id IS NULL
                   AND ((o.delivery_mode='self_pickup' AND sh.delivered_at IS NULL)
                     OR (o.delivery_mode='home_delivery' AND sh.shipped_at IS NULL))),0) AS reserved_stock
             FROM inventory_items i WHERE i.admin_id=? AND i.is_active=1 ORDER BY i.name",
            array((int) $admin_id)
        )->result_array();
        if (!$rows) return array();
        $ids = array_map(function ($r) { return (int) $r['id']; }, $rows);
        $maps = $this->db->query(
            "SELECT m.inventory_item_id,m.course_id,m.qty_per_order,c.course_name
             FROM inventory_course_items m JOIN courses c ON c.id=m.course_id
             WHERE m.inventory_item_id IN (" . implode(',', $ids) . ") ORDER BY c.course_name"
        )->result_array();
        $by = array();
        foreach ($maps as $m) $by[(int) $m['inventory_item_id']][] = $m;
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['current_stock'] = (int) $row['current_stock'];
            $row['low_stock_threshold'] = (int) $row['low_stock_threshold'];
            $row['reserved_stock'] = (int) $row['reserved_stock'];
            $row['available_stock'] = $row['current_stock'] - $row['reserved_stock'];
            $row['courses'] = $by[$row['id']] ?? array();
        }
        unset($row);
        return $rows;
    }

    public function save_item($admin_id, $user_id, array $p)
    {
        $id = (int) ($p['id'] ?? 0);
        $name = trim((string) ($p['name'] ?? ''));
        $sku = strtoupper(trim((string) ($p['sku'] ?? '')));
        $threshold = max(0, (int) ($p['low_stock_threshold'] ?? 5));
        $track = trim((string) ($p['track_orders_from'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $track)) $track = date('Y-m-d');
        if ($name === '' || $sku === '') return array('ok'=>false,'message'=>'Item name and SKU are required.');
        if (!preg_match('/^[A-Z0-9._-]{2,80}$/', $sku)) return array('ok'=>false,'message'=>'SKU may contain letters, numbers, dot, dash and underscore only.');
        $maps = isset($p['courses']) && is_array($p['courses']) ? $p['courses'] : array();

        $this->db->trans_begin();
        $data = array('admin_id'=>(int)$admin_id,'name'=>$name,'sku'=>$sku,'low_stock_threshold'=>$threshold,'track_orders_from'=>$track,'is_active'=>1);
        if ($id > 0) {
            $owned = $this->db->get_where('inventory_items', array('id'=>$id,'admin_id'=>(int)$admin_id), 1)->row_array();
            if (!$owned) { $this->db->trans_rollback(); return array('ok'=>false,'message'=>'Item not found.'); }
            $this->db->where('id',$id)->update('inventory_items',$data);
        } else {
            $opening = max(0, (int) ($p['opening_stock'] ?? 0));
            $data['current_stock'] = $opening;
            $this->db->insert('inventory_items',$data);
            $id = (int) $this->db->insert_id();
            if ($opening > 0) {
                $this->db->insert('inventory_stock_movements', array('inventory_item_id'=>$id,'order_id'=>null,'movement_type'=>'opening','qty_delta'=>$opening,'balance_after'=>$opening,'notes'=>'Opening stock','created_by'=>(int)$user_id));
            }
        }
        $this->db->where('inventory_item_id',$id)->delete('inventory_course_items');
        $seen = array();
        foreach ($maps as $m) {
            $course_id = (int) ($m['course_id'] ?? 0);
            $qty = max(1, (int) ($m['qty_per_order'] ?? 1));
            if ($course_id <= 0 || isset($seen[$course_id])) continue;
            $course = $this->db->select('id')->from('courses')->where('id',$course_id)->where('admin_id',(int)$admin_id)->limit(1)->get()->row_array();
            if (!$course) continue;
            $seen[$course_id] = true;
            $this->db->insert('inventory_course_items', array('inventory_item_id'=>$id,'course_id'=>$course_id,'qty_per_order'=>$qty));
        }
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); return array('ok'=>false,'message'=>'Could not save item. Check that the SKU is unique.'); }
        $this->db->trans_commit();
        return array('ok'=>true,'id'=>$id);
    }

    public function adjust_stock($admin_id, $user_id, $item_id, $delta, $notes)
    {
        $delta = (int) $delta;
        if ($delta === 0) return array('ok'=>false,'message'=>'Adjustment cannot be zero.');
        $this->db->trans_begin();
        $item = $this->db->query("SELECT * FROM inventory_items WHERE id=? AND admin_id=? AND is_active=1 FOR UPDATE", array((int)$item_id,(int)$admin_id))->row_array();
        if (!$item) { $this->db->trans_rollback(); return array('ok'=>false,'message'=>'Item not found.'); }
        $balance = (int)$item['current_stock'] + $delta;
        if ($balance < 0) { $this->db->trans_rollback(); return array('ok'=>false,'message'=>'Stock cannot become negative.'); }
        $this->db->where('id',(int)$item_id)->update('inventory_items',array('current_stock'=>$balance));
        $this->db->insert('inventory_stock_movements',array('inventory_item_id'=>(int)$item_id,'order_id'=>null,'movement_type'=>'adjustment','qty_delta'=>$delta,'balance_after'=>$balance,'notes'=>substr(trim((string)$notes),0,500),'created_by'=>(int)$user_id));
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); return array('ok'=>false,'message'=>'Adjustment failed.'); }
        $this->db->trans_commit();
        return array('ok'=>true,'balance'=>$balance);
    }

    public function archive_item($admin_id, $item_id)
    {
        return $this->db->where('id',(int)$item_id)->where('admin_id',(int)$admin_id)->update('inventory_items',array('is_active'=>0));
    }

    public function orders_feed($mode, array $filters)
    {
        $where = array("o.status='paid'", "o.delivery_mode=".$this->db->escape($mode));
        $args = array();
        if (!empty($filters['from'])) { $where[] = 'DATE(o.created_at)>=?'; $args[] = $filters['from']; }
        if (!empty($filters['to'])) { $where[] = 'DATE(o.created_at)<=?'; $args[] = $filters['to']; }
        if (!empty($filters['q'])) {
            $term = trim((string)$filters['q']);
            $where[] = '(o.order_no LIKE ? OR o.name LIKE ? OR o.phone LIKE ? OR o.email LIKE ?'.(ctype_digit($term) ? ' OR o.id=?' : '').')';
            $like = '%'.$term.'%';
            array_push($args,$like,$like,$like,$like);
            if (ctype_digit($term)) $args[] = (int)$term;
        }
        // COALESCE is required here: SQL's NOT(NULL OR FALSE) is NULL, not TRUE.
        // Without it, untouched orders with no fulfilment row disappear from the
        // pending feed even though the dashboard correctly counts them.
        $doneExpr = $mode === 'self_pickup'
            ? "(COALESCE(f.status='pickup_done',0) OR sh.delivered_at IS NOT NULL)"
            : "(COALESCE(f.status='dispatched',0) OR sh.shipped_at IS NOT NULL)";
        if (($filters['status'] ?? '') === 'pending') $where[] = 'NOT '.$doneExpr;
        if (($filters['status'] ?? '') === 'done') $where[] = $doneExpr;
        // Keep mobile responses small. One extra row is fetched only to tell the
        // app whether another page exists; it is never returned to the client.
        $limit = min(50, max(1, (int)($filters['limit'] ?? 30)));
        $queryLimit = $limit + 1;
        $offset = max(0, (int)($filters['offset'] ?? 0));
        $sql = "SELECT o.id,o.order_no,o.name,o.email,o.phone,o.total,o.created_at,o.delivery_mode,
                  CASE WHEN $doneExpr THEN 'done' ELSE 'pending' END AS fulfilment_status,
                  COALESCE(f.fulfilled_at,IF(o.delivery_mode='self_pickup',sh.delivered_at,sh.shipped_at)) AS fulfilled_at,
                  GROUP_CONCAT(CONCAT(oi.course_name,' x',oi.qty) ORDER BY oi.id SEPARATOR ', ') AS order_items,
                  sh.recipient_name,sh.address_line1,sh.address_line2,sh.city,sh.state,sh.pincode
                FROM orders o
                JOIN order_items oi ON oi.order_id=o.id
                LEFT JOIN order_shipping sh ON sh.order_id=o.id
                LEFT JOIN inventory_order_fulfilments f ON f.order_id=o.id
                WHERE ".implode(' AND ',$where)."
                GROUP BY o.id ORDER BY o.created_at DESC,o.id DESC LIMIT $queryLimit OFFSET $offset";
        $rows = $this->db->query($sql,$args)->result_array();
        $hasMore = count($rows) > $limit;
        if ($hasMore) array_pop($rows);
        return array('orders'=>$rows,'has_more'=>$hasMore,'limit'=>$limit,'offset'=>$offset);
    }

    public function order_detail($order_id)
    {
        $order = $this->db->query(
            "SELECT o.*,sh.*,o.id AS order_id,sh.id AS shipping_id,f.status AS inventory_status,f.fulfilled_at
             FROM orders o LEFT JOIN order_shipping sh ON sh.order_id=o.id
             LEFT JOIN inventory_order_fulfilments f ON f.order_id=o.id
             WHERE o.id=? AND o.status='paid' AND o.delivery_mode IN ('self_pickup','home_delivery') LIMIT 1",
            array((int)$order_id)
        )->row_array();
        if (!$order) return null;
        $order['items'] = $this->db->get_where('order_items',array('order_id'=>(int)$order_id))->result_array();
        $order['inventory'] = $this->required_inventory((int)$order_id, false);
        return $order;
    }

    private function required_inventory($order_id, $for_update)
    {
        $sql = "SELECT i.id,i.name,i.sku,i.current_stock,SUM(oi.qty*m.qty_per_order) AS required_qty
                FROM orders o JOIN order_items oi ON oi.order_id=o.id
                JOIN inventory_course_items m ON m.course_id=oi.course_id
                JOIN inventory_items i ON i.id=m.inventory_item_id AND i.is_active=1
                WHERE o.id=? AND DATE(o.created_at)>=i.track_orders_from GROUP BY i.id";
        if ($for_update) $sql .= ' FOR UPDATE';
        return $this->db->query($sql,array((int)$order_id))->result_array();
    }

    public function fulfil_order($order_id, $mode, $user_id, $notes='')
    {
        $this->db->trans_begin();
        $order = $this->db->query("SELECT * FROM orders WHERE id=? FOR UPDATE",array((int)$order_id))->row_array();
        if (!$order || $order['status'] !== 'paid' || $order['delivery_mode'] !== $mode) {
            $this->db->trans_rollback(); return array('ok'=>false,'message'=>'Only confirmed '.$mode.' orders can be updated.');
        }
        $existing = $this->db->get_where('inventory_order_fulfilments',array('order_id'=>(int)$order_id),1)->row_array();
        if ($existing) { $this->db->trans_rollback(); return array('ok'=>true,'already_done'=>true); }
        $required = $this->required_inventory((int)$order_id, true);
        // Never complete a physical order without a stock movement. Previously an
        // unmapped course (or a tracking date after the order date) produced an
        // empty requirement list, but the fulfilment was still saved as complete.
        // That made the pickup disappear while stock stayed unchanged and also
        // prevented a safe retry because the fulfilment is idempotent by order.
        if (!$required) {
            $this->db->trans_rollback();
            return array(
                'ok'=>false,
                'message'=>'No tracked inventory is mapped to this order. Map its course to an active inventory item and make sure the tracking start date includes the order date.'
            );
        }
        foreach ($required as $r) {
            if ((int)$r['current_stock'] < (int)$r['required_qty']) {
                $this->db->trans_rollback();
                return array('ok'=>false,'message'=>'Insufficient stock for '.$r['name'].'. Need '.$r['required_qty'].', available '.$r['current_stock'].'.');
            }
        }
        $movement = $mode === 'self_pickup' ? 'pickup' : 'dispatch';
        foreach ($required as $r) {
            $balance = (int)$r['current_stock'] - (int)$r['required_qty'];
            $this->db->where('id',(int)$r['id'])->update('inventory_items',array('current_stock'=>$balance));
            $this->db->insert('inventory_stock_movements',array('inventory_item_id'=>(int)$r['id'],'order_id'=>(int)$order_id,'movement_type'=>$movement,'qty_delta'=>-(int)$r['required_qty'],'balance_after'=>$balance,'notes'=>substr(trim((string)$notes),0,500),'created_by'=>(int)$user_id));
        }
        $status = $mode === 'self_pickup' ? 'pickup_done' : 'dispatched';
        $now = date('Y-m-d H:i:s');
        $this->db->insert('inventory_order_fulfilments',array('order_id'=>(int)$order_id,'mode'=>$mode,'status'=>$status,'fulfilled_by'=>(int)$user_id,'fulfilled_at'=>$now,'notes'=>substr(trim((string)$notes),0,500)));
        $ship = $this->db->get_where('order_shipping',array('order_id'=>(int)$order_id),1)->row_array();
        $shipUpdate = $mode === 'self_pickup' ? array('delivered_at'=>$now) : array('shipped_at'=>$now);
        if ($ship) $this->db->where('order_id',(int)$order_id)->update('order_shipping',$shipUpdate);
        else $this->db->insert('order_shipping',array_merge(array('order_id'=>(int)$order_id,'mode'=>$mode,'recipient_name'=>$order['name'],'phone'=>$order['phone'],'country'=>'IN'),$shipUpdate));
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); return array('ok'=>false,'message'=>'Could not update fulfilment.'); }
        $this->db->trans_commit();
        return array('ok'=>true,'deducted'=>$required);
    }

    public function pending_delivery_ids($from, $to, $limit=500)
    {
        $sql = "SELECT o.id FROM orders o LEFT JOIN order_shipping sh ON sh.order_id=o.id
                LEFT JOIN inventory_order_fulfilments f ON f.order_id=o.id
                WHERE o.status='paid' AND o.delivery_mode='home_delivery' AND f.id IS NULL AND sh.shipped_at IS NULL";
        $args = array();
        if ($from) { $sql .= ' AND DATE(o.created_at)>=?'; $args[]=$from; }
        if ($to) { $sql .= ' AND DATE(o.created_at)<=?'; $args[]=$to; }
        $sql .= ' ORDER BY o.id ASC LIMIT '.min(500,max(1,(int)$limit));
        return array_map(function($r){return (int)$r['id'];},$this->db->query($sql,$args)->result_array());
    }
}

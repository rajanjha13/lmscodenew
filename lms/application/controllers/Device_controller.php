<?php
// ============================================
// FILE: application/controllers/Device_controller.php
// ============================================

defined('BASEPATH') OR exit('No direct script access allowed');

class Device_controller extends CI_Controller {
    
    public function __construct() {
        parent::__construct();
        $this->load->model('Device_model');
        $this->load->model('common');
    }
    
    // Device Settings Page (Admin)
    public function device_settings() {
        $data['settings'] = $this->Device_model->get_device_settings();
        $this->load->view('admin/device_settings', $data);
    }
    
    // Save Device Settings
    public function save_device_settings() {
        $type = $this->input->post('type'); // 'app' or 'web'
        $setting = $this->input->post('setting'); // 'last_login', 'single_device', 'multi_login'
        
        $result = $this->Device_model->update_device_settings($type, $setting);
        
        echo json_encode(['status' => $result ? '1' : '0', 'msg' => $result ? 'Settings updated' : 'Failed']);
    }
    
    // Device Manage Page (Admin)
    public function device_manage() {
        $this->load->view('admin/device_manage');
    }
    
    // DataTable for Device Management
    public function device_table() {
        $devices = $this->Device_model->get_all_devices();
        $data = [];
        $i = 1;
        
        foreach ($devices as $device) {
            $delete_btn = '<button class="btn btn-danger btn-sm deleteDevice" data-id="'.$device['id'].'">
                <i class="fa fa-trash"></i></button>';
            
            $data[] = [
                '<input type="checkbox" class="checkOneRow" value="'.$device['id'].'">',
                $i++,
                $device['name'] ?? 'N/A',
                $device['enrollment_id'] ?? 'N/A',
                $device['device_name'] ?? 'Unknown',
                $device['device_os_version'] ?? 'N/A',
                $device['time'] ?? '00:00:00',
                $delete_btn
            ];
        }
        
        echo json_encode(['data' => $data]);
    }
    
    // Delete Device
    public function delete_device() {
        $id = $this->input->post('id');
        $result = $this->Device_model->delete_device($id);
        echo json_encode(['status' => $result ? '1' : '0', 'msg' => $result ? 'Device removed' : 'Failed']);
    }
    
    // Multi Delete Devices
    public function multi_delete_devices() {
        $ids = json_decode($this->input->post('ids'), true);
        $result = $this->Device_model->delete_devices($ids);
        echo json_encode(['status' => $result ? '1' : '0', 'msg' => $result ? 'Devices removed' : 'Failed']);
    }
}

// ============================================
// FILE: application/models/Device_model.php
// ============================================

class Device_model extends CI_Model {
    
    public function __construct() {
        parent::__construct();
    }
    
    // Get Device Settings
    public function get_device_settings() {
        $this->db->where('id', 1);
        return $this->db->get('device_settings')->row_array();
    }
    
    // Update Device Settings
    public function update_device_settings($type, $setting) {
        $column = ($type == 'app') ? 'app_device_setting' : 'web_device_setting';
        $this->db->where('id', 1);
        return $this->db->update('device_settings', [$column => $setting]);
    }
    
    // Get All Devices with Student Info
    public function get_all_devices() {
        $this->db->select('d.*, s.name, s.enrollment_id');
        $this->db->from('devices d');
        $this->db->join('students s', 's.id = d.student_id', 'left');
        $this->db->order_by('d.created_at', 'DESC');
        return $this->db->get()->result_array();
    }
    
    // Register Device on Login
    public function register_device($data) {
        $settings = $this->get_device_settings();
        $is_web = isset($data['is_web']) ? $data['is_web'] : 0;
        $setting_type = $is_web ? $settings['web_device_setting'] : $settings['app_device_setting'];
        
        // Check existing devices for this student
        $this->db->where('student_id', $data['student_id']);
        $this->db->where('is_web', $is_web);
        $existing = $this->db->get('devices')->result_array();
        
        switch ($setting_type) {
            case 'last_login':
                // Remove all previous devices, allow new login
                $this->db->where('student_id', $data['student_id']);
                $this->db->where('is_web', $is_web);
                $this->db->delete('devices');
                return $this->insert_device($data);
                
            case 'single_device':
                // Check if device_id matches existing
                if (count($existing) > 0) {
                    $existing_device = $existing[0];
                    if ($existing_device['device_id'] == $data['device_id']) {
                        // Same device, update time
                        return $this->update_device_time($existing_device['id']);
                    } else {
                        // Different device, deny login
                        return ['status' => false, 'msg' => 'Login denied. Another device is registered.'];
                    }
                }
                return $this->insert_device($data);
                
            case 'multi_login':
                // Allow multiple devices
                $this->db->where('student_id', $data['student_id']);
                $this->db->where('device_id', $data['device_id']);
                $this->db->where('is_web', $is_web);
                $check = $this->db->get('devices')->row_array();
                
                if ($check) {
                    return $this->update_device_time($check['id']);
                }
                return $this->insert_device($data);
                
            default:
                return $this->insert_device($data);
        }
    }
    
    // Insert New Device
    private function insert_device($data) {
        $insert_data = [
            'student_id' => $data['student_id'],
            'name' => $data['name'] ?? '',
            'contact_no' => $data['contact_no'] ?? '',
            'email' => $data['email'] ?? '',
            'device_os_version' => $data['device_os_version'] ?? '',
            'device_name' => $data['device_name'] ?? '',
            'device_id' => $data['device_id'] ?? '',
            'app_version' => $data['app_version'] ?? '',
            'is_web' => $data['is_web'] ?? 0,
            'time' => date('H:i:s')
        ];
        
        $this->db->insert('devices', $insert_data);
        return ['status' => true, 'msg' => 'Device registered', 'id' => $this->db->insert_id()];
    }
    
    // Update Device Time
    private function update_device_time($id) {
        $this->db->where('id', $id);
        $this->db->update('devices', ['time' => date('H:i:s')]);
        return ['status' => true, 'msg' => 'Login successful'];
    }
    
    // Delete Single Device
    public function delete_device($id) {
        $this->db->where('id', $id);
        return $this->db->delete('devices');
    }
    
    // Delete Multiple Devices
    public function delete_devices($ids) {
        $this->db->where_in('id', $ids);
        return $this->db->delete('devices');
    }
    
    // Check if Login Allowed (called during login)
    public function check_login_allowed($student_id, $device_id, $is_web = 0) {
        $settings = $this->get_device_settings();
        $setting_type = $is_web ? $settings['web_device_setting'] : $settings['app_device_setting'];
        
        if ($setting_type == 'multi_login') {
            return ['allowed' => true];
        }
        
        $this->db->where('student_id', $student_id);
        $this->db->where('is_web', $is_web);
        $existing = $this->db->get('devices')->row_array();
        
        if (!$existing) {
            return ['allowed' => true];
        }
        
        if ($setting_type == 'single_device' && $existing['device_id'] != $device_id) {
            return [
                'allowed' => false, 
                'msg' => 'This account is already logged in on another device: ' . $existing['device_name']
            ];
        }
        
        return ['allowed' => true];
    }
    
    // Logout - Remove Device Entry
    public function logout_device($student_id, $device_id = null, $is_web = 0) {
        $this->db->where('student_id', $student_id);
        $this->db->where('is_web', $is_web);
        if ($device_id) {
            $this->db->where('device_id', $device_id);
        }
        return $this->db->delete('devices');
    }
}
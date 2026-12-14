<?php 
class Device_model extends CI_Model {
    
    public function __construct() {
        parent::__construct();
        $this->ensure_tables();
    }
    
    // Get Device Settings
    public function get_device_settings() {
        $this->db->where('id', 1);
        $settings = $this->db->get('device_settings')->row_array();
        if(empty($settings)){
            return array(
                'id' => 1,
                'app_device_setting' => 'single_device',
                'web_device_setting' => 'single_device'
            );
        }
        return $settings;
    }
    
    // Update Device Settings
    // Update Device Settings — always saves both channels with the same value
    public function update_device_settings($type, $setting) {
        $setting = $this->normalize_setting($setting);

        $exists = $this->db->get_where('device_settings', array('id' => 1))->row_array();
        if(empty($exists)){
            return $this->db->insert('device_settings', array(
                'id' => 1,
                'app_device_setting' => $setting,
                'web_device_setting' => $setting
            ));
        }

        $this->db->where('id', 1);
        return $this->db->update('device_settings', array(
            'app_device_setting' => $setting,
            'web_device_setting' => $setting
        ));
    }
    
    // Get All Devices with Student Info
    public function get_all_devices() {
        $this->db->select('d.*, s.name, s.enrollment_id, s.email AS student_email, s.contact_no AS student_contact_no');
        $this->db->from('devices d');
        $this->db->join('students s', 's.id = d.student_id', 'left');
        $this->db->order_by('d.created_at', 'DESC');
        return $this->db->get()->result_array();
    }
    
    // Register Device on Login
    public function register_device($data) {
        $is_web = isset($data['is_web']) ? (int)$data['is_web'] : 0;
        $student_id = isset($data['student_id']) ? (int)$data['student_id'] : 0;
        $setting_type = $this->get_effective_setting($student_id, $is_web);
        $device_id = isset($data['device_id']) ? trim((string)$data['device_id']) : '';

        if($device_id === ''){
            return ['status' => false, 'msg' => 'Device ID is required.'];
        }
        
        // Check existing devices for this student
        // Check ALL existing devices for this student (web + app combined)
        $this->db->where('student_id', $data['student_id']);
        $existing = $this->db->get('devices')->result_array();
        
        // Re-login from the same device should always refresh the session row and per-device token_hash.
        foreach($existing as $row){
            if(isset($row['device_id']) && (string)$row['device_id'] === $device_id){
                return $this->update_device_time($row['id'], $data);
            }
        }

        $maxDevices = $this->get_max_devices($setting_type);
        if($maxDevices !== null && count($existing) >= $maxDevices){
            return [
                'status' => false,
                'msg' => 'Device limit reached ('.$maxDevices.' device'.($maxDevices > 1 ? 's' : '').'). Please logout from another device first.'
            ];
        }

        return $this->insert_device($data);
    }
    
    // Insert New Device
    private function insert_device($data) {
        $this->ensure_token_hash_column();
        $insert_data = [
            'student_id' => $data['student_id'],
            'name' => $data['name'] ?? '',
            'contact_no' => $data['contact_no'] ?? '',
            'email' => $data['email'] ?? '',
            'device_os_version' => $data['device_os_version'] ?? '',
            'device_name' => $data['device_name'] ?? '',
            'device_id' => $data['device_id'] ?? '',
            'token_hash' => isset($data['token_hash']) ? trim((string)$data['token_hash']) : '',
            'app_version' => $data['app_version'] ?? '',
            'is_web' => $data['is_web'] ?? 0,
            'time' => date('H:i:s')
        ];
        
        $this->db->insert('devices', $insert_data);
        return ['status' => true, 'msg' => 'Device registered', 'id' => $this->db->insert_id()];
    }
    
    // Update Device Time & per-device token_hash
    private function update_device_time($id, $data = array()) {
        $this->ensure_token_hash_column();
        $upd = ['time' => date('H:i:s')];
        if (!empty($data['token_hash'])) {
            $upd['token_hash'] = trim((string)$data['token_hash']);
        }
        if (!empty($data['device_name'])) {
            $upd['device_name'] = (string)$data['device_name'];
        }
        if (!empty($data['app_version'])) {
            $upd['app_version'] = (string)$data['app_version'];
        }
        $this->db->where('id', $id);
        $this->db->update('devices', $upd);
        return ['status' => true, 'msg' => 'Login successful'];
    }

    public function ensure_token_hash_column() {
        $flag = APPPATH . 'cache/devices_token_hash_v1.flag';
        if (is_file($flag)) {
            return;
        }
        if ($this->db->table_exists('devices') && !$this->db->field_exists('token_hash', 'devices')) {
            $this->db->query("ALTER TABLE devices ADD COLUMN token_hash VARCHAR(64) NULL AFTER device_id");
        }
        @file_put_contents($flag, '1');
    }

    /**
     * Validate a session token across multiple allowed devices without letting a
     * second login overwrite `students.token_hash` / `students.brewers_check` and kick out
     * an already-authorized laptop, phone, or browser session.
     */
    public function validate_student_token($student_id, $token, $is_web = 0, $legacy_student_hash = '', $legacy_student_plain = '') {
        $student_id = (int)$student_id;
        $token = trim((string)$token);
        if ($student_id <= 0 || $token === '') {
            return false;
        }
        $this->ensure_token_hash_column();
        $sha = hash('sha256', $token);

        if ($this->db->table_exists('devices')) {
            $this->db->select('id, device_id, token_hash, is_web');
            $this->db->where('student_id', $student_id);
            if ($is_web === 0 || $is_web === 1) {
                $this->db->where('is_web', (int)$is_web);
            }
            $rows = $this->db->get('devices')->result_array();
            if (!empty($rows)) {
                foreach ($rows as $row) {
                    $rowHash = isset($row['token_hash']) ? trim((string)$row['token_hash']) : '';
                    if ($rowHash !== '' && hash_equals($rowHash, $sha)) {
                        return true;
                    }
                    $rowDev = isset($row['device_id']) ? trim((string)$row['device_id']) : '';
                    if ($rowHash === '' && $rowDev !== '' && hash_equals($rowDev, $token)) {
                        $this->db->where('id', (int)$row['id'])->update('devices', array('token_hash' => $sha));
                        return true;
                    }
                    // Pre-upgrade session where row had empty token_hash and students table matched this token
                    if ($rowHash === '' && (($legacy_student_hash !== '' && hash_equals($legacy_student_hash, $sha)) || ($legacy_student_plain !== '' && hash_equals($legacy_student_plain, $token)))) {
                        $this->db->where('id', (int)$row['id'])->update('devices', array('token_hash' => $sha));
                        return true;
                    }
                }
                return false;
            }
        }

        if ($legacy_student_hash !== '') {
            return hash_equals($legacy_student_hash, $sha);
        }
        if ($legacy_student_plain !== '') {
            return hash_equals($legacy_student_plain, $token);
        }
        return false;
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
    // Check if Login Allowed — combined count across web + app
    public function check_login_allowed($student_id, $device_id, $is_web = 0) {
        $setting_type = $this->get_effective_setting((int)$student_id, (int)$is_web);
        $device_id = trim((string)$device_id);

        if($device_id === ''){
            return [
                'allowed' => false,
                'msg' => 'Device ID is required for login.'
            ];
        }

        // Count ALL sessions regardless of channel
        $this->db->where('student_id', $student_id);
        $existing = $this->db->get('devices')->result_array();

        if (empty($existing)) {
            return ['allowed' => true];
        }

        foreach($existing as $row){
            if(isset($row['device_id']) && (string)$row['device_id'] === $device_id){
                return ['allowed' => true];
            }
        }

        $maxDevices = $this->get_max_devices($setting_type);
        if($maxDevices !== null && count($existing) >= $maxDevices){
            return [
                'allowed' => false, 
                'msg' => 'This account already has '.$maxDevices.' active session'.($maxDevices > 1 ? 's' : '').' (app + web combined).'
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
        $deleted = $this->db->delete('devices');

        // Browser IDs can change (proxy/IP/cookie reset). If exact row is not found,
        // clear remaining web rows to prevent lockout on next login.
        if($deleted && (int)$is_web === 1 && !empty($device_id) && $this->db->affected_rows() === 0){
            $this->db->where('student_id', $student_id);
            $this->db->where('is_web', 1);
            $this->db->delete('devices');
        }

        return $deleted;
    }

    public function get_active_device_count($student_id){
        $this->db->where('student_id', $student_id);
        return (int)$this->db->count_all_results('devices');
    }

    public function force_logout_device($device_row_id){
        $device_row_id = (int)$device_row_id;
        if($device_row_id <= 0){
            return array('status' => false, 'msg' => 'Invalid device id');
        }

        $row = $this->db->get_where('devices', array('id' => $device_row_id))->row_array();
        if(empty($row)){
            return array('status' => false, 'msg' => 'Device not found');
        }

        $student_id = (int)$row['student_id'];
        $this->db->where('id', $device_row_id);
        $deleted = $this->db->delete('devices');
        if(!$deleted){
            return array('status' => false, 'msg' => 'Failed to force logout device');
        }

        $remaining = $this->get_active_device_count($student_id);
        $login_status = ($remaining > 0) ? 1 : 0;
        $this->db->where('id', $student_id);
        $this->db->update('students', array('login_status' => $login_status));

        return array('status' => true, 'msg' => 'Device session terminated', 'student_id' => $student_id);
    }

    public function get_student_override($student_id){
        if(!$this->db->table_exists('student_device_overrides')){
            return array();
        }
        return $this->db->get_where('student_device_overrides', array('student_id' => (int)$student_id))->row_array();
    }

    public function save_student_override($student_id, $app_setting, $web_setting){
        $student_id = (int)$student_id;
        if($student_id <= 0){
            return false;
        }

            // Combined policy — save same value to both channels
            $normalized = $this->normalize_setting($app_setting ?: $web_setting);
            $data = array(
                'student_id'         => $student_id,
                'app_device_setting' => $normalized,
                'web_device_setting' => $normalized,
                'updated_at'         => date('Y-m-d H:i:s')
            );

        $exists = $this->db->get_where('student_device_overrides', array('student_id' => $student_id))->row_array();
        if(!empty($exists)){
            $this->db->where('student_id', $student_id);
            return $this->db->update('student_device_overrides', $data);
        }
        return $this->db->insert('student_device_overrides', $data);
    }

    public function get_student_effective_settings($student_id){
        $policy = $this->get_effective_setting((int)$student_id, 0);
        return array(
            'device_setting'     => $policy,
            'app_device_setting' => $policy,
            'web_device_setting' => $policy
        );
    }

    private function get_effective_setting($student_id, $is_web = 0){
        $settings = $this->get_device_settings();
        // Both channels always kept in sync — use app_device_setting as canonical
        $global = $this->normalize_setting($settings['app_device_setting']);

        if($student_id <= 0 || !$this->db->table_exists('student_device_overrides')){
            return $global;
        }

        $override = $this->get_student_override($student_id);
        if(empty($override)){
            return $global;
        }

        $value = $is_web ? $override['web_device_setting'] : $override['app_device_setting'];
        if(empty($value)){
            return $global;
        }
        return $this->normalize_setting($value);
    }

    private function ensure_tables(){
        // 1. device_settings table
        if(!$this->db->table_exists('device_settings')){
            $this->db->query("CREATE TABLE IF NOT EXISTS device_settings (
                id INT(11) NOT NULL AUTO_INCREMENT,
                app_device_setting VARCHAR(30) NOT NULL DEFAULT 'single_device',
                web_device_setting VARCHAR(30) NOT NULL DEFAULT 'single_device',
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            // Insert the default row
            $this->db->query("INSERT IGNORE INTO device_settings (id, app_device_setting, web_device_setting) VALUES (1, 'single_device', 'single_device')");
        }

        // 2. devices table
        if(!$this->db->table_exists('devices')){
            $this->db->query("CREATE TABLE IF NOT EXISTS devices (
                id INT(11) NOT NULL AUTO_INCREMENT,
                student_id INT(11) NOT NULL DEFAULT 0,
                name VARCHAR(255) NOT NULL DEFAULT '',
                contact_no VARCHAR(50) NOT NULL DEFAULT '',
                email VARCHAR(255) NOT NULL DEFAULT '',
                device_os_version VARCHAR(100) NOT NULL DEFAULT '',
                device_name VARCHAR(255) NOT NULL DEFAULT '',
                device_id VARCHAR(255) NOT NULL DEFAULT '',
                app_version VARCHAR(50) NOT NULL DEFAULT '',
                is_web TINYINT(1) NOT NULL DEFAULT 0,
                time VARCHAR(20) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_student_id (student_id),
                KEY idx_device_id (device_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        // 3. student_device_overrides table
        if(!$this->db->table_exists('student_device_overrides')){
            $this->db->query("CREATE TABLE IF NOT EXISTS student_device_overrides (
                id INT(11) NOT NULL AUTO_INCREMENT,
                student_id INT(11) NOT NULL,
                app_device_setting VARCHAR(30) NOT NULL DEFAULT 'single_device',
                web_device_setting VARCHAR(30) NOT NULL DEFAULT 'single_device',
                updated_at DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_student_id (student_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    private function ensure_override_table(){
        // kept for backward compatibility — now handled by ensure_tables()
    }

    private function normalize_setting($setting){
        $setting = strtolower(trim((string)$setting));
        $map = array(
            'last_login' => 'single_device',
            'single' => 'single_device',
            'single_device' => 'single_device',
            'dual' => 'dual_device',
            'dual_device' => 'dual_device',
            'multi' => 'multi_login',
            'multi_device' => 'multi_login',
            'multi_login' => 'multi_login'
        );
        return isset($map[$setting]) ? $map[$setting] : 'single_device';
    }

    private function get_max_devices($setting_type){
        if($setting_type === 'single_device'){
            return 1;
        }
        if($setting_type === 'dual_device'){
            return 2;
        }
        return null;
    }
}
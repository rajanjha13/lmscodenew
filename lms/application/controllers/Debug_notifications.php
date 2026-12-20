<?php
if(!defined("BASEPATH")) exit("No Direct Script Access Allowed");

class Debug_notifications extends CI_Controller{ 
    
    public function __construct(){
        parent::__construct();
    }

    /**
     * Debug endpoint: Check notification storage and OneSignal status
     * URL: debug_notifications/status?admin_id=YOUR_ADMIN_ID
     */
    public function status() {
        // Security: restrict diagnostic endpoint to CLI or authenticated Admin (role 1).
        if (!$this->input->is_cli_request() && (int) $this->session->userdata('role') !== 1) {
            show_404();
            return;
        }
        $admin_id = $this->input->get('admin_id');
        
        if (empty($admin_id)) {
            echo json_encode(['error' => 'admin_id required'], true);
            return;
        }

        // Get recent notifications from DB
        $this->db->select('id, batch_id, student_id, notification_type, msg, time')
            ->from('notifications')
            ->order_by('id', 'desc')
            ->limit(30);
        $notifications = $this->db->get()->result_array();
        
        // Count by type
        $type_counts = array();
        foreach ($notifications as $n) {
            $type = $n['notification_type'];
            $type_counts[$type] = isset($type_counts[$type]) ? $type_counts[$type] + 1 : 1;
        }

        // Test OneSignal connection
        $this->load->library('OneSignalHelper');
        $onesignal_test = $this->onesignalhelper->testConnection();
        
        // Read last error log
        $logs_dir = APPPATH . 'logs/';
        $log_files = glob($logs_dir . 'log-*.php');
        $last_log_content = '';
        if (!empty($log_files)) {
            rsort($log_files);
            $last_log_file = $log_files[0];
            $last_log_content = file_get_contents($last_log_file);
            // Get last 50 lines
            $lines = explode("\n", $last_log_content);
            $last_log_content = implode("\n", array_slice($lines, -50));
        }

        // Compile response
        $response = array(
            'status' => 'debug_info',
            'timestamp' => date('Y-m-d H:i:s'),
            'notifications' => array(
                'total_count' => count($notifications),
                'type_breakdown' => $type_counts,
                'last_30_records' => $notifications
            ),
            'onesignal' => array(
                'test_connection_result' => $onesignal_test,
                'app_id' => getenv('ONESIGNAL_APP_ID') ? 'configured' : 'unset'
            ),
            'log_tail' => $last_log_content
        );
        
        header('Content-Type: application/json');
        echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}
?>

<?php
/**
 * Secure PDF Utilities Helper
 * Additional security and utility functions for PDF handling
 */

// Check if this file has been included already
if (!function_exists('disable_pdf_download')) {

    /**
     * Disable PDF download and force inline display
     */
    function disable_pdf_download($filename = 'document.pdf') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Cache-Control: public, must-revalidate, max-age=0');
        header('Pragma: public');
        header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
    }

    /**
     * Set security headers for PDF viewing
     */
    function set_pdf_security_headers() {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
        header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\' https://cdnjs.cloudflare.com; style-src \'self\' \'unsafe-inline\'; img-src \'self\' data:; font-src \'self\' https://fonts.googleapis.com https://cdnjs.cloudflare.com;');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }

    /**
     * Validate PDF file before serving
     */
    function validate_pdf_file($file_path) {
        // Remove base_url if present
        if (strpos($file_path, base_url()) === 0) {
            $file_path = str_replace(base_url(), FCPATH, $file_path);
        }
        
        // Check if file exists
        if (!file_exists($file_path)) {
            return false;
        }
        
        // Check if file is readable
        if (!is_readable($file_path)) {
            return false;
        }
        
        // Check if file is PDF
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file_path);
        finfo_close($finfo);
        
        if ($mime !== 'application/pdf') {
            return false;
        }
        
        return true;
    }

    /**
     * Generate watermark text with student information
     */
    function generate_watermark_text($student_id, $student_name) {
        $current_date = date('Y-m-d H:i:s');
        $watermark = "STUDENT ID: {$student_id}\n{$student_name}\n{$current_date}";
        return $watermark;
    }

    /**
     * Encrypt PDF viewing session
     */
    function encrypt_pdf_session($student_id, $pdf_id, $pdf_type) {
        $key = hash('sha256', 'pdf_viewer_secret_key', true);
        $data = json_encode([
            'student_id' => $student_id,
            'pdf_id' => $pdf_id,
            'pdf_type' => $pdf_type,
            'timestamp' => time()
        ]);
        
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
        $encrypted = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv);
        $token = base64_encode($iv . $encrypted);
        
        return $token;
    }

    /**
     * Decrypt PDF viewing session
     */
    function decrypt_pdf_session($token) {
        try {
            $key = hash('sha256', 'pdf_viewer_secret_key', true);
            $data = base64_decode($token);
            $iv = substr($data, 0, openssl_cipher_iv_length('aes-256-cbc'));
            $encrypted = substr($data, openssl_cipher_iv_length('aes-256-cbc'));
            
            $decrypted = openssl_decrypt($encrypted, 'aes-256-cbc', $key, 0, $iv);
            return json_decode($decrypted, true);
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Log suspicious PDF access attempts
     */
    function log_suspicious_access($student_id, $pdf_id, $pdf_type, $reason) {
        // This can be extended to log to a monitoring system
        $log_data = [
            'student_id' => $student_id,
            'pdf_id' => $pdf_id,
            'pdf_type' => $pdf_type,
            'reason' => $reason,
            'timestamp' => date('Y-m-d H:i:s'),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? 'unknown', 0, 255)
        ];
        
        // Log to file
        $log_file = APPPATH . 'logs/pdf_security_log.txt';
        error_log(json_encode($log_data) . "\n", 3, $log_file);
    }

    /**
     * Check if PDF access is rate limited
     */
    function is_pdf_rate_limited($student_id, $limit_per_minute = 10) {
        $cache_key = 'pdf_access_' . $student_id;
        $CI =& get_instance();
        
        // Using CodeIgniter cache
        $current_count = $CI->cache->get($cache_key) ?? 0;
        
        if ($current_count >= $limit_per_minute) {
            return true;
        }
        
        // Increment counter
        $CI->cache->save($cache_key, $current_count + 1, 60); // 60 seconds
        return false;
    }

    /**
     * Get student PDF viewing statistics
     */
    function get_student_pdf_stats($student_id) {
        $CI =& get_instance();
        $CI->db->where('student_id', $student_id);
        $stats = $CI->db->get('pdf_view_logs')->result_array();
        
        $summary = [
            'total_views' => count($stats),
            'unique_books' => count(array_unique(array_column($stats, 'pdf_id'))),
            'first_view' => min(array_column($stats, 'viewed_at')),
            'last_view' => max(array_column($stats, 'viewed_at')),
            'views_by_type' => array_count_values(array_column($stats, 'pdf_type'))
        ];
        
        return $summary;
    }

    /**
     * Generate PDF access report for teacher/admin
     */
    function generate_pdf_access_report($start_date, $end_date, $batch_id = null) {
        $CI =& get_instance();
        
        $query = "SELECT 
            u.id as student_id,
            u.name as student_name,
            COUNT(pv.id) as total_views,
            COUNT(DISTINCT pv.pdf_id) as unique_pdfs,
            MIN(pv.viewed_at) as first_view,
            MAX(pv.viewed_at) as last_view
        FROM users u
        LEFT JOIN pdf_view_logs pv ON u.id = pv.student_id
        WHERE u.role = 'student'
        AND pv.viewed_at BETWEEN '{$start_date}' AND '{$end_date}'";
        
        if (!empty($batch_id)) {
            $query .= " AND u.batch_id = '{$batch_id}'";
        }
        
        $query .= " GROUP BY u.id ORDER BY total_views DESC";
        
        return $CI->db->query($query)->result_array();
    }

    /**
     * Revoke PDF access for a student
     */
    function revoke_pdf_access($student_id, $pdf_id = null, $pdf_type = null) {
        $CI =& get_instance();
        
        // Add to revoked list
        $revoked_data = [
            'student_id' => $student_id,
            'pdf_id' => $pdf_id,
            'pdf_type' => $pdf_type,
            'revoked_at' => date('Y-m-d H:i:s'),
            'reason' => 'Admin revoked access'
        ];
        
        // Create table if doesn't exist
        if (!$CI->db->table_exists('pdf_access_revoked')) {
            $CI->db->query("CREATE TABLE pdf_access_revoked (
                id INT AUTO_INCREMENT PRIMARY KEY,
                student_id INT NOT NULL,
                pdf_id INT,
                pdf_type VARCHAR(50),
                revoked_at TIMESTAMP,
                reason VARCHAR(255),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
        }
        
        return $CI->db->insert('pdf_access_revoked', $revoked_data);
    }

}

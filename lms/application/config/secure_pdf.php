<?php

/**
 * Secure PDF Viewer Configuration File
 * Controls various aspects of PDF security and viewing
 */

// Security Settings
$config['pdf_security'] = array(
    // Enable/Disable security features
    'enable_watermark' => true,
    'enable_logging' => true,
    'enable_download_blocking' => true,
    'enable_print_blocking' => true,
    'enable_copy_paste_blocking' => true,
    'enable_screenshot_blocking' => true,
    'enable_context_menu_blocking' => true,
    'enable_developer_tools_blocking' => true,
    
    // Watermark settings
    'watermark_opacity' => 0.08,
    'watermark_text_format' => '{STUDENT_ID}\n{STUDENT_NAME}',
    'watermark_include_date' => true,
    'watermark_rotation' => -45,
    'watermark_font_size' => 48,
    
    // Logging settings
    'log_all_views' => true,
    'log_viewer_session' => true,
    'log_failed_access' => true,
    'log_user_agent' => true,
    'log_ip_address' => true,
    
    // Access control
    'verify_batch_access' => true,
    'verify_user_role' => true,
    'verify_pdf_status' => true,
    'allow_cached_views' => false,
    
    // Rate limiting
    'enable_rate_limiting' => true,
    'max_views_per_minute' => 10,
    'max_views_per_hour' => 100,
    
    // Session settings
    'session_timeout' => 3600, // 1 hour
    'require_session_token' => true,
    'token_expiry' => 1800, // 30 minutes
    
    // PDF.js viewer settings
    'pdf_js_cdn' => 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js',
    'pdf_js_worker' => 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js',
    'use_local_pdf_js' => false, // Set true if hosted locally
    'local_pdf_js_path' => '/assets/js/pdf.min.js',
    
    // Viewer controls
    'show_page_navigation' => true,
    'show_zoom_controls' => true,
    'show_page_info' => true,
    'show_security_notice' => true,
    'default_zoom' => 100,
    'min_zoom' => 50,
    'max_zoom' => 200,
    'zoom_step' => 25,
    
    // Supported types
    'supported_pdf_types' => array('book', 'notes', 'old_paper', 'library'),
    
    // Security headers
    'enable_security_headers' => true,
    'content_security_policy' => "default-src 'self'; script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' https://fonts.googleapis.com https://cdnjs.cloudflare.com;",
    'x_frame_options' => 'SAMEORIGIN',
    'x_content_type_options' => 'nosniff',
    'x_xss_protection' => '1; mode=block',
    'referrer_policy' => 'strict-origin-when-cross-origin',
    
    // Error handling
    'show_error_details' => false, // Set true for debugging
    'log_errors' => true,
    'error_log_file' => 'logs/pdf_errors.txt',
    
    // Performance
    'cache_view_logs' => true,
    'cache_duration' => 3600, // 1 hour
    'compress_pdf_response' => true,
    'enable_cdn' => true
);

// PDF Type Configuration
$config['pdf_types'] = array(
    'book' => array(
        'table' => 'book_pdf',
        'upload_path' => 'uploads/book/',
        'allowed_roles' => array(1, 3, 'student'),
        'require_batch_access' => true,
        'require_active_status' => true
    ),
    'notes' => array(
        'table' => 'notes_pdf',
        'upload_path' => 'uploads/notes/',
        'allowed_roles' => array(1, 3, 'student'),
        'require_batch_access' => true,
        'require_active_status' => true
    ),
    'old_paper' => array(
        'table' => 'old_paper_pdf',
        'upload_path' => 'uploads/oldpaper/',
        'allowed_roles' => array(1, 3, 'student'),
        'require_batch_access' => true,
        'require_active_status' => true
    ),
    'library' => array(
        'table' => 'library_books',
        'upload_path' => 'uploads/library/',
        'allowed_roles' => array(1, 3, 'student'),
        'require_batch_access' => false,
        'require_active_status' => true
    )
);

// Notification settings
$config['pdf_notifications'] = array(
    'notify_admin_on_suspicious_access' => true,
    'notify_teacher_on_mass_download_attempts' => true,
    'email_suspicious_activities' => true,
    'suspicious_activity_threshold' => 5
);

// Monitoring and Analytics
$config['pdf_analytics'] = array(
    'track_view_duration' => true,
    'track_pages_viewed' => true,
    'track_zoom_level' => true,
    'track_time_on_page' => true,
    'generate_reports' => true,
    'report_generation_interval' => 'daily' // daily, weekly, monthly
);

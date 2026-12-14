<?php
/**
 * Migration: Create PDF View Logs Table
 * Tracks all PDF viewing activities for security and audit purposes
 */

class Migration_Create_pdf_view_logs extends CI_Migration {

    public function up() {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS pdf_view_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                student_id INT NOT NULL,
                pdf_type VARCHAR(50) NOT NULL COMMENT 'Type of PDF: book, notes, old_paper, library',
                pdf_id INT NOT NULL,
                viewed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                ip_address VARCHAR(50),
                user_agent VARCHAR(500),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_student_id (student_id),
                INDEX idx_pdf_type (pdf_type),
                INDEX idx_viewed_at (viewed_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        return true;
    }

    public function down() {
        $this->db->query("DROP TABLE IF EXISTS pdf_view_logs");
        return true;
    }
}

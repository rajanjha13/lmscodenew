<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Classbackup Tutor App API Controller
 * Supports multi-institute faculty login, assigned batches, homework, books/notes, and doubts.
 */
class Teacher extends CI_Controller
{
    private $auth_teacher = null;

    public function __construct()
    {
        error_reporting(0);
        parent::__construct();
        $timezoneDB = $this->db_model->select_data('timezone', 'site_details', array('id' => 1));
        if (!empty($timezoneDB[0]['timezone'])) {
            date_default_timezone_set($timezoneDB[0]['timezone']);
        }
        $this->load->helper(array('language', 'url'));
        $this->lang->load('english_lang', 'english');
        $this->ensure_teacher_token_table();
        $this->enforce_teacher_access();
    }

    private function ensure_teacher_token_table()
    {
        if (!$this->db->table_exists('teacher_api_tokens')) {
            $this->db->query(
                "CREATE TABLE IF NOT EXISTS `teacher_api_tokens` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `teacher_id` INT NOT NULL,
                    `token_hash` VARCHAR(128) NOT NULL,
                    `device_id` VARCHAR(128) DEFAULT '',
                    `fcm_token` VARCHAR(512) DEFAULT '',
                    `created_at` DATETIME NOT NULL,
                    `expires_at` DATETIME NOT NULL,
                    INDEX `idx_teacher_id` (`teacher_id`),
                    INDEX `idx_token_hash` (`token_hash`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
            );
        }
    }

    private function enforce_teacher_access()
    {
        $method = $this->router->fetch_method();
        if (in_array($method, array('login', 'institute_info'), true)) {
            return;
        }
        $data = $_REQUEST;
        $teacher_id = isset($data['teacher_id']) ? (int)$data['teacher_id'] : 0;
        $token = isset($data['token']) ? trim((string)$data['token']) : '';
        if ($teacher_id <= 0 || $token === '') {
            echo json_encode(array('status' => 'false', 'msg' => 'Authentication required.'));
            exit;
        }
        $hash = hash('sha256', $token);
        $tok = $this->db->where('teacher_id', $teacher_id)
            ->where('token_hash', $hash)
            ->where('expires_at >=', date('Y-m-d H:i:s'))
            ->limit(1)
            ->get('teacher_api_tokens')
            ->row_array();
        if (empty($tok)) {
            echo json_encode(array('status' => 'false', 'msg' => 'Session expired. Please login again.'));
            exit;
        }
        $u = $this->db_model->select_data('id,name,email,role,status,admin_id,teach_batches', 'users use index (id)', array('id' => $teacher_id), 1);
        if (empty($u) || (int)$u[0]['status'] !== 1) {
            echo json_encode(array('status' => 'false', 'msg' => 'Account inactive or suspended.'));
            exit;
        }
        $this->auth_teacher = $u[0];
    }

    public function institute_info()
    {
        $site = $this->db_model->select_data('*', 'site_details', array('id' => 1), 1);
        $s = !empty($site[0]) ? $site[0] : array();
        echo json_encode(array(
            'status' => 'true',
            'institute_name' => !empty($s['site_title']) ? $s['site_title'] : 'Institute',
            'logo_url' => !empty($s['site_logo']) ? base_url('uploads/site_data/' . $s['site_logo']) : '',
            'api_base_url' => base_url('api/android/'),
        ), JSON_UNESCAPED_SLASHES);
    }

    public function login()
    {
        $data = $_REQUEST;
        $email = isset($data['email']) ? trim((string)$data['email']) : '';
        $password = isset($data['password']) ? (string)$data['password'] : '';
        $device_id = isset($data['device_id']) ? trim((string)$data['device_id']) : '';

        if ($email === '' || $password === '') {
            echo json_encode(array('status' => 'false', 'msg' => 'Email and password are required.'));
            return;
        }

        $user = $this->db_model->select_data('*', 'users', array('email' => $email), 1);
        if (empty($user)) {
            echo json_encode(array('status' => 'false', 'msg' => 'Invalid email or password.'));
            return;
        }
        $u = $user[0];
        if ((int)$u['role'] !== 3 && (int)$u['role'] !== 1) {
            echo json_encode(array('status' => 'false', 'msg' => 'Please use the Student App to log in.'));
            return;
        }
        if ((int)$u['status'] !== 1) {
            echo json_encode(array('status' => 'false', 'msg' => 'Your faculty account is suspended.'));
            return;
        }

        $stored = (string)$u['password'];
        $ok = ($stored === md5($password)) || ($stored === $password) || (function_exists('password_verify') && password_verify($password, $stored));
        if (!$ok) {
            echo json_encode(array('status' => 'false', 'msg' => 'Invalid email or password.'));
            return;
        }

        $rawToken = bin2hex(random_bytes(24));
        $this->db->insert('teacher_api_tokens', array(
            'teacher_id' => (int)$u['id'],
            'token_hash' => hash('sha256', $rawToken),
            'device_id'  => $device_id,
            'fcm_token'  => isset($data['fcm_token']) ? trim((string)$data['fcm_token']) : '',
            'created_at' => date('Y-m-d H:i:s'),
            'expires_at' => date('Y-m-d H:i:s', strtotime('+30 days')),
        ));

        $batches = $this->fetch_teacher_batches($u);
        echo json_encode(array(
            'status' => 'true',
            'msg' => 'Login successful.',
            'teacher_token' => $rawToken,
            'teacher' => array(
                'id' => (int)$u['id'],
                'name' => (string)$u['name'],
                'email' => (string)$u['email'],
                'role' => (int)$u['role'],
                'admin_id' => (int)$u['admin_id'],
            ),
            'batches' => $batches,
        ), JSON_UNESCAPED_SLASHES);
    }

    private function fetch_teacher_batches($teacher)
    {
        $batch_ids = array();
        if (!empty($teacher['teach_batches'])) {
            $decoded = json_decode((string)$teacher['teach_batches'], true);
            if (is_array($decoded)) {
                foreach ($decoded as $bid) {
                    if ((int)$bid > 0) $batch_ids[] = (int)$bid;
                }
            } else {
                foreach (explode(',', (string)$teacher['teach_batches']) as $bid) {
                    if ((int)trim($bid) > 0) $batch_ids[] = (int)trim($bid);
                }
            }
        }
        $this->db->select('id,batch_name,batch_image,status');
        $this->db->from('batches');
        $this->db->where('status', 1);
        if ((int)$teacher['role'] !== 1 && !empty($batch_ids)) {
            $this->db->where_in('id', $batch_ids);
        } else if ((int)$teacher['role'] !== 1) {
            return array();
        }
        $this->db->order_by('id', 'desc');
        return $this->db->get()->result_array();
    }

    public function assigned_batches()
    {
        $batches = $this->fetch_teacher_batches($this->auth_teacher);
        $pendingDoubts = 0;
        if (!empty($batches)) {
            $bids = array_map(function ($b) { return (int)$b['id']; }, $batches);
            $pendingDoubts = (int)$this->db->where_in('batch_id', $bids)->where('status', 0)->count_all_results('student_doubts_class');
        }
        echo json_encode(array(
            'status' => 'true',
            'batches' => $batches,
            'pendingDoubts' => $pendingDoubts,
        ), JSON_UNESCAPED_SLASHES);
    }

    public function list_homeworks()
    {
        $batch_id = isset($_REQUEST['batch_id']) ? (int)$_REQUEST['batch_id'] : 0;
        if ($batch_id <= 0) {
            echo json_encode(array('status' => 'false', 'msg' => 'batch_id required.'));
            return;
        }
        $rows = $this->db->where('batch_id', $batch_id)->order_by('id', 'desc')->limit(100)->get('homeworks')->result_array();
        echo json_encode(array('status' => 'true', 'homeworks' => $rows), JSON_UNESCAPED_SLASHES);
    }

    public function add_homework()
    {
        $data = $_REQUEST;
        $batch_id = isset($data['batch_id']) ? (int)$data['batch_id'] : 0;
        $subject_id = isset($data['subject_id']) ? (int)$data['subject_id'] : 0;
        $title = isset($data['title']) ? trim((string)$data['title']) : '';
        $description = isset($data['description']) ? trim((string)$data['description']) : '';
        if ($batch_id <= 0 || $title === '') {
            echo json_encode(array('status' => 'false', 'msg' => 'batch_id and title are required.'));
            return;
        }
        $ins = array(
            'admin_id' => (int)$this->auth_teacher['admin_id'],
            'teacher_id' => (int)$this->auth_teacher['id'],
            'batch_id' => $batch_id,
            'subject_id' => $subject_id,
            'title' => $title,
            'description' => $description,
            'date' => !empty($data['due_date']) ? trim((string)$data['due_date']) : date('Y-m-d'),
            'status' => 1,
        );
        $this->db->insert('homeworks', $ins);
        echo json_encode(array('status' => 'true', 'id' => $this->db->insert_id(), 'msg' => 'Homework published.'));
    }

    public function delete_homework()
    {
        $id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
        if ($id <= 0) {
            echo json_encode(array('status' => 'false', 'msg' => 'id required.'));
            return;
        }
        $this->db->where('id', $id)->delete('homeworks');
        echo json_encode(array('status' => 'true', 'msg' => 'Homework deleted.'));
    }

    public function list_materials()
    {
        $batch_id = isset($_REQUEST['batch_id']) ? (int)$_REQUEST['batch_id'] : 0;
        $kind = isset($_REQUEST['kind']) ? trim((string)$_REQUEST['kind']) : 'book';
        $table = ($kind === 'notes') ? 'notes_pdf' : 'book_pdf';
        $rows = $this->db->where('batch', (string)$batch_id)->order_by('id', 'desc')->limit(100)->get($table)->result_array();
        echo json_encode(array('status' => 'true', 'materials' => $rows), JSON_UNESCAPED_SLASHES);
    }
}

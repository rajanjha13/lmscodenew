<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/Api_v1_Controller.php';

/**
 * /api/v1/auth/* — JSON wrappers around Front_ajax register/login/forgot.
 *
 * - register: mirrors Front_ajax::register (default-batch enrolment +
 *   welcome email), returns a bearer token.
 * - login   : email-or-enrollmentId + plaintext password (legacy MD5 or Argon2id stored),
 *             returns a bearer token.
 * - forgot  : email-only password reset (mirrors Front_ajax::reset_password
 *             but without ajax XHR header gating).
 * - logout  : revokes the current bearer.
 */
class Auth extends Api_v1_Controller
{
    public function __construct()
    {
        parent::__construct();
        /* `common` is a *library* (autoloaded — see config/autoload.php).
         * Loading it as a model fatals with "Unable to locate the model".
         * Nothing else needs to be initialised here — the helpers below use
         * $this->common (library) and $this->db_model (loaded by the parent). */
    }

    // ---------------------------------------------------------------- POST /auth/register

    public function register()
    {
        $name   = trim((string) $this->input_param('name', ''));
        $email  = trim((string) $this->input_param('email', ''));
        $mobile = trim((string) $this->input_param('mobile', ''));
        $pass   = (string) $this->input_param('password', '');
        $confirm = (string) $this->input_param('password_confirm', $pass);

        if ($name === '' || $email === '' || $mobile === '' || $pass === '') {
            $this->fail('missing_fields', 'Please fill in name, email, mobile and password.', 422);
        }
        
        // Security: Anti-Spam Registration Validation
        if (preg_match('#https?://#i', $name) || preg_match('#bit\.ly|t\.co|goo\.gl|tinyurl#i', $name)) {
            $this->fail('invalid_name', 'Invalid name. URLs are not allowed.', 422);
        }
        if (!preg_match('/^[\p{L}\p{M}\s.\'\-]{2,80}$/u', $name)) {
            $this->fail('invalid_name', 'Name must be 2-80 characters and contain only letters and spaces.', 422);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail('invalid_email', 'Please enter a valid email address.', 422);
        }
        if (!preg_match('/^[0-9+\-\s()]{7,15}$/', $mobile)) {
            $this->fail('invalid_mobile', 'Please enter a valid mobile number.', 422);
        }
        if (strlen($pass) < 8) {
            $this->fail('weak_password', 'Password must be at least 8 characters.', 422);
        }
        if ($pass !== $confirm) {
            $this->fail('password_mismatch', 'Passwords do not match.', 422);
        }

        $admin_id = 1;

        $email_exists  = $this->db_model->select_data('id', 'students', array('email' => $email));
        if (!empty($email_exists)) {
            $this->fail('email_taken', 'An account with this email already exists.', 409);
        }
        $mobile_exists = $this->db_model->select_data('id', 'students', array('contact_no' => $mobile));
        if (!empty($mobile_exists)) {
            $this->fail('mobile_taken', 'An account with this mobile number already exists.', 409);
        }

        // Resolve enrollment word + last student row to mint enrollment_id.
        $enroll_word = isset($this->common->enrollWord) && $this->common->enrollWord !== ''
            ? $this->common->enrollWord
            : 'NEX';
        $last_row = $this->db_model->select_data(
            'id',
            'students use index (id)',
            array('admin_id' => $admin_id),
            1,
            array('id', 'desc')
        );
        $last_id = !empty($last_row) ? (int) $last_row[0]['id'] : 0;
        $enrolid = $enroll_word . $admin_id . $last_id . rand(10, 100);

        // Default-batch resolution (matches Front_ajax::register exactly).
        $default_batch_id  = 0;
        $default_batch_row = null;
        if (defined('NEX_DEFAULT_SELF_REGISTRATION_BATCH_ID')
            && (int) NEX_DEFAULT_SELF_REGISTRATION_BATCH_ID > 0) {
            $try_bid = (int) NEX_DEFAULT_SELF_REGISTRATION_BATCH_ID;
            $default_batch_row = $this->db_model->select_data(
                '*',
                'batches use index (id)',
                array('id' => $try_bid, 'admin_id' => $admin_id, 'status' => 1),
                1
            );
            if (!empty($default_batch_row)) {
                $default_batch_id = (int) $default_batch_row[0]['id'];
            }
        }

        $data_arr = array(
            'admin_id'         => $admin_id,
            'name'             => $name,
            'email'            => $email,
            'contact_no'       => $mobile,
            'batch_id'         => $default_batch_id > 0 ? (string) $default_batch_id : '',
            'multi_batch'      => json_encode(array($default_batch_id > 0 ? (string) $default_batch_id : '')),
            'login_status'     => 0,
            'added_by'         => 'student',
            'status'           => 1,
            'enrollment_id'    => $enrolid,
            'password'         => nex_hash_password($pass),
            'admission_date'   => date('Y-m-d'),
            'image'            => 'student_img.png',
            'last_login_app'   => date('Y-m-d H:i:s'),
            'app_version'      => '',
            'token'            => '',
            'google_token'     => '',
            'ip_address'       => $this->input->ip_address(),
        );
        $data_arr = $this->security->xss_clean($data_arr);
        $student_id = $this->db_model->insert_data('students', $data_arr);
        if (!$student_id) {
            $this->fail('register_failed', 'Could not create your account. Please try again.', 500);
        }

        $this->db_model->update_data_limit(
            'students use index (id)',
            $this->security->xss_clean(array('login_status' => 1, 'token' => 1, 'brewers_check' => '')),
            array('id' => $student_id),
            1
        );

        if ($default_batch_id > 0 && !empty($default_batch_row)) {
            $brow = $default_batch_row[0];
            if (isset($brow['batch_type']) && (int) $brow['batch_type'] === 2) {
                $pay = $this->security->xss_clean(array(
                    'student_id'     => $student_id,
                    'batch_id'       => $default_batch_id,
                    'transaction_id' => '',
                    'amount'         => '',
                    'admin_id'       => $admin_id,
                ));
                $this->db_model->insert_data('student_payment_history', $pay);
                $this->db_model->update_data_limit(
                    'students use index (id)',
                    array('payment_status' => 1),
                    array('id' => $student_id),
                    1
                );
            }
            $this->db_model->insert_data('sudent_batchs', $this->security->xss_clean(array(
                'student_id' => $student_id,
                'batch_id'   => $default_batch_id,
                'added_by'   => 'student',
                'admin_id'   => $admin_id,
            )));
        }

        $this->try_send_welcome_email($name, $email, $enrolid);

        $token = api_v1_issue_token($this, (int) $student_id, 'web_spa', 30);
        if (!$token) {
            $this->fail('token_failed', 'Account created but login failed. Please sign in.', 500);
        }

        $this->ok(array(
            'token'         => $token,
            'student' => array(
                'id'            => (int) $student_id,
                'name'          => $name,
                'email'         => $email,
                'phone'         => $mobile,
                'enrollment_id' => $enrolid,
            ),
        ));
    }

    // ---------------------------------------------------------------- POST /auth/login

    public function login()
    {
        $identifier = trim((string) $this->input_param('email', $this->input_param('identifier', '')));
        $password   = (string) $this->input_param('password', '');

        if ($identifier === '' || $password === '') {
            $this->fail('missing_fields', 'Email/Enrollment ID and password are required.', 422);
        }
        if ($this->is_login_throttled($identifier)) {
            $this->fail('too_many_attempts', 'Too many sign-in attempts. Please try again in 15 minutes.', 429);
        }

        $rows = array();
        $fields = 'id,name,contact_no,batch_id,admin_id,enrollment_id,image,email,status,login_status,password';

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $rows = $this->db->select($fields)->from('students')->where('LOWER(TRIM(email))', strtolower($identifier))->limit(1)->get()->result_array();
        }
        if (empty($rows)) {
            $rows = $this->db_model->select_data($fields, 'students use index (id)', array('enrollment_id' => $identifier), 1);
        }
        if (empty($rows)) {
            $rows = $this->db_model->select_data($fields, 'students use index (id)', array('contact_no' => $identifier), 1);
        }
        if (empty($rows)) {
            $digits = preg_replace('/\D+/', '', $identifier);
            if (strlen($digits) >= 10) {
                $last10 = substr($digits, -10);
                $sql = "SELECT $fields FROM `students` WHERE `status` = 1
                    AND CHAR_LENGTH(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(`contact_no`,' ',''),'-',''),'(',''),')',''),'+','')) >= 10
                    AND RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(`contact_no`,' ',''),'-',''),'(',''),')',''),'+',''), 10) = " . $this->db->escape($last10) . " LIMIT 1";
                $rows = $this->db->query($sql)->result_array();
            }
        }
        if (empty($rows)) {
            $this->record_failed_login($identifier);
            $this->fail('invalid_credentials', 'Wrong email, mobile, or password.', 401);
        }

        $st = $rows[0];
        $stored_hash = (string) $st['password'];
        $is_legacy_md5 = (bool) preg_match('/^[a-f0-9]{32}$/i', $stored_hash);
        $password_valid = $is_legacy_md5
            ? hash_equals(strtolower($stored_hash), md5($password))
            : password_verify($password, $stored_hash);
        if (!$password_valid) {
            $this->record_failed_login($identifier);
            $this->fail('invalid_credentials', 'Wrong email, mobile, or password.', 401);
        }
        if ((int) $st['status'] !== 1) {
            $this->fail('account_disabled', 'Please contact the administrator.', 403);
        }

        if ($is_legacy_md5 || password_needs_rehash($stored_hash, PASSWORD_ARGON2ID)) {
            $this->db->where('id', (int) $st['id'])->update('students', array('password' => nex_hash_password($password)));
        }
        $this->clear_failed_login($identifier);
        $token = api_v1_issue_token($this, (int) $st['id'], 'web_spa', 30);
        if (!$token) {
            $this->fail('token_failed', 'Could not start your session. Please retry.', 500);
        }

        $this->ok(array(
            'token'   => $token,
            'student' => array(
                'id'            => (int) $st['id'],
                'name'          => (string) $st['name'],
                'email'         => (string) $st['email'],
                'phone'         => (string) $st['contact_no'],
                'enrollment_id' => (string) $st['enrollment_id'],
            ),
        ));
    }


    private function is_login_throttled($identifier)
    {
        $this->load->library('LoginThrottleService');
        return $this->loginthrottleservice->isBlocked($identifier, (string) $this->input->ip_address());
    }

    private function record_failed_login($identifier)
    {
        $this->load->library('LoginThrottleService');
        $this->loginthrottleservice->recordFailure($identifier, (string) $this->input->ip_address());
    }

    private function clear_failed_login($identifier)
    {
        $this->load->library('LoginThrottleService');
        $this->loginthrottleservice->clear($identifier, (string) $this->input->ip_address());
    }

    // ---------------------------------------------------------------- POST /auth/forgot

    public function forgot()
    {
        $email = trim((string) $this->input_param('email', ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail('invalid_email', 'Please enter a valid email address.', 422);
        }

        $st = $this->db_model->select_data('id,name', 'students use index (id)', array('email' => $email), 1);
        $usr = $this->db_model->select_data('id,name', 'users use index (id)', array('email' => $email), 1);

        // Don't leak which accounts exist — always respond 200 unless we know.
        if (empty($st) && empty($usr)) {
            $this->ok(array('sent' => true), 200);
        }

        // Generate a fresh 8-char password.
        $alphabet = str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789');
        $pwd = substr($alphabet, 0, 8);

        $name = !empty($st) ? $st[0]['name'] : (!empty($usr) ? $usr[0]['name'] : '');
        $subj = 'Recover your account password — ' . (isset($this->common->siteTitle) ? $this->common->siteTitle : 'NEX Edu');
        $em_msg = 'Hi ' . ucwords((string) $name) . ',<br/><br/>'
                . 'We have received your request to reset your account password.<br/><br/>'
                . 'Here is your new password: <b>' . htmlspecialchars($pwd) . '</b><br/><br/>'
                . 'Please sign in and change it from your account page.<br/><br/>'
                . '— ' . (isset($this->common->siteTitle) ? $this->common->siteTitle : 'NEX Edu');

        $sent = $this->smtp_send($email, $subj, $em_msg);

        if ($sent) {
            // Persist new password only after a successful send.
            if (!empty($st)) {
                $this->db_model->update_data('students', array('password' => nex_hash_password($pwd)), array('email' => $email));
            }
            if (!empty($usr)) {
                $this->db_model->update_data('users', array('password' => nex_hash_password($pwd)), array('email' => $email));
            }
            // Invalidate any active bearer tokens for this student.
            if (!empty($st)) {
                api_v1_revoke_all_for_student($this, (int) $st[0]['id']);
            }
        }

        // Same shape regardless of outcome.
        $this->ok(array('sent' => true), 200);
    }

    // ---------------------------------------------------------------- helpers

    private function try_send_welcome_email($name, $email, $enrolid)
    {
        try {
            $this->load->helper('registration_welcome_email');
            if (!function_exists('nex_build_registration_welcome_email')) {
                return;
            }
            $built = nex_build_registration_welcome_email(
                $this,
                $name,
                $email,
                $enrolid,
                base_url('login'),
                true,
                ''
            );
            $this->smtp_send($email, $built['subject'], $built['html']);
        } catch (Throwable $e) {
            log_message('error', 'auth.register welcome email failed: ' . $e->getMessage());
        }
    }

    private function smtp_send($to, $subject, $html)
    {
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        try {
            $this->load->library('email');
            $smtp_host = method_exists($this->common, 'general_settings') ? $this->common->general_settings('smtp_host') : '';
            if (empty($smtp_host)) {
                return false;
            }
            $config = array(
                'protocol'    => $this->common->general_settings('server_type'),
                'smtp_host'   => $smtp_host,
                'smtp_port'   => $this->common->general_settings('smtp_port'),
                'smtp_user'   => $this->common->general_settings('smtp_mail'),
                'smtp_pass'   => $this->common->general_settings('smtp_pwd'),
                'smtp_crypto' => $this->common->general_settings('smtp_encryption'),
                'mailtype'    => 'html',
                'charset'     => 'utf-8',
                'newline'     => "\r\n",
            );
            $this->email->initialize($config);
            $from_name = isset($this->common->siteTitle) ? $this->common->siteTitle : 'NEX Edu';
            $this->email->from($this->common->general_settings('smtp_mail'), $from_name);
            $this->email->to($to);
            $this->email->subject($subject);
            $this->email->message($html);
            return $this->email->send();
        } catch (Throwable $e) {
            log_message('error', 'auth.smtp_send failed: ' . $e->getMessage());
            return false;
        }
    }

    // ---------------------------------------------------------------- POST /auth/logout

    public function logout()
    {
        $tok = api_v1_extract_bearer();
        if ($tok !== '') {
            api_v1_revoke_token($this, $tok);
        }
        $this->ok(array('logged_out' => true), 200);
    }
}

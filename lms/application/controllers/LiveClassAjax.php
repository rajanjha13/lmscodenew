<?php
if (!defined('BASEPATH')) exit('No Direct Script Access Allowed');

require_once APPPATH . 'controllers/Ajaxcall.php';

/**
 * LiveClassAjax Controller
 *
 * All live-class-related AJAX endpoints extracted from Ajaxcall.php.
 * URLs remain on ajaxcall/* via route aliases in config/routes.php —
 * no JavaScript, view, or Android/iOS API changes are needed.
 *
 * Extends Ajaxcall so it inherits:
 *   - $this->db_model
 *   - $this->session
 *   - $this->lang
 *   - $this->security
 *   - $this->Device_model
 *   - SendMail()
 *   - push_notification_android()
 *   - upload_media()
 *   - general_settings()
 */
class LiveClassAjax extends Ajaxcall {

    public function __construct() {
        parent::__construct();
    }

    private function teacher_live_batch_ids() {
        if ((string)$this->session->userdata('role') !== '3') {
            return array();
        }
        $teacher_id = (int)$this->session->userdata('uid');
        $admin_id   = (int)$this->session->userdata('admin_id');
        if ($teacher_id <= 0 || $admin_id <= 0) {
            return array();
        }
        $teacher = $this->db->select('teach_batch')
            ->from('users')
            ->where('id', $teacher_id)
            ->where('parent_id', $admin_id)
            ->where('role', 3)
            ->where('status', 1)
            ->limit(1)
            ->get()->row_array();
        if (empty($teacher['teach_batch'])) {
            return array();
        }
        $raw = trim((string)$teacher['teach_batch']);
        $decoded = json_decode($raw, true);
        $values = is_array($decoded) ? $decoded : explode(',', trim($raw, "[]{}\"' \t\n\r\0\x0B"));
        $ids = array();
        foreach ($values as $value) {
            if (is_array($value) || is_object($value)) continue;
            $id = (int)trim((string)$value, "[]{}\"' \t\n\r\0\x0B");
            if ($id > 0) $ids[] = $id;
        }
        return array_values(array_unique($ids));
    }

    private function teacher_live_batch_sql_ids() {
        $ids = $this->teacher_live_batch_ids();
        return empty($ids) ? '' : implode(',', array_map('intval', $ids));
    }

    // =========================================================================
    //  DataTable: Teacher live class list (for teacher panel)
    // =========================================================================

    function liveclass_table($type) {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {

            $post = $this->input->post(NULL, TRUE);
            $get  = $this->input->get(NULL, TRUE);
            if (isset($post['length']) && $post['length'] > 0) {
                if (isset($post['start']) && !empty($post['start'])) {
                    $limit = array($post['length'], $post['start']);
                    $count = $post['start'] + 1;
                } else {
                    $limit = array($post['length'], 0);
                    $count = 1;
                }
            } else {
                $limit = '';
                $count = 1;
            }
            if ($post['search']['value'] != '') {
                $like = array('batches.batch_name', $post['search']['value']);
            } else {
                $like = '';
            }

            $teacher_batch_ids = $this->teacher_live_batch_sql_ids();
            if ($teacher_batch_ids !== '') {
                $admin_id  = (int)$this->session->userdata('admin_id');
                $batch_ids = $teacher_batch_ids;
                $batCon    = "batches.admin_id = $admin_id AND batches.id IN ($batch_ids)";
                $setting_data = $this->db_model->select_data('jetsi_setting.*,batches.batch_name', 'jetsi_setting', $batCon, $limit, array('id', 'desc'), $like, array('batches', 'batches.id=jetsi_setting.batch'));
            } else {
                $setting_data = array();
            }

            if (!empty($setting_data)) {
                $role = $this->session->userdata('role');
                if ($role == '1') {
                    $profile = 'admin';
                }
                foreach ($setting_data as $setting) {
                    $action     = '<p class="actions_wrap"><a class="btn_view jetsi_add_live_class" title="Live Class" data-id="' . $setting['id'] . '"><i class="fa fa-users" aria-hidden="true"></i></a></p>';
                    $dataarray[] = array(
                        $count,
                        $setting['batch_name'],
                        $action
                    );
                    $count++;
                }
                $where_in    = array('batch', $batch_ids);
                $recordsTotal = $this->db_model->countAll('jetsi_setting', array('jetsi_setting.admin_id' => $admin_id), $like, '', '', array('batches', 'batches.id=jetsi_setting.batch'), '', '', $where_in);
                $output = array(
                    "draw"            => $post['draw'],
                    "recordsTotal"    => $recordsTotal,
                    "recordsFiltered" => $recordsTotal,
                    "data"            => $dataarray,
                );
            } else {
                $output = array(
                    "draw"            => $post['draw'],
                    "recordsTotal"    => 0,
                    "recordsFiltered" => 0,
                    "data"            => array(),
                );
            }
            echo json_encode($output, JSON_UNESCAPED_SLASHES);
        } else {
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    // =========================================================================
    //  DataTable: Check students in live class
    // =========================================================================

    function liveclasscheckstudent($id) {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {

            $post = $this->input->post(NULL, TRUE);
            $get  = $this->input->get(NULL, TRUE);
            if (isset($post['length']) && $post['length'] > 0) {
                if (isset($post['start']) && !empty($post['start'])) {
                    $limit = array($post['length'], $post['start']);
                    $count = $post['start'] + 1;
                } else {
                    $limit = array($post['length'], 0);
                    $count = 1;
                }
            } else {
                $limit = '';
                $count = 1;
            }
            if ($post['search']['value'] != '') {
                $like = array('batches.batch_name', $post['search']['value']);
            } else {
                $like = '';
            }

            // Live class history disabled — return empty
            $livedata_his = array();

            if (!empty($livedata_his)) {
                foreach ($livedata_his as $lcs) {
                    $batchName = $this->db_model->select_data('*', 'batches', array('id' => $lcs['batch_id']), '', array('id', 'desc'));
                    if ($lcs['type_class'] == 1) {
                        $action = '<p class="actions_wrap"><a class="btn_view class_join_student" title="Live Class" data-id="' . $setting['id'] . '"><i class="fa fa-users" aria-hidden="true"></i></a></p>';
                    } else {
                        $action = '<p class="actions_wrap"><a class="btn_view class_join_student" title="Live Class" data-id="' . $setting['id'] . '"><i class="fa fa-users" aria-hidden="true"></i></a></p>';
                    }
                    $dataarray[] = array($count, $batchName, $action);
                    $count++;
                }
                $recordsTotal = 0;
                $output = array(
                    "draw"            => $post['draw'],
                    "recordsTotal"    => $recordsTotal,
                    "recordsFiltered" => $recordsTotal,
                    "data"            => $dataarray,
                );
            } else {
                $output = array(
                    "draw"            => $post['draw'],
                    "recordsTotal"    => 0,
                    "recordsFiltered" => 0,
                    "data"            => array(),
                );
            }
            echo json_encode($output, JSON_UNESCAPED_SLASHES);
        } else {
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    // =========================================================================
    //  Student live attendance ping (records student was present during class)
    // =========================================================================

    function student_live_attendance_ping() {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {
            if ($this->session->userdata('role') !== 'student') {
                echo json_encode(array('status' => 0, 'msg' => $this->lang->line('ltr_not_allowed_msg')));
                return;
            }
            $this->load->helper('course_progress');
            course_progress_ensure_schema($this->db);
            $student_id      = (int)$this->session->userdata('uid');
            $batch_id        = (int)$this->session->userdata('batch_id');
            $live_history_id = (int)$this->input->post('live_history_id', TRUE);
            if ($student_id <= 0 || $batch_id <= 0 || $live_history_id <= 0) {
                echo json_encode(array('status' => 0, 'msg' => 'Invalid'));
                return;
            }
            $stu = $this->db_model->select_data('batch_id', 'students use index (id)', array('id' => $student_id), 1);
            if (empty($stu)) {
                echo json_encode(array('status' => 0, 'msg' => 'Invalid student'));
                return;
            }
            $pb = (int)$stu[0]['batch_id'];
            if ($pb !== $batch_id) {
                $enr = $this->db_model->select_data('id', 'sudent_batchs', array('student_id' => $student_id, 'batch_id' => $batch_id), 1);
                if (empty($enr)) {
                    echo json_encode(array('status' => 0, 'msg' => 'Batch mismatch'));
                    return;
                }
            }
            if (!$this->db->table_exists('live_class_history')) {
                echo json_encode(array('status' => 0, 'msg' => 'Live history unavailable'));
                return;
            }
            $h = $this->db_model->select_data('id,batch_id', 'live_class_history', array('id' => $live_history_id), 1);
            if (empty($h) || (int)$h[0]['batch_id'] !== $batch_id) {
                echo json_encode(array('status' => 0, 'msg' => 'Invalid live class'));
                return;
            }
            $this->db->query(
                "INSERT IGNORE INTO student_live_attendance (student_id, live_history_id, batch_id, created_at) VALUES (?,?,?,?)",
                array($student_id, $live_history_id, $batch_id, date('Y-m-d H:i:s'))
            );
            course_progress_recompute_student_batch($this, $student_id, $batch_id);
            echo json_encode(array('status' => 1));
            return;
        }
        echo $this->lang->line('ltr_not_allowed_msg');
    }

    // =========================================================================
    //  Add live class (Jitsi) setting
    // =========================================================================

    function add_live_class_jetsi() {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {
            if (!empty($this->input->post('batch', TRUE))) {
                $platform               = $this->input->post('platform', TRUE) ?: 'jitsi';
                $data_arr['batch']          = $this->input->post('batch', TRUE);
                $data_arr['meeting_number'] = $this->input->post('meeting_number', TRUE);
                $data_arr['password']       = $this->input->post('password', TRUE);
                $data_arr['status']         = 1;
                $data_arr['added_at']       = date('Y-m-d H:i:s');
                $data_arr['admin_id']       = $this->session->userdata('uid');
                $data_arr['platform']       = 'jitsi'; // Zoom removed, force jitsi

                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->insert_data('jetsi_setting', $data_arr);
                if ($ins == true) {
                    $resp = array('status' => 1, 'msg' => $this->lang->line('ltr_class_added_msg'));
                } else {
                    $resp = array('status' => 0);
                }
                echo json_encode($resp, JSON_UNESCAPED_SLASHES);
            }
        } else {
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    // =========================================================================
    //  Edit live class (Jitsi) setting
    // =========================================================================

    function edit_live_class_jetsi() {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {
            if (!empty($this->input->post('batch', TRUE))) {
                $platform               = $this->input->post('platform', TRUE) ?: 'jitsi';
                $data_arr['batch']          = $this->input->post('batch', TRUE);
                $data_arr['meeting_number'] = $this->input->post('meeting_number', TRUE);
                $data_arr['password']       = $this->input->post('password', TRUE);
                $data_arr['platform']       = 'jitsi'; // Zoom removed, force jitsi

                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->update_data_limit('jetsi_setting', $data_arr, array('id' => $this->input->post('live_class_id', TRUE)), 1);
                if ($ins == true) {
                    $resp = array('status' => 1, 'msg' => $this->lang->line('ltr_class_added_msg'));
                } else {
                    $resp = array('status' => 0);
                }
                echo json_encode($resp, JSON_UNESCAPED_SLASHES);
            }
        } else {
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    // =========================================================================
    //  Add/update Android (Zoom) API credentials
    // =========================================================================

    function add_live_class_Android() {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {
            if (!empty($this->input->post('android_api_key', TRUE))) {
                $setting_data = $this->db_model->select_data('*', 'zoom_api_credentials');
                if (empty($setting_data)) {
                    $data_arr['android_api_key']    = $this->input->post('android_api_key', TRUE);
                    $data_arr['android_api_secret'] = $this->input->post('android_api_secret', TRUE);
                    $data_arr = $this->security->xss_clean($data_arr);
                    $ins = $this->db_model->insert_data('zoom_api_credentials', $data_arr);
                    if ($ins == true) {
                        $resp = array('status' => 1, 'msg' => $this->lang->line('ltr_data_added_msg'));
                    } else {
                        $resp = array('status' => 0);
                    }
                } else {
                    $data_arr['android_api_key']    = $this->input->post('android_api_key', TRUE);
                    $data_arr['android_api_secret'] = $this->input->post('android_api_secret', TRUE);
                    $data_arr = $this->security->xss_clean($data_arr);
                    $ins = $this->db_model->update_data_limit('zoom_api_credentials', $data_arr, array('id' => 1), 1);
                    if ($ins == true) {
                        $resp = array('status' => 1, 'msg' => $this->lang->line('ltr_data_updated_msg'));
                    } else {
                        $resp = array('status' => 0);
                    }
                }
                echo json_encode($resp, JSON_UNESCAPED_SLASHES);
            }
        } else {
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    // =========================================================================
    //  DataTable: Admin Jitsi live class settings table
    // =========================================================================

    function live_class_jetsi_table() {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {
            $post = $this->input->post(NULL, TRUE);
            $get  = $this->input->get(NULL, TRUE);
            if (isset($post['length']) && $post['length'] > 0) {
                if (isset($post['start']) && !empty($post['start'])) {
                    $limit = array($post['length'], $post['start']);
                    $count = $post['start'] + 1;
                } else {
                    $limit = array($post['length'], 0);
                    $count = 1;
                }
            } else {
                $limit = '';
                $count = 1;
            }

            if ($post['search']['value'] != '') {
                $like = array('jetsi_setting.meeting_number', $post['search']['value']);
            } else {
                $like = '';
            }
            if (isset($get['admin'])) {
                if ($get['admin'] != '') {
                    $like = array('jetsi_setting.admin_id', $get['admin']);
                }
            }
            if ($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1) {
                $cond = array('jetsi_setting.admin_id' => $this->session->userdata('uid'));
            } else {
                $cond = array('jetsi_setting.admin_id' => $this->session->userdata('uid'));
            }

            $setting_data = $this->db_model->select_data('jetsi_setting.*,batches.batch_name', 'jetsi_setting', $cond, $limit, array('jetsi_setting.id', 'desc'), $like, array('batches', 'batches.id=jetsi_setting.batch'));

            if (!empty($setting_data)) {
                $role = $this->session->userdata('role');
                if ($role == '1') {
                    $profile = 'admin';
                }

                foreach ($setting_data as $setting) {
                    $action = '<p class="actions_wrap"><a class="edit_live_class btn_edit" data-table-name="jetsi_setting" title="Edit" data-id="' . $setting['id'] . '" data-batch="' . $setting['batch'] . '"><i class="fa fa-edit"></i></a>
                        <a class="deleteData btn_delete" title="Delete" data-id="' . $setting['id'] . '" data-table="jetsi_setting"><i class="fa fa-trash"></i></a>
                        <a class="btn_view add_live_class_admin" title="Live Class" data-id="' . $setting['id'] . '" data-batch="' . $setting['batch'] . '"><i class="fa fa-users" aria-hidden="true" ></i></a>

                        </p>';

                    $name = $this->db_model->select_data('*', 'users use index (id)', array('id' => $setting['admin_id']), 1);

                    if ($name) {
                        if ($name[0]['admin_id'] == 1 && $name[0]['super_admin'] == 1) {
                            $added_by = $name[0]['name'] . "  (Super Admin) ";
                        } else if ($name[0]['admin_id'] == 1 && $name[0]['super_admin'] == 0 && $name[0]['super_admin'] == 1) {
                            $added_by = $name[0]['name'] . "  (Sub-Admin)";
                        } else {
                            $added_by = $name[0]['name'] . "  (Teacher)";
                        }
                    } else {
                        $added_by = '';
                    }
                    $meeting_num_display = 'Jitsi - ' . $setting['meeting_number'];

                    $dataarray[] = array(
                        $count,
                        $setting['batch_name'],
                        $meeting_num_display,
                        $setting['password'],
                        $action,
                        $added_by
                    );
                    $count++;
                }

                $recordsTotal = $this->db_model->countAll('jetsi_setting', $cond, '', '', $like);

                $output = array(
                    "draw"            => $post['draw'],
                    "recordsTotal"    => $recordsTotal,
                    "recordsFiltered" => $recordsTotal,
                    "data"            => $dataarray,
                );
            } else {
                $output = array(
                    "draw"            => $post['draw'],
                    "recordsTotal"    => 0,
                    "recordsFiltered" => 0,
                    "data"            => array(),
                );
            }
            echo json_encode($output, JSON_UNESCAPED_SLASHES);
        } else {
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    // =========================================================================
    //  DataTable: Teacher live class list (teacher panel)
    // =========================================================================

    function live_class_list_teacher() {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {

            $post = $this->input->post(NULL, TRUE);
            $get  = $this->input->get(NULL, TRUE);
            if (isset($post['length']) && $post['length'] > 0) {
                if (isset($post['start']) && !empty($post['start'])) {
                    $limit = array($post['length'], $post['start']);
                    $count = $post['start'] + 1;
                } else {
                    $limit = array($post['length'], 0);
                    $count = 1;
                }
            } else {
                $limit = '';
                $count = 1;
            }
            if ($post['search']['value'] != '') {
                $like = array('batches.batch_name', $post['search']['value']);
            } else {
                $like = '';
            }

            $teacher_batch_ids = $this->teacher_live_batch_sql_ids();
            if ($teacher_batch_ids !== '') {
                $admin_id  = (int)$this->session->userdata('admin_id');
                $batch_ids = $teacher_batch_ids;
                $batCon    = "batches.admin_id = $admin_id AND batches.id IN ($batch_ids)";
                $setting_data = $this->db_model->select_data('jetsi_setting.*,batches.batch_name', 'jetsi_setting', $batCon, $limit, array('id', 'desc'), $like, array('batches', 'batches.id=jetsi_setting.batch'));
            } else {
                $setting_data = array();
            }

            if (!empty($setting_data)) {
                $role = $this->session->userdata('role');
                if ($role == '1') {
                    $profile = 'admin';
                }
                foreach ($setting_data as $setting) {
                    $action = '<p class="actions_wrap">
                        <a class="btn_view jetsi_add_live_class" title="Live Class" data-id="' . $setting['id'] . '"><i class="fa fa-users" aria-hidden="true"></i></a>
                        </p>';
                    $dataarray[] = array(
                        $count,
                        $setting['batch_name'],
                        $action
                    );
                    $count++;
                }
                $recordsTotal = $this->db_model->countAll('batches use index (id)', array('admin_id' => $this->session->userdata('uid')), '', '', $like);
                $output = array(
                    "draw"            => $post['draw'],
                    "recordsTotal"    => $recordsTotal,
                    "recordsFiltered" => $recordsTotal,
                    "data"            => $dataarray,
                );
            } else {
                $output = array(
                    "draw"            => $post['draw'],
                    "recordsTotal"    => 0,
                    "recordsFiltered" => 0,
                    "data"            => array(),
                );
            }
            echo json_encode($output, JSON_UNESCAPED_SLASHES);
        } else {
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    // =========================================================================
    //  DataTable: Admin live class history table
    // =========================================================================

    function live_class_history_table() {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {
            if ((string)$this->session->userdata('role') !== '1') {
                echo $this->lang->line('ltr_not_allowed_msg');
                return;
            }
            $this->load->helper('live_class_recording');
            live_class_recording_ensure_schema($this->db);

            $post   = $this->input->post(NULL, TRUE);
            $get    = $this->input->get(NULL, TRUE);
            $draw   = isset($post['draw'])   ? (int)$post['draw']   : 0;
            $start  = isset($post['start'])  ? (int)$post['start']  : 0;
            $length = isset($post['length']) ? (int)$post['length'] : 10;
            if ($length < 1) {
                $length = 10;
            }
            $search  = isset($post['search']['value']) ? trim($post['search']['value']) : '';
            $ownerId = (int)$this->session->userdata('uid');

            $applyBase = function () use ($get, $ownerId) {
                $this->db->from('live_class_history');
                $this->db->join('batches', 'batches.id = live_class_history.batch_id', 'left');
                $this->db->join('users', 'users.id = live_class_history.uid', 'left');
                $this->db->where('batches.admin_id', $ownerId);
                if (isset($get['admin']) && (string)$get['admin'] !== '' && (string)$this->session->userdata('super_admin') === '1') {
                    $this->db->where('live_class_history.admin_id', (int)$get['admin']);
                }
            };

            $applyBase();
            $recordsTotal = (int)$this->db->count_all_results();

            $applyBase();
            if ($search !== '') {
                $this->db->group_start();
                $this->db->like('batches.batch_name', $search);
                $this->db->or_like('users.name', $search);
                $this->db->or_like('live_class_history.date', $search);
                $this->db->group_end();
            }
            $recordsFiltered = (int)$this->db->count_all_results();

            $applyBase();
            if ($search !== '') {
                $this->db->group_start();
                $this->db->like('batches.batch_name', $search);
                $this->db->or_like('users.name', $search);
                $this->db->or_like('live_class_history.date', $search);
                $this->db->group_end();
            }
            $this->db->order_by('live_class_history.id', 'desc');
            $this->db->limit($length, $start);
            $rows = $this->db->get()->result_array();

            $hasRec  = $this->db->field_exists('recording_file', 'live_class_history');
            $dlLabel = html_escape($this->lang->line('ltr_download_recording'));
            $dataarray = array();
            $count = $start + 1;
            foreach ($rows as $r) {
                $teacher  = isset($r['name']) ? html_escape($r['name']) : '';
                $endDisp  = isset($r['end_time']) ? trim((string)$r['end_time']) : '';
                $timeRange = html_escape($r['start_time'] . ($endDisp !== '' ? ' - ' . $endDisp : ''));
                $typeLabel = ((int)$r['type_class'] === 1) ? 'Legacy' : 'Jitsi';
                if ($hasRec && !empty($r['recording_file'])) {
                    $recCell = '<a class="edu_admin_btn btn-sm" href="' . html_escape(site_url('admin_profile/download_live_recording/' . (int)$r['id'])) . '" target="_blank" rel="noopener">' . $dlLabel . '</a>';
                } else {
                    $recCell = '—';
                }
                $dataarray[] = array(
                    '<input type="checkbox" class="checkOneRow" value="' . (int)$r['id'] . '">',
                    $count,
                    html_escape(isset($r['batch_name']) ? $r['batch_name'] : ''),
                    date('d-m-Y', strtotime($r['date'])),
                    $timeRange,
                    $typeLabel,
                    $teacher,
                    $recCell,
                );
                $count++;
            }

            $output = array(
                "draw"            => $draw,
                "recordsTotal"    => $recordsTotal,
                "recordsFiltered" => $recordsFiltered,
                "data"            => $dataarray,
            );
            echo json_encode($output, JSON_UNESCAPED_SLASHES);
        } else {
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    // =========================================================================
    //  Student: check if a live class is active for student's batch(es)
    // =========================================================================

    function checkActiveLiveClass() {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {
            $student_id    = (int)$this->session->userdata('uid');
            $session_batch = (string)$this->session->userdata('batch_id');
            $batch_ids     = array();

            if ($session_batch !== '') {
                $decoded = json_decode($session_batch, true);
                if (is_array($decoded)) {
                    foreach ($decoded as $bid) {
                        $bid = (int)$bid;
                        if ($bid > 0) { $batch_ids[] = $bid; }
                    }
                } else if (strpos($session_batch, ',') !== false) {
                    $parts = explode(',', $session_batch);
                    foreach ($parts as $bid) {
                        $bid = (int)trim($bid);
                        if ($bid > 0) { $batch_ids[] = $bid; }
                    }
                } else {
                    $single_batch = (int)$session_batch;
                    if ($single_batch > 0) {
                        $batch_ids[] = $single_batch;
                    }
                }
            }

            if (empty($batch_ids) && $student_id > 0) {
                $rows = $this->db_model->select_data('batch_id', 'sudent_batchs', array('student_id' => $student_id));
                if (!empty($rows)) {
                    foreach ($rows as $row) {
                        $bid = (int)$row['batch_id'];
                        if ($bid > 0) { $batch_ids[] = $bid; }
                    }
                }
            }

            $batch_ids = array_values(array_unique($batch_ids));
            if (empty($batch_ids)) {
                $resp = array('status' => 0);
                echo json_encode($resp, JSON_UNESCAPED_SLASHES);
                return;
            }

            $this->db->select('*');
            $this->db->from('live_class_history');
            $preferred_batch = (int)$this->session->userdata('batch_id');
            if ($preferred_batch > 0 && in_array($preferred_batch, $batch_ids)) {
                $this->db->where('batch_id', $preferred_batch);
            } else {
                $this->db->where_in('batch_id', $batch_ids);
            }
            $this->db->where('type_class', 2);
            $this->db->group_start();
            $this->db->where('end_time', '');
            $this->db->or_where('end_time IS NULL', null, false);
            $this->db->or_where('end_time', '0000-00-00 00:00:00');
            $this->db->group_end();
            $this->db->order_by('id', 'DESC');
            $this->db->limit(1);
            $active_class = $this->db->get()->row_array();

            if (!empty($active_class)) {
                $teacher = current($this->db_model->select_data('name,teach_image', 'users', array('id' => $active_class['uid']), 1));
                $subject = current($this->db_model->select_data('subject_name', 'subjects', array('id' => $active_class['subject_id']), 1));
                $chapter = current($this->db_model->select_data('chapter_name', 'chapters', array('id' => $active_class['chapter_id']), 1));

                $resp = array('status' => 1, 'data' => array(
                    'id'             => $active_class['id'],
                    'batchId'        => (int)$active_class['batch_id'],
                    'name'           => !empty($teacher['name']) ? $teacher['name'] : 'Teacher',
                    'teachImage'     => !empty($teacher['teach_image']) ? $teacher['teach_image'] : '',
                    'subjectName'    => !empty($subject['subject_name']) ? $subject['subject_name'] : 'Live Class',
                    'chapterName'    => !empty($chapter['chapter_name']) ? $chapter['chapter_name'] : 'Live Class',
                    'Type'           => 2,
                    'typeClass'      => 2,
                    'meeting_number' => (isset($active_class['meeting_number']) && !empty($active_class['meeting_number'])) ? $active_class['meeting_number'] : ''
                ));
            } else {
                $resp = array('status' => 0);
            }
            echo json_encode($resp, JSON_UNESCAPED_SLASHES);

        } else {
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    // =========================================================================
    //  Fetch a row from any table by ID (used by live class edit modal)
    // =========================================================================

    public function live_class_edit_common() {
        $table        = $_POST['table'];
        $setting_data = $this->db_model->select_data('*', $table, array('id' => $_POST['id']));
        echo json_encode($setting_data);
    }

    // =========================================================================
    //  Send OneSignal push notification when a live class starts
    // =========================================================================

    public function send_live_class_notification() {
        $this->load->library('OneSignalHelper');

        $batch_id    = $this->input->post('batch_id');
        $subject     = $this->input->post('subject');
        $teacher_name = $this->input->post('teacher_name');
        $start_time  = $this->input->post('start_time');

        $result = $this->onesignalhelper->sendLiveClassNotification(
            $batch_id,
            $subject,
            $teacher_name,
            $start_time
        );

        echo json_encode($result);
    }

    // =========================================================================
    //  Get Jitsi live class ID / meeting number for a batch
    // =========================================================================

    public function get_jetsi_live_class_id() {
        header('Content-Type: application/json');
        $this->db->db_debug = FALSE;
        ini_set('display_errors', 0);
        error_reporting(0);
        if (ob_get_level()) ob_clean();

        try {
            $batch_id = $this->input->post('batch_id');
            if (empty($batch_id)) {
                $batch_id = $this->input->post('batch');
            }

            if (empty($batch_id)) {
                echo json_encode(['status' => '0', 'message' => 'Batch ID required'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            if (!$this->db->table_exists('jetsi_setting')) {
                echo json_encode(['status' => '0', 'message' => 'Table jetsi_setting does not exist. Please create it first.'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            $this->db->select('id, meeting_number');
            $this->db->from('jetsi_setting');
            $this->db->where('batch', $batch_id);
            $query = $this->db->get();

            $db_error = $this->db->error();
            if (!empty($db_error['message'])) {
                echo json_encode(['status' => '0', 'message' => 'Database error: ' . $db_error['message']], JSON_UNESCAPED_SLASHES);
                exit;
            }

            if ($query && $query->num_rows() > 0) {
                $row = $query->row();
                echo json_encode([
                    'status'       => '1',
                    'live_class_id' => $row->id,
                    'meeting_id'   => $row->meeting_number,
                    'topic'        => ''
                ], JSON_UNESCAPED_SLASHES);
            } else {
                echo json_encode(['status' => '0', 'message' => 'No Jitsi configuration found for this batch'], JSON_UNESCAPED_SLASHES);
            }
        } catch (Exception $e) {
            echo json_encode(['status' => '0', 'message' => 'Error: ' . $e->getMessage()], JSON_UNESCAPED_SLASHES);
        }
        exit;
    }

    // =========================================================================
    //  Teacher heartbeat ping — called every 30 s to keep live class alive.
    //  Also handles action=end for window-close / forced termination.
    // =========================================================================

    public function live_class_heartbeat() {
        header('Content-Type: application/json');
        $this->db->db_debug = FALSE;
        ini_set('display_errors', 0);
        error_reporting(0);
        if (ob_get_level()) ob_clean();

        try {
            $live_class_id = (int)$this->input->post('live_class_id');
            $end_token     = trim((string)$this->input->post('end_token'));
            $action        = trim((string)$this->input->post('action')); // 'ping' | 'end'

            if ($live_class_id <= 0) {
                echo json_encode(['status' => '0', 'message' => 'live_class_id required'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            // Lazy schema migration — add columns if they do not exist
            if (!$this->db->field_exists('last_heartbeat_at', 'live_class_history')) {
                $this->db->query("ALTER TABLE `live_class_history` ADD COLUMN `last_heartbeat_at` DATETIME NULL AFTER `end_time`");
            }
            if (!$this->db->field_exists('heartbeat_token', 'live_class_history')) {
                $this->db->query("ALTER TABLE `live_class_history` ADD COLUMN `heartbeat_token` VARCHAR(64) NULL AFTER `last_heartbeat_at`");
            }

            $classRow = current($this->db_model->select_data('id,uid,end_time,heartbeat_token,date,start_time', 'live_class_history', array('id' => $live_class_id), 1));
            if (empty($classRow)) {
                echo json_encode(['status' => '0', 'message' => 'Class not found'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            $alreadyEnded = !empty($classRow['end_time'])
                && $classRow['end_time'] !== ''
                && $classRow['end_time'] !== '0000-00-00 00:00:00';

            // Auth: valid PHP session (normal) OR stored end_token (beforeunload path)
            $session_uid  = (int)$this->session->userdata('uid');
            $session_role = (string)$this->session->userdata('role');
            $is_owner     = ($session_uid > 0 && (int)$classRow['uid'] === $session_uid);
            $is_admin     = ($session_uid > 0 && ($session_role === '1' || (int)$session_role === 1));
            $token_match  = ($end_token !== '' && !empty($classRow['heartbeat_token']) && hash_equals($classRow['heartbeat_token'], $end_token));

            if (!$is_owner && !$is_admin && !$token_match) {
                echo json_encode(['status' => '0', 'message' => 'Unauthorized'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            // Force-end action (teacher closed window / pressed hangup via token)
            if ($action === 'end') {
                if ($alreadyEnded) {
                    echo json_encode(['status' => '1', 'already_ended' => '1'], JSON_UNESCAPED_SLASHES);
                    exit;
                }
                $this->db_model->update_data_limit('live_class_history', array('end_time' => date('h:i:s a')), array('id' => $live_class_id), 1);
                echo json_encode(['status' => '1', 'ended' => '1'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            // Regular heartbeat ping
            if ($alreadyEnded) {
                echo json_encode(['status' => '1', 'active' => '0'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            // 3-hour hard limit
            $classStartStr = trim($classRow['date'] . ' ' . $classRow['start_time']);
            $classStart    = strtotime($classStartStr);
            if ($classStart > 0 && (time() - $classStart) > (3 * 3600)) {
                $this->db_model->update_data_limit('live_class_history', array('end_time' => date('h:i:s a')), array('id' => $live_class_id), 1);
                echo json_encode(['status' => '1', 'active' => '0', 'auto_expired' => '1', 'reason' => '3h_limit'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            // Update heartbeat timestamp and return/store end_token for beforeunload use
            $storedToken = $classRow['heartbeat_token'];
            $updateData  = array('last_heartbeat_at' => date('Y-m-d H:i:s'));
            if (empty($storedToken)) {
                $storedToken = bin2hex(random_bytes(24));
                $updateData['heartbeat_token'] = $storedToken;
            }
            $this->db_model->update_data_limit('live_class_history', $updateData, array('id' => $live_class_id), 1);

            echo json_encode(['status' => '1', 'active' => '1', 'end_token' => $storedToken], JSON_UNESCAPED_SLASHES);
        } catch (Exception $e) {
            echo json_encode(['status' => '0', 'message' => 'Error: ' . $e->getMessage()], JSON_UNESCAPED_SLASHES);
        }
        exit;
    }

    // =========================================================================
    //  Check if Jitsi class is currently active for a batch (student polling)
    //  Also auto-expires orphaned classes whose heartbeat is stale > 3 hours
    // =========================================================================

    public function get_jitsi_class_status() {
        header('Content-Type: application/json');
        $this->db->db_debug = FALSE;
        ini_set('display_errors', 0);
        error_reporting(0);

        if (ob_get_level()) ob_clean();

        try {
            $batch_id = $this->input->post('batch_id');
            if (empty($batch_id)) {
                echo json_encode(['status' => '0', 'active' => '0', 'message' => 'Batch ID required'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            if ($this->db->field_exists('students_camera_allowed', 'live_class_history')) {
                $this->db->select('id, students_camera_allowed');
            } else {
                $this->db->select('id');
            }
            $this->db->from('live_class_history');
            $this->db->where('batch_id', $batch_id);
            $this->db->where('type_class', 2);
            $this->db->group_start();
            $this->db->where('end_time', '');
            $this->db->or_where('end_time IS NULL', null, false);
            $this->db->or_where('end_time', '0000-00-00 00:00:00');
            $this->db->group_end();
            $this->db->order_by('id', 'DESC');
            $this->db->limit(1);
            $query = $this->db->get();

            $db_error = $this->db->error();
            if (!empty($db_error['message'])) {
                echo json_encode(['status' => '0', 'active' => '0', 'message' => 'Database error: ' . $db_error['message']], JSON_UNESCAPED_SLASHES);
                exit;
            }

            if ($query && $query->num_rows() > 0) {
                $row = $query->row_array();

                // Auto-expire stale classes (heartbeat older than 3 hours)
                $MAX_STALE_SECONDS = 3 * 3600;
                if ($this->db->field_exists('last_heartbeat_at', 'live_class_history')) {
                    $hbRow = current($this->db_model->select_data('id, last_heartbeat_at, date, start_time', 'live_class_history', array('id' => $row['id']), 1));
                    if (!empty($hbRow)) {
                        $now   = time();
                        $stale = false;

                        if (!empty($hbRow['last_heartbeat_at']) && $hbRow['last_heartbeat_at'] !== '0000-00-00 00:00:00') {
                            $lastHb = strtotime($hbRow['last_heartbeat_at']);
                            if ($lastHb > 0 && ($now - $lastHb) > $MAX_STALE_SECONDS) {
                                $stale = true;
                            }
                        } else {
                            $classStartStr = trim($hbRow['date'] . ' ' . $hbRow['start_time']);
                            $classStart    = strtotime($classStartStr);
                            if ($classStart > 0 && ($now - $classStart) > $MAX_STALE_SECONDS) {
                                $stale = true;
                            }
                        }

                        if ($stale) {
                            $this->db_model->update_data_limit(
                                'live_class_history',
                                array('end_time' => date('h:i:s a')),
                                array('id' => $row['id']),
                                1
                            );
                            echo json_encode(['status' => '1', 'active' => '0', 'students_camera_allowed' => '0', 'auto_expired' => '1'], JSON_UNESCAPED_SLASHES);
                            exit;
                        }
                    }
                }

                $cam = '0';
                if (isset($row['students_camera_allowed'])) {
                    $cam = ((int)$row['students_camera_allowed'] === 1) ? '1' : '0';
                }
                echo json_encode([
                    'status'                 => '1',
                    'active'                 => '1',
                    'students_camera_allowed' => $cam
                ], JSON_UNESCAPED_SLASHES);
            } else {
                echo json_encode([
                    'status'                 => '1',
                    'active'                 => '0',
                    'students_camera_allowed' => '0'
                ], JSON_UNESCAPED_SLASHES);
            }
        } catch (Exception $e) {
            echo json_encode(['status' => '0', 'active' => '0', 'message' => 'Error: ' . $e->getMessage()], JSON_UNESCAPED_SLASHES);
        }
        exit;
    }

    // =========================================================================
    //  Force-end a Jitsi class (teacher hangup button / admin action)
    // =========================================================================

    public function force_end_jitsi_class() {
        header('Content-Type: application/json');
        $this->db->db_debug = FALSE;
        ini_set('display_errors', 0);
        error_reporting(0);

        if (ob_get_level()) ob_clean();

        try {
            $live_class_id = (int)$this->input->post('live_class_id');
            $terminate     = trim((string)$this->input->post('terminate'));
            $session_role  = $this->session->userdata('role');
            $session_uid   = (int)$this->session->userdata('uid');
            if ($live_class_id <= 0) {
                echo json_encode(['status' => '0', 'message' => 'Live class ID required'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            // Student sessions must never be able to terminate classes.
            if ($session_uid <= 0 || $session_role === 'student') {
                echo json_encode(['status' => '0', 'message' => 'Unauthorized'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            // Prevent accidental auto-end from browser lifecycle events.
            if ($terminate !== '1') {
                echo json_encode(['status' => '1', 'ignored' => '1'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            $class_row = current($this->db_model->select_data('id,uid', 'live_class_history', array('id' => $live_class_id), 1));
            if (empty($class_row)) {
                echo json_encode(['status' => '0', 'message' => 'Live class not found'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            $is_admin       = ((string)$session_role === '1' || (int)$session_role === 1);
            $is_owner_teacher = ((int)$class_row['uid'] === $session_uid);
            if (!$is_admin && !$is_owner_teacher) {
                echo json_encode(['status' => '0', 'message' => 'Not allowed'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            $update = array('end_time' => date('h:i:s a'));
            $ins    = $this->db_model->update_data_limit('live_class_history', $update, array('id' => $live_class_id), 1);

            if ($ins) {
                echo json_encode(['status' => '1'], JSON_UNESCAPED_SLASHES);
            } else {
                echo json_encode(['status' => '0', 'message' => 'Unable to end class'], JSON_UNESCAPED_SLASHES);
            }
        } catch (Exception $e) {
            echo json_encode(['status' => '0', 'message' => 'Error: ' . $e->getMessage()], JSON_UNESCAPED_SLASHES);
        }
        exit;
    }

    // =========================================================================
    //  Toggle whether students may turn their cameras on during a live class
    // =========================================================================

    public function set_jitsi_student_camera_policy() {
        header('Content-Type: application/json');
        $this->db->db_debug = FALSE;
        ini_set('display_errors', 0);
        error_reporting(0);
        if (ob_get_level()) {
            ob_clean();
        }

        try {
            $live_class_id  = (int)$this->input->post('live_class_id');
            $camera_allowed = trim((string)$this->input->post('camera_allowed'));
            $session_role   = $this->session->userdata('role');
            $session_uid    = (int)$this->session->userdata('uid');

            if ($live_class_id <= 0) {
                echo json_encode(['status' => '0', 'message' => 'Live class ID required'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            $role_str = trim((string)$session_role);
            $role_int = (int)$session_role;
            $is_student_session = ($role_str === 'student' || $role_int === 2);
            if ($session_uid <= 0 || $is_student_session) {
                echo json_encode(['status' => '0', 'message' => 'Unauthorized'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            if (!$this->db->field_exists('students_camera_allowed', 'live_class_history')) {
                echo json_encode(['status' => '0', 'message' => 'Run DB migration: add students_camera_allowed to live_class_history'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            $class_row = current($this->db_model->select_data('id,uid', 'live_class_history', array('id' => $live_class_id), 1));
            if (empty($class_row)) {
                echo json_encode(['status' => '0', 'message' => 'Live class not found'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            $is_admin       = ((string)$session_role === '1' || (int)$session_role === 1);
            $is_owner_teacher = ((int)$class_row['uid'] === $session_uid);
            if (!$is_admin && !$is_owner_teacher) {
                echo json_encode(['status' => '0', 'message' => 'Not allowed'], JSON_UNESCAPED_SLASHES);
                exit;
            }

            $val = ($camera_allowed === '1') ? 1 : 0;
            $ins = $this->db_model->update_data_limit(
                'live_class_history',
                array('students_camera_allowed' => $val),
                array('id' => $live_class_id),
                1
            );

            echo json_encode(['status' => $ins ? '1' : '0', 'students_camera_allowed' => (string)$val], JSON_UNESCAPED_SLASHES);
        } catch (Exception $e) {
            echo json_encode(['status' => '0', 'message' => 'Error: ' . $e->getMessage()], JSON_UNESCAPED_SLASHES);
        }
        exit;
    }

} // end class LiveClassAjax

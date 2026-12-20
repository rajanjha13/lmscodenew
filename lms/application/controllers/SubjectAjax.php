<?php
if (!defined('BASEPATH')) exit('No Direct Script Access Allowed');

require_once APPPATH . 'controllers/Ajaxcall.php';

class SubjectAjax extends Ajaxcall {
    public function __construct() { 
        parent::__construct(); 
    }

    // =========================================================================
    //  Function: get_chapter 
    // =========================================================================
    public function get_chapter() {
      try {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {
            if (!empty($this->input->post('subject', TRUE))) {
                $subject = (int) $this->input->post('subject', TRUE);
                if ($subject <= 0) {
                    echo json_encode(array('status' => 0, 'data' => array()));
                    return;
                }
                $chapterData = array();

                if (!empty($this->input->post('batch_id', TRUE))) {
                    if (is_array($this->input->post('batch_id'))) {
                        $batch_id_array = array_values(array_filter(array_map('intval', $this->input->post('batch_id', TRUE))));
                        if (empty($batch_id_array)) {
                            echo json_encode(array('status' => 0, 'data' => array()));
                            return;
                        }
                        $batch_id = implode(', ', $batch_id_array);
                        
                        if (count($batch_id_array) > 1) {
                            $chaData = $this->db_model->custom_slect_query("SELECT `id`,`chapter` FROM batch_subjects WHERE `batch_id` IN ($batch_id) AND `subject_id` = ? ORDER BY `id` DESC", array($subject));
                            $chapterArray = array();
                            foreach ($chaData as $key => $value) {
                                $decoded = json_decode($value['chapter'], true);
                                if (is_array($decoded)) $chapterArray[] = array_map('intval', $decoded);
                            }
                            $a_diff = !empty($chapterArray) ? call_user_func_array('array_intersect', $chapterArray) : array();
                            if (!empty($a_diff)) {
                                $chapterData = $this->db_model->select_data('id,chapter_name,no_of_questions', 'chapters', array('subject_id' => $subject), '', array('id', 'desc'), '', '', '', '', array('id', implode(',', $a_diff)));
                            }
                        } else {
                            $chaData = $this->db_model->custom_slect_query("SELECT `id`,`chapter` FROM batch_subjects WHERE `batch_id` IN ($batch_id) AND `subject_id` = ? ORDER BY `id` DESC", array($subject));
                            if (!empty($chaData)) {
                                $chaData = current($chaData);
                                $chapterArray = json_decode($chaData['chapter'], true);
                                if (!empty($chapterArray) && is_array($chapterArray)) {
                                    $chapterArray = array_map('intval', $chapterArray);
                                    $chapterData = $this->db_model->select_data('id,chapter_name,no_of_questions', 'chapters', array('subject_id' => $subject), '', array('id', 'desc'), '', '', '', '', array('id', implode(',', $chapterArray)));
                                }
                            }
                        }
                    } else {
                        // Batch ID is not an array
                        $batch_id = (int) $this->input->post('batch_id', TRUE);
                        $chaData = $this->db_model->custom_slect_query("SELECT `id`,`chapter` FROM batch_subjects WHERE `batch_id` = ? AND `subject_id` = ? ORDER BY `id` DESC", array($batch_id, $subject));
                        if (!empty($chaData)) {
                            $chaData = current($chaData);
                            $chapterArray = json_decode($chaData['chapter'], true);
                            if (!empty($chapterArray) && is_array($chapterArray)) {
                                $chapterArray = array_map('intval', $chapterArray);
                                $chapterData = $this->db_model->select_data('id,chapter_name,no_of_questions', 'chapters', array('subject_id' => $subject), '', array('id', 'desc'), '', '', '', '', array('id', implode(',', $chapterArray)));
                            }
                        }
                    }
                } else {
                    $role = $this->session->userdata('role');
                    if ($role == 2 || $role == 'student') {
                        $batch_id = $this->session->userdata('batch_id');
                        if (!empty($batch_id)) {
                            $batch_id_esc = $this->db->escape($batch_id);
                            $subject_esc  = $this->db->escape($subject);
                            $chaData = $this->db_model->custom_slect_query("SELECT `chapter` FROM batch_subjects use index (id) WHERE `batch_id` = $batch_id_esc AND `subject_id` = $subject_esc ORDER BY `id` DESC LIMIT 1");
                            if (!empty($chaData)) {
                                $chapterArray = json_decode($chaData[0]['chapter'], true);
                                if (!empty($chapterArray)) {
                                    $chapterData = $this->db_model->select_data('id,chapter_name,no_of_questions', 'chapters use index (id)', array('subject_id' => $subject), '', array('id', 'desc'), '', '', '', '', array('id', implode(',', $chapterArray)));
                                }
                            }
                        } else {
                            // Fallback: no batch in session, show all chapters for subject
                            $chapterData = $this->db_model->select_data('id,chapter_name,no_of_questions', 'chapters use index (id)', array('subject_id' => $subject), '', array('id', 'desc'));
                        }
                    } else {
                        $chapterData = $this->db_model->select_data('id,chapter_name,no_of_questions', 'chapters use index (id)', array('subject_id' => $subject), '', array('id', 'desc'));
                    }
                }

                $role = $this->session->userdata('role');
                if (($role == 2 || $role == 'student')) {
                    $student_batch_id = trim((string)$this->session->userdata('batch_id'));
                    $subject_id = ctype_digit((string)$subject) ? (int)$subject : 0;
                    if ($student_batch_id !== '' && $subject_id > 0) {
                        $chapterMap = array();
                        if (!empty($chapterData)) {
                            foreach ($chapterData as $row) {
                                if (!empty($row['id'])) {
                                    $chapterMap[(int)$row['id']] = $row;
                                }
                            }
                        }

                        $batch_sql_parts = array();
                        $batch_sql_parts[] = 'batch = ' . $this->db->escape($student_batch_id);
                        $batch_sql_parts[] = 'batch LIKE ' . $this->db->escape('%"' . $student_batch_id . '"%');
                        $batch_sql_parts[] = 'batch LIKE ' . $this->db->escape('%[' . $student_batch_id . ',%');
                        $batch_sql_parts[] = 'batch LIKE ' . $this->db->escape('%,'.$student_batch_id.',%');
                        $batch_sql_parts[] = 'batch LIKE ' . $this->db->escape('%,'.$student_batch_id.']%');
                        $batch_sql_parts[] = 'batch LIKE ' . $this->db->escape('%[' . $student_batch_id . ']%');

                        $sub_row = $this->db_model->select_data('subject_name', 'subjects', array('id' => $subject_id), 1);
                        $subject_name = !empty($sub_row[0]['subject_name']) ? trim((string)$sub_row[0]['subject_name']) : '';
                        $sub_parts = array(
                            'subject = ' . $this->db->escape((string)$subject_id),
                            'subject LIKE ' . $this->db->escape('%"' . $subject_id . '"%'),
                            'subject LIKE ' . $this->db->escape('%[' . $subject_id . ',%'),
                            'subject LIKE ' . $this->db->escape('%,' . $subject_id . ',%'),
                            'subject LIKE ' . $this->db->escape('%,' . $subject_id . ']%'),
                            'subject LIKE ' . $this->db->escape('%[' . $subject_id . ']%'),
                            'subject IS NULL',
                            "subject = ''",
                        );
                        if ($subject_name !== '') {
                            $sub_parts[] = 'LOWER(TRIM(subject)) = ' . $this->db->escape(strtolower($subject_name));
                        }
                        $subject_where = '(' . implode(' OR ', $sub_parts) . ')';

                        $topic_rows = $this->db_model->custom_slect_query(
                            'SELECT DISTINCT topic FROM video_lectures WHERE status = 1 AND (' . implode(' OR ', array_unique($batch_sql_parts)) . ') AND ' . $subject_where
                        );

                        if (!empty($topic_rows)) {
                            foreach ($topic_rows as $topic_row) {
                                $raw_topic = isset($topic_row['topic']) ? trim((string)$topic_row['topic']) : '';
                                if ($raw_topic === '') {
                                    continue;
                                }

                                $topic_candidates = array($raw_topic);
                                $normalized_topic = str_replace(array('[', ']', '"', "'"), '', $raw_topic);
                                foreach (explode(',', $normalized_topic) as $topic_part) {
                                    $topic_part = trim($topic_part);
                                    if ($topic_part !== '') {
                                        $topic_candidates[] = $topic_part;
                                    }
                                }

                                foreach (array_unique($topic_candidates) as $topic_candidate) {
                                    $chapter_row = array();
                                    if (ctype_digit($topic_candidate)) {
                                        $chapter_match = $this->db_model->select_data(
                                            'id,chapter_name,no_of_questions',
                                            'chapters use index (id)',
                                            array('id' => (int)$topic_candidate, 'subject_id' => $subject_id),
                                            1,
                                            array('id', 'desc')
                                        );
                                        if (!empty($chapter_match)) {
                                            $chapter_row = $chapter_match[0];
                                        }
                                    }

                                    if (empty($chapter_row)) {
                                        $chapter_match = $this->db_model->select_data(
                                            'id,chapter_name,no_of_questions',
                                            'chapters use index (id)',
                                            array('chapter_name' => $topic_candidate, 'subject_id' => $subject_id),
                                            1,
                                            array('id', 'desc')
                                        );
                                        if (!empty($chapter_match)) {
                                            $chapter_row = $chapter_match[0];
                                        }
                                    }

                                    if (!empty($chapter_row['id'])) {
                                        $chapterMap[(int)$chapter_row['id']] = $chapter_row;
                                    }
                                }
                            }
                        }

                        if (!empty($chapterMap)) {
                            $chapterData = array_values($chapterMap);
                        }
                    }
                }

                // Filter chapters for student role
                if (($role == 2 || $role == 'student') && !empty($chapterData)) {
                    $filteredChapters = array();
                    $batch_id = trim((string)$this->session->userdata('batch_id'));
                    if ($batch_id !== '') {
                        foreach ($chapterData as $chaptr) {
                            $c_id = isset($chaptr['id']) ? trim((string)$chaptr['id']) : '';
                            $c_name = isset($chaptr['chapter_name']) ? trim((string)$chaptr['chapter_name']) : '';
                            $batch_sql_parts = array();
                            $batch_sql_parts[] = 'batch = ' . $this->db->escape($batch_id);
                            $batch_sql_parts[] = 'batch LIKE ' . $this->db->escape('%"' . $batch_id . '"%');
                            $batch_sql_parts[] = 'batch LIKE ' . $this->db->escape('%[' . $batch_id . ',%');
                            $batch_sql_parts[] = 'batch LIKE ' . $this->db->escape('%,' . $batch_id . ',%');
                            $batch_sql_parts[] = 'batch LIKE ' . $this->db->escape('%,' . $batch_id . ']%');
                            $batch_sql_parts[] = 'batch LIKE ' . $this->db->escape('%[' . $batch_id . ']%');

                            $topic_sql_parts = array();
                            if ($c_id !== '') {
                                $topic_sql_parts[] = 'topic = ' . $this->db->escape($c_id);
                                $topic_sql_parts[] = 'topic LIKE ' . $this->db->escape('%"' . $c_id . '"%');
                                $topic_sql_parts[] = 'topic LIKE ' . $this->db->escape('%[' . $c_id . ',%');
                                $topic_sql_parts[] = 'topic LIKE ' . $this->db->escape('%,' . $c_id . ',%');
                                $topic_sql_parts[] = 'topic LIKE ' . $this->db->escape('%,' . $c_id . ']%');
                                $topic_sql_parts[] = 'topic LIKE ' . $this->db->escape('%[' . $c_id . ']%');
                                $topic_sql_parts[] = 'topic LIKE ' . $this->db->escape($c_id . ',%');
                                $topic_sql_parts[] = 'topic LIKE ' . $this->db->escape('%,' . $c_id);
                            }
                            if ($c_name !== '') {
                                $topic_sql_parts[] = 'topic = ' . $this->db->escape($c_name);
                                $topic_sql_parts[] = 'topic LIKE ' . $this->db->escape('%' . $c_name . '%');
                            }

                            $v_sql = 'SELECT id FROM video_lectures WHERE status = 1'
                                . ' AND (' . implode(' OR ', array_unique($batch_sql_parts)) . ')'
                                . ' AND (' . implode(' OR ', array_unique($topic_sql_parts)) . ')';
                            $v_sql .= ' LIMIT 1';

                            try {
                                $has_video = $this->db_model->custom_slect_query($v_sql);
                            } catch (Exception $e) {
                                $has_video = array();
                            }
                            if (!empty($has_video)) {
                                $filteredChapters[] = $chaptr;
                            }
                        }
                        $chapterData = $filteredChapters;
                    }
                }

                $html = '';
                if (!empty($chapterData)) {
                    foreach ($chapterData as $chaptr) {
                        $chcount = ($chaptr['no_of_questions'] != 0) ? ' - (' . $chaptr['no_of_questions'] . ')' : '';
                        $html .= '<option value="' . $chaptr['id'] . '">' . $chaptr['chapter_name'] . $chcount . '</option>';
                    }
                }

                $teacherHtml = '';
                if (!empty($this->input->post('teacher', TRUE))) {
                    $sub_str = (string)$subject;
                    
                    // 1. Try teachers matching subject in teach_subject
                    $this->db->select('id, name');
                    $this->db->from('users');
                    $this->db->group_start();
                    $this->db->where('role', 3);
                    $this->db->or_where('role', '3');
                    $this->db->or_where('role', 'teacher');
                    $this->db->group_end();
                    $this->db->group_start();
                    $this->db->like('teach_subject', '"' . $sub_str . '"', 'both');
                    $this->db->or_like('teach_subject', '[' . $sub_str . ',', 'both');
                    $this->db->or_like('teach_subject', ',' . $sub_str . ',', 'both');
                    $this->db->or_like('teach_subject', ',' . $sub_str . ']', 'both');
                    $this->db->or_like('teach_subject', '[' . $sub_str . ']', 'both');
                    $this->db->or_where('teach_subject', $sub_str);
                    $this->db->group_end();
                    $this->db->order_by('id', 'DESC');
                    $teacherData = $this->db->get()->result_array();

                    // 2. Fallback: Active teachers for institute
                    if (empty($teacherData)) {
                        $admin_uid = (int)$this->session->userdata('uid');
                        $admin_id_sess = (int)$this->session->userdata('admin_id');
                        $this->db->select('id, name');
                        $this->db->from('users');
                        $this->db->group_start();
                        $this->db->where('role', 3);
                        $this->db->or_where('role', '3');
                        $this->db->or_where('role', 'teacher');
                        $this->db->group_end();
                        if ($admin_uid > 0 || $admin_id_sess > 0) {
                            $this->db->group_start();
                            if ($admin_uid > 0) {
                                $this->db->where('parent_id', $admin_uid);
                                $this->db->or_where('admin_id', $admin_uid);
                            }
                            if ($admin_id_sess > 0) {
                                $this->db->or_where('parent_id', $admin_id_sess);
                                $this->db->or_where('admin_id', $admin_id_sess);
                            }
                            $this->db->group_end();
                        }
                        $this->db->order_by('id', 'DESC');
                        $teacherData = $this->db->get()->result_array();
                    }

                    // 3. Fallback: Any teacher in users table
                    if (empty($teacherData)) {
                        $this->db->select('id, name');
                        $this->db->from('users');
                        $this->db->group_start();
                        $this->db->where('role', 3);
                        $this->db->or_where('role', '3');
                        $this->db->or_where('role', 'teacher');
                        $this->db->group_end();
                        $this->db->order_by('id', 'DESC');
                        $teacherData = $this->db->get()->result_array();
                    }

                    $teacherHtml = '<option value="">' . $this->lang->line('ltr_select_teacher') . '</option>';
                    if (!empty($teacherData)) {
                        foreach ($teacherData as $teachr) {                          
                            $teacherHtml .= '<option value="' . $teachr['id'] . '">' . $teachr['name'] . '</option>';
                        }
                    }
                }
                
                $resp = array('status' => 1, 'html' => $html, 'teacherHtml' => $teacherHtml);
                
                if (ob_get_level()) ob_clean(); 
                echo json_encode($resp, JSON_UNESCAPED_SLASHES);
                exit;
            }
        } else {
            if (ob_get_level()) ob_clean(); 
            echo json_encode(array('status' => 0, 'msg' => $this->lang->line('ltr_not_allowed_msg')));
            exit;
        }
      } catch (Exception $e) {
          if (ob_get_level()) ob_clean();
          echo json_encode(array('status' => 0, 'html' => '', 'msg' => 'Error loading chapters'), JSON_UNESCAPED_SLASHES);
          exit;
      }
    }

    // =========================================================================
    //  Function: ensure_general_chapter
    // =========================================================================
    protected function ensure_general_chapter($subject_id = 0){
        $subject_id = (int)$subject_id;
        if($subject_id <= 0){
            return 0;
        }
        $chapter = $this->db_model->select_data('id','chapters use index (id)',array('subject_id'=>$subject_id),1,array('id','asc'));
        if(!empty($chapter)){
            return (int)$chapter[0]['id'];
        }
        $this->db_model->insert_data('chapters',array(
            'chapter_name' => 'General',
            'subject_id' => $subject_id,
            'status' => 1,
            'no_of_questions' => 0
        ));
        return (int)$this->db->insert_id();
    }

    // =========================================================================
    //  Function: resolve_exam_topic_id_from_post_data
    // =========================================================================
    protected function resolve_exam_topic_id_from_post_data($data_arr, $batch_id, $subject_id){
        $this->load->helper('test_topic');
        test_topic_ensure_schema($this->db);
        $topic_id = isset($data_arr['topic_id']) ? (int)$data_arr['topic_id'] : 0;
        if($topic_id <= 0 || $batch_id <= 0 || $subject_id <= 0){
            return null;
        }
        $admin_id = $this->get_admin_id_for_current_user();
        $row = $this->db_model->select_data('id','test_topics',array(
            'id'=>$topic_id,
            'admin_id'=>$admin_id,
            'batch_id'=>(int)$batch_id,
            'subject_id'=>(int)$subject_id,
            'status'=>1
        ),1);
        return !empty($row) ? $topic_id : null;
    }

    // =========================================================================
    //  Function: require_exam_topic_id_or_fail
    // =========================================================================
    protected function require_exam_topic_id_or_fail($topic_id){
        $topic_id = (int)$topic_id;
        if($topic_id > 0){
            return true;
        }
        if (ob_get_level()) ob_clean(); 
        echo json_encode(array('status'=>0,'msg'=>'Please select or create a topic under the selected subject before creating the test.'),JSON_UNESCAPED_SLASHES);
        return false;
    }

    // =========================================================================
    //  Function: change_chapter_staus
    // =========================================================================
    function change_chapter_staus(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('id'))){
                $prevData = $this->db_model->select_data('chapter_status,chapter_complt_date, chapter','batch_subjects use index (id)',array('id'=>$this->input->post('id')));
                if(!empty($prevData[0]['chapter_status'])){
                    $prevStatus = json_decode($prevData[0]['chapter_status'],true);
                    $newstatus = array_unique(array_merge($prevStatus,array($this->input->post('chapter'))));
                    
                    $prevCmplt = json_decode($prevData[0]['chapter_complt_date'],true);
                   
                    $newcmplt = $prevCmplt + array($this->input->post('chapter') => date('d-m-Y'));
                    $data = array('chapter_status'=>json_encode($newstatus),'chapter_complt_date'=>json_encode($newcmplt));
                }else{
                    $data = array('chapter_status'=>json_encode(array($this->input->post('chapter'))),'chapter_complt_date'=>json_encode(array($this->input->post('chapter') => date('d-m-Y'))));
                }
            
               if((count(json_decode($data['chapter_status'])))==(count(json_decode($prevData[0]['chapter'])))){
                   $data['total_chapter_complt_date']= date('Y-m-d H:i:s');
                   $ins = $this->db_model->update_data_limit('batch_subjects',$this->security->xss_clean($data),array('id'=>$this->input->post('id')));
               }else{
                $ins = $this->db_model->update_data_limit('batch_subjects',$this->security->xss_clean($data),array('id'=>$this->input->post('id')));
               }
                if($ins){
                    $resp = array('status'=>1);
                }else{
                    $resp = array('status'=>0);
                }
                if (ob_get_level()) ob_clean(); 
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                exit;
            }
        } 
    }

    // =========================================================================
    //  Function: subject_table
    // =========================================================================
    function subject_table(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
            $get = $this->input->get(NULL,TRUE);

            if(isset($post['length']) && $post['length']>0){
                if(isset($post['start']) && !empty($post['start'])){
                    $limit = array($post['length'],$post['start']);
                    $count = $post['start']+1;
                }else{ 
                    $limit = array($post['length'],0);
                    $count = 1;
                }
            }else{
                $limit = '';
                $count = 1;
            }
        
            if($post['search']['value'] != ''){
                $like = array('subject_name',$post['search']['value']);
            }else{
               $like = ''; 
               $or_like='';
            }
                if(isset($get['admin'])){
                if($get['admin']!=''){   
                    $like = array('admin_id',$get['admin']); 
                }
            }
            if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){  
                    $cond = array('admin_id'=>$this->session->userdata('uid'));
              }else if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 0){
                  $cond = array('admin_id'=>$this->session->userdata('uid'));
              }
              else if($this->session->userdata('role') == 3){
                  $cond = array('admin_id'=>$this->session->userdata('admin_id'));
              }else if($this->session->userdata('role') == 'student'){
                  $cond = array('admin_id'=>$this->session->userdata('admin_id'),'status'=>1);
              }
            $subject_data = $this->db_model->select_data('*','subjects use index (id)',$cond,$limit,array('id','desc'),$like,'','',$or_like);
             if(!empty($subject_data)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }
    
                foreach($subject_data as $subject){
                    $chapterData = $this->db_model->select_data('id,chapter_name','chapters use index (id)',array('subject_id'=>$subject['id']),'',array('id','ASC'));            
                    $allchapters = '';
                    foreach($chapterData as $chaptr){
                        $chapter_nameWord = $this->readMoreChapter($chaptr['chapter_name'], 'Chapter name','15');
                        
                        $allchapters .= '<p class="chapter_wrap"><span>'.$chapter_nameWord.'</span><span class="ChapterEditDltWrap" data-word="'.$chaptr['chapter_name'].'" data-id="'.$chaptr['id'].'" data-sid="'.$subject['id'].'"><span class="editChapterName"><i class="icofont-edit"></i></span><span class="deleteChapterName"><i class="fa fa-times"></i></span></span></p>';
                    }
    
                 if($_SESSION['admin_id']!=$subject['admin_id']){
                    if($subject['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton"  data-id="'.$subject['id'].'" data-table ="subjects" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$subject['id'].'" data-table ="subjects" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                }else{
                   if($subject['status'] == 1){
                    $statusDrop = '<div class="admin_tbl_status_wrap disabled button_disbled_cursor"><a class="tbl_status_btn light_sky_bg" data-id="'.$subject['id'].'" data-table ="subjects" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap disabled button_disbled_cursor">
                    <a class="tbl_status_btn light_red_bg " data-id="'.$subject['id'].'" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                }
                if($_SESSION['admin_id']!=$subject['admin_id']){
                    $action = '<p class="actions_wrap"><a class="btn_edit edit_SbjectChaptr" title="Edit" data-id="'.$subject['id'].'"><i class="fa fa-edit"></i></a>
                    <a class="deleteSubject btn_delete" title="Delete" data-id="'.$subject['id'].'"><i class="fa fa-trash"></i></a>
                    <a class="addChapers" data-id="'.$subject['id'].'" title="add chapter"><i class="fa fa-plus""></i></a></p>';
                }else{
                   $action = '<p class="actions_wrap"><a class="btn_edit" title="Edit"><i class="fa fa-edit disabled"></i></a>
                              <a class=" btn_delete button_disbled_cursor"><i class="fa fa-trash disabled"></i></a>
                              <a class="button_disbled_cursor"  title="add chapter"><i class="fa fa-plus disabled"></i></a></p>';
                }
                  $name = $this->db_model->select_data('*','users use index (id)',array('id'=>$subject['admin_id']),1);
                 
                     if($name){
                         if($name[0]['admin_id']==1 && $name[0]['super_admin'] == 1)
                         {
                             $added_by= $name[0]['name']."  (Super Admin) ";
                         }else{
                             $added_by = $name[0]['name']."  (Sub-Admin)";
                         }
                    
                     }else{
                         $added_by = '';
                     }
                    $dataarray[] = array(
                                '<input type="checkbox" class="checkOneRow" value="'.$subject['id'].'">',
                                $count,
                                $subject['subject_name'],
                                $allchapters,
                                $statusDrop,
                                $action,
                                $added_by
                    ); 
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('subjects use index (id)',$cond,'','',$like,'','',$or_like);
    
                $output = array(
                    "draw" => $post['draw'],
                    "recordsTotal" => $recordsTotal,
                    "recordsFiltered" => $recordsTotal,
                    "data" => $dataarray,
                );
    
            }else{
                $output = array(
                    "draw" => $post['draw'],
                    "recordsTotal" => 0,
                    "recordsFiltered" => 0,
                    "data" => array(),
                );
            }
            if (ob_get_level()) ob_clean(); 
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
            exit;
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    // =========================================================================
    //  Function: add_subject
    // =========================================================================
    function add_subject(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('name',TRUE))){
                $prevdata =  $this->db_model->select_data('id','subjects use index (id)',array('subject_name'=>$this->input->post('name',TRUE)),1,array('id','desc'));
       
                if(!empty($this->input->post('id',TRUE))){
                        $data_arr = array(
                            'subject_name'  =>  trim($this->input->post('name',TRUE))
                        );
                        $data_arr = $this->security->xss_clean($data_arr);
                        $ins = $this->db_model->update_data_limit('subjects',$data_arr,array('id'=>$this->input->post('id',TRUE)),1);
                        if($ins==true){
                            $resp = array('status'=>'1'); 
                        }else{
                            $resp = array('status'=>'0'); 
                        }
                   
                }else{
                        $data_arr = array(
                            'subject_name'  =>  trim($this->input->post('name',TRUE)),
                            'status'    =>  1,
                            'admin_id' => $this->session->userdata('uid')
                        ); 
                            $data_arr = $this->security->xss_clean($data_arr);
                            $ins = $this->db_model->insert_data('subjects',$data_arr);
                            if($ins==true){
                                $new_subject_id = $this->db->insert_id();
                                if ($new_subject_id > 0) {
                                    $teacher78 = $this->db_model->select_data('id,teach_subject','users',array('id'=>78),1);
                                    if (!empty($teacher78)) {
                                        $raw = isset($teacher78[0]['teach_subject']) ? $teacher78[0]['teach_subject'] : '';
                                        $teach_subjects = json_decode((string)$raw, true);
                                        if (!is_array($teach_subjects)) { $teach_subjects = array(); }
                                        $teach_subjects = array_map('strval', $teach_subjects);
                                        $new_sub_str = (string) $new_subject_id;
                                        if (!in_array($new_sub_str, $teach_subjects, true)) {
                                            $teach_subjects[] = $new_sub_str;
                                            $this->db->where('id', 78)->update('users', array('teach_subject' => json_encode(array_values($teach_subjects))));
                                        }
                                    }
                                }
                                $resp = array('status'=>'1'); 
                            }else{
                                $resp = array('status'=>'0'); 
                            }
                       
                }
                if (ob_get_level()) ob_clean(); 
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                exit;
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    // =========================================================================
    //  Function: deleteSubjects
    // =========================================================================
    function deleteSubjects(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('id',TRUE))){
                $res = $this->db_model->delete_data('subjects',array('id'=>$this->input->post('id',TRUE)));
                if($res){    
                    $this->db_model->delete_data('chapters',array('subject_id'=>$this->input->post('id',TRUE)));        
                    $this->db_model->delete_data('questions',array('subject_id'=>$this->input->post('id',TRUE)));        
                    $resp = array('status'=>'1', 'msg' =>$this->lang->line('ltr_char_qu_msg'));
                }else{
                    $resp = array('status'=>'0'); 
                }
                if (ob_get_level()) ob_clean(); 
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                exit;
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    // =========================================================================
    //  Function: add_chapter
    // =========================================================================
    function add_chapter(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('name',TRUE))){
                $chapters = explode(',',$this->input->post('name',TRUE));
                foreach($chapters as $chpt){
                    if(!empty($chpt)){
                        $prevData = $this->db_model->select_data('id','chapters use index (id)',array('subject_id'=>$this->input->post('sid',TRUE),'chapter_name'=>trim($chpt)));
                        if(empty($prevData)){
                            $this->db_model->insert_data('chapters',$this->security->xss_clean(array('chapter_name'=>trim($chpt),'subject_id'=>$this->input->post('sid',TRUE),'status'=>1,'no_of_questions'=>0)));
                        }else{
                            $resp = array('status'=>'2','char'=>trim($chpt));
                            if (ob_get_level()) ob_clean(); 
                            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                            exit;
                        }
                    }
                }
                $resp = array('status'=>'1');
                if (ob_get_level()) ob_clean(); 
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                exit;
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    // =========================================================================
    //  Function: edit_chapter
    // =========================================================================
    function edit_chapter(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('name',TRUE))){
                $prevchapt =  $this->db_model->select_data('id','chapters use index (id)',array('chapter_name'=>$this->input->post('name',TRUE),'subject_id'=>$this->input->post('sid',TRUE)),1);
                if(empty($prevchapt) || ($prevchapt[0]['id'] == $this->input->post('id',TRUE))){
                    $prevData = $this->db_model->select_data('id','chapters use index (id)',array('subject_id'=>$this->input->post('sid',TRUE),'id'=>$this->input->post('id',TRUE)),1);
                    if(!empty($prevData)){
                        $res = $this->db_model->update_data_limit('chapters',$this->security->xss_clean(array('chapter_name'=>trim($this->input->post('name',TRUE)))),array('subject_id'=>$this->input->post('sid',TRUE),'id'=>$this->input->post('id',TRUE)),1);
                        if($res)
                            $resp = array('status'=>'1');
                        else
                            $resp = array('status'=>'0');
                    }else{
                        $resp = array('status'=>'0');
                    }
                }else{
                    $resp = array('status'=>'2');
                }
                if (ob_get_level()) ob_clean(); 
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                exit;
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    // =========================================================================
    //  Function: deleteChapter
    // =========================================================================
    function deleteChapter(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('id',TRUE))){
                $res = $this->db_model->delete_data('chapters',array('id'=>$this->input->post('id',TRUE),'subject_id'=>$this->input->post('sid',TRUE)));
                if($res){        
                    $this->db_model->delete_data('questions',array('subject_id'=>$this->input->post('sid',TRUE),'chapter_id'=>$this->input->post('id',TRUE)));        
                    $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_char_qus_msg'));
                }else{
                    $resp = array('status'=>'0'); 
                }
                if (ob_get_level()) ob_clean(); 
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                exit;
            }
        }else{
            echo $this->lang->line('ltr_char_qus_msg');
        }
    }

    // =========================================================================
    //  Function: get_chapter_tech
    // =========================================================================
    function get_chapter_tech() {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {
            if (!empty($this->input->post('subject', TRUE))) {
                $batch_id = $this->session->userdata('batch_id');
                $subData = $this->db_model->select_data('id,teacher_id,chapter', 'batch_subjects use index (id)', array('subject_id' => $this->input->post('subject', TRUE), 'batch_id' => $batch_id), '', array('id', 'desc'));
                
                if (empty($subData)) {
                    $resp = array('status' => 0, 'html' => '');
                } else {
                    $chid = implode(',', json_decode($subData[0]['chapter'], true));
                    $conn = "id in ($chid)";
                    $chapterData = $this->db_model->select_data('id,chapter_name', 'chapters use index (id)', $conn, '', array('id', 'desc'));
                    $html = '<option value="">' . $this->lang->line('ltr_select_chapter') . '</option>';
                    
                    if (!empty($chapterData)) {
                        $role = $this->session->userdata('role');
                        if ($role == 2 || $role == 'student') {
                            $filteredChapterData = array();
                            foreach ($chapterData as $chapter) {
                                $c_id = isset($chapter['id']) ? $chapter['id'] : '';
                                $c_name = isset($chapter['chapter_name']) ? $chapter['chapter_name'] : '';
                                
                                $this->db->select('id');
                                $this->db->from('video_lectures');
                                $this->db->where('status', 1);
                                
                                if (!empty($batch_id)) {
                                    $this->db->group_start();
                                    $this->db->where('batch', $batch_id);
                                    $this->db->or_like('batch', ',' . $batch_id . ',', 'both');
                                    $this->db->or_like('batch', $batch_id . ',', 'after');
                                    $this->db->or_like('batch', ',' . $batch_id, 'before');
                                    $this->db->or_like('batch', '"' . $batch_id . '"', 'both');
                                    $this->db->group_end();
                                }
                                
                                $this->db->group_start();
                                if (!empty($c_id)) {
                                    $this->db->where('topic', $c_id);
                                    $this->db->or_like('topic', ',' . $c_id . ',', 'both');
                                    $this->db->or_like('topic', $c_id . ',', 'after');
                                    $this->db->or_like('topic', ',' . $c_id, 'before');
                                    $this->db->or_like('topic', '"' . $c_id . '"', 'both');
                                }
                                if (!empty($c_name)) {
                                    $this->db->or_where('topic', $c_name);
                                    $this->db->or_like('topic', $c_name, 'both');
                                }
                                $this->db->group_end();
                                
                                $videoCount = $this->db->count_all_results();
                                if ($videoCount > 0) {
                                    $filteredChapterData[] = $chapter;
                                }
                            }
                            $chapterData = $filteredChapterData;
                        }

                        foreach ($chapterData as $row) {
                            $html .= "<option value='" . $row['id'] . "'>" . $row['chapter_name'] . "</option>";
                        }
                    }

                    $teacherHtml = '<option value="">' . $this->lang->line('ltr_select_teacher') . '</option>';
                    if (!empty($subData) && !empty($subData[0]['teacher_id'])) {
                        $teacherData = $this->db_model->select_data('id,name', 'users use index (id)', array('id' => $subData[0]['teacher_id']), '', array('id', 'desc'));
                        if (!empty($teacherData)) {
                            foreach ($teacherData as $teachr) {                          
                                $teacherHtml .= '<option value="' . $teachr['id'] . '">' . $teachr['name'] . '</option>';
                            }
                        }
                    }
                    $resp = array('status' => 1, 'html' => $html, 'teacherHtml' => $teacherHtml);
                }
                
                if (ob_get_level()) ob_clean(); 
                echo json_encode($resp, JSON_UNESCAPED_SLASHES);
                exit;
            }
        } else {
            if (ob_get_level()) ob_clean(); 
            echo json_encode(array('status' => 0, 'msg' => $this->lang->line('ltr_not_allowed_msg')));
            exit;
        } 
    }

    // =========================================================================
    //  Function: resolve_subject_label
    // =========================================================================
    private function resolve_subject_label($subject_value){
        $subject_value = trim((string)$subject_value);
        if($subject_value === ''){
            return '';
        }

        if(ctype_digit($subject_value)){
            $subject = $this->db->select('subject_name')->from('subjects')->where('id', (int)$subject_value)->limit(1)->get()->row_array();
            if(!empty($subject) && isset($subject['subject_name'])){
                return trim((string)$subject['subject_name']);
            }
        }

        return $subject_value;
    }

    // =========================================================================
    //  Function: test_topic_list
    // =========================================================================
    function test_topic_list(){
        if($this->nexedu_allow_test_folder_request()){
            $prev_debug = $this->db->db_debug;
            $this->db->db_debug = false;
            $this->load->helper('test_topic');
            test_topic_ensure_schema($this->db);
            $batch_id = (int)$this->input->post('batch_id',TRUE);
            $subject_id = (int)$this->input->post('subject_id',TRUE);
            if($batch_id <= 0 || $subject_id <= 0){
                $this->db->db_debug = $prev_debug;
                if (ob_get_level()) ob_clean(); 
                echo json_encode(array('status'=>0,'msg'=>'Select batch and subject.'));
                exit;
            }
            $admin_id = (int)$this->get_admin_id_for_current_user();
            $rows = $this->db_model->select_data(
                'id,name,batch_id,subject_id',
                'test_topics',
                array('admin_id'=>$admin_id,'batch_id'=>$batch_id,'subject_id'=>$subject_id,'status'=>1),
                '',
                array('id','asc')
            );
            $this->db->db_debug = $prev_debug;
            
            if (ob_get_level()) ob_clean(); 
            echo json_encode(array('status'=>1,'topics'=>$rows ? $rows : array()),JSON_UNESCAPED_SLASHES);
            exit;
        }
        echo $this->lang->line('ltr_not_allowed_msg');
    }

    // =========================================================================
    //  Function: test_topic_save
    // =========================================================================
    function test_topic_save(){
        if($this->nexedu_allow_test_folder_request()){
            $prev_debug = $this->db->db_debug;
            $this->db->db_debug = false;
            $this->load->helper('test_topic');
            test_topic_ensure_schema($this->db);
            $name = trim((string)$this->input->post('name',TRUE));
            $batch_id = (int)$this->input->post('batch_id',TRUE);
            $subject_id = (int)$this->input->post('subject_id',TRUE);
            if($name === '' || $batch_id <= 0 || $subject_id <= 0){
                $this->db->db_debug = $prev_debug;
                if (ob_get_level()) ob_clean(); 
                echo json_encode(array('status'=>0,'msg'=>'Provide topic name, batch and subject.'));
                exit;
            }
            $admin_id = (int)$this->get_admin_id_for_current_user();
            $exists = $this->db_model->custom_slect_query(
                "SELECT id FROM test_topics WHERE admin_id = ".$admin_id." AND batch_id = ".$batch_id." AND subject_id = ".$subject_id." AND LOWER(name) = ".$this->db->escape(strtolower($name))." LIMIT 1"
            );
            if(!empty($exists)){
                $this->db->db_debug = $prev_debug;
                if (ob_get_level()) ob_clean(); 
                echo json_encode(array('status'=>1,'msg'=>'Topic already exists.','id'=>(int)$exists[0]['id']),JSON_UNESCAPED_SLASHES);
                exit;
            }
            $ins = $this->db_model->insert_data('test_topics',array(
                'admin_id'=>$admin_id,
                'batch_id'=>$batch_id,
                'subject_id'=>$subject_id,
                'name'=>$name,
                'status'=>1,
                'added_at'=>date('Y-m-d H:i:s')
            ));
            $dbErr = $this->db->error();
            $this->db->db_debug = $prev_debug;
            if($ins){
                if (ob_get_level()) ob_clean(); 
                echo json_encode(array('status'=>1,'msg'=>'Topic saved.','id'=>(int)$ins),JSON_UNESCAPED_SLASHES);
                exit;
            }
            $hint = (!empty($dbErr['message'])) ? ' ('.$dbErr['message'].')' : '';
            if (ob_get_level()) ob_clean(); 
            echo json_encode(array('status'=>0,'msg'=>'Unable to save topic.'.$hint));
            exit;
        }
        echo $this->lang->line('ltr_not_allowed_msg');
    }

    // =========================================================================
    //  Function: get_subject_list
    // =========================================================================
    function get_subject_list(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('batch_id',TRUE))){
                $subjectData = $this->db_model->select_data('subjects.id,subjects.subject_name','subjects use index (id)',array('batch_id'=>$this->input->post('batch_id',TRUE)),'',array('id','desc'),'',array('batch_subjects','batch_subjects.subject_id=subjects.id'));
                $html = '<option value="">'.$this->lang->line('ltr_select_subject').'</option>';
                if(!empty($subjectData)){
                    foreach($subjectData as $subject){
                        $html .= '<option value="'.$subject['id'].'">'.$subject['subject_name'].'</option>';
                    }
                }
                $resp = array('status'=>1,'html'=>$html,);
                
                if (ob_get_level()) ob_clean(); 
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                exit;
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    // =========================================================================
    //  Function: readMoreChapter
    // =========================================================================
    function readMoreChapter($story_desc, $title='',$C_word='') {
        $chars = 90;
        if(!empty($C_word)){
            $chars =$C_word;
        }
        
        $count_word = strlen($story_desc);
        if($count_word>$chars){
            $readMore = '<a class="charaViewPopupModel" data-title="'.$title.'" data-word="'.$story_desc.'"  href="javascript:;">  .... </a>';
            $story_desc = substr($story_desc,0,strrpos($story_desc,' '));  
            $story_desc = $story_desc.' '.$readMore;  
            return $story_desc;  
            
        }else{
            return $story_desc; 
        }
    }

    // =========================================================================
    //  Function: student_notes_chapters
    // =========================================================================
    function student_notes_chapters() {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {
            if ($this->session->userdata('role') != 'student') {
                if (ob_get_level()) ob_clean();
                echo json_encode(array('status' => 0, 'msg' => $this->lang->line('ltr_not_allowed_msg'), 'data' => array()), JSON_UNESCAPED_SLASHES);
                exit;
            }

            $subject_id = (int)$this->input->get('subject', TRUE);
            $batch_id = (int)$this->session->userdata('batch_id');

            if ($subject_id <= 0) {
                if (ob_get_level()) ob_clean();
                echo json_encode(array('status' => 0, 'msg' => $this->lang->line('ltr_subject_required'), 'data' => array()), JSON_UNESCAPED_SLASHES);
                exit;
            }

            $batch_subject_rows = $this->db_model->select_data('chapter', 'batch_subjects use index (id)', array('batch_id' => $batch_id, 'subject_id' => $subject_id));
            $chapter_ids = array();

            if (!empty($batch_subject_rows)) {
                foreach ($batch_subject_rows as $batch_subject) {
                    $chapter_str = isset($batch_subject['chapter']) ? trim($batch_subject['chapter']) : '';
                    if ($chapter_str === '') { continue; }
                    $chapter_str = str_replace(array('[', ']', '"', "'"), '', $chapter_str);
                    $parts = explode(',', $chapter_str);
                    if (!empty($parts)) {
                        foreach ($parts as $part) {
                            $part = (int)trim($part);
                            if ($part > 0) {
                                $chapter_ids[$part] = $part;
                            }
                        }
                    }
                }
            }

            if (!empty($chapter_ids)) {
                $chapterData = $this->db_model->select_data('id,chapter_name', 'chapters use index (id)', '', '', array('id', 'ASC'), '', '', '', '', array('id', implode(',', $chapter_ids)));
            } else {
                $chapterData = $this->db_model->select_data('id,chapter_name', 'chapters use index (id)', array('subject_id' => $subject_id), '', array('id', 'ASC'));
            }

            if (!empty($chapterData)) {
                $role = $this->session->userdata('role');
                if ($role == 2 || $role == 'student') {
                    $filteredChapterData = array();
                    foreach ($chapterData as $ch) {
                        $ch_id = isset($ch['id']) ? $ch['id'] : '';
                        $ch_name = isset($ch['chapter_name']) ? $ch['chapter_name'] : '';
                        
                        if (!empty($ch_id) || !empty($ch_name)) {
                            $this->db->select('id');
                            $this->db->from('video_lectures');
                            $this->db->where('status', 1);
                            
                            if (!empty($batch_id)) {
                                $b_id = $this->db->escape_str($batch_id);
                                $this->db->where("(batch = '$b_id' OR batch LIKE '%,$b_id,%' OR batch LIKE '$b_id,%' OR batch LIKE '%,$b_id' OR batch LIKE '%\"$b_id\"%')");
                            }
                            
                            $topic_conds = array();
                            if (!empty($ch_id)) {
                                $c_id = $this->db->escape_str($ch_id);
                                $topic_conds[] = "topic = '$c_id'";
                                $topic_conds[] = "topic LIKE '%,$c_id,%'";
                                $topic_conds[] = "topic LIKE '$c_id,%'";
                                $topic_conds[] = "topic LIKE '%,$c_id'";
                                $topic_conds[] = "topic LIKE '%\"$c_id\"%'";
                            }
                            if (!empty($ch_name)) {
                                $c_name = $this->db->escape_str($ch_name);
                                $topic_conds[] = "topic = '$c_name'";
                                $topic_conds[] = "topic LIKE '%$c_name%'";
                            }
                            if (!empty($topic_conds)) {
                                $this->db->where('(' . implode(' OR ', $topic_conds) . ')');
                            }
                            
                            $video_count = $this->db->count_all_results();
                            if ($video_count > 0) {
                                $filteredChapterData[] = $ch;
                            }
                        }
                    }
                    $chapterData = $filteredChapterData;
                }
                
                if (ob_get_level()) ob_clean();
                echo json_encode(array('status' => 1, 'data' => $chapterData));
                exit;
            } else {
                if (ob_get_level()) ob_clean();
                echo json_encode(array('status' => 0, 'msg' => 'No data found'));
                exit;
            }
        }
    }

    /**
     * Resolve subjects common to ALL selected batch IDs (supports single ID, CSV, or array).
     */
    private function resolve_shared_subjects_for_batches($raw_batches)
    {
        $batch_ids = array();
        if (is_array($raw_batches)) {
            foreach ($raw_batches as $val) {
                foreach (explode(',', (string)$val) as $piece) {
                    $bid = (int)trim($piece, " \t\n\r\0\x0B\"[]");
                    if ($bid > 0) $batch_ids[] = $bid;
                }
            }
        } else {
            foreach (explode(',', (string)$raw_batches) as $piece) {
                $bid = (int)trim($piece, " \t\n\r\0\x0B\"[]");
                if ($bid > 0) $batch_ids[] = $bid;
            }
        }
        $batch_ids = array_values(array_unique($batch_ids));
        if (empty($batch_ids)) {
            return array();
        }

        $batch_count = count($batch_ids);
        $placeholders = implode(',', array_fill(0, $batch_count, '?'));
        $sql = "SELECT s.id, s.subject_name
                  FROM subjects s
                  JOIN batch_subjects bs ON bs.subject_id = s.id
                 WHERE bs.batch_id IN ($placeholders)
                   AND s.status = 1
              GROUP BY s.id, s.subject_name
                HAVING COUNT(DISTINCT bs.batch_id) = ?
              ORDER BY s.subject_name ASC";
        $binds = array_merge($batch_ids, array($batch_count));
        return $this->db->query($sql, $binds)->result_array();
    }

    // =========================================================================
    //  Function: get_subjects
    // =========================================================================
    function get_subjects(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $raw = $this->input->post('batch_id', TRUE);
            if(!empty($raw)){
                $subjectData = $this->resolve_shared_subjects_for_batches($raw);
                $html = '<option value="">Select Subject</option>';
                if(!empty($subjectData)){
                    foreach($subjectData as $subject){
                        $html .= '<option value="'.(int)$subject['id'].'">'.html_escape($subject['subject_name']).'</option>';
                    }
                } else {
                    $html .= '<option value="" disabled>No common subjects across selected batches</option>';
                }
                $resp = array('status'=>1, 'html'=>$html, 'subjects'=>$subjectData);
                if (ob_get_level()) ob_clean();
                echo json_encode($resp, JSON_UNESCAPED_SLASHES);
                exit;
            }
            if (ob_get_level()) ob_clean();
            echo json_encode(array('status'=>1, 'html'=>'<option value="">Select Subject</option>'), JSON_UNESCAPED_SLASHES);
            exit;
        }else{
            echo 'Not allowed to access direclty.';
        } 
    }

    // =========================================================================
    //  Function: get_teacher_subject
    // =========================================================================
    function get_teacher_subject(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $raw = $this->input->post('batch_id', TRUE);
            $subjectData = !empty($raw) ? $this->resolve_shared_subjects_for_batches($raw) : array();
            $html = '<option value="">Select Subject</option>';
            if(!empty($subjectData)){
                foreach($subjectData as $subject){
                    $html .= '<option value="'.(int)$subject['id'].'">'.html_escape($subject['subject_name']).'</option>';
                }
            } else if (!empty($raw)) {
                $html .= '<option value="" disabled>No common subjects across selected batches</option>';
            }
            $resp = array('status'=>1, 'html'=>$html, 'subjects'=>$subjectData);
            if (ob_get_level()) ob_clean();
            echo json_encode($resp, JSON_UNESCAPED_SLASHES);
            exit;
        }else{
            echo 'Not allowed to access directly.';
        }
    }

    // =========================================================================
    //  Function: get_subject_chapters
    // =========================================================================
    public function get_subject_chapters() {
        
        $this->db->db_debug = FALSE;
        ini_set('display_errors', 0);
        error_reporting(0);
        
        if (ob_get_level()) ob_clean();
        
        try {
            $subject_id = $this->input->post('subject_id');
            $batch_id = $this->input->post('batch_id');
            
            if (empty($subject_id)) {
                echo json_encode(['status' => '0', 'html' => '<option value="">Subject ID required</option>'], JSON_UNESCAPED_SLASHES);
                exit;
            }
            
            $this->db->select('id, chapter_name');
            $this->db->from('chapters');
            $this->db->where('subject_id', $subject_id);

            $has_batch_column = $this->db->field_exists('batch_id', 'chapters');
            if ($has_batch_column && !empty($batch_id)) {
                $this->db->where('batch_id', $batch_id);
            }

            if ($this->db->field_exists('status', 'chapters')) {
                $this->db->where('status', 1);
            }

            $this->db->order_by('chapter_name', 'ASC');
            $query = $this->db->get();
            
            $db_error = $this->db->error();
            if (!empty($db_error['message'])) {
                echo json_encode(['status' => '0', 'html' => '<option value="">Database error</option>', 'message' => $db_error['message']], JSON_UNESCAPED_SLASHES);
                exit;
            }

            $html = '<option value="">Choose a topic...</option>';
            if ($query && $query->num_rows() > 0) {
                $role = $this->session->userdata('role');
                $chapterData = $query->result_array();
                
                if ($role == 2 || $role == 'student') {
                    $filteredChapters = array();
                    foreach ($chapterData as $ch) {
                        $ch_id = isset($ch['id']) ? $ch['id'] : 0;
                        $ch_name = isset($ch['chapter_name']) ? trim($ch['chapter_name']) : '';
                        
                        $v_sql = "SELECT id FROM video_lectures WHERE status = 1";
                        if (!empty($batch_id)) {
                            $b_id = $batch_id;
                            $v_sql .= " AND (batch = '$b_id' OR batch LIKE '%,$b_id,%' OR batch LIKE '$b_id,%' OR batch LIKE '%,$b_id' OR batch LIKE '%\"$b_id\"%')";
                        }
                        
                        $topic_conds = array();
                        if ($ch_id) {
                            $topic_conds[] = "topic = '$ch_id'";
                            $topic_conds[] = "topic LIKE '%,$ch_id,%'";
                            $topic_conds[] = "topic LIKE '$ch_id,%'";
                            $topic_conds[] = "topic LIKE '%,$ch_id'";
                            $topic_conds[] = "topic LIKE '%\"$ch_id\"%'";
                        }
                        if ($ch_name !== '') {
                            $escaped_name = addslashes($ch_name);
                            $topic_conds[] = "topic = '$escaped_name'";
                            $topic_conds[] = "topic LIKE '%$escaped_name%'";
                        }
                        
                        if (!empty($topic_conds)) {
                            $v_sql .= " AND (" . implode(' OR ', $topic_conds) . ")";
                        }
                        $v_sql .= " LIMIT 1";
                        
                        $v_check = $this->db->query($v_sql)->row();
                        if ($v_check) {
                            $filteredChapters[] = $ch;
                        }
                    }
                    $chapterData = $filteredChapters;
                }

                foreach ($chapterData as $row) {
                    $html .= '<option value="'.$row['id'].'">'.html_escape($row['chapter_name']).'</option>';
                }
                echo json_encode(['status' => '1', 'html' => $html], JSON_UNESCAPED_SLASHES);
            } else {
                if ($has_batch_column && !empty($batch_id)) {
                    $this->db->select('id, chapter_name');
                    $this->db->from('chapters');
                    $this->db->where('subject_id', $subject_id);
                    if ($this->db->field_exists('status', 'chapters')) {
                        $this->db->where('status', 1);
                    }
                    $this->db->order_by('chapter_name', 'ASC');
                    $fallback_query = $this->db->get();

                    $fallback_error = $this->db->error();
                    if (empty($fallback_error['message']) && $fallback_query && $fallback_query->num_rows() > 0) {
                        foreach ($fallback_query->result() as $row) {
                            $html .= '<option value="'.$row->id.'">'.html_escape($row->chapter_name).'</option>';
                        }
                        echo json_encode(['status' => '1', 'html' => $html], JSON_UNESCAPED_SLASHES);
                        exit;
                    }
                }

                echo json_encode([
                    'status' => '0',
                    'html' => '<option value="">No chapters available</option>'
                ], JSON_UNESCAPED_SLASHES);
            }
        } catch (Exception $e) {
            echo json_encode(['status' => '0', 'html' => '<option value="">Error</option>', 'message' => $e->getMessage()], JSON_UNESCAPED_SLASHES);
        }
        exit;
    }

} // End class SubjectAjax
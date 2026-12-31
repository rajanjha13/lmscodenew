<?php
if(!defined("BASEPATH")) exit("No Direct Script Access Allowed");


class Ajaxcall extends CI_Controller{ 
	function __construct(){
	    $req_uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
	    $skip_coep = (strpos($req_uri, 'sales_orders_table') !== false
	        || strpos($req_uri, 'sales_orders_feed') !== false
	        || strpos($req_uri, 'sales_deliveries_table') !== false
	        || strpos($req_uri, 'blog_posts_table') !== false
	        || strpos($req_uri, 'blog_posts_feed') !== false);
	    /* Only lock down true AJAX calls; full navigations (e.g. Excel template download) must not use COEP/COOP or browsers block the file. */
	    if (!$skip_coep && !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
	        header('Cross-Origin-Embedder-Policy: require-corp');
	        header('Cross-Origin-Opener-Policy: same-origin');
	    }
        parent:: __construct();
        $timezoneDB = $this->db_model->select_data('timezone','site_details',array('id'=>1));
        if(isset($timezoneDB[0]['timezone']) && !empty($timezoneDB[0]['timezone'])){
            date_default_timezone_set($timezoneDB[0]['timezone']);
        }

        $this->load->helper('language');
        $this->lang->load('english_lang', 'english');

                $this->load->model('Device_model');
    }

    private function normalize_notice_link($link = ''){
        $link = trim((string)$link);
        if($link === ''){
            return '';
        }
        if(!preg_match('~^https?://~i', $link)){
            $link = 'https://'.$link;
        }
        return filter_var($link, FILTER_VALIDATE_URL) ? $link : '';
    }

    private function notice_description_html($text = ''){
        // Split on URLs first, then HTML-escape the plain-text segments so we
        // never double-encode an already-valid href.
        $parts = preg_split('~(https?://\S+|www\.\S+)~i', (string)$text, -1, PREG_SPLIT_DELIM_CAPTURE);
        $result = '';
        foreach($parts as $i => $part){
            if($i % 2 === 0){
                $result .= nl2br(html_escape($part));
            } else {
                // Strip common trailing punctuation that editors often attach to URLs.
                $clean_url = rtrim($part, '.,;:!?)"\'\\>');
                if(!preg_match('~^https?://~i', $clean_url)){
                    $clean_url = 'https://'.$clean_url;
                }
                if(filter_var($clean_url, FILTER_VALIDATE_URL)){
                    $result .= '<a href="'.htmlspecialchars($clean_url, ENT_QUOTES, 'UTF-8').'" target="_blank" rel="noopener noreferrer">'.html_escape($clean_url).'</a>';
                } else {
                    $result .= nl2br(html_escape($part));
                }
            }
        }
        return $result;
    }

    private function upsert_general_setting($key, $value, $title = '')
    {
        $check = $this->db_model->select_data('*', 'general_settings', array('key_text' => $key), 1);
        if (!empty($check)) {
            $this->db_model->update_data_limit('general_settings', array('velue_text' => $value), array('key_text' => $key), 1);
        } else {
            $data_arr = array(
                'title' => $title !== '' ? $title : $key,
                'key_text' => $key,
                'velue_text' => $value,
            );
            $this->db_model->insert_data('general_settings', $data_arr);
        }
    }

    /**
     * Run every exam-related schema migration in one call.
     * Safe to call multiple times (all helpers are idempotent).
     */
    private function nex_ensure_all_exam_schemas(){
        // Disable db_debug during DDL migrations so any SQL error returns JSON
        // instead of an HTML error page that would corrupt AJAX responses.
        $prev_debug = $this->db->db_debug;
        $this->db->db_debug = false;
        try{
            $this->load->helper(array(
                'exam_batch',
                'exam_sections',
                'exam_advanced',
                'test_folder',
                'test_topic',
                'test_platform',
            ));
            exam_batch_ensure_schema($this->db);
            exam_sections_ensure_schema($this->db);
            nexedu_exam_advanced_ensure_schema($this->db);
            test_folder_ensure_schema($this->db);
            test_topic_ensure_schema($this->db);
            $this->ensure_exam_test_meta_table();
            $this->ensure_exam_performance_indexes();
        }finally{
            $this->db->db_debug = $prev_debug;
        }
    }

    private function ensure_exam_test_meta_table(){
        $sql = "CREATE TABLE IF NOT EXISTS `exam_test_meta` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `exam_id` INT(11) NOT NULL,
            `subject_id` INT(11) NOT NULL,
            `test_mode` VARCHAR(20) NOT NULL DEFAULT 'mcq',
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_exam_id` (`exam_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8";
        $this->db->query($sql);
        // Ensure core columns that our INSERT payloads rely on but the original
        // schema may not have defined.
        if($this->db->table_exists('exams')){
            $q = $this->db->query("SHOW COLUMNS FROM `exams` LIKE 'subject_id'");
            if($q && $q->num_rows() === 0){
                $this->db->query("ALTER TABLE `exams` ADD COLUMN `subject_id` INT(11) NOT NULL DEFAULT 0 AFTER `batch_id`");
                $this->db->query("ALTER TABLE `exams` ADD KEY `idx_exams_subject_id` (`subject_id`)");
            }
            $q2 = $this->db->query("SHOW COLUMNS FROM `exams` LIKE 'added_by'");
            if($q2 && $q2->num_rows() === 0){
                $this->db->query("ALTER TABLE `exams` ADD COLUMN `added_by` INT(11) NOT NULL DEFAULT 0");
            }
        }
    }

    private function ensure_exam_performance_indexes(){
        if($this->db->table_exists('exams')){
            $ix1 = $this->db->query("SHOW INDEX FROM `exams` WHERE Key_name = 'idx_exams_admin_subject_topic_type_status'");
            if($ix1 && $ix1->num_rows() === 0){
                $this->db->query("ALTER TABLE `exams` ADD INDEX `idx_exams_admin_subject_topic_type_status` (`admin_id`,`subject_id`,`topic_id`,`type`,`status`)");
            }
        }
        if($this->db->table_exists('mock_result')){
            $ix2 = $this->db->query("SHOW INDEX FROM `mock_result` WHERE Key_name = 'idx_mock_result_paper_student'");
            if($ix2 && $ix2->num_rows() === 0){
                $this->db->query("ALTER TABLE `mock_result` ADD INDEX `idx_mock_result_paper_student` (`paper_id`,`student_id`)");
            }
        }
        if($this->db->table_exists('practice_result')){
            $ix3 = $this->db->query("SHOW INDEX FROM `practice_result` WHERE Key_name = 'idx_practice_result_paper_student'");
            if($ix3 && $ix3->num_rows() === 0){
                $this->db->query("ALTER TABLE `practice_result` ADD INDEX `idx_practice_result_paper_student` (`paper_id`,`student_id`)");
            }
        }
    }

    /**
     * Hard reset: drop all legacy MCQ platform tables.
     * This is intentionally destructive and limited to admin role.
     */
    function nex_drop_legacy_mcq_tables(){
        if(!$this->input->is_ajax_request()){
            echo json_encode(array('status'=>0,'msg'=>'Invalid request.'), JSON_UNESCAPED_SLASHES);
            return;
        }
        if((int)$this->session->userdata('role') !== 1){
            echo json_encode(array('status'=>0,'msg'=>'Only admin can run MCQ teardown.'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $confirm = trim((string)$this->input->post('confirm', true));
        if($confirm !== 'DELETE MCQ'){
            echo json_encode(array(
                'status'=>0,
                'msg'=>'Confirmation text mismatch. Type DELETE MCQ to continue.'
            ), JSON_UNESCAPED_SLASHES);
            return;
        }

        $tables = array(
            'exam_batches',
            'exam_test_meta',
            'test_topics',
            'test_folders',
            'mock_result',
            'practice_result',
            'exams'
        );

        $prev_debug = $this->db->db_debug;
        $this->db->db_debug = false;

        $dropped = array();
        $failed = array();

        try{
            $this->db->query('SET FOREIGN_KEY_CHECKS=0');
            foreach($tables as $tbl){
                $ok = $this->db->query('DROP TABLE IF EXISTS `'.$tbl.'`');
                if($ok){
                    $dropped[] = $tbl;
                }else{
                    $failed[] = $tbl;
                }
            }
            $this->db->query('SET FOREIGN_KEY_CHECKS=1');
        }catch(Throwable $e){
            $this->db->query('SET FOREIGN_KEY_CHECKS=1');
            log_message('error', 'nex_drop_legacy_mcq_tables: '.$e->getMessage());
            $this->db->db_debug = $prev_debug;
            echo json_encode(array('status'=>0,'msg'=>'MCQ teardown failed.'), JSON_UNESCAPED_SLASHES);
            return;
        }

        $this->db->db_debug = $prev_debug;
        if(!empty($failed)){
            echo json_encode(array(
                'status'=>0,
                'msg'=>'MCQ teardown partially completed.',
                'dropped'=>$dropped,
                'failed'=>$failed
            ), JSON_UNESCAPED_SLASHES);
            return;
        }

        echo json_encode(array(
            'status'=>1,
            'msg'=>'Legacy MCQ tables dropped successfully.',
            'dropped'=>$dropped
        ), JSON_UNESCAPED_SLASHES);
    }

    protected function resolve_owner_admin_id_for_current_user(){
        $uid = (int)$this->session->userdata('uid');
        if($uid <= 0){
            return 0;
        }

        $sess_admin_id = (int)$this->session->userdata('admin_id');
        $u = $this->db->select('id,admin_id,parent_id,role,super_admin')
                      ->from('users')
                      ->where('id',$uid)
                      ->limit(1)
                      ->get()
                      ->row_array();

        if(empty($u)){
            if($sess_admin_id > 0){
                return $sess_admin_id;
            }
            return $uid;
        }

        $role_u = isset($u['role']) ? (int)$u['role'] : 0;
        $parent_id = isset($u['parent_id']) ? (int)$u['parent_id'] : 0;
        $admin_id = isset($u['admin_id']) ? (int)$u['admin_id'] : 0;

        if($role_u === 1){
            if($parent_id > 0){
                return $parent_id;
            }
            if($admin_id > 0 && $admin_id !== $uid){
                return $admin_id;
            }
            if($sess_admin_id > 0 && $sess_admin_id !== $uid){
                return $sess_admin_id;
            }
            return $uid;
        }

        if($admin_id > 0){
            return $admin_id;
        }
        if($parent_id > 0){
            return $parent_id;
        }
        if($sess_admin_id > 0){
            return $sess_admin_id;
        }
        return $uid;
    }

    private function get_admin_id_for_current_user(){
        return (int)$this->resolve_owner_admin_id_for_current_user();
    }

    /** Folder AJAX: prefer X-Requested-With; allow logged-in admin/teacher if header stripped by proxy/extension. */
    private function nexedu_allow_test_folder_request(){
        if($this->input->is_ajax_request()){
            return true;
        }
        $uid = (int)$this->session->userdata('uid');
        if($uid <= 0){
            return false;
        }
        $role = $this->session->userdata('role');
        $ri = (int)$role;
        return ($ri === 1 || $ri === 2 || $ri === 3);
    }

    // MOVED -> SubjectAjax::ensure_general_chapter($subject_id = 0) -- see SubjectAjax.php
    protected function ensure_general_chapter($subject_id = 0){ return 0; }

    private function upsert_exam_meta($exam_id, $subject_id, $test_mode = 'mcq'){
        $this->ensure_exam_test_meta_table();
        $exam_id = (int)$exam_id;
        $subject_id = (int)$subject_id;
        if($exam_id <= 0 || $subject_id <= 0){
            return;
        }
        $existing = $this->db_model->select_data('id','exam_test_meta use index (id)',array('exam_id'=>$exam_id),1);
        $payload = array(
            'subject_id' => $subject_id,
            'test_mode' => $test_mode,
            'updated_at' => date('Y-m-d H:i:s')
        );
        if(!empty($existing)){
            $this->db_model->update_data_limit('exam_test_meta',$payload,array('id'=>$existing[0]['id']),1);
        }else{
            $payload['exam_id'] = $exam_id;
            $payload['created_at'] = date('Y-m-d H:i:s');
            $this->db_model->insert_data('exam_test_meta',$payload);
        }
    }

    // MOVED -> BatchAjax::get_batch_student_ids($batch_id) -- see BatchAjax.php
    protected function get_batch_student_ids($batch_id){ return array(); }

    /**
     * Saves batch_course_tracking from add/edit batch full-page form (nex_* POST fields).
     */
    // MOVED -> BatchAjax::persist_batch_course_tracking_from_post($batch_id) -- see BatchAjax.php
    protected function persist_batch_course_tracking_from_post($batch_id){ /* stub */ }

    /**
     * Batch add/edit: start date + either fixed end date OR duration in months (one mode at a time).
     * @return array{start_ymd:string,end_ymd:string,validity_months:?int,start_time:string,end_time:string}|string  error message
     */
    // MOVED -> BatchAjax::resolve_batch_schedule_for_form() -- see BatchAjax.php
    protected function resolve_batch_schedule_for_form(){ return ''; }

    private function build_exam_insert_payload($data_arr, $question_ids_json, $question_ids, $total_marks){
        $payload = array();
        $payload['total_marks'] = (float)$total_marks;
        $payload['total_question'] = isset($data_arr['total_question']) ? (int)$data_arr['total_question'] : count($question_ids);
        $payload['type'] = isset($data_arr['type']) ? (int)$data_arr['type'] : 2;
        $payload['name'] = isset($data_arr['name']) ? trim($data_arr['name']) : '';
        $payload['time_duration'] = isset($data_arr['time_duration']) ? (int)$data_arr['time_duration'] : 60;
        $payload['batch_id'] = isset($data_arr['batch_id']) ? (int)$data_arr['batch_id'] : 0;
        $payload['subject_id'] = isset($data_arr['subject_id']) ? (int)$data_arr['subject_id'] : 0;
        $payload['question_ids'] = $question_ids_json;
        $payload['marking_parcent'] = isset($data_arr['marking_parcent']) && $data_arr['marking_parcent'] !== '' ? $data_arr['marking_parcent'] : '0.25';
        $payload['admin_id'] = $this->get_admin_id_for_current_user();
        if($payload['type'] == 1){
            $payload['mock_sheduled_date'] = !empty($data_arr['mock_sheduled_date']) ? date('Y-m-d',strtotime($data_arr['mock_sheduled_date'])) : date('Y-m-d');
            $payload['mock_sheduled_time'] = !empty($data_arr['mock_sheduled_time']) ? date('H:i:s',strtotime($data_arr['mock_sheduled_time'])) : date('H:i:s');
        }else{
            $payload['mock_sheduled_date'] = '';
            $payload['mock_sheduled_time'] = '';
        }
        $payload['status'] = 1;
        $payload['format'] = 1;
        $payload['added_at'] = date('Y-m-d H:i:s');
        $payload['added_by'] = (int)$this->session->userdata('uid');
        $payload['topic_id'] = $this->resolve_exam_topic_id_from_post_data($data_arr, $payload['batch_id'], isset($data_arr['subject_id']) ? (int)$data_arr['subject_id'] : 0);
        if (!empty($data_arr['sections_json'])) {
            $payload['sections_json'] = $data_arr['sections_json'];
        }
        $this->load->helper('exam_advanced');
        $adv = nexedu_exam_advanced_from_post($this);
        $payload['shuffle_options'] = $adv['shuffle_options'];
        $payload['max_attempts'] = $adv['max_attempts'];
        $payload['show_exam_review'] = $adv['show_exam_review'];
        $payload['passing_percent'] = $adv['passing_percent'];
        return $payload;
    }

    // MOVED -> SubjectAjax::resolve_exam_topic_id_from_post_data($data_arr, $batch_id, $subject_id) -- see SubjectAjax.php
    protected function resolve_exam_topic_id_from_post_data($data_arr, $batch_id, $subject_id){ return null; }

    // MOVED -> SubjectAjax::require_exam_topic_id_or_fail($topic_id) -- see SubjectAjax.php
    protected function require_exam_topic_id_or_fail($topic_id){ return false; }
    /********   Course Manage Start   ********/

    function general_settings($key_text=''){
        $data = $this->db_model->select_data('*','general_settings',array('key_text'=>$key_text),1);
        return $data[0]['velue_text'];
    }
    function course_table(){
        $this->load->helper('storefront');
        storefront_ensure_schema($this);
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
                $like = array('course_name',$post['search']['value']);
            }else{
               $like = ''; 
            }
    
            $course_where = '';
            if ((int)$this->session->userdata('role') !== 1) {
                $course_where = array('admin_id'=>$this->session->userdata('uid'));
            }
            $course_data = $this->db_model->select_data('*','courses use index (id)',$course_where,$limit,array('id','desc'),$like);
            $dataarray = array();
            if(!empty($course_data)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }
    
                foreach($course_data as $course){
                   
                    if($course['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap "><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$course['id'].'" data-table ="courses" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$course['id'].'" data-table ="courses" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                    $shop = !empty($course['sell_online']) ? 'Yes' : 'No';
                    $action = '<p class="actions_wrap"><a class="edit_course btn_edit" title="Edit" data-id="'.$course['id'].'" data-img="'.$course['image'].'"><i class="fa fa-edit"></i></a>
                    <a class="duplicate_course btn_edit" title="Duplicate &amp; Edit" data-id="'.$course['id'].'" href="javascript:;" style="background:#0ea5e9;color:#fff;"><i class="fa fa-copy"></i></a>
                    <a class="deleteData btn_delete" title="Delete" data-id="'.$course['id'].'" data-table="courses"><i class="fa fa-trash"></i></a></p>';
                    
                    $descriptionWord =$this->readMoreWord($course['description'], $this->lang->line('ltr_description'));
                    $dataarray[] = array(
                                '<input type="checkbox" class="checkOneRow" value="'.$course['id'].'">',
                                $count,
                                '<img src="'.base_url('uploads/courses/'.$course['image']).'" alt="course" class="view_large_image">',
                                $course['course_name'],
                                '<p class="descParaCls">'.$descriptionWord.'</p>',
                                $shop,
                                $statusDrop,
                                $action   
                    ); 
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('courses use index (id)',$course_where,'','',$like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    } 

    public function duplicate_course()
    {
        if (!$this->input->is_ajax_request()) {
            echo json_encode(array('status' => '0', 'msg' => 'Not allowed'));
            return;
        }
        if (!$this->session->userdata('uid') || (int) $this->session->userdata('role') !== 1) {
            echo json_encode(array('status' => '0', 'msg' => 'Unauthorized'));
            return;
        }
        $srcId = (int) $this->input->post('course_id', TRUE);
        if ($srcId <= 0) {
            echo json_encode(array('status' => '0', 'msg' => 'Invalid course ID.'));
            return;
        }

        $this->load->helper('storefront');
        $this->load->helper('storefront_v2');
        storefront_ensure_schema($this);
        storefront_v2_ensure_schema($this);

        $src = $this->db->get_where('courses', array('id' => $srcId), 1)->row_array();
        if (empty($src)) {
            echo json_encode(array('status' => '0', 'msg' => 'Course not found.'));
            return;
        }

        $copy = $src;
        unset($copy['id']);
        $baseName = trim((string) ($src['course_name'] ?? 'Course'));
        $copy['course_name'] = $baseName . ' (Copy)';
        $baseSlug = storefront_v2_make_slug((!empty($src['slug']) ? $src['slug'] : $baseName) . '-copy');
        $copy['slug'] = storefront_v2_unique_slug($this, $baseSlug, 'courses', 'slug', 0);
        // Save duplicated course as Draft / Hidden so admin can edit before publishing
        if (array_key_exists('is_published', $copy)) $copy['is_published'] = 0;
        if (array_key_exists('status', $copy)) $copy['status'] = 0;
        // Clone cover image to its own independent file so editing/replacing the copy
        // can never delete the original course's image.
        if (!empty($copy['image'])) {
            $clonedCover = $this->_clone_course_product_image($copy['image']);
            if ($clonedCover !== '') $copy['image'] = $clonedCover;
        }
        $now = date('Y-m-d H:i:s');
        if (array_key_exists('created_at', $copy)) $copy['created_at'] = $now;
        if (array_key_exists('updated_at', $copy)) $copy['updated_at'] = $now;

        $ok = $this->db->insert('courses', $copy);
        $newId = $ok ? (int) $this->db->insert_id() : 0;
        if ($newId <= 0) {
            if (!empty($copy['image']) && $copy['image'] !== ($src['image'] ?? '')) {
                $this->_delete_course_product_image($copy['image']);
            }
            echo json_encode(array('status' => '0', 'msg' => 'Failed to duplicate course.'));
            return;
        }

        // Clone related variants, add-ons, and gallery media rows
        foreach (array('course_variants', 'course_addons', 'course_media') as $relTbl) {
            if (!$this->db->table_exists($relTbl)) continue;
            $relRows = $this->db->get_where($relTbl, array('course_id' => $srcId))->result_array();
            foreach ($relRows as $rr) {
                unset($rr['id']);
                $rr['course_id'] = $newId;
                if ($relTbl === 'course_media' && isset($rr['media_type']) && (string) $rr['media_type'] === 'image' && !empty($rr['file_name'])) {
                    $clonedMedia = $this->_clone_course_product_image($rr['file_name']);
                    if ($clonedMedia !== '') $rr['file_name'] = $clonedMedia;
                }
                if (array_key_exists('created_at', $rr)) $rr['created_at'] = $now;
                if (array_key_exists('updated_at', $rr)) $rr['updated_at'] = $now;
                $this->db->insert($relTbl, $rr);
            }
        }

        echo json_encode(array(
            'status'   => '1',
            'id'       => $newId,
            'msg'      => 'Course duplicated as draft. Opening editor...',
            'edit_url' => base_url('admin/course-edit/' . $newId),
        ), JSON_UNESCAPED_SLASHES);
    }

	function blog_table(){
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
                $like = array('blog_title',$post['search']['value']);
            }else{
               $like = ''; 
            }
            $blog_data = $this->db_model->select_data('*','blog',array('admin_id'=>$this->session->userdata('uid')),$limit,array('id','desc'),$like);
    
            if(!empty($blog_data)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }
    
                foreach($blog_data as $blog){
                   
                    if($blog['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$blog['id'].'" data-table ="courses" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$blog['id'].'" data-table ="courses" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                    $action = '<p class="actions_wrap"><a class="edit_blog btn_edit" title="Edit" data-id="'.$blog['id'].'" data-img="'.$blog['image'].'" data-des="'.html_escape($blog['description']).'"><i class="fa fa-edit"></i></a>
                    <a class="deleteData btn_delete" title="Delete" data-id="'.$blog['id'].'" data-table="courses"><i class="fa fa-trash"></i></a>
                    <a class="btn_edit" href="'.base_url('admin/blog-reply/'.$blog['id']).'"><i class="fa fa-reply"></i></a>
                    </p>';
                    
                    $descriptionWord =$this->readMoreWord($blog['description'], $this->lang->line('ltr_description'));
                    $dataarray[] = array(
                                '<input type="checkbox" class="checkOneRow" value="'.$blog['id'].'">',
                                $count,
                                '<img src="'.base_url('uploads/blog/'.$blog['image']).'" alt="course" class="view_large_image">',
                                $blog['title'],
                                // '<p class="descParaCls">'.$descriptionWord.'</p>',
								date('d-m-Y',strtotime($blog['create_at'])),
                                $statusDrop,
                                $action   
                    ); 
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('blog',array('admin_id'=>$this->session->userdata('uid')),'','',$like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    } 
	function addBlog(){  
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('blog_title',TRUE))){
                $data_arr = array();
    
                $config['upload_path'] ='./uploads/blog/';
                $config['allowed_types'] = 'jpeg|jpg|png';
                $config['max_size']    = '0';		
                $this->load->library('upload', $config);
                
                $admin_id = $this->session->userdata('uid');
                if($this->input->post('type',TRUE) == 'edit'){
                    $st_id = $this->input->post('id',TRUE);
                    $prevRecd = $this->db_model->select_data('*','blog',array('admin_id'=>$admin_id,'id !='=>$st_id,'title'=>$this->input->post('blog_title',TRUE)),1);
    
                    //pic upload
                    if(isset($_FILES['image']) && !empty($_FILES['image']['name'])){
                        if ($this->upload->do_upload('image')){
                            $uploaddata = $this->upload->data();
                            $pic = $uploaddata['raw_name'];
                            $pic_ext = $uploaddata['file_ext'];
                            $image_name = $pic.'_'.date('ymdHis').$pic_ext;
                            rename('./uploads/blog/'.$pic.$pic_ext,'./uploads/blog/'.$image_name);
                            $data_arr['image'] = $image_name;
                        }else{
                            $resp = array('status'=>'0', 'msg' => $this->upload->display_errors());
                            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                            die();
                        }
                    }
					$data_arr['title'] = trim($this->input->post('blog_title',TRUE));
					$data_arr['description'] = $this->input->post('description');
					
                    $ins = $this->db_model->update_data_limit('blog',$data_arr,array('id'=>$st_id,'admin_id'=>$admin_id),1);
                    
                        $resp = array('status'=>'1', 'msg' =>$this->lang->line('ltr_updated_msg'));
                    
                }else{
                    $prevRecd = $this->db_model->select_data('*','blog',array('admin_id'=>$admin_id,'title'=>$this->input->post('blog_title',TRUE)),1);
                    if(empty($prevRecd)){
                        $data_arr['title'] = trim($this->input->post('blog_title',TRUE));
                        $data_arr['description'] = $this->input->post('description');
                        $data_arr['status'] = 1;
						$data_arr['admin_id'] = $admin_id;
    
                        //pic upload
                        if(isset($_FILES['image']) && !empty($_FILES['image']['name'])){
                            if ($this->upload->do_upload('image')){
                                $uploaddata = $this->upload->data();
                                $pic = $uploaddata['raw_name'];
                                $pic_ext = $uploaddata['file_ext'];
                                $image_name = $pic.'_'.date('ymdHis').$pic_ext;
                                rename('./uploads/blog/'.$pic.$pic_ext,'./uploads/blog/'.$image_name);
                                $data_arr['image'] = $image_name;
                            }else{
                                $resp = array('status'=>'0', 'msg' => $this->upload->display_errors());
                                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                                die();
                            }
                        }else{
							$data_arr['image']='student_img.png';
                        }
                        //$data_arr = $this->security->xss_clean($data_arr);
                        $ins = $this->db_model->insert_data('blog',$data_arr);
                        
						$resp = array('status'=>'1', 'msg' =>$this->lang->line('ltr_added_msg'));
                        
                    }else{
                        $resp = array('status'=>'0', 'msg' => $this->lang->line('ltr_something_msg')); 
                    }
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }  
    }
    function course_row_json(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!$this->session->userdata('uid')){
                echo json_encode(array('status'=>'0'),JSON_UNESCAPED_SLASHES);
                return;
            }
            $this->load->helper('storefront');
            $this->load->helper('storefront_v2');
            storefront_ensure_schema($this);
            storefront_v2_ensure_schema($this);
            $id = (int)$this->input->post('id',TRUE);
            if($id <= 0){
                echo json_encode(array('status'=>'0'),JSON_UNESCAPED_SLASHES);
                return;
            }
            $course_where = array('id'=>$id);
            if ((int)$this->session->userdata('role') !== 1) {
                $course_where['admin_id'] = $this->session->userdata('uid');
            }
            $row = $this->db_model->select_data('*','courses use index (id)',$course_where,1);
            if(empty($row)){
                echo json_encode(array('status'=>'0'),JSON_UNESCAPED_SLASHES);
                return;
            }
            $c = $row[0];
            $cp = storefront_course_pricing_defaults($c);
            $batches = array();
            if(!empty($c['enroll_batch_ids'])){
                $dec = json_decode($c['enroll_batch_ids'], true);
                if(is_array($dec)){
                    foreach($dec as $bid){
                        $batches[] = (int)$bid;
                    }
                }
            }
            $addons = array();
            if ($this->db->table_exists('course_addons')) {
                $rows = $this->db_model->select_data('id,type,sku,label,price,quantity,meta_json,is_published', 'course_addons', array('course_id' => (int) $c['id']), '', array('id', 'asc'));
                if (!empty($rows)) {
                    foreach ($rows as $a) {
                        $addons[] = array(
                            'id'       => (int) $a['id'],
                            'type'     => (string) $a['type'],
                            'sku'      => (string) $a['sku'],
                            'label'    => (string) $a['label'],
                            'price'    => (float) $a['price'],
                            'quantity' => (int) $a['quantity'],
                            'meta'     => $a['meta_json'] ? json_decode($a['meta_json'], true) : null,
                            'active'   => (int) $a['is_published'] === 1 ? 1 : 0,
                        );
                    }
                }
            }
            echo json_encode(array(
                'status'=>'1',
                'course_id'=>(int)$c['id'],
                'course_name'=>$c['course_name'],
                'description'=>$c['description'],
                'image'=>$c['image'],
                'sell_online'=>!empty($c['sell_online']) ? 1 : 0,
                'online_sale_price'=>$cp['online_sale_price'],
                'price_regular'=>$cp['price_regular'],
                'offer_delivery_online'=>$cp['offer_delivery_online'],
                'price_delivery_online'=>$cp['price_delivery_online'],
                'offer_delivery_recording'=>$cp['offer_delivery_recording'],
                'price_delivery_recording'=>$cp['price_delivery_recording'],
                'offer_hardcopy_books'=>$cp['offer_hardcopy_books'],
                'price_hardcopy_books'=>$cp['price_hardcopy_books'],
                'offer_extra_validity'=>$cp['offer_extra_validity'],
                'extra_validity_days'=>$cp['extra_validity_days'],
                'extra_validity_label'=>$cp['extra_validity_label'],
                'price_extra_validity'=>$cp['price_extra_validity'],
                'enroll_batch_ids'=>$batches,
                // Storefront v2 fields
                'slug'                  => isset($c['slug']) ? (string) $c['slug'] : '',
                'short_description'     => isset($c['short_description']) ? (string) $c['short_description'] : '',
                'long_description'      => isset($c['long_description']) ? (string) $c['long_description'] : '',
                'mrp'                   => isset($c['mrp']) ? (float) $c['mrp'] : (float) $cp['price_regular'],
                'sale_price'            => isset($c['sale_price']) ? (float) $c['sale_price'] : (float) $cp['online_sale_price'],
                'is_published'          => isset($c['is_published']) ? (int) $c['is_published'] : 1,
                'seo_title'             => isset($c['seo_title']) ? (string) $c['seo_title'] : '',
                'seo_description'       => isset($c['seo_description']) ? (string) $c['seo_description'] : '',
                'seo_keywords'          => isset($c['seo_keywords']) ? (string) $c['seo_keywords'] : '',
                'offer_extra_devices'   => isset($c['offer_extra_devices']) ? (int) $c['offer_extra_devices'] : 0,
                'extra_devices_count'   => isset($c['extra_devices_count']) ? (int) $c['extra_devices_count'] : 0,
                'price_extra_devices'   => isset($c['price_extra_devices']) ? (float) $c['price_extra_devices'] : 0.0,
                'book_shipping_modes'   => isset($c['book_shipping_modes']) && $c['book_shipping_modes'] !== '' ? (string) $c['book_shipping_modes'] : 'self_pickup,home_delivery',
                'requires_delivery_address' => isset($c['requires_delivery_address']) ? (int) $c['requires_delivery_address'] : 0,
                'is_contact_only'       => !empty($c['is_contact_only']) ? 1 : 0,
                'contact_url'           => isset($c['contact_url']) ? (string) $c['contact_url'] : '',
                'contact_button_label'  => isset($c['contact_button_label']) ? (string) $c['contact_button_label'] : '',
                'addons'                => $addons,
            ),JSON_UNESCAPED_SLASHES);
            return;
        }
        echo $this->lang->line('ltr_not_allowed_msg');
    }

    function addcourse(){
        $this->load->helper('storefront');
        $this->load->helper('storefront_v2');
        storefront_ensure_schema($this);
        storefront_v2_ensure_schema($this);
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('course_name',TRUE))){
             
                $prevdata =  $this->db_model->select_data('id','courses use index (id)',array('course_name'=>$this->input->post('course_name',TRUE)),1);
                
                $sell_online = (int)$this->input->post('sell_online',TRUE) ? 1 : 0;
                $online_sale_price = (float)$this->input->post('online_sale_price',TRUE);
                $eb = $this->input->post('enroll_batch_ids');
                $enroll_batch_ids = '[]';
                if(is_array($eb)){
                    $clean = array();
                    foreach($eb as $bid){
                        $clean[] = (int)$bid;
                    }
                    $clean = array_values(array_unique(array_filter($clean)));
                    $enroll_batch_ids = json_encode($clean);
                }

                $shop_pricing = array(
                    'price_regular' => (float)$this->input->post('price_regular', TRUE),
                    'offer_delivery_online' => (int)$this->input->post('offer_delivery_online', TRUE) ? 1 : 0,
                    'price_delivery_online' => (float)$this->input->post('price_delivery_online', TRUE),
                    'offer_delivery_recording' => (int)$this->input->post('offer_delivery_recording', TRUE) ? 1 : 0,
                    'price_delivery_recording' => (float)$this->input->post('price_delivery_recording', TRUE),
                    'offer_hardcopy_books' => (int)$this->input->post('offer_hardcopy_books', TRUE) ? 1 : 0,
                    'price_hardcopy_books' => (float)$this->input->post('price_hardcopy_books', TRUE),
                    'offer_extra_validity' => (int)$this->input->post('offer_extra_validity', TRUE) ? 1 : 0,
                    'extra_validity_days' => (int)$this->input->post('extra_validity_days', TRUE),
                    'extra_validity_label' => trim((string)$this->input->post('extra_validity_label', TRUE)),
                    'price_extra_validity' => (float)$this->input->post('price_extra_validity', TRUE),
                );

                // ----- Storefront v2 catalog/SEO + extras -----
                $sf_mrp_in        = $this->input->post('mrp', TRUE);
                $sf_sale_in       = $this->input->post('sale_price', TRUE);
                $sf_mrp           = ($sf_mrp_in !== null && $sf_mrp_in !== '') ? (float) $sf_mrp_in : (float) $shop_pricing['price_regular'];
                $sf_sale          = ($sf_sale_in !== null && $sf_sale_in !== '') ? (float) $sf_sale_in : (float) $online_sale_price;
                $sf_short         = trim((string) $this->input->post('short_description', TRUE));
                $sf_long          = (string) $this->input->post('long_description', FALSE); // allow HTML
                $sf_seo_title     = trim((string) $this->input->post('seo_title', TRUE));
                $sf_seo_desc      = trim((string) $this->input->post('seo_description', TRUE));
                $sf_seo_kw        = trim((string) $this->input->post('seo_keywords', TRUE));
                $sf_is_published  = (int) $this->input->post('is_published', TRUE) === 1 ? 1 : 0;
                $sf_offer_devices = (int) $this->input->post('offer_extra_devices', TRUE) === 1 ? 1 : 0;
                $sf_devices_count = max(0, (int) $this->input->post('extra_devices_count', TRUE));
                $sf_price_devices = max(0, (float) $this->input->post('price_extra_devices', TRUE));
                $sf_book_modes_in = trim((string) $this->input->post('book_shipping_modes', TRUE));
                if ($sf_book_modes_in === '') {
                    $sf_book_modes_in = 'self_pickup,home_delivery';
                }
                // Sync MRP/sale fields back to legacy v1 columns so old readers keep working.
                if ($sf_mrp > 0)  { $shop_pricing['price_regular'] = $sf_mrp; }
                if ($sf_sale > 0) { $online_sale_price = $sf_sale; }

                $sf_extras = array(
                    'mrp'                   => $sf_mrp,
                    'sale_price'            => $sf_sale,
                    'short_description'     => $sf_short,
                    'long_description'      => $sf_long,
                    'seo_title'             => $sf_seo_title,
                    'seo_description'       => $sf_seo_desc,
                    'seo_keywords'          => $sf_seo_kw,
                    'is_published'          => $sf_is_published,
                    'offer_extra_devices'   => $sf_offer_devices,
                    'extra_devices_count'   => $sf_devices_count,
                    'price_extra_devices'   => $sf_price_devices,
                    'book_shipping_modes'   => $sf_book_modes_in,
                    // Per-course flag Ã¢â‚¬â€ when set together with offer_hardcopy_books
                    // the storefront checkout silently switches the order to
                    // home_delivery and asks the buyer for a shipping address.
                    'requires_delivery_address' => (int) $this->input->post('requires_delivery_address', TRUE) === 1 ? 1 : 0,
                    'is_contact_only'       => (int) $this->input->post('is_contact_only', TRUE) === 1 ? 1 : 0,
                    'contact_url'           => mb_substr(trim((string) $this->input->post('contact_url', TRUE)), 0, 500),
                    'contact_button_label'  => mb_substr(trim((string) $this->input->post('contact_button_label', TRUE)), 0, 80),
                    'updated_at'            => date('Y-m-d H:i:s'),
                );

                // Slug Ã¢â‚¬â€ generate if missing/blank.
                $slug_in = trim((string) $this->input->post('slug', TRUE));
                $course_id_in = (int) $this->input->post('course_id', TRUE);
                if ($slug_in === '') {
                    $slug_in = storefront_v2_make_slug($this->input->post('course_name', TRUE));
                } else {
                    $slug_in = storefront_v2_make_slug($slug_in);
                }
                $sf_extras['slug'] = storefront_v2_unique_slug($this, $slug_in, 'courses', 'slug', $course_id_in);

                if($this->input->post('type',TRUE) == 'edit'){
                    if(empty($prevdata) || ($prevdata[0]['id'] == $this->input->post('course_id',TRUE))){
                        $data_arr = array(
                            'course_name'	=>	$this->input->post('course_name',TRUE),
                            'description'	=>	$this->input->post('description',TRUE),
                            'sell_online'=>$sell_online,
                            'online_sale_price'=>$online_sale_price,
                            'enroll_batch_ids'=>$enroll_batch_ids,
                        );
                        $data_arr = array_merge($data_arr, $shop_pricing, $sf_extras);
                        
                        if(isset($_FILES['image']) && !empty($_FILES['image']['name'])){
                            $image = $this->upload_media($_FILES,'uploads/courses/','image');
                            if(is_array($image)){
                                $resp = array('status'=>'2', 'msg' => $image['msg']);
                                die();
                            }else{
                                $data_arr['image'] = $image;
                            }
                        }
                        $data_arr = $this->security->xss_clean($data_arr);
                        $data_arr['sell_online'] = $sell_online;
                        $data_arr['online_sale_price'] = $online_sale_price;
                        $data_arr['enroll_batch_ids'] = $enroll_batch_ids;
                        foreach ($shop_pricing as $sk => $sv) {
                            $data_arr[$sk] = $sv;
                        }
                        $ins = $this->db_model->update_data_limit('courses',$data_arr,array('id'=>$this->input->post('course_id',TRUE)),1);
                        if($ins==true){
                            $this->_save_course_addons((int) $this->input->post('course_id',TRUE), $sf_extras, $shop_pricing);
                            $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_course_updated_msg'));
                        }else{
                            $resp = array('status'=>'0');
                        }
                    }else{
                         $resp = array('status'=>'2', 'msg' => $this->lang->line('ltr_course_name_already_msg'));
                    }
                }else{
                    if(empty($prevdata)){
                        $sf_extras['created_at'] = date('Y-m-d H:i:s');
                        $data_arr = array(
                            'course_name'	=>	$this->input->post('course_name',TRUE),
                            'status'	=>	1,
                            'admin_id' => $this->session->userdata('uid'), 
                            'description'	=>	$this->input->post('description',TRUE),
                            'sell_online'=>$sell_online,
                            'online_sale_price'=>$online_sale_price,
                            'enroll_batch_ids'=>$enroll_batch_ids,
                        );
                        $data_arr = array_merge($data_arr, $shop_pricing, $sf_extras);
        
                        if(isset($_FILES['image']) && !empty($_FILES['image']['name'])){
                            $image = $this->upload_media($_FILES,'uploads/courses/','image');
                            if(is_array($image)){
                                $resp = array('status'=>'2', 'msg' => $image['msg']);
                                die();
                            }else{
                                $data_arr['image'] = $image;
                            }
                        }
                        $data_arr = $this->security->xss_clean($data_arr);
                        $data_arr['sell_online'] = $sell_online;
                        $data_arr['online_sale_price'] = $online_sale_price;
                        $data_arr['enroll_batch_ids'] = $enroll_batch_ids;
                        foreach ($shop_pricing as $sk => $sv) {
                            $data_arr[$sk] = $sv;
                        }
                        $ins = $this->db_model->insert_data('courses',$data_arr);
                        if($ins==true){
                            $this->_save_course_addons((int) $ins, $sf_extras, $shop_pricing);
                            $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_course_add_msg'));
                        }else{
                            $resp = array('status'=>'0');
                        }
                    }else{
                         $resp = array('status'=>'2', 'msg' => $this->lang->line('ltr_course_name_already_msg'));
                    }
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            } 
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    function upload_media($files,$path,$file){   
        $config['upload_path'] =$path;
        $config['allowed_types'] = 'jpeg|jpg|png|SVG|svg|avi|mpeg|mp3|mp4|3gp';
        $config['max_size']    = '2048000';
        $filename = '';		
        $this->load->library('upload', $config);
        if ($this->upload->do_upload($file)){
            $uploadData = $this->upload->data();
            $filename = $uploadData['file_name'];
            return $filename;
        }else{
            $resp = array('status'=>'2', 'msg' => $this->upload->display_errors());
            return $resp;
        }     
    }

    /** Record a successfully saved upload in the optional media registry. */
    private function _register_media_asset($ownerType, $ownerId, $purpose, $relativePath, $originalName = '')
    {
        $ownerId = (int) $ownerId;
        $relativePath = ltrim(str_replace('\\', '/', (string) $relativePath), '/');
        if ($ownerId < 1 || $relativePath === '' || strpos($relativePath, '../') !== false
            || !$this->db->table_exists('media_assets')) {
            return null;
        }

        $absolutePath = rtrim(FCPATH, '/') . '/' . $relativePath;
        if (!is_file($absolutePath)) {
            log_message('error', 'Media registry could not find saved upload: ' . $relativePath);
            return null;
        }

        $existing = $this->db->select('id')
            ->where('owner_type', (string) $ownerType)
            ->where('owner_id', (string) $ownerId)
            ->where('purpose', (string) $purpose)
            ->where('storage_path', $relativePath)
            ->where('status', 'active')
            ->get('media_assets', 1)
            ->row_array();
        if (!empty($existing['id'])) {
            return (int) $existing['id'];
        }

        $mimeType = function_exists('mime_content_type') ? @mime_content_type($absolutePath) : 'application/octet-stream';
        if (!$mimeType) {
            $mimeType = 'application/octet-stream';
        }

        try {
            $this->load->library('media_lifecycle_service');
            return $this->media_lifecycle_service->register_active(array(
                'owner_type' => (string) $ownerType,
                'owner_id' => (string) $ownerId,
                'purpose' => (string) $purpose,
                'storage_path' => $relativePath,
                'original_name' => $originalName !== '' ? $originalName : basename($relativePath),
                'mime_type' => $mimeType,
                'size_bytes' => (int) filesize($absolutePath),
                'checksum_sha256' => @hash_file('sha256', $absolutePath),
            ));
        } catch (Exception $exception) {
            log_message('error', 'Media registry could not record upload: ' . $exception->getMessage());
            return null;
        }
    }

    /** Move an unreferenced replaced upload into recoverable storage. */
    private function _retire_replaced_upload($bucket, $oldName, $newName, $table, $column, $recordId)
    {
        $oldName = basename((string) $oldName);
        $newName = basename((string) $newName);
        if ($oldName === '' || $oldName === $newName) {
            return null;
        }

        $this->db->where($column, $oldName);
        $this->db->where('id !=', (int) $recordId);
        if ($this->db->count_all_results($table) > 0) {
            log_message('info', 'Upload lifecycle retained shared file uploads/' . trim($bucket, '/') . '/' . $oldName);
            return null;
        }

        $source = rtrim(FCPATH, '/') . '/uploads/' . trim($bucket, '/') . '/' . $oldName;
        if (!is_file($source)) {
            return null;
        }

        $recycleDir = rtrim(FCPATH, '/') . '/uploads/_retired/' . trim($bucket, '/') . '/';
        if (!is_dir($recycleDir) && !@mkdir($recycleDir, 0775, true)) {
            log_message('error', 'Upload lifecycle could not create recovery directory: ' . $recycleDir);
            return null;
        }

        try {
            $entropy = bin2hex(random_bytes(4));
        } catch (Exception $exception) {
            $entropy = substr(sha1(uniqid('', true)), 0, 8);
        }
        $target = $recycleDir . date('YmdHis') . '_' . $entropy . '_' . $oldName;
        if (!@rename($source, $target)) {
            log_message('error', 'Upload lifecycle could not retire replaced file: ' . $source);
            return null;
        }

        return 'uploads/_retired/' . trim($bucket, '/') . '/' . basename($target);
    }

    /** Link an old recovery copy to its replacement, including legacy files. */
    private function _retire_registered_media_asset($ownerType, $ownerId, $purpose, $activePath, $retiredPath, $replacementAssetId)
    {
        if (!$retiredPath || !(int) $replacementAssetId || !$this->db->table_exists('media_assets')) {
            return false;
        }

        try {
            $this->load->library('media_lifecycle_service');
            $updated = $this->media_lifecycle_service->retire_replaced_path(
                $ownerType, $ownerId, $purpose, $activePath, $retiredPath, $replacementAssetId, 7
            );
            if ($updated) {
                return true;
            }

            $legacyAssetId = $this->_register_media_asset(
                $ownerType, $ownerId, $purpose, $retiredPath, basename($activePath)
            );
            return $legacyAssetId
                ? $this->media_lifecycle_service->retire_after_replacement($legacyAssetId, $replacementAssetId, 7)
                : false;
        } catch (Exception $exception) {
            log_message('error', 'Media registry could not retire replaced upload: ' . $exception->getMessage());
            return false;
        }
    }

    private function _finalize_profile_image_replacement($ownerType, $ownerId, $bucket, $oldName, $newName)
    {
        $newName = basename((string) $newName);
        if ((int) $ownerId < 1 || $newName === '') {
            return;
        }

        $purpose = 'profile_image';
        $newPath = 'uploads/' . trim($bucket, '/') . '/' . $newName;
        $replacementAssetId = $this->_register_media_asset($ownerType, $ownerId, $purpose, $newPath, $newName);
        if (!$replacementAssetId || basename((string) $oldName) === '' || basename((string) $oldName) === $newName) {
            return;
        }

        $table = $ownerType === 'student' ? 'students' : 'users';
        $column = $ownerType === 'student' ? 'image' : 'teach_image';
        $oldPath = 'uploads/' . trim($bucket, '/') . '/' . basename((string) $oldName);
        $retiredPath = $this->_retire_replaced_upload($bucket, $oldName, $newName, $table, $column, $ownerId);
        if ($retiredPath) {
            $this->_retire_registered_media_asset(
                $ownerType, $ownerId, $purpose, $oldPath, $retiredPath, $replacementAssetId
            );
        }
    }

    /** Remove only a newly uploaded file that was never committed to a row. */
    private function _discard_unsaved_upload($bucket, $filename)
    {
        $filename = basename((string) $filename);
        if ($filename === '') {
            return;
        }
        $path = rtrim(FCPATH, '/') . '/uploads/' . trim($bucket, '/') . '/' . $filename;
        if (is_file($path) && !@unlink($path)) {
            log_message('error', 'Could not remove uncommitted upload: uploads/' . trim($bucket, '/') . '/' . $filename);
        }
    }

    /** Return a canonical YouTube watch URL, or false for an invalid link. */
    private function _normalize_product_youtube_url($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') return '';
        if (strlen($raw) > 500) return false;
        if (!preg_match('~^https?://~i', $raw)) $raw = 'https://' . ltrim($raw, '/');
        $parts = @parse_url($raw);
        if (!is_array($parts)) return false;
        $host = isset($parts['host']) ? strtolower((string) $parts['host']) : '';
        $host = preg_replace('/^(www\.|m\.)/', '', $host);
        $id = '';
        if ($host === 'youtu.be') {
            $id = trim((string) (isset($parts['path']) ? $parts['path'] : ''), '/');
            if (strpos($id, '/') !== false) $id = strstr($id, '/', true);
        } elseif ($host === 'youtube.com' || $host === 'youtube-nocookie.com') {
            $path = trim((string) (isset($parts['path']) ? $parts['path'] : ''), '/');
            if ($path === 'watch') {
                $query = array();
                parse_str((string) (isset($parts['query']) ? $parts['query'] : ''), $query);
                $id = isset($query['v']) ? (string) $query['v'] : '';
            } elseif (preg_match('~^(?:embed|shorts|live)/([^/?#]+)~', $path, $match)) {
                $id = $match[1];
            }
        }
        if (!preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id)) return false;
        return 'https://www.youtube.com/watch?v=' . $id;
    }

    /** Strict image-only uploader for product covers and gallery images (auto-converts JPG/PNG to compressed WebP). */
    private function _upload_course_product_image($field)
    {
        $uploadDir = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'courses' . DIRECTORY_SEPARATOR;
        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0775, true);
        $config = array(
            'upload_path'      => 'uploads/courses/',
            'allowed_types'    => 'jpg|jpeg|png|webp',
            'max_size'         => 5120,
            'encrypt_name'     => true,
            'file_ext_tolower' => true,
            'remove_spaces'    => true,
        );
        $this->load->library('upload');
        $this->upload->initialize($config, true);
        if (!$this->upload->do_upload($field)) {
            return array('status' => '0', 'msg' => strip_tags($this->upload->display_errors('', '')));
        }
        $data = $this->upload->data();
        $fname = (string) $data['file_name'];
        $absPath = $uploadDir . $fname;
        $webpHelper = APPPATH . 'helpers/webp_upload_helper.php';
        if (is_file($absPath) && is_file($webpHelper)) {
            require_once $webpHelper;
            if (function_exists('webp_convert_file')) {
                $conv = webp_convert_file($absPath, 82, 1600);
                if ($conv !== '' && is_file($conv)) {
                    $fname = basename($conv);
                }
            }
        }
        return $fname;
    }

    /** Copy a course image file to a unique filename so duplicated courses don't share files on disk. */
    private function _clone_course_product_image($file_name)
    {
        $name = basename((string) $file_name);
        if ($name === '' || !preg_match('/^[A-Za-z0-9._-]+$/', $name)) return '';
        $dir = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'courses' . DIRECTORY_SEPARATOR;
        $src = $dir . $name;
        if (!is_file($src)) return '';
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION) ?: 'webp');
        $newName = md5(uniqid('course_copy_', true) . mt_rand()) . '.' . $ext;
        return @copy($src, $dir . $newName) ? $newName : '';
    }

    /** Only unlink a course image when no other course or course_media row still references it. */
    private function _delete_course_product_image($file_name)
    {
        $name = basename((string) $file_name);
        if ($name === '' || !preg_match('/^[A-Za-z0-9._-]+$/', $name)) return false;
        if ($this->db->table_exists('courses')) {
            $refCourses = (int) $this->db->where('image', $name)->count_all_results('courses');
            if ($refCourses > 0) return false;
        }
        if ($this->db->table_exists('course_media')) {
            $refMedia = (int) $this->db->where('file_name', $name)->count_all_results('course_media');
            if ($refMedia > 0) return false;
        }
        $path = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'courses' . DIRECTORY_SEPARATOR . $name;
        return is_file($path) ? @unlink($path) : false;
    }

    /** Upload at most 12 gallery images and clean partial uploads on failure. */
    private function _upload_course_gallery_images($field)
    {
        if (!isset($_FILES[$field]) || !is_array($_FILES[$field]['name'])) return array('files' => array());
        $count = count($_FILES[$field]['name']);
        if ($count > 12) return array('error' => 'Upload no more than 12 gallery images at a time.');
        $uploaded = array();
        for ($i = 0; $i < $count; $i++) {
            $error = isset($_FILES[$field]['error'][$i]) ? (int) $_FILES[$field]['error'][$i] : UPLOAD_ERR_NO_FILE;
            if ($error === UPLOAD_ERR_NO_FILE) continue;
            $_FILES['_course_gallery_image'] = array(
                'name'     => $_FILES[$field]['name'][$i],
                'type'     => $_FILES[$field]['type'][$i],
                'tmp_name' => $_FILES[$field]['tmp_name'][$i],
                'error'    => $error,
                'size'     => $_FILES[$field]['size'][$i],
            );
            $result = $this->_upload_course_product_image('_course_gallery_image');
            unset($_FILES['_course_gallery_image']);
            if (is_array($result)) {
                foreach ($uploaded as $name) $this->_delete_course_product_image($name);
                return array('error' => isset($result['msg']) ? $result['msg'] : 'Gallery image upload failed.');
            }
            $uploaded[] = $result;
        }
        return array('files' => $uploaded);
    }

    /**
     * Persist `course_addons` rows for a course.
     *
     * Strategy: rebuild the add-on set on every save.
     * - If the form sent an `addons_json` array, use that as the source of truth.
     * - Otherwise, derive add-on rows from the existing checkboxes
     *   (mode/book/validity/device).
     */
    private function _save_course_addons($course_id, $sf_extras, $shop_pricing)
    {
        $course_id = (int) $course_id;
        if ($course_id <= 0 || !$this->db->table_exists('course_addons')) {
            return;
        }
        $rows = array();
        $raw  = (string) $this->input->post('addons_json', FALSE);
        if ($raw !== '' && $raw !== '[]') {
            $arr = json_decode($raw, true);
            if (is_array($arr)) {
                foreach ($arr as $r) {
                    if (!is_array($r) || empty($r['type'])) continue;
                    $type = strtolower((string) $r['type']);
                    if (!in_array($type, array('mode', 'book', 'validity', 'device'), true)) continue;
                    $rows[] = array(
                        'course_id'    => $course_id,
                        'type'         => $type,
                        'sku'          => isset($r['sku']) ? substr((string) $r['sku'], 0, 64) : '',
                        'label'        => isset($r['label']) ? substr((string) $r['label'], 0, 180) : '',
                        'price'        => isset($r['price']) ? (float) $r['price'] : 0,
                        'quantity'     => isset($r['quantity']) ? max(0, (int) $r['quantity']) : 0,
                        'meta_json'    => isset($r['meta']) ? (is_string($r['meta']) ? $r['meta'] : json_encode($r['meta'])) : null,
                        'is_published' => (isset($r['active']) && (int) $r['active'] === 0) ? 0 : 1,
                    );
                }
            }
        }
        // Auto-derive when no rows were posted explicitly.
        if (empty($rows)) {
            if (!empty($shop_pricing['offer_delivery_online'])) {
                $rows[] = array('course_id'=>$course_id,'type'=>'mode','sku'=>'mode_online','label'=>'Live online classes','price'=>(float)$shop_pricing['price_delivery_online'],'quantity'=>0,'meta_json'=>json_encode(array('mode_key'=>'online')),'is_published'=>1);
            }
            if (!empty($shop_pricing['offer_delivery_recording'])) {
                $rows[] = array('course_id'=>$course_id,'type'=>'mode','sku'=>'mode_recording','label'=>'Recorded access','price'=>(float)$shop_pricing['price_delivery_recording'],'quantity'=>0,'meta_json'=>json_encode(array('mode_key'=>'recorded')),'is_published'=>1);
            }
            if (!empty($shop_pricing['offer_hardcopy_books'])) {
                $rows[] = array('course_id'=>$course_id,'type'=>'book','sku'=>'book_hardcopy','label'=>'Hard-copy books','price'=>(float)$shop_pricing['price_hardcopy_books'],'quantity'=>1,'meta_json'=>json_encode(array('shipping_modes'=>storefront_v2_csv_to_array($sf_extras['book_shipping_modes']))),'is_published'=>1);
            }
            if (!empty($shop_pricing['offer_extra_validity'])) {
                $rows[] = array('course_id'=>$course_id,'type'=>'validity','sku'=>'validity_extra','label'=>!empty($shop_pricing['extra_validity_label']) ? (string) $shop_pricing['extra_validity_label'] : 'Extra validity','price'=>(float)$shop_pricing['price_extra_validity'],'quantity'=>(int)$shop_pricing['extra_validity_days'],'meta_json'=>json_encode(array('days'=>(int)$shop_pricing['extra_validity_days'])),'is_published'=>1);
            }
            if (!empty($sf_extras['offer_extra_devices'])) {
                $rows[] = array('course_id'=>$course_id,'type'=>'device','sku'=>'device_extra','label'=>'Additional device','price'=>(float)$sf_extras['price_extra_devices'],'quantity'=>(int)$sf_extras['extra_devices_count'],'meta_json'=>json_encode(array('max_extra_devices'=>(int)$sf_extras['extra_devices_count'])),'is_published'=>1);
            }
        }
        $this->db->query("DELETE FROM `course_addons` WHERE `course_id` = " . $course_id);
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $r) {
            $r['created_at'] = $now;
            $r['updated_at'] = $now;
            $this->db_model->insert_data('course_addons', $r);
        }
    }

    /**
     * Modern course save endpoint used by the new full-page editor
     * (admin/course-edit). Replaces the legacy `addcourse()` flow for the
     * fields the new editor actually edits Ã¢â‚¬â€ without breaking any older
     * code paths that still write to `addcourse`.
     *
     * Persists course basics + sale pricing + dynamic add-on groups in
     * `courses.addon_groups_json`. Old `course_addons` rows are also
     * synced (best-effort) so reports that still query that table stay
     * coherent.
     *
     * Returns `{ status: '1'|'0', msg, id }`.
     */
    function course_save_v2()
    {
        $this->load->helper('storefront');
        $this->load->helper('storefront_v2');

        // Disable CI's HTML error output for the entire save function.
        // We check $this->db->error() after every write and return JSON on failure.
        // This prevents the "Database Error" HTML page from breaking the JSON response.
        $this->db->db_debug = FALSE;

        storefront_ensure_schema($this);
        storefront_v2_ensure_schema($this);

        // Re-enable after schema to surface any schema-level issues in CI logs
        // but keep OFF for the write queries below.

        /* See note in Admin_profile::course_edit Ã¢â‚¬â€ `uid` is the canonical
         * "logged-in admin id" key in this codebase. */
        if (!$this->session->userdata('uid') || (int) $this->session->userdata('role') !== 1) {
            echo json_encode(array('status' => '0', 'msg' => 'Unauthorized')); return;
        }

        $name = trim((string) $this->input->post('course_name', TRUE));
        if ($name === '') {
            echo json_encode(array('status' => '0', 'msg' => 'Course name is required.')); return;
        }

        // Parse variants first Ã¢â‚¬â€ when variants exist the headline sale_price is not required.
        $variants_raw_pre = json_decode((string) $this->input->post('variants_json', FALSE), true);
        $has_variants_posted = is_array($variants_raw_pre) && !empty($variants_raw_pre);

        $is_contact_only_pre = (int) $this->input->post('is_contact_only', TRUE) === 1 ? 1 : 0;
        $sale_in = $this->input->post('sale_price', TRUE);
        $sale = $sale_in === null || $sale_in === '' ? 0 : (float) $sale_in;
        if ($sale <= 0 && !$has_variants_posted && !$is_contact_only_pre) {
            echo json_encode(array('status' => '0', 'msg' => 'Sale price must be greater than 0 (or add at least one variant with a price).')); return;
        }
        // When variants are active, use the lowest variant price as headline so
        // legacy columns stay non-zero (required by some payment gateways).
        if ($sale <= 0 && $has_variants_posted) {
            $min_v_price = PHP_INT_MAX;
            foreach ($variants_raw_pre as $_v) {
                $vp = (float) (isset($_v['price']) ? $_v['price'] : 0);
                if ($vp > 0 && $vp < $min_v_price) $min_v_price = $vp;
            }
            $sale = ($min_v_price === PHP_INT_MAX) ? 1 : $min_v_price;
        }

        $course_id = (int) $this->input->post('course_id', TRUE);

        $old_cover_image = '';
        if ($course_id > 0) {
            $old_cover_row = $this->db_model->select_data('image', 'courses', array('id' => $course_id), 1);
            if (!empty($old_cover_row)) $old_cover_image = (string) $old_cover_row[0]['image'];
        }

        // Optional storefront product video. Store only a canonical YouTube URL
        // so arbitrary iframe sources can never reach the public storefront.
        $promo_video_raw = trim((string) $this->input->post('promo_video_url', TRUE));
        $promo_video_url = $this->_normalize_product_youtube_url($promo_video_raw);
        if ($promo_video_url === false) {
            echo json_encode(array('status' => '0', 'msg' => 'Please enter a valid YouTube video link.')); return;
        }

        // Additional product videos, one YouTube link per line.
        $gallery_video_lines = preg_split('/\r\n|\r|\n/', (string) $this->input->post('gallery_video_urls', FALSE));
        $new_gallery_video_urls = array();
        foreach ((array) $gallery_video_lines as $line) {
            $line = trim((string) $line);
            if ($line === '') continue;
            $normal = $this->_normalize_product_youtube_url($line);
            if ($normal === false) {
                echo json_encode(array('status' => '0', 'msg' => 'One of the additional product video links is not a valid YouTube URL.')); return;
            }
            if ($normal !== $promo_video_url) $new_gallery_video_urls[] = $normal;
        }
        $new_gallery_video_urls = array_values(array_unique($new_gallery_video_urls));
        if (count($new_gallery_video_urls) > 10) {
            echo json_encode(array('status' => '0', 'msg' => 'Add no more than 10 product videos at a time.')); return;
        }

        // Slug Ã¢â‚¬â€ accept user input, regenerate to be unique.
        $slug_in   = trim((string) $this->input->post('slug', TRUE));
        $slug_base = $slug_in !== '' ? $slug_in : $name;
        $slug      = storefront_v2_unique_slug($this, $slug_base, 'courses', 'slug', $course_id);

        $mrp_in   = $this->input->post('mrp', TRUE);
        $mrp      = $mrp_in === null || $mrp_in === '' ? $sale : (float) $mrp_in;
        if ($mrp < $sale) { $mrp = $sale; }

        /* Storefront listing: POST `is_published` 0/1 (hidden + checkbox in editor).
         * Omitting the field keeps legacy behaviour (treat as published). */
        $pub_post = $this->input->post('is_published', TRUE);
        if ($pub_post === null || $pub_post === '') {
            $publish = 1;
        } else {
            $publish = ((string) $pub_post === '1' || (int) $pub_post === 1) ? 1 : 0;
        }
        $cat_id   = (int) $this->input->post('cat_id', TRUE);
        $sub_cat  = (int) $this->input->post('sub_cat_id', TRUE);

        // Enroll batches (CSV array Ã¢â€ â€™ JSON string).
        $eb = $this->input->post('enroll_batch_ids');
        $clean_eb = array();
        if (is_array($eb)) {
            foreach ($eb as $bid) {
                $bidi = (int) $bid;
                if ($bidi > 0) $clean_eb[] = $bidi;
            }
        }
        $enroll_batch_ids = json_encode(array_values(array_unique($clean_eb)));

        // JSON blobs Ã¢â‚¬â€ sanitize before persisting.
        $addon_groups = storefront_v2_sanitize_addon_groups((string) $this->input->post('addon_groups_json', FALSE));

        $ft_in = strtolower(trim((string) $this->input->post('fulfillment_type', TRUE)));
        $fulfillment_type = ($ft_in === 'digital' || $ft_in === 'virtual') ? 'digital' : 'shippable';

        $derived_shop = storefront_v2_derive_offer_columns_from_addon_groups($addon_groups);
        if ($fulfillment_type === 'digital') {
            $derived_shop['offer_hardcopy_books'] = 0;
            $derived_shop['price_hardcopy_books'] = 0.0;
            if (isset($derived_shop['book_shipping_modes'])) {
                unset($derived_shop['book_shipping_modes']);
            }
        }

        $req_addr_post = (int) $this->input->post('requires_delivery_address', TRUE) === 1 ? 1 : 0;
        if ($fulfillment_type === 'digital') {
            $req_addr_post = 0;
        }

        $phy_fee_in = $this->input->post('physical_home_delivery_fee', TRUE);
        $physical_home_delivery_fee = $phy_fee_in === null || $phy_fee_in === '' ? 0.0 : max(0.0, (float) $phy_fee_in);
        if ($fulfillment_type === 'digital') {
            $physical_home_delivery_fee = 0.0;
        }

        $conv_in = $this->input->post('convenience_fee', TRUE);
        $convenience_fee = $conv_in === null || $conv_in === '' ? 0.0 : max(0.0, (float) $conv_in);

        $highlights_raw = json_decode((string) $this->input->post('highlights_json', FALSE), true);
        $highlights = array();
        if (is_array($highlights_raw)) {
            foreach ($highlights_raw as $h) {
                $h = trim((string) $h);
                if ($h !== '') $highlights[] = mb_substr($h, 0, 240);
            }
        }
        $curriculum_raw = json_decode((string) $this->input->post('curriculum_json', FALSE), true);
        $curriculum = array();
        if (is_array($curriculum_raw)) {
            foreach ($curriculum_raw as $sec) {
                if (!is_array($sec)) continue;
                $title = trim((string) (isset($sec['title']) ? $sec['title'] : ''));
                $items = array();
                if (isset($sec['items']) && is_array($sec['items'])) {
                    foreach ($sec['items'] as $it) {
                        $it = trim((string) $it);
                        if ($it !== '') $items[] = mb_substr($it, 0, 240);
                    }
                }
                if ($title !== '' || !empty($items)) {
                    $curriculum[] = array('title' => mb_substr($title, 0, 200), 'items' => $items);
                }
            }
        }

        // Build core columns. We deliberately keep only the modern fields,
        // but preserve some legacy synonyms so old views keep functioning.
        $row = array(
            'course_name'       => $name,
            'slug'              => $slug,
            'promo_video_url'   => $promo_video_url,
            'short_description' => trim((string) $this->input->post('short_description', TRUE)),
            'long_description'  => (string) $this->input->post('long_description', FALSE),
            'description'       => trim((string) $this->input->post('short_description', TRUE)),
            'mrp'               => $mrp,
            'sale_price'        => $sale,
            'price_regular'     => $mrp,
            'online_sale_price' => $sale,
            'sell_online'       => 1,
            'is_published'      => $publish,
            'status'            => $publish,
            'cat_id'            => $cat_id > 0 ? $cat_id : null,
            'sub_cat_id'        => $sub_cat > 0 ? $sub_cat : null,
            'language'          => trim((string) $this->input->post('language', TRUE)),
            'level'             => trim((string) $this->input->post('level', TRUE)),
            'instructor_name'   => '',
            'instructor_bio'    => '',
            'instructor_photo'  => '',
            'seo_title'         => trim((string) $this->input->post('seo_title', TRUE)),
            'seo_description'   => trim((string) $this->input->post('seo_description', TRUE)),
            'seo_keywords'      => trim((string) $this->input->post('seo_keywords', TRUE)),
            'enroll_batch_ids'  => $enroll_batch_ids,
            'addon_groups_json' => json_encode($addon_groups, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'highlights_json'   => json_encode($highlights, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'curriculum_json'   => json_encode($curriculum, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'requires_delivery_address' => $req_addr_post,
            'fulfillment_type'  => $fulfillment_type,
            'physical_home_delivery_fee' => $physical_home_delivery_fee,
            'convenience_fee' => $convenience_fee,
            'is_contact_only'   => (int) $this->input->post('is_contact_only', TRUE) === 1 ? 1 : 0,
            'contact_url'       => mb_substr(trim((string) $this->input->post('contact_url', TRUE)), 0, 500),
            'contact_button_label' => mb_substr(trim((string) $this->input->post('contact_button_label', TRUE)), 0, 80),
            'updated_at'        => date('Y-m-d H:i:s'),
        );

        $row = array_merge($row, $derived_shop);

        // Cover image (optional). It remains the legacy/listing image and the
        // first item in the richer product gallery.
        $new_cover_image = '';
        if (isset($_FILES['image']) && !empty($_FILES['image']['name'])) {
            $upload = $this->_upload_course_product_image('image');
            if (is_array($upload)) {
                echo json_encode(array('status' => '0', 'msg' => $upload['msg'])); return;
            }
            $row['image'] = $upload;
            $new_cover_image = $upload;
        }

        // Drop empty values that might trip strict NOT NULL columns the legacy
        // schema didn't include. The columns we definitely set above are kept.
        foreach (array('cat_id', 'sub_cat_id') as $maybe_null) {
            if ($row[$maybe_null] === null) unset($row[$maybe_null]);
        }

        // Ã¢â€â‚¬Ã¢â€â‚¬ Safety net: strip any $row columns that don't exist in the live table Ã¢â€â‚¬Ã¢â€â‚¬
        // This prevents "Unknown column 'X' in 'field list'" errors when the
        // server's DB hasn't been migrated yet (storefront_v2_ensure_schema handles
        // this above, but race conditions or permission errors can leave gaps).
        $live_cols = array_flip((array) $this->db->list_fields('courses'));
        foreach (array_keys($row) as $_col) {
            if (!isset($live_cols[$_col])) {
                unset($row[$_col]);
            }
        }


        // All writes below use db_debug=FALSE (set at function top) so errors
        // are caught manually and returned as JSON instead of HTML pages.
        if ($course_id > 0) {
            // Ensure slug is unique among other courses.
            $ex = $this->db_model->select_data('id', 'courses', array('slug' => $slug, 'id !=' => $course_id), 1);
            if (!empty($ex)) {
                $slug = $slug . '-' . $course_id;
                $row['slug'] = $slug;
            }
            $ok = $this->db->update('courses', $row, array('id' => $course_id));
            if (!$ok) {
                if ($new_cover_image !== '') $this->_delete_course_product_image($new_cover_image);
                $dberr = $this->db->error();
                echo json_encode(array('status' => '0', 'msg' => 'DB update failed: ' . $dberr['message'])); return;
            }
            $saved_id = $course_id;
            $msg = 'Course updated successfully.';
        } else {
            $row['admin_id'] = $this->session->userdata('uid');
            $row['created_at'] = date('Y-m-d H:i:s');
            $ok = $this->db->insert('courses', $row);
            if (!$ok) {
                if ($new_cover_image !== '') $this->_delete_course_product_image($new_cover_image);
                $dberr = $this->db->error();
                echo json_encode(array('status' => '0', 'msg' => 'DB insert failed: ' . $dberr['message'])); return;
            }
            $saved_id = (int) $this->db->insert_id();
            if (!$saved_id) { echo json_encode(array('status' => '0', 'msg' => 'Could not create course Ã¢â‚¬â€ no insert ID returned.')); return; }
            $msg = 'Course created.';
        }

        // Delete the replaced cover only after the new file and DB row are safe.
        if ($new_cover_image !== '' && $old_cover_image !== '' && basename($old_cover_image) !== basename($new_cover_image)) {
            $this->_delete_course_product_image($old_cover_image);
        }

        // Best-effort sync to the legacy `course_addons` table.
        if ($this->db->table_exists('course_addons')) {
            $this->db->query("DELETE FROM `course_addons` WHERE `course_id` = " . (int) $saved_id);
            $now = date('Y-m-d H:i:s');
            foreach ($addon_groups as $g) {
                $legacy_type = $g['type'] === 'single' ? 'mode' : 'book';
                foreach ($g['options'] as $o) {
                    $this->db_model->insert_data('course_addons', array(
                        'course_id'    => $saved_id,
                        'type'         => $legacy_type,
                        'sku'          => substr((string) $o['sku'], 0, 64),
                        'label'        => $g['label'] . ' Ã¢â‚¬â€ ' . $o['label'],
                        'price'        => (float) $o['price_delta'],
                        'quantity'     => 0,
                        'meta_json'    => json_encode(array('group_id' => $g['id'], 'option_id' => $o['id'], 'group_type' => $g['type'])),
                        'is_published' => 1,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ));
                }
            }
        }

        // Ã¢â€â‚¬Ã¢â€â‚¬ Save course variants Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
        if ($saved_id > 0) {
            // Ensure table exists Ã¢â‚¬â€ create it directly if schema ensure missed it.
            if (!$this->db->table_exists('course_variants')) {
                $this->db->query("CREATE TABLE IF NOT EXISTS `course_variants` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `course_id` INT(11) NOT NULL,
                    `title` VARCHAR(200) NOT NULL,
                    `price` DECIMAL(12,2) NOT NULL DEFAULT 0,
                    `discount` DECIMAL(12,2) NOT NULL DEFAULT 0,
                    `enroll_batch_ids` TEXT NULL,
                    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_course_id` (`course_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
            }

            // Delete old variants then re-insert.
            $this->db->query("DELETE FROM `course_variants` WHERE `course_id` = " . (int) $saved_id);

            $variants_to_save = isset($variants_raw_pre) ? (array) $variants_raw_pre : array();
            $variant_errors   = array();

            // Get live columns so we INSERT only fields that actually exist.
            $cv_cols = array_flip((array) $this->db->list_fields('course_variants'));

            foreach ($variants_to_save as $v) {
                $vtitle = trim((string) (isset($v['title']) ? $v['title'] : ''));
                if ($vtitle === '') continue;

                $vprice    = (float) (isset($v['price'])    ? $v['price']    : 0);
                $vdiscount = (float) (isset($v['discount']) ? $v['discount'] : 0);

                $v_batch_ids = isset($v['batch_ids']) && is_array($v['batch_ids']) ? $v['batch_ids'] : array();
                $v_clean     = array();
                foreach ($v_batch_ids as $bid) {
                    $bidi = (int) $bid;
                    if ($bidi > 0) $v_clean[] = $bidi;
                }
                $v_clean = array_values(array_unique($v_clean));

                // Dynamic INSERT Ã¢â‚¬â€ only include columns that exist in the live table.
                $ins_cols = array('`course_id`', '`title`', '`price`');
                $ins_vals = array((int) $saved_id, "'" . $this->db->escape_str($vtitle) . "'", (float) $vprice);

                if (isset($cv_cols['discount'])) {
                    $ins_cols[] = '`discount`';
                    $ins_vals[] = (float) $vdiscount;
                }
                if (isset($cv_cols['enroll_batch_ids'])) {
                    $ins_cols[] = '`enroll_batch_ids`';
                    $ins_vals[] = "'" . $this->db->escape_str(json_encode($v_clean)) . "'";
                }

                $sql = "INSERT INTO `course_variants` (" . implode(', ', $ins_cols) . ") VALUES (" . implode(', ', $ins_vals) . ")";

                if (!$this->db->query($sql)) {
                    $dberr = $this->db->error();
                    $variant_errors[] = $vtitle . ': ' . ($dberr['message'] ?: 'unknown SQL error');
                }
            }

            if (!empty($variant_errors)) {
                $this->db->db_debug = TRUE;
                echo json_encode(array(
                    'status' => '0',
                    'msg'    => 'Course saved but variant error: ' . implode('; ', $variant_errors),
                    'id'     => (int) $saved_id,
                    'slug'   => $slug,
                ));
                return;
            }
        }

        // Synchronize the ordered gallery after the core course is safely saved.
        $media_changed = false;
        if ($saved_id > 0 && $this->db->table_exists('course_media')) {
            $keep_raw = $this->input->post('media_keep_ids_json', FALSE);
            $manage_existing_media = ($keep_raw !== null);
            $keep_decoded = json_decode((string) $keep_raw, true);
            $keep_ids = array();
            if (is_array($keep_decoded)) {
                foreach ($keep_decoded as $mid) {
                    $mid = (int) $mid;
                    if ($mid > 0) $keep_ids[] = $mid;
                }
            }
            $keep_ids = array_values(array_unique($keep_ids));

            $gallery_upload = $this->_upload_course_gallery_images('gallery_images');
            if (isset($gallery_upload['error'])) {
                $this->db->db_debug = TRUE;
                echo json_encode(array('status' => '0', 'msg' => 'Course saved, but gallery upload failed: ' . $gallery_upload['error'], 'id' => (int) $saved_id));
                return;
            }
            $new_gallery_images = isset($gallery_upload['files']) ? $gallery_upload['files'] : array();

            $existing_rows = $this->db_model->select_data('*', 'course_media', array('course_id' => (int) $saved_id), '', array('sort_order', 'asc'));
            $existing_by_id = array();
            foreach ((array) $existing_rows as $mrow) $existing_by_id[(int) $mrow['id']] = $mrow;

            $files_to_delete = array();
            $now_media = date('Y-m-d H:i:s');
            $sort_order = 0;
            $this->db->trans_start();

            if ($manage_existing_media) {
                foreach ($existing_by_id as $mid => $mrow) {
                    if (!in_array($mid, $keep_ids, true)) {
                        $this->db->delete('course_media', array('id' => $mid, 'course_id' => (int) $saved_id));
                        if ((string) $mrow['media_type'] === 'image' && !empty($mrow['file_name'])) $files_to_delete[] = (string) $mrow['file_name'];
                        $media_changed = true;
                    }
                }
                foreach ($keep_ids as $mid) {
                    if (!isset($existing_by_id[$mid])) continue;
                    $this->db->update('course_media', array('sort_order' => $sort_order++, 'updated_at' => $now_media), array('id' => $mid, 'course_id' => (int) $saved_id));
                }
            } else {
                $sort_order = count($existing_by_id);
            }

            foreach ($new_gallery_images as $file_name) {
                $this->db->insert('course_media', array(
                    'course_id' => (int) $saved_id,
                    'media_type' => 'image',
                    'file_name' => basename((string) $file_name),
                    'video_url' => null,
                    'sort_order' => $sort_order++,
                    'created_at' => $now_media,
                    'updated_at' => $now_media,
                ));
                $media_changed = true;
            }

            $known_videos = array();
            foreach ((array) $existing_rows as $mrow) {
                if ((string) $mrow['media_type'] === 'youtube' && !empty($mrow['video_url']) && (!$manage_existing_media || in_array((int) $mrow['id'], $keep_ids, true))) {
                    $known_videos[(string) $mrow['video_url']] = true;
                }
            }
            if ($promo_video_url !== '') $known_videos[$promo_video_url] = true;
            foreach ($new_gallery_video_urls as $video_url) {
                if (isset($known_videos[$video_url])) continue;
                $this->db->insert('course_media', array(
                    'course_id' => (int) $saved_id,
                    'media_type' => 'youtube',
                    'file_name' => null,
                    'video_url' => $video_url,
                    'sort_order' => $sort_order++,
                    'created_at' => $now_media,
                    'updated_at' => $now_media,
                ));
                $known_videos[$video_url] = true;
                $media_changed = true;
            }

            $this->db->trans_complete();
            if (!$this->db->trans_status()) {
                foreach ($new_gallery_images as $file_name) $this->_delete_course_product_image($file_name);
                $this->db->db_debug = TRUE;
                echo json_encode(array('status' => '0', 'msg' => 'Course saved, but its media gallery could not be updated.', 'id' => (int) $saved_id));
                return;
            }
            // Physical deletion happens only after the DB transaction commits.
            foreach ($files_to_delete as $file_name) $this->_delete_course_product_image($file_name);
        }

        $this->db->db_debug = TRUE;
        echo json_encode(array('status' => '1', 'msg' => $msg, 'id' => (int) $saved_id, 'slug' => $slug, 'media_changed' => $media_changed ? 1 : 0));
    }


    /**
     * GET helper for the admin storefront preview link.
     * URL: ajaxcall/course_storefront_url?id=N
     */
    function course_storefront_url()
    {
        if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
            echo $this->lang->line('ltr_not_allowed_msg');
            return;
        }
        $this->load->helper('storefront_v2');
        storefront_v2_ensure_schema($this);
        $id = (int) $this->input->get('id');
        $row = $this->db_model->select_data('id,slug', 'courses', array('id' => $id), 1);
        $this->load->helper('storefront');
        $base = (string) storefront_resolved_public_url($this, rtrim(base_url(), '/'));
        $slug = !empty($row) ? (string) $row[0]['slug'] : (string) $id;
        echo json_encode(array('status' => '1', 'url' => rtrim($base, '/') . '/courses/' . $slug), JSON_UNESCAPED_SLASHES);
    }

    /********   Course Manage End   ********/

    /********   Batch Manage Start   ********/

    // MOVED -> BatchAjax::batch_table() -- see BatchAjax.php
    function batch_table(){ /* stub - handled by BatchAjax via routes.php */ }
    
    // MOVED -> BatchAjax::addbatch() -- see BatchAjax.php
    function addbatch(){ /* stub - handled by BatchAjax via routes.php */ }

    // MOVED -> BatchAjax::batchdetails_table($uid) -- see BatchAjax.php
    function batchdetails_table($uid){ /* stub - handled by BatchAjax via routes.php */ }

    // MOVED -> SubjectAjax::change_chapter_staus() -- see SubjectAjax.php
    function change_chapter_staus(){ /* stub - handled by SubjectAjax via routes.php */ }

    function get_progress(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('teacher_id'))){

                if(!empty($this->input->post('batch')) && !empty($this->input->post('subject'))){
                    $cond = array('batch_id'=>$this->input->post('batch'),'subject_id'=>$this->input->post('subject'),'teacher_id'=>$this->input->post('teacher_id'));
                }else if(!empty($this->input->post('batch'))){
                    $cond = array('batch_id'=>$this->input->post('batch'),'teacher_id'=>$this->input->post('teacher_id'));
                }else if(!empty($this->input->post('subject'))){
                    $cond = array('subject_id'=>$this->input->post('subject'),'teacher_id'=>$this->input->post('teacher_id'));
                }else{
                    $cond = array('teacher_id'=>$this->input->post('teacher_id'));
                }
               
                $chapter_data = $this->db_model->select_data('chapter,chapter_status','batch_subjects use index (id)',$cond);
               
                if(!empty($chapter_data)){
                    $pendingCount = 0;
                    $completeCount = 0;
                    $totalCount = 0;
                    foreach($chapter_data as $chapter){
                        $total = count(json_decode($chapter['chapter'],true));
                        if(!empty($chapter['chapter_status'])){
                            $complete = count(json_decode($chapter['chapter_status'],true));
                        }else{
                            $complete = 0;
                        }
                        
                        if($complete < $total){
                            $pending = ($total - $complete);
                        }else{
                            $pending = 0;
                        }
                        $pendingCount += $pending;
                        $completeCount += $complete;
                        $totalCount += $total;
                    }

                    $completeChapter = ($completeCount/$totalCount)*100;
                    $pendingChapter = ($pendingCount/$totalCount)*100;
                    $resp = array('status'=>1,'complete'=>$completeChapter,'pending'=>$pendingChapter);
                   
                }else{
                    $resp = array('status'=>0,'msg'=> $this->lang->line('ltr_no_data_msg'),'complete'=>0,'pending'=>100);
                }
                
            }else{
                $resp = array('status'=>0,'msg'=>$this->lang->line('ltr_something_msg'));
            }
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        } 
    }

    /********   Batch Manage End   ********/

     /********   Student Manage Start   ********/
    function student_table() {
        $this->load->model('Admin_students_model');
        $this->Admin_students_model->student_table();
    }
//       function student_table(){
//             if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
//                 $post = $this->input->post(NULL,TRUE);
//                 $get = $this->input->get(NULL,TRUE);
//                 if(isset($post['length']) && $post['length']>0){
//                     if(isset($post['start']) && !empty($post['start'])){
//                         $limit = array($post['length'],$post['start']);
//                         $count = $post['start']+1;
//                     }else{ 
//                         $limit = array($post['length'],0);
//                         $count = 1;
//                     }
//                 }else{
//                     $limit = '';
//                     $count = 1;
//                 }
            
//                 if($post['search']['value'] != ''){
//                     $like = array('students.name',$post['search']['value']);
//                      $like1 = $post['search']['value'];
//                     $or_like = '';
//                 }else{
//                     $like = ''; 
//                     $like1 = '';
//                     $or_like = ''; 
//                 }
//                 if($this->session->userdata('role')==1){
//                     $uid = $this->session->userdata('uid');
//                     // $cond='';
//                     // $cond = array('students.admin_id'=>$this->session->userdata('uid'));
//                     // $cond['students.admin_id'] = $this->session->userdata('uid');
//                     //   $cond1 = "`students`";
//                       $cond1 = "`sudent_batchs`";
//                       $cond2 = "`admin_id`";
//                       $cond3 = $uid;
//                   $cond = ($cond1.'.'.$cond2.'='.$cond3); 
//                 }else{
//                     $batch_ids = $this->session->userdata('batch_id');
//                     $admin_id = $this->session->userdata('admin_id');
//             		if(!empty($batch_ids)){
//                 		$cond1 = "`students`";
//                         $cond2 = "`admin_id`";
//                         $cond3 = "`sudent_batchs`";
//                         $cond4 = "`batch_id`";
//                         $cond5 = "`status`";
    
//                         $cond = ($cond3.'.'.$cond4.' in ('.$batch_ids.') AND '.$cond1.'.'.$cond5.'= 1'); 
//             // 		$cond = "students.admin_id = $admin_id AND sudent_batchs.batch_id in ($batch_ids) AND students.status = 1";
//             		}else{
//             			$cond = '';
//             		}
//                 }
                
//                 if(isset($get['user_status']) || isset($get['lgStatus']) || isset($get['user_batch'])){
//                     if($get['user_status']!='' && $get['lgStatus']!='' && $get['user_batch']!=''){
//                         if($this->session->userdata('role')==1){
//                             // $cond['status'] = $get['user_status'];   
//                             // $cond['login_status'] = $get['lgStatus'];   
//                             // $cond_in['batch_id'] = $get['user_batch'];
//                             $cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             $cond3 = "`sudent_batchs`";
//                             $cond4 = "explode(',',`batch_id`)";
//                             $cond5 = "`status`";
//                             $cond6 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['user_status'];
//                             $cond .= ' AND '.$cond1.'.'.$cond6.'='.$get['lgStatus'];
//                             $cond_in = ' AND '.$cond3.'.'.$cond4.'='.$get['user_batch'];
    
                            
//                             // $cond .= ' AND students.status='.$get['user_status'];
//                             // $cond .= ' AND students.login_status='.$get['lgStatus'];
//                             // $cond_in = ' AND sudent_batchs.batch_id='.$get['user_batch'];
//                         }else{
//                             $cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             $cond3 = "`sudent_batchs`";
//                             $cond4 = "`batch_id`";
//                             $cond5 = "`status`";
//                             $cond6 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['user_status'];
//                             $cond .= ' AND '.$cond1.'.'.$cond6.'='.$get['lgStatus'];
//                             $cond .= ' AND '.$cond3.'.'.$cond4.'='.$get['user_batch'];
                            
                            
//                             // $cond .= ' AND students.status='.$get['user_status'];
//                             // $cond .= ' AND students.login_status='.$get['lgStatus'];
//                             // $cond .= ' AND sudent_batchs.batch_id='.$get['user_batch'];
//                         }
                          
//                     }else if($get['user_status']!='' && $get['lgStatus']!=''){
//                         if($this->session->userdata('role')==1){
//                             // $cond['status'] = $get['user_status'];   
//                             // $cond['login_status'] = $get['lgStatus'];
//                             $cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             $cond3 = "`sudent_batchs`";
//                             $cond5 = "`status`";
//                             $cond6 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['user_status'];
//                             $cond .= ' AND '.$cond1.'.'.$cond6.'='.$get['lgStatus'];
    
//                             //  $cond .= ' AND students.status='.$get['user_status'];
//                             // $cond .= ' AND students.login_status='.$get['lgStatus'];
//                         }else{
//                             $cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             $cond3 = "`sudent_batchs`";
//                             $cond5 = "`status`";
//                             $cond6 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['user_status'];
//                             $cond .= ' AND '.$cond1.'.'.$cond6.'='.$get['lgStatus'];
    
//                             // $cond .= ' AND students.status='.$get['user_status'];
//                             // $cond .= ' AND students.login_status='.$get['lgStatus'];
//                         }
//                     }else if($get['user_status']!='' && $get['user_batch']!=''){
//                         if($this->session->userdata('role')==1){
//                             // $cond['students.status'] = $get['user_status'];   
//                             // $cond_in['sudent_batchs.batch_id'] = $get['user_batch'];
                            
//                             $cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             $cond3 = "`sudent_batchs`";
//                             $cond4 = "`batch_id`";
//                             $cond5 = "`status`";
//                             $cond6 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['user_status'];
//                             $cond .= ' AND '.$cond1.'.'.$cond4.'='.$get['user_batch'];
    
//                             // $cond .= ' AND students.status='.$get['user_status'];
//                             // $cond .= ' AND sudent_batchs.batch_id='.$get['user_batch'];
//                         }else{
//                             $cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             $cond3 = "`sudent_batchs`";
//                             $cond4 = "`batch_id`";
//                             $cond5 = "`status`";
//                             $cond6 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['user_status'];
//                             $cond .= ' AND '.$cond1.'.'.$cond4.'='.$get['user_batch'];
                            
//                             // $cond .= ' AND students.status='.$get['user_status'];
//                             // $cond .= ' AND sudent_batchs.batch_id='.$get['user_batch'];
//                         }
//                     }else if($get['lgStatus']!='' && $get['user_batch']!=''){
//                         if($this->session->userdata('role')==1){
//                             // $cond['login_status'] = $get['lgStatus'];  
//                             // $cond_in['batch_id'] = $get['user_batch'];
                            
//                             $cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             $cond3 = "`sudent_batchs`";
//                             $cond4 = "`batch_id`";
//                             $cond5 = "`status`";
//                             $cond6 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond6.'='.$get['lgStatus'];
//                             $cond .= ' AND '.$cond1.'.'.$cond4.'='.$get['user_batch'];
                            
//                             // $cond .= ' AND students.login_status='.$get['lgStatus'];
//                             // $cond_in .= ' AND sudent_batchs.batch_id='.$get['user_batch'];
//                         }else{
                            
//                             $cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             $cond3 = "`sudent_batchs`";
//                             $cond4 = "`batch_id`";
//                             $cond5 = "`status`";
//                             $cond6 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond6.'='.$get['lgStatus'];
//                             $cond .= ' AND '.$cond1.'.'.$cond4.'='.$get['user_batch'];
                            
                            
//                             // $cond .= ' AND students.login_status='.$get['lgStatus'];
//                             // $cond .= ' AND sudent_batchs.batch_id='.$get['user_batch'];
//                         }
//                     }else if($get['user_status']!='' ){
//                         if($this->session->userdata('role')==1){
//                             // $cond['students.status'] = $get['user_status'];
                            
//                             $cond1 = "`students`";
//                             $cond5 = "`status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['user_status'];
                            
//                             // $cond .= ' AND students.status='.$get['user_status'];
    
//                         }else{
//                             $cond1 = "`students`";
//                             $cond5 = "`status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['user_status'];
                            
//                             // $cond .= ' AND students.status='.$get['user_status'];
                             
//                         }
//                     }else if($get['lgStatus']!=''){
//                         if($this->session->userdata('role')==1){
//                             // $cond['login_status'] = $get['lgStatus'];
//                             $cond1 = "`students`";
//                             $cond5 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['lgStatus'];
//                             // $cond .= ' AND students.login_status='.$get['lgStatus'];
    
//                         }else{
//                             $cond1 = "`students`";
//                             $cond5 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['lgStatus'];
//                             // $cond .= ' AND students.login_status='.$get['lgStatus'];
//                         }
//                     }else if($get['user_batch']!=''){
                        
//                         if(!empty($batch_ids)){
//                     		$cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             // $cond3 = "`sudent_batchs`";
//                             $cond4 = "`batch_id`";
//                             $cond5 = "`status`";
        
//                             $cond = ($cond4.' in ('.$batch_ids.') AND '.$cond1.'.'.$cond5.'= 1'); 
//                 		}else{
//                 			$cond = '';
//                 		}
                		
                		
//                         if($this->session->userdata('role')==1){
//                             // $cond_in['batch_id'] = $get['user_batch'];
                            
//                             $cond3 = "`sudent_batchs`";
//                             $cond4 = "`batch_id`";
                            
                            
//                             // $cond .= ' AND '.($cond3.'.'.$cond4.' in ('.$get['user_batch'].')'); 
//                             $cond .= ' AND '.$cond3.'.'.$cond4.'='.$get['user_batch'];
                            
//                             // $cond .= ' AND sudent_batchs.batch_id='.$get['user_batch'];
     
//                         }else{
//                               $cond3 = "`sudent_batchs`";
//                             $cond4 = "`batch_id`";
    
//                             $cond .= ' AND '.$cond3.'.'.$cond4.'='.$get['user_batch'];
//                             // $cond .= ' AND sudent_batchs.batch_id='.$get['user_batch'];
//                         }
//                     }
//                 }
                
//                 if(!empty($cond_in['batch_id'])){
//                     $where_in=array('sudent_batchs.batch_id',$cond_in['batch_id']);
//                 }else{
//                     $where_in="";
//                 }

// print_r($cond_in);
// die;
//                 $student_dat = $this->db_model->select_data('sudent_batchs.*,students.id as s_id,students.status,students.admission_date,students.name,students.email,students.contact_no,students.enrollment_id','sudent_batchs',$cond,$limit,array('students.id','asc'),$like,array('students','students.id=sudent_batchs.student_id','left'),'sudent_batchs.id',$or_like,$where_in);
//             //   echo $this->db->last_query();die;
//                 $new = [];
//                 foreach($student_dat as $row) {
//                     $title = $row['s_id'];
//                     if(!array_key_exists($title, $new)) {
//                         $new[$title] = $row;
//                     }
                    
//                 }
//                 // $student_data = $this->db_model->select_data('students.*','students use index (id)',$cond,$limit,array('students.id','desc'),$like,array('sudent_batchs','sudent_batchs.student_id=students.id','left'),'students.id',$or_like,$where_in);
//                 // print_r($student_data);
//                 // echo $this->db->last_query();
    
//                 if(($this->session->userdata('role')==3) && empty($this->session->userdata('batch_id'))){
//                     $student_data = "";
//                 }
//                 if(!empty($student_dat)){
//                     $role = $this->session->userdata('role');
//                     if($role == '1'){  
//                         $profile = 'admin';
//                     }else if($role == '3'){
//                         $profile = 'teacher';
//                     }
//                     $batch_array = $this->db_model->select_data('id,batch_name','batches use index (id)',array('id'=>$student_data[0]['batch_id']));
      
//                     foreach($new as $student){
                       
//                         if (!empty($student['image'])){ 
//                             $image = '<img src="'.base_url().'uploads/students/'.$student['image'].'" title="'.$student['name'].'" class="view_large_image"></a>';
//                         }else{
//                             $image = '<img src="'.base_url().'assets/images/student_img.png" title="'.$student['name'].'" class="view_large_image"></a>';
//                         }
        
//                         foreach($new as $studentData){
//                         $join = array('batches',"batches.id = sudent_batchs.batch_id");
//                           $student_batch = $this->db_model->select_data('sudent_batchs.student_id,sudent_batchs.batch_id,batches.batch_name','sudent_batchs',array('student_id'=>$student['s_id']),'','','',$join,'batches.id');
//                         // print_r($student_batch);
//                         }
    
//                           $batch_name="";
                         
//                           foreach($student_batch as $batch){
//                             $batch_name .= $batch['batch_name'].', ';
                        
//                           }
//                          if(!empty($student_batch)){
//                             $batchData = rtrim($batch_name,", ");
//                           }else{
//                               $batch_name = "<h6>No Batch Purchased</h6>";
//                              $batchData = $batch_name;
//                           }  
//                         if($student['status'] == 1){
//                             $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$student['s_id'].'" data-table ="students" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
//                         }else{
//                             $statusDrop = '<div class="admin_tbl_status_wrap">
//                         <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$student['s_id'].'" data-table ="students" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
//                         }
                        
//                         if($student['payment_status']==1){
//     						  $payment_status=$this->lang->line('ltr_paid'); 
//     					   }else{
//     						  $payment_status=$this->lang->line('ltr_unpaid'); 
//     					   }
//                         if($role == '1'){
                           						
                           
//                                 $action = '<div class="actions_wrap_dot">
//                             <span class="tbl_action_drop" >
//                                 <svg xmlns="https://www.w3.org/2000/svg" width="15px" height="4px">
//                 				<path fill-rule="evenodd" fill="rgb(77 74 129)" d="M13.031,4.000 C11.944,4.000 11.062,3.104 11.062,2.000 C11.062,0.895 11.944,-0.000 13.031,-0.000 C14.119,-0.000 15.000,0.895 15.000,2.000 C15.000,3.104 14.119,4.000 13.031,4.000 ZM7.500,4.000 C6.413,4.000 5.531,3.104 5.531,2.000 C5.531,0.895 6.413,-0.000 7.500,-0.000 C8.587,-0.000 9.469,0.895 9.469,2.000 C9.469,3.104 8.587,4.000 7.500,4.000 ZM1.969,4.000 C0.881,4.000 -0.000,3.104 -0.000,2.000 C-0.000,0.895 0.881,-0.000 1.969,-0.000 C3.056,-0.000 3.937,0.895 3.937,2.000 C3.937,3.104 3.056,4.000 1.969,4.000 Z"></path>
//                 				</svg>
//                 				<ul class="tbl_action_ul">
//                 				    <li>
//                 				        <a href="'.base_url('admin/student-attendance/').$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-check-circled"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_attendance').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                                     <a href="'.base_url('admin/student-manage-certificate/').$student['s_id'].'">
//                                         <span class="action_drop_icon">
//                                             <i class="icofont-badge"></i>
//                                         </span>
//                                         '.$this->lang->line('ltr_manage_certificate').'
//                                     </a>
//                                 </li>
//                 				    <li>
//                 				        <a href="'.base_url('admin/student-attendance-extra-class/').$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-tasks-alt"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_extra_class_attendance').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a href="'.base_url('admin/student-progress/').$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-paper"></i>
//                 				            </span>
//                 				             '.$this->lang->line('ltr_progress').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a href="'.base_url('admin/student-academic-record/').$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-bars"></i>
//                 				            </span>'.$this->lang->line('ltr_academic_record').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a href="'.base_url().$profile.'/student-notice/'.$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="fas fa-bell"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_notice').'
//                 				        </a>
//                 				    </li>
// 									<li>
//                 				        <a href="'.base_url().$profile.'/doubts-ask/'.$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-speech-comments"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_doubts_ask').' 
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a href="'.base_url().$profile.'/add-student/'.$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="fa fa-edit"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_edit').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a href="javascript:void(0);" class="deleteData" title="Delete" data-id="'.$student['s_id'].'" data-table="students">
//                 				            <span class="action_drop_icon">
//                 				                <i class="fa fa-trash"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_delete').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a href="javascript:void(0);" class="changePassModal" data-id="'.$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-gear"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_change_password').'
//                 				        </a>
//                 				    </li>'.
                		 
// 								/*	<li>
//                 				        <a href="javascript:void(0);" class="paymentStatus" data-id="'.$student['id'].'">
//                 				            <span class="action_drop_icon">
//                 				              <i class="icofont-mail"></i>
//                 				            </span>
//                 				            '.$payment_status.'
//                 				        </a>
//                 				    </li>*/
                		  
//                 				'</ul>
//                             </span>
//                          </div>';
//     						 $user_name =$this->readMoreWord($student['name'], 'Student Name',15);
    						
//                             $dataarray[] = array(
//                                     '<input type="checkbox" class="checkOneRow" value="'.$student['s_id'].'">',
//                                     $count,
//                                     $image.$user_name,
//                                     '<p class="email">'.$student['email'].'</p>',
//                                     $student['contact_no'],
//                                     $student['enrollment_id'],
//                                     $batchData,
//                                     date('d-m-Y',strtotime($student['admission_date'])),
//                                     $statusDrop,
//                                     $action
//                             ); 
//                         }else if($role == '3'){
//                             $action = '<div class="actions_wrap_dot">
//                             <span class="tbl_action_drop" >
//                                 <svg xmlns="https://www.w3.org/2000/svg" width="15px" height="4px">
//                 				<path fill-rule="evenodd" fill="rgb(77 74 129)" d="M13.031,4.000 C11.944,4.000 11.062,3.104 11.062,2.000 C11.062,0.895 11.944,-0.000 13.031,-0.000 C14.119,-0.000 15.000,0.895 15.000,2.000 C15.000,3.104 14.119,4.000 13.031,4.000 ZM7.500,4.000 C6.413,4.000 5.531,3.104 5.531,2.000 C5.531,0.895 6.413,-0.000 7.500,-0.000 C8.587,-0.000 9.469,0.895 9.469,2.000 C9.469,3.104 8.587,4.000 7.500,4.000 ZM1.969,4.000 C0.881,4.000 -0.000,3.104 -0.000,2.000 C-0.000,0.895 0.881,-0.000 1.969,-0.000 C3.056,-0.000 3.937,0.895 3.937,2.000 C3.937,3.104 3.056,4.000 1.969,4.000 Z"></path>
//                 				</svg>
//                 				<ul class="tbl_action_ul">
//                 				    <li>
//                 				        <a data-toggle="tooltip" data-placement="top" title="Attendance" href="'.base_url('teacher/student-attendance/').$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-check-circled"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_attendance').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a data-toggle="tooltip" data-placement="top" title="Extra Class Attendance" href="'.base_url('teacher/student-attendance-extra-class/').$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-tasks-alt"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_extra_class_attendance').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a href="'.base_url('teacher/student-progress/').$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-paper"></i>
//                 				            </span>
//                 				             '.$this->lang->line('ltr_progress').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				         <a  href="'.base_url('teacher/student-academic-record/').$student['s_id'].'">
//                 				                <i class="icofont-bars"></i>
//                 				            </span>'.$this->lang->line('ltr_academic_record').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				         <a href="'.base_url().$profile.'/student-notice/'.$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="fas fa-bell"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_notice').'
//                 				        </a>
//                 				    </li>
// 									<li>
//                 				        <a href="'.base_url().$profile.'/doubts-ask/'.$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-speech-comments"></i>
//                 				            </span>
//                 				           '.$this->lang->line('ltr_doubts_ask').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a href="javascript:void(0);" class="changePassModal" data-id="'.$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-gear"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_change_password').'
//                 				        </a>
//                 				    </li>
//                 				</ul>
//                             </span>
//                          </div>';
//     						 $user_name =$this->readMoreWord($student['name'], 'Student Name',15);
                           
//                             $dataarray[] = array(
//                                 '<input type="checkbox" class="checkOneRow" value="'.$student['s_id'].'">',
//                                     $count,
//                                     $image.$user_name,
//                                     '<p class="email">'.$student['email'].'</p>',
//                                     $student['contact_no'],
//                                     $student['enrollment_id'],
//                                     $batchData,
//                                     date('d-m-Y',strtotime($student['admission_date'])),
//                                     $action
//                             ); 
//                         }
                        
//                         $count++;
//                     }
                    
//                   $table = 'sudent_batchs';
//                 //   $recordsTotal = $this->db_model->countAll('students use index (id)',array('admin_id'=>$_SESSION['uid']),'','',$like,'','',$or_like,$where_in);
//                     $recordsTotal = $this->db_model->custom_slect_query("COUNT(id) AS `numrows`
//                     FROM (SELECT `sudent_batchs`.`id` FROM $table LEFT JOIN `students` ON `students`.`id`=`sudent_batchs`.`student_id` WHERE $cond $where_in GROUP BY `students`.`id`) sada")[0]['numrows'];
                    
//                     $output = array(
//                         "draw" => $post['draw'],
//                         "recordsTotal" => $recordsTotal,
//                         "recordsFiltered" => $recordsTotal,
//                         "data" => $dataarray,
//                     );
//                 }else{
//                     $output = array(
//                         "draw" => $post['draw'],
//                         "recordsTotal" => 0,
//                         "recordsFiltered" => 0,
//                         "data" => array(),
//                     );
//                 }
//                 echo json_encode($output,JSON_UNESCAPED_SLASHES);
//             }else{
//                 echo $this->lang->line('ltr_not_allowed_msg');
//             } 
//         }
//   function student_table(){
//             if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
//                 $post = $this->input->post(NULL,TRUE);
//                 $get = $this->input->get(NULL,TRUE);
//                 if(isset($post['length']) && $post['length']>0){
//                     if(isset($post['start']) && !empty($post['start'])){
//                         $limit = array($post['length'],$post['start']);
//                         $count = $post['start']+1;
//                     }else{ 
//                         $limit = array($post['length'],0);
//                         $count = 1;
//                     }
//                 }else{
//                     $limit = '';
//                     $count = 1;
//                 }
            
//                 if($post['search']['value'] != ''){
//                     $like = array('students.name',$post['search']['value']);
//                      $like1 = $post['search']['value'];
//                     $or_like = '';
//                 }else{
//                     $like = ''; 
//                     $like1 = '';
//                     $or_like = ''; 
//                 }
//                 if($this->session->userdata('role')==1){
//                     $uid = $this->session->userdata('uid');
//                     // $cond='';
//                     // $cond = array('students.admin_id'=>$this->session->userdata('uid'));
//                     // $cond['students.admin_id'] = $this->session->userdata('uid');
//                     //   $cond1 = "`students`";
//                       $cond1 = "`sudent_batchs`";
//                       $cond2 = "`admin_id`";
//                       $cond3 = $uid;
//                   $cond = ($cond1.'.'.$cond2.'='.$cond3); 
//                 }else{
//                     $batch_ids = $this->session->userdata('batch_id');
//                     $admin_id = $this->session->userdata('admin_id');
//             		if(!empty($batch_ids)){
//                 		$cond1 = "`students`";
//                         $cond2 = "`admin_id`";
//                         $cond3 = "`sudent_batchs`";
//                         $cond4 = "`batch_id`";
//                         $cond5 = "`status`";
    
//                         $cond = ($cond3.'.'.$cond4.' in ('.$batch_ids.') AND '.$cond1.'.'.$cond5.'= 1'); 
//             // 		$cond = "students.admin_id = $admin_id AND sudent_batchs.batch_id in ($batch_ids) AND students.status = 1";
//             		}else{
//             			$cond = '';
//             		}
//                 }
                
//                 if(isset($get['user_status']) || isset($get['lgStatus']) || isset($get['user_batch'])){
//                     if($get['user_status']!='' && $get['lgStatus']!='' && $get['user_batch']!=''){
//                         if($this->session->userdata('role')==1){
//                             // $cond['status'] = $get['user_status'];   
//                             // $cond['login_status'] = $get['lgStatus'];   
//                             // $cond_in['batch_id'] = $get['user_batch'];
//                             $cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             $cond3 = "`sudent_batchs`";
//                             $cond4 = "`batch_id`";
//                             $cond5 = "`status`";
//                             $cond6 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['user_status'];
//                             $cond .= ' AND '.$cond1.'.'.$cond6.'='.$get['lgStatus'];
//                             $cond_in = ' AND '.$cond3.'.'.$cond4.'='.$get['user_batch'];
    
                            
//                             // $cond .= ' AND students.status='.$get['user_status'];
//                             // $cond .= ' AND students.login_status='.$get['lgStatus'];
//                             // $cond_in = ' AND sudent_batchs.batch_id='.$get['user_batch'];
//                         }else{
//                             $cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             $cond3 = "`sudent_batchs`";
//                             $cond4 = "`batch_id`";
//                             $cond5 = "`status`";
//                             $cond6 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['user_status'];
//                             $cond .= ' AND '.$cond1.'.'.$cond6.'='.$get['lgStatus'];
//                             $cond .= ' AND '.$cond3.'.'.$cond4.'='.$get['user_batch'];
                            
                            
//                             // $cond .= ' AND students.status='.$get['user_status'];
//                             // $cond .= ' AND students.login_status='.$get['lgStatus'];
//                             // $cond .= ' AND sudent_batchs.batch_id='.$get['user_batch'];
//                         }
                          
//                     }else if($get['user_status']!='' && $get['lgStatus']!=''){
//                         if($this->session->userdata('role')==1){
//                             // $cond['status'] = $get['user_status'];   
//                             // $cond['login_status'] = $get['lgStatus'];
//                             $cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             $cond3 = "`sudent_batchs`";
//                             $cond5 = "`status`";
//                             $cond6 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['user_status'];
//                             $cond .= ' AND '.$cond1.'.'.$cond6.'='.$get['lgStatus'];
    
//                             //  $cond .= ' AND students.status='.$get['user_status'];
//                             // $cond .= ' AND students.login_status='.$get['lgStatus'];
//                         }else{
//                             $cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             $cond3 = "`sudent_batchs`";
//                             $cond5 = "`status`";
//                             $cond6 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['user_status'];
//                             $cond .= ' AND '.$cond1.'.'.$cond6.'='.$get['lgStatus'];
    
//                             // $cond .= ' AND students.status='.$get['user_status'];
//                             // $cond .= ' AND students.login_status='.$get['lgStatus'];
//                         }
//                     }else if($get['user_status']!='' && $get['user_batch']!=''){
//                         if($this->session->userdata('role')==1){
//                             // $cond['students.status'] = $get['user_status'];   
//                             // $cond_in['sudent_batchs.batch_id'] = $get['user_batch'];
                            
//                             $cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             $cond3 = "`sudent_batchs`";
//                             $cond4 = "`batch_id`";
//                             $cond5 = "`status`";
//                             $cond6 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['user_status'];
//                             $cond .= ' AND '.$cond1.'.'.$cond4.'='.$get['user_batch'];
    
//                             // $cond .= ' AND students.status='.$get['user_status'];
//                             // $cond .= ' AND sudent_batchs.batch_id='.$get['user_batch'];
//                         }else{
//                             $cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             $cond3 = "`sudent_batchs`";
//                             $cond4 = "`batch_id`";
//                             $cond5 = "`status`";
//                             $cond6 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['user_status'];
//                             $cond .= ' AND '.$cond1.'.'.$cond4.'='.$get['user_batch'];
                            
//                             // $cond .= ' AND students.status='.$get['user_status'];
//                             // $cond .= ' AND sudent_batchs.batch_id='.$get['user_batch'];
//                         }
//                     }else if($get['lgStatus']!='' && $get['user_batch']!=''){
//                         if($this->session->userdata('role')==1){
//                             // $cond['login_status'] = $get['lgStatus'];  
//                             // $cond_in['batch_id'] = $get['user_batch'];
                            
//                             $cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             $cond3 = "`sudent_batchs`";
//                             $cond4 = "`batch_id`";
//                             $cond5 = "`status`";
//                             $cond6 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond6.'='.$get['lgStatus'];
//                             $cond .= ' AND '.$cond1.'.'.$cond4.'='.$get['user_batch'];
                            
//                             // $cond .= ' AND students.login_status='.$get['lgStatus'];
//                             // $cond_in .= ' AND sudent_batchs.batch_id='.$get['user_batch'];
//                         }else{
                            
//                             $cond1 = "`students`";
//                             $cond2 = "`admin_id`";
//                             $cond3 = "`sudent_batchs`";
//                             $cond4 = "`batch_id`";
//                             $cond5 = "`status`";
//                             $cond6 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond6.'='.$get['lgStatus'];
//                             $cond .= ' AND '.$cond1.'.'.$cond4.'='.$get['user_batch'];
                            
                            
//                             // $cond .= ' AND students.login_status='.$get['lgStatus'];
//                             // $cond .= ' AND sudent_batchs.batch_id='.$get['user_batch'];
//                         }
//                     }else if($get['user_status']!='' ){
//                         if($this->session->userdata('role')==1){
//                             // $cond['students.status'] = $get['user_status'];
                            
//                             $cond1 = "`students`";
//                             $cond5 = "`status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['user_status'];
                            
//                             // $cond .= ' AND students.status='.$get['user_status'];
    
//                         }else{
//                             $cond1 = "`students`";
//                             $cond5 = "`status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['user_status'];
                            
//                             // $cond .= ' AND students.status='.$get['user_status'];
                             
//                         }
//                     }else if($get['lgStatus']!=''){
//                         if($this->session->userdata('role')==1){
//                             // $cond['login_status'] = $get['lgStatus'];
//                             $cond1 = "`students`";
//                             $cond5 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['lgStatus'];
//                             // $cond .= ' AND students.login_status='.$get['lgStatus'];
    
//                         }else{
//                             $cond1 = "`students`";
//                             $cond5 = "`login_status`";
    
//                             $cond .= ' AND '.$cond1.'.'.$cond5.'='.$get['lgStatus'];
//                             // $cond .= ' AND students.login_status='.$get['lgStatus'];
//                         }
//                     }else if($get['user_batch']!=''){
//                         if($this->session->userdata('role')==1){
//                             // $cond_in['batch_id'] = $get['user_batch'];
                            
//                             $cond3 = "`sudent_batchs`";
//                             $cond4 = "`batch_id`";
//                             $cond .= ' AND '.$cond3.'.'.$cond4.'='.$get['user_batch'];
//                             // $cond .= ' AND sudent_batchs.batch_id='.$get['user_batch'];
     
//                         }else{
//                               $cond3 = "`sudent_batchs`";
//                               $cond4 = "`batch_id`";
//                               $cond .= ' AND '.$cond3.'.'.$cond4.'='.$get['user_batch'];
//                             // $cond .= ' AND sudent_batchs.batch_id='.$get['user_batch'];
//                         }
//                     }
//                 }
                
//                 if(!empty($cond_in['batch_id'])){
//                     $where_in=array('sudent_batchs.batch_id',$cond_in['batch_id']); 
//                 }else{
//                     $where_in="";
//                 }


//                 $student_dat = $this->db_model->select_data('sudent_batchs.*,students.id as s_id,students.status,students.admission_date,students.name,students.email,students.contact_no,students.enrollment_id','sudent_batchs',$cond,$limit,array('students.id','asc'),$like,array('students','students.id=sudent_batchs.student_id','left'),'sudent_batchs.id',$or_like,$where_in);
//             //   echo $this->db->last_query();die;
//                 $new = [];
//                 foreach($student_dat as $row) {
//                     $title = $row['s_id'];
//                     if(!array_key_exists($title, $new)) {
//                         $new[$title] = $row;
//                     }
                    
//                 }
//                 // $student_data = $this->db_model->select_data('students.*','students use index (id)',$cond,$limit,array('students.id','desc'),$like,array('sudent_batchs','sudent_batchs.student_id=students.id','left'),'students.id',$or_like,$where_in);
//                 // print_r($student_data);
//                 // echo $this->db->last_query();
    
//                 if(($this->session->userdata('role')==3) && empty($this->session->userdata('batch_id'))){
//                     $student_data = "";
//                 }
//                 if(!empty($student_dat)){
//                     $role = $this->session->userdata('role');
//                     if($role == '1'){  
//                         $profile = 'admin';
//                     }else if($role == '3'){
//                         $profile = 'teacher';
//                     }
//                     $batch_array = $this->db_model->select_data('id,batch_name','batches use index (id)',array('id'=>$student_data[0]['batch_id']));
      
//                     foreach($new as $student){
                       
//                         if (!empty($student['image'])){ 
//                             $image = '<img src="'.base_url().'uploads/students/'.$student['image'].'" title="'.$student['name'].'" class="view_large_image"></a>';
//                         }else{
//                             $image = '<img src="'.base_url().'assets/images/student_img.png" title="'.$student['name'].'" class="view_large_image"></a>';
//                         }
        
//                         foreach($new as $studentData){
//                         $join = array('batches',"batches.id = sudent_batchs.batch_id");
//                           $student_batch = $this->db_model->select_data('sudent_batchs.student_id,sudent_batchs.batch_id,batches.batch_name','sudent_batchs',array('student_id'=>$student['s_id']),'','','',$join,'batches.id');
//                         // print_r($student_batch);
//                         }
    
//                           $batch_name="";
                         
//                           foreach($student_batch as $batch){
//                             $batch_name .= $batch['batch_name'].', ';
                        
//                           }
//                          if(!empty($student_batch)){
//                             $batchData = rtrim($batch_name,", ");
//                           }else{
//                               $batch_name = "<h6>No Batch Purchased</h6>";
//                              $batchData = $batch_name;
//                           }  
//                         if($student['status'] == 1){
//                             $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$student['s_id'].'" data-table ="students" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
//                         }else{
//                             $statusDrop = '<div class="admin_tbl_status_wrap">
//                         <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$student['s_id'].'" data-table ="students" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
//                         }
                        
//                         if($student['payment_status']==1){
//     						  $payment_status=$this->lang->line('ltr_paid'); 
//     					   }else{
//     						  $payment_status=$this->lang->line('ltr_unpaid'); 
//     					   }
//                         if($role == '1'){
                           						
                           
//                                 $action = '<div class="actions_wrap_dot">
//                             <span class="tbl_action_drop" >
//                                 <svg xmlns="https://www.w3.org/2000/svg" width="15px" height="4px">
//                 				<path fill-rule="evenodd" fill="rgb(77 74 129)" d="M13.031,4.000 C11.944,4.000 11.062,3.104 11.062,2.000 C11.062,0.895 11.944,-0.000 13.031,-0.000 C14.119,-0.000 15.000,0.895 15.000,2.000 C15.000,3.104 14.119,4.000 13.031,4.000 ZM7.500,4.000 C6.413,4.000 5.531,3.104 5.531,2.000 C5.531,0.895 6.413,-0.000 7.500,-0.000 C8.587,-0.000 9.469,0.895 9.469,2.000 C9.469,3.104 8.587,4.000 7.500,4.000 ZM1.969,4.000 C0.881,4.000 -0.000,3.104 -0.000,2.000 C-0.000,0.895 0.881,-0.000 1.969,-0.000 C3.056,-0.000 3.937,0.895 3.937,2.000 C3.937,3.104 3.056,4.000 1.969,4.000 Z"></path>
//                 				</svg>
//                 				<ul class="tbl_action_ul">
//                 				    <li>
//                 				        <a href="'.base_url('admin/student-attendance/').$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-check-circled"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_attendance').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                                     <a href="'.base_url('admin/student-manage-certificate/').$student['s_id'].'">
//                                         <span class="action_drop_icon">
//                                             <i class="icofont-badge"></i>
//                                         </span>
//                                         '.$this->lang->line('ltr_manage_certificate').'
//                                     </a>
//                                 </li>
//                 				    <li>
//                 				        <a href="'.base_url('admin/student-attendance-extra-class/').$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-tasks-alt"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_extra_class_attendance').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a href="'.base_url('admin/student-progress/').$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-paper"></i>
//                 				            </span>
//                 				             '.$this->lang->line('ltr_progress').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a href="'.base_url('admin/student-academic-record/').$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-bars"></i>
//                 				            </span>'.$this->lang->line('ltr_academic_record').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a href="'.base_url().$profile.'/student-notice/'.$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="fas fa-bell"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_notice').'
//                 				        </a>
//                 				    </li>
// 									<li>
//                 				        <a href="'.base_url().$profile.'/doubts-ask/'.$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-speech-comments"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_doubts_ask').' 
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a href="'.base_url().$profile.'/add-student/'.$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="fa fa-edit"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_edit').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a href="javascript:void(0);" class="deleteData" title="Delete" data-id="'.$student['s_id'].'" data-table="students">
//                 				            <span class="action_drop_icon">
//                 				                <i class="fa fa-trash"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_delete').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a href="javascript:void(0);" class="changePassModal" data-id="'.$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-gear"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_change_password').'
//                 				        </a>
//                 				    </li>'.
                		 
// 								/*	<li>
//                 				        <a href="javascript:void(0);" class="paymentStatus" data-id="'.$student['id'].'">
//                 				            <span class="action_drop_icon">
//                 				              <i class="icofont-mail"></i>
//                 				            </span>
//                 				            '.$payment_status.'
//                 				        </a>
//                 				    </li>*/
                		  
//                 				'</ul>
//                             </span>
//                          </div>';
//     						 $user_name =$this->readMoreWord($student['name'], 'Student Name',15);
    						
//                             $dataarray[] = array(
//                                     '<input type="checkbox" class="checkOneRow" value="'.$student['s_id'].'">',
//                                     $count,
//                                     $image.$user_name,
//                                     '<p class="email">'.$student['email'].'</p>',
//                                     $student['contact_no'],
//                                     $student['enrollment_id'],
//                                     $batchData,
//                                     date('d-m-Y',strtotime($student['admission_date'])),
//                                     $statusDrop,
//                                     $action
//                             ); 
//                         }else if($role == '3'){
//                             $action = '<div class="actions_wrap_dot">
//                             <span class="tbl_action_drop" >
//                                 <svg xmlns="https://www.w3.org/2000/svg" width="15px" height="4px">
//                 				<path fill-rule="evenodd" fill="rgb(77 74 129)" d="M13.031,4.000 C11.944,4.000 11.062,3.104 11.062,2.000 C11.062,0.895 11.944,-0.000 13.031,-0.000 C14.119,-0.000 15.000,0.895 15.000,2.000 C15.000,3.104 14.119,4.000 13.031,4.000 ZM7.500,4.000 C6.413,4.000 5.531,3.104 5.531,2.000 C5.531,0.895 6.413,-0.000 7.500,-0.000 C8.587,-0.000 9.469,0.895 9.469,2.000 C9.469,3.104 8.587,4.000 7.500,4.000 ZM1.969,4.000 C0.881,4.000 -0.000,3.104 -0.000,2.000 C-0.000,0.895 0.881,-0.000 1.969,-0.000 C3.056,-0.000 3.937,0.895 3.937,2.000 C3.937,3.104 3.056,4.000 1.969,4.000 Z"></path>
//                 				</svg>
//                 				<ul class="tbl_action_ul">
//                 				    <li>
//                 				        <a data-toggle="tooltip" data-placement="top" title="Attendance" href="'.base_url('teacher/student-attendance/').$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-check-circled"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_attendance').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a data-toggle="tooltip" data-placement="top" title="Extra Class Attendance" href="'.base_url('teacher/student-attendance-extra-class/').$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-tasks-alt"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_extra_class_attendance').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a href="'.base_url('teacher/student-progress/').$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-paper"></i>
//                 				            </span>
//                 				             '.$this->lang->line('ltr_progress').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				         <a  href="'.base_url('teacher/student-academic-record/').$student['s_id'].'">
//                 				                <i class="icofont-bars"></i>
//                 				            </span>'.$this->lang->line('ltr_academic_record').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				         <a href="'.base_url().$profile.'/student-notice/'.$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="fas fa-bell"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_notice').'
//                 				        </a>
//                 				    </li>
// 									<li>
//                 				        <a href="'.base_url().$profile.'/doubts-ask/'.$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-speech-comments"></i>
//                 				            </span>
//                 				           '.$this->lang->line('ltr_doubts_ask').'
//                 				        </a>
//                 				    </li>
//                 				    <li>
//                 				        <a href="javascript:void(0);" class="changePassModal" data-id="'.$student['s_id'].'">
//                 				            <span class="action_drop_icon">
//                 				                <i class="icofont-gear"></i>
//                 				            </span>
//                 				            '.$this->lang->line('ltr_change_password').'
//                 				        </a>
//                 				    </li>
//                 				</ul>
//                             </span>
//                          </div>';
//     						 $user_name =$this->readMoreWord($student['name'], 'Student Name',15);
                           
//                             $dataarray[] = array(
//                                 '<input type="checkbox" class="checkOneRow" value="'.$student['s_id'].'">',
//                                     $count,
//                                     $image.$user_name,
//                                     '<p class="email">'.$student['email'].'</p>',
//                                     $student['contact_no'],
//                                     $student['enrollment_id'],
//                                     $batchData,
//                                     date('d-m-Y',strtotime($student['admission_date'])),
//                                     $action
//                             ); 
//                         }
                        
//                         $count++;
//                     }
                    
//                   $table = 'sudent_batchs';
//                 //   $recordsTotal = $this->db_model->countAll('students use index (id)',array('admin_id'=>$_SESSION['uid']),'','',$like,'','',$or_like,$where_in);
//                     $recordsTotal = $this->db_model->custom_slect_query("COUNT(id) AS `numrows`
//                     FROM (SELECT `sudent_batchs`.`id` FROM $table LEFT JOIN `students` ON `students`.`id`=`sudent_batchs`.`student_id` WHERE $cond $where_in GROUP BY `students`.`id`) sada")[0]['numrows'];
                    
//                     $output = array(
//                         "draw" => $post['draw'],
//                         "recordsTotal" => $recordsTotal,
//                         "recordsFiltered" => $recordsTotal,
//                         "data" => $dataarray,
//                     );
//                 }else{
//                     $output = array(
//                         "draw" => $post['draw'],
//                         "recordsTotal" => 0,
//                         "recordsFiltered" => 0,
//                         "data" => array(),
//                     );
//                 }
//                 echo json_encode($output,JSON_UNESCAPED_SLASHES);
//             }else{
//                 echo $this->lang->line('ltr_not_allowed_msg');
//             } 
//         }
    function student_Details() {
        $this->load->model('Admin_students_model');
        $this->Admin_students_model->student_Details();
    }
  
    // MOVED -> BatchAjax::getBatches() -- see BatchAjax.php
    function getBatches(){ /* stub - handled by BatchAjax via routes.php */ }
    function addNewStudent(){  

        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('email',TRUE))){
                $data_arr = $this->input->post(NULL,TRUE);
     
                $config['upload_path'] ='./uploads/students/';
                $config['allowed_types'] = 'jpeg|jpg|png';
                $config['max_size']    = '0';		
                $this->load->library('upload', $config);
                
                $admin_id = $this->session->userdata('uid');
                if($this->input->post('type',TRUE) == 'edit'){
                    unset($data_arr['type']);
                    $st_id = $data_arr['student_id'];
                    unset($data_arr['student_id']);
                    $data['dob'] = date('Y-m-d',strtotime($data_arr['dob']));
                    $prevRecd = $this->db_model->select_data('batch_id','students use index (id)',array('admin_id'=>$admin_id,'id'=>$st_id),1);
    
                    if(isset($_FILES['stu_pic']) && !empty($_FILES['stu_pic']['name'])){
                        if ($this->upload->do_upload('stu_pic')){
                            $uploaddata = $this->upload->data();
                            $pic = $uploaddata['raw_name'];
                            $pic_ext = $uploaddata['file_ext'];
                            $image_name = $pic.'_'.date('ymdHis').$pic_ext;
                            rename('./uploads/students/'.$pic.$pic_ext,'./uploads/students/'.$image_name);
                            $data['image'] = $image_name;
                        }else{
                            $resp = array('status'=>'0', 'msg' => $this->upload->display_errors());
                            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                            die();
                        }
                    }
                    if($_POST['payMode']=='offline'){
                        $batch_id = $this->input->post('batch_id',TRUE);
                    }else{
                        $batch_id =$_POST['multi_batch_id'];
                    }
                    
                    $data['batch_id'] = json_encode($batch_id);
                    $data['name'] = $data_arr['name'];
                    $data['father_name'] = $data_arr['father_name'];
                    $data['father_designtn'] = $data_arr['father_designtn'];
                    $data['gender'] = $data_arr['gender'];
                    $data['contact_no'] = $data_arr['contact_no'];
                    $data['email'] = $data_arr['email'];
                    $data['pay_mode'] = $data_arr['payMode'];
                    $data['address'] = $data_arr['address'];
                 
                    $data = $this->security->xss_clean($data);
                  
                    $ins = $this->db_model->update_data_limit('students',$data,array('id'=>$st_id,'admin_id'=>$admin_id),1);
                     
                   $batchName = array();
                    if($_POST['payMode']!='offline'){
                        $del = $this->db_model->delete_data('sudent_batchs',array('student_id'=>$st_id));
                    }
                    if($ins){
                    foreach($batch_id as $value){
                        $prevRecdBatch = $this->db_model->select_data('*','sudent_batchs',array('batch_id'=>$value,'student_id'=>$st_id),1);
                        $data2['batch_id'] = $value;
                        $data2['student_id'] = $st_id;
                        $data2['status'] = 0;
                        $data2['added_by'] = 'Admin';
                        $data2['admin_id'] = $admin_id;
                     if(empty($prevRecdBatch)){
                        $ins1 = $this->db_model->insert_data('sudent_batchs',$data2);
                     }
                     if($_POST['payMode']=='offline'){
                         $price = $data_arr['price'];
               
                            $data_pay = array(
                                'student_id'=>$st_id,
                                'batch_id'=>$value,
                                'transaction_id'=>'Cash',
                                'mode'=>'offline',
                                'amount'=>$price,
                                'admin_id'=>$_SESSION['uid'],
                            );
                      if(empty($prevRecdBatch)){
                        $ins2 = $this->db_model->insert_data('student_payment_history',$data_pay);
                      }
                     }else{
                         $btupdate = $this->db_model->select_data('batch_offer_price','batches use index (id)',array('id'=>$value),1);
                        
                        $price = $data_arr['price'];
               
                            $data_pay = array(
                                'student_id'=>$st_id,
                                'batch_id'=>$value,
                                'transaction_id'=>'Cash',
                                'mode'=>'offline',
                                'amount'=>$btupdate[0]['batch_offer_price'],
                                'admin_id'=>$_SESSION['uid'],
                            );
                       if(empty($student_payment_history)){
                        $ins2 = $this->db_model->insert_data('student_payment_history',$data_pay); 
                       }
                     }
                     $batch_type =$this->db_model->select_data('*','batches use index (id)',array('id'=>$value),1);
                     $batchName .= $batch_type[0]['batch_name'];
                    }
                     $title = $this->db_model->select_data('site_title','site_details','',1,array('id','desc'))[0]['site_title'];
                     $subj = $title.'- '.$this->lang->line('ltr_thanks_msg');
                     $em_msg = $this->lang->line('ltr_hey').' '.ucwords($this->input->post('name',TRUE)).', '.$this->lang->line('ltr_congratulations').' <br/><br/>'.$this->lang->line('ltr_successfully_enrolled_in').' '.$batchName.'<br/><br/>'.$this->lang->line('ltr_enjoy').'<br/><br/> '.$this->lang->line('ltr_thanks_msg').'<br/><br/>'.$this->lang->line('ltr_eacademy');
                    
                    $bName = [];
                    foreach($batch_id as $value){
                        $batch_type =$this->db_model->select_data('batch_name,id','batches use index (id)',array('id'=>$value),1)[0];
                       array_push($bName,$batch_type);
                    }  
                   
                    $data1['site_logo'] = $this->common->siteLogo;
                    $data1['site_Name'] = $this->common->siteTitle;
                    $data1['name'] = $data_arr['name'];
                    $data1['email'] = $data_arr['email'];
    			    $data1['password'] = '';
    			    $data1['link'] ='';
    			    $data1['status'] ='Update';
    			    $data1['productname'] =$bName;
                    $data1['supportURL'] =$this->common->siteOwnerEmail;
                    
    			    $em_msg= $this->load->view("frontend/email_template",$data1,true); 
                    $res=  $this->SendMail($data_arr['email'], $subj, $em_msg);
                   
                        $resp = array('status'=>'1', 'msg' => $this->input->post('name',TRUE).$this->lang->line('ltr_student_details_updated_msg'),'enroll_id'=>'', 'password'=>'');
                    }
                }else{
                    $prevRecd = $this->db_model->select_data('id','students use index (id)',array('admin_id'=>$admin_id,'email'=>$this->input->post('email',TRUE)),1);
                    $prevRecdTeacher = $this->db_model->select_data('id','users use index (id)',array('email'=>$this->input->post('email',TRUE)),1);
                    
                    $prevRecdstud = $this->db_model->select_data('id','students use index (id)',array('admin_id'=>$admin_id,'contact_no'=>$this->input->post('contact_no',TRUE)),1);
                   
                    if(empty($prevRecd) && empty($prevRecdTeacher)){
                        $siteData = array();
                        $siteData['word_for_enroll'] = $this->common->enrollWord;
                        unset($data_arr['type']);
                        $data['admin_id'] = $admin_id;            
                        $data['login_status'] = 0;
                        $lastrecord = $this->db_model->select_data('id','students use index (id)',array('admin_id'=>$admin_id),1,array('id','desc'));             
                        if(!empty($lastrecord)){
                            $last_id = $lastrecord[0]['id'];
                        }else{
                            $last_id = 0;
                        }
                        
                        $password = $siteData['word_for_enroll'].$admin_id.$last_id.rand(1000,5000);
                        $enrolid = $siteData['word_for_enroll'].$admin_id.$last_id.rand(10,100);
                        $data['enrollment_id'] = $enrolid;
                        $data['password'] = md5($password);
                        $data['admission_date'] = date('Y-m-d');
                        $data['dob'] = date('Y-m-d',strtotime($data_arr['dob']));
                        $data['status'] = 1;
    
                        //pic upload
                        if(isset($_FILES['stu_pic']) && !empty($_FILES['stu_pic']['name'])){
                            if ($this->upload->do_upload('stu_pic')){
                                $uploaddata = $this->upload->data();
                                $pic = $uploaddata['raw_name'];
                                $pic_ext = $uploaddata['file_ext'];
                                $image_name = $pic.'_'.date('ymdHis').$pic_ext;
                                rename('./uploads/students/'.$pic.$pic_ext,'./uploads/students/'.$image_name);
                                $data_arr['image'] = $image_name;
                            }else{
                                $resp = array('status'=>'0', 'msg' => $this->upload->display_errors());
                                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                                die();
                            }
                        }else{
                        $data_arr['image']='student_img.png';
                        }
                    $multi_admin_id = [];
                    if($_POST['payMode'] !="Online"){
                         $batches_aid = $this->db_model->select_data('id,admin_id','batches use index (id)',array('id'=>$_POST['batch_id'][0]),1)[0]; 
                         array_push($multi_admin_id,$batches_aid['admin_id']);
                    }else{
                        foreach($_POST['multi_batch_id'] as $v){
                             $batches_aid = $this->db_model->select_data('id,admin_id','batches use index (id)',array('id'=>$v),1)[0];    
                            array_push($multi_admin_id,$batches_aid['admin_id']);
                        }
                    }
                    $m_aid = array_unique($multi_admin_id);
                   
                    if($_POST['payMode']=='offline'){
                        $batch_id = $_POST['batch_id'];
                        $data['multi_batch'] = json_encode($m_aid);
                    }else{
                         $batch_id = $_POST['multi_batch_id'];
                        $data['multi_batch'] = json_encode($m_aid);
                    }
                    
                 
                    $data['image'] = $data_arr['image'];
                    $data['batch_id'] = json_encode($batch_id);
                    // $data['batch_id'] =$batch_id;
                    $data['name'] = $data_arr['name'];
                    $data['father_name'] = $data_arr['father_name'];
                    $data['father_designtn'] = $data_arr['father_designtn'];
                    $data['gender'] = $data_arr['gender'];
                    $data['contact_no'] = $data_arr['contact_no'];
                    $data['email'] = $data_arr['email'];
                    $data['address'] = $data_arr['address'];
                    $data['pay_mode'] = $data_arr['payMode'];
                   
                        $data = $this->security->xss_clean($data);
                        $ins = $this->db_model->insert_data('students',$data);
                       
                        if($ins){
                           foreach($batch_id as $value){
                               $btupdate = $this->db_model->select_data('batch_offer_price','batches use index (id)',array('id'=>$value),1);
                                $pay = array(
                                'student_id'=>$ins,
                                'batch_id'=>$value,
                                'transaction_id'=>'Cash',
                                'mode'=>'offline',
                                'amount'=>$btupdate[0]['batch_offer_price'],
                                'admin_id'=>$admin_id
                              
                            );
                            $ins1 = $this->db_model->insert_data('student_payment_history',$pay);
                           }
                           
                        }
                       
                    if(!empty($data['batch_id'])){
                        foreach($batch_id as $value){
                             $data2['batch_id'] = $value;
                            $data2['student_id'] = $ins;
                            $data2['status'] = 0;
                            $data2['added_by'] = 'Admin';
                            $data2['admin_id'] =$admin_id;
                            $ins1 = $this->db_model->insert_data('sudent_batchs',$data2);
                        }
                       
                    }
                       
                        if($ins1 && (!empty($data['batch_id']))){
                            $resp = array('status'=>'1', 'msg' => $this->input->post('name',TRUE).$this->lang->line('ltr_added_msg'),'enroll_id'=>$enrolid, 'password'=>$password);
                         
                            $title = $this->db_model->select_data('site_title','site_details','',1,array('id','desc'))[0]['site_title'];
                            $subj = $title.'- '.$this->lang->line('ltr_credentials');
                            $em_msg = $this->lang->line('ltr_hey').' '.ucwords($this->input->post('name',TRUE)).', '.$this->lang->line('ltr_congratulation').' <br/><br/>'.$this->lang->line('ltr_successfully_enrolled').'<br/><br/>'.$this->lang->line('ltr_login_details').'<br/><br/> '.$this->lang->line('ltr_enrolment_id').' : '.$enrolid.'<br/><br/>'.$this->lang->line('ltr_password').' : '.$password.'';
                            $to_male =$this->input->post('email',TRUE);
                             $bName = [];
                        foreach($batch_id as $value){
                            $batch_type =$this->db_model->select_data('batch_name,id','batches use index (id)',array('id'=>$value),1)[0];
                           array_push($bName,$batch_type);
                        }  
                       
                        $data1['site_logo'] = $this->common->siteLogo;
                        $data1['site_Name'] = $this->common->siteTitle;
                        $data1['name'] =ucwords($this->input->post('name',TRUE));
                        $data1['email'] = $data_arr['email'];
        			    $data1['password'] = $password;
        			    $data1['link'] =base_url().'login';
        			    $data1['status'] ='new';
        			    $data1['productname'] =$bName;
                        $data1['supportURL'] =$this->common->siteOwnerEmail;
                        
        			    $em_msg= $this->load->view("frontend/email_template",$data1,true); 
                        $res=  $this->SendMail($data_arr['email'], $subj, $em_msg);
                        }
                    }else{
                        $resp = array('status'=>'0', 'msg' => $this->lang->line('ltr_email_already_msg')); 
                    }
                   
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }  
    }

    
    // MOVED -> BatchAjax::change_student_batch() -- see BatchAjax.php
    function change_student_batch(){ /* stub - handled by BatchAjax via routes.php */ }
    
    function update_student_pass(){  
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('password',TRUE))){
                $updt = $this->db_model->update_data_limit('students',$this->security->xss_clean(array('password'=>md5($this->input->post('password',TRUE)))),array('id'=>$this->input->post('id',TRUE)),1);
                if($updt){
                    $resp = array('status'=>'1'); 
                }else{
                    $resp = array('status'=>'0'); 
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    

    /********   Student Manage End   ********/
    /********   subject Manage Start   ********/

    // MOVED -> SubjectAjax::subject_table() -- see SubjectAjax.php
    function subject_table(){ /* stub - handled by SubjectAjax via routes.php */ }
    
    // MOVED -> SubjectAjax::add_subject() -- see SubjectAjax.php
    function add_subject(){ /* stub - handled by SubjectAjax via routes.php */ }

    function add_category(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('name',TRUE))){
                $prevdata =  $this->db_model->select_data('id','batch_category use index (id)',array('name'=>$this->input->post('name',TRUE)),1);
                if(!empty($this->input->post('id',TRUE))){
                    if(empty($prevdata) || ($prevdata[0]['id'] == $this->input->post('id',TRUE))){
                        $data_arr = array(
                            'name'	=>	trim($this->input->post('name',TRUE))
                        );
                        $data_arr = $this->security->xss_clean($data_arr);
                        $ins = $this->db_model->update_data_limit('batch_category',$data_arr,array('id'=>$this->input->post('id',TRUE)),1);
                        if($ins==true){
                            $resp = array('status'=>'1'); 
                        }else{
                            $resp = array('status'=>'0'); 
                        }
                    }else{
                        $resp = array('status'=>'2'); 
                    }
                }else{
                    if(empty($prevdata)){
                        $data_arr = array(
                            'name'	=>	trim($this->input->post('name',TRUE)),
                            'slug'  => strtolower(str_replace(' ', '_', $this->input->post('name',TRUE))),
                            'status'	=>	1,
                            'admin_id'=>(int)$this->resolve_owner_admin_id_for_current_user()
                        ); 
                        $data_arr = $this->security->xss_clean($data_arr);
                        $ins = $this->db_model->insert_data('batch_category',$data_arr);
                        if($ins==true){
                            $resp = array('status'=>'1'); 
                        }else{
                            $resp = array('status'=>'0'); 
                        }
                    }else{
                        $resp = array('status'=>'2'); 
                    }
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }
    
function category_table(){
    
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
                $like = array('name',$post['search']['value']);
                //  $or_like = array(array('batch_category.admin_id',1));
            }else{
               $like = ''; 
                $or_like ='';
            }
            if(isset($get['admin'])){
                if($get['admin']!=''){   
                    $like = array('admin_id',$get['admin']); 
                }
            }
              if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){  
                  $cond = array('admin_id'=>(int)$this->resolve_owner_admin_id_for_current_user());
              }else if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 0){
                  $cond = array('admin_id'=>(int)$this->resolve_owner_admin_id_for_current_user());
            }
            
            $category_data = $this->db_model->select_data('*','batch_category use index (id)',$cond,$limit,array('id','desc'),$like,'','',$or_like);
    
            if(!empty($category_data)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }
    
                foreach($category_data as $cat){
                 if($_SESSION['admin_id']!=$cat['admin_id']){
                    if($cat['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton"  data-id="'.$cat['id'].'" data-table ="batch_category" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$cat['id'].'" data-table ="batch_category" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                 }else{
                   if($batch['status'] == 1){
                    $statusDrop = '<div class="admin_tbl_status_wrap disabled button_disbled_cursor"><a class="tbl_status_btn light_sky_bg" data-id="'.$vid['id'].'" data-table ="notes_pdf" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap disabled button_disbled_cursor">
                    <a class="tbl_status_btn light_red_bg " data-id="'.$vid['id'].'" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                }
                if($_SESSION['admin_id']!=$cat['admin_id']){
                    $action = '<p class="actions_wrap"><a class="edit_Category btn_edit" title="Edit" data-id="'.$cat['id'].'"><i class="fa fa-edit"></i></a>
                    <a class="deleteData btn_delete" title="Delete" data-id="'.$cat['id'].'" data-table="batch_category"><i class="fa fa-trash"></i></a></p>';
                     $dtl = '<input type="checkbox" class="checkOneRow" value="'.$cat['id'].'">';
                }else{
                    $dtl = '';
                   $action = '<p class="actions_wrap"><a class="btn_edit" title="Edit"><i class="fa fa-edit disabled"></i></a>
                              <a class=" btn_delete button_disbled_cursor"><i class="fa fa-trash disabled"></i></a></p>';
                }
                    $name = $this->db_model->select_data('*','users use index (id)',array('id'=>$cat['admin_id']),1);
                 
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
                                // '<input type="checkbox" class="checkOneRow" value="'.$cat['id'].'">',
                                $dtl,
                                $count,
                                $cat['name'],
                                $statusDrop,
                                $action,
                                $added_by
                    ); 
                    $count++;
                }
                $recordsTotal = $this->db_model->countAll('batch_category use index (id)',$cond,'','',$like,'','',$or_like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }
    
function add_subcategory(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('name',TRUE))){
                $prevdata =  $this->db_model->select_data('id','batch_subcategory use index (id)',array('name'=>$this->input->post('name',TRUE)),1);
                if(!empty($this->input->post('id',TRUE))){
                    if(empty($prevdata) || ($prevdata[0]['id'] == $this->input->post('id',TRUE))){
                        $data_arr = array(
                            'name'	=>	trim($this->input->post('name',TRUE)),
                            'cat_id' => $this->input->post('cat_id',TRUE)
                        );
                        $data_arr = $this->security->xss_clean($data_arr);
                        $ins = $this->db_model->update_data_limit('batch_subcategory',$data_arr,array('id'=>$this->input->post('id',TRUE)),1);
                        if($ins==true){
                            $resp = array('status'=>'1'); 
                        }else{
                            $resp = array('status'=>'0'); 
                        }
                    }else{
                        $resp = array('status'=>'2'); 
                    }
                }else{
                    // if(empty($prevdata)){
                        $data_arr = array(
                            'name'	=>	trim($this->input->post('name',TRUE)),
                             'cat_id'	=>	trim($this->input->post('cat_id',TRUE)),
                            'slug'  => strtolower(str_replace(' ', '_', $this->input->post('name',TRUE))),
                            'status'	=>	1,
                            'admin_id'=>(int)$this->resolve_owner_admin_id_for_current_user()
                        ); 
                        $data_arr = $this->security->xss_clean($data_arr);
                       
                        $ins = $this->db_model->insert_data('batch_subcategory',$data_arr);
                        if($ins==true){
                            $resp = array('status'=>'1'); 
                        }else{
                            $resp = array('status'=>'0'); 
                        }
                    // }else{
                    //     $resp = array('status'=>'2'); 
                    // }
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }


function subcategory_table(){
    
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
                $join_array = array('batch_category',"batch_category.name like '%".$post['search']['value']."%' AND batch_category.id = batch_subcategory.cat_id");
            }else{
              $join_array = array('batch_category',"batch_category.id = batch_subcategory.cat_id");
            }
            
            if(isset($get['admin'])){
                if($get['admin']!=''){    
                    $like = array('batch_category.admin_id',$get['admin']); 
                }
            }else{
                 $like = ''; 
                 $or_like = '';
            }
          
            if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){  
                $cond =  array('batch_subcategory.admin_id'=>(int)$this->resolve_owner_admin_id_for_current_user());
            }else if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 0){
                //  $or_like = array(array('batch_category.admin_id',1));
                 $cond = array('batch_subcategory.admin_id'=>(int)$this->resolve_owner_admin_id_for_current_user());
            }
      
            $subcategory_data = $this->db_model->select_data('batch_subcategory.*,batch_category.name as catName,batch_category.id as catId','batch_subcategory use index (id)',$cond,$limit,array('id','desc'),$like,$join_array,'',$or_like);
            //echo $this->db->last_query();
            if(!empty($subcategory_data)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }
    
                foreach($subcategory_data as $subcat){
                 if($_SESSION['admin_id']!=$subcat['admin_id']){
                    if($subcat['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton"  data-id="'.$subcat['id'].'" data-table ="batch_subcategory" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$subcat['id'].'" data-table ="batch_subcategory" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                 }else{
                   if($batch['status'] == 1){
                    $statusDrop = '<div class="admin_tbl_status_wrap disabled button_disbled_cursor"><a class="tbl_status_btn light_sky_bg" data-id="'.$vid['id'].'" data-table ="notes_pdf" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap disabled button_disbled_cursor">
                    <a class="tbl_status_btn light_red_bg " data-id="'.$vid['id'].'" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                }
                if($_SESSION['admin_id']!=$subcat['admin_id']){
                    $action = '<p class="actions_wrap"><a class="editsub_Category btn_edit" title="Edit" data-catid="'.$subcat['catId'].'" data-cat="'.$subcat['catName'].'" data-subcat="'.$subcat['name'].'" data-id="'.$subcat['id'].'"><i class="fa fa-edit"></i></a>
                    <a class="deleteData btn_delete" title="Delete" data-id="'.$subcat['id'].'" data-table="batch_subcategory"><i class="fa fa-trash"></i></a></p>';
                }else{
                   $action = '<p class="actions_wrap"><a class="btn_edit" title="Edit"><i class="fa fa-edit disabled"></i></a>
                              <a class=" btn_delete button_disbled_cursor"><i class="fa fa-trash disabled"></i></a></p>';
                }
                  $name = $this->db_model->select_data('*','users use index (id)',array('id'=>$subcat['admin_id']),1);
                    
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
                                '<input type="checkbox" class="checkOneRow" value="'.$subcat['id'].'">',
                                $count,
                                $subcat['catName'],
                                $subcat['name'],
                                $statusDrop,
                                $action,
                                $added_by
                    ); 
                    $count++;
                }
                
                $recordsTotal = $this->db_model->countAll('batch_subcategory use index (id)',$cond,'','',$like,$join_array,'',$or_like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }
            

    // MOVED -> SubjectAjax::deleteSubjects() -- see SubjectAjax.php
    function deleteSubjects(){ /* stub - handled by SubjectAjax via routes.php */ }
   
    // MOVED -> SubjectAjax::add_chapter() -- see SubjectAjax.php
    function add_chapter(){ /* stub - handled by SubjectAjax via routes.php */ }

    // MOVED -> SubjectAjax::edit_chapter() -- see SubjectAjax.php
    function edit_chapter(){ /* stub - handled by SubjectAjax via routes.php */ }

    // MOVED -> SubjectAjax::deleteChapter() -- see SubjectAjax.php
    function deleteChapter(){ /* stub - handled by SubjectAjax via routes.php */ }

    /********   subject Manage End   ********/
    /********   Question Manage Start   ********/

    function question_table($page){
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
                $like = array('question',$post['search']['value']);
            }else{
               $like = ''; 
               $or_like = '';
            }
            if(isset($get['admin'])){
                if($get['admin']!=''){   
                    $like = array('questions.admin_id',$get['admin']); 
                }
            }
            $role = $this->session->userdata('role');
            if($role == '1'){  
                $profile = 'admin';
            }
            if($role == '3'){  
                $profile = 'teacher';
            }
           //print_r($_SESSSION);
            if($page == 'exam'){
                if($role == '1'){
                    $cond = array('admin_id'=>$this->session->userdata('uid'));
                }else{
                    $cond = array('admin_id'=>$this->session->userdata('admin_id'));
                }
            }else{
               
                if($role == '1' && $this->session->userdata('super_admin')==1){
                    // $cond = "";
                     $cond = array('admin_id'=>$this->session->userdata('uid'));
                }else if($role == '1' && $this->session->userdata('super_admin')==0){
                    $cond = array('admin_id'=>$this->session->userdata('uid'));
                    //  $or_like = array(array('questions.admin_id',1));
                    // $cond = "";
                }else if($role == '3' && $this->session->userdata('super_admin')==0){
                    $cond = array('admin_id'=>$this->session->userdata('admin_id'));
                }
            }
            
            if(isset($get['subject']) || isset($get['chapter'])){
                if($get['subject']!='' && $get['chapter']!=''){   
                    $cond['subject_id'] = $get['subject'];   
                    $cond['chapter_id'] = $get['chapter'];  
                }else if($get['subject']!=''){
                    $cond['subject_id'] = $get['subject'];   
                }
            }
    
            if(isset($get['word'])){
                if($get['word']!=''){
                    $like = array('question',$get['word']);  
                }
            }

            $question_data = $this->db_model->select_data('*','questions use index (id)',$cond,$limit,array('id','desc'),$like,'','',$or_like);
            //     print_r($question_data);
            // die();
            if(!empty($question_data)){
                
                foreach($question_data as $question){
    
                    $subject = $this->db_model->select_data('subject_name','subjects use index (id)',array('id'=>$question['subject_id']),1)[0]['subject_name'];
                    $chapter_data = $this->db_model->select_data('chapter_name','chapters use index (id)',array('id'=>$question['chapter_id']),1);
                    if(!empty($chapter_data)){
                        $chapter=$chapter_data[0]['chapter_name'];
                    }else{
                        $chapter="";

                    }
                    // $added_by = $this->db_model->select_data('name','users use index (id)',array('id'=>$question['added_by']),1)[0]['name'];
                     $added_by = $this->db_model->select_data('*','users use index (id)',array('id'=>$question['added_by']),1);
                    if($added_by){
                         if($added_by[0]['admin_id']==1 && $added_by[0]['super_admin'] == 1)
                         {
                             $added_by= $added_by[0]['name']."  (Super Admin) ";
                         }else  if($added_by[0]['admin_id']==1 && $added_by[0]['super_admin'] == 0 && $added_by[0]['role']==1){
                             $added_by = $added_by[0]['name']."  (Sub-Admin)";
                         }else{
                              $added_by = $added_by[0]['name']."  (Teacher)";
                         }
                     // $added_by = $name[0]['name'];
                     }else{
                         $added_by = '';
                     }
                    $optionArr = json_decode($question['options'],true);
                   //  echo $question['options'];
                   // print_r($optionArr);

                    $i = 'A';
                    $cnt = 1;
                    $options = '';
                    foreach($optionArr as $op){
                        $options .= '<div style="display: flex;">'.$i.'. &nbsp;&nbsp; <span class="option_'.$cnt.'">'.$op.'</span></div>';
                        $i++;
                        $cnt++;
                    }
    
                if($_SESSION['admin_id']!=$question['added_by']){
                    if($question['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$question['id'].'" data-table ="questions" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$question['id'].'" data-table ="questions" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                }else{
                   if($vid['status'] == 1){
                    $statusDrop = '<div class="admin_tbl_status_wrap disabled button_disbled_cursor"><a class="tbl_status_btn light_sky_bg" data-table ="notes_pdf" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap disabled button_disbled_cursor">
                    <a class="tbl_status_btn light_red_bg "  data-table ="notes_pdf" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                }
                    $catDrop = '<select data-id="'.$question['id'].'" data-table ="questions" class="form-control changeCategory datatableSelect">
                        <option value="0" '.(($question['category'] == 0) ? 'selected':'').'>'.$this->lang->line('ltr_none').'</option>
                        <option value="1" '.(($question['category'] == 1) ? 'selected':'').'>'.$this->lang->line('ltr_imp').'</option>
                        <option value="2" '.(($question['category'] == 2) ? 'selected':'').'>'.$this->lang->line('ltr_vimp').'</option>
                    </select> ';
                    
                    if($_SESSION['admin_id']!=$question['added_by']){
                        $actions = '<p class="actions_wrap"><a  href="'.base_url().$profile.'/add-question/'.$question['id'].'" class="btn_edit" title="Edit"><i class="fa fa-edit"></i></a>
                        <a class="deleteData btn_delete" data-id="'.$question['id'].'" data-table="questions" title="Delete"><i class="fa fa-trash"></i></a></p>';
                    }else{
                       $actions = '<p class="actions_wrap"><a  class="btn_edit" title="Edit button_disbled_cursor"><i class="fa fa-edit disabled"></i></a>
                        <a class=" btn_delete button_disbled_cursor" data-id="'.$question['id'].'" data-table="questions" title="Delete"><i class="fa fa-trash disabled"></i></a></p>';
                    }
                    
                    // $actions = '<p class="actions_wrap"><a  href="'.base_url().$profile.'/add-question/'.$question['id'].'" class="btn_edit" title="Edit"><i class="fa fa-edit"></i></a>
                    // <a class="deleteData btn_delete" data-id="'.$question['id'].'" data-table="questions" title="Delete"><i class="fa fa-trash"></i></a></p>';
                    
                    // $questionWord =$this->readMoreWord($question['question'], 'Question');
                    if($page == 'exam'){
                        $dataarray[] = array(
                            // '<input type="checkbox" class="checkOneRow" value="'.$question['id'].'"><input type="text" clas="ques_marks" name="question_mask[]" hidden value="'.$question['question_mask'].'">',
                             '<input type="checkbox" class="checkOneRow" value="'.$question['id'].'">',
                            $count,
                            '<p class="descParaCls">'.$question['question'].'</p>',
                            $options,
                            $question['answer'],
                            $subject,
                            $chapter
                        ); 
                    }else{
                        if($this->session->userdata('role')==1){
                            $dataarray[] = array(
                                '<input type="checkbox" class="checkOneRow" value="'.$question['id'].'">',
                                $count,
                                '<p class="descParaCls">'.htmlspecialchars_decode($question['question']).'</p>',
                                $options,
                                $question['answer'],
                                $question['question_mask'],
                                $subject,
                                $chapter,
                                $statusDrop,
                                $catDrop,
                                $added_by,
                                date('d-m-Y h:i A',strtotime($question['added_on'])),
                                $actions
                            ); 
                        }else{
                            
                            $dataarray[] = array(
                                $count,
                                 '<p class="descParaCls">'.htmlspecialchars_decode($question['question']).'</p>',
                                $options,
                                $question['answer'],
                                $question['question_mask'],
                                $subject,
                                $chapter,
                                $statusDrop,
                                $catDrop,
                                date('d-m-Y h:i A',strtotime($question['added_on'])),
                                $actions 
                            ); 
                        }
                    }
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('questions use index (id)',$cond,'','',$like,'','',$or_like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    // MOVED -> SubjectAjax::get_chapter() -- see SubjectAjax.php
    function get_chapter(){ /* stub - handled by SubjectAjax via routes.php */ }
	
    // MOVED -> SubjectAjax::get_chapter_tech() -- see SubjectAjax.php
    function get_chapter_tech(){ /* stub - handled by SubjectAjax via routes.php */ }

    function add_question(){
     
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if($this->session->userdata('role') == 1){
                    $profile = 'admin';
                }else{
                    $profile = 'teacher'; 
                }
               // print_r($this->input->post('question'));
            if(!empty($this->input->post('question',TRUE))){
                $data_arr = $this->input->post(NULL);
                unset($data_arr['option1']);
                unset($data_arr['option2']); 
                unset($data_arr['option3']);
                unset($data_arr['option4']);
               
                $data_arr['options'] = json_encode(array($this->input->post('option1'),$this->input->post('option2'),$this->input->post('option3'),$this->input->post('option4')),JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
                //  print_r($data_arr);
                // die();
                $prevQuestion = $this->db_model->select_data('id','questions use index (id)',array('question'=>$this->input->post('question',TRUE),'subject_id'=>$this->input->post('subject_id',TRUE),'chapter_id'=>$this->input->post('chapter_id',TRUE)),1);
                if(!empty($this->input->post('question_id',TRUE))){
                    if(empty($prevQuestion) || ($prevQuestion[0]['id'] == $this->input->post('question_id',TRUE))){
                        $prevData = $this->db_model->select_data('id,subject_id,chapter_id','questions use index (id)',array('id'=>$this->input->post('question_id',TRUE)),1);
                        unset($data_arr['question_id']);
                        //$data_arr = $this->security->xss_clean($data_arr);
                        $ins = $this->db_model->update_data_limit_question('questions',$data_arr,array('id'=>$this->input->post('question_id',TRUE)),1);
                        if($ins==true){
                            if($prevData[0]['subject_id'] != $this->input->post('subject_id',TRUE)){
                                $this->db_model->update_with_increment('subjects','no_of_questions',array('id'=>$prevData[0]['subject_id']),'minus',1);
                                $this->db_model->update_with_increment('subjects','no_of_questions',array('id'=>$this->input->post('subject_id',TRUE)),'plus',1);
                            }
                            if($prevData[0]['chapter_id'] != $this->input->post('chapter_id',TRUE)){
                                $this->db_model->update_with_increment('chapters','no_of_questions',array('id'=>$prevData[0]['chapter_id']),'minus',1);
                                $this->db_model->update_with_increment('chapters','no_of_questions',array('id'=>$this->input->post('chapter_id',TRUE)),'plus',1);
                            }
                            $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_question_updated_msg'),'url'=>base_url($profile.'/question-manage'));
                        }else{
                            $resp = array('status'=>0);
                        }
                    }else{
                        $resp = array('status'=>2,'msg'=>$this->lang->line('ltr_question_exists_msg'));
                    }
                }else{
                    if(empty($prevQuestion)){ 
                        unset($data_arr['question_id']);
                        if($this->session->userdata('role') == 1){
                            $data_arr['admin_id'] = $this->session->userdata('uid');
                        }else{
                            $data_arr['admin_id'] = $this->session->userdata('admin_id');
                        }
                        
                        $data_arr['added_by'] = $this->session->userdata('uid');
                        $data_arr['status'] = 1;
                       // $data_arr = $this->security->xss_clean($data_arr);
                        $ins = $this->db_model->insert_data_question('questions',$data_arr);
                        if($ins==true){
                            $this->db_model->update_with_increment('chapters','no_of_questions',array('id'=>$this->input->post('chapter_id',TRUE)),'plus',1);
                            $this->db_model->update_with_increment('subjects','no_of_questions',array('id'=>$this->input->post('subject_id',TRUE)),'plus',1);
                            $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_question_added_msg'),'url'=>base_url($profile.'/question-manage'));
                        }else{
                            $resp = array('status'=>0);
                        }
                    }else{
                        $resp = array('status'=>2,'msg'=>$this->lang->line('ltr_question_exists_msg'));
                    }
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            } 
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    /********   Question Manage End   ********/
    /********   Notice Manage Start   ********/
    // MOVED â†’ LiveClassAjax::liveclass_table() â€” see application/controllers/LiveClassAjax.php
    // Route: ajaxcall/liveclass_table/* â†’ LiveClassAjax/liveclass_table
    function liveclass_table($type){ /* stub â€” handled by LiveClassAjax via routes.php */ }

    // MOVED â†’ LiveClassAjax::liveclasscheckstudent() â€” see application/controllers/LiveClassAjax.php
    function liveclasscheckstudent($id){ /* stub â€” handled by LiveClassAjax via routes.php */ }
    function notice_table($type){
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
                $like = array('title',$post['search']['value']);
                $or_like = '';
            }else{
               $like = ''; 
               $or_like = ''; 
            }
            
            $admin_id = $this->session->userdata('uid');
            if($admin_id==1 && $_SESSION['super_id']==0){
                if($type == 'common'){
                    $cond = array('notice_for'=>'Both');
                }else if($type == 'student'){
                    $cond = "(notice_for = 'Student' OR student_id != 0)";
                }else if($type == 'teacher'){
                    $cond = "(notice_for = 'Teacher' OR teacher_id != 0)";
                }
            }else{
                if($type == 'common'){
                    $cond = array('admin_id'=>$admin_id,'notice_for'=>'Both');
                }else if($type == 'student'){
                    $cond = "admin_id = $admin_id AND (notice_for = 'Student' OR student_id != 0)";
                }else if($type == 'teacher'){
                    $cond = "admin_id = $admin_id AND (notice_for = 'Teacher' OR teacher_id != 0)";
                }
            }
           
            $notices = $this->db_model->select_data('*','notices use index (id)',$cond,$limit,array('id','desc'),$like,'','',$or_like);

            if(!empty($notices)){
                
                foreach($notices as $not){
                    $action = '<p class="actions_wrap"><a href="javascript:void(0);" class="deleteDataNotice btn_delete" title="Delete" data-id="'.$not['id'].'" data-table="notices"><i class="fa fa-trash"></i></a></p>';
                    if($not['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$not['id'].'" data-table ="notices" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$not['id'].'" data-table ="notices" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                    
                    $userName = '';
                    if(empty($not['notice_for'])){
                        if($not['student_id'] != 0){
                            $userData = $this->db_model->select_data('name','students use index (id)',array('id'=>$not['student_id']),1);
                            if(!empty($userData))
                                $userName = $userData[0]['name'];
                        }else if($not['teacher_id'] != 0){
                            $userData = $this->db_model->select_data('name','users use index (id)',array('id'=>$not['teacher_id']),1);
                            if(!empty($userData))
                                $userName = $userData[0]['name'];
                        }
                    }
                 $name = $this->db_model->select_data('*','users use index (id)',array('id'=>$not['admin_id']),1);
                    // print_r($name);
                     if($name){
                         if($name[0]['admin_id']==1 && $name[0]['super_admin'] == 1)
                         {
                             $added_by= $name[0]['name']."  (Super Admin) ";
                         }else if($name[0]['admin_id']==1 && $name[0]['super_admin'] == 0 &&  $name[0]['role'] == 1){
                             $added_by = $name[0]['name']."  (Sub-Admin)";
                         }else{
                             $added_by = $name[0]['name']."('Techer')";
                         }
                     // $added_by = $name[0]['name'];
                     }else{
                         $added_by = '';
                     }
                     
                    $dataarray[] = array(
                                '<input type="checkbox" class="noticeRowCheck" value="'.$not['id'].'">',

                                $count,
                                '<div class="notice-title-cell">'.html_escape($not['title']).'</div>',
                                '<div class="notice-description-cell">'.$this->notice_description_html($not['description']).'</div>',
                                (empty($not['notice_for'])?$userName:(($not['notice_for']!='Both')?'All '.$not['notice_for']:$not['notice_for'])),
                                $added_by,
                                $statusDrop,
                                date('d-m-Y',strtotime($not['date'])),
                                $action
                            ); 
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('notices use index (id)',$cond,'','',$like,'','',$or_like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    function student_notice_table($id){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post();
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
                $like = array('title',$post['search']['value']);
                $or_like = '';
            }else{
               $like = ''; 
               $or_like = ''; 
            }
            
            if($this->session->userdata('role') == 1){
                $cond = array('admin_id'=>$this->session->userdata('uid'),'student_id'=> $id,'teacher_id'=>0,'notice_for'=>'');
            }else if($this->session->userdata('role') == 3){
               $cond = array('admin_id'=>$this->session->userdata('admin_id'),'student_id'=> $id,'added_by' =>$this->session->userdata('uid'),'teacher_id'=>0,'notice_for'=>''); 
            }
    
            $notices = $this->db_model->select_data('*','notices use index (id)',$cond,$limit,array('id','desc'),$like,'','',$or_like);
    
            if(!empty($notices)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }
    
                foreach($notices as $not){
                    
                    $descriptionWord =$this->readMoreWord($not['description'], $this->lang->line('ltr_description'));
                    $action = '<p class="actions_wrap"><a class="deleteData btn_delete" title="Delete" data-id="'.$not['id'].'" data-table="notices"><i class="fa fa-trash"></i></a></p>';
    
                   if($not['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$not['id'].'" data-table ="notices" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$not['id'].'" data-table ="notices" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                    
                    $added_by = $this->db_model->select_data('name','users use index (id)',array('id'=>$not['added_by']),1);
                  
                    $dataarray[] = array(
                                $count,
                                $not['title'],
                                '<p class="descParaCls">'.$descriptionWord.'</p>',
                                date('d-m-Y',strtotime($not['date'])),
                                (!empty($added_by)?$added_by[0]['name']:''),
                                $statusDrop,
                                $action
                            ); 
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('notices use index (id)',$cond,'','',$like,'','',$or_like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
    function teacher_notice_table($id){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post();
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
                $like = array('title',$post['search']['value']);
                $or_like = '';
            }else{
               $like = ''; 
               $or_like = ''; 
            }
            
            $cond = array('admin_id'=>$this->session->userdata('uid'),'student_id'=> 0,'teacher_id'=>$id,'notice_for'=>'');
           
            $notices = $this->db_model->select_data('*','notices use index (id)',$cond,$limit,array('id','desc'),$like,'','',$or_like);
    
            if(!empty($notices)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }
    
                foreach($notices as $not){
                    $action = '<p class="actions_wrap"><a class="deleteData btn_delete" title="Delete" data-id="'.$not['id'].'" data-table="notices"><i class="fa fa-trash"></i></a></p>';
                     if($not['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$not['id'].'" data-table ="notices" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$not['id'].'" data-table ="notices" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                    
                    $dataarray[] = array(
                                $count,
                                $not['title'],
                                '<p class="descParaCls">'.$not['description'].'</p>',
                                date('d-m-Y',strtotime($not['date'])),
                                $statusDrop,
                                $action
                            ); 
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('notices use index (id)',$cond,'','',$like,'','',$or_like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

function add_notice(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('title',TRUE))){
                $data_arr = $this->input->post(NULL,TRUE);
                $link_url = trim((string) $this->input->post('link_url', TRUE));
                if ($link_url !== '' && !preg_match('~^https?://~i', $link_url)) {
                    $link_url = 'https://' . $link_url;
                }
                unset($data_arr['link_url'], $data_arr['csrf_test_name'], $data_arr[$this->security->get_csrf_token_name()]);
                $raw_desc = isset($data_arr['description']) ? trim((string) $data_arr['description']) : '';
                if ($link_url !== '' && stripos($raw_desc, $link_url) === false) {
                    $data_arr['description'] = ($raw_desc !== '' ? ($raw_desc . "\n" . $link_url) : $link_url);
                } elseif ($link_url === '' && preg_match('~(https?://[^\s"\'<>]+)~i', $raw_desc, $mUrl)) {
                    $link_url = rtrim($mUrl[1], '.,;:!?)');
                }
                $data_arr['date'] = date('Y-m-d');
                $data_arr['status'] = 1;
                $data_arr['student_id'] = isset($data_arr['student_id']) ? (int)$data_arr['student_id'] : 0;
                $data_arr['teacher_id'] = isset($data_arr['teacher_id']) ? (int)$data_arr['teacher_id'] : 0;
                $data_arr['added_by'] = isset($data_arr['added_by']) && $data_arr['added_by'] !== '' ? $data_arr['added_by'] : 'Admin';
                $data_arr['read_status'] = isset($data_arr['read_status']) ? (int)$data_arr['read_status'] : 0;
                $data_arr['added_at'] = date('Y-m-d H:i:s');
                $data_arr['admin_id'] = (int)$this->session->userdata('uid');
                $data_arr = $this->security->xss_clean($data_arr);
                
                $ins = $this->db_model->insert_data('notices',$data_arr);
                
                if($ins==true){
                    $notice_for = $this->input->post('notice_for', TRUE);
                    $notice_title = $this->input->post('title', TRUE);
                    $admin_id = $this->session->userdata('uid');

                    // Persist into notifications table in fast batches so web panel & app recent list show it immediately.
                    if($notice_for == 'Student' || $notice_for == 'Both'){
                        $students = $this->db_model->select_data('id,batch_id','students',array('admin_id'=>$admin_id,'status'=>1));
                        if(!empty($students)){
                            $nowStr = date('Y-m-d H:i:s');
                            $notifRows = array();
                            $notifMsg = trim($notice_title . (!empty($data_arr['description']) ? ("\n" . strip_tags((string) $data_arr['description'])) : ''));
                            $notifUrl = ($link_url !== '') ? $link_url : 'student/notice';
                            foreach($students as $student){
                                $notifRows[] = array(
                                    'batch_id' => (isset($student['batch_id']) && $student['batch_id'] !== '') ? (int)$student['batch_id'] : 0,
                                    'student_id' => isset($student['id']) ? (int)$student['id'] : 0,
                                    'notification_type' => 'Notice',
                                    'msg' => function_exists('mb_substr') ? mb_substr($notifMsg, 0, 250) : substr($notifMsg, 0, 250),
                                    'url' => function_exists('mb_substr') ? mb_substr($notifUrl, 0, 255) : substr($notifUrl, 0, 255),
                                    'time' => $nowStr,
                                    'seen_by' => null
                                );
                            }
                            foreach(array_chunk($notifRows, 500) as $chunk){
                                $this->db->insert_batch('notifications', $chunk);
                            }
                        }
                    }

                    if($notice_for == 'Teacher' || $notice_for == 'Both'){
                        $teachers = $this->db_model->select_data('teach_batch','users',array('parent_id'=>$admin_id,'role'=>3,'status'=>1));
                        $teacher_batches = array();

                        if(!empty($teachers)){
                            foreach($teachers as $teacher){
                                $teach_batch_raw = isset($teacher['teach_batch']) ? trim((string)$teacher['teach_batch']) : '';
                                if($teach_batch_raw === ''){
                                    continue;
                                }

                                $decoded = @json_decode($teach_batch_raw, true);
                                if(is_array($decoded)){
                                    foreach($decoded as $b){
                                        $b = trim((string)$b);
                                        if($b !== ''){
                                            $teacher_batches[] = $b;
                                        }
                                    }
                                }else if(strpos($teach_batch_raw, ',') !== false){
                                    $parts = array_filter(array_map('trim', explode(',', $teach_batch_raw)));
                                    foreach($parts as $b){
                                        if($b !== ''){
                                            $teacher_batches[] = $b;
                                        }
                                    }
                                }else{
                                    $teacher_batches[] = $teach_batch_raw;
                                }
                            }
                        }

                        $teacher_batches = array_values(array_unique(array_filter($teacher_batches)));
                        foreach($teacher_batches as $teacher_batch_id){
                            $notify_data = array(
                                'batch_id' => $teacher_batch_id,
                                'student_id' => 0,
                                'notification_type' => 'Notice',
                                'msg' => $notice_title,
                                'url' => 'teacher/notice',
                                'time' => date('Y-m-d H:i:s'),
                                'seen_by' => ''
                            );
                            $this->db_model->insert_data('notifications', $notify_data);
                        }
                    }

                    $resp = array('status'=>1,'msg'=>'Notice added successfully. Delivering push notifications in background.');
                    $pushTitle = $this->input->post('title', TRUE);
                    $pushDesc = strip_tags(!empty($data_arr['description']) ? (string) $data_arr['description'] : (string) $this->input->post('description', TRUE));
                    $pushFor = $this->input->post('notice_for', TRUE);
                    $pushAdminId = $this->session->userdata('uid');

                    // Return HTTP response immediately so Admin UI never stalls while 800+ FCM pushes dispatch
                    echo json_encode($resp, JSON_UNESCAPED_SLASHES);
                    if (function_exists('session_write_close')) { @session_write_close(); }
                    if (function_exists('fastcgi_finish_request')) {
                        @fastcgi_finish_request();
                    } else {
                        if (ob_get_level() > 0) { @ob_end_flush(); }
                        @flush();
                    }
                    @ignore_user_abort(true);
                    @set_time_limit(0);

                    try {
                        $this->load->library('OneSignalHelper');
                        $this->onesignalhelper->sendUserTypeNotification($pushFor, $pushTitle, $pushDesc, $pushAdminId);
                    } catch (Exception $e) {
                        log_message('error', 'Firebase Push Error: ' . $e->getMessage());
                    }
                    return;
                    
                }else{
                    $resp = array('status'=>0, 'msg' => 'Failed to add notice.');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
   
    function add_personal_notice(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('title'))){
                $data_arr = $this->input->post();
                $link_url = $this->normalize_notice_link($this->input->post('link_url', TRUE));
                unset($data_arr['link_url'], $data_arr['csrf_test_name'], $data_arr[$this->security->get_csrf_token_name()]);
                if($link_url !== ''){
                    $desc = isset($data_arr['description']) ? trim((string)$data_arr['description']) : '';
                    $data_arr['description'] = $desc === '' ? $link_url : ($desc."\n\nLink: ".$link_url);
                }
                $data_arr['date'] = date('Y-m-d');
                $data_arr['status'] = 1;
                $data_arr['read_status'] = 0;
                if($this->session->userdata('role') == 1){
                    $data_arr['admin_id'] = $this->session->userdata('uid');
                }else{
                    $data_arr['admin_id'] = $this->session->userdata('admin_id');
                }
                $data_arr['added_by'] = $this->session->userdata('uid');
                $data_arr['added_at'] = date('Y-m-d H:i:s');
                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->insert_data('notices',$data_arr);
                if($ins==true){
                    $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_notice_added_msg'));
                    
                    $title ="New notice";
                    $where ="notice_personal";
                    $batch_id='';
                    $student_id =$this->input->post('student_id');
                    if(!empty($student_id)){
                        $this->push_notification_android($batch_id='',$title,$where,$student_id);
                    }
                }else{
                    $resp = array('status'=>0);
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            } 
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    function delete_notice(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $notice_id = (int)$this->input->post('id', TRUE);
            if($notice_id <= 0){
                echo json_encode(array('status'=>0,'msg'=>'Invalid notice id'), JSON_UNESCAPED_SLASHES);
                return;
            }

            $uid = (int)$this->session->userdata('uid');
            $role = $this->session->userdata('role');
            $notice = $this->db_model->select_data('*','notices use index (id)', array('id'=>$notice_id), 1);
            if(empty($notice)){
                echo json_encode(array('status'=>0,'msg'=>'Notice not found'), JSON_UNESCAPED_SLASHES);
                return;
            }

            $notice = $notice[0];
            if($role != 1 && (int)$notice['admin_id'] !== $uid){
                echo json_encode(array('status'=>0,'msg'=>'Access denied'), JSON_UNESCAPED_SLASHES);
                return;
            }

            $deleted = $this->db_model->delete_data('notices', array('id'=>$notice_id));
            if($deleted){
                $nTitle = isset($notice['title']) ? trim((string)$notice['title']) : '';
                if($nTitle !== ''){
                    $this->db->like('msg', $nTitle);
                    $this->db->delete('notifications');
                }
                echo json_encode(array('status'=>1,'msg'=>$this->lang->line('ltr_deleted_msg')), JSON_UNESCAPED_SLASHES);
            }else{
                echo json_encode(array('status'=>0,'msg'=>'Delete failed'), JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    function multi_delete_notice(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $ids = json_decode($this->input->post('ids', TRUE), true);
            if(empty($ids) || !is_array($ids)){
                echo json_encode(array('status'=>0,'msg'=>'No notices selected'), JSON_UNESCAPED_SLASHES);
                return;
            }

            $uid = (int)$this->session->userdata('uid');
            $role = $this->session->userdata('role');
            $deleted_any = false;
            foreach($ids as $notice_id){
                $notice_id = (int)$notice_id;
                if($notice_id <= 0){
                    continue;
                }
                $notice = $this->db_model->select_data('*','notices use index (id)', array('id'=>$notice_id), 1);
                if(empty($notice)){
                    continue;
                }
                $notice = $notice[0];
                if($role != 1 && (int)$notice['admin_id'] !== $uid){
                    continue;
                }
                $this->db_model->delete_data('notices', array('id'=>$notice_id));
                $deleted_any = true;
            }

            if($deleted_any){
                echo json_encode(array('status'=>1,'msg'=>$this->lang->line('ltr_deleted_msg')), JSON_UNESCAPED_SLASHES);
            }else{
                echo json_encode(array('status'=>0,'msg'=>'No notices deleted'), JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    /********   Notice Manage End   ********/
    /********   Vacancy Manage Start   ********/

    // function vacancy_table(){
    //     if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
    //         $post = $this->input->post(NULL,TRUE);
    //         $get = $this->input->get(NULL,TRUE);
    //         if(isset($post['length']) && $post['length']>0){
    //             if(isset($post['start']) && !empty($post['start'])){
    //                 $limit = array($post['length'],$post['start']);
    //                 $count = $post['start']+1;
    //             }else{ 
    //                 $limit = array($post['length'],0);
    //                 $count = 1;
    //             }
    //         }else{
    //             $limit = '';
    //             $count = 1;
    //         }
    
    //         if($post['search']['value'] != ''){
    //             $like = array('title',$post['search']['value']);
    //             $or_like = array(array('description',$post['search']['value']));
    //         }else{
    //         $like = ''; 
    //         $or_like = ''; 
    //         }
    
    //         if($this->session->userdata('role') == 1){
    //             $cond = array('admin_id'=>$this->session->userdata('uid'));
    //         }else{
    //             $cond = array('admin_id'=>$this->session->userdata('admin_id'));
    //         }
            
    
    //         $vacancy = $this->db_model->select_data('*','vacancy use index (id)',$cond,$limit,array('id','desc'),$like,'','',$or_like);
    
    //         if(!empty($vacancy)){
    //             $role = $this->session->userdata('role');
    //             if($role == '1'){  
    //                 $profile = 'admin';
    //             }
    
    //             foreach($vacancy as $vac){
    //                 if($vac['status'] == 1){
    //                     $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$vac['id'].'" data-table ="vacancy" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
    //                 }else{
    //                     $statusDrop = '<div class="admin_tbl_status_wrap">
    //                 <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$vac['id'].'" data-table ="vacancy" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
    //                 }
                    
    //                 $descriptionWord =$this->readMoreWord($vac['description'],$this->lang->line('ltr_description'));
    //                 if($this->session->userdata('role') == 1){
    //                     $file ="'".$vac['files']."'";
    //                     $action = '<p class="actions_wrap"><a class="edit_vacancy btn_edit" title="Edit" data-id="'.$vac['id'].'" data-img='.$file.'><i class="fa fa-edit""></i></a><a class="deleteData btn_delete" title="Delete" data-id="'.$vac['id'].'" data-table="vacancy"><i class="fa fa-trash"></i></a>
    //                     <a class="showinPopData btn_view" title="View" data-id="'.$vac['id'].'" data-table="vacancy"><i class="fa fa-eye"></i></a></p>';
    
    //                     $dataarray[] = array(
    //                         '<input type="checkbox" class="checkOneRow" value="'.$vac['id'].'">',
    //                         $count,
    //                         $vac['title'],
    //                         '<p class="descParaCls">'.$descriptionWord.'</p>',
    //                         date('d-m-Y',strtotime($vac['start_date'])),
    //                         date('d-m-Y',strtotime($vac['last_date'])),
    //                         $vac['mode'],
    //                         $statusDrop,
    //                         $action
    //                     ); 
    //                 }else{
    
    //                     $action = '<p class="actions_wrap"><a class="showinPopData btn_view" title="View" data-id="'.$vac['id'].'" data-table="vacancy"><i class="fa fa-eye"></i></a></p>';
    
    //                     $dataarray[] = array(
    //                         $count,
    //                         $vac['title'],
    //                         '<p class="descParaCls">'.$descriptionWord.'</p>',
    //                         date('d-m-Y',strtotime($vac['start_date'])),
    //                         date('d-m-Y',strtotime($vac['last_date'])),
    //                         $vac['mode'],
    //                         $action
    //                     ); 
    //                 }
    
    //                 $count++;
    //             }
    
    //             $recordsTotal = $this->db_model->countAll('vacancy use index (id)',$cond,'','',$like,'','',$or_like);
    
    //             $output = array(
    //                 "draw" => $post['draw'],
    //                 "recordsTotal" => $recordsTotal,
    //                 "recordsFiltered" => $recordsTotal,
    //                 "data" => $dataarray,
    //             );
    
    //         }else{
    //             $output = array(
    //                 "draw" => $post['draw'],
    //                 "recordsTotal" => 0,
    //                 "recordsFiltered" => 0,
    //                 "data" => array(),
    //             );
    //         }
    //         echo json_encode($output,JSON_UNESCAPED_SLASHES);
    //     }else{
    //         echo $this->lang->line('ltr_not_allowed_msg');
    //     } 
    // }
    function vacancy_table(){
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
                $like = array('title',$post['search']['value']);
                $or_like = array(array('description',$post['search']['value']));
            }else{
            $like = ''; 
            $or_like = ''; 
            }
            if(isset($get['admin'])){
                if($get['admin']!=''){   
                    $like = array('admin_id',$get['admin']); 
                }
            }
            if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){  
               $cond = '';
           }else if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 0){
                $cond = array('admin_id'=>$this->session->userdata('uid'));
            }else{
                $cond = array('admin_id'=>$this->session->userdata('admin_id'));
            }
            
    
            $vacancy = $this->db_model->select_data('*','vacancy use index (id)',$cond,$limit,array('id','desc'),$like,'','',$or_like);
    
            if(!empty($vacancy)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }
                //$files = json_decode($fileData[0]['files'],true);
                        
                foreach($vacancy as $vac){
                    $files = json_decode($vac['files'],true);
                    foreach($files as $file){
                            $ext = pathinfo(base_url('uploads/vacancy/'.$file))['extension'];
                            if($ext == 'jpg' || $ext == 'png' || $ext == 'jpeg'){
                                $html = base_url('uploads/images/'.$file);
                            }else if($ext == 'pdf'){
                              $html = base_url('uploads/vacancy/'.$file);
                            }else{
                                $html = base_url('uploads/vacancy/'.$file);
                            }
                        }
                    if($vac['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$vac['id'].'" data-table ="vacancy" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$vac['id'].'" data-table ="vacancy" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }                    
                    $descriptionWord =$this->readMoreWord($vac['description'],$this->lang->line('ltr_description'));
                    if($this->session->userdata('role') == 1){
                        $file ="'".$vac['files']."'";                                            
                        $action = '<p class="actions_wrap"><a class="edit_vacancy btn_edit" title="Edit" data-id="'.$vac['id'].'" data-img='.$file.'><i class="fa fa-edit""></i></a><a class="deleteData btn_delete" title="Delete" data-id="'.$vac['id'].'" data-table="vacancy"><i class="fa fa-trash"></i></a>
                        <a class="showinPopData1 btn_view" title="View" data-id="'.$vac['id'].'" href="'.base_url('Admin_profile/file_view/').$vac['id'].'" target="_blank" data-url="'.$html.'"><i class="fa fa-eye"></i></a></p>';
                        $name = $this->db_model->select_data('admin_id,admin_id','users use index (id)',array('id'=>$vac['admin_id']),1);
                        // print_r($name);
                         if($name){
                             if($name[0]['admin_id']==1 && $name[0]['admin_id'] == 1)
                             {
                                 $added_by= $name[0]['name']."  (Super Admin) ";
                             }else{
                                 $added_by = $name[0]['name']."  (Sub-Admin)";
                             }
                         // $added_by = $name[0]['name'];
                         }else{
                             $added_by = '';
                         }
                        $dataarray[] = array(
                            '<input type="checkbox" class="checkOneRow" value="'.$vac['id'].'">',
                            $count,
                            $vac['title'],
                            '<p class="descParaCls">'.$descriptionWord.'</p>',
                            date('d-m-Y',strtotime($vac['start_date'])),
                            date('d-m-Y',strtotime($vac['last_date'])),
                            $vac['mode'],
                            $statusDrop,
                            $action,
                            $added_by
                        ); 
                    }else{
                        $action = '<p class="actions_wrap"><a class="showinPopData1 btn_view" title="View" data-id="'.$vac['id'].'" href="'.base_url('Student_profile/file_view/').$vac['id'].'" target="_blank" data-url="'.$html.'"><i class="fa fa-eye"></i></a></p>';
                        /*$action = '<p class="actions_wrap"><a class="showinPopData btn_view " title="View" data-id="'.$vac['id'].'" data-table="vacancy"><i class="fa fa-eye"></i></a></p>';*/
    
                        $dataarray[] = array(
                            $count,
                            $vac['title'],
                            '<p class="descParaCls">'.$descriptionWord.'</p>',
                            date('d-m-Y',strtotime($vac['start_date'])),
                            date('d-m-Y',strtotime($vac['last_date'])),
                            $vac['mode'],
                            $action,
                            $added_by
                        ); 
                    }
    
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('vacancy use index (id)',$cond,'','',$like,'','',$or_like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    function add_vacancy(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('title',TRUE))){
                $data_arr = $this->input->post(NULL,TRUE);
             
                //file upload
                
                $file_names = array();
                
                if(isset($_FILES) && !empty($_FILES['files']['name'][0])){
                    $fileArray = $_FILES;
                    $count = count($_FILES['files']['name']);
                    unset($_FILES['files']);
                    
                    
                    $arr = [];
                    $totalFiles = [];
                    for($i=0;$i<$count;$i++){
                            
                        $arr['name'] = $fileArray['files']['name'][$i];
                        $arr['type'] = $fileArray['files']['type'][$i];
                        $arr['tmp_name'] = $fileArray['files']['tmp_name'][$i];
                        $arr['error'] = $fileArray['files']['error'][$i];
                        $arr['size'] = $fileArray['files']['size'][$i];
                        
                        $_FILES['newfile_'.$i] = $arr;
                
                        $config['upload_path'] = 'uploads/vacancy'; 
                        $config['allowed_types'] = 'jpg|jpeg|png|docx|doc|pdf';
                        $config['max_size'] = '0';
                
                        $this->load->library('upload',$config); 
                    
                        if($this->upload->do_upload('newfile_'.$i)){
                            $uploadData = $this->upload->data();
                            $filename = $uploadData['file_name'];
                            $totalFiles[] = $filename;
                        }else{
                            $resp = array('status'=>'0', 'msg' => $this->upload->display_errors());
                            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                            die();
                        }
                    }  
                    $data_arr['files'] = json_encode($totalFiles);
                }
            unset($data_arr['id']);
                $data_arr['admin_id'] = $this->session->userdata('uid');
                $data_arr['start_date'] = date('Y-m-d',strtotime($data_arr['start_date']));
                $data_arr['last_date'] = date('Y-m-d',strtotime($data_arr['last_date']));
                $data_arr['status'] = 1;
                $data_arr['added_at'] = date('Y-m-d H:i:s');
                $data_arr = $this->security->xss_clean($data_arr);
               // print_r($data_arr);
                $ins = $this->db_model->insert_data('vacancy',$data_arr);
                if($ins==true){
                    
                     $data['batch_id'] = '';
                        $data['notification_type'] = "Vacancy";
                        $data['msg'] = 'New Upcoming Exam Added';
                        $data['url'] = 'student/vacancy';
                        $data['time'] = date('Y-m-d H:i:s');
                        $data['seen_by'] = '';
                       
                        $vacancy_not = $this->db_model->insert_data('notifications',$data);     
                     
                    
                    $resp = array('status'=>1,'msg'=> $this->lang->line('ltr_vacancy_added_msg'));
                    $title =$this->lang->line('ltr_upcoming_exams');
                    $where ="exam";
                    $batch_id='';
                    if(!empty($where)){
                        $this->push_notification_android($batch_id='',$title,$where);
                    }
                }else{
                    $resp = array('status'=>0);
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            } 
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
    function edit_vacancy(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('title',TRUE))){
                $data_arr = $this->input->post(NULL,TRUE);
             
                //file upload
                
                $file_names = array();
                
                if(isset($_FILES) && !empty($_FILES['files']['name'][0])){
                    $fileArray = $_FILES;
                    $count = count($_FILES['files']['name']);
                    unset($_FILES['files']);
                    
                    $arr = [];
                    $totalFiles = [];
                    for($i=0;$i<$count;$i++){
                            
                        $arr['name'] = $fileArray['files']['name'][$i];
                        $arr['type'] = $fileArray['files']['type'][$i];
                        $arr['tmp_name'] = $fileArray['files']['tmp_name'][$i];
                        $arr['error'] = $fileArray['files']['error'][$i];
                        $arr['size'] = $fileArray['files']['size'][$i];
                        
                        $_FILES['newfile_'.$i] = $arr;
                
                        $config['upload_path'] = 'uploads/vacancy'; 
                        $config['allowed_types'] = 'jpg|jpeg|png|docx|doc|pdf';
                        $config['max_size'] = '0';
                
                        $this->load->library('upload',$config); 
                    
                        if($this->upload->do_upload('newfile_'.$i)){
                            $uploadData = $this->upload->data();
                            $filename = $uploadData['file_name'];
                            $totalFiles[] = $filename;
                        }else{
                            $resp = array('status'=>'0', 'msg' => $this->upload->display_errors());
                            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                            die();
                        }
                    }  
                    $data_arr['files'] = json_encode($totalFiles);
                }
            
                $data_arr['admin_id'] = $this->session->userdata('uid');
                $data_arr['start_date'] = date('Y-m-d',strtotime($data_arr['start_date']));
                $data_arr['last_date'] = date('Y-m-d',strtotime($data_arr['last_date']));
               
                $data_arr['added_at'] = date('Y-m-d H:i:s');
                $data_arr = $this->security->xss_clean($data_arr);
                $id = $data_arr['id'];
                unset($data_arr['id']);
               
                $ins = $this->db_model->update_data_limit('vacancy',$data_arr,array('id'=>$id),1);
                if($ins==true){
                    $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_vacancy_updated_msg'));
                }else{
                    $resp = array('status'=>0);
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            } 
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
    function showinPopData(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('id',TRUE))){
                $fileData = $this->db_model->select_data('*','vacancy use index (id)',array('id'=>$this->input->post('id',TRUE)),1);
                
                if(!empty($fileData)){
                    $html = '<div class="gallery_maindiv">
                        <div class="gallery row">';
                    
                    if(!empty($fileData[0]['files'])){
                        $files = json_decode($fileData[0]['files'],true);
                        foreach($files as $file){
                            $ext = pathinfo(base_url('uploads/vacancy/'.$file))['extension'];
                            if($ext == 'jpg' || $ext == 'png' || $ext == 'jpeg'){
                                $html .= '<div class="col-lg-3 col-md-4 col-sm-3 vacancy_dataShow">
                                            <a href="'.base_url('uploads/vacancy/'.$file).'" target="_blank">
                                                <img src="'.base_url('uploads/vacancy/'.$file).'"  width="100" height="100" alt="" />
                                            </a>
                                        </div>';
                            }else if($ext == 'pdf'){
                                $html .= '<div class="col-lg-3 col-md-4 col-sm-3 vacancy_dataShow">
                                            <a href="'.base_url('uploads/vacancy/'.$file).'" target="_blank">
                                                <img src="'.base_url('assets/images/pdf-icon.png').'"  width="100" height="100" alt="" />
                                            </a>
                                        </div>';
                            }else{
                                $html .= '<div class="col-lg-3 col-md-4 col-sm-3 vacancy_dataShow">
                                            <a href="'.base_url('uploads/vacancy/'.$file).'" target="_blank">
                                                <img src="'.base_url('assets/images/doc_img.png').'"  width="100" height="100" alt="" />
                                            </a>
                                        </div>';
                            }
                        }
                    }else{
                        $html .= '<div class="col-lg-12 col-md-12 col-sm-12 vacancy_dataShow text-center">
                                           No file Available
                                        </div>';
                    }
                }
                $html .= '</div></div>';
                $resp = array('status'=>1,'html'=>$html);
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    /********   Vacancy Manage End   ********/
    /********   Video Manage Start   ********/
    // MOVED -> VideoAjax::video_edit_manger() -- see VideoAjax.php
    public function video_edit_manger(){ /* stub - handled by VideoAjax via routes.php */ }
    // MOVED -> VideoAjax::video_table() -- see VideoAjax.php
    function video_table(){ /* stub - handled by VideoAjax via routes.php */ }
    // MOVED -> VideoAjax::add_video() -- see VideoAjax.php
    function add_video(){ /* stub - handled by VideoAjax via routes.php */ }


    // MOVED -> SubjectAjax::resolve_subject_label($subject_value) -- see SubjectAjax.php
    private function resolve_subject_label($subject_value){ /* stub - handled by SubjectAjax via routes.php */ }

    // MOVED -> BatchAjax::resolve_batch_label($batch_value) -- see BatchAjax.php
    private function resolve_batch_label($batch_value){ /* stub - handled by BatchAjax via routes.php */ }
    /********   Video Manage End   ********/
    /********   Teacher Manage Start  ********/

    function teacher_table(){
        
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
            $get = $this->input->get(NULL,TRUE);
            $super = $this->session->userdata('super_admin');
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
       
            if(isset($post['search']['value']) && $post['search']['value'] != ''){
                $like = array('name',$post['search']['value']);
            }else{
               $like = ''; 
            }
            if(isset($get['admin'])){
                if($get['admin']!=''){   
                    $like = array('admin_id',$get['admin']); 
                }
            }
            $cond = array('role'=>3);
    
            $teachers = $this->db_model->select_data('*','users use index (id)',$cond,$limit,array('id','desc'),$like,'','');
             
            if(!empty($teachers)){
                
                foreach($teachers as $teach){
                    
                  $name = $this->db_model->select_data('*','users use index (id)',array('id'=>$teach['admin_id']),1);
                    // print_r($name);
                     if($name){
                         if($name[0]['admin_id']==1 && $name[0]['super_admin'] == 1)
                         {
                             $added_by= $name[0]['name']."  (Super Admin) ";
                         }else if($name[0]['admin_id']==1 && $name[0]['super_admin'] == 0){
                             $added_by = $name[0]['name']."  (Sub-Admin)";
                         }
                      // $added_by = $name[0]['name'];
                     }else{
                         $added_by = '';
                     }
                    $sub_dec = json_decode($teach['teach_subject'], true);
                    $sub_str = is_array($sub_dec) ? implode(',', $sub_dec) : (string)$teach['teach_subject'];
                    $access_str = html_escape($teach['access'] ?: '{}');
                    $action = '<div class="actions_wrap_dot">
                    <span class="tbl_action_drop" >
                        <svg xmlns="https://www.w3.org/2000/svg" width="15px" height="4px">
        				<path fill-rule="evenodd" fill="rgb(77 74 129)" d="M13.031,4.000 C11.944,4.000 11.062,3.104 11.062,2.000 C11.062,0.895 11.944,-0.000 13.031,-0.000 C14.119,-0.000 15.000,0.895 15.000,2.000 C15.000,3.104 14.119,4.000 13.031,4.000 ZM7.500,4.000 C6.413,4.000 5.531,3.104 5.531,2.000 C5.531,0.895 6.413,-0.000 7.500,-0.000 C8.587,-0.000 9.469,0.895 9.469,2.000 C9.469,3.104 8.587,4.000 7.500,4.000 ZM1.969,4.000 C0.881,4.000 -0.000,3.104 -0.000,2.000 C-0.000,0.895 0.881,-0.000 1.969,-0.000 C3.056,-0.000 3.937,0.895 3.937,2.000 C3.937,3.104 3.056,4.000 1.969,4.000 Z"></path>
        				</svg>
        				<ul class="tbl_action_ul">
        				    
        				    <li>
        				        <a href="'.base_url('admin/teacher-progress/').$teach['id'].'">
        				            <span class="action_drop_icon">
        				                <i class="icofont-paper"></i>
        				            </span>
        				             '.$this->lang->line('ltr_progress').'
        				        </a>
        				    </li>
        				    <li>
        				        <a href="'.base_url('admin/teacher-academic-record/').$teach['id'].'">
        				            <span class="action_drop_icon">
        				                <i class="icofont-bars"></i>
        				            </span>'.$this->lang->line('ltr_academic_record').'
        				        </a>
        				    </li>
        				    <li>
        				        <a href="'.base_url().'admin/teacher-notice/'.$teach['id'].'">
        				            <span class="action_drop_icon">
        				                <i class="fas fa-bell"></i>
        				            </span>
        				            '.$this->lang->line('ltr_notice').'
        				        </a>
        				    </li>
        				    <li>
        				        <a href="javascript:void(0);" class="edit_teacher" title="Edit" data-id="'.$teach['id'].'" data-name="'.html_escape($teach['name']).'" data-email="'.html_escape($teach['email']).'" data-education="'.html_escape($teach['teach_education']).'" data-gender="'.html_escape($teach['teach_gender']).'" data-subject="'.html_escape($sub_str).'" data-access="'.html_escape($access_str).'" data-img="'.html_escape($teach['teach_image']).'">
        				            <span class="action_drop_icon">
        				                <i class="fa fa-edit"></i>
        				            </span>
        				            '.$this->lang->line('ltr_edit').'
        				        </a>
        				    </li>
        				    <li>
        				        <a  class="deleteData" title="Delete" data-id="'.$teach['id'].'" data-table="users" href="javascript:void(0);">
        				            <span class="action_drop_icon">
        				                <i class="fa fa-trash"></i>
        				            </span>
        				            '.$this->lang->line('ltr_delete').'
        				        </a>
        				    </li>
        				</ul>
                    </span>
                 </div>';
        
                    $statusDrop = '<select data-id="'.$teach['id'].'" data-table ="users" class="form-control changeStatus datatableSelect">
                        <option value="1" '.(($teach['status'] == 1) ? 'selected':'').'>'.$this->lang->line('ltr_active').'</option>
                        <option value="0" '.(($teach['status'] == 0) ? 'selected':'').'>'.$this->lang->line('ltr_inactive').'</option>
                    </select> ';
                    
                    if($teach['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$teach['id'].'" data-table ="users" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$teach['id'].'" data-table ="users" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                    $image = '<img src="'.nexedu_profile_avatar_url().'" title="'.html_escape($teach['name']).'" class="view_large_image">';
    
                    $newSubj = $newBatch = '';
                    
                    if(!empty($teach['teach_batch'])){
                        $decodedB = json_decode($teach['teach_batch'], true);
                        $batch_arr = is_array($decodedB) ? $decodedB : array_filter(explode(',', $teach['teach_batch']));
                        $batch_str = implode(',', array_filter(array_map('intval', $batch_arr)));
                        if(!empty($batch_str)){
                            $batches = $this->db_model->select_data('batch_name','batches use index (id)',"id in ($batch_str)");
                            $batch = [];
                            if(!empty($batches)){
                                for($i=0; $i<count($batches); $i++){
                                    $batch[$i] = $batches[$i]['batch_name'];
                                }
                            }
                            $newBatch = implode(', ',$batch);
                        }
                    }
                    
                    if(!empty($teach['teach_subject'])){
                        $decodedS = json_decode($teach['teach_subject'], true);
                        $subject_array = is_array($decodedS) ? $decodedS : array_filter(explode(',', $teach['teach_subject']));
                        $teach_subject_string = implode(",", array_filter(array_map('intval', $subject_array)));
                        if(!empty($teach_subject_string)){
                            $subjects = $this->db_model->select_data('subject_name','subjects use index (id)',"id in ($teach_subject_string)");
                            $subject = [];
                            if(!empty($subjects)){
                                for($i=0; $i<count($subjects); $i++){
                                    $subject[$i] = $subjects[$i]['subject_name'];
                                }
                            }
                            $newSubj = implode(', ',$subject);
                        }
                    }
                    
                    $dataarray[] = array(
                        '<input type="checkbox" class="checkOneRow" value="'.$teach['id'].'">',
                                $count,
                                $image.$teach['name'],
                                '<p class="email">'.$teach['email'].'</p>',
                                $teach['teach_education'],
                                $teach['teach_gender'],
                                $newBatch,
                                $newSubj,
                                $statusDrop,
                                $action,
                                $added_by
                            ); 
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('users use index (id)',$cond,'','',$like,'','');
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    function add_teacher(){
     
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('name',TRUE))){
                $data_arr = $this->input->post(NULL,TRUE);
                if(!empty($this->input->post('teacher_id',TRUE))){
                    $id = (int) $data_arr['teacher_id'];
                    $previousTeacherImage = '';
                    $uploadedTeacherImage = '';
                    if(!empty($data_arr['password'])){
                        $data_arr['password'] = md5($data_arr['password']);
                    }else{
                        unset($data_arr['password']);
                    }
    
                    if(isset($_FILES['teach_image']) && !empty($_FILES['teach_image']['name'])){
                        $previousTeacher = $this->db->select('teach_image')->get_where('users', array('id' => $id), 1)->row_array();
                        $previousTeacherImage = !empty($previousTeacher['teach_image']) ? (string) $previousTeacher['teach_image'] : '';
                        $image = $this->upload_media($_FILES,'uploads/teachers/','teach_image');
                        if(is_array($image)){
                            $resp = array('status'=>'2', 'msg' => $image['msg']);
                            die();
                        }else{
                            $data_arr['teach_image'] = $image;
                            $uploadedTeacherImage = $image;
                        }
                    }
    
                    unset($data_arr['teacher_id']);
                    $data_arr['teach_subject'] = json_encode($data_arr['teach_subject']);
                        $data_arr['admin_id'] =$this->session->userdata('uid') ;
                        $access_data['academics'] = $this->input->post('academics',TRUE);
                        $access_data['live_class'] = $this->input->post('live_class',TRUE);
                        $access_data['notice'] = $this->input->post('notice',TRUE);
                        $access_data['assignment'] = $this->input->post('assignment',TRUE);
                        $access_data['extraclasses'] = '0';
                        $access_data['doubtsask'] = '0';
                        $access_data['video_lecture'] = $this->input->post('video_lecture',TRUE);
                        $access_data['question_manager'] = $this->input->post('question_manager',TRUE);
                        $access_data['course_content'] = $this->input->post('course_content',TRUE);
                        $access_data['student_leave'] = '0';
                        $access_data['student_manage'] = $this->input->post('student_manage',TRUE);
                        $access_data['exam'] = $this->input->post('exam',TRUE);
                       
                        $data_arr['access'] = json_encode($access_data);
                        
                        unset($data_arr['academics']);
                        unset($data_arr['live_class']);
                        unset($data_arr['notice']);
                        unset($data_arr['assignment']);
                        unset($data_arr['extraclasses']);
                        unset($data_arr['doubtsask']);
                        unset($data_arr['video_lecture']);
                        unset($data_arr['course_content']);
                        unset($data_arr['question_manager']);
                        unset($data_arr['exam']);
                        unset($data_arr['student_leave']);
                        unset($data_arr['student_manage']);
                        
                    $data_arr = $this->security->xss_clean($data_arr);
                    $ins = $this->db_model->update_data_limit('users',$data_arr,array('id'=>$id),1);
                    if($ins==true){
                        if($uploadedTeacherImage !== ''){
                            $this->_finalize_profile_image_replacement(
                                'teacher', $id, 'teachers', $previousTeacherImage, $uploadedTeacherImage
                            );
                        }
                        $resp = array('status'=>1,'msg'=>'Teacher updated sucessfully.');
                    }else{
                        $this->_discard_unsaved_upload('teachers', $uploadedTeacherImage);
                        $resp = array('status'=>0);
                    }
                }else{
                    $prevData =  $this->db_model->select_data('id','users use index (id)',array('email'=>$data_arr['email'],'role'=>3),1);
                    $prevDataStu =  $this->db_model->select_data('id','students use index (id)',array('email'=>$data_arr['email'],'admin_id'=>$this->session->userdata('uid')),1);
                    if(empty($prevData) && empty($prevDataStu)){
                        $uploadedTeacherImage = '';
                        unset($data_arr['teacher_id']);
                        $data_arr['parent_id'] = $this->session->userdata('uid');   
                        $data_arr['password'] = md5($data_arr['password']); 
                        $data_arr['teach_subject'] = json_encode($data_arr['teach_subject']);
                        $data_arr['role'] = 3;
                        $data_arr['status'] = 1;
                        $data_arr['admin_id'] =$this->session->userdata('uid') ;
                        if(isset($_FILES['teach_image']) && !empty($_FILES['teach_image']['name'])){
                            $image = $this->upload_media($_FILES,'uploads/teachers/','teach_image');
                            if(is_array($image)){
                                $resp = array('status'=>'2', 'msg' => $image['msg']);
                                die();
                            }else{
                                $data_arr['teach_image'] = $image;
                                $uploadedTeacherImage = $image;
                            }
                        }
                        
                        // $access_data['academics'] = $this->input->post('academics',TRUE);
                        $access_data['live_class'] = $this->input->post('live_class',TRUE);
                        $access_data['notice'] = $this->input->post('notice',TRUE);
                        $access_data['assignment'] = $this->input->post('assignment',TRUE);
                        $access_data['extraclasses'] = '0';
                        $access_data['doubtsask'] = '0';
                        $access_data['video_lecture'] = $this->input->post('video_lecture',TRUE);
                        $access_data['course_content'] = $this->input->post('course_content',TRUE);
                        $access_data['question_manager'] = $this->input->post('question_manager',TRUE);
                        $access_data['student_leave'] = '0';
                        $access_data['student_manage'] = $this->input->post('student_manage',TRUE);
                        $access_data['exam'] = $this->input->post('exam',TRUE);
                       
                        $data_arr['access'] = json_encode($access_data);
                        
                        // unset($data_arr['academics']);
                        unset($data_arr['live_class']);
                        unset($data_arr['notice']);
                        unset($data_arr['assignment']);
                        unset($data_arr['extraclasses']);
                        unset($data_arr['doubtsask']);
                        unset($data_arr['video_lecture']);
                        unset($data_arr['course_content']);
                        unset($data_arr['question_manager']);
                        unset($data_arr['exam']);
                        unset($data_arr['student_leave']);
                        unset($data_arr['student_manage']);
                       
                        $data_arr = $this->security->xss_clean($data_arr);
                        
                        $ins = $this->db_model->insert_data('users',$data_arr);               
                        if($ins==true){
                            if($uploadedTeacherImage !== ''){
                                $this->_finalize_profile_image_replacement(
                                    'teacher', (int) $ins, 'teachers', '', $uploadedTeacherImage
                                );
                            }
                            $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_teacher_added_msg'));
                        }else{
                            $this->_discard_unsaved_upload('teachers', $uploadedTeacherImage);
                            $resp = array('status'=>0);
                        }
                    }else{
                        $resp = array('status'=>2,'msg'=> $this->lang->line('ltr_email_already_msg'));
                    }
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            } 
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }
 
    // function add_teacher(){
      
    //     if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
    //         if(!empty($this->input->post('name',TRUE))){
    //             $data_arr = $this->input->post(NULL,TRUE);
    //             if(!empty($this->input->post('teacher_id',TRUE))){
    //                 if(!empty($data_arr['password'])){
    //                     $data_arr1['password'] = md5($data_arr['password']);
    //                 }else{
    //                     unset($data_arr1['password']);
    //                 }
    
    //                 if(isset($_FILES['teach_image']) && !empty($_FILES['teach_image']['name'])){
    //                     $image = $this->upload_media($_FILES,'uploads/teachers/','teach_image');
    //                     if(is_array($image)){
    //                         $resp = array('status'=>'2', 'msg' => $image['msg']);
    //                         die();
    //                     }else{
    //                         $data_arr1['teach_image'] = $image;
    //                     }
    //                 }
                    
                    
    //                 unset($data_arr['teacher_id']);
    //                 $data_arr['teach_subject'] = json_encode($data_arr['teach_subject']);
                    
    //                     $access_data['academics'] = $this->input->post('academics',TRUE);
    //                     $access_data['live_class'] = $this->input->post('live_class',TRUE);
    //                     $access_data['notice'] = $this->input->post('notice',TRUE);
    //                     $access_data['assignment'] = $this->input->post('assignment',TRUE);
    //                     $access_data['extraclasses'] = $this->input->post('extraclasses',TRUE);
    //                     $access_data['doubtsask'] = $this->input->post('doubtsask',TRUE);
    //                     $access_data['video_lecture'] = $this->input->post('video_lecture',TRUE);
    //                     $access_data['question_manager'] = $this->input->post('question_manager',TRUE);
    //                     $access_data['course_content'] = $this->input->post('course_content',TRUE);
    //                     $access_data['manage_s_leave'] = $this->input->post('student_leave',TRUE); 
    //                     $access_data['exam'] = $this->input->post('exam',TRUE);
                       
    //                     $data_arr1['access'] = json_encode($access_data);
                        
    //                     unset($data_arr['academics']);
    //                     unset($data_arr['live_class']);
    //                     unset($data_arr['notice']);
    //                     unset($data_arr['assignment']);
    //                     unset($data_arr['extraclasses']);
    //                     unset($data_arr['doubtsask']);
    //                     unset($data_arr['video_lecture']);
    //                     unset($data_arr['course_content']);
    //                     unset($data_arr['question_manager']);
    //                     unset($data_arr['exam']);
    //                     unset($data_arr['manage_s_leave']);
    //                     $data_arr1['name']  = $data_arr['name'];
    //                     $data_arr1['teach_gender']  = $data_arr['teach_gender'];
    //                     $data_arr1['email']  = $data_arr['email'];
    //                     $data_arr1['teach_education']  = $data_arr['teach_education'];
    //                     $data_arr1['password']  = $data_arr['password'];
    //                     $data_arr1['teach_subject']  = $data_arr['teach_subject'];                         
    //                     $id =$data_arr1['teacher_id'] =$data_arr['teacher_id'];
              
    //                 $data_arr = $this->security->xss_clean($data_arr1);
    //                         print_r($data_arr['teacher_id'] );
    //                die();
    //                 $ins = $this->db_model->update_data_limit('users',$data_arr,array('id'=>$id),1);
    //                 if($ins==true){
    //                     $resp = array('status'=>1,'msg'=>'Teacher updated sucessfully.');
    //                 }else{
    //                     $resp = array('status'=>0);
    //                 }
    //             }else{
    //                 $prevData =  $this->db_model->select_data('id','users use index (id)',array('email'=>$data_arr['email'],'role'=>3),1);
    //                 $prevDataStu =  $this->db_model->select_data('id','students use index (id)',array('email'=>$data_arr['email'],'admin_id'=>$this->session->userdata('uid')),1);
    //                 if(empty($prevData) && empty($prevDataStu)){
    //                     unset($data_arr['teacher_id']);
    //                     $data_arr['parent_id'] = $this->session->userdata('uid');   
    //                     $data_arr['password'] = md5($data_arr['password']); 
    //                     $data_arr['teach_subject'] = json_encode($data_arr['teach_subject']);
    //                     $data_arr['role'] = 3;
    //                     $data_arr['status'] = 1;
    
    //                     if(isset($_FILES['teach_image']) && !empty($_FILES['teach_image']['name'])){
    //                         $image = $this->upload_media($_FILES,'uploads/teachers/','teach_image');
    //                         if(is_array($image)){
    //                             $resp = array('status'=>'2', 'msg' => $image['msg']);
    //                             die();
    //                         }else{
    //                             $data_arr['teach_image'] = $image;
    //                         }
    //                     }
                        
    //                     $access_data['academics'] = $this->input->post('academics',TRUE);
    //                     $access_data['live_class'] = $this->input->post('live_class',TRUE);
    //                     $access_data['notice'] = $this->input->post('notice',TRUE);
    //                     $access_data['assignment'] = $this->input->post('assignment',TRUE);
    //                     $access_data['extraclasses'] = $this->input->post('extraclasses',TRUE);
    //                     $access_data['doubtsask'] = $this->input->post('doubtsask',TRUE);
    //                     $access_data['video_lecture'] = $this->input->post('video_lecture',TRUE);
    //                     $access_data['course_content'] = $this->input->post('course_content',TRUE);
    //                     $access_data['question_manager'] = $this->input->post('question_manager',TRUE);
    //                      $access_data['manage_s_leave'] = $this->input->post('student_leave',TRUE); 
    //                     $access_data['exam'] = $this->input->post('exam',TRUE);
                       
    //                     $data_arr['access'] = json_encode($access_data);
                        
    //                     unset($data_arr['academics']);
    //                     unset($data_arr['live_class']);
    //                     unset($data_arr['notice']);
    //                     unset($data_arr['assignment']);
    //                     unset($data_arr['extraclasses']);
    //                     unset($data_arr['doubtsask']);
    //                     unset($data_arr['video_lecture']);
    //                     unset($data_arr['course_content']);
    //                     unset($data_arr['question_manager']);
    //                     unset($data_arr['exam']);
    //                      unset($data_arr['manage_s_leave']);
                       
    //                     $data_arr = $this->security->xss_clean($data_arr);
    //                     $ins = $this->db_model->insert_data('users',$data_arr);               
    //                     if($ins==true){
    //                         $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_teacher_added_msg'));
    //                     }else{
    //                         $resp = array('status'=>0);
    //                     }
    //                 }else{
    //                     $resp = array('status'=>2,'msg'=> $this->lang->line('ltr_email_already_msg'));
    //                 }
    //             }
    //             echo json_encode($resp,JSON_UNESCAPED_SLASHES);
    //         } 
    //     }else{
    //         echo $this->lang->line('ltr_not_allowed_msg');
    //     }
    // } 
    function extraclass_table(){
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
                $like = array('description',$post['search']['value']);
            }else{
               $like = ''; 
            }
    
            if($this->session->userdata('role')==1 && $this->session->userdata('super_admin')==1){
                $cond = "";
            }else  if($this->session->userdata('role')==1 && $this->session->userdata('super_admin')==0){
                 $cond = array('admin_id'=>$this->session->userdata('uid'));
            }else{
                $cond = array('admin_id'=>$this->session->userdata('admin_id'),'teacher_id'=>$this->session->userdata('uid'));
            }
            if(isset($get['teacher']) || isset($get['status'])){
                if($get['teacher']!='' && $get['status']!=''){
                    $cond['status'] = $get['status'];   
                    $cond['teacher_id'] = $get['teacher'];
                }else if($get['teacher']!=''){
                    $cond['teacher_id'] = $get['teacher'];
                }else if($get['status']!=''){
                    $cond['status'] = $get['status'];
                }
            }
    
            $classes = $this->db_model->select_data('*','extra_classes use index (id)',$cond,$limit,array('id','desc'),$like,'','');
            if(!empty($classes)){
                
                foreach($classes as $cls){
                   $descriptionWord =$this->readMoreWord($cls['description'], $this->lang->line('ltr_description'));
                    $teacher =  $this->db_model->select_data('name','users use index (id)', array('id'=>$cls['teacher_id']),1)[0]['name'];
                  $d="'".$cls['batch_id']."'";
                    if($this->session->userdata('role')==1){
                        $action = '<p class="actions_wrap"><a class="edit_extraclass btn_edit" title="Edit" data-id="'.$cls['id'].'" data-teacher="'.$cls['teacher_id'].'" data-batch='.$d.'><i class="fa fa-edit"></i></a>
                            <a class="deleteData btn_delete" title="Delete" data-id="'.$cls['id'].'" data-table="extra_classes"><i class="fa fa-trash"></i></a></p>';
                            if($cls['status']=="Complete"){
                                $complete_date=date('d-m-Y h:i A',strtotime($cls['completed_date_time']));
                            }else{
                                $complete_date="";
                            }
                        $dataarray[] = array(
                            '<input type="checkbox" class="checkOneRow" value="'.$cls['id'].'">',
                            $count,
                            date('d-m-Y',strtotime($cls['date'])),
                            date('h:i A',strtotime($cls['start_time'])).' - '.date('h:i A',strtotime($cls['end_time'])),
                            '<p class="descParaCls">'.$descriptionWord.'</p>',
                            $teacher,
                            $cls['status'],
                            $complete_date,
                            $action
                            
                        ); 
                    }else{
                        if($cls['date'] == date('Y-m-d') && $cls['status'] == 'Incomplete'){
                            $statusDrop = '<input type="checkbox" value="Complete" data-id="'.$cls['id'].'" class="extraClsCmplete">Mark as Complete';
                           
                        }else{
                            $statusDrop = '<p class="button_disbled_cursor actions_wrap"><a class="btn_edit"><i class="fa fa-edit disabled"></i></a>
                            <a class="btn_delete"><i class="fa fa-trash disabled"></i></a></p>';
                        }           
                        if($cls['status']=="Complete"){
                                $complete_date=date('d-m-Y h:i A',strtotime($cls['completed_date_time']));
                            }else{
                                $complete_date="";
                            }
                        $dataarray[] = array(
                            $count,
                            date('d-m-Y',strtotime($cls['date'])),
                            date('h:i A',strtotime($cls['start_time'])).' - '.date('h:i A',strtotime($cls['end_time'])),
                            '<p class="descParaCls">'.$descriptionWord.'</p>',
                            $cls['status'],
                            $complete_date,
                            $statusDrop,
                        ); 
                    }
    
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('extra_classes use index (id)',$cond,'','',$like,'','');
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    function add_extracls(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('date',TRUE))){
                $data_arr = $this->input->post(NULL,TRUE);
                //print_r($this->input->post(NULL,TRUE));
                if(!empty($this->input->post('edit_id',TRUE))){
                    $id = $data_arr['edit_id'];
                    unset($data_arr['edit_id']);
                    $data_arr['batch_id']=json_encode($data_arr['batch_id']);
                    $data_arr['date'] = date('Y-m-d',strtotime($data_arr['date']));
                    $data_arr['start_time'] = date('H:i:s',strtotime($data_arr['start_time']));
                    $data_arr['end_time'] = date('H:i:s',strtotime($data_arr['end_time']));
                    $data_arr['added_at'] = date('Y-m-d H:i:s'); 
                    
                    $start_time =$data_arr['start_time'];
                    $end_time =$data_arr['end_time'];
                    $date = $data_arr['date'];
                    $idt = $this->input->post('teacher_id');
                    $cond = "(start_time <= CAST('$start_time' AS time) AND end_time >= CAST('end_time' AS time)) AND date = '$date' AND teacher_id = '$idt' AND id !='$id'";
                    $sem_time_teacher = $this->db_model->select_data('id','extra_classes use index (id)', $cond,1);
                    if((strtotime($data_arr['start_time'])) ==(strtotime($data_arr['end_time']))){
                        $resp = array('status'=>3);
                    }else{
                        if(empty($sem_time_teacher)){
                            $data_arr = $this->security->xss_clean($data_arr);
                            $ins = $this->db_model->update_data_limit('extra_classes',$data_arr,array('id'=>$id),1);
                            if($ins==true){
                                $resp = array('status'=>1,'msg'=>'Class updated sucessfully.');
                            }else{
                                $resp = array('status'=>0);
                            }
                        }else{
                            $resp = array('status'=>2);
                        }
                    }
                }else{
                    unset($data_arr['edit_id']);
                    $batch_aray= $this->input->post('batch_id[]');
                    $batch_id=implode(",",$batch_aray);
                    $data_arr['batch_id']=json_encode($data_arr['batch_id']);
                    $data_arr['admin_id'] = $this->session->userdata('uid');
                    $data_arr['date'] = date('Y-m-d',strtotime($data_arr['date']));
                    $data_arr['start_time'] = date('H:i:s',strtotime($data_arr['start_time']));
                    $data_arr['end_time'] = date('H:i:s',strtotime($data_arr['end_time'])); 
                    $data_arr['status'] = 'Incomplete';
                    $data_arr['added_at'] = date('Y-m-d H:i:s');
                    
                    $start_time =$data_arr['start_time'];
                    $end_time =$data_arr['end_time'];
                    $date = $data_arr['date'];
                    $id = $this->input->post('teacher_id');
                    $cond = "(start_time <= CAST('$start_time' AS time) AND end_time >= CAST('end_time' AS time)) AND date = '$date' AND teacher_id = '$id'";
                    $sem_time_teacher = $this->db_model->select_data('id','extra_classes use index (id)', $cond,1);
                    if((strtotime($data_arr['start_time'])) ==(strtotime($data_arr['end_time']))){
                        $resp = array('status'=>3,'data'=> $batch_id);
                    }else{
                        if(empty($sem_time_teacher)){
                            $data_arr = $this->security->xss_clean($data_arr);
                            $ins = $this->db_model->insert_data('extra_classes',$data_arr);  
                            
                            if($ins==true){
                                $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_class_updated_msg'));
                                $title ="View extra class";
                                $where ="extraclasses";
                                
                            $data['batch_id'] = $batch_id;
                            $data['notification_type'] =  'Extra-class';
                            $data['msg'] = 'New ExtraClass Added';
                            $data['url'] = 'student/extra-classes';
                            $data['time'] = date('Y-m-d H:i:s');
                            $data['seen_by'] = '';
                            $student_data = $this->db_model->select_data('id','students', array('batch_id'=> $data['batch_id'],'status'=>'1'));
                                for($i=0;$i<count($student_data);$i++){
                                    $data['student_id'] = $student_data[$i]['id'];
                                    $extra_not = $this->db_model->insert_data('notifications',$data);     
                      }
                                if(!empty($batch_id)){
                                    $this->push_notification_android($batch_id,$title,$where);
                                }
                            }else{
                                $resp = array('status'=>0,'data'=> $batch_id);
                            }
                        }else{
                            $resp = array('status'=>2,'data'=> $batch_id);
                        }
                    }
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            } 
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    function change_extraCls_status(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('id',TRUE))){
                $ins = $this->db_model->update_Data_limit('extra_classes',$this->security->xss_clean(array('status'=>'Complete','completed_date_time'=>date('Y-m-d H:i:s'))),array('id'=>$this->input->post('id',TRUE)));
                if($ins){
                    $resp = array('status'=>1);
                }else{
                    $resp = array('status'=>0);
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    /********   Teacher Manage End   ********/
    /********   Exam Manage Start   ********/

    // function exam_table(){
    //     if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
    //         $post = $this->input->post(NULL,TRUE);
    //         $get = $this->input->get(NULL,TRUE);
    //         if(isset($post['length']) && $post['length']>0){
    //             if(isset($post['start']) && !empty($post['start'])){
    //                 $limit = array($post['length'],$post['start']);
    //                 $count = $post['start']+1;
    //             }else{ 
    //                 $limit = array($post['length'],0);
    //                 $count = 1;
    //             }
    //         }else{
    //             $limit = '';
    //             $count = 1;
    //         }
        
    //         if($post['search']['value'] != ''){
    //             $like = array('name',$post['search']['value']);
    //         }else{
    //           $like = ''; 
    //         }
    //         if(isset($get['admin'])){
    //             if($get['admin']!=''){   
    //                 $like = array('admin_id',$get['admin']); 
    //             }
    //         }
              
    //         if($this->session->userdata('role')==1){
    //             $cond = array('admin_id'=>$this->session->userdata('uid'));
    //             //  $cond ="";
    //             //  $btchcond ="";
    //             $btchcond = array('admin_id'=>$this->session->userdata('uid'));
    //         }else {
    //             $cond = array('admin_id'=>$this->session->userdata('uid'),'batch_id'=>$this->session->userdata('batch_id'));
    //              $admin_id = $this->session->userdata('admin_id');
    //             $batch_id = $this->session->userdata('batch_id');
    //             // if(!empty($batch_id)){
    //             //     $cond = "admin_id = $admin_id AND batch_id in ($batch_id)";
    //             // }
    //             $btchcond = "admin_id = $admin_id AND id in ($batch_id)";
    //         }
            
    //         $all_exams = $this->db_model->select_data('*','exams use index (id)',$cond,$limit,array('id','desc'),$like,'','');
    //         // if(!empty($cond)){
    //         //     $all_exams = $this->db_model->select_data('*','exams use index (id)',$cond,$limit,array('id','desc'),$like,'','');
    //         // }else{
    //         //     $all_exams = '';
    //         // }

    //         if(!empty($all_exams)){
    //             $batch_array = $this->db_model->select_data('id,batch_name','batches use index (id)',$btchcond);
                  
    //             foreach($all_exams as $exam){
                    
    //                 if($exam['status'] == 1){
    //                     $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$exam['id'].'" data-table ="exams" data-status ="0" href="javascript:;"> Active </a></div>';
    //                 }else{
    //                     $statusDrop = '<div class="admin_tbl_status_wrap">
    //                 <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$exam['id'].'" data-table ="exams" data-status ="1" href="javascript:;"> Inactive </a></div>';
    //                 }
                    
    //                 $batchData = '';
    //                 if(!empty($batch_array)){
    //                     foreach($batch_array as $batch){
    //                         if($exam['batch_id'] == $batch['id']){
                                
    //                             $batchData = $batch['batch_name'];
    //                         }
    //                     }
    //                 }   
    
    //                 $date = '';
    //                 if($exam['mock_sheduled_date'] != '0000-00-00'){
    //                     $date = date('d-m-Y',strtotime($exam['mock_sheduled_date']));
    //                 }
    //                 $time = '';
    //                 if($exam['mock_sheduled_time'] != '00:00:00'){
    //                     $time = date('h:i A',strtotime($exam['mock_sheduled_time']));
    //                 }

    //                 $added_Data = $this->db_model->select_data('*','users use index (id)',array('id'=>$exam['added_by']));
                   
    //                 // print_r($added_Data);
    //                 if($added_Data){
    //                  if($added_Data[0]['admin_id']==1 && $added_Data[0]['super_admin'] == 1)
    //                  {
    //                      $added_by= $added_Data[0]['name']."  (Super Admin) ";
    //                  }else if($added_Data[0]['admin_id']==1 && $added_Data[0]['super_admin'] == 0 && $added_Data[0]['role'] == 1){
    //                      $added_by = $added_Data[0]['name']."  (Sub-Admin)";
    //                  }else{
    //                      $added_by = $added_Data[0]['name']."  (Teacher)";
    //                  }
    //                  // $added_by = $name[0]['name'];
    //                  }else{
    //                      $added_by = '';
    //                  }
				// 	$mockkp = $this->lang->line('ltr_mock_test_paper');
				// 	$prakkp = $this->lang->line('ltr_practice_paper');
    //                 if($this->session->userdata('role')==1){
    //                 //   if($_SESSION['admin_id']!=$exam['added_by']){
    //                     $action = '<p class="actions_wrap"><a href="'.base_url('admin/view-paper/'.$exam['id']).'" target="_blank" class="btn_view" title="View"><i class="fa fa-eye"></i></a>
    //                     <a class="deleteData btn_delete" title="Delete" data-id="'.$exam['id'].'" data-table="exams"><i class="fa fa-trash"></i></a></p>';
    //                     if($exam['format'] == 1){
    //                         $format ="Shuffle";
    //                     }else{
    //                         $format ="Fix";
    //                     }
                        
    //                     $dataarray[] = array(
    //                         '<input type="checkbox" class="checkOneRow" value="'.$exam['id'].'">',
    //                         $count,
    //                         (($exam['type'] == 1)?$mockkp:$prakkp),
    //                         $exam['name'],
    //                         $exam['total_question'],
    //                         $exam['time_duration'],
    //                         $format,
    //                         $batchData,
    //                         $date,
    //                         $time,
    //                         $added_by,
    //                         //$statusDrop,
    //                         $action
    //                     ); 
    //                 }else{
    //                 //   print_r($_SESSION);
    //                   print_r($exam['added_by']);
    //                     if($exam['added_by'] == $this->session->userdata('admin_id')){
    //                         $action = '<p class="actions_wrap"><a href="'.base_url('teacher/view-paper/'.$exam['id']).'" target="_blank" class="btn_view" title="View"><i class="fa fa-eye"></i></a>
    //                         <a class="deleteData btn_delete" title="Delete" data-id="'.$exam['id'].'" data-table="exams"><i class="fa fa-trash"></i></a></p>';
    //                         if($exam['format'] == 1){
    //                         $format ="Shuffle";
    //                         }else{
    //                             $format ="Fix";
    //                         }
    //                         $batchData = $batchData;
    //                         $statusDrop = $statusDrop;
    //                     }else{
    //                         $action = '<p class="actions_wrap"><a href="'.base_url('teacher/view-paper/'.$exam['id']).'" target="_blank" class="btn_view" title="View"><i class="fa fa-eye"></i></a></p>';

    //                         if($exam['format'] == 1){
    //                         $format ="Shuffle";
    //                         }else{
    //                             $format ="Fix";
    //                         }
    //                         $batchData =$batchData;
				// 			$ac = $this->lang->line('ltr_active');
				// 		    $iac = $this->lang->line('ltr_inactive');
    //                         $statusDrop = (($exam['status'] == 1) ? $ac:$iac);
    //                     }
                        
    
    //                     $dataarray[] = array(
    //                         $count,
    //                         (($exam['type'] == 1)? $mockkp :$prakkp),
    //                         $exam['name'],
    //                         $exam['total_question'],
    //                         $exam['time_duration'],
    //                         $format,
    //                         $batchData,
    //                         $date,
    //                         $time,
    //                         $added_by,
    //                         //$statusDrop,
    //                         $action
    //                     ); 
    //                 }
    
    //                 $count++;
    //             }
    //             $recordsTotal = $this->db_model->countAll('exams use index (id)',$cond,'','',$like,'','');
    //             // if($cond)
    //             //     $recordsTotal = $this->db_model->countAll('exams use index (id)',$cond,'','',$like,'','');
    //             // else
    //             //     $recordsTotal = 0;
    
    //             $output = array(
    //                 "draw" => $post['draw'],
    //                 "recordsTotal" => $recordsTotal,
    //                 "recordsFiltered" => $recordsTotal,
    //                 "data" => $dataarray,
    //             );
    
    //         }else{
    //             $output = array(
    //                 "draw" => $post['draw'],
    //                 "recordsTotal" => 0,
    //                 "recordsFiltered" => 0,
    //                 "data" => array(),
    //             );
    //         }
    //         echo json_encode($output,JSON_UNESCAPED_SLASHES);
    //     }else{
    //         echo $this->lang->line('ltr_not_allowed_msg');
    //     } 
    // }
  function exam_table(){
    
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
                $like = array('name',$post['search']['value']);
            }else{
               $like = ''; 
            }
            if(isset($get['admin'])){
                if($get['admin']!=''){   
                    $like = array('admin_id',$get['admin']); 
                }
            }
            if($this->session->userdata('role')==1 &&  $this->session->userdata('super_admin')==1){
                $cond = "";
                $btchcond = "";
            }else if($this->session->userdata('admin_id')==1 &&  $this->session->userdata('super_admin')==0){
                $cond = "";
                $btchcond = "";
                 
            }else{
                $admin_id = $this->session->userdata('uid');
                $batch_id = $this->session->userdata('batch_id');
                if(!empty($batch_id)){
                //$cond = "admin_id = $admin_id AND batch_id in ($batch_id)";
                $cond = array('admin_id'=> $this->session->userdata('admin_id'),'batch_id'=> $this->session->userdata('batch_id'));
                }
                $btchcond = "admin_id = $admin_id AND id in ($batch_id)";
            }
            // print_r($cond);die;
            // die();
            $all_exams = $this->db_model->select_data('*','exams use index (id)',$cond,$limit,array('id','desc'),$like,'','');
              
            
            $super_a_id = $this->session->userdata('super_admin');
            if(!empty($all_exams)){
                $this->load->helper(array('test_platform','exam_sections'));
                nexedu_test_platform_ensure_schema($this->db);
                $folder_name_by_id = array();
                $folder_ids_needed = array();
                foreach($all_exams as $ex){
                    if(isset($ex['folder_id']) && (int)$ex['folder_id'] > 0){
                        $folder_ids_needed[] = (int)$ex['folder_id'];
                    }
                }
                $folder_ids_needed = array_unique($folder_ids_needed);
                if(!empty($folder_ids_needed)){
                    $fin = implode(',', $folder_ids_needed);
                    $fnrows = $this->db_model->custom_slect_query("SELECT id,name FROM test_folders WHERE id IN (".$fin.")");
                    if(!empty($fnrows)){
                        foreach($fnrows as $fn){
                            $folder_name_by_id[(int)$fn['id']] = $fn['name'];
                        }
                    }
                }

                $mock_exam_ids = array();
                $practice_exam_ids = array();
                foreach ($all_exams as $_ex) {
                    if ((int)$_ex['type'] === 1) {
                        $mock_exam_ids[] = (int)$_ex['id'];
                    } else {
                        $practice_exam_ids[] = (int)$_ex['id'];
                    }
                }
                $attempt_map = nexedu_exam_attempt_counts($this->db, $mock_exam_ids, $practice_exam_ids);

                $exam_batch_map = array();
                $exam_ids_for_junction = array_unique(array_map(function($x){
                    return (int)$x['id'];
                }, $all_exams));
                if(!empty($exam_ids_for_junction)){
                    $eids_in = implode(',', $exam_ids_for_junction);
                    $eb_rows = $this->db_model->custom_slect_query("SELECT exam_id, batch_id FROM exam_batches WHERE exam_id IN (".$eids_in.")");
                    if(!empty($eb_rows)){
                        foreach($eb_rows as $eb){
                            $eid = (int)$eb['exam_id'];
                            if(!isset($exam_batch_map[$eid])){
                                $exam_batch_map[$eid] = array();
                            }
                            $exam_batch_map[$eid][] = (int)$eb['batch_id'];
                        }
                    }
                }

                $batch_array = $this->db_model->select_data('id,batch_name','batches use index (id)',$btchcond);
                  
                foreach($all_exams as $exam){
                    
                    if($exam['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$exam['id'].'" data-table ="exams" data-status ="0" href="javascript:;"> Active </a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$exam['id'].'" data-table ="exams" data-status ="1" href="javascript:;"> Inactive </a></div>';
                    }
                    
                    $batchData = '';
                    $bids_for_exam = array();
                    if(!empty($exam_batch_map[(int)$exam['id']])){
                        $bids_for_exam = $exam_batch_map[(int)$exam['id']];
                    }
                    if(isset($exam['batch_id']) && (int)$exam['batch_id'] > 0){
                        array_unshift($bids_for_exam, (int)$exam['batch_id']);
                    }
                    $bids_for_exam = array_values(array_unique(array_filter($bids_for_exam)));
                    $name_parts = array();
                    if(!empty($batch_array) && !empty($bids_for_exam)){
                        foreach($bids_for_exam as $bid){
                            foreach($batch_array as $batch){
                                if((int)$batch['id'] === (int)$bid){
                                    $name_parts[] = $batch['batch_name'];
                                    break;
                                }
                            }
                        }
                    }
                    $batchData = implode(', ', $name_parts);   
    
                    $date = '';
                    if($exam['mock_sheduled_date'] != '0000-00-00'){
                        $date = date('d-m-Y',strtotime($exam['mock_sheduled_date']));
                    }
                    $time = '';
                    if($exam['mock_sheduled_time'] != '00:00:00'){
                        $time = date('h:i A',strtotime($exam['mock_sheduled_time']));
                    }

                    $added_Data = $this->db_model->select_data('*','users use index (id)',array('id'=>$exam['added_by']));
                    
                    if($added_Data){
                        if($added_Data[0]['admin_id']==1 && $added_Data[0]['super_admin'] == 1)
                        {
                            $added_by= $added_Data[0]['name']."  (Super Admin) ";
                        }else if($added_Data[0]['admin_id']==1 && $added_Data[0]['super_admin'] == 0 && $added_Data[0]['role'] == 1){
                             $added_by = $added_Data[0]['name']."  (Sub-Admin)";
                        }else{
                            $added_by = $added_Data[0]['name']."  (Teacher)";
                        }
                        // $added_by = $name[0]['name'];
                    }else{
                        $added_by = '';
                    }
                    
					$mockkp = $this->lang->line('ltr_mock_test_paper');
					$prakkp = $this->lang->line('ltr_practice_paper');

                    $folderCell = 'Ã¢â‚¬â€';
                    if(isset($exam['folder_id']) && (int)$exam['folder_id'] > 0 && isset($folder_name_by_id[(int)$exam['folder_id']])){
                        $folderCell = html_escape($folder_name_by_id[(int)$exam['folder_id']]);
                    }
                    $sectionsCell = html_escape(nexedu_exam_sections_summary(isset($exam['sections_json']) ? $exam['sections_json'] : ''));
                    $attemptsCell = isset($attempt_map[(int)$exam['id']]) ? (int)$attempt_map[(int)$exam['id']] : 0;
					
                    if($this->session->userdata('super_admin')==1 && $this->session->userdata('role')==1){
                       if($this->session->userdata('uid')==$exam['admin_id'] && $this->session->userdata('role')==1){
                            $action = '<p class="actions_wrap">
                            <a class="edit_paper_manage  ml-2 " title="Edit" data-id="'.$exam['id'].'"><i class="fa fa-edit" ></i></a>
                            <a href="'.base_url('admin/view-paper/'.$exam['id']).'" target="_blank" class="btn_view" title="View"><i class="fa fa-eye"></i></a>
                            <a href="javascript:void(0)" class="exam_leaderboard_btn ml-2 btn_view" title="Top scorers" data-paper-id="'.$exam['id'].'" data-exam-type="'.$exam['type'].'"><i class="fa fa-trophy"></i></a>
                            <a class="deleteData btn_delete" title="Delete" data-id="'.$exam['id'].'" data-table="exams"><i class="fa fa-trash"></i></a></p>';
                       }else{
                            $action = '<p class="actions_wrap"><a class=" ml-2" title="Edit disabled" data-id="'.$exam['id'].'"><i class="fa fa-edit disabled" ></i></a><a href="'.base_url('admin/view-paper/'.$exam['id']).'" target="_blank" class="btn_view" title="View"><i class="fa fa-eye"></i></a>
                            <a href="javascript:void(0)" class="exam_leaderboard_btn ml-2 btn_view" title="Top scorers" data-paper-id="'.$exam['id'].'" data-exam-type="'.$exam['type'].'"><i class="fa fa-trophy"></i></a>
                            <a class="btn_delete disabled" title="Delete" data-id="'.$exam['id'].'" data-table="exams"><i class="fa fa-trash disabled"></i></a></p>';
                       }
                       
                        if($exam['format'] == 1){
                            $format ="Shuffle";
                        }else{
                            $format ="Fix";
                        }
                        
                        $dataarray[] = array(
                            '<input type="checkbox" class="checkOneRow" value="'.$exam['id'].'">',
                             $count,
                            (($exam['type'] == 1)?$mockkp:$prakkp),
                            $batchData,
                            $folderCell,
                            $exam['name'],
                            $exam['total_question'],
                            $exam['time_duration'],
                            $exam['total_marks'],
                            $exam['marking_parcent'],
                            $sectionsCell,
                            $attemptsCell,
                            $date,
                            $time,
                            $format,
                            $added_by,
                            //$statusDrop,
                            $action
                        ); 
                       
                    }else{ 
                       
                        if($exam['added_by'] == $this->session->userdata('uid') && $this->session->userdata('role')==3){
                            $action = '<p class="actions_wrap">
                            <a class="edit_paper_manage  ml-2 " title="Edit" data-id="'.$exam['id'].'"><i class="fa fa-edit" ></i></a>
                            <a href="'.base_url('teacher/view-paper/'.$exam['id']).'" target="_blank" class="btn_view" title="View"><i class="fa fa-eye"></i></a>
                            <a href="javascript:void(0)" class="exam_leaderboard_btn ml-2 btn_view" title="Top scorers" data-paper-id="'.$exam['id'].'" data-exam-type="'.$exam['type'].'"><i class="fa fa-trophy"></i></a>
                            <a class="deleteData btn_delete" title="Delete" data-id="'.$exam['id'].'" data-table="exams"><i class="fa fa-trash"></i></a>
                            </p>';
                            if($exam['format'] == 1){
                            $format ="Shuffle";
                            }else{
                                $format ="Fix";
                            }
                            $batchData = $batchData;
                            $statusDrop = $statusDrop;
                        }else{
                            $action = '<p class="actions_wrap"><a href="'.base_url('teacher/view-paper/'.$exam['id']).'" target="_blank" class="btn_view" title="View"><i class="fa fa-eye"></i></a>
                            <a href="javascript:void(0)" class="exam_leaderboard_btn ml-2 btn_view" title="Top scorers" data-paper-id="'.$exam['id'].'" data-exam-type="'.$exam['type'].'"><i class="fa fa-trophy"></i></a></p>';

                            if($exam['format'] == 1){
                            $format ="Shuffle";
                            }else{
                                $format ="Fix";
                            }
                            $batchData =$batchData;
							$ac = $this->lang->line('ltr_active');
						    $iac = $this->lang->line('ltr_inactive');
                            $statusDrop = (($exam['status'] == 1) ? $ac:$iac);
                        }
                          $dataarray[] = array(
                            // '<input type="checkbox" class="checkOneRow" value="'.$exam['id'].'">',
                            $count,
                            (($exam['type'] == 1)? $mockkp :$prakkp),
                            $batchData,
                            $folderCell,
                            $exam['name'],
                            $exam['total_question'],
                            $exam['time_duration'],
                            $exam['total_marks'],
                            $exam['marking_parcent'],
                            $sectionsCell,
                            $attemptsCell,
                            $date,
                            $time,
                            $format,
                            $added_by,
                            $action
                        ); 
                  
                    }
    
                    $count++;
                }
                $recordsTotal = $this->db_model->countAll('exams use index (id)',$cond,'','',$like,'','');
                // if($cond)
                //     $recordsTotal = $this->db_model->countAll('exams use index (id)',$cond,'','',$like,'','');
                // else
                //     $recordsTotal = 0;
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    function add_exam_paper(){
        echo json_encode(array(
            'status' => 0,
            'msg' => 'Legacy MCQ flow removed. MCQ V2 will be rebuilt from scratch.'
        ), JSON_UNESCAPED_SLASHES);
        return;
        if($this->nexedu_allow_test_folder_request()){
            if(!empty($this->input->post('name',TRUE))){
                $data_arr = $this->input->post(NULL,TRUE);
                // Run ALL schema migrations before any insert
                $this->nex_ensure_all_exam_schemas();
                // Disable db_debug so SQL errors return JSON instead of HTML
                $prev_db_debug = $this->db->db_debug;
                $this->db->db_debug = false;
                $batch_ids_norm = exam_batch_normalize_ids_from_input($this);
                if(empty($batch_ids_norm)){
                    $this->db->db_debug = $prev_db_debug;
                    echo json_encode(array('status'=>0,'msg'=>'Please select at least one batch.'),JSON_UNESCAPED_SLASHES);
                    return;
                }
           
                $question_marks = [];
                foreach(json_decode($_POST['question_ids']) as $value){
                    $prevData_question = $this->db_model->select_data('id,question_mask','questions use index (id)',array('id'=>$value),1);
                    array_push($question_marks,$prevData_question[0]['question_mask']);
                }
                foreach ($question_marks as $key=>$value){
                    $data_arr1['total_marks'] +=$question_marks[$key];
                     
                }
                $data_arr1['total_question'] = $data_arr['total_question'];
                $data_arr1['type'] = $data_arr['type'];
                $data_arr1['name'] = $data_arr['name'];
                $data_arr1['time_duration'] = $data_arr['time_duration'];
                $data_arr1['batch_id'] = $batch_ids_norm[0];
                $data_arr1['subject_id'] = (int)$this->input->post('subject_id',TRUE);
                $data_arr1['marking_parcent'] = $data_arr['marking_parcent'];
                $data_arr1['question_ids'] = $data_arr['question_ids'];
                $qcount_for_sec = isset($data_arr1['total_question']) ? (int)$data_arr1['total_question'] : 0;
                $sec_json = exam_sections_sanitize_post_json($this->input->post('sections_json', false), $qcount_for_sec);
                if ($sec_json !== null) {
                    $data_arr1['sections_json'] = $sec_json;
                }
                
                if($this->session->userdata('role')==1)
                    $data_arr1['admin_id'] = $this->session->userdata('uid');
                else
                    $data_arr1['admin_id'] = $this->session->userdata('admin_id');

                if($this->input->post('type',TRUE) == 1){
                    $data_arr1['mock_sheduled_date'] = date('Y-m-d',strtotime($data_arr['mock_sheduled_date']));
                    $data_arr1['mock_sheduled_time'] = date('H:i:s',strtotime($data_arr['mock_sheduled_time']));
                  
                    $admin_id = $this->session->userdata('uid');        
                    
                    $cond = array('type'=>$this->input->post('type',TRUE),'mock_sheduled_date'=>$data_arr['mock_sheduled_date'],'mock_sheduled_time'=>$data_arr['mock_sheduled_time'],'batch_id'=>$batch_ids_norm[0],'admin_id'=>$admin_id,'status'=>1);
    
                    $prevData = $this->db_model->select_data('id','exams use index (id)',$cond,1);
                }else{
                    $data_arr1['mock_sheduled_date'] = '';
                    $data_arr1['mock_sheduled_time'] = '';
                    $prevData = array();
                }
                $ngmks = isset($_POST['negative_marking'])?$_POST['negative_marking'] : '';
                if($ngmks=='on'){
                    $data_arr1['marking_parcent'] = "0";
                }else if($_POST['negative_marking']==1 && $_POST['marking_parcent']!=""){
                    $data_arr1['marking_parcent'] =  $_POST['marking_parcent'];
                }else{
                    $data_arr1['marking_parcent'] ="0.25";
                }
            
                $data_arr1['status'] = 1;
                $data_arr1['format'] = 1;
                $data_arr1['added_at'] = date('Y-m-d H:i:s');
                
                $data_arr1['added_by'] = $this->session->userdata('uid');
                $topic_id = $this->resolve_exam_topic_id_from_post_data($data_arr, $data_arr1['batch_id'], (int)$data_arr1['subject_id']);
                $data_arr1['topic_id'] = $topic_id;
                if(!$this->require_exam_topic_id_or_fail($topic_id)){
                    $this->db->db_debug = $prev_db_debug;
                    return;
                }
                $this->load->helper('exam_advanced');
                $adv_ins = nexedu_exam_advanced_from_post($this);
                $data_arr1['shuffle_options'] = $adv_ins['shuffle_options'];
                $data_arr1['max_attempts'] = $adv_ins['max_attempts'];
                $data_arr1['show_exam_review'] = $adv_ins['show_exam_review'];
                $data_arr1['passing_percent'] = $adv_ins['passing_percent'];
                if($this->session->userdata('role') == 1){
                    $profile = 'admin';
                }else{
                    $profile = 'teacher';
                }
                if(empty($prevData)){
                    $ins = $this->db_model->insert_data('exams',$data_arr1);
                    $inserted_exam_id = (int)$ins;
                    if($inserted_exam_id <= 0){
                        $dbErr = $this->db->error();
                        $this->db->db_debug = $prev_db_debug;
                        $hint = (!empty($dbErr['message'])) ? ' DB: '.$dbErr['message'] : '';
                        echo json_encode(array('status'=>0,'msg'=>'Unable to create test.'.$hint),JSON_UNESCAPED_SLASHES);
                        return;
                    }
                    // Insert succeeded
                    if($this->input->post('subject_id',TRUE) != ''){
                        $this->upsert_exam_meta($inserted_exam_id, (int)$this->input->post('subject_id',TRUE), 'mcq');
                    }
                    exam_batch_sync($this->db, $this->db_model, $inserted_exam_id, $batch_ids_norm);
                    $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_paper_added_msg'),'url'=>base_url($profile.'/create-paper'));
                    $paper_type = $this->input->post('type',TRUE);
                    if($paper_type == 1){
                        $title = $this->lang->line('ltr_view_mock_paper');
                        $where = 'mock_test';
                        foreach($batch_ids_norm as $batch_id){
                            $notif = array('batch_id'=>$batch_id,'notification_type'=>'Exam','msg'=>'New Mock Paper Added','url'=>'student/mock-paper','time'=>date('Y-m-d H:i:s'),'seen_by'=>'');
                            $student_data = $this->db_model->select_data('id','students',array('batch_id'=>$batch_id,'status'=>'1'));
                            foreach((array)$student_data as $stu){
                                $notif['student_id'] = $stu['id'];
                                $this->db_model->insert_data('notifications',$notif);
                            }
                        }
                    }else{
                        $title = $this->lang->line('ltr_view_practice_paper');
                        $where = 'practice';
                        foreach($batch_ids_norm as $batch_id){
                            $notif = array('batch_id'=>$batch_id,'notification_type'=>'Exam','msg'=>'New Practice Paper Added','url'=>'student/practice-paper','time'=>date('Y-m-d H:i:s'));
                            $student_data = $this->db_model->select_data('id','students',array('batch_id'=>$batch_id,'status'=>'1'));
                            foreach((array)$student_data as $stu){
                                $notif['student_id'] = $stu['id'];
                                $this->db_model->insert_data('notifications',$notif);
                            }
                        }
                    }
                    foreach($batch_ids_norm as $batch_id){
                        if(!empty($batch_id)){
                            $this->push_notification_android($batch_id,$title,$where);
                        }
                    }
                }else{
                    $resp = array('status'=>2,'msg'=>$this->lang->line('ltr_add_paper_already_msg'));
                }
                $this->db->db_debug = $prev_db_debug;
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            } 
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    function create_mcq_test_from_excel(){
        echo json_encode(array(
            'status' => 0,
            'msg' => 'Legacy MCQ flow removed. MCQ V2 will be rebuilt from scratch.'
        ), JSON_UNESCAPED_SLASHES);
        return;
        if($this->nexedu_allow_test_folder_request()){
            // Run ALL schema migrations; disable db_debug so errors return JSON not HTML
            $this->nex_ensure_all_exam_schemas();
            $prev_db_debug = $this->db->db_debug;
            $this->db->db_debug = false;
            $batch_ids_norm = exam_batch_normalize_ids_from_input($this);
            if(empty($this->input->post('name',TRUE)) || empty($batch_ids_norm) || empty($this->input->post('subject_id',TRUE)) || empty($_FILES['result_file']['name'])){
                $this->db->db_debug = $prev_db_debug;
                echo json_encode(array('status'=>0,'msg'=>'Please fill all required fields.'),JSON_UNESCAPED_SLASHES);
                return;
            }
            if(!isset($_FILES['result_file']) || !is_array($_FILES['result_file'])){
                $this->db->db_debug = $prev_db_debug;
                echo json_encode(array('status'=>0,'msg'=>'Excel file not received.'),JSON_UNESCAPED_SLASHES);
                return;
            }
            if(isset($_FILES['result_file']['error']) && (int)$_FILES['result_file']['error'] !== UPLOAD_ERR_OK){
                $uerr = (int)$_FILES['result_file']['error'];
                $umsg = 'File upload failed.';
                if($uerr === UPLOAD_ERR_INI_SIZE || $uerr === UPLOAD_ERR_FORM_SIZE){
                    $umsg = 'Excel file is too large.';
                }elseif($uerr === UPLOAD_ERR_PARTIAL){
                    $umsg = 'Excel upload was interrupted. Please try again.';
                }elseif($uerr === UPLOAD_ERR_NO_FILE){
                    $umsg = 'Please select an Excel file.';
                }
                $this->db->db_debug = $prev_db_debug;
                echo json_encode(array('status'=>0,'msg'=>$umsg),JSON_UNESCAPED_SLASHES);
                return;
            }

            $subject_id = (int)$this->input->post('subject_id',TRUE);
            $chapter_id = $this->ensure_general_chapter($subject_id);
            if($chapter_id <= 0){
                $this->db->db_debug = $prev_db_debug;
                echo json_encode(array('status'=>0,'msg'=>'Unable to map chapter for selected subject.'),JSON_UNESCAPED_SLASHES);
                return;
            }

            $file_info = pathinfo($_FILES['result_file']['name']);
            $file_directory = 'uploads/excel/';
            $extension = isset($file_info['extension']) ? strtolower($file_info['extension']) : '';
            $new_file_name = date('d-m-Y').'-'.rand(100000,999999).'.'.$extension;
            if(!in_array($extension, array('xlsx','xls'), true)){
                $this->db->db_debug = $prev_db_debug;
                echo json_encode(array('status'=>0,'msg'=>'Only .xlsx or .xls file is allowed.'),JSON_UNESCAPED_SLASHES);
                return;
            }
            if(!is_dir($file_directory)){
                @mkdir($file_directory, 0777, true);
            }
            if(!is_dir($file_directory)){
                $this->db->db_debug = $prev_db_debug;
                echo json_encode(array('status'=>0,'msg'=>'Upload directory is missing.'),JSON_UNESCAPED_SLASHES);
                return;
            }
            if(!move_uploaded_file($_FILES['result_file']['tmp_name'], $file_directory.$new_file_name)){
                $this->db->db_debug = $prev_db_debug;
                echo json_encode(array('status'=>0,'msg'=>'Unable to upload file.'),JSON_UNESCAPED_SLASHES);
                return;
            }

            $sheet_data = array();
            try{
                require_once APPPATH.'third_party/phpexcel/PHPExcel.php';
                $file_type = PHPExcel_IOFactory::identify($file_directory.$new_file_name);
                $objReader = PHPExcel_IOFactory::createReader($file_type);
                $objPHPExcel = $objReader->load($file_directory.$new_file_name);
                $sheet_data = $objPHPExcel->getActiveSheet()->toArray(null,true,true,true);
                array_shift($sheet_data);
            }catch(Throwable $e){
                @unlink($file_directory.$new_file_name);
                log_message('error', 'create_mcq_test_from_excel Excel parse: '.$e->getMessage());
                $this->db->db_debug = $prev_db_debug;
                echo json_encode(array(
                    'status'=>0,
                    'msg'=>'Could not read the Excel file. Use the downloaded MCQ template (.xlsx), save as Excel workbook, and try again.'
                ),JSON_UNESCAPED_SLASHES);
                return;
            }

            $question_ids = array();
            $question_ids_accum = array();
            $sections_builder = array();
            $current_section_label = '';
            $total_marks = 0;
            $admin_id = $this->get_admin_id_for_current_user();
            $added_by = (int)$this->session->userdata('uid');
            $resolve_answer_code = function($correctRaw, $optA, $optB, $optC, $optD){
                $raw = trim((string)$correctRaw);
                if($raw === ''){
                    return '';
                }
                $up = strtoupper($raw);
                $clean = preg_replace('/[^A-Z0-9]/', '', $up);
                $map = array(
                    'A' => 'A', '1' => 'A', 'OPTIONA' => 'A', 'OPTA' => 'A',
                    'B' => 'B', '2' => 'B', 'OPTIONB' => 'B', 'OPTB' => 'B',
                    'C' => 'C', '3' => 'C', 'OPTIONC' => 'C', 'OPTC' => 'C',
                    'D' => 'D', '4' => 'D', 'OPTIOND' => 'D', 'OPTD' => 'D'
                );
                if(isset($map[$clean])){
                    return $map[$clean];
                }
                $nRaw = strtolower(trim(preg_replace('/\s+/', ' ', $raw)));
                $nA = strtolower(trim(preg_replace('/\s+/', ' ', (string)$optA)));
                $nB = strtolower(trim(preg_replace('/\s+/', ' ', (string)$optB)));
                $nC = strtolower(trim(preg_replace('/\s+/', ' ', (string)$optC)));
                $nD = strtolower(trim(preg_replace('/\s+/', ' ', (string)$optD)));
                if($nRaw !== '' && $nRaw === $nA){ return 'A'; }
                if($nRaw !== '' && $nRaw === $nB){ return 'B'; }
                if($nRaw !== '' && $nRaw === $nC){ return 'C'; }
                if($nRaw !== '' && $nRaw === $nD){ return 'D'; }
                return '';
            };

            foreach($sheet_data as $data){
                $question_text = isset($data['A']) ? trim($data['A']) : '';
                if($question_text === ''){
                    continue;
                }
                $optA = isset($data['B']) ? trim($data['B']) : '';
                $optB = isset($data['C']) ? trim($data['C']) : '';
                $optC = isset($data['D']) ? trim($data['D']) : '';
                $optD = isset($data['E']) ? trim($data['E']) : '';
                $correctRaw = isset($data['F']) ? trim($data['F']) : '';
                $markVal = isset($data['G']) && is_numeric($data['G']) ? (float)$data['G'] : 1;

                if($optA === '' || $optB === '' || $optC === '' || $optD === '' || $correctRaw === ''){
                    continue;
                }

                $answer = $resolve_answer_code($correctRaw, $optA, $optB, $optC, $optD);
                if($answer === ''){
                    continue;
                }

                $existing_question = $this->db_model->select_data('id,question_mask','questions use index (id)',array(
                    'question' => $question_text,
                    'subject_id' => $subject_id,
                    'chapter_id' => $chapter_id,
                    'admin_id' => $admin_id
                ),1);

                if(!empty($existing_question)){
                    $qid_use = (int)$existing_question[0]['id'];
                    $secLabel = isset($data['H']) ? trim((string)$data['H']) : '';
                    if($secLabel !== ''){
                        $current_section_label = $secLabel;
                    }
                    if($current_section_label === ''){
                        $current_section_label = 'General';
                    }
                    if(empty($sections_builder) || $sections_builder[count($sections_builder)-1]['title'] !== $current_section_label){
                        $sections_builder[] = array('title' => $current_section_label, 'instruction' => '', 'count' => 0);
                    }
                    $sections_builder[count($sections_builder)-1]['count']++;
                    $question_ids[] = $qid_use;
                    $question_ids_accum[] = $qid_use;
                    $total_marks += isset($existing_question[0]['question_mask']) && $existing_question[0]['question_mask'] !== '' ? (float)$existing_question[0]['question_mask'] : $markVal;
                    continue;
                }

                $question_row = array(
                    'subject_id' => $subject_id,
                    'chapter_id' => $chapter_id,
                    'question' => $question_text,
                    'options' => json_encode(array($optA,$optB,$optC,$optD)),
                    'answer' => $answer,
                    'question_mask' => $markVal,
                    'admin_id' => $admin_id,
                    'added_by' => $added_by,
                    'status' => 1
                );
                $question_row = $this->security->xss_clean($question_row);
                $this->db_model->insert_data('questions',$question_row);
                $new_qid = (int)$this->db->insert_id();
                if($new_qid > 0){
                    $secLabel = isset($data['H']) ? trim((string)$data['H']) : '';
                    if($secLabel !== ''){
                        $current_section_label = $secLabel;
                    }
                    if($current_section_label === ''){
                        $current_section_label = 'General';
                    }
                    if(empty($sections_builder) || $sections_builder[count($sections_builder)-1]['title'] !== $current_section_label){
                        $sections_builder[] = array('title' => $current_section_label, 'instruction' => '', 'count' => 0);
                    }
                    $sections_builder[count($sections_builder)-1]['count']++;
                    $question_ids[] = $new_qid;
                    $question_ids_accum[] = $new_qid;
                    $total_marks += $markVal;
                    $this->db_model->update_with_increment('chapters','no_of_questions',array('id'=>$chapter_id),'plus',1);
                    $this->db_model->update_with_increment('subjects','no_of_questions',array('id'=>$subject_id),'plus',1);
                }
            }

            if(empty($question_ids)){
                $this->db->db_debug = $prev_db_debug;
                @unlink($file_directory.$new_file_name);
                echo json_encode(array('status'=>0,'msg'=>'No valid questions found in excel. Check that column F (Correct Answer) is filled for every row and answer keys are A/B/C/D or 1/2/3/4.'),JSON_UNESCAPED_SLASHES);
                return;
            }

            $question_ids = array_values(array_unique($question_ids));
            $sections_json_val = null;
            $sec_sum = 0;
            foreach($sections_builder as $sb){
                $sec_sum += (int)$sb['count'];
            }
            if(!empty($sections_builder) && $sec_sum === count($question_ids_accum) && count($question_ids) === count($question_ids_accum)){
                $sections_json_val = json_encode($sections_builder);
            }

            $exam_post = $this->input->post(NULL,TRUE);
            $exam_post['total_question'] = count($question_ids);
            $exam_post['batch_id'] = $batch_ids_norm[0];
            if($sections_json_val !== null){
                $exam_post['sections_json'] = $sections_json_val;
            }
            $question_ids_json = json_encode($question_ids);
            $payload = $this->build_exam_insert_payload($exam_post, $question_ids_json, $question_ids, $total_marks);
            if(!$this->require_exam_topic_id_or_fail(isset($payload['topic_id']) ? $payload['topic_id'] : 0)){
                $this->db->db_debug = $prev_db_debug;
                @unlink($file_directory.$new_file_name);
                return;
            }

            $ins = $this->db_model->insert_data('exams',$payload);
            $exam_id = (int)$ins;
            if($exam_id <= 0){
                $dbErr = $this->db->error();
                $hint = (!empty($dbErr['message'])) ? ' DB: '.$dbErr['message'] : '';
                $this->db->db_debug = $prev_db_debug;
                @unlink($file_directory.$new_file_name);
                echo json_encode(array('status'=>0,'msg'=>'Unable to save test record.'.$hint),JSON_UNESCAPED_SLASHES);
                return;
            }
            $this->upsert_exam_meta($exam_id, $subject_id, 'mcq');
            exam_batch_sync($this->db, $this->db_model, $exam_id, $batch_ids_norm);

            $paper_type = isset($payload['type']) ? (int)$payload['type'] : 2;
            if($paper_type == 1){
                $title = $this->lang->line('ltr_view_mock_paper');
                $where = 'mock_test';
                $msg = 'New Mock Paper Added';
                $url = 'student/mock-paper';
            }else{
                $title = $this->lang->line('ltr_view_practice_paper');
                $where = 'practice';
                $msg = 'New Practice Paper Added';
                $url = 'student/practice-paper';
            }

            foreach($batch_ids_norm as $bnid){
                $student_ids = $this->get_batch_student_ids($bnid);
                foreach($student_ids as $student_id){
                    $this->db_model->insert_data('notifications',array(
                        'batch_id' => $bnid,
                        'notification_type' => 'Exam',
                        'msg' => $msg,
                        'url' => $url,
                        'time' => date('Y-m-d H:i:s'),
                        'seen_by' => '',
                        'student_id' => $student_id
                    ));
                }
                if(!empty($bnid)){
                    $this->push_notification_android($bnid,$title,$where);
                }
            }

            $profile = ($this->session->userdata('role') == 1) ? 'admin' : 'teacher';
            @unlink($file_directory . $new_file_name);
            $this->db->db_debug = $prev_db_debug;
            echo json_encode(array('status'=>1,'msg'=>'MCQ test created successfully from Excel.'),JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    /**
     * Admin-only: run all schema migrations and return a JSON status report.
     * Visit: POST ajaxcall/nex_run_migrations  (X-Requested-With: XMLHttpRequest)
     */
    function nex_run_migrations(){
        $role = $this->session->userdata('role');
        if((int)$role !== 1 && (int)$role !== 2 && (int)$role !== 3){
            echo json_encode(array('status'=>0,'msg'=>'Admin/teacher only'));
            return;
        }
        $prev = $this->db->db_debug;
        $this->db->db_debug = false;
        $log = array();
        try{
            $this->nex_ensure_all_exam_schemas();
            $log[] = 'exam schemas OK';
        }catch(Throwable $e){
            $log[] = 'exam schemas ERROR: '.$e->getMessage();
        }
        // Verify key columns exist now
        $checks = array(
            'exams' => array('topic_id','sections_json','folder_id','shuffle_options','max_attempts','show_exam_review','passing_percent','subject_id','added_by'),
            'test_topics' => array('id','name','batch_id','subject_id','admin_id'),
            'exam_batches' => array('exam_id','batch_id'),
            'test_folders' => array('id','batch_id','subject_id'),
        );
        $missing = array();
        foreach($checks as $tbl => $cols){
            if(!$this->db->table_exists($tbl)){
                $missing[] = "TABLE $tbl missing";
                continue;
            }
            foreach($cols as $col){
                if(!$this->db->field_exists($col,$tbl)){
                    $missing[] = "$tbl.$col missing";
                }
            }
        }
        $dbErr = $this->db->error();
        $this->db->db_debug = $prev;
        echo json_encode(array(
            'status' => empty($missing) ? 1 : 0,
            'log' => $log,
            'missing_columns' => $missing,
            'db_error' => $dbErr,
            'msg' => empty($missing) ? 'All schema checks passed.' : 'Some columns/tables are still missing: '.implode(', ',$missing)
        ),JSON_UNESCAPED_SLASHES);
    }

    // MOVED -> SubjectAjax::test_topic_list() -- see SubjectAjax.php
    function test_topic_list(){ /* stub - handled by SubjectAjax via routes.php */ }

    // MOVED -> SubjectAjax::test_topic_save() -- see SubjectAjax.php
    function test_topic_save(){ /* stub - handled by SubjectAjax via routes.php */ }

    /* ---------- Batch course progress, attendance, certificate readiness ---------- */
    // MOVED -> BatchAjax::batch_course_tracking_save() -- see BatchAjax.php
    function batch_course_tracking_save(){ /* stub - handled by BatchAjax via routes.php */ }

    // MOVED -> VideoAjax::student_video_progress_ping() -- see VideoAjax.php
    function student_video_progress_ping(){ /* stub - handled by VideoAjax via routes.php */ }

    // MOVED -> LiveClassAjax::student_live_attendance_ping() -- see LiveClassAjax.php
    function student_live_attendance_ping(){ /* stub - handled by LiveClassAjax via routes.php */ }

    /** MCQ leaderboard for admins/teachers (best score per student). */
    function exam_leaderboard(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $role = (int)$this->session->userdata('role');
            if($role !== 1 && $role !== 3){
                echo json_encode(array('status'=>0,'msg'=>$this->lang->line('ltr_not_allowed_msg')),JSON_UNESCAPED_SLASHES);
                return;
            }
            $paper_id = (int)$this->input->post('paper_id',TRUE);
            $exam_type = (int)$this->input->post('exam_type',TRUE);
            if($paper_id <= 0){
                echo json_encode(array('status'=>0,'msg'=>'Invalid paper'),JSON_UNESCAPED_SLASHES);
                return;
            }
            if($exam_type !== 1 && $exam_type !== 2){
                $ex = $this->db_model->select_data('type','exams use index (id)',array('id'=>$paper_id),1);
                $exam_type = !empty($ex) ? (int)$ex[0]['type'] : 2;
            }
            $this->load->helper('exam_leaderboard');
            $top_rows = nexedu_mcqp_leaderboard_for_paper($this->db_model, $paper_id, $exam_type, 5);
            $out = array();
            foreach($top_rows as $ti => $tr){
                $out[] = array(
                    'rank' => $ti + 1,
                    'name' => isset($tr['student_name']) ? $tr['student_name'] : '',
                    'percentage' => isset($tr['percentage']) ? number_format((float)$tr['percentage'], 2, '.', '') : '0.00',
                );
            }
            echo json_encode(array('status'=>'1','paper_id'=>$paper_id,'top_scorers'=>$out),JSON_UNESCAPED_SLASHES);
            return;
        }
        echo $this->lang->line('ltr_not_allowed_msg');
    }

    /** Admin/teacher dashboard analytics for modern test tab. */
    function exam_analysis_overview(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $role = (int)$this->session->userdata('role');
            if($role !== 1 && $role !== 2 && $role !== 3){
                echo json_encode(array('status'=>0,'msg'=>$this->lang->line('ltr_not_allowed_msg')),JSON_UNESCAPED_SLASHES);
                return;
            }
            $this->nex_ensure_all_exam_schemas();
            $admin_filter = (int)$this->get_admin_id_for_current_user();
            $rows = $this->db_model->select_data(
                'id,name,type,total_question,total_marks,batch_id,subject_id,topic_id,status,added_at',
                'exams use index (id)',
                array('admin_id'=>$admin_filter),
                '50',
                array('id','desc')
            );
            if(empty($rows)){
                echo json_encode(array(
                    'status'=>1,
                    'summary'=>array('total_tests'=>0,'published'=>0,'draft_or_inactive'=>0,'total_attempts'=>0,'avg_score'=>'0.00'),
                    'rows'=>array()
                ),JSON_UNESCAPED_SLASHES);
                return;
            }
            $mock_ids = array();
            $practice_ids = array();
            foreach($rows as $r){
                if((int)$r['type'] === 1){
                    $mock_ids[] = (int)$r['id'];
                }else{
                    $practice_ids[] = (int)$r['id'];
                }
            }
            $attempt_map = array();
            $score_map = array();
            if(!empty($mock_ids)){
                $in1 = implode(',', $mock_ids);
                $mq = $this->db_model->custom_slect_query("SELECT paper_id, COUNT(*) AS c, AVG(CAST(percentage AS DECIMAL(12,4))) AS a FROM mock_result WHERE paper_id IN (".$in1.") GROUP BY paper_id");
                foreach((array)$mq as $m){
                    $pid = (int)$m['paper_id'];
                    $attempt_map[$pid] = (int)$m['c'];
                    $score_map[$pid] = isset($m['a']) ? (float)$m['a'] : 0.0;
                }
            }
            if(!empty($practice_ids)){
                $in2 = implode(',', $practice_ids);
                $pq = $this->db_model->custom_slect_query("SELECT paper_id, COUNT(*) AS c, AVG(CAST(percentage AS DECIMAL(12,4))) AS a FROM practice_result WHERE paper_id IN (".$in2.") GROUP BY paper_id");
                foreach((array)$pq as $p){
                    $pid = (int)$p['paper_id'];
                    $attempt_map[$pid] = (isset($attempt_map[$pid]) ? $attempt_map[$pid] : 0) + (int)$p['c'];
                    $score_map[$pid] = isset($p['a']) ? (float)$p['a'] : 0.0;
                }
            }
            $topic_name_by_id = array();
            $topic_ids = array();
            foreach($rows as $r){
                if((int)$r['topic_id'] > 0){ $topic_ids[] = (int)$r['topic_id']; }
            }
            $topic_ids = array_values(array_unique($topic_ids));
            if(!empty($topic_ids) && $this->db->table_exists('test_topics')){
                $tin = implode(',', $topic_ids);
                $trs = $this->db_model->custom_slect_query("SELECT id,name FROM test_topics WHERE id IN (".$tin.")");
                foreach((array)$trs as $tr){
                    $topic_name_by_id[(int)$tr['id']] = $tr['name'];
                }
            }
            $published = 0;
            $inactive = 0;
            $total_attempts = 0;
            $sum_avg = 0.0;
            $sum_avg_n = 0;
            $out_rows = array();
            foreach($rows as $r){
                $eid = (int)$r['id'];
                $att = isset($attempt_map[$eid]) ? (int)$attempt_map[$eid] : 0;
                $avg = isset($score_map[$eid]) ? (float)$score_map[$eid] : 0.0;
                if((int)$r['status'] === 1){ $published++; }else{ $inactive++; }
                $total_attempts += $att;
                if($att > 0){
                    $sum_avg += $avg;
                    $sum_avg_n++;
                }
                $out_rows[] = array(
                    'id' => $eid,
                    'name' => isset($r['name']) ? $r['name'] : '',
                    'type' => ((int)$r['type'] === 1) ? 'Mock' : 'Practice',
                    'topic' => ((int)$r['topic_id'] > 0 && isset($topic_name_by_id[(int)$r['topic_id']])) ? $topic_name_by_id[(int)$r['topic_id']] : 'Ã¢â‚¬â€',
                    'questions' => (int)$r['total_question'],
                    'attempts' => $att,
                    'avg_score' => number_format($avg, 2, '.', ''),
                    'status' => ((int)$r['status'] === 1) ? 'Active' : 'Inactive',
                    'added_at' => isset($r['added_at']) ? $r['added_at'] : '',
                );
            }
            echo json_encode(array(
                'status'=>1,
                'summary'=>array(
                    'total_tests'=>count($rows),
                    'published'=>$published,
                    'draft_or_inactive'=>$inactive,
                    'total_attempts'=>$total_attempts,
                    'avg_score'=>number_format(($sum_avg_n > 0 ? ($sum_avg/$sum_avg_n) : 0),2,'.','')
                ),
                'rows'=>$out_rows
            ),JSON_UNESCAPED_SLASHES);
            return;
        }
        echo $this->lang->line('ltr_not_allowed_msg');
    }

    function download_excel_template($type = 'mcq'){
        if($type !== 'mcq'){
            $type = 'mcq';
        }
        $filename = 'MCQ_Questions_Template_Sections.xlsx';
        /** Prefer bundled static template (works even if PHPExcel fails on newer PHP). */
        $staticRel = 'assets/templates/'.$filename;
        $staticPath = FCPATH.$staticRel;
        if(is_file($staticPath) && is_readable($staticPath)){
            while(ob_get_level() > 0){
                @ob_end_clean();
            }
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="'.$filename.'"');
            header('Cache-Control: max-age=86400');
            header('Content-Length: '.(string)filesize($staticPath));
            readfile($staticPath);
            exit;
        }

        /* Fallback: generate with PHPExcel */
        while(ob_get_level() > 0){
            @ob_end_clean();
        }
        require_once APPPATH.'third_party/phpexcel/PHPExcel.php';
        $objPHPExcel = new PHPExcel();
        $objPHPExcel->setActiveSheetIndex(0);
        $sheet = $objPHPExcel->getActiveSheet();

        $sheet->setCellValue('A1', 'Question');
            $sheet->setCellValue('B1', 'Option A');
            $sheet->setCellValue('C1', 'Option B');
            $sheet->setCellValue('D1', 'Option C');
            $sheet->setCellValue('E1', 'Option D');
            $sheet->setCellValue('F1', 'Correct Answer (A/B/C/D or 1/2/3/4)');
            $sheet->setCellValue('G1', 'Marks');
            $sheet->setCellValue('H1', 'Section (optional)');
            
            $sheet->setCellValue('A2', 'Which gas do humans primarily breathe in for survival?');
            $sheet->setCellValue('B2', 'Nitrogen');
            $sheet->setCellValue('C2', 'Oxygen');
            $sheet->setCellValue('D2', 'Hydrogen');
            $sheet->setCellValue('E2', 'Helium');
            $sheet->setCellValue('F2', '2');
            $sheet->setCellValue('G2', '1');
            $sheet->setCellValue('H2', 'Science Basics');
            
            $sheet->setCellValue('A3', 'Which planet is known as the Red Planet?');
            $sheet->setCellValue('B3', 'Earth');
            $sheet->setCellValue('C3', 'Venus');
            $sheet->setCellValue('D3', 'Mars');
            $sheet->setCellValue('E3', 'Jupiter');
            $sheet->setCellValue('F3', 'B');
            $sheet->setCellValue('G3', '1');
            $sheet->setCellValue('H3', 'Science Basics');

            $sheet->setCellValue('A4', 'Solve: 18 + 7 = ?');
            $sheet->setCellValue('B4', '23');
            $sheet->setCellValue('C4', '24');
            $sheet->setCellValue('D4', '25');
            $sheet->setCellValue('E4', '26');
            $sheet->setCellValue('F4', 'C');
            $sheet->setCellValue('G4', '1');
            $sheet->setCellValue('H4', 'Math Practice');

            $sheet->setCellValue('A5', 'Solve: 9 x 6 = ?');
            $sheet->setCellValue('B5', '42');
            $sheet->setCellValue('C5', '48');
            $sheet->setCellValue('D5', '54');
            $sheet->setCellValue('E5', '56');
            $sheet->setCellValue('F5', 'Option C');
            $sheet->setCellValue('G5', '2');
            $sheet->setCellValue('H5', 'Math Practice');
            
            $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(45);
            $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(16);
            $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(16);
            $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(16);
            $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(16);
            $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(22);
            $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth(12);
            $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setWidth(28);

        try{
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="'.$filename.'"');
            header('Cache-Control: max-age=0');
            $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
            $objWriter->save('php://output');
        }catch(Exception $e){
            if(!headers_sent()){
                header('HTTP/1.1 503 Service Unavailable');
                header('Content-Type: text/plain; charset=UTF-8');
            }
            echo 'Excel template is unavailable. Add '.$filename.' under '.$staticRel.' on the server.';
        }
        exit;
    }

    /********   Exam Manage End   ********/
    /********   Result Manage Start   ********/

    // function result_table($type){
       
    //     if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
    //         $post = $this->input->post(NULL,TRUE);
    //         $get = $this->input->get(NULL,TRUE);
    //         if(isset($post['length']) && $post['length']>0){
    //             if(isset($post['start']) && !empty($post['start'])){
    //                 $limit = array($post['length'],$post['start']);
    //                 $count = $post['start']+1;
    //             }else{ 
    //                 $limit = array($post['length'],0);
    //                 $count = 1;
    //             }
    //         }else{
    //             $limit = '';
    //             $count = 1;
    //         }
            
    //         if($type == 'practice'){
    //             $table_name = 'practice_result';
    //         }else{
    //             $table_name = 'mock_result';
    //         }
        
    //         if($post['search']['value'] != ''){
    //             $join_array = array('students',"students.name like '%".$post['search']['value']."%' AND students.id = $table_name.student_id");
    //         }else{
    //           $join_array = array('students',"students.id = $table_name.student_id");
    //         }
            
    //         $cond = '';
    //         $role = $this->session->userdata('role');
    //         if($role == '1'){
    //             $cond = array("$table_name.admin_id"=>$this->session->userdata('uid'));
    //         }else{
    //             $admin_id = $this->session->userdata('admin_id');
    //             $batch_id = $this->session->userdata('batch_id');
    //             if(!empty($batch_id)){
    //               $or_like = array(array('students.batch_id',implode(",",$batch_id)));
    //                 //$cond = $table_name.".admin_id = $admin_id AND students.batch_id like IN ($batch_id)";
    //                 $cond = $table_name.".admin_id = $admin_id";
    //             }else{
    //                 $cond = '';
    //             }
    //         }
    //         $like = '';
    //         if(isset($get['month']) || isset($get['year'])){
    //             if($get['month']!='' && $get['year']!=''){ 
    //                 $datefiltr = $get['year'].'-'.$get['month'];
    //                 $like = array('date',$datefiltr);  
    //             }
    //         }
    
    //         if(isset($get['paper'])){
    //             if($get['paper']!=''){
    //                 $cond[$table_name.'.paper_id'] = $get['paper'];  
    //             }
    //         }
    //         if(isset($get['batch_id'])){
    //             if($get['batch_id']!=''){
    //                 $cond['students.batch_id'] = $get['batch_id'];  
    //             }
    //         }
    
    //         if($role == 1){
    //             $profile = 'admin';
    //         }else if($role == 3){
    //             $profile = 'teacher';
    //         }
            
    //         if(!empty($cond)){
    //             // $result_data = $this->db_model->select_data("$table_name.*,students.name,students.image,students.enrollment_id", $table_name.' use index (id)',$cond,$limit,array("$table_name.id",'desc'),$like,$join_array);
    //               $result_data = $this->db_model->select_data("$table_name.*,students.name,students.image,students.enrollment_id", $table_name.' use index (id)',$cond,$limit,array("$table_name.id",'desc'),$like,$join_array,'',$or_like);
    //         }else{
    //             $result_data = ''; 
    //         }
    //         //echo $this->db->last_query();
    //         if(!empty($result_data)){
    //             foreach($result_data as $result){
                   
    //                 if (!empty($result['image'])){ 
    //                     $image = '<img src="'.base_url().'uploads/students/'.$result['image'].'" title="'.$result['name'].'" class="view_large_image"></a>';
    //                 }else{
    //                     $image = '';
    //                 }
    
    //                 $attemptedQuestion = json_decode($result['question_answer'],true);
    //                 $rightCount = 0;
    //                 $wrongCount = 0;
    //                 if(!empty($attemptedQuestion)){
    //                 foreach($attemptedQuestion as $key=>$value){
    //                         $right_ansrs = $this->db_model->select_data('id,answer', 'questions use index (id)',array('id'=>$key));
    //                         if(!empty($right_ansrs)){
    //                             if(($key == $right_ansrs[0]['id']) && ($value == $right_ansrs[0]['answer'])){
    //                                 $rightCount++;
    //                             }else{
    //                                 $wrongCount++;
    //                             }
    //                         }
    //                 }
    //             }
                    
                    
    //                 $percData = (($rightCount - ($wrongCount*0.25))*100)/$result['total_question'];
    //                 if($percData < 0){
    //                      $percentage = 0;
    //                 }else{
    //                      $percentage = $percData;
    //                 }
    //                 $url = base_url($profile.'/answer-sheet/'.$type.'/'.$result['id']);
                    
    //                 $action = '<p class="actions_wrap"><a href="'.$url.'" target="_blank" class="btn_view" title="View"><i class="fa fa-eye"></i></a>';
    
    //                 if($role == '1'){
    //                     $action .= '<a class="deleteData btn_delete" title="Delete" data-id="'.$result['id'].'" data-table="'.$table_name.'"><i class="fa fa-trash"></i></a></p>';
    //                 }else{
    //                     $action .= '</p>';
    //                 }
                    
    //                 $time_taken = '';
    //                 if($result['start_time']!="" || $result['submit_time']!=""){
    //                     $stime=strtotime($result['start_time']);
    //                     $etime=strtotime($result['submit_time']);
    //                     $elapsed = $etime - $stime;
    //                     $time_taken = gmdate("h:i", $elapsed);
    //                 }

    //                 if($role == '1'){
    //                     $dataarray[] = array(
    //                     '<input type="checkbox" class="checkOneRow" value="'.$result['id'].'">',
    //                     $count,
    //                     $image.$result['name'],
    //                     $result['enrollment_id'],
    //                     $result['paper_name'],
    //                     date('d-m-Y',strtotime($result['date'])),
    //                     date('h:i A',strtotime($result['start_time'])),
    //                     date('h:i A',strtotime($result['submit_time'])),
    //                     $result['total_question'],
    //                     $result['attempted_question'],
    //                     gmdate("H:i", $result['time_duration']*60),
    //                     $time_taken,
    //                     $rightCount,
    //                     number_format((float)$percentage, 2, '.', ''),
    //                     $action,
    //                 ); 
                        
    //                 }else{
    //                     $dataarray[] = array(
                        
    //                     $count,
    //                     $image.$result['name'],
    //                     $result['enrollment_id'],
    //                     $result['paper_name'],
    //                     date('d-m-Y',strtotime($result['date'])),
    //                     date('h:i A',strtotime($result['start_time'])),
    //                     date('h:i A',strtotime($result['submit_time'])),
    //                     $result['total_question'],
    //                     $result['attempted_question'],
    //                     gmdate("H:i", $result['time_duration']*60),
    //                     $time_taken,
    //                     $rightCount,
    //                     number_format((float)$percentage, 2, '.', ''),
    //                     $action,
    //                 ); 
    //                 }
                    
                    
    //                 $count++;
    //             }
    
    //             if(!empty($cond))
    //                 $recordsTotal = $this->db_model->countAll($table_name.' use index (id)',$cond,'','','',$join_array);
    //             else 
    //                 $recordsTotal = 0;
    //             $output = array(
    //                 "draw" => $post['draw'],
    //                 "recordsTotal" => $recordsTotal,
    //                 "recordsFiltered" => $recordsTotal,
    //                 "data" => $dataarray,
    //             );
    
    //         }else{
    //             $output = array(
    //                 "draw" => $post['draw'],
    //                 "recordsTotal" => 0,
    //                 "recordsFiltered" => 0,
    //                 "data" => array(),
    //             );
    //         }
    //         echo json_encode($output,JSON_UNESCAPED_SLASHES);
    //     }else{
    //         echo $this->lang->line('ltr_not_allowed_msg');
    //     }
    // }
// function result_table($type){
	
//         if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
//             $post = $this->input->post(NULL,TRUE);
//             $get = $this->input->get(NULL,TRUE);
			
//             if(isset($post['length']) && $post['length']>0){
//                 if(isset($post['start']) && !empty($post['start'])){
//                     $limit = array($post['length'],$post['start']);
//                     $count = $post['start']+1;
//                 }else{ 
//                     $limit = array($post['length'],0);
//                     $count = 1;
//                 }
//             }else{
//                 $limit = '';
//                 $count = 1;
//             }
            
//             if($type == 'practice'){
//                 $table_name = 'practice_result';
//             }else{
//                 $table_name = 'mock_result';
//             }

//             if($post['search']['value'] != ''){
//                 $join_array = array('students',"students.name like '%".$post['search']['value']."%' AND students.id = $table_name.student_id");
//             }else{
//               $join_array = array('students',"students.id = $table_name.student_id");
// 				//$join_array = array('sudent_batchs ','sudent_batchs.student_id=students.id');
//             }
         
//             $cond = '';
//             $role = $this->session->userdata('role');
//             $s_admin = $this->session->userdata('super_admin');
//             if($role == '1' && $s_admin==1){
//                 // $cond = array("$table_name.admin_id"=>$this->session->userdata('uid'));
//                 $cond ="";
//             }else{
//                 $admin_id = $this->session->userdata('admin_id');
//                 $batch_id = $this->session->userdata('batch_id');
//                 if(!empty($batch_id)){
// 					$or_like = array(array('students.batch_id',implode(",",$batch_id)));
					
//                     //$cond = $table_name.".admin_id = $admin_id AND students.batch_id like IN ($batch_id)";
// 					$cond = $table_name.".admin_id = $admin_id";
// 					$cond ="";
//                 }else{
// 					$or_like = '';
//                     $cond = '';
//                 }
//             }
		
//             $like = '';
//             if(isset($get['month']) || isset($get['year'])){
//                 if($get['month']!='' && $get['year']!=''){ 
//                     $datefiltr = $get['year'].'-'.$get['month'];
//                     $like = array('date',$datefiltr);  
//                 }
//             }
    
//             if(isset($get['paper'])){
//                 if($get['paper']!=''){
//                     $cond[$table_name.'.paper_id'] = $get['paper'];  
//                 }
//             }
//             if(isset($get['batch_id'])){
//                 if($get['batch_id']!=''){
//                     $cond['students.batch_id'] = $get['batch_id'];  
//                 }
//             }
    
//             if($role == 1){
//                 $profile = 'admin';
//             }else if($role == 3){
//                 $profile = 'teacher';
//             }
        
//             if(!empty($cond)){
               
//                 $result_data = $this->db_model->select_data("$table_name.*,students.name,students.image,students.enrollment_id", $table_name.' use index (id)',$cond,$limit,array("$table_name.id",'desc'),$like,$join_array,'',$or_like);
// 				// $student_data = $this->db_model->select_data("$table_name.*,students.name,students.image,students.enrollment_id",'students use index (id)',$cond,$limit,array("$table_name.id",'desc'),$like,,$join_array,$or_like);
//             }else{
//                 $result_data = ''; 
//             }
//             // echo $this->db->last_query();
//             if(!empty($result_data)){
//                 foreach($result_data as $result){
                   
//                     if (!empty($result['image'])){ 
//                         $image = '<img src="'.base_url().'uploads/students/'.$result['image'].'" title="'.$result['name'].'" class="view_large_image"></a>';
//                     }else{
//                         $image = '';
//                     }
    
//                     $attemptedQuestion = json_decode($result['question_answer'],true);
//                     $rightCount = 0;
//                     $wrongCount = 0;
//                     if(!empty($attemptedQuestion)){
//                     foreach($attemptedQuestion as $key=>$value){
//                             $right_ansrs = $this->db_model->select_data('id,answer', 'questions use index (id)',array('id'=>$key));
//                             if(!empty($right_ansrs)){
//                                 if(($key == $right_ansrs[0]['id']) && ($value == $right_ansrs[0]['answer'])){
//                                     $rightCount++;
//                                 }else{
//                                     $wrongCount++;
//                                 }
//                             }
//                     }
//                 }
                    
                    
//                     $percData = (($rightCount - ($wrongCount*0.25))*100)/$result['total_question'];
// 					if($percData < 0){
// 						$percentage = 0;
// 					}else{
// 						$percentage = $percData;
// 					}
//                     $url = base_url($profile.'/answer-sheet/'.$type.'/'.$result['id']);
                    
//                     $action = '<p class="actions_wrap"><a href="'.$url.'" target="_blank" class="btn_view" title="View"><i class="fa fa-eye"></i></a>';
    
//                     if($role == '1'){
//                         $action .= '<a class="deleteData btn_delete" title="Delete" data-id="'.$result['id'].'" data-table="'.$table_name.'"><i class="fa fa-trash"></i></a></p>';
//                     }else{
//                         $action .= '</p>'; 
//                     }
                    
//                     $time_taken = '';
//                     if($result['start_time']!="" || $result['submit_time']!=""){
//                         $stime=strtotime($result['start_time']);
//                         $etime=strtotime($result['submit_time']);
//                         $elapsed = $etime - $stime;
//                         $time_taken = gmdate("H:i:s", $elapsed);
//                     }
//                     if($role == '1'){
//                         $dataarray[] = array(
//                         '<input type="checkbox" class="checkOneRow" value="'.$result['id'].'">',
//                         $count,
//                         $image.$result['name'],
//                         $result['enrollment_id'],
//                         $result['paper_name'],
//                         date('d-m-Y',strtotime($result['date'])),
//                         date('h:i A',strtotime($result['start_time'])),
//                         date('h:i A',strtotime($result['submit_time'])),
//                         $result['total_question'],
//                         $result['attempted_question'],
//                         gmdate("H:i:s", $result['time_duration']*60),
//                         $time_taken,
//                         $rightCount,
//                         number_format((float)$percentage, 2, '.', ''),
//                         $action,
//                     ); 
//                   }else{
//                         $dataarray[] = array(
//                         $count,
//                         $image.$result['name'],
//                         $result['enrollment_id'],
//                         $result['paper_name'],
//                         date('d-m-Y',strtotime($result['date'])),
//                         date('h:i A',strtotime($result['start_time'])),
//                         date('h:i A',strtotime($result['submit_time'])),
//                         $result['total_question'],
//                         $result['attempted_question'],
//                         gmdate("H:i", $result['time_duration']*60),
//                         $time_taken,
//                         $rightCount,
//                         number_format((float)$percentage, 2, '.', ''),
//                         $action,
//                     ); 
// 					}
                    
                    
//                     $count++;
//                 }
    
//                 if(!empty($cond))
//                     $recordsTotal = $this->db_model->countAll($table_name.' use index (id)',$cond,'','','',$join_array);
//                 else 
//                     $recordsTotal = 0;
//                 $output = array(
//                     "draw" => $post['draw'],
//                     "recordsTotal" => $recordsTotal,
//                     "recordsFiltered" => $recordsTotal,
//                     "data" => $dataarray,
//                 );
    
//             }else{
//                 $output = array(
//                     "draw" => $post['draw'],
//                     "recordsTotal" => 0,
//                     "recordsFiltered" => 0,
//                     "data" => array(),
//                 );
//             }
//             echo json_encode($output,JSON_UNESCAPED_SLASHES);
//         }else{
//             echo $this->lang->line('ltr_not_allowed_msg');
//         }
//     }
function result_table($type){
		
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
            
            if($type == 'practice'){
                $table_name = 'practice_result';
            }else{
                $table_name = 'mock_result';
            }
        
            if($post['search']['value'] != ''){
                $join_array = array('students',"students.name like '%".$post['search']['value']."%' AND students.id = $table_name.student_id");
            }else{
               $join_array = array('students',"students.id = $table_name.student_id");
				//$join_array = array('sudent_batchs ','sudent_batchs.student_id=students.id');
            }
          //print_r(implode(",",$_SESSION['batch_id']));
			//die;
			//$join = array('multiple', array(array(student, COMPANY_TABLE . '.id=' . EMPLOYEES_TABLE . '.company_name', 'LEFT'), array(DEPARTMENT_TABLE, DEPARTMENT_TABLE . '.id=' . EMPLOYEES_TABLE . '.plant_name', 'LEFT')));


            $cond = '';
            $role = $this->session->userdata('role');
            $or_like = '';
            if($role == '1'){
                $adminId = (int)$this->session->userdata('uid');
                $cond = "$table_name.admin_id = $adminId";
            }else{
                $admin_id = (int)$this->session->userdata('admin_id');
                $batch_id = $this->session->userdata('batch_id');
                $cond = "$table_name.admin_id = $admin_id";
                if(!empty($batch_id)){
					$or_like = array(array('students.batch_id',implode(",",$batch_id)));
                }
            }
			
            $like = '';
            if(isset($get['month']) || isset($get['year'])){
                if($get['month']!='' && $get['year']!=''){ 
                    $datefiltr = $get['year'].'-'.$get['month'];
                    $like = array('date',$datefiltr);  
                }
            }
    
            if(isset($get['paper']) && $get['paper']!=''){
                $paper_id = (int)$get['paper'];
                $cond .= " AND $table_name.paper_id = $paper_id";
            }
            if(isset($get['batch_id']) && $get['batch_id']!=''){
                $batchFilter = (int)$get['batch_id'];
                $cond .= " AND students.batch_id = $batchFilter";
            }
    
            if($role == 1){
                $profile = 'admin';
            }else if($role == 3){
                $profile = 'teacher';
            }
           
            $result_data = $this->db_model->select_data("$table_name.*,students.name,students.image,students.enrollment_id", $table_name.' use index (id)',$cond,$limit,array("$table_name.id",'desc'),$like,$join_array,'',$or_like);
            
            //echo $this->db->last_query();
            if(!empty($result_data)){
                foreach($result_data as $result){
                   
                    $image = '<img src="'.nexedu_profile_avatar_url().'" title="'.html_escape($result['name']).'" class="view_large_image">';
    
                    $attemptedQuestion = json_decode($result['question_answer'],true);
                    
                    $rightCount = 0;
                    $wrongCount = 0;
                    if(!empty($attemptedQuestion)){
                    foreach($attemptedQuestion as $key=>$value){
                            $right_ansrs = $this->db_model->select_data('id,answer', 'questions use index (id)',array('id'=>$key));
                            
                            if(!empty($right_ansrs)){
                                if(($key == $right_ansrs[0]['id']) && ($value == $right_ansrs[0]['answer'])){
                                    $rightCount++;
                                }else{
                                    $wrongCount++;
                                }
                            }
                    }
                }
                    
                    
                    $percData = (($rightCount - ($wrongCount*0.25))*100)/$result['total_question'];
					if($percData < 0){
						$percentage = 0;
					}else{
						$percentage = $percData;
					}
                    $url = base_url($profile.'/answer-sheet/'.$type.'/'.$result['id']);
                    
                    $action = '<p class="actions_wrap"><a href="'.$url.'" target="_blank" class="btn_view" title="View"><i class="fa fa-eye"></i></a>';
    
                    if($role == '1'){
                        $action .= '<a class="deleteData btn_delete" title="Delete" data-id="'.$result['id'].'" data-table="'.$table_name.'"><i class="fa fa-trash"></i></a></p>';
                    }else{
                        $action .= '</p>'; 
                    }
                    
                    $time_taken = '';
                    if($result['start_time']!="" || $result['submit_time']!=""){
                        $stime=strtotime($result['start_time']);
                        $etime=strtotime($result['submit_time']);
                        $elapsed = $etime - $stime;
                        $time_taken = gmdate("H:i:s", $elapsed);
                    }
                    if($role == '1'){
                        $dataarray[] = array(
                        '<input type="checkbox" class="checkOneRow" value="'.$result['id'].'">',
                        $count,
                        $image.$result['name'],
                        $result['enrollment_id'],
                        $result['paper_name'],
                        date('d-m-Y',strtotime($result['date'])),
                        date('h:i A',strtotime($result['start_time'])),
                        date('h:i A',strtotime($result['submit_time'])),
                        $result['total_question'],
                        $result['attempted_question'],
                        gmdate("H:i:s", $result['time_duration']*60),
                        $time_taken,
                        $rightCount,
                        // number_format((float)$percentage, 2, '.', ''),
                        
                        $result['percentage'],
                        $action,
                    ); 
                   }else{
                        $dataarray[] = array(
                        
                        $count,
                        $image.$result['name'],
                        $result['enrollment_id'],
                        $result['paper_name'],
                        date('d-m-Y',strtotime($result['date'])),
                        date('h:i A',strtotime($result['start_time'])),
                        date('h:i A',strtotime($result['submit_time'])),
                        $result['total_question'],
                        $result['attempted_question'],
                        gmdate("H:i", $result['time_duration']*60),
                        $time_taken,
                        $rightCount,
                        $result['percentage'],
                        $action,
                    ); 
					}
                    
                    
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll($table_name.' use index (id)',$cond,'','','',$join_array);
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    /********   Result Manage End   ********/
    /********   Facility Manage Start   ********/
    
    function facility_table(){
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
                $like = array('title',$post['search']['value']);
            }else{
               $like = ''; 
            }
    
            $facilities = $this->db_model->select_data('*','facilities use index (id)','',$limit,array('id','desc'),$like,'','');
    
            if(!empty($facilities)){
                
                foreach($facilities as $faci){
                    $descriptionWord =$this->readMoreWord($faci['description'], $this->lang->line('ltr_description'));
                    $action = '<p class="actions_wrap"><a class="edit_facility btn_edit" title="Edit" data-id="'.$faci['id'].'"><i class="fa fa-edit"></i></a>
                    <a class="deleteData btn_delete" title="Delete" data-id="'.$faci['id'].'" data-table="facilities"><i class="fa fa-trash"></i></a></p>';
    
                   
                    if($faci['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$faci['id'].'" data-table ="facilities" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$faci['id'].'" data-table ="facilities" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                    $dataarray[] = array(
                        '<input type="checkbox" class="checkOneRow" value="'.$faci['id'].'">',
                                $count,
                                $faci['title'],
                                '<i class="'.$faci['icon'].'"></i>',
                                '<p class="descParaCls">'.$descriptionWord.'</p>',
                                $statusDrop,
                                $action
                            ); 
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('facilities use index (id)','','','',$like,'','');
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    function add_facility(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('title',TRUE))){
                $data_arr = $this->input->post(NULL,TRUE);
                if(!empty($this->input->post('edit_id',TRUE))){
                    $id = $data_arr['edit_id'];
                    unset($data_arr['edit_id']);
                    $data_arr = $this->security->xss_clean($data_arr);
                    $ins = $this->db_model->update_data_limit('facilities',$data_arr,array('id'=>$id),1);
                    if($ins==true){
                        $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_facility_updated_msg'));
                    }else{
                        $resp = array('status'=>0);
                    }
                }else{
                    unset($data_arr['edit_id']);
                    $data_arr['status'] = '1';
                    $data_arr = $this->security->xss_clean($data_arr);
                    $ins = $this->db_model->insert_data('facilities',$data_arr);               
                    if($ins==true){
                        $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_facility_added_msg'));
                    }else{
                        $resp = array('status'=>0);
                    }
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }  
    }

    /********   Facility Manage End   ********/
     /********   Homework Manage Start   ********/
    
    function homework_table($date=''){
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
                $like = array('description',$post['search']['value']);
            }else{
               $like = ''; 
            }
            $uid = $this->session->userdata('uid');
            $cond = "teacher_id = $uid";
    
            if(isset($get['from_date']) || isset($get['to_date'])){
                if($get['from_date']!='' && $get['to_date']!=''){ 
                    $frm_date = $this->db->escape(date('Y-m-d',strtotime($get['from_date'])));
                    $to_date = $this->db->escape(date('Y-m-d',strtotime($get['to_date'])));
                    $cond .= " AND date >= $frm_date AND date <= $to_date";
                }
            }
           
            $homeworks = $this->db_model->select_data('*','homeworks use index (id)',$cond,$limit,array('id','desc'),$like,'','');
    
            if(!empty($homeworks)){
               
                foreach($homeworks as $home){
                    
                    $descriptionWord =$this->readMoreWord($home['description'], $this->lang->line('ltr_description'));
                    $action = '<p class="actions_wrap"><a class="edit_homework btn_edit" title="Edit" data-id="'.$home['id'].'" data-batch="'.$home['batch_id'].'" data-sub="'.$home['subject_id'].'"><i class="fa fa-edit"></i></a>
                    <a class="deleteData btn_delete" title="Delete" data-id="'.$home['id'].'" data-table="homeworks"><i class="fa fa-trash"></i></a></p>';
    
                    $batch_name = $this->db_model->select_data('batch_name','batches use index (id)',array('id'=>$home['batch_id']));
                    $subject_name = $this->db_model->select_data('subject_name','subjects use index (id)',array('id'=>$home['subject_id']));
                  
                    if(!empty($subject_name) && !empty($batch_name)){
                    $dataarray[] = array(
                                '<input type="checkbox" class="checkOneRow" value="'.$home['id'].'">',
                                $count,
                                $batch_name[0]['batch_name'],
                                $subject_name[0]['subject_name'],
                                date('d-m-Y',strtotime($home['date'])),
                                '<p class="descParaCls">'.$descriptionWord.'</p>',
                                $action
                            ); 
                    }
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('homeworks use index (id)',$cond,'','',$like,'','');
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    function add_homework(){
       
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('description',TRUE))){
                $data_arr = $this->input->post(NULL,TRUE);
                unset($data_arr['ci_csrf_token']);
                if(!empty($this->input->post('edit_id',TRUE))){
                    $id = $data_arr['edit_id'];
                    unset($data_arr['edit_id']);
                    $data_arr['date'] = date('Y-m-d',strtotime($data_arr['date']));
                    $data_arr['added_at'] = date('Y-m-d H:i:s');
                    $data_arr = $this->security->xss_clean($data_arr);
                  
                    $ins = $this->db_model->update_data_limit('homeworks',$data_arr,array('id'=>$id,'teacher_id'=>$this->session->userdata('uid'),'admin_id'=>$this->session->userdata('admin_id')),1);
                    if($ins==true){
                        $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_homework_updated_msg'));
                    }else{
                        $resp = array('status'=>0);
                    }
                }else{
                    unset($data_arr['edit_id']);
                    $data_arr['date'] = date('Y-m-d',strtotime($data_arr['date']));
                    $data_arr['teacher_id'] = $this->session->userdata('uid');
                    $data_arr['admin_id'] = $this->session->userdata('admin_id');
                    $data_arr['added_at'] = date('Y-m-d H:i:s');
                    // $data_arr['batch_id'] = $data_arr['batch'];
                    $batch_id = $data_arr['batch'];
                    $data_arr = $this->security->xss_clean($data_arr);
                    // print_r($data_arr);
                    // die();
                    $ins = $this->db_model->insert_data('homeworks',$data_arr);               
                    if($ins==true){
                        $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_homework_added_msg'));
                        $raw_hw_batch = $this->input->post('batch');
                        if (empty($raw_hw_batch)) {
                            $raw_hw_batch = $this->input->post('batch_id');
                        }
                        $hw_batch_ids = $this->parse_multi_batch_ids($raw_hw_batch);
                        $hw_desc = trim(strip_tags((string)$this->input->post('description', TRUE)));
                        $hw_preview = $hw_desc !== '' ? mb_substr($hw_desc, 0, 80) : 'New Homework Assigned';
                        if (!empty($hw_batch_ids)) {
                            $this->notify_batches_enrolled_students(
                                $hw_batch_ids,
                                'Assignment',
                                'New Homework: ' . $hw_preview,
                                'student/homework',
                                'New Homework Added: ' . $hw_preview,
                                'homework'
                            );
                        }
                    }else{
                        $resp = array('status'=>0);
                    }
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            } 
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    /********   Homework  Manage End   ********/
    /********   Gallery Manage Start   ********/

    function gallery_table(){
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
                $like = array('title',$post['search']['value']);
            }else{
               $like = ''; 
            }
            if(isset($get['admin'])){
                if($get['admin']!=''){   
                    $like = array('admin_id',$get['admin']); 
                }
            }
            if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){  
                // $cond = '';
                $cond = array('admin_id'=>$this->session->userdata('uid'));
            }else if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 0){
                $cond = array('admin_id'=>$this->session->userdata('uid'));
            }else{
                $cond = array('admin_id'=>$this->session->userdata('admin_id'));
            }
            $gallery = $this->db_model->select_data('*','gallery use index (id)',$cond,$limit,array('id','desc'),$like,'','');
    
            if(!empty($gallery)){
               
                foreach($gallery as $gal){
                    $bannerLink = isset($gal['banner_link']) ? trim($gal['banner_link']) : '';
                    $safeBannerLink = html_escape($bannerLink);
                    if($gal['upload'] == 'URL'){
                        $editIcn = '<p class="actions_wrap"><a class="editVideoImgGalry btn_edit" title="Edit" data-id="'.$gal['id'].'" data-type="'.$gal['type'].'" data-url="'.$gal['video_url'].'" data-link="'.$safeBannerLink.'"><i class="fa fa-edit"></i></a>';
                        $viewIcn = '<a class="viewVideo btn_view" title="View" data-id="'.$gal['id'].'" data-url="'.$gal['video_url'].'"><i class="fa fa-eye"></i></a>';
                    $deleteIcn = '<a class="deleteData btn_delete" title="Delete" data-id="'.$gal['id'].'" data-table="gallery" data-file="uploads/gallery/'.$gal['image'].'"><i class="fa fa-trash"></i></a></p>';

                    }elseif($gal['type'] == 'Video'){
                        $editIcn = '<p class="actions_wrap"><a class="editVideoImgGalry btn_edit" title="Edit" data-id="'.$gal['id'].'" data-type="'.$gal['type'].'" data-video="'.base_url().'uploads/video/'.$gal['video'].'" data-link="'.$safeBannerLink.'"><i class="fa fa-edit"></i></a>';
                        $viewIcn = '<a class="viewVideo btn_view" title="View" data-id="'.$gal['id'].'" data-url="'.base_url().'uploads/video/'.$gal['video'].'"><i class="fa fa-eye"></i></a>';
                        $deleteIcn = '<a class="deleteData btn_delete" title="Delete" data-id="'.$gal['id'].'" data-table="gallery" data-file="uploads/video/'.$gal['video'].'"><i class="fa fa-trash"></i></a></p>';
                    }else{
                         $editIcn = '<p class="actions_wrap"><a class="editVideoImgGalry btn_edit" title="Edit" data-id="'.$gal['id'].'" data-type="'.$gal['type'].'" data-img="'.$gal['image'].'" data-link="'.$safeBannerLink.'"><i class="fa fa-edit"></i></a>';
                        $viewIcn = '<a class="viewImage btn_view" title="View" data-id="'.$gal['id'].'" data-img="uploads/gallery/'.$gal['image'].'"><i class="fa fa-eye"></i></a>';
                        $deleteIcn = '<a class="deleteData btn_delete" title="Delete" data-id="'.$gal['id'].'" data-table="gallery" data-file="uploads/gallery/'.$gal['image'].'"><i class="fa fa-trash"></i></a></p>';

                    }           
                    
                    // $editIcn = '<a class="editVideoImgGalry btn_edit" title="Edit" data-id="'.$gal['id'].'" data-video="'.$gal['video'].'" data-img="'.$gal['image'].'" data-type="'.$gal['type'].'"><i class="fa fa-edit"></i></a>';
                    $action = $editIcn.$viewIcn.$deleteIcn;
    
                    if($gal['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$gal['id'].'" data-table ="gallery" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$gal['id'].'" data-table ="gallery" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                    $name = $this->db_model->select_data('*','users use index (id)',array('id'=>$gal['admin_id']),1);
                    // print_r($name);
                     if($name){
                         if($name[0]['admin_id']==1 && $name[0]['super_admin'] == 1)
                         {
                             $added_by= $name[0]['name']."  (Super Admin) ";
                         }else{
                             $added_by = $name[0]['name']."  (Sub-Admin)";
                         }
                     // $added_by = $name[0]['name'];
                     }else{
                         $added_by = '';
                     }
                    $dataarray[] = array(
                                '<input type="checkbox" class="checkOneRow" value="'.$gal['id'].'">',
                                $count,
                                $gal['title'],
                                $gal['type'],
                                $statusDrop,
                                $action,
                                $added_by
                            ); 
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('gallery use index (id)',$cond,'','',$like,'','');
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    function add_gallery(){
       
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('title',TRUE))){
                $data_arr = $this->input->post(NULL,TRUE);
                $id = $this->input->post('id',TRUE);
                $hasBannerLinkField = $this->db->field_exists('banner_link', 'gallery');

                if($hasBannerLinkField){
                    $bannerLink = trim($this->input->post('banner_link', TRUE));
                    if($bannerLink != '' && !preg_match('/^https?:\/\//i', $bannerLink)){
                        $bannerLink = 'https://' . $bannerLink;
                    }
                    $data_arr['banner_link'] = $bannerLink;
                }else{
                    unset($data_arr['banner_link']);
                }

                if(!empty($id)){
                if($this->input->post('type',TRUE) == 'Image'){
                    if(isset($_FILES['image']) && !empty($_FILES['image']['name'])){
                        $image = $this->upload_media($_FILES,'uploads/gallery/','image');
                        if(is_array($image)){
                            $resp = array('status'=>'2', 'msg' => $image['msg']);
                            die();
                        }else{
                            $data_arr['upload'] = 'File';
                            $data_arr['image'] = $image;
                            $data_arr['admin_id'] = $_SESSION['uid'];
                        }
                    }
                    $data_arr['video_url'] = '';
                }else{
                    $data_arr['image'] = '';
                    if($hasBannerLinkField){
                        $data_arr['banner_link'] = '';
                    }
                }
               if($this->input->post('upload',TRUE) == 'File'){
                   if(isset($_FILES['video']) && !empty($_FILES['video']['name'])){
                        $video = $this->upload_media($_FILES,'uploads/video/','video');
                         if(is_array($video)){
                            $resp = array('status'=>'2', 'msg' => $video['msg']);
                            die();
                        }else{
                            $data_arr['video'] = $video;
                             $data_arr['status'] = 1;
                             $data_arr['admin_id'] = $_SESSION['uid'];
                        }
                   }
               }
                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->update_data_limit('gallery',$data_arr,array('id'=>$id),1);              
                if($ins==true){
                    $tp = strtolower($this->input->post('type',TRUE));
                    $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_gallery').' '.$tp.' '.$this->lang->line('ltr_updated_msg'));
                }else{
                    $resp = array('status'=>0);
                }
            }else{
                $data_arr['status'] = 1;
                if($this->input->post('type',TRUE) == 'Image'){
                    if(isset($_FILES['image']) && !empty($_FILES['image']['name'])){
                        $image = $this->upload_media($_FILES,'uploads/gallery/','image');
                        if(is_array($image)){
                            $resp = array('status'=>'2', 'msg' => $image['msg']);
                            die();
                        }else{
                            $data_arr['upload'] = 'File';
                            $data_arr['image'] = $image;
                            $data_arr['admin_id'] = $_SESSION['uid'];
                        }
                    }
                    $data_arr['video_url'] = '';
                }else{
                    $data_arr['image'] = '';
                    if($hasBannerLinkField){
                        $data_arr['banner_link'] = '';
                    }
                }
               if($this->input->post('upload',TRUE) == 'File'){
                   if(isset($_FILES['video']) && !empty($_FILES['video']['name'])){
                        $video = $this->upload_media($_FILES,'uploads/video/','video');
                         if(is_array($video)){
                            $resp = array('status'=>'2', 'msg' => $video['msg']);
                            die();
                        }else{
                            $data_arr['video'] = $video;
                             $data_arr['status'] = 1;
                             $data_arr['admin_id'] = $_SESSION['uid'];
                        }
                   }
               }
                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->insert_data('gallery',$data_arr);               
                if($ins==true){
                    $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_gallery').' '.$this->input->post('type',TRUE).$this->lang->line('ltr_added_msg'));
                }else{
                    $resp = array('status'=>0);
                }
            }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

     /********   Gallery Manage End   ********/

     /********   Profile Manage Start   ********/

    function admin_change_password(){  
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('new_pass',TRUE))){
                $res = $this->db_model->update_data_limit('users',$this->security->xss_clean(array('password'=>md5($this->input->post('new_pass',TRUE)))),array('id'=>$this->session->userdata('uid')),1);
                if($res){
                    $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_password_changed_msg'));
                }else{
                    $resp = array('status'=>0);
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }  
    }

    function update_teacher_profile(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('name',TRUE))){
                $data_arr = $this->input->post(NULL,TRUE);
                $role = $this->session->userdata('role');
                if($role == 'student'){
                    $path = 'uploads/students/';
                    $table = 'students';
                    unset($data_arr['batch_name']);
                }else{
                    $path = 'uploads/teachers/';
                    $table = 'users';
                }
                $profileImageColumn = ($role == 'student') ? 'image' : 'teach_image';
                $profileOwnerType = ($role == 'student') ? 'student' : 'teacher';
                $profileBucket = ($role == 'student') ? 'students' : 'teachers';
                $previousProfileImage = '';
                $uploadedProfileImage = '';
                if(isset($_FILES['image']) && !empty($_FILES['image']['name'])){
                    $previousProfile = $this->db->select($profileImageColumn)
                        ->get_where($table, array('id' => $this->session->userdata('uid')), 1)
                        ->row_array();
                    $previousProfileImage = !empty($previousProfile[$profileImageColumn])
                        ? (string) $previousProfile[$profileImageColumn]
                        : '';
                    $image = $this->upload_media($_FILES,$path,'image');
                    if(is_array($image)){
                        $resp = array('status'=>'2', 'msg' => $image['msg']);
                        echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                        die();
                    }else{
                        if($role == 'student'){
                            $data_arr['image'] = $image;
                        }else{
                            $data_arr['teach_image'] = $image;
                        }
                        $uploadedProfileImage = $image;
                    }
                }
                if($data_arr['password'] == ''){
                    unset($data_arr['password']);
                }else{
                    $data_arr['password'] = md5($data_arr['password']);
                }
                unset($data_arr['email']);
                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->update_data_limit($table,$data_arr,array('id'=>$this->session->userdata('uid')));               
                if($ins==true){
                    if($uploadedProfileImage !== ''){
                        $this->_finalize_profile_image_replacement(
                            $profileOwnerType,
                            (int) $this->session->userdata('uid'),
                            $profileBucket,
                            $previousProfileImage,
                            $uploadedProfileImage
                        );
                        $this->session->set_userdata('profile_img',$uploadedProfileImage);
                    }
                    $this->session->set_userdata('name',$data_arr['name']);
                    $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_profile_updated_msg'));
                }else{
                    $this->_discard_unsaved_upload($profileBucket, $uploadedProfileImage);
                    $resp = array('status'=>0,'data'=>$data_arr);
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            } 
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

     /********   Profile Manage End   ********/
     
    /********   Common start   ********/

    function change_status(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('id',TRUE))){
               
                $data_arr = $this->security->xss_clean(array('status'=>$this->input->post('status',TRUE)));
                if ($this->input->post('table',TRUE) === 'courses') {
                    $st = (int) $this->input->post('status',TRUE);
                    $data_arr['is_published'] = $st === 1 ? 1 : 0;
                }
                $ins = $this->db_model->update_Data_limit($this->input->post('table',TRUE),$data_arr,array('id'=>$this->input->post('id',TRUE)));
                if($ins){
                    
                    $resp = array('status'=>1);
                    $id = $this->input->post('id',TRUE);
                    if($this->input->post('table',TRUE) == 'students' && (int)$this->input->post('status',TRUE) === 0){
                        $this->db_model->update_data_limit('students use index (id)',array('login_status'=>0,'token'=>0),array('id'=>$id),1);
                    }
                    $studData = $this->db_model->select_data('student_id','leave_management use index (id)',array('id'=>$id),1);
                    if(!empty($studData)){
                        if($studData[0]['student_id']){
                            $title ="Leave status";
                            $where ="Leave";
                            $batch_id='';
                            $student_id=$studData[0]['student_id'];
                            if(!empty($where)){
                                $this->push_notification_android($batch_id='',$title,$where,$student_id);
                            }
                        }
                    }
                }else{
                    $resp = array('status'=>0);
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    function change_dropdown_Value(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('id',TRUE))){
                $ins = $this->db_model->update_Data_limit($this->input->post('table',TRUE),$this->security->xss_clean(array($this->input->post('column',TRUE)=>$this->input->post('value',TRUE))),array('id'=>$this->input->post('id',TRUE)));
                if($ins){
                    $resp = array('status'=>1);
                }else{
                    $resp = array('status'=>0);
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    function deleteData(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('id',TRUE))){
                $studData = '';
                if($this->input->post('table',TRUE) == 'students'){
                    $studData = $this->db_model->select_data('batch_id','students use index (id)',array('id'=>$this->input->post('id',TRUE)),1);
                }
                
                if($this->input->post('table',TRUE) == 'vacancy'){
                    $vacnData = $this->db_model->select_data('files','vacancy use index (id)',array('id'=>$this->input->post('id',TRUE)),1);
                    
                }
    
                if($this->input->post('table',TRUE) == 'questions'){
                    $questData = $this->db_model->select_data('subject_id,chapter_id','questions use index (id)',array('id'=>$this->input->post('id',TRUE)),1);
                }
                if($this->input->post('table',TRUE) == 'blog_comments'){
                   $res = $this->db_model->delete_data('blog_comments_reply',array('comment_id'=>$this->input->post('id',TRUE)));
                }
                if($this->input->post('table',TRUE) == 'students'){
                    $student_id = (int)$this->input->post('id',TRUE);
                    $this->db_model->delete_data('sudent_batchs',array('student_id'=>$student_id));
                    $this->db_model->delete_data('attendance',array('student_id'=>$student_id));
                    $this->db_model->delete_data('extra_class_attendance',array('student_id'=>$student_id));
                    $this->db_model->delete_data('leave_management',array('student_id'=>$student_id));
                    $this->db_model->delete_data('practice_result',array('student_id'=>$student_id));
                    $this->db_model->delete_data('mock_result',array('student_id'=>$student_id));
                    $this->db_model->delete_data('notifications',array('student_id'=>$student_id));
                    $this->db_model->delete_data('student_payment_history',array('student_id'=>$student_id));
                    $this->db_model->delete_data('certificate',array('student_id'=>$student_id));
                }
                $res = $this->db_model->delete_data($this->input->post('table',TRUE),array('id'=>$this->input->post('id',TRUE)));
                
                if($res){
                    if(!empty($studData) && $studData[0]['batch_id']!=''){
                        $this->db_model->update_with_increment('batches','no_of_student',array('id'=>$studData[0]['batch_id']),'minus',1);
                    }
                    
                    if(!empty($vacnData) && $vacnData[0]['files']!=''){
                        $path = FCPATH.'uploads/vacancy/';
                        $files = json_decode($vacnData[0]['files'],true);
                        foreach($files as $file){
                            if(file_exists($path.$file))
                                unlink($path.$file);
                        }
                    }
                    
                    $file = $this->input->post('file',TRUE);
                    if(isset($file) && ($this->input->post('file',TRUE) != '')){
                        unlink(FCPATH.$this->input->post('file',TRUE));
                    }
    
                    if(!empty($questData) && $questData[0]['subject_id']!=''){
                        $this->db_model->update_with_increment('subjects','no_of_questions',array('id'=>$questData[0]['subject_id']),'minus',1);
                        $this->db_model->update_with_increment('chapters','no_of_questions',array('id'=>$questData[0]['chapter_id']),'minus',1);
                    }

                    if($this->input->post('table',TRUE) == 'batches'){
                       $this->db_model->delete_data('batch_subjects',array('batch_id'=>$this->input->post('id')));
                      
                        $teacherData = $this->db_model->select_data('id,teach_batch','users use index (id)','FIND_IN_SET('.$this->input->post('id').', teach_batch) > 0');
                        
                        if(!empty($teacherData)){
                            foreach($teacherData as $teacher){
                                $newBatch = explode(',',$teacher['teach_batch']);
                                $key = array_search($this->input->post('id'),$newBatch);
                                unset($newBatch[$key]);
                                $this->db_model->update_data('users',array('teach_batch'=>implode(',',$newBatch)),array('id'=>$teacher['id']));
                            }
                        }
                    } 
    
                    $resp = array('status'=>'1', 'msg' =>$this->lang->line('ltr_deleted_msg'));
                }else{
                    $resp = array('status'=>'0'); 
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
    function leave_table(){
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
                $like = array('subject',$post['search']['value']);
                $or_like = '';
            }else{
               $like = ''; 
               $or_like = ''; 
            }

            $role = $this->session->userdata('role');
            if($role == 1){  
                $cond = array('admin_id'=>$this->session->userdata('uid'));
            }else if($role == 3){
                $cond = array('teacher_id'=>$this->session->userdata('uid'), 'admin_id' => $this->session->userdata('admin_id'));
            }else if($role == 'student'){
                $cond = array('student_id'=>$this->session->userdata('uid'), 'admin_id' => $this->session->userdata('admin_id'));
            } 
    
            $leaves = $this->db_model->select_data('*','leave_management use index (user_id)',$cond,$limit,array('id','desc'),$like,'','',$or_like);
    
            if(!empty($leaves)){
                
                foreach($leaves as $leave){
                    $action = '<p class="actions_wrap"><a class="viewLeave btn_view" title="View" data-id="'.$leave['id'].'"><i class="fa fa-eye"></i></a></p>';
                    if($leave['status'] == 1){
                        $statusDrop='<span style="color:green;">'.$this->lang->line('ltr_approved').'</span>';
                    }elseif($leave['status'] == 2){
                         $statusDrop='<span style="color:red;">'.$this->lang->line('ltr_decline').'</span>';
                    }else{
                        $statusDrop='<span style="color:red;">'.$this->lang->line('ltr_pending').'</span>';
                    }
    
                    if($role == 1){
                        $dataarray[] = array(
                            $count,
                            $vid['title'],
                            (!empty($batch)?$batch[0]['batch_name']:''),
                            $vid['subject'],
                            $vid['topic'],
                            $statusDrop,
                            $added_by,
                            $action
                        ); 
                    }else{
                        $dataarray[] = array(
                            $count,
                            $leave['subject'],
                            date('d-m-Y',strtotime($leave['added_at'])),
                            date('d-m-Y', strtotime($leave['from_date'])),
                            date('d-m-Y', strtotime($leave['to_date'])),
                            $leave['total_days'],
                            $statusDrop,
                            $action
                        ); 
                    }
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('leave_management use index (user_id)',$cond,'','',$like,'','',$or_like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
    function apply_leave(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('leave_msg',TRUE))){
                $data_arr = $this->input->post();
                $data_arr['from_date'] = date('Y-m-d', strtotime($this->input->post('from_date')));
                $data_arr['to_date'] = date('Y-m-d', strtotime($this->input->post('to_date')));
                $role = $this->session->userdata('role');
                if($role == '3')
                    $data_arr['teacher_id'] = $this->session->userdata('uid');
                else if($role == 'student')
                    $data_arr['student_id'] = $this->session->userdata('uid');
                $data_arr['admin_id'] = $this->session->userdata('admin_id');
                $data_arr['batch_id'] = $this->session->userdata('batch_id');
                $data_arr['status'] = 0; 
                $Datediff = strtotime($this->input->post('to_date')) - strtotime($this->input->post('from_date'));               
                $data_arr['total_days'] = abs(round($Datediff / 86400)); 
                
                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->insert_data('leave_management',$data_arr);
                if($ins==true){
                    $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_leave_apply_msg'));
                }else{
                    $resp = array('status'=>0);
                }
            }else{
                $resp = array('status'=>'0'); 
            } 
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
    function get_leave_data(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('id',TRUE))){
                $getLeave = $this->db_model->select_data('leave_msg, subject','leave_management use index (id)',array('id'=>$this->input->post('id')),1);
                if(!empty($getLeave)){
                    $resp = array('status'=>1,'data'=>$getLeave[0]);
                }else{
                    $resp = array('status'=>0);
                }
            }else{
                $resp = array('status'=>'0'); 
            }
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
    
    function manage_leaves($type){ // if student (type = 1), if teacher (type = 2)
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
        if($type == 1){
                $cond = array('student_id !='=>'0', 'leave_management.admin_id' => $this->session->userdata('uid'));
                $table = 'students';
                $join = array('students', 'leave_management.student_id = students.id');
            }else{
                $cond = array('teacher_id !='=>'0', 'leave_management.admin_id' => $this->session->userdata('uid'));
                $table = 'users';
                $join = array('users', 'leave_management.teacher_id = users.id');
            }
            if($post['search']['value'] != ''){
                $like = array($table.'.name',$post['search']['value']);
                $or_like = '';
            }else{
               $like = ''; 
               $or_like = ''; 
            }
            
            

            if(isset($get['id'])){
                if($get['id']!=''){   
                    if($type == 1){
                        $cond['student_id'] = $get['id'];  
                    }else{
                        $cond['teacher_id'] = $get['id'];  
                    }
                }
            }
    
            $users_leave = $this->db_model->select_data('leave_management.subject,leave_management.leave_msg,leave_management.total_days,leave_management.from_date,leave_management.to_date,leave_management.added_at,leave_management.status,leave_management.id as leave_id,'.$table.'.name','leave_management',$cond,$limit,array('leave_management.id','desc'),$like,$join,'',$or_like);
      
            if(!empty($users_leave)){
                
                foreach($users_leave as $leave){
                    $from_date = $leave['from_date'];
                    $current = strtotime(date("Y-m-d"));
                    $date    = strtotime($from_date);
                    
                    $action = '<p class="actions_wrap "><a class="viewLeave btn_view" title="View" data-id="'.$leave['leave_id'].'"><i class="fa fa-eye"></i></a></p>';
                    if(($current>$date) && ($leave['status']!=1)){
                        $statusDrop = ($leave['status'] == 2) ? '<span>'.$this->lang->line('ltr_decline').'</span>' : '<span>'.$this->lang->line('ltr_pending').'</span>';
                    }else{
                    $statusDrop = ($leave['status'] == 1) ? '<span style="color:green;">'.$this->lang->line('ltr_approved').'</span>' : '<select data-id="'.$leave['leave_id'].'" data-table ="leave_management" class="form-control changeStatus datatableSelect">
                        <option value="1" '.(($leave['status'] == 1) ? 'selected':'').'>'.$this->lang->line('ltr_approved').'</option>
                        <option value="2" '.(($leave['status'] == 2) ? 'selected':'').'>'.$this->lang->line('ltr_decline').'</option>
                        <option value="0" '.(($leave['status'] == 0) ? 'selected':'').'>'.$this->lang->line('ltr_pending').'</option>
                    </select>';
                    }  
                    $dataarray[] = array(
                        '<input type="checkbox" class="checkOneRow" value="'.$leave['leave_id'].'">',
                        $count,
                        $leave['name'],
                        
                        date('d-m-Y',strtotime($leave['added_at'])),
                        date('d-m-Y',strtotime($leave['from_date'])),
                        date('d-m-Y',strtotime($leave['to_date'])),
                        $leave['total_days'],
                        $statusDrop,
                        $action
                    ); 

                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('leave_management use index (user_id)',$cond,'','',$like,$join,'',$or_like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
  
    function student_manage_leaves(){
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
       
               
                $table = 'students';
                $join = array('students', 'leave_management.student_id = students.id');
                $batch_id = $this->session->userdata('batch_id');
            if(!empty($batch_id)){
                $where_in=array('leave_management.batch_id',$batch_id);
            }else{
                $where_in="";
            }
           
            if($post['search']['value'] != ''){
                $like = array($table.'.name',$post['search']['value']);
                $or_like = '';
            }else{
               $like = ''; 
               $or_like = ''; 
            }
            if($this->session->userdata('role') == 1 && $super == 1){ 
               $cond = array('student_id !='=>'0', 'leave_management.admin_id' => $this->session->userdata('uid'));
            }else if($this->session->userdata('role') == 1 && $super == 0){
                $cond = array('student_id !='=>'0', 'leave_management.admin_id' => $this->session->userdata('uid'));
            }else if($this->session->userdata('role') == 3 && $super == 0){
                $cond = array('student_id !='=>'0', 'leave_management.admin_id' => $this->session->userdata('admin_id'));
            }else{
               $cond = array('student_id !='=>'0', 'leave_management.admin_id' => $this->session->userdata('uid'));
            }
            $users_leave = $this->db_model->select_data('leave_management.subject,leave_management.leave_msg,leave_management.total_days,leave_management.from_date,leave_management.to_date,leave_management.added_at,leave_management.status,leave_management.id as leave_id,'.$table.'.name','leave_management',$cond,$limit,array('leave_management.id','desc'),$like,$join,'',$or_like,$where_in);

            if(!empty($users_leave)){
                
                foreach($users_leave as $leave){
                    $from_date = $leave['from_date'];
                    $current = strtotime(date("Y-m-d"));
                    $date    = strtotime($from_date);
                    
                    $action = '<p class="actions_wrap "><a class="viewLeave btn_view" title="View" data-id="'.$leave['leave_id'].'"><i class="fa fa-eye"></i></a></p>';
                    if(($current>$date) && ($leave['status']!=1)){
                        $statusDrop = ($leave['status'] == 2) ? '<span>'.$this->lang->line('ltr_decline').'</span>' : '<span>'.$this->lang->line('ltr_pending').'</span>';
                    }else{
                    $statusDrop = ($leave['status'] == 1) ? '<span style="color:green;">'.$this->lang->line('ltr_approved').'</span>' : '<select data-id="'.$leave['leave_id'].'" data-table ="leave_management" class="form-control changeStatus datatableSelect">
                        <option value="1" '.(($leave['status'] == 1) ? 'selected':'').'>'.$this->lang->line('ltr_approved').'</option>
                        <option value="2" '.(($leave['status'] == 2) ? 'selected':'').'>'.$this->lang->line('ltr_decline').'</option>
                        <option value="0" '.(($leave['status'] == 0) ? 'selected':'').'>'.$this->lang->line('ltr_pending').'</option>
                    </select>';
                    }  
                    $dataarray[] = array(
                        '<input type="checkbox" class="checkOneRow" value="'.$leave['leave_id'].'">',
                        $count,
                        $leave['name'],
                        
                        date('d-m-Y',strtotime($leave['added_at'])),
                        date('d-m-Y',strtotime($leave['from_date'])),
                        date('d-m-Y',strtotime($leave['to_date'])),
                        $leave['total_days'],
                        $statusDrop,
                        $action
                    ); 

                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('leave_management use index (user_id)',$cond,'','',$like,$join,'',$or_like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
    
    
    function get_student_name(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->get('q', true))){
                
                $user_name = $this->db_model->select_data('id,name','students',"name LIKE '%".$this->input->post('q')."%'");
                if(!empty($user_name)){
                    $resp = array('status'=>1, 'data'=>$user_name, 'message'=>'');
                }else{
                    $resp = array('status'=>2, 'message'=>$this->lang->line('ltr_no_result'));
                }
            }else{
                $resp = array('status'=>0);
            }
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
    function get_teacher_name(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->get('q', true))){
               
                $user_name = $this->db_model->select_data('id,name','users',"name LIKE '%".$this->input->post('q')."%' AND role = 3");
                if(!empty($user_name)){
                    $resp = array('status'=>1, 'data'=>$user_name, 'message'=>'');
                }else{
                    $resp = array('status'=>2, 'message'=>$this->lang->line('ltr_no_result'));
                }
            }else{
                $resp = array('status'=>0);
            }
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    // MOVED -> LiveClassAjax::add_live_class_jetsi() -- see LiveClassAjax.php
    function add_live_class_jetsi(){ /* stub - handled by LiveClassAjax via routes.php */ }
    // MOVED -> LiveClassAjax::edit_live_class_jetsi() -- see LiveClassAjax.php
    function edit_live_class_jetsi(){ /* stub - handled by LiveClassAjax via routes.php */ }
    // MOVED -> LiveClassAjax::add_live_class_Android() -- see LiveClassAjax.php
    function add_live_class_Android(){ /* stub - handled by LiveClassAjax via routes.php */ }
    // MOVED -> LiveClassAjax::live_class_jetsi_table() -- see LiveClassAjax.php
    function live_class_jetsi_table(){ /* stub - handled by LiveClassAjax via routes.php */ }
    
    // MOVED -> LiveClassAjax::live_class_list_teacher() -- see LiveClassAjax.php
    function live_class_list_teacher(){ /* stub - handled by LiveClassAjax via routes.php */ }

    // MOVED -> LiveClassAjax::live_class_history_table() -- see LiveClassAjax.php
    function live_class_history_table(){ /* stub - handled by LiveClassAjax via routes.php */ }
    
    function change_category(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('id',TRUE))){
                $ins = $this->db_model->update_Data_limit($this->input->post('table',TRUE),$this->security->xss_clean(array('category'=>$this->input->post('category',TRUE))),array('id'=>$this->input->post('id',TRUE)));
                if($ins){
                    $resp = array('status'=>1);
                }else{
                    $resp = array('status'=>0);
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    /********   Common End   ********/
    function insert_excell(){
        
    if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
	    require_once APPPATH.'third_party/phpexcel/PHPExcel.php';
        $this->excel = new PHPExcel(); 
    	$file_info = pathinfo($_FILES["result_file"]["name"]);
        $file_directory = "uploads/excel/";
        $new_file_name = date("d-m-Y ") . rand(000000, 999999) .".". $file_info["extension"];
        if($file_info["extension"]=='xlsx'){
            if(move_uploaded_file($_FILES["result_file"]["tmp_name"], $file_directory . $new_file_name))
            {   
                $file_type	= PHPExcel_IOFactory::identify($file_directory . $new_file_name);
                $objReader	= PHPExcel_IOFactory::createReader($file_type);
                $objPHPExcel = $objReader->load($file_directory . $new_file_name);
                $sheet_data	= $objPHPExcel->getActiveSheet()->toArray(null,true,true,true);
             array_shift($sheet_data);
             if(empty($sheet_data)){
                @unlink($file_directory . $new_file_name);
                echo json_encode(array('status'=>0,'msg'=>'Excel file is empty or has no data.'),JSON_UNESCAPED_SLASHES);
                return;
             }
            
                foreach($sheet_data as $data)
                {
                	$check=$this->db_model->select_data('*','questions',array('question'=>trim($data['A'])));
                	
                // 	if(!empty($check)){
                // 		continue;
                // 	}
                	switch ($data['F']) {
                      case $data['B']:
                        $answer='A';
                        break;
                      case $data['C']:
                        $answer='B';
                        break;
                      case $data['D']:
                        $answer='C';
                        break;
                      case $data['E']:
                        $answer='D';
                        break;
                    }
                   
                		$data_arr=array(
            				'subject_id'=>$_POST['subject_id'],
            				'chapter_id'=>$_POST['chapter_id'],
            				'question'=>trim($data['A']),
            				'options'=>json_encode(array($data['B'],$data['C'],$data['D'],$data['E'])),
            				'answer'=>$answer
            			);
            				
            			if($this->session->userdata('role') == 1){
                            $data_arr['admin_id'] = $this->session->userdata('uid');
                        }else{
                            $data_arr['admin_id'] = $this->session->userdata('admin_id');
                        }
                        
                        $data_arr['added_by'] = $this->session->userdata('uid');
                        $data_arr['status'] = 1;
            		    $data_arr = $this->security->xss_clean($data_arr);
            //  print_r($data_arr);
            //  	die();
                        $ins = $this->db_model->insert_data('questions',$data_arr);
                       
                            $this->db_model->update_with_increment('chapters','no_of_questions',array('id'=>$this->input->post('chapter_id',TRUE)),'plus',1);
                            $this->db_model->update_with_increment('subjects','no_of_questions',array('id'=>$this->input->post('subject_id',TRUE)),'plus',1);
            	}
            
            $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_question_added_msg'));
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            $resp = array('status'=>0);
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }
        
    }else{
         echo $this->lang->line('ltr_not_allowed_msg');
    }
    }
    
    function add_attendance(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $data= json_decode($this->input->post('ids',TRUE));
         
            for($i=0;$i<count($data);$i++){
                $data_arr['added_id'] = $this->session->userdata('uid');
                $data_arr['student_id'] = $data[$i];
                $data_arr['date'] = date('Y-m-d');
                $data_arr['time'] = date('h:i:s A');
                $data_arr['batch_id'] = $this->session->userdata('batch_id');
                $data_arr['admin_id'] = $this->session->userdata('admin_id');
                
                $check = $this->db_model->select_data('*','attendance',array('student_id'=>$data[$i],'date'=>date('Y-m-d'),'added_id'=>$this->session->userdata('uid')),'',array('id','desc'));
                
                if(empty($check)){
                    $ins = $this->db_model->insert_data('attendance',$data_arr);
                }
                
            }
            $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_attendance_added_msg'));
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }
    
    function add_attendance_extra(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            
            $data= json_decode($this->input->post('ids',TRUE));
            for($i=0;$i<count($data);$i++){
                $data_arr['added_id'] = $this->session->userdata('uid');
                $data_arr['student_id'] = $data[$i];
                $data_arr['date'] = date('Y-m-d');
                $data_arr['time'] = date('h:i:s A');
                $check = $this->db_model->select_data('*','extra_class_attendance',array('student_id'=>$data[$i],'date'=>date('Y-m-d')),'',array('id','desc'));
                if(empty($check)){
                    $ins = $this->db_model->insert_data('extra_class_attendance',$data_arr);
                }
                
            }
            $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_attendance_added_msg'));
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }
    function student_attendance($id,$month,$year){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post();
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
                $like = array('title',$post['search']['value']);
                $or_like = '';
            }else{
               $like = ''; 
               $or_like = ''; 
            }
        
            if($_SESSION['role']==1){
                $cond = array('student_id'=> $id,'admin_id'=>$_SESSION['uid']);
                $like = array('date',$year.'-'.$month);
            }else if($_SESSION['role']==3){
                $cond = array('student_id'=> $id,'added_id'=>$_SESSION['uid']);
                $like = array('date',$year.'-'.$month);
            }else{
                $cond = array('student_id'=> $id,'batch_id'=>$_SESSION['batch_id']);
                $like = array('date',$year.'-'.$month);
            }
            $notices = $this->db_model->select_data('*','attendance',$cond,$limit,array('id','desc'),$like,'','',$or_like);
        //   echo   $this->db->last_query();
            if(!empty($notices)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }
    
                foreach($notices as $not){
                   
                   if($this->session->userdata('role')==1){
                    $dataarray[] = array(
                        '<input type="checkbox" class="checkOneRow" value="'.$not['id'].'">',
                                $count,
                                $not['date'],
                                $not['time'],
                                'Present',
                                '<a class="deleteData btn_delete" title="Delete" data-id="'.$not['id'].'" data-table="attendance"><i class="fa fa-trash"></i></a></p>'
                            ); 
                    $count++;
                   }else{
                       $dataarray[] = array(
                           
                                $count,
                                $not['date'],
                                $not['time'],
                                'Present'
                            ); 
                    $count++;
                   }
                }
    
                $recordsTotal = $this->db_model->countAll('attendance',$cond,'','',$like,'','',$or_like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
    
    function student_attendance_extra_class($id,$month,$year){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post();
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
                $like = array('title',$post['search']['value']);
                $or_like = '';
            }else{
               $like = ''; 
               $or_like = ''; 
            }
        $cond = array('student_id'=> $id);
        $like = array('date',$year.'-'.$month);
            $notices = $this->db_model->select_data('*','extra_class_attendance',$cond,$limit,array('id','desc'),$like,'','',$or_like);
          //echo   $this->db->last_query();
            if(!empty($notices)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }
    
                foreach($notices as $not){
                   
                   if($this->session->userdata('role')==1){
                    $dataarray[] = array(
                        '<input type="checkbox" class="checkOneRow" value="'.$not['id'].'">',
                                $count,
                                $not['date'],
                                $not['time'],
                                'Present',
                                '<a class="deleteData btn_delete" title="Delete" data-id="'.$not['id'].'" data-table="attendance"><i class="fa fa-trash"></i></a></p>'
                            ); 
                    $count++;
                   }else{
                       $dataarray[] = array(
                           
                                $count,
                                $not['date'],
                                $not['time'],
                                'Present'
                            ); 
                    $count++;
                   }
                }
    
                $recordsTotal = $this->db_model->countAll('extra_class_attendance',$cond,'','',$like,'','',$or_like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
    // function multiDelete(){
    //     if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
    //         $data= json_decode($this->input->post('ids',TRUE));
    //         $table= $this->input->post('table_name',TRUE);
    //         $column= $this->input->post('column',TRUE);
    //         for($i=0;$i<count($data);$i++){
    //             $id = $data[$i];
    //             $this->db_model->delete_data($table,array($column=>$id));
    //         }
    //         $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_data_delete_msg'));
    //         echo json_encode($resp,JSON_UNESCAPED_SLASHES);
    //     }else{
    //         echo $this->lang->line('ltr_not_allowed_msg');
    //     }
    // }


    function multiDelete(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $data= json_decode($this->input->post('ids',TRUE));
            $table= $this->input->post('table_name',TRUE);
            $column= $this->input->post('column',TRUE);
            for($i=0;$i<count($data);$i++){
                $id = $data[$i];
                $admin_check = current($this->db_model->select_data('*',$table,array('id'=>$id)));
                if($admin_check['added_by']=='1'){
                   if($_SESSION['role']=='1'){
                    $this->db_model->delete_data($table,array($column=>$id));
                    $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_data_delete_msg'));
                   }else{
                    $resp = array('status'=>0,'msg'=>$this->lang->line('ltr_access_files_msg'));
                   }
                    // $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_data_delete_msg'));
                }else if($admin_check['added_by']!='1'){
                    $this->db_model->delete_data($table,array($column=>$id));
                    $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_data_delete_msg'));
                }
            }
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }


    function generateCertificate(){
        if(!(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest'))){
            echo $this->lang->line('ltr_not_allowed_msg');
            return;
        }
        $post = $this->input->post();
        $sid_cert = isset($post['id']) ? (int)$post['id'] : 0;
        $bid_cert = isset($post['batch_id']) ? (int)$post['batch_id'] : 0;
        if($sid_cert <= 0 || $bid_cert <= 0){
            echo json_encode(array('status'=>0,'msg'=>$this->lang->line('ltr_missing_parameters_msg')),JSON_UNESCAPED_SLASHES);
            return;
        }

        // Optional progress / attendance gating before issuing the certificate.
        $this->load->helper('course_progress');
        course_progress_ensure_schema($this->db);
        $track_cert = $this->db_model->select_data('*','batch_course_tracking',array('batch_id'=>$bid_cert),1);
        if(!empty($track_cert[0]['enforce_progress_for_certificate'])){
            course_progress_recompute_student_batch($this,$sid_cert,$bid_cert);
            $snap_cert = $this->db_model->select_data('*','student_batch_progress',array('student_id'=>$sid_cert,'batch_id'=>$bid_cert),1);
            $fail_cert_gate = false;
            if(empty($snap_cert)){
                $fail_cert_gate = true;
            }else{
                if(!empty($track_cert[0]['attendance_enabled']) && empty($snap_cert[0]['meets_attendance'])){
                    $fail_cert_gate = true;
                }
                if(!empty($track_cert[0]['certificate_progress_enabled']) && empty($snap_cert[0]['certificate_ready'])){
                    $fail_cert_gate = true;
                }
            }
            if($fail_cert_gate){
                echo json_encode(array('status'=>0,'msg'=>'Student has not met attendance / progress rules for this batch.'),JSON_UNESCAPED_SLASHES);
                return;
            }
        }

        // Issue the certificate row (if missing) and render the PDF to disk.
        $this->load->helper('certificate');
        $result = nexedu_issue_and_render_certificate($this, $sid_cert, $bid_cert);
        if(empty($result['ok'])){
            echo json_encode(array(
                'status' => 0,
                'msg'    => 'Certificate saved but PDF could not be generated. ' . (string)$result['msg'],
            ), JSON_UNESCAPED_SLASHES);
            return;
        }

        // Best-effort notification email; never let mail issues break the JSON
        // response so the admin still sees the success state.
        if(!empty($result['newly_issued'])){
            try {
                $student = $this->db_model->select_data('name,email','students',array('id'=>$sid_cert),1,array('id','desc'));
                $email = !empty($student[0]['email']) ? trim((string)$student[0]['email']) : '';
                $name  = !empty($student[0]['name'])  ? ucwords((string)$student[0]['name'])  : '';
                if($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)){
                    $title_row = $this->db_model->select_data('site_title','site_details','',1,array('id','desc'));
                    $title = !empty($title_row[0]['site_title']) ? $title_row[0]['site_title'] : 'Your Institute';
                    $subj  = $title . ' - ' . $this->lang->line('ltr_new_certificate');
                    $em_msg = $this->lang->line('ltr_hey') . ' ' . $name . ', '
                            . $this->lang->line('ltr_congratulation') . '<br/><br/>'
                            . $this->lang->line('ltr_successfully_enrolled') . '<br/><br/>'
                            . $this->lang->line('ltr_earned_certificate') . '<br/><br/>'
                            . '<a href="' . html_escape($result['url']) . '">'
                            . $this->lang->line('ltr_link') . '</a>';
                    @$this->SendMail($email, $subj, $em_msg);
                }
            } catch (Exception $mailEx) {
                log_message('error', 'Certificate notification email failed: ' . $mailEx->getMessage());
            }
        }

        echo json_encode(array(
            'status'           => 1,
            'msg'              => $this->lang->line('ltr_certificate_generated_msg'),
            'certificate_url'  => $result['url'],
            'certificate_file' => $result['filename'],
        ), JSON_UNESCAPED_SLASHES);
    }
    
    function updateCertificateSetting(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('heading',false))){
                $data_arr = html_escape($this->input->post(NULL, false));
              
                if(isset($_FILES['signature_image']) && !empty($_FILES['signature_image']['name'])){
                    $logo = $this->upload_media($_FILES,'./uploads/site_data/','signature_image');
                    if(is_array($logo)){
                        $resp = array('status'=>'2', 'msg' => $logo['msg']);
                        die();
                    }else{
                        $data_arr['signature_image'] = $logo;
                    }
                }
                if(isset($_FILES['certificate_logo']) && !empty($_FILES['certificate_logo']['name'])){
                    $logo = $this->upload_media($_FILES,'./uploads/site_data/','certificate_logo');
                    if(is_array($logo)){
                        $resp = array('status'=>'2', 'msg' => $logo['msg']);
                        die();
                    }else{
                        $data_arr['certificate_logo'] = $logo;
                    }
                }
                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->update_data_limit('certificate_setting',$data_arr,array('id'=>1),1);
                if($ins){
                    $resp = array('status'=>'1', 'msg' =>$this->lang->line('ltr_certificate_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
    function updatePrivacyPolicy(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('description',false))){
                $data_arr = html_escape($this->input->post(NULL, false));
                $description['description'] = $data_arr['privacy'];
                $data_arr1 = $this->security->xss_clean($description);
               $privacy_data = $this->db_model->select_data('*','privacy_policy_data',array('id'=>'1'),1);
               if(!empty($privacy_data)){
                $ins = $this->db_model->update_data_limit('privacy_policy_data',$data_arr1,array('id'=>1),1);
               }
               else{
                    $ins = $this->db_model->insert_data('privacy_policy_data',$data_arr1);
               }
                //echo $this->db->last_query();
                if($ins){
                    $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_privacy_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
     
     function updatetermcondition(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('description',false))){
                $data_arr = html_escape($this->input->post(NULL, false));
               $description['description'] = $data_arr['term_condition'];
                $data_arr1 = $this->security->xss_clean($description);
               $term_data = $this->db_model->select_data('*','term_condition_data',array('id'=>'1'),1);
               if(!empty($term_data)){
                $ins = $this->db_model->update_data_limit('term_condition_data',$data_arr1,array('id'=>1),1);
               }
               else{
                    $ins = $this->db_model->insert_data('term_condition_data',$data_arr1);
               }
             
                if($ins){
                    $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_terms_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
    
    // MOVED -> SubjectAjax::get_subject_list() -- see SubjectAjax.php
    function get_subject_list(){ /* stub - handled by SubjectAjax via routes.php */ }
    // MOVED -> LiveClassAjax::checkActiveLiveClass() -- see LiveClassAjax.php
    function checkActiveLiveClass(){ /* stub - handled by LiveClassAjax via routes.php */ }
    function certificate_pdf_view(){
        if(!(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest'))){
            echo $this->lang->line('ltr_not_allowed_msg');
            return;
        }
        $id = (int)$this->input->post('pdfu',TRUE);
        $batch_id = (int)$this->input->post('pdfb',TRUE);
        if($id <= 0 || $batch_id <= 0){
            echo json_encode(array(
                'status' => 0,
                'msg'    => $this->lang->line('ltr_missing_parameters_msg'),
            ), JSON_UNESCAPED_SLASHES);
            return;
        }

        $this->load->helper('certificate');
        $result = nexedu_render_certificate_pdf($this, $id, $batch_id, true);
        if(empty($result['ok'])){
            $msg = !empty($result['msg']) ? $result['msg'] : $this->lang->line('ltr_no_record_msg');
            echo json_encode(array(
                'status' => 0,
                'msg'    => $msg,
            ), JSON_UNESCAPED_SLASHES);
            return;
        }
        echo json_encode(array(
            'status'   => 1,
            'msg'      => 'Fetch Successfully.',
            'fileName' => $result['filename'],
            'filesUrl' => base_url('uploads/certificate/'),
        ), JSON_UNESCAPED_SLASHES);
    }
public function push_notification_android($batch_id='', $title='', $where='', $student_id='', $body='', $extra_data=array()){
        $CI =& get_instance();
        if (!isset($CI->onesignalhelper)) {
            $CI->load->library('OneSignalHelper');
        }

        $batch_name = '';
        $batches = array();
        if(!empty($batch_id)){
            $batches = explode(',', $batch_id);
            $first_batch = trim($batches[0]);
            if($first_batch !== ''){
                $batch_data = current($this->db_model->select_data('batch_name','batches',array('id' => $first_batch),''));
                $batch_name = (!empty($batch_data['batch_name'])) ? $batch_data['batch_name'] : '';
            }
        }

        $data = array_merge(
            is_array($extra_data) ? $extra_data : array(),
            array(
                'type' => !empty($where) ? $where : 'notice',
                'batch_id' => (string)$batch_id,
                'batch_name' => $batch_name
            )
        );
        $msgBody = ($body !== '' && $body !== null) ? (string)$body : (string)$title;

        if(!empty($batches)){
            $results = array();
            foreach($batches as $bid){
                $bid = trim($bid);
                if($bid !== ''){
                    $results[] = $CI->onesignalhelper->sendToBatch($bid, $title, $msgBody, $data);
                }
            }
            return !empty($results) ? $results[0] : false;
        }else if(!empty($student_id)){
            return $CI->onesignalhelper->sendToStudents(array($student_id), $title, $msgBody, $data);
        }else{
            return $CI->onesignalhelper->sendToAll($title, $msgBody, $data);
        }
    }

    // MOVED -> VideoAjax::push_notification_android_video($batch_id='', $title='', $where='', $student_id='', $videoId='', $url_video='', $videoType='') -- see VideoAjax.php
    public function push_notification_android_video($batch_id='', $title='', $where='', $student_id='', $videoId='', $url_video='', $videoType=''){ /* stub - handled by VideoAjax via routes.php */ }

    /**
     * CUSTOM NOTIFICATION SENDER - Manual trigger for video/notice notifications
     * Allows targeting enrolled students (by batch) or all students
     * 
     * @param video_id - ID of the video
     * @param batch_id - Target batch ID (for enrolled students)
     * @param target_type - 'batch' (enrolled only) or 'all' (all students)
     * @param resend - Force resend even if already sent
     */
    public function send_custom_notification() {
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {
            $video_id = $this->input->post('video_id', TRUE);
            $batch_id = $this->input->post('batch_id', TRUE);
            $target_type = $this->input->post('target_type', TRUE); // 'batch' or 'all'
            $notification_type = $this->input->post('notification_type', TRUE); // 'video' or 'notice'
            
            // Verify user is teacher/admin
            if($this->session->userdata('role') != 1 && $this->session->userdata('role') != 2) {
                die(json_encode(['status' => 'error', 'msg' => 'Unauthorized']));
            }

            $this->load->library('OneSignalHelper');
            $results = [];
            $success = true;

            try {
                if($notification_type == 'video') {
                    // Get video details
                    $video_data = $this->db_model->select_data('*', 'video_lectures', array('id' => $video_id));
                    if(empty($video_data)) {
                        die(json_encode(['status' => 'error', 'msg' => 'Video not found']));
                    }
                    
                    $video = $video_data[0];
                    $title = $video['title'];
                    $message = 'New Video: ' . $title;
                    $subject = isset($video['topic']) ? $video['topic'] : 'Video Lecture';
                    
                    // Extract YouTube video ID if URL is YouTube
                    $videoId = '';
                    $url = $video['url'];
                    if(!empty($url)) {
                        preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                        $videoId = isset($match[1]) ? $match[1] : '';
                    }
                    
                    $data = [
                        'type' => 'video_lecture',
                        'video_id' => $videoId,
                        'batch_id' => $batch_id,
                        'subject' => $subject
                    ];
                    
                    // Send based on target type
                    if($target_type == 'batch' && !empty($batch_id)) {
                        // Send to enrolled students in batch
                        $result = $this->onesignalhelper->sendToBatch(trim($batch_id), $title, $message, $data);
                        $results['onesignal_batch'] = $result;
                        $success = $success && $result['success'];
                    } elseif($target_type == 'all') {
                        // Send to all students
                        $result = $this->onesignalhelper->sendToAll($title, $message, $data);
                        $results['onesignal_all'] = $result;
                        $success = $success && $result['success'];
                    } else {
                        throw new Exception('Invalid target type. Use "batch" or "all"');
                    }
                    
                } elseif($notification_type == 'notice') {
                    // Get notice details
                    $notice_data = $this->db_model->select_data('*', 'notices', array('id' => $video_id));
                    if(empty($notice_data)) {
                        die(json_encode(['status' => 'error', 'msg' => 'Notice not found']));
                    }
                    
                    $notice = $notice_data[0];
                    $title = $notice['title'];
                    $message = $notice['description'];
                    
                    $data = [
                        'type' => 'notice',
                        'batch_id' => $batch_id
                    ];
                    
                    // Send based on target type
                    if($target_type == 'batch' && !empty($batch_id)) {
                        $result = $this->onesignalhelper->sendToBatch(trim($batch_id), $title, $message, $data);
                        $results['onesignal_batch'] = $result;
                        $success = $success && $result['success'];
                    } elseif($target_type == 'all') {
                        $result = $this->onesignalhelper->sendToAll($title, $message, $data);
                        $results['onesignal_all'] = $result;
                        $success = $success && $result['success'];
                    } else {
                        throw new Exception('Invalid target type. Use "batch" or "all"');
                    }
                }
                
                // Log the result
                log_message('info', 'Custom notification sent - Type: '.$notification_type.', Target: '.$target_type.', Results: '.json_encode($results));
                
                $response = [
                    'status' => $success ? 'success' : 'partial',
                    'msg' => $success ? 'Notification sent successfully!' : 'Notification sent with warnings',
                    'results' => $results,
                    'recipients' => isset($results['onesignal_batch']) ? $results['onesignal_batch']['response']['recipients'] : (isset($results['onesignal_all']) ? $results['onesignal_all']['response']['recipients'] : 0)
                ];
                
                die(json_encode($response));
                
            } catch(Exception $e) {
                log_message('error', 'Custom notification error: '.$e->getMessage());
                die(json_encode([
                    'status' => 'error',
                    'msg' => 'Error: '.$e->getMessage(),
                    'results' => $results
                ]));
            }
        }
    }

    /**
     * TEST: Debug video add flow
     */
    // MOVED -> VideoAjax::test_add_video_notification() -- see VideoAjax.php
    public function test_add_video_notification(){ /* stub - handled by VideoAjax via routes.php */ }

    /**
     * Check why notifications not working
     */
    public function diagnose_notifications() {
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {
            if($this->session->userdata('role') != 1) {
                die(json_encode(['error' => 'Unauthorized']));
            }

            $diagnosis = [];

            // 1. Check OneSignal Library
            try {
                $this->load->library('OneSignalHelper');
                $diagnosis['library_loaded'] = true;
            } catch(Exception $e) {
                $diagnosis['library_loaded'] = false;
                $diagnosis['library_error'] = $e->getMessage();
            }

            // 2. Check notifications table
            try {
                $notif_count = $this->db_model->countAll('notifications');
                $diagnosis['notifications_table_exists'] = true;
                $diagnosis['total_notifications'] = $notif_count;
            } catch(Exception $e) {
                $diagnosis['notifications_table_exists'] = false;
                $diagnosis['table_error'] = $e->getMessage();
            }

            // 3. Check students table
            try {
                $student_count = $this->db_model->countAll('students', array('status' => 1));
                $diagnosis['students_count'] = $student_count;
            } catch(Exception $e) {
                $diagnosis['students_error'] = $e->getMessage();
            }

            // 4. Check batches
            try {
                $batch_count = $this->db_model->countAll('batches');
                $diagnosis['batches_count'] = $batch_count;
                
                if($batch_count > 0) {
                    $batches = $this->db_model->select_data('id, batch_name', 'batches', array(), array(5, 0));
                    $diagnosis['sample_batches'] = $batches;
                }
            } catch(Exception $e) {
                $diagnosis['batches_error'] = $e->getMessage();
            }

            // 5. Check videos
            try {
                $video_count = $this->db_model->countAll('video_lectures', array('status' => 1));
                $diagnosis['videos_count'] = $video_count;
                
                if($video_count > 0) {
                    $videos = $this->db_model->select_data('id, title, batch, status', 'video_lectures', array('status' => 1), array(3, 0), array('id', 'DESC'));
                    $diagnosis['recent_videos'] = $videos;
                }
            } catch(Exception $e) {
                $diagnosis['videos_error'] = $e->getMessage();
            }

            // 6. Check OneSignal connection
            try {
                if(isset($this->onesignalhelper)) {
                    $test_result = $this->onesignalhelper->testConnection();
                    $diagnosis['onesignal_api'] = [
                        'success' => $test_result['success'],
                        'http_code' => $test_result['http_code'],
                        'recipients' => isset($test_result['response']['recipients']) ? $test_result['response']['recipients'] : 'Unknown'
                    ];
                }
            } catch(Exception $e) {
                $diagnosis['onesignal_error'] = $e->getMessage();
            }

            log_message('info', 'NOTIFICATION DIAGNOSIS: ' . json_encode($diagnosis));

            die(json_encode([
                'status' => 'success',
                'diagnosis' => $diagnosis,
                'timestamp' => date('Y-m-d H:i:s')
            ]));
        }
    }

    function readMoreWord($story_desc, $title='',$C_word='') {
        $chars = 90;
        if(!empty($C_word)){
            $chars =$C_word;
        }
        
        $count_word = strlen($story_desc);
        if($count_word>$chars){
            $readMore = '<a class="charaViewPopupModel" data-title="'.$title.'" data-word="'.$story_desc.'"  href="javascript:;">  .... </a>';
    	    $story_desc = substr($story_desc,0,$chars);  
    	    $story_desc = substr($story_desc,0,strrpos($story_desc,' '));  
    	    $story_desc = $story_desc.' '.$readMore;  
    	    return $story_desc;  
    	    
        }else{
            return $story_desc; 
        }
    }
    
    // MOVED -> SubjectAjax::readMoreChapter($story_desc, $title='',$C_word='') -- see SubjectAjax.php
    function readMoreChapter($story_desc, $title='',$C_word=''){ /* stub - handled by SubjectAjax via routes.php */ }
	
	function student_doubts_class($tid) {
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
				
                $like = array('name',$post['search']['value']);
                $or_like = '';
				$userdata = $this->db_model->select_data('id,name','students',array('student_doubts_class',"student_doubts_class.student_id = students.id"),'',array('id','desc'),$like);
				$usersId =array();
				foreach($userdata as $key){
					array_push($usersId,$key['id']);
				}
				$uId = implode(', ', $usersId);
				// $condd = "student_id in ($uId) AND teacher_id = $tid]";
					$condd = array('admin_id'=>$_SESSION['uid'],'teacher_id'=>$tid);
            }else{
               $like = ''; 
               $or_like = ''; 
            }
            
            if($this->session->userdata('role')==1){
                if(!empty($get['subject'])){
                    $cond = array('admin_id'=>$_SESSION['uid'],'subjects_id'=>$get['subject']);
                }else{
                    $cond = array('admin_id'=>$_SESSION['uid']);
                }
            }else{
                $cond = "teacher_id = $tid";
                if(!empty($get['subject'])){
                    $cond.=" AND subjects_id=".$get['subject']; 
                }
            }
		  
        		$doubts_data = $this->db_model->select_data('*','student_doubts_class',$cond,$limit,array('doubt_id','desc'));

            if(!empty($doubts_data)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }else if($role == '3'){
                    $profile = 'teacher';
                }
    
                foreach($doubts_data as $key=>$value){
                  
                    $userName =$this->db_model->select_data('name,image','students',array('id'=>$value['student_id']),1);
                    
                    $batchName = current($this->db_model->select_data('batch_name,start_date,end_date','batches',array('id'=>$value['batch_id']),1));
                    
                    $image = '<img src="'.nexedu_profile_avatar_url().'" title="'.(!empty($userName) ? html_escape($userName[0]['name']) : '').'" class="view_large_image">';
                    if(!empty($userName)){
                        $user_name =$this->readMoreWord($userName[0]['name'], 'Student Name',15);
                    }else{
                        $user_name='';
                    }

                    if(!empty($batchName)){
                        $batch_name =$this->readMoreWord(!empty($batchName['batch_name'])?$batchName['batch_name']:'', 'Batch Name',15);
                    }else{
                        $batch_name='';
                    }
                    $subName =$this->db_model->select_data('subject_name','subjects',array('id'=>$value['subjects_id']),1);
                    
                    if(!empty($subName)){
                        $sub_name =$this->readMoreWord($subName[0]['subject_name'], 'Subject Name',15);
                    }else{
                        $sub_name='';
                    }
                    
                    $chapter_Name="";
                    $chap_id =$value['chapters_id'];
                  
                    if(!empty($chap_id)){
                        $chapterCon = "id in ($chap_id)";
                    
	                $chapterName = current($this->db_model->select_data('chapter_name','chapters',$chapterCon,''));
                    }
                    else{
                        
                        $chapterName = '';
                    }
	                
	                if(!empty($chapterName)){
	                $chapter_Name =$this->readMoreWord($chapterName['chapter_name'], 'Subject Name',15);
	                $apru = !empty($value['appointment_time'])?'yes':'no';
					$statusDrop = ($value['status'] == 1) ? '<span class="greentext">'.$this->lang->line('ltr_approved').'</span>' : '<select data-id="'.$value['doubt_id'].'" data-apru="'.$apru.'" data-table ="student_doubts_class" data-userid="'.$value['student_id'].'" data-batchid="'.$value['batch_id'].'" class="form-control doubtStatus datatableSelect">
                        <option value="1" '.(($value['status'] == 1) ? 'selected':'').'>'.$this->lang->line('ltr_approve').'</option>
                        <option class="redtext" value="2" '.(($value['status'] == 2) ? 'selected':'').'>'.$this->lang->line('ltr_decline').'</option>
                        <option value="0" '.(($value['status'] == 0) ? 'selected':'').'>'.$this->lang->line('ltr_pending').'</option>
                    </select>';
					
	           }
					$doubtDate = ($value['appointment_date']!= '0000-00-00')?date('d-m-Y',strtotime($value['appointment_date'])):'';
					$doubtTime = !empty($value['appointment_time'])?$value['appointment_time']:'';
					$doubtDes = !empty($value['teacher_description'])?$value['teacher_description']:'';
					
					$action = '<p class="actions_wrap"><a class="appointmentDate" title="Date" data-startDate="'.date('d-m-Y').'" data-endDate="'.date('d-m-Y',strtotime($batchName['end_date'])).'" data-id="'.$value['doubt_id'].'" data-doubtDate="'.$doubtDate.'" data-doubtTime="'.$doubtTime.'" data-doubtDes="'.$doubtDes.'" data-userid="'.$value['student_id'].'" data-batchid="'.$value['batch_id'].'"><i class="fa fa-calendar"></i></a> 
				
                        <a class="doubtDeleteData btn_delete" title="Delete" data-id="'.$value['doubt_id'].'" data-table="student_doubts_class"><i class="fa fa-trash"></i></a></p>';
					
					$des =$this->readMoreWord($value['users_description'], $this->lang->line('ltr_description'),15);
	                $dataarray[] = array(
                                '<input type="checkbox" class="checkOneRow" value="'.$value['doubt_id'].'">',
                                $count,
                                $image.$user_name,
                                $batch_name,
                                $sub_name,
                                $chapter_Name,
                                $des,
                                $statusDrop,
								$action
                               
                        ); 
                
                $count++;
                }
               
                $recordsTotal = count($doubts_data);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
	
	function change_status_doubts(){
	   
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('id',TRUE))){
                $ins = $this->db_model->update_Data_limit($this->input->post('table',TRUE),$this->security->xss_clean(array('status'=>$this->input->post('status',TRUE))),array('doubt_id'=>$this->input->post('id',TRUE)));
                if($ins){
                    $resp = array('status'=>1);
                    $user_id = $this->input->post('student_id',TRUE);
                    $batch = $this->input->post('batch_id',TRUE);

					if(!empty($user_id)){
					  
						$title =$this->lang->line('ltr_doubts_class');
						$where ="doubtsClass";
						$batch_id= $batch;
						$this->push_notification_android($batch_id,$title,$where,$user_id);
					
                    }
                   
                }else{
                    $resp = array('status'=>0);
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
	
	function doubtsDeleteData(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('id',TRUE))){
                
                $res = $this->db_model->delete_data($this->input->post('table',TRUE),array('doubt_id'=>$this->input->post('id',TRUE)));
                
                if($res){
                    
                    $resp = array('status'=>'1', 'msg' =>$this->lang->line('ltr_deleted_msg'));
                }else{
                    $resp = array('status'=>'0'); 
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
	
	function edit_doubts(){
      
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('doubts_date',TRUE))){
                $data_arr = $this->input->post(NULL,TRUE);
               
                if($data_arr['doubt_id']=="all"){
                   // $data_up['admin_id'] = $this->session->userdata('uid');
                    $data_up['appointment_date'] = date('Y-m-d',strtotime($data_arr['doubts_date']));
                    $data_up['appointment_time'] = $data_arr['doubts_time'];
                   
                    $data_up['teacher_description'] = $data_arr['description'];
                    $replyUid = (int)$this->session->userdata('uid');
                    if ($replyUid > 0) {
                        $data_up['teacher_id'] = $replyUid;
                    }
                    $data_up['status'] = 1;
                    $data_up = $this->security->xss_clean($data_up);
                    $ids=json_decode($data_arr['ids']);
                    for($i=0;$i<count($ids);$i++){
                        $id = $ids[$i];
                        $ins = $this->db_model->update_data_limit('student_doubts_class',$data_up,array('doubt_id'=>$id),1);
                    }               
                    
                    if($ins==true){
                        $user_id = $this->input->post('student_id',TRUE);
                        if(!empty($user_id)){
                            $title ="Doubts Class";
                            $where ="doubtsClass";
                            $batch_id=$data_arr['batch_id'];
                            $this->push_notification_android($batch_id,$title,$where,$user_id);         
                        }
                        $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_updated_msg'));
                    }else{
                        $resp = array('status'=>0);
                    }
                }else{
                    $id = $data_arr['doubt_id'];
                    $data_up['admin_id'] = $this->session->userdata('uid');
                    $data_up['appointment_date'] = date('Y-m-d',strtotime($data_arr['doubts_date']));
                    $data_up['appointment_time'] = $data_arr['doubts_time'];
                   
                    $data_up['teacher_description'] = $data_arr['description'];
                    $replyUid = (int)$this->session->userdata('uid');
                    if ($replyUid > 0) {
                        $data_up['teacher_id'] = $replyUid;
                    }
                    $data_up['status'] = 1;
                    $data_up = $this->security->xss_clean($data_up);
                    
                                   
                    $ins = $this->db_model->update_data_limit('student_doubts_class',$data_up,array('doubt_id'=>$id),1);
                    if($ins==true){
                          $user_id = $this->input->post('student_id',TRUE);
                        if(!empty($user_id)){
                            $title ="Doubts Class";
                            $where ="doubtsClass";
                            $batch_id=$data_arr['batch_id'];
                            $this->push_notification_android($batch_id,$title,$where,$user_id);         
                        }
                        $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_updated_msg'));
                    }else{
                        $resp = array('status'=>0);
                    }
                }
                
                
            }else{
				$student_id = $this->session->userdata('uid');
				$batch_id = $this->session->userdata('batch_id');
				$arrayData=array(
								'student_id'=>$student_id,
								'batch_id'=>$batch_id,
								'admin_id'=>$_SESSION['admin_id'],
								);
				if(!empty($this->input->post('subject_id',TRUE))){
					$arrayData['subjects_id']= $this->input->post('subject_id',TRUE);
				}
				
				if(!empty($this->input->post('teacher_id',TRUE))){
					$arrayData['teacher_id']= $this->input->post('teacher_id',TRUE);
				}
				
				if(!empty($this->input->post('chapter_id',TRUE))){
					$arrayData['chapters_id']= $this->input->post('chapter_id',TRUE);
				}
				
				if(!empty($this->input->post('description',TRUE))){
					$arrayData['users_description']= $this->input->post('description',TRUE);
				}
				
				$checkusers = $this->db_model->select_data('doubt_id','student_doubts_class',array('teacher_id'=>$_POST['teacher_id'],'batch_id'=>$batch_id,'status'=>0,'student_id'=>$student_id,'subjects_id'=>$_POST['subject_id'],'chapters_id'=>$_POST['chapter_id']),'',array('doubt_id ','desc'));
				if(empty($checkusers)){
					$coundUsers = count($this->db_model->select_data('doubt_id ','student_doubts_class',array('teacher_id'=>$_POST['teacher_id'],'batch_id'=>$batch_id),'',array('doubt_id ','desc')));
					
					if($coundUsers<=10){
						
						$data_arr = $this->security->xss_clean($arrayData);
						$ins = $this->db_model->insert_data('student_doubts_class',$data_arr);
						$resp = array('status'=>1,'msg'=>$this->lang->line('ltr_doubt_request_msg'));
					}else{
						$resp = array('status'=>0,'msg'=>$this->lang->line('ltr_something_msg'));
					}
					
				}else{
					$resp = array('status'=>0,'msg'=> $this->lang->line('ltr_doubt_request_already_msg'));
				}
			} 
			echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
	
	function student_doubts_ask($id) {
        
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
				
                $like = array('name',$post['search']['value']);
                $or_like = '';
				$userdata = $this->db_model->select_data('id','students','','',array('id','desc'),$like);
				$usersId =array();
				foreach($userdata as $key){
					array_push($usersId,$key['id']);
				}
				$uId = implode(', ', $usersId);
				$condd = "student_id in ($uId) AND student_id = $id";
            }else{
               $like = ''; 
               $or_like = ''; 
            }
            
            
			$cond = "student_id = $id";
        		
            
         
            if(!empty($condd)){
				if(!empty($uId)){
					$doubts_data = $this->db_model->select_data('*','student_doubts_class',$condd,$limit,array('doubt_id','desc'));
				}else{
					$doubts_data = '';
				}
			}else{
				$doubts_data = $this->db_model->select_data('*','student_doubts_class',$cond,$limit,array('doubt_id','desc'),'','','',$or_like);
            }
            
            if(!empty($doubts_data)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }else if($role == '3'){
                    $profile = 'teacher';
                }
    
                foreach($doubts_data as $key=>$value){
                    
                    
                    $userName =$this->db_model->select_data('name,image','students',array('id'=>$value['student_id']),1);
                    
                    $batchName = $this->db_model->select_data('batch_name,start_date,end_date','batches',array('id'=>$value['batch_id']),1);
                    
                    $image = '<img src="'.nexedu_profile_avatar_url().'" title="'.html_escape($userName[0]['name']).'" class="view_large_image">';
                    $user_name =$this->readMoreWord($userName[0]['name'], 'Student Name',15);
                    
                    $batch_name =$this->readMoreWord(!empty($batchName[0]['batch_name'])?$batchName[0]['batch_name']:'', 'Batch Name',15);
                    
                    $subName =$this->db_model->select_data('subject_name','subjects',array('id'=>$value['subjects_id']),1);
                    
                    $sub_name =$this->readMoreWord($subName[0]['subject_name'], 'Subject Name',15);
                    
                    
                    $chap_id =$value['chapters_id'];
                    $chapterCon = "id in ($chap_id)";
	                $chapterName = $this->db_model->select_data('chapter_name','chapters',$chapterCon,'');
	                
	                $chapter_Name =$this->readMoreWord($chapterName[0]['chapter_name'], 'Subject Name',15);
	                $apru = !empty($value['appointment_time'])?'yes':'no';
					if($value['status'] == 1) { $statusDrop= '<span class="greentext">'.$this->lang->line('ltr_approved').'</span>' ;}else if($value['status'] == 2){ $statusDrop ='<span class="redtext">'.$this->lang->line('ltr_decline').'</span>' ;}else{ $statusDrop =$this->lang->line('ltr_pending') ;}
                        
					$doubtDate = ($value['appointment_date']!= '0000-00-00')?date('d-m-Y',strtotime($value['appointment_date'])):'';
					$doubtTime = !empty($value['appointment_time'])?$value['appointment_time']:'';
					$doubtDes = !empty($value['teacher_description'])?$value['teacher_description']:'';
					
					$action = '<p class="actions_wrap"><a class="appointmentDate hide" title="Date" data-startDate="'.date('d-m-Y').'" data-endDate="'.date('d-m-Y',strtotime($batchName[0]['end_date'])).'" data-id="'.$value['doubt_id'].'" data-doubtDate="'.$doubtDate.'" data-doubtTime="'.$doubtTime.'" data-doubtDes="'.$doubtDes.'"><i class="fa fa-calendar"></i></a> 
					<a class="viewDoubt btn_view" title="View" data-id="'.$value['doubt_id'].'"><i class="fa fa-eye"></i></a>
                        <a class="doubtDeleteData btn_delete" title="Delete" data-id="'.$value['doubt_id'].'" data-table="student_doubts_class"><i class="fa fa-trash"></i></a></p>';
					
					$des =$this->readMoreWord($value['users_description'], $this->lang->line('ltr_description'),15);
	                $dataarray[] = array(
                                $count,
                                $image.$user_name,
                                $batch_name,
                                $sub_name,
                                $chapter_Name,
                                $des,
                                $statusDrop,
								$action
                               
                        ); 
                
                $count++;
                }
               
                $recordsTotal = count($doubts_data);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
	
	function studentDoubtsAsk($id) {
        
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
				
                $like = array('name',$post['search']['value']);
                $or_like = '';
				$userdata = $this->db_model->select_data('id','users','','',array('id','desc'),$like);
				$usersId =array();
				foreach($userdata as $key){
					array_push($usersId,$key['id']);
				}
				$uId = implode(', ', $usersId);
				$condd = "teacher_id in ($uId) AND student_id = $id";
            }else{
               $like = ''; 
               $or_like = ''; 
            }
            
            
			$cond = "student_id = $id";
        		
            
         
            if(!empty($condd)){
				if(!empty($uId)){
					$doubts_data = $this->db_model->select_data('*','student_doubts_class',$condd,$limit,array('doubt_id','desc'));
				}else{
					$doubts_data = '';
				}
			}else{
				$doubts_data = $this->db_model->select_data('*','student_doubts_class',$cond,$limit,array('doubt_id','desc'),'','','',$or_like);
            }
            
            if(!empty($doubts_data)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }else if($role == '3'){
                    $profile = 'teacher';
                }
    
                foreach($doubts_data as $key=>$value){
                    
                    
                    $userName =$this->db_model->select_data('name,teach_image','users',array('id'=>$value['teacher_id']),1);
                    
                    $batchName = $this->db_model->select_data('batch_name,start_date,end_date','batches',array('id'=>$value['batch_id']),1);
                    
                    $image = '<img src="'.nexedu_profile_avatar_url().'" title="'.html_escape($userName[0]['name']).'" class="view_large_image">';
                    $user_name =$this->readMoreWord($userName[0]['name'], 'Student Name',15);
                    
                    $batch_name =$this->readMoreWord(!empty($batchName[0]['batch_name'])?$batchName[0]['batch_name']:'', 'Batch Name',15);
                    
                    $subName =$this->db_model->select_data('subject_name','subjects',array('id'=>$value['subjects_id']),1);
                    
                    $sub_name =$this->readMoreWord($subName[0]['subject_name'], 'Subject Name',15);
                    
                    
                    $chap_id =$value['chapters_id'];
                    $chapterCon = "id in ($chap_id)";
	                $chapterName = $this->db_model->select_data('chapter_name','chapters',$chapterCon,'');
	                
	                $chapter_Name =$this->readMoreWord($chapterName[0]['chapter_name'], 'Subject Name',15);
	                $apru = !empty($value['appointment_time'])?'yes':'no';
	                $disable='studentViewDoubt ';
					if($value['status'] == 1){
						$statusDrop='<span class="greentext">'.$this->lang->line('ltr_approve').'</span>';
					}else if($value['status'] == 2){
						$statusDrop='<span class="redtext">'.$this->lang->line('ltr_decline').'</span>';
					}else if($value['status'] == 0){
						$statusDrop=$this->lang->line('ltr_pending');
						$disable='';
					}
					
					$doubtDate = ($value['appointment_date']!= '0000-00-00')?date('d-m-Y',strtotime($value['appointment_date'])):'';
					$doubtTime = !empty($value['appointment_time'])?$value['appointment_time']:'';
					$doubtDes = !empty($value['teacher_description'])?$value['teacher_description']:'';
					
					$action = '<p class="actions_wrap">
					<a class="'.$disable.' btn_view" title="View" data-doubtDate="'.$doubtDate.'" data-doubtTime="'.$doubtTime.'" data-doubtDes="'.$doubtDes.'" data-id="'.$value['doubt_id'].'" ><i class="fa fa-eye"></i></a>
                     </p>';
					
					$des =$this->readMoreWord($value['users_description'], $this->lang->line('ltr_description'),15);
	                $dataarray[] = array(
                                $count,
                                $image.$user_name,
                                $batch_name,
                                $sub_name,
                                $chapter_Name,
                                $des,
                                $statusDrop,
								$action
                               
                        ); 
                
                $count++;
                }
               
                $recordsTotal = count($doubts_data);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
	
	function payment_history(){
        
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
            $get = $this->input->get(NULL,TRUE);
            // print_r($_SESSION);
            if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){  
                //  $con = array("student_id in ($uId)");
                $con='';
            }else if($this->session->userdata('role') == 1 && $super == 0){
                $con = array('admin_id'=>$this->session->userdata('uid'),"student_id in ($uId)");
            }else if($this->session->userdata('role') == 3 && $super == 0){
                $con = array('admin_id'=>$this->session->userdata('uid'),"student_id in ($uId)");
            }
             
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
				
                $like = array('name',$post['search']['value']);
                $or_like = '';
				$userdata = $this->db_model->select_data('id','students','','',array('id','desc'),$like);
				$usersId =array();
				foreach($userdata as $key){
					array_push($usersId,$key['id']);
				}
				$uId = implode(', ', $usersId);
				$condd = "student_id in ($uId)";
            }else{
               $like = ''; 
               $or_like = ''; 
            }
            if(isset($get['from_date']) || isset($get['to_date'])){
                if($get['from_date']!='' && $get['to_date']!=''){ 
                    $frm_date = $this->db->escape(date('Y-m-d',strtotime($get['from_date'])));
                    $to_date = $this->db->escape(date('Y-m-d',strtotime($get['to_date'])));
                    $con .= " date(create_at) >= $frm_date AND date(create_at) <= $to_date";
                }
            }
            if(!empty($condd)){
				if(!empty($uId)){
                    if(isset($get['from_date']) || isset($get['to_date'])){
                        if($get['from_date']!='' && $get['to_date']!=''){ 
                            $frm_date = $this->db->escape(date('Y-m-d',strtotime($get['from_date'])));
                            $to_date = $this->db->escape(date('Y-m-d',strtotime($get['to_date'])));
                           $condd .= " AND date(create_at) >= $frm_date AND date(create_at) <= $to_date";
                        }
                    }
					$doubts_data = $this->db_model->select_data('*','student_payment_history',$condd,$limit,array('id','desc'));
				}else{
					$doubts_data = '';
				}
			}else{
				$doubts_data = $this->db_model->select_data('*','student_payment_history',$con,$limit,array('id','desc'),'','','',$or_like);
            }
          
            
            if(!empty($doubts_data)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }else if($role == '3'){
                    $profile = 'teacher';
                }
     
            
                foreach($doubts_data as $key=>$value){
                  
                    $userName =$this->db_model->select_data('name,image,id','students',array('id'=>$value['student_id']),1);
                  if(!empty($userName)){
                    $batchName = $this->db_model->select_data('batch_name,start_date,end_date','batches',array('id'=>$value['batch_id']),1);
                    
                    $image = '<img src="'.nexedu_profile_avatar_url().'" title="'.html_escape($userName[0]['name']).'" class="view_large_image">';
                    $user_name =$this->readMoreWord($userName[0]['name'], 'Student Name',15);
                    
                    $batch_name =$this->readMoreWord(!empty($batchName[0]['batch_name'])?$batchName[0]['batch_name']:'', 'Batch Name',15);
				   
                    
	                $dataarray[] = array(
                                $count,
                                $image.$user_name.$userName[0]['id'],
                                $batch_name,
                                $value['mode'],
                                $value['transaction_id'],
                                $value['amount'].' '.$this->general_settings('currency_decimal_code'),
                                date('d-m-Y',strtotime($value['create_at'])),
                               
                        ); 
				  }
                $count++;
                }
                
                   
                $recordsTotal = count($doubts_data);
    
                $output = array(
                    "draw" => $post['draw'],
                    "recordsTotal" => $recordsTotal,
                    "recordsFiltered" => $recordsTotal,
                    "data" => !empty($dataarray)?$dataarray:'',
                );
    
            }else{
                $output = array(
                    "draw" => $post['draw'],
                    "recordsTotal" => 0,
                    "recordsFiltered" => 0,
                    "data" => array(),
                );
            }
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    public function SendMail($tomail='', $subject='', $msg=''){
            $frommail =$this->general_settings('smtp_mail');
            $frompwd =$this->general_settings('smtp_pwd');
            $title = $this->db_model->select_data('site_title','site_details','',1,array('id','desc'))[0]['site_title'];
            $this->load->library('email');
            
            $config = array();
            $config['protocol'] = $this->general_settings('server_type');
            $config['smtp_host'] = $this->general_settings('smtp_host');
            $config['smtp_port'] = $this->general_settings('smtp_port');
            $config['smtp_user'] = $frommail;
            $config['smtp_pass'] = $frompwd;
            $config['charset'] = "utf-8";
            $config['mailtype'] = "html";
            $config['smtp_crypto'] = $this->general_settings('smtp_encryption');
            $config['newline'] = "\r\n";
            
            $this->email->initialize($config);
            
            $this->email->from($frommail, $title);
            //$ci->email->bcc('example@gmail.com');
            $this->email->to($tomail);
            $this->email->subject($subject);
            $this->email->message($msg);
            @$this->email->send();
            return true;
        }
        
        function edit_email_setting(){
        if((int) $this->session->userdata('role') !== 1){
            http_response_code(403);
            echo json_encode(array('status'=>0,'msg'=>'Unauthorized'));
            return;
        }
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            
				if(!empty($this->input->post('server_type',TRUE))){
					$this->db_model->update_data_limit('general_settings',array('velue_text'=>$this->input->post('server_type',TRUE)),array('key_text'=>'server_type'),1);
				}
				
				if(!empty($this->input->post('smtp_host',TRUE))){
					$this->db_model->update_data_limit('general_settings',array('velue_text'=>$this->input->post('smtp_host',TRUE)),array('key_text'=>'smtp_host'),1);
				}
				
				if(!empty($this->input->post('smtp_username',TRUE))){
					$this->db_model->update_data_limit('general_settings',array('velue_text'=>$this->input->post('smtp_username',TRUE)),array('key_text'=>'smtp_mail'),1);
				}
				
				if(!empty($this->input->post('smtp_password',TRUE))){
					$this->db_model->update_data_limit('general_settings',array('velue_text'=>$this->input->post('smtp_password',TRUE)),array('key_text'=>'smtp_pwd'),1);
				}
				
				if(!empty($this->input->post('smtp_port',TRUE))){
					$this->db_model->update_data_limit('general_settings',array('velue_text'=>$this->input->post('smtp_port',TRUE)),array('key_text'=>'smtp_port'),1);
				}
				
				if(!empty($this->input->post('smtp_encryption',TRUE))){
					$this->db_model->update_data_limit('general_settings',array('velue_text'=>$this->input->post('smtp_encryption',TRUE)),array('key_text'=>'smtp_encryption'),1);
				}
			
				$resp = array('status'=>1,'msg'=>$this->lang->line('ltr_updated_msg'));
					
			    echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    function save_welcome_email_settings(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $clear_logo = $this->input->post('clear_welcome_logo', TRUE);

            $brand_name = trim((string) $this->input->post('welcome_email_brand_name', TRUE));
            $this->upsert_general_setting('welcome_email_brand_name', $brand_name, 'Welcome email brand display name');

            if ($clear_logo === '1' || $clear_logo === 1) {
                $this->upsert_general_setting('welcome_email_logo', '', 'Welcome email logo');
            }

            if (isset($_FILES['welcome_email_logo']) && !empty($_FILES['welcome_email_logo']['name'])) {
                $dir = FCPATH.'uploads/welcome_email/';
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
                $config['upload_path'] = './uploads/welcome_email/';
                $config['allowed_types'] = 'gif|jpg|jpeg|png|webp|svg';
                $config['max_size'] = '4096';
                $this->load->library('upload', $config);
                if ($this->upload->do_upload('welcome_email_logo')) {
                    $uploaddata = $this->upload->data();
                    $pic = $uploaddata['raw_name'];
                    $pic_ext = $uploaddata['file_ext'];
                    $image_name = $pic.'_'.date('ymdHis').$pic_ext;
                    rename('./uploads/welcome_email/'.$pic.$pic_ext, './uploads/welcome_email/'.$image_name);
                    $this->upsert_general_setting('welcome_email_logo', 'uploads/welcome_email/'.$image_name, 'Welcome email logo');
                } else {
                    $resp = array('status' => '0', 'msg' => strip_tags($this->upload->display_errors()));
                    echo json_encode($resp, JSON_UNESCAPED_SLASHES);
                    return;
                }
            }

            $resp = array('status' => '1', 'msg' => $this->lang->line('ltr_updated_msg'));
            echo json_encode($resp, JSON_UNESCAPED_SLASHES);
        } else {
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }
    
    
    function edit_firebase_setting(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){

            $where = array('key_text' => 'firebase_key');
            $check = $this->db_model->select_data('*','general_settings',$where);

            if(!empty($check)){
                
                if(!empty($this->input->post('firebase_key',TRUE))){
					$this->db_model->update_data_limit('general_settings',array('velue_text'=>$this->input->post('firebase_key',TRUE)),array('key_text'=>'firebase_key'),1);
                
                $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_updated_msg'));
                }
            }
            else{

                $data_arr['title'] = 'Firebase Accounts';
                $data_arr['key_text'] = 'firebase_key';
                $data_arr['velue_text'] = $_POST['firebase_key'];
                $data_arr = $this->security->xss_clean($data_arr);

                $result = $this->db_model->insert_data('general_settings',$data_arr);

                $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_added_msg'));

            }
				
					
			    echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
    
    function convertCurrency(){
        // print_r($_POST);
        // die();
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
               if(!empty($_POST['amount'])){
                   $amount = $_POST['amount'];
                   $from_currency =$this->general_settings('currency_code');
    			   $to_currency='INR';
                  $apikey = $this->general_settings('currency_converter_api');
                  $from_Currency = urlencode($from_currency);
                  $to_Currency = urlencode($to_currency);
                  $query =  "{$from_Currency}_{$to_Currency}";
                
                  // change to the free URL if you're using the free version
                  //$json = file_get_contents("https://free.currconv.com/api/v7/convert?q={$query}&compact=ultra&apiKey={$apikey}");
                  $url = "https://free.currconv.com/api/v7/convert?q={$query}&compact=ultra&apiKey={$apikey}";
                  $ch = curl_init();
                   curl_setopt ($ch, CURLOPT_URL, $url);
                   curl_setopt ($ch, CURLOPT_CONNECTTIMEOUT, 5);
                   curl_setopt ($ch, CURLOPT_RETURNTRANSFER, true);
                   $contents = curl_exec($ch);
                    
                  @$obj = json_decode($contents, true);
                  $val = isset($obj[$query]) ? floatval($obj[$query]) : 0.0;
                 
                  $total = $val * $amount;
                  $convert = number_format($total, 2, '.', '');
                  $resp = array('status'=>1,'convert'=>$convert);
               }else{
                  $resp = array('status'=>2);
               }		
			  echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }else{
                echo $this->lang->line('ltr_not_allowed_msg');
            } 
    }
        
        //new update
        // function add_book(){

        //     if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
        //         if(!empty($this->input->post('title',TRUE))){
        //             $data_arr = $this->input->post();
        //             $id = $this->input->post('id',TRUE);                
        //             if($this->session->userdata('role') == 1){
        //                 $data_arr['admin_id'] = $this->session->userdata('uid');
        //             }else{
        //                 $data_arr['admin_id'] = $this->session->userdata('admin_id');
        //             }
        //             //print_r($data_arr['batch']);
    
    
        //         if(!empty($id)){
        //             $batch_data = $data_arr['batch'];
        //             $data_arr['batch']=json_encode($data_arr['batch']);
        //             $data_arr['added_by'] = $this->session->userdata('uid');
        //             $data_arr['status'] = 1; 
        //             $data_arr['added_at'] = date('Y-m-d H:i:s'); 
        //              if(isset($_FILES['pdf_file']) && !empty($_FILES['pdf_file']['name'])){
        //                 $config['upload_path'] ='./uploads/book/';
        //                 $config['allowed_types'] = '*';
        //                 $config['max_size']    = '0';       
        //                 $this->load->library('upload', $config);
        //                 $filename = '';     
                        
        //                 if ($this->upload->do_upload('pdf_file')){
        //                     $uploaddata=$this->upload->data();
        //                     $pic=$uploaddata['raw_name'];
        //                     $pic_ext = $uploaddata['file_ext'];
        //                     $image=$pic.date('ymdHis').$pic_ext;
        //                     rename('./uploads/book/'.$pic.$pic_ext,'./uploads/book/'.$image);
                           
        //                   $data_arr['file_name'] =$image; 
        //                 }else{
        //                     $resp = array('status'=>'2', 'msg' => $this->upload->display_errors());
        //                     return $resp;
        //                 } 
        //             }    
        //             $data_arr = $this->security->xss_clean($data_arr);
        //             // $ins = $this->db_model->insert_data('book_pdf',$data_arr);
        //             $ins = $this->db_model->update_data_limit('book_pdf',$data_arr,array('id'=>$data_arr['id']),1);
        //             // echo $this->db->last_query();
        //             if($ins==true){
        //                 $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_book_update_msg'));
        //             }else{
        //                 $resp = array('status'=>0);
    
        //             }
        //         }else{
           
        //           $data_arr2['admin_id']= $data_arr['admin_id'];
        //           $data_arr2['title']= $data_arr['title'];                   
        //           $batch_data = $data_arr['batch_id'];
        //           $data_arr2['batch']=json_encode($data_arr['batch_id']);
        //           $data_arr2['subject']= $data_arr['subject_id'];                  
        //           $data_arr2['status'] = 1; 
        //           $data_arr2['added_by'] = $this->session->userdata('uid');
        //           $data_arr2['added_at'] = date('Y-m-d H:i:s'); 
        //              if(isset($_FILES['pdf_file']) && !empty($_FILES['pdf_file']['name'])){
        //                 $config['upload_path'] ='./uploads/book/';
        //                 $config['allowed_types'] = '*';
        //                 $config['max_size']    = '0';       
        //                 $this->load->library('upload', $config);
        //                 $filename = '';     
                        
        //                 if ($this->upload->do_upload('pdf_file')){
        //                     $uploaddata=$this->upload->data();
        //                     $pic=$uploaddata['raw_name'];
        //                     $pic_ext = $uploaddata['file_ext'];
        //                     $image=$pic.date('ymdHis').$pic_ext;
        //                     rename('./uploads/book/'.$pic.$pic_ext,'./uploads/book/'.$image);
                           
        //                   $data_arr2['file_name'] =$image; 
        //                 }else{
        //                     $resp = array('status'=>'2', 'msg' => $this->upload->display_errors());
        //                     return $resp;
        //                 } 
        //             }    
        //             $data_arr = $this->security->xss_clean($data_arr2);
        //   //     print_r($data_arr2);
        //   // die();
        //             $ins = $this->db_model->insert_data('book_pdf',$data_arr);
    
    
        //             if($ins==true){
                       
        //                     $data['batch_id'] = $batch_data[0];
        //                     $data['notification_type'] = "Library";
        //                     $data['msg'] = 'New Book Added';
        //                     $data['url'] = 'student/book';
        //                     $data['time'] = date('Y-m-d H:i:s');
        //                     $data['seen_by'] = '';
        //                     $student_data = $this->db_model->select_data('id','students', array('batch_id'=> $batch_data[0],'status'=>'1'));
        //                   for($i=0;$i<count($student_data);$i++){
        //                   $data['student_id'] = $student_data[$i]['id'];
        //                   $book_not = $this->db_model->insert_data('notifications',$data);  
        //                   }
                          
        //                 //send push notice
                        
        //                 for($i=0;$i<count($batch_data);$i++){
        //                     $title="add New Book";
        //                     $where ="addNewBook";
        //                     $batch_id=$batch_data[$i];
        //                     $this->push_notification_android($batch_id,$title,$where);
        //                 }
        //                  $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_book_added_msg'));
                         
        //             }else{
        //                 $resp = array('status'=>0);
        //             }
        //         }
            
        //             echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        //         } 
        //     }else{
        //         echo $this->lang->line('ltr_not_allowed_msg');
        //     } 
        // }
    /**
     * Parse any batch input (array, JSON array string, CSV, or scalar) into clean unique string IDs.
     */
    protected function parse_multi_batch_ids($raw)
    {
        $ids = array();
        if (is_array($raw)) {
            foreach ($raw as $item) {
                foreach ($this->parse_multi_batch_ids($item) as $subId) {
                    $ids[] = $subId;
                }
            }
        } elseif (is_string($raw) || is_numeric($raw)) {
            $str = trim((string) $raw);
            if ($str !== '') {
                $decoded = json_decode($str, true);
                if (is_array($decoded)) {
                    foreach ($decoded as $d) {
                        $val = (int) trim((string) $d, " \t\n\r\0\x0B\"[]");
                        if ($val > 0) $ids[] = (string) $val;
                    }
                } else {
                    foreach (explode(',', $str) as $piece) {
                        $val = (int) trim($piece, " \t\n\r\0\x0B\"[]");
                        if ($val > 0) $ids[] = (string) $val;
                    }
                }
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * Resolve human-readable batch names for a stored single or multi-batch value.
     */
    protected function resolve_multi_batch_names($raw_batch)
    {
        $ids = $this->parse_multi_batch_ids($raw_batch);
        if (empty($ids)) return '';
        $rows = $this->db->select('id, batch_name')
            ->from('batches')
            ->where_in('id', array_map('intval', $ids))
            ->get()->result_array();
        if (empty($rows)) return '';
        $map = array();
        foreach ($rows as $r) {
            $map[(string) $r['id']] = $r['batch_name'];
        }
        $names = array();
        foreach ($ids as $id) {
            if (isset($map[$id]) && $map[$id] !== '') {
                $names[] = $map[$id];
            }
        }
        return implode(', ', $names);
    }

    /**
     * Insert deduplicated in-app notifications and trigger batch FCM pushes for multiple batches.
     */
    protected function notify_batches_enrolled_students(array $batch_ids, $notif_type, $msg, $url, $push_title, $push_where, array $meta = array())
    {
        $batch_ids = $this->parse_multi_batch_ids($batch_ids);
        if (empty($batch_ids)) return;

        $notified_students = array();
        $now = date('Y-m-d H:i:s');
        $subName = trim((string)($meta['subject'] ?? ''));
        $chapName = trim((string)($meta['chapter'] ?? ''));

        foreach ($batch_ids as $bid) {
            $int_bid = (int) $bid;
            if ($int_bid <= 0) continue;

            $bRow = $this->db->select('batch_name')->get_where('batches', array('id' => $int_bid), 1)->row_array();
            $bName = !empty($bRow['batch_name']) ? trim((string)$bRow['batch_name']) : '';
            $parts = array_values(array_filter(array($bName, $subName, $chapName)));
            $suffix = !empty($parts) ? (' (' . implode(' • ', $parts) . ')') : '';
            $fullMsg = (string)$msg . $suffix;

            $rows = $this->db->query(
                "SELECT DISTINCT s.id
                   FROM students s
              LEFT JOIN sudent_batchs sb ON sb.student_id = s.id AND sb.batch_id = ?
                  WHERE s.status = 1 AND (s.batch_id = ? OR sb.batch_id = ?)",
                array($int_bid, $int_bid, $int_bid)
            )->result_array();

            foreach ($rows as $st) {
                $sid = (int) $st['id'];
                if ($sid <= 0 || isset($notified_students[$sid])) continue;
                $notified_students[$sid] = true;
                $this->db_model->insert_data('notifications', array(
                    'student_id'        => $sid,
                    'batch_id'          => (string) $int_bid,
                    'notification_type' => (string) $notif_type,
                    'msg'               => $fullMsg,
                    'url'               => (string) $url,
                    'time'              => $now,
                    'seen_by'           => '',
                ));
            }

            $this->push_notification_android((string) $int_bid, $push_title, $push_where, '', $fullMsg, $meta);
        }
    }

         function add_book(){
            if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
                $title_in = trim((string) $this->input->post('title', TRUE));
                if($title_in !== ''){
                    $id = (int) $this->input->post('id', TRUE);
                    $admin_id = ($this->session->userdata('role') == 1)
                        ? (int) $this->session->userdata('uid')
                        : (int) $this->session->userdata('admin_id');

                    $raw_batches = $this->input->post('batch');
                    if (empty($raw_batches)) {
                        $raw_batches = $this->input->post('batch_id');
                    }
                    $batch_ids = $this->parse_multi_batch_ids($raw_batches);
                    if (empty($batch_ids)) {
                        echo json_encode(array('status' => 0, 'msg' => 'Please select at least one batch.'), JSON_UNESCAPED_SLASHES);
                        return;
                    }

                    $subject_id = (int) ($this->input->post('subject_id', TRUE) ?: $this->input->post('subject', TRUE));
                    if ($subject_id <= 0) {
                        echo json_encode(array('status' => 0, 'msg' => 'Please select a subject.'), JSON_UNESCAPED_SLASHES);
                        return;
                    }

                    $batch_stored = count($batch_ids) === 1 ? (string) $batch_ids[0] : json_encode(array_values($batch_ids));
                    $row = array(
                        'admin_id' => $admin_id,
                        'title'    => $title_in,
                        'batch'    => $batch_stored,
                        'subject'  => (string) $subject_id,
                        'status'   => 1,
                        'added_by' => (int) $this->session->userdata('uid'),
                        'added_at' => date('Y-m-d H:i:s'),
                    );

                    $bookEncTicket = trim((string) $this->input->post('gdrive_enc_ticket', TRUE));
                    $bookEncMime   = trim((string) $this->input->post('gdrive_orig_mime', TRUE)) ?: 'application/pdf';
                    $bookEncSize   = (int) $this->input->post('gdrive_orig_size', TRUE);
                    $bookEncData   = null;
                    $gdrive_file_id_raw = trim((string) $this->input->post('gdrive_file_id', TRUE));
                    if ($gdrive_file_id_raw !== '') {
                        $this->load->library('GoogleDriveCredentialManager', null, 'gdrive');
                        $gId = GoogleDriveCredentialManager::extractDriveFileId($gdrive_file_id_raw);
                        if ($gId === '') {
                            echo json_encode(array('status' => 0, 'msg' => 'Invalid Google Drive link or file ID.'), JSON_UNESCAPED_SLASHES);
                            return;
                        }
                        if ($bookEncTicket !== '') {
                            $bookEncData = $this->gdrive->verifyUploadEncryptionTicket($admin_id, $bookEncTicket);
                            if (!$bookEncData) {
                                echo json_encode(array('status' => 0, 'msg' => 'Invalid or expired book encryption ticket.'), JSON_UNESCAPED_SLASHES);
                                return;
                            }
                            $row['file_name'] = 'gdrive_enc:' . $gId;
                        } else {
                            $row['file_name'] = 'gdrive:' . $gId;
                        }
                    } elseif(isset($_FILES['pdf_file']) && !empty($_FILES['pdf_file']['name'])){
                        if (!is_dir('./uploads/book/')) {
                            @mkdir('./uploads/book/', 0755, true);
                        }
                        $config = array(
                            'upload_path'   => './uploads/book/',
                            'allowed_types' => 'pdf',
                            'max_size'      => '0',
                        );
                        $this->load->library('upload');
                        $this->upload->initialize($config);
                        if ($this->upload->do_upload('pdf_file')){
                            $uploaddata = $this->upload->data();
                            $pic = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $uploaddata['raw_name']);
                            $pic_ext = strtolower((string) $uploaddata['file_ext']);
                            $new_name = $pic . '_' . date('ymdHis') . $pic_ext;
                            @rename('./uploads/book/' . $uploaddata['file_name'], './uploads/book/' . $new_name);
                            $row['file_name'] = $new_name;
                        } else {
                            echo json_encode(array('status' => 0, 'msg' => strip_tags($this->upload->display_errors())), JSON_UNESCAPED_SLASHES);
                            return;
                        }
                    } elseif ($id <= 0) {
                        echo json_encode(array('status' => 0, 'msg' => 'Please select a PDF file.'), JSON_UNESCAPED_SLASHES);
                        return;
                    }

                    $clean_row = $this->security->xss_clean($row);
                    $clean_row['batch'] = $batch_stored;

                    if($id > 0){
                        $ins = $this->db_model->update_data_limit('book_pdf', $clean_row, array('id' => $id, 'admin_id' => $admin_id), 1);
                        if ($ins && $bookEncData) {
                            $this->gdrive->saveMaterialEncryptionKey('book', $id, $admin_id, $bookEncData['key'], $bookEncData['iv'], $bookEncMime, $bookEncSize);
                        }
                        $resp = $ins
                            ? array('status' => 1, 'msg' => $this->lang->line('ltr_book_update_msg') ?: 'Book updated successfully.')
                            : array('status' => 0, 'msg' => 'Could not update book.');
                    } else {
                        if (!isset($clean_row['topic'])) {
                            $clean_row['topic'] = '';
                        }
                        $ins = $this->db_model->insert_data('book_pdf', $clean_row);
                        if($ins){
                            if ($bookEncData) {
                                $newBookId = (int) $this->db->insert_id();
                                if ($newBookId > 0) {
                                    $this->gdrive->saveMaterialEncryptionKey('book', $newBookId, $admin_id, $bookEncData['key'], $bookEncData['iv'], $bookEncMime, $bookEncSize);
                                }
                            }
                            $bookSubRow = $this->db->select('subject_name')->get_where('subjects', array('id' => $subject_id), 1)->row_array();
                            $bookSubName = !empty($bookSubRow['subject_name']) ? trim((string)$bookSubRow['subject_name']) : '';
                            $this->notify_batches_enrolled_students(
                                $batch_ids,
                                'Library',
                                'New Book: ' . $title_in,
                                'student/book',
                                'New Book Added',
                                'book',
                                array('subject' => $bookSubName, 'subject_id' => (string)$subject_id, 'title' => $title_in)
                            );
                            $resp = array('status' => 1, 'msg' => $this->lang->line('ltr_book_added_msg') ?: 'Book added successfully.');
                        } else {
                            $resp = array('status' => 0, 'msg' => 'Could not save book.');
                        }
                    }

                    echo json_encode($resp, JSON_UNESCAPED_SLASHES);
                }
            } else {
                echo $this->lang->line('ltr_not_allowed_msg');
            }
        }
        
	
   function add_library(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('title',TRUE))){
                $data_arr = $this->input->post();
               
                if($this->session->userdata('role') == 1){
                    $data_arr['admin_id'] = $this->session->userdata('uid');
                }else{
                    $data_arr['admin_id'] = $this->session->userdata('admin_id');
                }
                //print_r($data_arr['batch']);
                $data_arr['added_by'] = $this->session->userdata('uid');
				$data_arr['status'] =1;
                 if(isset($_FILES['pdf_file']) && !empty($_FILES['pdf_file']['name'])){
                    $config['upload_path'] ='./uploads/library/';
                    $config['allowed_types'] = '*';
                    $config['max_size']    = '0';       
                    $this->load->library('upload', $config);
                    $filename = '';     
                    
                    if ($this->upload->do_upload('pdf_file')){
                        $uploaddata=$this->upload->data();
                        $pic=$uploaddata['raw_name'];
                        $pic_ext = $uploaddata['file_ext'];
                        $image=$pic.date('ymdHis').$pic_ext;
                        rename('./uploads/library/'.$pic.$pic_ext,'./uploads/library/'.$image);
                       
                       $data_arr['file_name'] =$image; 
                    }else{
                        $resp = array('status'=>'2', 'msg' => $this->upload->display_errors());
                        return $resp;
                    } 
                }    
                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->insert_data('library_books',$data_arr);
                if($ins==true){
                    $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_added_msg'));
                }else{
                    $resp = array('status'=>0);
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            } 
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
	function library_table(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
            $get = $this->input->get(NULL,TRUE);
             $role = $this->session->userdata('role');
            $like ='';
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
                $like = array('title',$post['search']['value']);
                $or_like = '';
            }else{
               $or_like = ''; 
            }
			
            if($role == 1){  
                $cond = array('admin_id'=>$this->session->userdata('uid'));
            }else if($role == 3){
                $cond = array('added_by'=>$this->session->userdata('uid'), 'admin_id'=>$this->session->userdata('admin_id'));
            }else if($role == 'student'){
                $cond = array('admin_id'=>$this->session->userdata('admin_id'),'status'=>1);
            } 
    
            $videos = $this->db_model->select_data('*','library_books',$cond,$limit,array('id','desc'),$like,'','',$or_like);
            //echo $this->db->last_query();
            if(!empty($videos)){
                
                foreach($videos as $vid){
                    $action = '
                    <a class="viewPdf_ btn_view" title="View" data-id="'.$vid['id'].'" href="'.base_url('student/file-view/library/').$vid['id'].'" target="_blank" data-url="uploads/library/'.$vid['file_name'].'"><i class="fa fa-eye"></i></a>
                    <a class="deleteData btn_delete" title="Delete" data-id="'.$vid['id'].'" data-table="library_books"><i class="fa fa-trash"></i></a></p>';
                    
                    
                    if($vid['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$vid['id'].'" data-table ="library_books" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$vid['id'].'" data-table="library_books" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                    $added_by = $this->db_model->select_data('name','users use index (id)',array('id'=>$vid['added_by']),1)[0]['name'];
                 
                    if($role == 1){
                        $dataarray[] = array(
                            '<input type="checkbox" class="checkOneRow" value="'.$vid['id'].'">',
                            $count,
                            $vid['title'],
                            $vid['author_name'],
						    $added_by,
							$statusDrop,
                            $action
                        ); 
                    }else if($role == 3){
                        $dataarray[] = array(
                            '<input type="checkbox" class="checkOneRow" value="'.$vid['id'].'">',
                            $count,
                            $vid['title'],
                            $vid['author_name'],
                            $statusDrop,
                            $action
                        ); 
                    }else if($role == 'student'){
                        $action = '<p class="actions_wrap"><a class="viewPdf1 btn_view" title="View" href="'.base_url('student/file-view/library/').$vid['id'].'" target="_blank" data-id="'.$vid['id'].'" data-url="uploads/library/'.$vid['file_name'].'"><i class="fa fa-eye"></i></a></p>';
                        $dataarray[] = array(
                            $count,
                            $vid['title'],
                            $vid['author_name'],
                            $action
                        ); 
                    }
                    
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('library_books',$cond,'','',$like,'','',$or_like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
	
	function library_request(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
            $get = $this->input->get(NULL,TRUE);
             $role = $this->session->userdata('role');
            $like ='';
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
        
           
            if($role == 1){  
                $cond = array('admin_id'=>$this->session->userdata('uid'));
            }else if($role == 3){
                $cond = array('added_by'=>$this->session->userdata('uid'), 'admin_id'=>$this->session->userdata('admin_id'));
            }else if($role == 'student'){
                $cond = array('admin_id'=>$this->session->userdata('admin_id'),'user_id'=>$this->session->userdata('uid'));
            } 
    
            $videos = $this->db_model->select_data('*','library_request',$cond,$limit,array('id','desc'),$like);
            //echo $this->db->last_query();
            if(!empty($videos)){
        
                foreach($videos as $vid){
                    $action = '<a class="deleteData btn_delete" title="Delete" data-id="'.$vid['id'].'" data-table="library_request"><i class="fa fa-trash"></i></a></p>';
                    
					if($role == 'student'){
						if($vid['status'] == 1) { $statusDrop= '<span class="greentext">'.$this->lang->line('ltr_approved').'</span>' ;
						}else if($vid['status'] == 2){ $statusDrop ='<span class="redtext">'.$this->lang->line('ltr_decline').'</span>' ;
						}else{ $statusDrop =$this->lang->line('ltr_pending') ;}
					}else{
						$statusDrop = '<select data-id="'.$vid['id'].'" data-table ="library_request"  class="form-control changesStatus">
							<option class="greentext" value="1" '.(($vid['status'] == 1) ? 'selected':'').'>'.$this->lang->line('ltr_approve').'</option>
							<option class="redtext" value="2" '.(($vid['status'] == 2) ? 'selected':'').'>'.$this->lang->line('ltr_decline').'</option>
							<option value="0" '.(($vid['status'] == 0) ? 'selected':'').'>'.$this->lang->line('ltr_pending').'</option>
						</select>';
					}
                   
                    $userName = $this->db_model->select_data('*','students use index (id)',array('id'=>$vid['user_id']),1);
					$image = '<img src="'.nexedu_profile_avatar_url().'" title="'.(!empty($userName) ? html_escape($userName[0]['name']) : '').'" class="view_large_image">';
                    if(!empty($userName)){
                        $user_name =$this->readMoreWord($userName[0]['name'], 'Student Name',15);
                    }else{
                        $user_name='';
                    }
					$check_book = $this->db_model->select_data('*','library_books',array('id'=>$vid['library_id']),1);
                    if(!empty($check_book)){
						
						$book_name =$this->readMoreWord($check_book[0]['title'], 'Book Name',30);
						$author_name =$this->readMoreWord($check_book[0]['author_name'], 'Author Name',30);
						$file_name =$check_book[0]['id'];
					}else{
						$book_name ='';
						$author_name ='';
						$file_name='';
					}
                    if($role == 1){
                        $dataarray[] = array(
                            '<input type="checkbox" class="checkOneRow" value="'.$vid['id'].'">',
                            $count,
                            $image.$user_name,
                            $book_name,
						    date('d-m-Y',strtotime($vid['request_date'])),
							($vid['approved_date'] !='0000-00-00 00:00:00')? date('d-m-Y',strtotime($vid['approved_date'])) :'',
							$statusDrop,
                            $action
                        ); 
                    }else if($role == 3){
                        $dataarray[] = array(
                            '<input type="checkbox" class="checkOneRow" value="'.$vid['id'].'">',
                            $count,
                            $image.$user_name,
                            $book_name,
                            date('d-m-Y',strtotime($vid['request_date'])),
							($vid['approved_date'] !='0000-00-00 00:00:00')? date('d-m-Y',strtotime($vid['approved_date'])) :'',
							$statusDrop,
                            $action
                        ); 
                    }else if($role == 'student'){
                        $action = '<p class="actions_wrap"><a class="viewPdf_1 btn_view" title="View" href="'.base_url('student/file-view/library/').$file_name.'" target="_blank"><i class="fa fa-eye"></i></a></p>';
                        $dataarray[] = array(
                            $count,
                            $book_name,
                            $author_name,
                            date('d-m-Y',strtotime($vid['request_date'])),
							($vid['approved_date'] !='0000-00-00 00:00:00')? date('d-m-Y',strtotime($vid['approved_date'])) :'',
							$statusDrop,
							($vid['status']==1)? $action:''
                            
							
                        ); 
                    }
                    
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('library_request',$cond,'','',$like,'','');
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
	
	function changeStatus(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('table',TRUE))){
				if(($this->input->post('table',TRUE)=='library_request')){
					$date= date('Y-m-d H:i:s');
					$ins = $this->db_model->update_Data_limit($this->input->post('table',TRUE),$this->security->xss_clean(array('status'=>$this->input->post('status',TRUE),'approved_date'=>$date)),array('id'=>$this->input->post('id',TRUE)));
				}
                if($ins){
                    $resp = array('status'=>1);
                   
                }else{
                    $resp = array('status'=>0);
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
    function preview_change(){
        
         if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
           
            $data['id'] = $this->input->post('id',TRUE);
            $preview = array('preview_type' => $this->input->post('preview_type',TRUE));
            // print_r($preview);
			$data = $this->security->xss_clean($data);
			$ins = $this->db_model->update_Data_limit('video_lectures',$preview,array('id'=>$data['id']));
			                    
                if($ins){
                    $resp = array('status'=>1);
                   
                }else{
                    $resp = array('status'=>0);
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        
    }
	
	function add_request(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('id',TRUE))){
				
				$user_id =$this->session->userdata('uid');
				$cond = array('user_id'=>$user_id,'library_id'=>$this->input->post('id',TRUE));
				$check_request = $this->db_model->select_data('*','library_request',$cond,'',array('id','desc'));
				if(empty($check_request)){
					$data_arr['user_id'] =$user_id;
					$data_arr['library_id'] =$this->input->post('id',TRUE);
					$data_arr['admin_id'] =$this->session->userdata('admin_id');
					$data_arr['request_date'] =date('Y-m-d H:i:s');
					$data_arr = $this->security->xss_clean($data_arr);
					$ins = $this->db_model->insert_data('library_request',$data_arr);
					
					if($ins){
						$resp = array('status'=>1,'msg'=>$this->lang->line('ltr_added_msg'));
					   
					}else{
						$resp = array('status'=>0,'msg'=>$this->lang->line('ltr_something_msg'));
					}
				}else{
					$resp = array('status'=>0,'msg'=>$this->lang->line('ltr_request_exists'));
				}
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    public function edit_library_module(){
         $common = $this->db_model->select_data('*',$_POST['table_name'],array('id'=> $_POST['id'])); 
         echo json_encode($common);
    }
	
    function book_table(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL, TRUE) ?: array();
            $get  = $this->input->get(NULL, TRUE) ?: array();
            $role = $this->session->userdata('role');
            $super = $this->session->userdata('super_admin');

            if(isset($post['length']) && $post['length'] > 0){
                $start = !empty($post['start']) ? (int) $post['start'] : 0;
                $limit = array((int) $post['length'], $start);
                $count = $start + 1;
            } else {
                $limit = '';
                $count = 1;
            }

            $or_like = '';
            $like = '';

            if($role == 1){
                $cond = array('admin_id' => (int) $this->session->userdata('uid'));
            } elseif($role == 3){
                $cond = array('admin_id' => (int) $this->session->userdata('admin_id'));
            } elseif($role == 'student'){
                $cond = array(
                    'admin_id' => (int) $this->session->userdata('admin_id'),
                    'status'   => 1,
                    'batch'    => (string) $this->session->userdata('batch_id'),
                );
            } else {
                $cond = '';
            }

            if(!empty($post['search']['value'])){
                $like = array('title', $post['search']['value']);
            }
            if(!empty($get['subject'])){
                if(is_array($cond)) $cond['subject'] = $get['subject'];
                else $cond = array('subject' => $get['subject']);
            }

            $videos = $this->db_model->select_data('*', 'book_pdf use index (id)', $cond, $limit, array('id', 'desc'), $like, '', '', $or_like);
            $dataarray = array();

            if(!empty($videos)){
                foreach($videos as $vid){
                    $batch_csv = implode(',', $this->parse_multi_batch_ids($vid['batch']));
                    $bach_name = html_escape($this->resolve_multi_batch_names($vid['batch']));
                    $sub_rows  = $this->db_model->select_data('subject_name', 'subjects use index (id)', array('id' => (int) $vid['subject']), 1);
                    $sub_name  = !empty($sub_rows[0]['subject_name']) ? html_escape($sub_rows[0]['subject_name']) : '';
                    $safe_title = html_escape($vid['title']);
                    $safe_file  = html_escape($vid['file_name']);

                    $can_edit = ($role == 1) || ($role == 3 && (int) $this->session->userdata('uid') === (int) $vid['added_by']);
                    $view_prefix = ($role == 3) ? 'teacher' : (($role == 'student') ? 'student' : 'admin');
                    $view_href   = base_url($view_prefix . '/file-view/book/' . (int) $vid['id']);

                    if($can_edit){
                        $action = "<p class='actions_wrap'>"
                            . "<a class='edit_book btn_edit' title='Edit' data-batch='" . html_escape($batch_csv) . "' data-subject='" . (int) $vid['subject'] . "' data-title='" . $safe_title . "' data-table='book_pdf' data-id='" . (int) $vid['id'] . "' data-file='" . $safe_file . "'><i class='fa fa-edit'></i></a>"
                            . "<a class='viewPdf_ btn_view' title='View' data-id='" . (int) $vid['id'] . "' href='" . $view_href . "' target='_blank' data-url='uploads/book/" . $safe_file . "'><i class='fa fa-eye'></i></a>"
                            . "<a class='deleteData btn_delete' title='Delete' data-id='" . (int) $vid['id'] . "' data-table='book_pdf'><i class='fa fa-trash'></i></a></p>";

                        if((int) $vid['status'] === 1){
                            $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="' . (int) $vid['id'] . '" data-table="book_pdf" data-status="0" href="javascript:;">' . $this->lang->line('ltr_active') . '</a></div>';
                        } else {
                            $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_red_bg changeStatusButton" data-id="' . (int) $vid['id'] . '" data-table="book_pdf" data-status="1" href="javascript:;">' . $this->lang->line('ltr_inactive') . '</a></div>';
                        }
                    } else {
                        $action = "<p class='actions_wrap'>"
                            . "<a class='viewPdf_ btn_view' title='View' data-id='" . (int) $vid['id'] . "' href='" . $view_href . "' target='_blank' data-url='uploads/book/" . $safe_file . "'><i class='fa fa-eye'></i></a></p>";
                        $statusDrop = ((int) $vid['status'] === 1)
                            ? '<div class="admin_tbl_status_wrap disabled button_disbled_cursor"><a class="tbl_status_btn light_sky_bg" href="javascript:;">' . $this->lang->line('ltr_active') . '</a></div>'
                            : '<div class="admin_tbl_status_wrap disabled button_disbled_cursor"><a class="tbl_status_btn light_red_bg" href="javascript:;">' . $this->lang->line('ltr_inactive') . '</a></div>';
                    }

                    $name = $this->db_model->select_data('name,role,super_admin', 'users use index (id)', array('id' => (int) $vid['added_by']), 1);
                    $added_by = '';
                    if(!empty($name[0])){
                        $added_by = html_escape($name[0]['name']) . (((int) $name[0]['role'] === 1) ? ' (Admin)' : ' (Teacher)');
                    }

                    if($role == 'student'){
                        $dataarray[] = array($count, $safe_title, $sub_name, $action);
                    } else {
                        $dataarray[] = array(
                            '<input type="checkbox" class="checkOneRow" value="' . (int) $vid['id'] . '">',
                            $count,
                            $safe_title,
                            $bach_name,
                            $sub_name,
                            $statusDrop,
                            $added_by,
                            $action,
                        );
                    }
                    $count++;
                }

                $recordsTotal = $this->db_model->countAll('book_pdf use index (id)', $cond, '', '', $like, '', '', $or_like);
                $output = array(
                    'draw'            => isset($post['draw']) ? (int) $post['draw'] : 0,
                    'recordsTotal'    => $recordsTotal,
                    'recordsFiltered' => $recordsTotal,
                    'data'            => $dataarray,
                );
            } else {
                $output = array(
                    'draw'            => isset($post['draw']) ? (int) $post['draw'] : 0,
                    'recordsTotal'    => 0,
                    'recordsFiltered' => 0,
                    'data'            => array(),
                );
            }
            echo json_encode($output, JSON_UNESCAPED_SLASHES);
        } else {
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }
    /*Book manage end*/

    /*Notes manage start*/
    function add_notes(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $title_in = trim((string) $this->input->post('title', TRUE));
            if($title_in !== ''){
                $id = (int) $this->input->post('id', TRUE);
                $admin_id = ($this->session->userdata('role') == 1)
                    ? (int) $this->session->userdata('uid')
                    : (int) $this->session->userdata('admin_id');

                $batch_ids = $this->parse_multi_batch_ids($this->input->post('batch'));
                if (empty($batch_ids)) {
                    echo json_encode(array('status' => 0, 'msg' => 'Please select at least one batch.'), JSON_UNESCAPED_SLASHES);
                    return;
                }

                $subject_id = (int) $this->input->post('subject', TRUE);
                $topic_id   = trim((string) $this->input->post('topic', TRUE));
                if ($subject_id <= 0 || $topic_id === '') {
                    echo json_encode(array('status' => 0, 'msg' => 'Please select both subject and chapter.'), JSON_UNESCAPED_SLASHES);
                    return;
                }

                $batch_stored = count($batch_ids) === 1 ? (string) $batch_ids[0] : json_encode(array_values($batch_ids));
                $row = array(
                    'admin_id' => $admin_id,
                    'title'    => $title_in,
                    'batch'    => $batch_stored,
                    'subject'  => (string) $subject_id,
                    'topic'    => $topic_id,
                    'status'   => 1,
                    'added_by' => (int) $this->session->userdata('uid'),
                    'added_at' => date('Y-m-d H:i:s'),
                );

                $noteEncTicket = trim((string) $this->input->post('gdrive_enc_ticket', TRUE));
                $noteEncMime   = trim((string) $this->input->post('gdrive_orig_mime', TRUE)) ?: 'application/pdf';
                $noteEncSize   = (int) $this->input->post('gdrive_orig_size', TRUE);
                $noteEncData   = null;
                $gdrive_file_id_raw = trim((string) $this->input->post('gdrive_file_id', TRUE));
                if ($gdrive_file_id_raw !== '') {
                    $this->load->library('GoogleDriveCredentialManager', null, 'gdrive');
                    $gId = GoogleDriveCredentialManager::extractDriveFileId($gdrive_file_id_raw);
                    if ($gId === '') {
                        echo json_encode(array('status' => 0, 'msg' => 'Invalid Google Drive link or file ID.'), JSON_UNESCAPED_SLASHES);
                        return;
                    }
                    if ($noteEncTicket !== '') {
                        $noteEncData = $this->gdrive->verifyUploadEncryptionTicket($admin_id, $noteEncTicket);
                        if (!$noteEncData) {
                            echo json_encode(array('status' => 0, 'msg' => 'Invalid or expired notes encryption ticket.'), JSON_UNESCAPED_SLASHES);
                            return;
                        }
                        $row['file_name'] = 'gdrive_enc:' . $gId;
                    } else {
                        $row['file_name'] = 'gdrive:' . $gId;
                    }
                } elseif(isset($_FILES['pdf_file']) && !empty($_FILES['pdf_file']['name'])){
                    if (!is_dir('./uploads/notes/')) {
                        @mkdir('./uploads/notes/', 0755, true);
                    }
                    $config = array(
                        'upload_path'   => './uploads/notes/',
                        'allowed_types' => 'pdf',
                        'max_size'      => '0',
                    );
                    $this->load->library('upload');
                    $this->upload->initialize($config);
                    if ($this->upload->do_upload('pdf_file')){
                        $uploaddata = $this->upload->data();
                        $pic = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $uploaddata['raw_name']);
                        $pic_ext = strtolower((string) $uploaddata['file_ext']);
                        $new_name = $pic . '_' . date('ymdHis') . $pic_ext;
                        @rename('./uploads/notes/' . $uploaddata['file_name'], './uploads/notes/' . $new_name);
                        $row['file_name'] = $new_name;
                    } else {
                        echo json_encode(array('status' => 0, 'msg' => strip_tags($this->upload->display_errors())), JSON_UNESCAPED_SLASHES);
                        return;
                    }
                } elseif ($id <= 0) {
                    echo json_encode(array('status' => 0, 'msg' => 'Please select a PDF file.'), JSON_UNESCAPED_SLASHES);
                    return;
                }

                $clean_row = $this->security->xss_clean($row);
                $clean_row['batch'] = $batch_stored;

                if($id > 0){
                    $ins = $this->db_model->update_data_limit('notes_pdf', $clean_row, array('id' => $id, 'admin_id' => $admin_id), 1);
                    if ($ins && $noteEncData) {
                        $this->gdrive->saveMaterialEncryptionKey('notes', $id, $admin_id, $noteEncData['key'], $noteEncData['iv'], $noteEncMime, $noteEncSize);
                    }
                    $resp = $ins
                        ? array('status' => 1, 'msg' => $this->lang->line('ltr_notes_update_msg') ?: 'Notes updated successfully.')
                        : array('status' => 0, 'msg' => 'Could not update notes.');
                } else {
                    $ins = $this->db_model->insert_data('notes_pdf', $clean_row);
                    if($ins){
                        if ($noteEncData) {
                            $newNoteId = (int) $this->db->insert_id();
                            if ($newNoteId > 0) {
                                $this->gdrive->saveMaterialEncryptionKey('notes', $newNoteId, $admin_id, $noteEncData['key'], $noteEncData['iv'], $noteEncMime, $noteEncSize);
                            }
                        }
                        $noteSubRow = $this->db->select('subject_name')->get_where('subjects', array('id' => $subject_id), 1)->row_array();
                        $noteSubName = !empty($noteSubRow['subject_name']) ? trim((string)$noteSubRow['subject_name']) : '';
                        $noteChapRow = ctype_digit($topic_id) ? $this->db->select('chapter_name')->get_where('chapters', array('id' => (int)$topic_id), 1)->row_array() : null;
                        $noteChapName = !empty($noteChapRow['chapter_name']) ? trim((string)$noteChapRow['chapter_name']) : (!ctype_digit($topic_id) ? $topic_id : '');
                        $this->notify_batches_enrolled_students(
                            $batch_ids,
                            'Notes',
                            'New Notes: ' . $title_in,
                            'student/notes',
                            'New Notes Added',
                            'notes',
                            array('subject' => $noteSubName, 'subject_id' => (string)$subject_id, 'chapter' => $noteChapName, 'chapter_id' => (string)$topic_id, 'title' => $title_in)
                        );
                        $resp = array('status' => 1, 'msg' => $this->lang->line('ltr_notes_added_msg') ?: 'Notes added successfully.');
                    } else {
                        $resp = array('status' => 0, 'msg' => 'Could not save notes.');
                    }
                }
                echo json_encode($resp, JSON_UNESCAPED_SLASHES);
            }
        } else {
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

     function notes_table(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL, TRUE) ?: array();
            $get  = $this->input->get(NULL, TRUE) ?: array();
            $role = $this->session->userdata('role');

            if(isset($post['length']) && $post['length'] > 0){
                $start = !empty($post['start']) ? (int) $post['start'] : 0;
                $limit = array((int) $post['length'], $start);
                $count = $start + 1;
            } else {
                $limit = '';
                $count = 1;
            }

            $like = !empty($post['search']['value']) ? array('title', $post['search']['value']) : '';
            $or_like = '';

            if(!empty($get['chapter'])){
                $like = array('topic', urldecode($get['chapter']));
            }

            if($role == 1){
                $cond = array('admin_id' => (int) $this->session->userdata('uid'));
            } elseif($role == 3){
                $cond = array('admin_id' => (int) $this->session->userdata('admin_id'));
            } elseif($role == 'student'){
                $cond = array(
                    'status' => 1,
                    'batch'  => (string) $this->session->userdata('batch_id'),
                );
            } else {
                $cond = array();
            }

            if(!empty($get['subject'])){
                $cond['subject'] = $get['subject'];
            }

            $notes_pdf = $this->db_model->select_data('*', 'notes_pdf use index (id)', $cond, $limit, array('id', 'desc'), $like, '', '', $or_like);
            $dataarray = array();

            if(!empty($notes_pdf)){
                foreach($notes_pdf as $vid){
                    $batch_csv  = implode(',', $this->parse_multi_batch_ids($vid['batch']));
                    $bach_name  = html_escape($this->resolve_multi_batch_names($vid['batch']));
                    $sub_rows   = $this->db_model->select_data('subject_name,id', 'subjects use index (id)', array('id' => (int) $vid['subject']), 1);
                    $sub_name   = !empty($sub_rows[0]['subject_name']) ? html_escape($sub_rows[0]['subject_name']) : '';
                    $topic_rows = $this->db_model->select_data('chapter_name,id', 'chapters use index (id)', array('id' => (int) $vid['topic']), 1);
                    $topic_name = !empty($topic_rows[0]['chapter_name']) ? html_escape($topic_rows[0]['chapter_name']) : html_escape((string) $vid['topic']);
                    $safe_title = html_escape($vid['title']);
                    $safe_file  = html_escape($vid['file_name']);

                    $can_edit = ($role == 1) || ($role == 3 && (int) $this->session->userdata('uid') === (int) $vid['added_by']);
                    $view_prefix = ($role == 3) ? 'teacher' : (($role == 'student') ? 'student' : 'admin');
                    $view_href   = base_url($view_prefix . '/file-view/notes/' . (int) $vid['id']);

                    if($can_edit){
                        $action = "<p class='actions_wrap'>"
                            . "<a class='edit_note btn_edit' title='Edit' data-topic_id='" . html_escape((string) $vid['topic']) . "' data-subject_id='" . (int) $vid['subject'] . "' data-batch_id='" . html_escape($batch_csv) . "' data-subject='" . (int) $vid['subject'] . "' data-title='" . $safe_title . "' data-table='notes_pdf' data-id='" . (int) $vid['id'] . "' data-file='" . $safe_file . "'><i class='fa fa-edit'></i></a>"
                            . "<a class='viewPdf_ btn_view' title='View' data-id='" . (int) $vid['id'] . "' href='" . $view_href . "' target='_blank' data-url='uploads/notes/" . $safe_file . "'><i class='fa fa-eye'></i></a>"
                            . "<a class='deleteData btn_delete' title='Delete' data-id='" . (int) $vid['id'] . "' data-table='notes_pdf'><i class='fa fa-trash'></i></a></p>";

                        if((int) $vid['status'] === 1){
                            $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="' . (int) $vid['id'] . '" data-table="notes_pdf" data-status="0" href="javascript:;">' . $this->lang->line('ltr_active') . '</a></div>';
                        } else {
                            $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_red_bg changeStatusButton" data-id="' . (int) $vid['id'] . '" data-table="notes_pdf" data-status="1" href="javascript:;">' . $this->lang->line('ltr_inactive') . '</a></div>';
                        }
                    } else {
                        $action = "<p class='actions_wrap'>"
                            . "<a class='viewPdf_ btn_view' title='View' data-id='" . (int) $vid['id'] . "' href='" . $view_href . "' target='_blank' data-url='uploads/notes/" . $safe_file . "'><i class='fa fa-eye'></i></a></p>";
                        $statusDrop = ((int) $vid['status'] === 1)
                            ? '<div class="admin_tbl_status_wrap disabled button_disbled_cursor"><a class="tbl_status_btn light_sky_bg" href="javascript:;">' . $this->lang->line('ltr_active') . '</a></div>'
                            : '<div class="admin_tbl_status_wrap disabled button_disbled_cursor"><a class="tbl_status_btn light_red_bg" href="javascript:;">' . $this->lang->line('ltr_inactive') . '</a></div>';
                    }

                    $name = $this->db_model->select_data('name,role,super_admin', 'users use index (id)', array('id' => (int) $vid['added_by']), 1);
                    $added_by = '';
                    if(!empty($name[0])){
                        $added_by = html_escape($name[0]['name']) . (((int) $name[0]['role'] === 1) ? ' (Admin)' : ' (Teacher)');
                    }

                    if($role == 'student'){
                        $dataarray[] = array($count, $safe_title, $sub_name, $topic_name, $action);
                    } else {
                        $dataarray[] = array(
                            '<input type="checkbox" class="checkOneRow" value="' . (int) $vid['id'] . '">',
                            $count,
                            $safe_title,
                            $bach_name,
                            $sub_name,
                            $topic_name,
                            $statusDrop,
                            $added_by,
                            $action,
                        );
                    }
                    $count++;
                }

                $recordsTotal = $this->db_model->countAll('notes_pdf use index (id)', $cond, '', '', $like, '', '', $or_like);
                $output = array(
                    'draw'            => isset($post['draw']) ? (int) $post['draw'] : 0,
                    'recordsTotal'    => $recordsTotal,
                    'recordsFiltered' => $recordsTotal,
                    'data'            => $dataarray,
                );
            } else {
                $output = array(
                    'draw'            => isset($post['draw']) ? (int) $post['draw'] : 0,
                    'recordsTotal'    => 0,
                    'recordsFiltered' => 0,
                    'data'            => array(),
                );
            }
            echo json_encode($output, JSON_UNESCAPED_SLASHES);
        } else {
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }
    /*Notes manage end */

    function student_books_cards(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if($this->session->userdata('role') != 'student'){
                echo json_encode(array('status'=>0,'msg'=>$this->lang->line('ltr_not_allowed_msg'),'data'=>array()), JSON_UNESCAPED_SLASHES);
                return;
            }

            $batch_id = (int)$this->session->userdata('batch_id');
            $subject_id = (int)$this->input->get('subject', TRUE);

            $this->db->select('book_pdf.id, book_pdf.title, book_pdf.subject, book_pdf.file_name, subjects.subject_name');
            $this->db->from('book_pdf');
            $this->db->join('subjects', 'subjects.id = book_pdf.subject', 'left');
            $this->db->where('book_pdf.status', 1);
            if($subject_id > 0){
                $this->db->where('book_pdf.subject', $subject_id);
            }
            $batch_sql = '(book_pdf.batch = '.$this->db->escape($batch_id).' OR book_pdf.batch LIKE '.$this->db->escape('%"'.$batch_id.'"%').' OR FIND_IN_SET('.$batch_id.', REPLACE(REPLACE(REPLACE(book_pdf.batch, "[", ""), "]", ""), CHAR(34), "")) > 0)';
            $this->db->where($batch_sql, NULL, FALSE);
            $this->db->order_by('book_pdf.id', 'DESC');
            $book_rows = $this->db->get()->result_array();

            $data = array();
            if(!empty($book_rows)){
                foreach($book_rows as $row){
                    $data[] = array(
                        'id' => $row['id'],
                        'title' => $row['title'],
                        'subject_id' => $row['subject'],
                        'subject_name' => (!empty($row['subject_name']) ? $row['subject_name'] : ''),
                        'view_url' => base_url('student/file-view/book/').$row['id']
                    );
                }
            }

            echo json_encode(array('status'=>1,'data'=>$data), JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    // MOVED -> SubjectAjax::student_notes_chapters() -- see SubjectAjax.php
    function student_notes_chapters(){ /* stub - handled by SubjectAjax via routes.php */ }

    function student_notes_cards(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if($this->session->userdata('role') != 'student'){
                echo json_encode(array('status'=>0,'msg'=>$this->lang->line('ltr_not_allowed_msg'),'data'=>array()), JSON_UNESCAPED_SLASHES);
                return;
            }

            $subject_id = (int)$this->input->get('subject', TRUE);
            $chapter_id = (int)$this->input->get('chapter', TRUE);
            $batch_id = (int)$this->session->userdata('batch_id');

            if($subject_id <= 0 || $chapter_id <= 0){
                echo json_encode(array('status'=>0,'msg'=>$this->lang->line('ltr_required_field'),'data'=>array()), JSON_UNESCAPED_SLASHES);
                return;
            }

            $chapter_row = $this->db_model->select_data('chapter_name', 'chapters use index (id)', array('id'=>$chapter_id), 1);
            $chapter_name = (!empty($chapter_row) && isset($chapter_row[0]['chapter_name'])) ? trim($chapter_row[0]['chapter_name']) : '';

            $this->db->select('notes_pdf.id, notes_pdf.title, notes_pdf.subject, notes_pdf.topic, notes_pdf.file_name, subjects.subject_name');
            $this->db->from('notes_pdf');
            $this->db->join('subjects', 'subjects.id = notes_pdf.subject', 'left');
            $this->db->where('notes_pdf.status', 1);
            $this->db->where('notes_pdf.subject', $subject_id);
            $batch_sql = '(notes_pdf.batch = '.$this->db->escape($batch_id).' OR notes_pdf.batch LIKE '.$this->db->escape('%"'.$batch_id.'"%').' OR FIND_IN_SET('.$batch_id.', REPLACE(REPLACE(REPLACE(notes_pdf.batch, "[", ""), "]", ""), CHAR(34), "")) > 0)';
            $this->db->where($batch_sql, NULL, FALSE);

            $topic_sql_parts = array(
                'notes_pdf.topic = '.$this->db->escape((string)$chapter_id),
                'FIND_IN_SET('.$chapter_id.', REPLACE(REPLACE(REPLACE(notes_pdf.topic, "[", ""), "]", ""), CHAR(34), "")) > 0'
            );
            if($chapter_name !== ''){
                $topic_sql_parts[] = 'notes_pdf.topic = '.$this->db->escape($chapter_name);
                $topic_sql_parts[] = 'notes_pdf.topic LIKE '.$this->db->escape('%'.$chapter_name.'%');
            }
            $this->db->where('('.implode(' OR ', $topic_sql_parts).')', NULL, FALSE);
            $this->db->order_by('notes_pdf.id', 'DESC');
            $notes_rows = $this->db->get()->result_array();

            $data = array();
            if(!empty($notes_rows)){
                foreach($notes_rows as $row){
                    $topic_name = $chapter_name;
                    if($topic_name === ''){
                        $topic_name = (string)$row['topic'];
                    }
                    $data[] = array(
                        'id' => $row['id'],
                        'title' => $row['title'],
                        'subject_id' => $row['subject'],
                        'subject_name' => (!empty($row['subject_name']) ? $row['subject_name'] : ''),
                        'chapter_id' => $chapter_id,
                        'chapter_name' => $topic_name,
                        'view_url' => base_url('student/file-view/notes/').$row['id']
                    );
                }
            }

            echo json_encode(array('status'=>1,'data'=>$data), JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }
    
    // MOVED -> SubjectAjax::get_subjects() -- see SubjectAjax.php
    function get_subjects(){ /* stub - handled by SubjectAjax via routes.php */ }

    // MOVED -> VideoAjax::paidPreviewVideo() -- see VideoAjax.php
    function paidPreviewVideo(){ /* stub - handled by VideoAjax via routes.php */ }

    // MOVED -> VideoAjax::freePreviewVideo() -- see VideoAjax.php
    function freePreviewVideo(){ /* stub - handled by VideoAjax via routes.php */ }
    
    function add_old_paper(){
    
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('title',TRUE))){
                $data_arr = $this->input->post();
               $id = $this->input->post('id',TRUE);
                if($this->session->userdata('role') == 1){
                    $data_arr['admin_id'] = $this->session->userdata('uid');
                }else{
                    $data_arr['admin_id'] = $this->session->userdata('admin_id');
                }
                if(empty($id)){
                //print_r($data_arr['batch']);
                $batch_data=$data_arr['batch'];
                // $data_arr['batch']=json_encode($data_arr['batch']);
                $data_arr['batch'] = is_array($data_arr['batch']) ? $data_arr['batch'][0] : $data_arr['batch'];
                $data_arr['added_by'] = $this->session->userdata('uid');
                $data_arr['status'] = 1; 
                $data_arr['added_at'] = date('Y-m-d H:i:s'); 
                 if(isset($_FILES['pdf_file']) && !empty($_FILES['pdf_file']['name'])){
                    $config['upload_path'] ='./uploads/oldpaper/';
                    $config['allowed_types'] = '*';
                    $config['max_size']    = '0';       
                    $this->load->library('upload', $config);
                    $filename = '';     
                    
                    if ($this->upload->do_upload('pdf_file')){
                        $uploaddata=$this->upload->data();
                        $pic=$uploaddata['raw_name'];
                        $pic_ext = $uploaddata['file_ext'];
                        $image=$pic.date('ymdHis').$pic_ext;
                        rename('./uploads/oldpaper/'.$pic.$pic_ext,'./uploads/oldpaper/'.$image);
                       
                       $data_arr['file_name'] =$image; 
                    }else{
                        $resp = array('status'=>'2', 'msg' => $this->upload->display_errors());
                        return $resp;
                    } 
                }    
                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->insert_data('old_paper_pdf',$data_arr);
                if($ins==true){
                    $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_oldp_added_msg'));
                    //send push notice
                    
                    for($i=0;$i<count($batch_data);$i++){
                        $title="add old paper";
                        $where ="addOldPaper";
                        $batch_id=$batch_data[$i];
                        $this->push_notification_android($batch_id,$title,$where);
                    }
                }else{
                    $resp = array('status'=>0);
                }
            }else{
                $batch_data=$data_arr['batch'];
                $data_arr['batch'] = is_array($data_arr['batch']) ? $data_arr['batch'][0] : $data_arr['batch'];
                $data_arr['added_by'] = $this->session->userdata('uid');
                $data_arr['status'] = 1; 
                $data_arr['added_at'] = date('Y-m-d H:i:s'); 
                 if(isset($_FILES['pdf_file']) && !empty($_FILES['pdf_file']['name'])){
                    $config['upload_path'] ='./uploads/oldpaper/';
                    $config['allowed_types'] = '*';
                    $config['max_size']    = '0';       
                    $this->load->library('upload', $config);
                    $filename = '';     
                    
                    if ($this->upload->do_upload('pdf_file')){
                        $uploaddata=$this->upload->data();
                        $pic=$uploaddata['raw_name'];
                        $pic_ext = $uploaddata['file_ext'];
                        $image=$pic.date('ymdHis').$pic_ext;
                        rename('./uploads/oldpaper/'.$pic.$pic_ext,'./uploads/oldpaper/'.$image);
                       
                       $data_arr['file_name'] =$image; 
                    }else{
                        $resp = array('status'=>'2', 'msg' => $this->upload->display_errors());
                        return $resp;
                    } 
                }    
                $data_arr = $this->security->xss_clean($data_arr);
                // $ins = $this->db_model->insert_data('old_paper_pdf',$data_arr);
                $ins = $this->db_model->update_data_limit('old_paper_pdf',$data_arr,array('id'=>$data_arr['id']),1);
                if($ins==true){
                    $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_oldpaper_update_msg'));

                }else{
                    $resp = array('status'=>0);
                }
            }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            } 
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    // function old_paper_table(){
    //     if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
    //         $post = $this->input->post(NULL,TRUE);
    //         $get = $this->input->get(NULL,TRUE);
    //         $role = $this->session->userdata('role');
    //         if($role =='student'){
    //         $like = array('batch','"'.$this->session->userdata('batch_id').'"');
    //         }else{
    //           $like ='';  
    //         }
    //         if(isset($post['length']) && $post['length']>0){
    //             if(isset($post['start']) && !empty($post['start'])){
    //                 $limit = array($post['length'],$post['start']);
    //                 $count = $post['start']+1;
    //             }else{ 
    //                 $limit = array($post['length'],0);
    //                 $count = 1;
    //             }
    //         }else{
    //             $limit = '';
    //             $count = 1;
    //         }
        
    //         if($post['search']['value'] != ''){
    //             $like = array('title',$post['search']['value']);
    //             $or_like = '';
    //         }else{
    //           $or_like = ''; 
    //         }

    //          if(isset($get['subject']) || isset($get['chapter'])){
    //             if($get['subject']!='' && $get['chapter']!=''){   
    //                 $like = array('topic',urldecode($get['chapter'])); 
    //             }
    //         }
        
    //         if($role == 1){  
    //             $cond = array('admin_id'=>$this->session->userdata('uid'));
    //         }else if($role == 3){
    //             $cond = '';
    //         }else if($role == 'student'){
    //             $cond = array('admin_id'=>$this->session->userdata('admin_id'),'status'=>1);
    //         } 
    
    //         $videos = $this->db_model->select_data('*','old_paper_pdf use index (id)',$cond,$limit,array('id','desc'),$like,'','',$or_like);
    //     //   echo $this->db->last_query();
    //         if(!empty($videos)){
                
    //             foreach($videos as $vid){
    //                 $action = '<p class="actions_wrap"><a class="viewPdf_ btn_view" title="View" href="'.base_url('admin/file-view/old_paper/').$vid['id'].'" target="_blank" data-id="'.$vid['id'].'" data-url="uploads/oldpaper/'.$vid['file_name'].'"><i class="fa fa-eye"></i></a>
    //                 <p class="actions_wrap"><a class="edit_oldpaper btn_edit" title="Edit" data-id="'.$vid['id'].'" data-file="'.$vid['file_name'].'"><i class="fa fa-edit""></i></a>
    //                 <a class="deleteData btn_delete" title="Delete" data-id="'.$vid['id'].'" data-table="old_paper_pdf"><i class="fa fa-trash"></i></a></p>';
    
    //                 if($vid['status'] == 1){
    //                     $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$vid['id'].'" data-table ="old_paper_pdf" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
    //                 }else{
    //                     $statusDrop = '<div class="admin_tbl_status_wrap">
    //                 <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$vid['id'].'" data-table ="old_paper_pdf" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
    //                 }
    //                 $added_by = $this->db_model->select_data('name','users use index (id)',array('id'=>$vid['added_by']),1)[0]['name'];
    //                 $batch_id = json_decode($vid['batch']);
    //                 $bach_name = '';
                    
    //                 foreach($batch_id as $bid){
    //                     $batch = $this->db_model->select_data('batch_name','batches use index (id)',array('id'=>$bid),1);
    //                     if($batch){
    //                         $bach_name .= $batch[0]['batch_name'].', ';

    //                     }
    //                     $bach_name .='';
    //                 }
    //                 if($bach_name){
    //                 $bach_name = rtrim($bach_name,", ");
    //                 }
    //                 if($role == 1){
    //                     $dataarray[] = array(
    //                         '<input type="checkbox" class="checkOneRow" value="'.$vid['id'].'">',
    //                         $count,
    //                         $vid['title'],
    //                         (!empty($bach_name)?$bach_name:''),
    //                         $vid['subject'],
    //                         $statusDrop,
    //                         $added_by,
    //                         $action
    //                     ); 
    //                 }else if($role == 3){           
    //                   if($vid['added_by'] != '1'){
    //                         $action = '<p class="actions_wrap"><a class="viewPdf_ btn_view" title="View" href="'.base_url('teacher/file-view/old_paper/').$vid['id'].'" target="_blank" data-id="'.$vid['id'].'" data-url="uploads/oldpaper/'.$vid['file_name'].'"><i class="fa fa-eye"></i></a>
    //                         <p class="actions_wrap"><a class="edit_oldpaper btn_edit" title="Edit" data-id="'.$vid['id'].'" data-file="'.$vid['file_name'].'"><i class="fa fa-edit""></i></a>
    //                         <a class="deleteData btn_delete" title="Delete" data-id="'.$vid['id'].'" data-table="old_paper_pdf"><i class="fa fa-trash"></i></a></p>';
    //                   }else{       
    //                       $action = '<p class="actions_wrap"><a class="viewPdf_ btn_view" title="View" href="'.base_url('teacher/file-view/old_paper/').$vid['id'].'" target="_blank" data-id="'.$vid['id'].'" data-url="uploads/oldpaper/'.$vid['file_name'].'"><i class="fa fa-eye"></i></a>
    //                       <p class="actions_wrap"><a class="btn_edit" title="Edit"><i class="fa fa-edit disabled"></i></a>
    //                       <a class="btn_delete button_disbled_cursor" title="Delete"><i class="fa fa-trash disabled"></i></a></p>';
    //                   }            
					                        
    //                     $dataarray[] = array(
    //                         '<input type="checkbox" class="checkOneRow" value="'.$vid['id'].'">',
    //                         $count,
    //                         $vid['title'],
    //                         (!empty($batch)?$batch[0]['batch_name']:''),
    //                         $vid['subject'],
    //                         $statusDrop,
    //                         $added_by,
    //                         $action
    //                     ); 
    //                 }else if($role == 'student'){
    //                     $action = '<p class="actions_wrap"><a class="viewPdf_ btn_view" title="View" href="'.base_url('student/file-view/old_paper/').$vid['id'].'" target="_blank" data-id="'.$vid['id'].'" data-url="uploads/oldpaper/'.$vid['file_name'].'"><i class="fa fa-eye"></i></a></p>';
    //                     $dataarray[] = array(
    //                         $count,
    //                         $vid['title'],
    //                         $vid['subject'],
    //                         $action
    //                     ); 
    //                 }
                    
    //                 $count++;
    //             }
    
    //             $recordsTotal = $this->db_model->countAll('old_paper_pdf use index (id)',$cond,'','',$like,'','',$or_like);
    
    //             $output = array(
    //                 "draw" => $post['draw'],
    //                 "recordsTotal" => $recordsTotal,
    //                 "recordsFiltered" => $recordsTotal,
    //                 "data" => $dataarray,
    //             );
    
    //         }else{
    //             $output = array(
    //                 "draw" => $post['draw'],
    //                 "recordsTotal" => 0,
    //                 "recordsFiltered" => 0,
    //                 "data" => array(),
    //             );
    //         }
    //         echo json_encode($output,JSON_UNESCAPED_SLASHES);
    //     }else{
    //         echo $this->lang->line('ltr_not_allowed_msg');
    //     } 
    // }
     function old_paper_table(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
            $get = $this->input->get(NULL,TRUE);
            $role = $this->session->userdata('role');
            $super = $this->session->userdata('super_admin');
            // if($role =='student'){
            // $like = array('batch','"'.$this->session->userdata('batch_id').'"');
            // }else{
            //   $like ='';  
            // }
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
                $like = array('title',$post['search']['value']);
                $or_like = '';
            }else{
               $or_like = ''; 
            }

             if(isset($get['subject']) || isset($get['chapter'])){
                if($get['subject']!='' && $get['chapter']!=''){   
                    $like = array('topic',urldecode($get['chapter'])); 
                }
            }
            if(isset($get['admin'])){
                if($get['admin']!=''){   
                    $like = array('admin_id',$get['admin']); 
                }
            }
            
            if($role == 1 && $super == 1){  
                 $cond = array('admin_id'=>$this->session->userdata('uid'));
            }else if($role == 1 && $super == 0){
                $cond = array('admin_id'=>$this->session->userdata('uid'));
            }else if($role == 3){
                $cond = array('admin_id'=>$this->session->userdata('admin_id'));
            }else if($role == 'student'){
                $cond = array('status'=>1,'batch'=>$_SESSION['batch_id']);
            }
    
            $videos = $this->db_model->select_data('*','old_paper_pdf use index (id)',$cond,$limit,array('id','desc'),$like,'','',$or_like);

        //   echo $this->db->last_query();
            if(!empty($videos)){
                
                foreach($videos as $vid){
                    $subject = current($this->db_model->select_data('subject_name','subjects use index (id)',array('id'=>$vid['subject']),1));
                 if($_SESSION['admin_id']!=$vid['added_by']){
                     $action = "
                   
                    <p class='actions_wrap'><a class='edit_oldpaper  btn_edit' title='Edit' data-batch_id='".implode(",",json_decode($vid['batch']))."' data-subject='".$vid['subject']."' data-table='old_paper_pdf'  data-id='".$vid["id"]."' data-file='".$vid["file_name"]."'><i class='fa fa-edit'></i></a> <a class='viewPdf_ btn_view' title='View' data-id='".$vid["id"]."' href='".base_url("admin/file-view/old_paper/").$vid["id"]."' target='_blank' data-url='uploads/notes/".$vid["file_name"]."'><i class='fa fa-eye'></i></a>
                    
                    <a class='deleteData btn_delete' title='Delete' data-id='".$vid["id"]."' data-table='old_paper_pdf'><i class='fa fa-trash'></i></a></p>";
                 }else{
                      $action = "
                    
                    <p class='actions_wrap'><a class='btn_edit' title='Edit'><i class='fa fa-edit disabled'></i></a><a class='viewPdf_ btn_view' title='View' data-id='".$vid["id"]."' href='".base_url("admin/file-view/old_paper/").$vid["id"]."' target='_blank' data-url='uploads/notes/".$vid["file_name"]."'><i class='fa fa-eye'></i></a>
                    
                    <a class='btn_delete button_disbled_cursor'><i class='fa fa-trash disabled'></i></a></p>";
                    
                 }
            if($_SESSION['admin_id']!=$vid['added_by']){
                    if($vid['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$vid['id'].'" data-table ="old_paper_pdf" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$vid['id'].'" data-table ="old_paper_pdf" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
            }else{
                if($vid['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap  button_disbled_cursor disabled" ><a class="tbl_status_btn button_disbled_cursor light_sky_bg "  data-table ="old_paper_pdf" data-status ="0" href="javascript:;" disabled>'.$this->lang->line('ltr_active').'</a></div>';
                }else{
                    $statusDrop = '<div class="admin_tbl_status_wrap button_disbled_cursor disabled" >
                    <a class="tbl_status_btn light_red_bg "  disabled data-table ="old_paper_pdf" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                }
        }        
                    // $added_by = $this->db_model->select_data('name','users use index (id)',array('id'=>$vid['added_by']),1)[0]['name'];
                    $name = $this->db_model->select_data('*','users use index (id)',array('id'=>$vid['added_by']),1);
                     if($name){
                         if($name[0]['admin_id']==1 && $name[0]['super_admin'] == 1)
                         {
                             $added_by= $name[0]['name']."  (Super Admin) ";
                         }else{
                             $added_by = $name[0]['name']."  (Teacher)";
                         }
                     // $added_by = $name[0]['name'];
                     }else{
                         $added_by = '';
                     }
                    $batch_id = json_decode($vid['batch']);
                    $bach_name = '';
                    
                    foreach($batch_id as $bid){
                        $batch = $this->db_model->select_data('batch_name','batches use index (id)',array('id'=>$bid),1);
                        if($batch){
                            $bach_name .= $batch[0]['batch_name'].', ';

                        }
                        $bach_name .='';
                    }
                    if($bach_name){
                    $bach_name = rtrim($bach_name,", ");
                    }
                    if($role == 1){
                        $dataarray[] = array(
                            '<input type="checkbox" class="checkOneRow" value="'.$vid['id'].'">',
                            $count,
                            $vid['title'],
                            (!empty($bach_name)?$bach_name:''),
                            $subject['subject_name'],
                            $statusDrop,
                            $added_by,
                            $action
                        ); 
                    }else if($role == 3){           
                        if($_SESSION['admin_id']!=$vid['added_by']){
                        $action = "
                            <a class='viewPdf_ btn_view' title='View' data-id='".$vid["id"]."' href='".base_url("teacher/file-view/old_paper/").$vid["id"]."' target='_blank' data-url='uploads/notes/".$vid["file_name"]."'><i class='fa fa-eye'></i></a>
                            <p class='actions_wrap'><a class='edit_oldpaper  btn_edit' title='Edit' data-batch_id='".implode(",",json_decode($vid['batch']))."' data-subject='".$vid['subject']."' data-table='old_paper_pdf'  data-id='".$vid["id"]."' data-file='".$vid["file_name"]."'><i class='fa fa-edit'></i></a>
                            <a class='deleteData btn_delete' title='Delete' data-id='".$vid["id"]."' data-table='old_paper_pdf'><i class='fa fa-trash'></i></a></p>";
                       }else{       
                           $action = '<p class="actions_wrap"><a class="viewPdf_ btn_view" title="View" href="'.base_url('teacher/file-view/old_paper/').$vid['id'].'" target="_blank" data-id="'.$vid['id'].'" data-url="uploads/oldpaper/'.$vid['file_name'].'"><i class="fa fa-eye"></i></a>
                           <p class="actions_wrap"><a class="btn_edit" title="Edit"><i class="fa fa-edit disabled"></i></a>
                           <a class="btn_delete button_disbled_cursor" title="Delete"><i class="fa fa-trash disabled"></i></a></p>';
                       }            
					                        
                        $dataarray[] = array(
                            '<input type="checkbox" class="checkOneRow" value="'.$vid['id'].'">',
                            $count,
                            $vid['title'],
                            (!empty($batch)?$batch[0]['batch_name']:''),
                            $subject['subject_name'],
                            $statusDrop,
                            $added_by,
                            $action
                        ); 
                    }else if($role == 'student'){
                        $action = '<p class="actions_wrap"><a class="viewPdf_ btn_view" title="View" href="'.base_url('student/file-view/old_paper/').$vid['id'].'" target="_blank" data-id="'.$vid['id'].'" data-url="uploads/oldpaper/'.$vid['file_name'].'"><i class="fa fa-eye"></i></a></p>';
                        $dataarray[] = array(
                            $count,
                            $vid['title'],
                            $subject['subject_name'],
                            $action
                        ); 
                    }
                    
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('old_paper_pdf use index (id)',$cond,'','',$like,'','',$or_like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

   function change_notification_status(){
         if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
        $this->cleanup_old_notifications();
             
            $id = trim((string)$this->input->post('id', true));
            $batch_id = trim((string)$this->session->userdata('batch_id'));

            if($id === ''){
                echo json_encode(array('status'=>'0', 'msg' =>$this->lang->line('ltr_not_allowed_msg')), JSON_UNESCAPED_SLASHES);
                return;
            }

            $cond_parts = array();
            $cond_parts[] = 'student_id = '.$this->db->escape($id);
            $cond_parts[] = 'student_id = 0';
            $cond_parts[] = "student_id = ''";
            $cond_parts[] = 'student_id IS NULL';

            if($batch_id !== ''){
                $escaped_batch = $this->db->escape($batch_id);
                $escaped_like = $this->db->escape_like_str($batch_id);
                $cond_parts[] = 'batch_id = '.$escaped_batch;
                $cond_parts[] = "batch_id LIKE '%\"".$escaped_like."\"%'";
                $cond_parts[] = "batch_id LIKE '".$escaped_like.",%'";
                $cond_parts[] = "batch_id LIKE '%,".$escaped_like."'";
                $cond_parts[] = "batch_id LIKE '%,".$escaped_like.",%'";
                $cond_parts[] = "batch_id = ''";
                $cond_parts[] = 'batch_id IS NULL';
            }

            $where_sql = '('.implode(' OR ', array_unique($cond_parts)).') AND status = 0';

            $this->db->set('status', 1);
            $this->db->set('seen_by', date('Y-m-d H:i:s'));
            $this->db->where($where_sql, null, false);
            $this->db->update('notifications');

            // Treat both updated and already-read states as success for UX.
            if($this->db->error()['code'] == 0){
                $resp = array('status'=>'1', 'msg' =>$this->lang->line('ltr_updated_msg'));
            }else{
                $resp = array('status'=>'0', 'msg' =>$this->lang->line('ltr_not_allowed_msg'));
            }

             echo json_encode($resp,JSON_UNESCAPED_SLASHES);

         }
    }

    private function cleanup_old_notifications($days = 45){
        $days = (int)$days;
        if($days < 7){
            $days = 7;
        }

        $cutoff = date('Y-m-d H:i:s', strtotime('-'.$days.' days'));
        $this->db->where('time <', $cutoff);
        $this->db->delete('notifications');
    }
    
    
    // MOVED -> BatchAjax::batch_data() -- see BatchAjax.php
    function batch_data(){ /* stub - handled by BatchAjax via routes.php */ }

    // MOVED -> BatchAjax::batch_data_teacher() -- see BatchAjax.php
    function batch_data_teacher(){ /* stub - handled by BatchAjax via routes.php */ }
    
    // MOVED -> BatchAjax::batch_data_student() -- see BatchAjax.php
    function batch_data_student(){ /* stub - handled by BatchAjax via routes.php */ }
    
    
    function subcategory_data(){
        // print_r($_POST); 
        // die();
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
            $sub_category = $this->db_model->select_data('id,name,slug','batch_subcategory use index (id)',array('cat_id'=>$post['category_id'],'status'=> 1),'',array('id','desc'));
            // print_r($sub_category);
            if($sub_category){
	        
	       // print_r($data);
	                $output = array(
                    "status" => 1,
                    "data" => $sub_category
                    );
            }else{
                $output = array(
                    "status" => 0,
                    "data" => ''
                );
            }
        
         echo json_encode($output,JSON_UNESCAPED_SLASHES);
         
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 

    }
    
    // MOVED -> BatchAjax::single_batchdata() -- see BatchAjax.php
    function single_batchdata(){ /* stub - handled by BatchAjax via routes.php */ }
        
    // MOVED -> BatchAjax::my_batchcourse() -- see BatchAjax.php
    function my_batchcourse(){ /* stub - handled by BatchAjax via routes.php */ }

    function manage_certificate($id){
        // print_r($id);
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
            $get = $this->input->get(NULL,TRUE);
             $role = $this->session->userdata('role');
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
      
                $cond = array('sudent_batchs.student_id' => $id);
                $table = 'batches';
                $join = array('batches', 'sudent_batchs.batch_id = batches.id');
         
            if($post['search']['value'] != ''){
                $like = array($table.'.batch_name',$post['search']['value']);
                $or_like = '';
            }else{
               $like = ''; 
               $or_like = ''; 
            }
            
            
            // if(isset($get['id'])){
            //     if($get['id']!=''){   
            //         if($type == 1){
            //             $cond['student_id'] = $get['id'];  
            //         }else{
            //             $cond['teacher_id'] = $get['id'];  
            //         }
            //     }
            // }
    
            $batches = $this->db_model->select_data('batches.batch_name,sudent_batchs.batch_id,sudent_batchs.student_id','sudent_batchs',$cond,$limit,array('sudent_batchs.id','desc'),$like,$join,'',$or_like);
             //print_r($batches);
            // echo $this->db->last_query();
            if(!empty($batches)){
                
                foreach($batches as $cert){
                    $certify = $this->db_model->select_data('*','certificate',array('student_id'=>$cert['student_id'],'batch_id'=>$cert['batch_id']));
                if($role == '1'){
                   if(!empty($certify)){
                    $action = '<p class="actions_wrap ">'.$this->lang->line('ltr_assigned').'</p>';
                    $view = '<p class="actions_wrap"><a href="'.base_url('admin/view-certificate/').$cert['student_id'].'/'.$cert['batch_id'].'" title="View progress"><i class="fa fa-eye"></i></a>';

                   }else{
                    $action = '<button class="certificate btn btn-primary" data-table="students" data-column="id" data-id="'.$cert['student_id'].'" data-batch-id ="'.$cert['batch_id'].'">Assign Certificate</button>';
                    $view = '<p class="actions_wrap"><a class="button_disbled_cursor" title="View progress"><i class="fa fa-eye disabled"></i></a>';
                       
                   }
                }else{
                    if(!empty($certify)){
                    $base_url = base_url();
                    $uid = $this->session->userdata('uid');
                    $action = '<div class="certificate_btn_wrap"><input class="certificate_btn " data-pdfu="'.$uid.'" data-pdfb="'.$cert['batch_id'].'"  data-pdf_url="'.$base_url.'" type="button" id="dwl_create_pdf" value="Download"></div>';
                    $view = '<p class="actions_wrap"><a href="'.base_url('student/student-certificate').'/'.$cert['batch_id'].'" title="View progress"><i class="fa fa-eye"></i></a>';
                    }else{
                    $action = '<p class="actions_wrap ">'.$this->lang->line('ltr_not_assigned').'</p>';
                    $view = '<p class="actions_wrap"><a class="button_disbled_cursor" title="View progress"><i class="fa fa-eye disabled"></i></a>';
                    }

                }  
                 if($role == '1'){
                    $dataarray[] = array(
                        $count,
                        $cert['batch_name'],
                        $action,
                        $view
                    ); 
                 }else{
                      $dataarray[] = array(
                        $count,
                        $cert['batch_name'],
                        $action,
                        $view
                    );
                 }
                    $count++;
               
                }
    
                $recordsTotal = $this->db_model->countAll('sudent_batchs',$cond,'','',$like,$join,'',$or_like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    /** Normalize color from hex / rgb / rgba to #RRGGBB for theme storage */
    private function normalize_theme_color($raw, $fallback = '#4d4a81'){
        $raw = trim((string)$raw);
        if ($raw === '') {
            return $fallback;
        }
        if (preg_match('/^#([0-9A-Fa-f]{3})$/', $raw, $m)) {
            $h = $m[1];
            return '#'.strtoupper($h[0].$h[0].$h[1].$h[1].$h[2].$h[2]);
        }
        if (preg_match('/^#([0-9A-Fa-f]{6})$/', $raw, $m)) {
            return '#'.strtoupper($m[1]);
        }
        if (preg_match('/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/', $raw, $m)) {
            return sprintf('#%02x%02x%02x', min(255, (int)$m[1]), min(255, (int)$m[2]), min(255, (int)$m[3]));
        }
        return $fallback;
    }

    /**
     * Expand simplified 3-color UI into legacy JSON keys expected by headers/CSS.
     */
    private function expand_theme_three_colors($primary_raw, $secondary_raw, $accent_raw){
        $p = $this->normalize_theme_color($primary_raw, '#4d4a81');
        $s = $this->normalize_theme_color($secondary_raw, '#f7f7fb');
        $a = $this->normalize_theme_color($accent_raw, '#3ac0da');
        return array(
            'primary' => $p,
            'secondary' => $s,
            'accent' => $a,
        );
    }

    function themesOption(){
       if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $data_arr = $this->input->post(NULL,TRUE);
            $adm = $this->expand_theme_three_colors(
                $data_arr['admin_primary'] ?? '',
                $data_arr['admin_secondary'] ?? '',
                $data_arr['admin_accent'] ?? ''
            );
            $admin_themes = array(
                'admin_primary' => $adm['primary'],
                'admin_secondary' => $adm['secondary'],
                'admin_accent' => $adm['accent'],
                'admin_text' => '#ffffff',
                'admin_alternate' => $adm['accent'],
                'admin_header' => $adm['accent'],
              );
            $tea = $this->expand_theme_three_colors(
                $data_arr['teacher_primary'] ?? '',
                $data_arr['teacher_secondary'] ?? '',
                $data_arr['teacher_accent'] ?? ''
            );
            $teacher_themes = array(
                'teacher_primary' => $tea['primary'],
                'teacher_secondary' => $tea['secondary'],
                'teacher_accent' => $tea['accent'],
                'teacher_text' => '#ffffff',
                'teacher_alternate' => $tea['accent'],
                'teacher_header' => $tea['accent'],
              );
            $stu = $this->expand_theme_three_colors(
                $data_arr['student_primary'] ?? '',
                $data_arr['student_secondary'] ?? '',
                $data_arr['student_accent'] ?? ''
            );
            $student_themes = array(
                'student_primary' => $stu['primary'],
                'student_secondary' => $stu['secondary'],
                'student_accent' => $stu['accent'],
                'student_text' => '#ffffff',
                'student_alternate' => $stu['accent'],
                'student_header' => $stu['accent'],
              );
            $fro = $this->expand_theme_three_colors(
                $data_arr['frontend_primary'] ?? '',
                $data_arr['frontend_secondary'] ?? '',
                $data_arr['frontend_accent'] ?? ''
            );
            $frontend_themes = array(
                'frontend_primary' => $fro['primary'],
                'frontend_secondary' => $fro['secondary'],
                'frontend_accent' => $fro['accent'],
                'frontend_text' => '#333333',
                'frontend_alternate' => $fro['accent'],
                'frontend_header' => $fro['accent'],
              );
            $login_themes = array(
                'login_primary' => $this->normalize_theme_color($data_arr['login_primary'] ?? '', '#4d4a81'),
                'login_secondary' => $this->normalize_theme_color($data_arr['login_secondary'] ?? '', '#f7f7fb'),
                'login_alternate' => $this->normalize_theme_color($data_arr['login_alternate'] ?? '', '#ffffff'),
              );
            $themesColorAll = array(
                'admin_id'=>$_SESSION['uid'],
                'admin_themes'=>json_encode($admin_themes),
                'teacher_themes'=>json_encode($teacher_themes),
                'student_themes'=>json_encode($student_themes),
                'frontend_themes'=>json_encode($frontend_themes),
                'login_themes'=>json_encode($login_themes),
                );
            //  print_r($themesColorAll);
            //  die;
            if(!empty($data_arr['themesid'])){
                 $ins = $this->db_model->update_data_limit('theme_color',$themesColorAll,array('id'=>$data_arr['themesid']),1);
                if($ins){
                    $resp = array('status'=>'1', 'msg' =>$this->common->languageTranslator('ltr_update_themes_color'));
                }else{
                    $resp = array('status'=>'0', 'msg' =>$this->common->languageTranslator('ltr_add_themes_color_error'));
                }
            }else{
                $ins = $this->db_model->insert_data('theme_color',$themesColorAll); 
                if($ins){
                    $resp = array('status'=>'1', 'msg' =>$this->common->languageTranslator('ltr_add_themes_color'));
                }else{
                    $resp = array('status'=>'0', 'msg' =>$this->common->languageTranslator('ltr_add_themes_color_error'));
                }
            }
           echo json_encode($resp,JSON_UNESCAPED_SLASHES);
           die();
       }
    }
    // MOVED -> SubjectAjax::get_teacher_subject() -- see SubjectAjax.php
    function get_teacher_subject(){ /* stub - handled by SubjectAjax via routes.php */ }


    // MOVED -> BatchAjax::get_batchPrice() -- see BatchAjax.php
    function get_batchPrice(){ /* stub - handled by BatchAjax via routes.php */ }

            // MOVED -> LiveClassAjax::live_class_edit_common() -- see LiveClassAjax.php
            public function live_class_edit_common(){ /* stub - handled by LiveClassAjax via routes.php */ }

            // Ravi Kushwaha has changed the function 
      public function techaer_edit_new(){
        $cond = array('id'=>$_POST['id'],'role'=>3);
            $teachers = $this->db_model->select_data('*','users use index (id)',$cond,'',array('id','desc'));
         echo json_encode($teachers,JSON_UNESCAPED_SLASHES);
    }
    
 /*multi admin code start */    
    
     function add_admin(){
            if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('name',TRUE))){
                $data_arr = $this->input->post(NULL,TRUE);
                //print_r($data_arr);
                if(!empty($this->input->post('id',TRUE))){
                    if(!empty($data_arr['password'])){
                        $data_arr1['password'] = md5($data_arr['password']);
                    }else{
                        unset($data_arr1['password']);
                    }
    
                    if(isset($_FILES['admin_image']) && !empty($_FILES['admin_image']['name'])){
                        $image = $this->upload_media($_FILES,'uploads/admin/','admin_image');
                        if(is_array($image)){
                            $resp = array('status'=>'2', 'msg' => $image['msg']);
                            die();
                        }else{
                            $data_arr1['teach_image'] = $image;
                        }
                    }
                        // Array
                        // (
                        //     [name] => Josiah Avila
                        //     [email] => nuzihub@mailinator.com
                        //     [password] => Pa$$w0rd!
                        //     [role] => 1
                        //     [academics] => 1
                        //     [gallary_manage] => 1
                        //     [library_manager] => 1
                        //     [question_manager] => 1
                        //     [video_lecture] => 1
                        //     [doubtsask] => 1
                        //     [exam] => 1
                        //     [teacher_manager] => 1
                        //     [student_manage] => 1
                        //     [id] => 
                        // )
                        $access_data['academics'] = $this->input->post('academics',TRUE);
                        $access_data['gallary_manage'] = $this->input->post('gallary_manage',TRUE);
                        $access_data['library_manager'] = $this->input->post('library_manager',TRUE);
                        $access_data['question_manager'] = $this->input->post('question_manager',TRUE);
                        $access_data['video_lecture'] = $this->input->post('video_lecture',TRUE);
                        $access_data['doubtsask'] = '0';
                        $access_data['exam'] = $this->input->post('exam',TRUE);
                        $access_data['teacher_manager'] = $this->input->post('teacher_manager',TRUE);
                        $access_data['student_manage'] = $this->input->post('student_manage',TRUE);
                        // /$access_data['exam'] = $this->input->post('exam',TRUE);
                       
                        $data_arr1['access'] = json_encode($access_data);
                        $id = $data_arr['id'];
                        $data_arr1['name'] = $data_arr['name'];
                        $data_arr1['email'] = $data_arr['email'];
                        $data_arr1['password'] =  md5($data_arr['password']);
                        $data_arr1['role'] = $data_arr['role'];                  
                        $data_arr1['parent_id'] =  $this->session->userdata('uid');   
                        $data_arr1['admin_id'] = '1'; 
                        $data_arr1['status'] =  1;
                        unset($data_arr['id']);    
                                       
                  
                    $data_arr = $this->security->xss_clean($data_arr1);
                  
                    $ins = $this->db_model->update_data_limit('users',$data_arr,array('id'=>$id),1);
                    
                    if($ins==true){
                        $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_admin_updated_msg'));
                    }else{
                        $resp = array('status'=>0);
                    }
                }else{
                   
                    $prevData =  $this->db_model->select_data('id','users use index (id)',array('email'=>$data_arr['email']),1);
                    $prevDataStu =  $this->db_model->select_data('id','students use index (id)',array('email'=>$data_arr['email']),1);
                    if(empty($prevData) && empty($prevDataStu)){
                        $access_data['academics'] = $this->input->post('academics',TRUE);
                        $access_data['gallary_manage'] = $this->input->post('gallary_manage',TRUE);
                        $access_data['library_manager'] = $this->input->post('library_manager',TRUE);
                        $access_data['question_manager'] = $this->input->post('question_manager',TRUE);
                        $access_data['video_lecture'] = $this->input->post('video_lecture',TRUE);
                        $access_data['doubtsask'] = '0';
                        $access_data['exam'] = $this->input->post('exam',TRUE);
                        $access_data['teacher_manager'] = $this->input->post('teacher_manager',TRUE);
                        $access_data['student_manage'] = $this->input->post('student_manage',TRUE);
                       
                        $data_arr1['access'] = json_encode($access_data);

                        unset($data_arr['id']);
                        $data_arr1['name'] = $data_arr['name'];
                        $data_arr1['email'] = $data_arr['email'];
                        $data_arr1['password'] =  md5($data_arr['password']);
                        $data_arr1['role'] = $data_arr['role'];
                        $data_arr1['id'] =  $data_arr['id'];
                        $data_arr1['parent_id'] =  $this->session->userdata('uid');   
                        $data_arr1['admin_id'] = '1'; 
                        $data_arr1['status'] =  1;
                        if(isset($_FILES['admin_image']) && !empty($_FILES['admin_image']['name'])){
                            $image = $this->upload_media($_FILES,'uploads/admin/','admin_image');
                            if(is_array($image)){
                                $resp = array('status'=>'2', 'msg' => $image['msg']);
                                die();
                            }else{
                                $data_arr1['teach_image'] = $image;
                            }
                        }        
                        
                        $data_arr = $this->security->xss_clean($data_arr1);
                        $ins = $this->db_model->insert_data('users',$data_arr);  
                        if(isset($_POST['sendMail'])==1){
                            $url = base_url('login');
                            $title = $this->db_model->select_data('site_title','site_details','',1,array('id','desc'))[0]['site_title'];
                            $subj = $title.'- '.$this->lang->line('ltr_credentials');
                            $em_msg = $this->lang->line('ltr_hey').' '.ucwords($data_arr['email']).', '.$this->lang->line('ltr_congratulations').' <br/><br/>'.$this->lang->line('ltr_successfully_enrolled').'<br/><br/>'.$this->lang->line('ltr_login_details').'<br/><br/> '.$this->lang->line('ltr_email').' : '.$data_arr['email'].'<br/><br/>'.$this->lang->line('ltr_password').' : '.$_POST['password'].'<br/><br/>'.$this->lang->line('ltr_url').' : <a href="'.$url.'">Click here to Login.</a><br/><br/>'.$this->lang->line('ltr_thnx_msg').'';
                            $this->SendMail($data_arr['email'], $subj, $em_msg);
                        }
                        if($ins==true){ 
                                
                            $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_admin_added_msg'));
                        
                        }else{
                            $resp = array('status'=>0);
                        }
                    }else{
                        $resp = array('status'=>2,'msg'=> $this->lang->line('ltr_email_already_msg'));
                    }
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            } 
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }
    function revanue_table(){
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
                $like = array('batch_name',$post['search']['value']);
            }else{
               $like = ''; 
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
            // $batch_data = $this->db_model->select_data('*','batches use index (id)',array('admin_id'=>$this->session->userdata('uid')),$limit,array('id','desc'),$like);
            $batch_data = $this->db_model->select_data('*','batches use index (id)',$cond,$limit,array('id','desc'),$like);
            if(!empty($batch_data)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }
    
                foreach($batch_data as $batch){
                   
                    //print_r($batch);
                    if($batch['batch_type']==2){
                            $price =$batch['batch_price'].' '.$this->general_settings('currency_decimal_code');
                        if(!empty($batch['batch_offer_price'])){
                            $price ='<s>'.$batch['batch_price'].' '.$this->general_settings('currency_decimal_code').'</s>'.' / '.$batch['batch_offer_price'].' '.$this->general_settings('currency_decimal_code');
                        }
                    }else{
                        $price =$this->lang->line('ltr_free');
                    }
                    $s_count = $this->db_model->countAll('sudent_batchs',array('batch_id'=>$batch['id']));
                    $dataarray[] = array(
                                $count,
                                $batch['batch_name'],
                                date('d-m-Y',strtotime($batch['start_date'])),
                                date('d-m-Y',strtotime($batch['end_date'])),
                                $price,
                                $s_count,
                                $batch['batch_offer_price']*$s_count." ".$this->general_settings('currency_decimal_code')
                    ); 
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('batches use index (id)',$cond,'','',$like);
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    function admin_table(){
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
                $like = array('name',$post['search']['value']);
            }else{
               $like = ''; 
            }
            
            if($this->session->userdata('role') == '1'){
                $cond = array('parent_id'=>$this->session->userdata('uid'),'role'=>1);
            }
    
            $teachers = $this->db_model->select_data('*','users use index (id)',$cond,$limit,array('id','desc'),$like,'','');
            if(!empty($teachers)){
                foreach($teachers as $teach){
                   
                    $action = '<p class="actions_wrap">
                                <a class="edit_admin btn_edit" data-id="'.$teach['id'].'" data-img="'.$teach['teach_image'].'" ><i class="fa fa-edit""></i></a>
                                <a class="deleteData btn_delete" data-id="'.$teach['id'].'" data-table="users"><i class="fa fa-trash"></i></a>
                            </p>';
                    $sa = '<p class="actions_wrap">
                               <a  class="loginSubAdmin actions_wrap" data-id="'.$teach['id'].'" data-table="users" title="Sub-admin"><i class="fa fa-user"></i></a>
                            </p>';
                    $statusDrop = '';
                    if($teach['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn edu_btn_width light_sky_bg changeStatusButton" data-id="'.$teach['id'].'" data-table ="users" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg edu_btn_width changeStatusButton" data-id="'.$teach['id'].'" data-table ="users" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                    $image = '<img src="'.nexedu_profile_avatar_url().'" title="'.html_escape($teach['name']).'" class="view_large_image">';
                    $dataarray[] = array(
                        '<input type="checkbox" class="checkOneRow" value="'.$teach['id'].'">',
                                $count,
                                $image.$teach['name'],
                                '<p class="email">'.$teach['email'].'</p>',
                                $statusDrop,
                                $sa,
                                $action
                            ); 
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('users use index (id)',$cond,'','',$like,'','');
    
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
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    /*multi admin code End */
     function getdatateacher(){
         if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
            $teacher_data = current($this->db_model->select_data('access','users use index (id)',array('id'=>$this->input->post('id'))));
            // print_r($teacher_data);
            // $output = array()
        // echo json_encode($output,JSON_UNESCAPED_SLASHES);
        echo $teacher_data['access'];
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }
     function paper_manage_edit($id=0){
            echo json_encode(array(
                'status' => 0,
                'msg' => 'Legacy MCQ edit flow removed. MCQ V2 will be rebuilt from scratch.'
            ), JSON_UNESCAPED_SLASHES);
            return;
    		$this->load->helper(array('test_platform','exam_batch','exam_sections'));
    		nexedu_test_platform_ensure_schema($this->db);
    		exam_batch_ensure_schema($this->db);
    		exam_sections_ensure_schema($this->db);
    		$subject = $this->db_model->select_data('id,subject_name,no_of_questions','subjects use index (id)',array('admin_id'=>$this->session->userdata('uid'),'status'=>1),'',array('id','desc'));
    		$batch = $this->db_model->select_data('id,batch_name','batches  use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
    		$exam_paper = $this->db_model->select_data('*','exams  use index (id)',array('id'=>$_POST['id']),'',array('id','desc'));
    	    $q_old = [];
    	    $q_id = json_decode($exam_paper[0]['question_ids']);
    	    if($_SESSION['role']==3){
    	        $adId = $_SESSION['admin_id'];
    	    }else{
    	        $adId = $exam_paper[0]['admin_id'];
    	    }
	       foreach($q_id as $value){
                $data = $this->db_model->select_data('question,id','questions  use index (id)',array('admin_id'=>$adId,'id'=>$value));
                array_push($q_old,$data);
    	    }
    		if($id>0){
    			$single_question = $this->db_model->select_data('*','questions',array('added_by'=>$this->session->userdata('uid'),'id'=>$_POST['id']))[0];
    		}
    		
    // 		print_r($q_old);die;
    		$exam_batch_ids = array();
    		if(!empty($exam_paper[0]['id'])){
    			$eb_rows = $this->db_model->select_data('batch_id','exam_batches',array('exam_id'=>(int)$exam_paper[0]['id']));
    			if(!empty($eb_rows)){
    				foreach($eb_rows as $er){
    					$exam_batch_ids[] = (int)$er['batch_id'];
    				}
    			}
    			if(empty($exam_batch_ids) && isset($exam_paper[0]['batch_id']) && (int)$exam_paper[0]['batch_id'] > 0){
    				$exam_batch_ids[] = (int)$exam_paper[0]['batch_id'];
    			}
    		}
    		
    		$exam_folder_id = 0;
    		if(!empty($exam_paper[0]) && isset($exam_paper[0]['folder_id']) && (int)$exam_paper[0]['folder_id'] > 0){
    			$exam_folder_id = (int)$exam_paper[0]['folder_id'];
    		}
    		echo json_encode(array('batch'=>$batch,'subject'=>$subject,'question_data'=>$q_old,'exam_paper'=>$exam_paper,'single_question'=>$single_question,'exam_batch_ids'=>$exam_batch_ids,'exam_folder_id'=>$exam_folder_id));
   
	}
	function update_paper(){
        echo json_encode(array(
            'status' => 0,
            'msg' => 'Legacy MCQ update flow removed. MCQ V2 will be rebuilt from scratch.'
        ), JSON_UNESCAPED_SLASHES);
        return;
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $prev_db_debug = $this->db->db_debug;
            $this->db->db_debug = false;
            $data_arr = $this->input->post(NULL); 
            $this->load->helper(array('test_platform','exam_batch','exam_sections'));
            nexedu_test_platform_ensure_schema($this->db);
            $batch_ids_norm = exam_batch_normalize_ids_from_input($this);
            if(empty($batch_ids_norm)){
                $this->db->db_debug = $prev_db_debug;
                echo json_encode(array('status'=>2,'msg'=>'Please select at least one batch.'));
                return;
            }
             $admin_id = $this->session->userdata('uid'); 
            if($this->session->userdata('role') == 1){
                $profile = 'admin';
            }else{
                $profile = 'teacher'; 
            }
         
	       if(isset($data_arr['CreateQuestion'])==1){
	            $option1 = ($data_arr['option1']);
                $option2 = ($data_arr['option2']); 
                $option3 = ($data_arr['option3']);
                $option4 = ($data_arr['option4']);
                $data_arr1['subject_id'] = $data_arr['subject_id'];
                $data_arr1['chapter_id'] = $data_arr['chapter_id'];
                $data_arr1['question'] = $data_arr['question'];
                $data_arr1['options'] = json_encode(array($this->input->post('option1'),$this->input->post('option2'),$this->input->post('option3'),$this->input->post('option4')),JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
	            $data_arr1['answer'] = $data_arr['answer'];
	            $data_arr1['question_mask'] = $data_arr['marks'];
	            if($data_arr1['answer']==""){
	               $resp = array('status'=>2,'msg'=>'Please Select Answer');
	               echo json_encode($resp);
	               die;
	            }else{
	        
    	            if($this->session->userdata('role') == 1){
                        $data_arr1['admin_id'] = $this->session->userdata('uid');
                    }else{
                        $data_arr1['admin_id'] = $this->session->userdata('admin_id');
                    }
                    
                    $data_arr1['added_by'] = $this->session->userdata('uid');
                    $data_arr1['status'] = 1;
                   // $data_arr = $this->security->xss_clean($data_arr);
                
                    $ins = $this->db_model->insert_data_question('questions',$data_arr1);
                    if($ins==true){
                        $this->db_model->update_with_increment('chapters','no_of_questions',array('id'=>$this->input->post('chapter_id',TRUE)),'plus',1);
                        $this->db_model->update_with_increment('subjects','no_of_questions',array('id'=>$this->input->post('subject_id',TRUE)),'plus',1);
                        // $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_question_added_msg'),'url'=>base_url($profile.'/question-manage'));
                    }else{
                        $resp = array('status'=>0);
                    }
	            }
	       }
	   
	           $last_question_add_id = $this->db_model->select_data('id','questions  use index (id)','','1',array('id','desc'));
	           $old_question = $data_arr['old_queston']; 
               $add_old_question = $data_arr['old_question_id']; 
              
                if(isset($data_arr['CreateQuestion']) && !isset($data_arr['addQuestion']) ){
                    $last_id = array('0'=>$last_question_add_id[0]['id']);
                    $final_qquestion_id = array_merge($add_old_question,$last_id); 
                    $total_question =  count(array_merge_recursive($add_old_question,$last_question_add_id[0]));
                }else if(!isset($data_arr['CreateQuestion']) && isset($data_arr['addQuestion']) ){
                    $final_qquestion_id = array_merge($old_question,$add_old_question);
                    $total_question =  count(array_merge_recursive($add_old_question,$old_question));
                }else if(!isset($data_arr['CreateQuestion']) && !isset($data_arr['addQuestion']) ){
                    $final_qquestion_id = $add_old_question;
                    $total_question =  count($add_old_question);
                }else if(isset($data_arr['CreateQuestion']) && isset($data_arr['addQuestion']) ){
                    $question_old = array_merge($old_question,$add_old_question);
                    $last_id = array('0'=>$last_question_add_id[0]['id']);
                    $final_qquestion_id = array_merge($question_old,$last_id); 
                    $total_question = count(array_merge_recursive($add_old_question,$last_question_add_id[0],$old_question));
                }

                if($this->session->userdata('role')==1){
                   if($_POST['modifyType']=='newpaper'){
                        $data_arr2['admin_id'] = $this->session->userdata('uid');
                   }
                }else{
                   if($_POST['modifyType']=='newpaper'){
                        $data_arr2['admin_id'] = $this->session->userdata('uid');
                   }
                }
                
                $data_arr2['name'] = $data_arr['name'];
                $data_arr2['type'] = $data_arr['type'];
                $data_arr2['format'] = 1;
                $data_arr2['batch_id'] = $batch_ids_norm[0];
                $data_arr2['total_question'] =  $total_question;
                $data_arr2['time_duration'] = $data_arr['time_duration'];
                $data_arr2['question_ids'] = json_encode($final_qquestion_id);
                $sec_norm = exam_sections_sanitize_post_json($this->input->post('sections_json', false), count($final_qquestion_id));
                if ($sec_norm !== null) {
                    $data_arr2['sections_json'] = $sec_norm;
                } else {
                    $data_arr2['sections_json'] = null;
                }
                $ngmks_up = isset($_POST['negative_marking']) ? $_POST['negative_marking'] : '';
                if ($ngmks_up === 'on') {
                    $data_arr2['marking_parcent'] = '0';
                } elseif (isset($_POST['negative_marking']) && (int) $_POST['negative_marking'] === 1 && isset($_POST['marking_parcent']) && $_POST['marking_parcent'] !== '') {
                    $data_arr2['marking_parcent'] = $_POST['marking_parcent'];
                } else {
                    $data_arr2['marking_parcent'] = '0.25';
                }
                if($this->input->post('type',TRUE) == 1){
                    $data_arr2['mock_sheduled_date'] = date('Y-m-d',strtotime($data_arr['mock_sheduled_date']));
                    $data_arr2['mock_sheduled_time'] = date('H:i:s',strtotime($data_arr['mock_sheduled_time']));
                    
                    $cond = array('type'=>$this->input->post('type',TRUE),'mock_sheduled_date'=>$data_arr['mock_sheduled_date'],'mock_sheduled_time'=>$data_arr['mock_sheduled_time'],'batch_id'=>$batch_ids_norm[0],'admin_id'=>$admin_id,'status'=>1);
    
                    $prevData = $this->db_model->select_data('id','exams use index (id)',$cond,1);
                }else{
                    $data_arr2['mock_sheduled_date'] = '';
                    $data_arr2['mock_sheduled_time'] = '';
                    $prevData = array();
                }
                 
                $data_arr2['status'] = 1;
                if($_POST['modifyType']=='newpaper'){
                    $data_arr2['added_by'] = $this->session->userdata('uid');
                }
                $data_arr2['added_at'] = date('Y-m-d H:i:s');

                $tmk ="";
                foreach($final_qquestion_id as $mk){
                    $marks = $this->db_model->select_data('id,question_mask','questions use index (id)',array('id'=>$mk))[0];
                    $tmk +=$marks['question_mask'];
                }
                $data_arr2['total_marks'] = $tmk;
                $this->load->helper('exam_advanced');
                $adv_up = nexedu_exam_advanced_from_post($this);
                $data_arr2['shuffle_options'] = $adv_up['shuffle_options'];
                $data_arr2['max_attempts'] = $adv_up['max_attempts'];
                $data_arr2['show_exam_review'] = $adv_up['show_exam_review'];
                $data_arr2['passing_percent'] = $adv_up['passing_percent'];
                if($this->session->userdata('role') == 1){
                    $profile = 'admin';
                }else{
                    $profile = 'teacher';
                }
               
                if(empty($prevData)){
                 
                    if($_POST['modifyType']=='newpaper'){
                        $ins = $this->db_model->insert_data('exams',$data_arr2);               
                    }else{
                        
                        $ins = $this->db_model->update_data_limit('exams',$data_arr2,array('id'=>$_POST['expid'],'admin_id'=>$admin_id),1);
                    }
                    if($ins){
                        if($_POST['modifyType']=='newpaper'){
                            $saved_exam_id = (int)$ins;
                        }else{
                            $saved_exam_id = (int)$_POST['expid'];
                        }
                        exam_batch_sync($this->db, $this->db_model, $saved_exam_id, $batch_ids_norm);
                        $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_paper_added_msg'),'url'=>base_url($profile.'/create-paper'));
                        
                        $paper_type =$this->input->post('type',TRUE);
                        
                        if($paper_type==1){
                            $title =$this->lang->line('ltr_view_mock_paper');
                            $where ="mock_test";
                            foreach($batch_ids_norm as $batch_id){
                            $data2['batch_id'] = $batch_id;
                            $data2['notification_type'] = "Exam";
                            $data2['msg'] = 'New Mock Paper Added';
                            $data2['url'] = 'student/mock-paper';
                            $data2['time'] = date('Y-m-d H:i:s');
                            $data2['seen_by'] = '';
                            $student_data = $this->db_model->select_data('id','students', array('batch_id'=> $data2['batch_id'],'status'=>'1'));
                            for($i=0;$i<count($student_data);$i++){
                                $data['student_id'] = $student_data[$i]['id'];
                                $exam_not = $this->db_model->insert_data('notifications',$data);  
                            } 
                            }
                            
                        }else{
                            $title =$this->lang->line('ltr_view_practice_paper');
                            $where ="practice";
                            foreach($batch_ids_norm as $batch_id){
                            $data['batch_id'] = $batch_id;
                            $data['notification_type'] = "Exam";
                            $data['msg'] = 'New Practice Paper Added';
                            $data['url'] = 'student/practice-paper';
                            $data['time'] = date('Y-m-d H:i:s');
                            $student_data = $this->db_model->select_data('id','students', array('batch_id'=> $data['batch_id'],'status'=>'1'));
                            for($i=0;$i<count($student_data);$i++){
                                $data['student_id'] = $student_data[$i]['id'];
                                $exam_not = $this->db_model->insert_data('notifications',$data);  
                            }
                            }
                        }
                        foreach($batch_ids_norm as $batch_id){
                        if(!empty($batch_id)){
                            $this->push_notification_android($batch_id,$title,$where);
                        }
                        }
                        
                    }else{
                        $resp = array('status'=>0);
                    }
                }else{
                    $resp = array('status'=>2,'msg'=>$this->lang->line('ltr_add_paper_already_msg'));
                }
                $this->db->db_debug = $prev_db_debug;
                echo json_encode($resp);
	       //} 
        }
	}
	function add_mask(){
	     if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $data= json_decode($this->input->post('ids',TRUE));
            $table= $this->input->post('table_name',TRUE);
            $column= $this->input->post('column',TRUE);
            for($i=0;$i<count($data);$i++){
                $id = $data[$i];
                $mask = $_POST['mask'];
                $admin_check = current($this->db_model->select_data('*',$table,array('id'=>$id)));
                if($admin_check['added_by']=='1'){
                   if($_SESSION['role']=='1'){
                //     print_r($mask);
            	   // die();
                    $res = $this->db_model->update_data_limit($table,array($column=>$mask),array('id'=>$id),'1');
                    if($res){
                        $resp = array('status'=>1,'msg'=>'Successfully Add Mask');
                    }else{
                        $resp = array('status'=>2,'msg'=>'Not Add Mask Technicle Error ');
                    }
                    
                   }else{
                    $resp = array('status'=>0,'msg'=>$this->lang->line('ltr_access_files_msg'));
                   }
                    // $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_data_delete_msg'));
                }else if($admin_check['added_by']!='1'){
                      $this->db_model->update_data_limit($table,array($column=>$mask),array('id'=>$id),'1');
                    $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_data_delete_msg'));
                }
            }
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
	}
	

    function testing(){
    	$this->load->view('admin/view_certificate1');
       
    }
    // Added By RajaSambit
function get_videos_student()
{
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {

        $chapter_id = $this->input->post('chapter_id', TRUE);
        $subject_id = $this->input->post('subject_id', TRUE);
        $admin_id = $this->session->userdata('admin_id');

        if (empty($chapter_id)) {
            echo json_encode(['success' => false, 'videos' => [], 'message' => 'Chapter ID required']);
            return;
        }

        // Get chapter name & subject_id
        $chapter = $this->db_model->select_data('chapter_name, subject_id', 'chapters', array('id' => $chapter_id), 1);
        
        if (empty($chapter)) {
            echo json_encode(['success' => false, 'videos' => [], 'message' => 'Chapter not found']);
            return;
        }

        $chapter_name = $chapter[0]['chapter_name'];
        $chapter_subject_id = !empty($subject_id) ? (string)$subject_id : (string)(isset($chapter[0]['subject_id']) ? $chapter[0]['subject_id'] : '');

        // Build common batch match SQL once; used in strict query and fallback.
        $student_batch_id = $this->session->userdata('batch_id');
        $batch_sql_parts = array();
        $batch_sql_parts[] = 'batch = '.$this->db->escape($student_batch_id);
        $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%"'.$student_batch_id.'"%');
        $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%['.$student_batch_id.',%');
        $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%,'.$student_batch_id.',%');
        $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%,'.$student_batch_id.']%');
        $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%['.$student_batch_id.']%');
        if (ctype_digit((string)$student_batch_id)) {
            $batch_sql_parts[] = 'FIND_IN_SET('.(int)$student_batch_id.', batch) > 0';
        }
        $batch_where = '('.implode(' OR ',array_unique($batch_sql_parts)).')';

        // Match by chapter_id (exact/JSON/CSV) first; only use exact trimmed case-insensitive chapter_name if needed, never loose LIKE '%name%' across subjects
        $topic_sql_parts = array();
        $topic_sql_parts[] = 'topic = '.$this->db->escape((string)$chapter_id);
        $topic_sql_parts[] = 'topic LIKE '.$this->db->escape('%"'.$chapter_id.'"%');
        $topic_sql_parts[] = 'topic LIKE '.$this->db->escape('%['.$chapter_id.',%');
        $topic_sql_parts[] = 'topic LIKE '.$this->db->escape('%,'.$chapter_id.',%');
        $topic_sql_parts[] = 'topic LIKE '.$this->db->escape('%,'.$chapter_id.']%');
        $topic_sql_parts[] = 'topic LIKE '.$this->db->escape('%['.$chapter_id.']%');
        $topic_sql_parts[] = 'topic LIKE '.$this->db->escape((string)$chapter_id . ',%');
        $topic_sql_parts[] = 'topic LIKE '.$this->db->escape('%,' . (string)$chapter_id);
        if (ctype_digit((string)$chapter_id)) {
            $topic_sql_parts[] = 'FIND_IN_SET('.(int)$chapter_id.', topic) > 0';
        }
        $topic_sql_parts[] = 'LOWER(TRIM(topic)) = '.$this->db->escape(strtolower(trim((string)$chapter_name)));
        $topic_where = '('.implode(' OR ', array_unique($topic_sql_parts)).')';

        $subject_where = '';
        if ($chapter_subject_id !== '' && $chapter_subject_id !== '0') {
            $sub_row = $this->db_model->select_data('subject_name', 'subjects', array('id' => $chapter_subject_id), 1);
            $chapter_subject_name = !empty($sub_row[0]['subject_name']) ? trim((string)$sub_row[0]['subject_name']) : '';
            $sub_parts = array(
                'subject = '.$this->db->escape($chapter_subject_id),
                'subject LIKE '.$this->db->escape('%"'.$chapter_subject_id.'"%'),
                'subject LIKE '.$this->db->escape('%['.$chapter_subject_id.',%'),
                'subject LIKE '.$this->db->escape('%,'.$chapter_subject_id.',%'),
                'subject LIKE '.$this->db->escape('%,'.$chapter_subject_id.']%'),
                'subject LIKE '.$this->db->escape('%['.$chapter_subject_id.']%'),
                'subject IS NULL',
                "subject = ''",
            );
            if ($chapter_subject_name !== '') {
                $sub_parts[] = 'LOWER(TRIM(subject)) = '.$this->db->escape(strtolower($chapter_subject_name));
            }
            $subject_where = '('.implode(' OR ', $sub_parts).')';
        }

        // Strict query first (admin scoped).
        $this->db->select('id, admin_id, title, url, video_type, description, topic, batch, preview_type');
        $this->db->from('video_lectures');
        $this->db->where('status', 1);
        if(!empty($admin_id)){
            $this->db->where('admin_id', $admin_id);
        }
        $this->db->where($batch_where,NULL,FALSE);
        $this->db->where($topic_where,NULL,FALSE);
        if ($subject_where !== '') {
            $this->db->where($subject_where, NULL, FALSE);
        }
        $this->db->order_by('added_at', 'desc');
        $query = $this->db->get();
        $videos = $query->result_array();

        // Fallback: if legacy records were saved under mismatched admin_id, still show by chapter+batch.
        if(empty($videos)){
            $this->db->select('id, admin_id, title, url, video_type, description, topic, batch, preview_type');
            $this->db->from('video_lectures');
            $this->db->where('status', 1);
            $this->db->where($batch_where,NULL,FALSE);
            $this->db->where($topic_where,NULL,FALSE);
            if ($subject_where !== '') {
                $this->db->where($subject_where, NULL, FALSE);
            }
            $this->db->order_by('added_at', 'desc');
            $query = $this->db->get();
            $videos = $query->result_array();
        }

        // Apply the optional restriction in one policy lookup + one batched
        // usage lookup. Unlimited batches preserve the legacy URL contract.
        $this->load->library('VideoViewRestrictionService', null, 'video_views');
        $videos = $this->video_views->decorate_videos(
            (int) $this->session->userdata('uid'),
            (int) $student_batch_id,
            $videos
        );

        // Clean YouTube URLs & resolve signed proxy URLs for unrestricted Google Drive lectures
        foreach($videos as &$video) {
            $v_type = isset($video['video_type']) ? strtolower(trim((string) $video['video_type'])) : '';
            if ($v_type === 'gdrive') {
                if (!empty($video['url']) && strpos((string) $video['url'], 'gdrive_stream/play/') === false) {
                    if (!isset($this->gdrive_cred_mgr)) {
                        $this->load->library('GoogleDriveCredentialManager', null, 'gdrive_cred_mgr');
                    }
                    $vid_admin_id = !empty($video['admin_id']) ? (int) $video['admin_id'] : (int) $admin_id;
                    $video['url'] = $this->gdrive_cred_mgr->buildSignedStreamUrl(
                        $vid_admin_id,
                        (int) $video['id'],
                        (int) $this->session->userdata('uid'),
                        (int) $student_batch_id,
                        7200
                    );
                }
            } elseif (!empty($video['url']) && preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&]+)/', $video['url'], $matches)) {
                $video['url'] = 'https://youtube.com/watch?v=' . $matches[1];
            }
            unset($video['admin_id']);
        }
        unset($video);

        echo json_encode([
            'success' => true,
            'videos' => $videos,
            'count' => count($videos),
            'chapter_name' => $chapter_name
        ], JSON_UNESCAPED_SLASHES);

    } else {
        echo $this->lang->line('ltr_not_allowed_msg');
    }
}

 public function send_notice_notification() {
        // Load OneSignal helper
        $this->load->library('OneSignalHelper');
        
        // Get POST data
        $title = $this->input->post('title');
        $description = $this->input->post('description');
        $notice_for = $this->input->post('notice_for'); // Both, Student, or Teacher
        
        // Validate input
        if (empty($title) || empty($description) || empty($notice_for)) {
            echo json_encode([
                'success' => false,
                'message' => 'Missing required parameters'
            ]);
            return;
        }
        
        // Log the request
        log_message('info', 'Sending notice notification: ' . $title . ' to ' . $notice_for);
        
        // Send OneSignal notification
        $result = $this->onesignalhelper->sendUserTypeNotification(
            $notice_for,
            $title,
            $description,
            $this->session->userdata('uid')
        );
        
        // Log the result
        log_message('info', 'OneSignal response: ' . json_encode($result));
        
        // Return result to frontend
        echo json_encode($result);
    }

    /**
     * EXAMPLE: Send video lecture notification
     * Call this when adding a new video lecture
     */
    // MOVED -> VideoAjax::send_video_notification() -- see VideoAjax.php
    public function send_video_notification(){ /* stub - handled by VideoAjax via routes.php */ }

    /**
     * EXAMPLE: Send live class notification
     * Call this when starting a live class
     */
    // MOVED -> LiveClassAjax::send_live_class_notification() -- see LiveClassAjax.php
    public function send_live_class_notification() { /* stub - handled by LiveClassAjax via routes.php */ }

    /**
     * EXAMPLE: Send homework notification
     * Call this when assigning homework
     */
    public function send_homework_notification() {
        $this->load->library('OneSignalHelper');
        
        $batch_id = $this->input->post('batch_id');
        $subject = $this->input->post('subject');
        $date = $this->input->post('date');
        $description = $this->input->post('description');
        
        $result = $this->onesignalhelper->sendHomeworkNotification(
            $batch_id,
            $subject,
            $date,
            $description
        );
        
        echo json_encode($result);
    }

    /**
     * TEST ENDPOINT: Send test notification to verify setup
     * Use this to test if OneSignal is working
     */
    public function test_notification() {
        // Security: only allow super-admin to trigger test notifications
        if ((int)$this->session->userdata('role') !== 1 || (int)$this->session->userdata('super_admin') !== 1) {
            http_response_code(403);
            echo json_encode(array('error' => 'Unauthorized'));
            return;
        }
        $this->load->library('OneSignalHelper');
        
        // Send to all users (for testing only)
        $result = $this->onesignalhelper->sendToAll(
            'Test Notification',
            'This is a test message from ' . (!empty($this->common->siteTitle) ? $this->common->siteTitle : 'Your Institute'),
            ['type' => 'test']
        );
        
        echo json_encode($result);
    }

    /**
     * DEBUGGING: Check OneSignal configuration
     */
    public function check_onesignal_config() {
        $this->load->library('OneSignalHelper');
        
        // This will show you if OneSignal is properly configured
        echo json_encode([
            'app_id' => 'e1e045fd-2a7e-4419-aaba-935967a21d29',
            'api_url' => 'https://api.onesignal.com/notifications',
            'status' => 'configured'
        ]);
    }

    /**
     * Get Jitsi live class ID for a batch
     */
    // MOVED -> LiveClassAjax::get_jetsi_live_class_id() -- see LiveClassAjax.php
    public function get_jetsi_live_class_id() { /* stub - handled by LiveClassAjax via routes.php */ }

    /**
     * Get subjects for a batch that the teacher teaches
     */
    // MOVED -> BatchAjax::get_batch_subjects() -- see BatchAjax.php
    public function get_batch_subjects(){ /* stub - handled by BatchAjax via routes.php */ }

    /**
     * Get chapters/topics for a subject in a batch
     */
    // MOVED -> SubjectAjax::get_subject_chapters() -- see SubjectAjax.php
    public function get_subject_chapters(){ /* stub - handled by SubjectAjax via routes.php */ }

    /**
     * Teacher heartbeat Ã¢â‚¬â€ called every 30 s while the teacher has the meeting open.
     * Stores a timestamp so get_jitsi_class_status can auto-expire stale sessions.
     * Also handles force-end when teacher closes the browser window (action=end).
     * Uses a one-time end_token for beforeunload/sendBeacon requests where the
     * PHP session cookie may not be included by the browser.
     */
    // MOVED -> LiveClassAjax::live_class_heartbeat() -- see LiveClassAjax.php
    public function live_class_heartbeat() { /* stub - handled by LiveClassAjax via routes.php */ }

    /**
     * Check whether a Jitsi class is currently active for a batch.
     * Also auto-expires stale/orphaned classes whose last heartbeat
     * is older than 3 hours (catches force-killed browsers).
     */
    // MOVED -> LiveClassAjax::get_jitsi_class_status() -- see LiveClassAjax.php
    public function get_jitsi_class_status() { /* stub - handled by LiveClassAjax via routes.php */ }

    /**
     * Force end Jitsi class by history ID (AJAX-safe, no redirect).
     */
    // MOVED -> LiveClassAjax::force_end_jitsi_class() -- see LiveClassAjax.php
    public function force_end_jitsi_class() { /* stub - handled by LiveClassAjax via routes.php */ }

    /**
     * Teacher toggles whether students may turn cameras on (stored on active live_class_history row).
     */
    // MOVED -> LiveClassAjax::set_jitsi_student_camera_policy() -- see LiveClassAjax.php
    public function set_jitsi_student_camera_policy() { /* stub - handled by LiveClassAjax via routes.php */ }

      public function save_device_settings(){
          if(!(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest'))){
              echo json_encode(array('status' => '0', 'msg' => $this->lang->line('ltr_not_allowed_msg')), JSON_UNESCAPED_SLASHES);
              return;
          }

          $setting = trim((string)$this->input->post('setting', TRUE));
          // type is ignored ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â combined policy always saves both channels
          $result = $this->Device_model->update_device_settings('both', $setting);
          echo json_encode(array('status' => $result ? '1' : '0', 'msg' => $result ? 'Device policy updated' : 'Failed to update settings'), JSON_UNESCAPED_SLASHES);
      }

      public function device_table(){
          // Keep endpoint callable even when host strips X-Requested-With header.

          $post = $this->input->post(NULL, TRUE);
          $get  = $this->input->get(NULL, TRUE);

          $devices = $this->Device_model->get_all_devices();
          $deviceTypeFilter = isset($get['device_type']) ? trim((string)$get['device_type']) : '';
          $searchText       = isset($get['search'])      ? trim((string)$get['search'])      : '';

          $filtered = array();
          foreach($devices as $device){
              if($deviceTypeFilter === 'app' && (int)$device['is_web'] !== 0) continue;
              if($deviceTypeFilter === 'web' && (int)$device['is_web'] !== 1) continue;

              if($searchText !== ''){
                  $needle = strtolower(trim($searchText));
                  $haystack = strtolower(
                      (string)($device['name'] ?? '').' '.
                      (string)($device['enrollment_id'] ?? '').' '.
                      (string)($device['device_name'] ?? '').' '.
                      (string)($device['device_id'] ?? '').' '.
                      (string)($device['email'] ?? '').' '.
                      (string)($device['contact_no'] ?? '').' '.
                      (string)($device['student_email'] ?? '').' '.
                      (string)($device['student_contact_no'] ?? '')
                  );
                  $match = ($needle !== '' && strpos($haystack, $needle) !== false);
                  if(!$match && $needle !== '' && preg_match('/\d/', $searchText)){
                      $digitsNeedle = preg_replace('/\D+/', '', $searchText);
                      if(strlen($digitsNeedle) >= 3){
                          $digitsHay = preg_replace('/\D+/', '', $haystack);
                          $match = (strpos($digitsHay, $digitsNeedle) !== false);
                      }
                  }
                  if(!$match) continue;
              }

              $effective = $this->Device_model->get_student_effective_settings((int)$device['student_id']);
              $device['_effective'] = $effective;
              $device['_is_web']    = (int)$device['is_web'];
              $filtered[] = $device;
          }

          // Build stats
          $statsAll      = count($devices);
          $statsApp      = count(array_filter($devices, function($d){ return (int)$d['is_web'] === 0; }));
          $statsWeb      = count(array_filter($devices, function($d){ return (int)$d['is_web'] === 1; }));
          $statsStudents = count(array_unique(array_column($devices, 'student_id')));

          $policyBadge = function($val) {
              $label = ucwords(str_replace('_', ' ', $val));
              if($val === 'single_device') return '<span class="badge-policy badge-single">'.$label.'</span>';
              if($val === 'dual_device')   return '<span class="badge-policy badge-dual">'.$label.'</span>';
              return '<span class="badge-policy badge-multi">'.$label.'</span>';
          };

          $count     = 1;
          $startFrom = isset($post['start']) ? (int)$post['start'] : 0;
          if($startFrom > 0) $count = $startFrom + 1;

          $dataarray = array();
          foreach($filtered as $device){
              $isWeb     = $device['_is_web'];
              $effective = $device['_effective'];
              $name      = html_escape(!empty($device['name']) ? $device['name'] : 'N/A');
              $enroll    = html_escape(!empty($device['enrollment_id']) ? $device['enrollment_id'] : '');

              // Student cell
              $studentCell = '<div style="font-weight:600;font-size:13px;">'.$name.'</div>';
              if($enroll) $studentCell .= '<div style="font-size:11px;color:#64748b;">'.$enroll.'</div>';

              // Type badge
              $typeBadge = $isWeb
                  ? '<span class="badge-web"><i class="fa fa-globe"></i> Web</span>'
                  : '<span class="badge-app"><i class="fa fa-mobile"></i> App</span>';

              // Device cell
              $deviceName = html_escape(!empty($device['device_name']) ? $device['device_name'] : 'Unknown');
              $deviceOs   = html_escape(!empty($device['device_os_version']) ? $device['device_os_version'] : '');
              $deviceCell = '<div style="font-size:13px;">'.$deviceName.'</div>';
              if($deviceOs) $deviceCell .= '<div style="font-size:11px;color:#64748b;">'.$deviceOs.'</div>';

              // Policy cell ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â show effective policy for the relevant channel only
              $policyVal  = $isWeb ? $effective['web_device_setting'] : $effective['app_device_setting'];
              $policyCell = $policyBadge($policyVal);

              // Time cell
              $timeVal = !empty($device['time']) ? html_escape($device['time']) : 'ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â';
              $timeCell = '<span style="font-size:12px;">'.$timeVal.'</span>';

              // Action buttons: use type="button" to avoid accidental form submit; escape data attrs to keep HTML valid.
              $safeName   = html_escape($name);
              $forceBtn   = '<button type="button" class="btn btn-warning btn-sm action-btn forceLogoutDevice" data-id="'.(int)$device['id'].'" data-name="'.$safeName.'" title="Force Logout"><i class="fa fa-sign-out"></i></button>';
              $overrideBtn= '<button type="button" class="btn btn-info btn-sm action-btn setOverride" data-student-id="'.(int)$device['student_id'].'" data-student-name="'.$safeName.'" title="Set Policy Override"><i class="fa fa-sliders"></i></button>';
              $deleteBtn  = '<button type="button" class="btn btn-danger btn-sm action-btn deleteDevice" data-id="'.(int)$device['id'].'" title="Delete Session"><i class="fa fa-trash"></i></button>';
              $actions    = '<div class="action-btns">'.$forceBtn.$overrideBtn.$deleteBtn.'</div>';

              $dataarray[] = array(
                  '<input type="checkbox" class="checkOneRow" value="'.$device['id'].'">',
                  $count,
                  $studentCell,
                  $typeBadge,
                  $deviceCell,
                  $policyCell,
                  $timeCell,
                  $actions,
              );
              $count++;
          }

          $output = array(
              'draw'            => isset($post['draw']) ? (int)$post['draw'] : 1,
              'recordsTotal'    => count($devices),
              'recordsFiltered' => count($filtered),
              'data'            => $dataarray,
              'stats'           => array('total' => $statsAll, 'app' => $statsApp, 'web' => $statsWeb, 'students' => $statsStudents),
          );

          echo json_encode($output, JSON_UNESCAPED_SLASHES);
      }

      public function delete_device(){
          // Keep endpoint callable even when host strips X-Requested-With header.

          $id = (int)$this->input->post('id', TRUE);
          if($id <= 0){
              echo json_encode(array('status' => '0', 'msg' => 'Invalid device id'), JSON_UNESCAPED_SLASHES);
              return;
          }

          $result = $this->Device_model->delete_device($id);
          echo json_encode(array('status' => $result ? '1' : '0', 'msg' => $result ? 'Device removed' : 'Failed to remove device'), JSON_UNESCAPED_SLASHES);
      }

      public function multi_delete_devices(){
          // Keep endpoint callable even when host strips X-Requested-With header.

          $idsRaw = $this->input->post('ids', TRUE);
          $ids = json_decode($idsRaw, true);
          if(!is_array($ids) || empty($ids)){
              echo json_encode(array('status' => '0', 'msg' => 'No devices selected'), JSON_UNESCAPED_SLASHES);
              return;
          }

          $cleanIds = array();
          foreach($ids as $id){
              $id = (int)$id;
              if($id > 0){
                  $cleanIds[] = $id;
              }
          }

          if(empty($cleanIds)){
              echo json_encode(array('status' => '0', 'msg' => 'No valid devices selected'), JSON_UNESCAPED_SLASHES);
              return;
          }

          $result = $this->Device_model->delete_devices($cleanIds);
          echo json_encode(array('status' => $result ? '1' : '0', 'msg' => $result ? 'Selected devices removed' : 'Failed to remove devices'), JSON_UNESCAPED_SLASHES);
      }

      public function force_logout_device(){
          // Keep endpoint callable even when host strips X-Requested-With header.

          $id = (int)$this->input->post('id', TRUE);
          $result = $this->Device_model->force_logout_device($id);
          if($result['status'] && !empty($result['student_id'])){
              $this->load->library('OneSignalHelper');
              $this->onesignalhelper->sendForceLogoutNotification($result['student_id']);
          }
          echo json_encode(array('status' => $result['status'] ? '1' : '0', 'msg' => $result['msg']), JSON_UNESCAPED_SLASHES);
      }

      public function get_student_device_override(){
          // Keep endpoint callable even when host strips X-Requested-With header.

          $student_id = (int)$this->input->post('student_id', TRUE);
          if($student_id <= 0){
              echo json_encode(array('status' => '0', 'msg' => 'Invalid student id'), JSON_UNESCAPED_SLASHES);
              return;
          }

          $override = $this->Device_model->get_student_override($student_id);
          $effective = $this->Device_model->get_student_effective_settings($student_id);

          echo json_encode(array(
              'status' => '1',
              'override' => $override,
              'effective' => $effective,
              'current_setting' => $effective['device_setting']
          ), JSON_UNESCAPED_SLASHES);
      }

      public function save_student_device_override(){
          // Keep endpoint callable even when host strips X-Requested-With header.

          $student_id = (int)$this->input->post('student_id', TRUE);
          // Single combined policy
          $setting = trim((string)($this->input->post('setting', TRUE) ?: $this->input->post('app_setting', TRUE)));
          $result = $this->Device_model->save_student_override($student_id, $setting, $setting);

         echo json_encode(array('status' => $result ? '1' : '0', 'msg' => $result ? 'Student override updated' : 'Failed to update student override'), JSON_UNESCAPED_SLASHES);
     }

	// =====================================================================
	//  Storefront orders Ã¢â‚¬â€œ server-side DataTable + CSV export
	// =====================================================================

	/**
	 * DataTables 1.10+ sends `draw` in the POST body. Legacy mode used `sEcho`.
	 * If we echo draw=0 (e.g. CI did not parse the field), the client runs:
	 *   if (1 * json.draw < table.iDraw) return;
	 * and silently drops the whole payload Ã¢â‚¬â€ counts on the page look fine but
	 * the table body stays empty. Read draw from every common source.
	 */
	private function _datatable_draw()
	{
		$raw = $this->input->post('draw');
		if ($raw === null || $raw === '') {
			$raw = $this->input->post('sEcho');
		}
		if (($raw === null || $raw === '') && isset($_POST['draw'])) {
			$raw = $_POST['draw'];
		}
		if (($raw === null || $raw === '') && isset($_POST['sEcho'])) {
			$raw = $_POST['sEcho'];
		}
		$d = (int) $raw;
		if ($d < 1 && $this->input->raw_input_stream !== '') {
			$ct = isset($_SERVER['CONTENT_TYPE']) ? (string) $_SERVER['CONTENT_TYPE'] : '';
			if (stripos($ct, 'application/x-www-form-urlencoded') !== false) {
				$parsed = array();
				parse_str($this->input->raw_input_stream, $parsed);
				if (isset($parsed['draw'])) {
					$d = (int) $parsed['draw'];
				} elseif (isset($parsed['sEcho'])) {
					$d = (int) $parsed['sEcho'];
				}
			}
		}
		return $d > 0 ? $d : 1;
	}

	private function _sales_filters_to_where()
	{
		$where = "1=1";
		$status   = trim((string) $this->input->post('status'));
		$delivery = trim((string) $this->input->post('delivery_mode'));
		$from     = trim((string) $this->input->post('from_date'));
		$to       = trim((string) $this->input->post('to_date'));
		$q        = trim((string) $this->input->post('q'));
		if ($status   !== '') $where .= " AND o.status="        . $this->db->escape($status);
		if ($delivery !== '') $where .= " AND o.delivery_mode=" . $this->db->escape($delivery);
		if ($from     !== '') $where .= " AND o.created_at >= " . $this->db->escape($from . ' 00:00:00');
		if ($to       !== '') $where .= " AND o.created_at <= " . $this->db->escape($to   . ' 23:59:59');
		if ($q        !== '') {
			$qe = $this->db->escape_like_str($q);
			$where .= " AND (o.order_no LIKE '%{$qe}%' OR o.email LIKE '%{$qe}%' OR o.name LIKE '%{$qe}%' OR o.phone LIKE '%{$qe}%')";
		}
		return $where;
	}

	/**
	 * Shared orders query for admin list + legacy DataTables endpoint.
	 *
	 * @return array DB rows
	 */
	private function _sales_orders_fetch_raw($start, $length, &$total, &$filtered)
	{
		$total    = 0;
		$filtered = 0;
		$where    = $this->_sales_filters_to_where();
		$row_total = $this->db->query("SELECT COUNT(*) AS n FROM orders o")->row_array();
		$row_filt  = $this->db->query("SELECT COUNT(*) AS n FROM orders o WHERE $where")->row_array();
		$total     = (int) ($row_total['n'] ?? 0);
		$filtered  = (int) ($row_filt['n']  ?? 0);

		$cols = $this->db->list_fields('orders');
		$has_delivery = in_array('delivery_mode', $cols, true);
		$has_order_items = $this->db->table_exists('order_items');
		$items_sub = $has_order_items
			? '(SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id)'
			: '0';

		$start  = (int) $start;
		$length = (int) $length;
		return $this->db->query("
			SELECT o.id, o.order_no, o.created_at, o.name, o.email,
			       " . ($has_delivery ? 'o.delivery_mode' : "'none' AS delivery_mode") . ",
			       o.status, o.total,
			       " . $items_sub . " AS items_count
			FROM orders o
			WHERE $where
			ORDER BY o.created_at DESC
			LIMIT $start, $length
		")->result_array();
	}

	private function _sales_orders_compile_items_html(array $orders)
	{
		if (empty($orders)) return array();
		$order_ids = array_map(function ($o) { return (int) $o['id']; }, $orders);
		$ids_in = implode(',', $order_ids);

		// Fetch items
		$items = $this->db->query("
			SELECT id, order_id, course_name
			FROM order_items
			WHERE order_id IN ($ids_in)
			ORDER BY id ASC
		")->result_array();

		$item_ids = array();
		$items_by_order = array();
		foreach ($items as $it) {
			$item_ids[] = (int) $it['id'];
			$items_by_order[(int) $it['order_id']][] = $it;
		}

		// Fetch addons
		$addons_by_item = array();
		if (!empty($item_ids)) {
			$addons_in = implode(',', $item_ids);
			$addons = $this->db->query("
				SELECT order_item_id, label
				FROM order_addons
				WHERE order_item_id IN ($addons_in)
				ORDER BY id ASC
			")->result_array();
			foreach ($addons as $ad) {
				$addons_by_item[(int) $ad['order_item_id']][] = $this->_safe_utf8((string)$ad['label']);
			}
		}

		$compiled = array();
		foreach ($orders as $o) {
			$oid = (int) $o['id'];
			$lines = array();
			$plain_lines = array();
			if (isset($items_by_order[$oid])) {
				foreach ($items_by_order[$oid] as $it) {
					$c_name = $this->_safe_utf8((string)$it['course_name']);
					$ads = isset($addons_by_item[(int) $it['id']]) ? $addons_by_item[(int) $it['id']] : array();
					if (!empty($ads)) {
						$lines[] = '<strong>' . html_escape($c_name) . '</strong><br/><small class="text-muted" style="padding-left:8px; display:inline-block;">+ ' . implode('<br/>+ ', array_map('html_escape', $ads)) . '</small>';
						$plain_lines[] = $c_name . ' (' . implode(', ', $ads) . ')';
					} else {
						$lines[] = '<strong>' . html_escape($c_name) . '</strong>';
						$plain_lines[] = $c_name;
					}
				}
			}
			$compiled[$oid] = array(
				'html' => !empty($lines) ? implode('<br/>', $lines) : 'Ã¢â‚¬â€',
				'plain' => !empty($plain_lines) ? implode('; ', $plain_lines) : 'Ã¢â‚¬â€'
			);
		}
		return $compiled;
	}

	private function _admin_json_require_login()
	{
		header('Content-Type: application/json; charset=utf-8');
		$role = $this->session->userdata('role');
		if (empty($role) || (string) $role !== '1') {
			echo json_encode(array('ok' => false, 'error' => 'Unauthorized'));
			return false;
		}
		return true;
	}

	public function sales_orders_feed()
	{
		if (!$this->_admin_json_require_login()) {
			return;
		}
		$this->load->model('Admin_orders_model');
		$this->Admin_orders_model->sales_orders_feed();
	}

	public function sales_orders_table()
	{
		$this->load->model('Admin_orders_model');
		$this->Admin_orders_model->sales_orders_table();
	}

	public function sales_deliveries_table()
	{
		$this->load->model('Admin_orders_model');
		$this->Admin_orders_model->sales_deliveries_table();
	}

	public function sales_orders_export()
	{
		$this->load->model('Admin_orders_model');
		$this->Admin_orders_model->sales_orders_export();
	}

	// =====================================================================
	//  Blog admin AJAX
	// =====================================================================

	/**
	 * Shared blog list query for admin feed + legacy DataTables.
	 *
	 * @return array DB rows
	 */
	private function _blog_posts_fetch_raw($start, $length, &$total, &$filtered)
	{
		$total    = 0;
		$filtered = 0;
		$status = trim((string) $this->input->post('status'));
		$cat    = (int) $this->input->post('category_id');
		$q      = trim((string) $this->input->post('q'));

		$where = "1=1";
		if ($status !== '') {
			$where .= " AND p.status=" . $this->db->escape($status);
		}
		if ($cat > 0) {
			$where .= " AND p.blog_category_id = " . $cat;
		}
		if ($q !== '') {
			$qe = $this->db->escape_like_str($q);
			$where .= " AND (p.title LIKE '%{$qe}%' OR p.excerpt LIKE '%{$qe}%')";
		}

		$row_total = $this->db->query("SELECT COUNT(*) AS n FROM blog_posts")->row_array();
		$row_filt  = $this->db->query("SELECT COUNT(*) AS n FROM blog_posts p WHERE $where")->row_array();
		$total     = (int) ($row_total['n'] ?? 0);
		$filtered  = (int) ($row_filt['n']  ?? 0);

		$has_updated_at = false;
		$cols = $this->db->list_fields('blog_posts');
		if (is_array($cols) && in_array('updated_at', $cols, true)) {
			$has_updated_at = true;
		}
		$has_view_count = is_array($cols) && in_array('view_count', $cols, true);
		$vc_sql = $has_view_count ? 'p.view_count' : '0';

		$order_by = $has_updated_at
			? "ORDER BY COALESCE(p.published_at, p.updated_at, p.created_at) DESC"
			: "ORDER BY COALESCE(p.published_at, p.created_at) DESC";

		$has_categories_table = $this->db->table_exists('blog_categories');
		$select_cat = $has_categories_table ? ", c.name AS category_name" : "";
		$join_cat   = $has_categories_table ? "LEFT JOIN blog_categories c ON c.id = p.blog_category_id" : "";

		$start  = (int) $start;
		$length = (int) $length;
		return $this->db->query("
			SELECT p.id, p.title, p.slug, p.status, p.published_at, $vc_sql AS view_count, p.created_at $select_cat
			FROM blog_posts p
			$join_cat
			WHERE $where
			$order_by
			LIMIT $start, $length
		")->result_array();
	}

	public function blog_posts_feed()
	{
		if (!$this->_admin_json_require_login()) {
			return;
		}
		try {
			$this->load->helper(array('storefront_v2'));
			if (function_exists('storefront_v2_ensure_schema')) {
				storefront_v2_ensure_schema($this);
			}
			if (!$this->db->table_exists('blog_posts')) {
				echo json_encode(array(
					'ok' => true, 'page' => 1, 'per_page' => 25, 'total' => 0, 'filtered' => 0, 'page_count' => 1, 'rows' => array(),
				));
				return;
			}
			$page = (int) ($this->input->post('page') ?: $this->input->get('page'));
			$per  = (int) ($this->input->post('per_page') ?: $this->input->get('per_page'));
			if ($page < 1) {
				$page = 1;
			}
			if ($per < 1) {
				$per = 25;
			}
			if ($per > 100) {
				$per = 100;
			}
			$start = ($page - 1) * $per;
			$total = 0;
			$filtered = 0;
			$rows = $this->_blog_posts_fetch_raw($start, $per, $total, $filtered);
			$out = array();
			foreach ($rows as $r) {
				$title_safe = $this->_safe_utf8((string) ($r['title'] ?? ''));
				$slug_safe  = $this->_safe_utf8((string) ($r['slug']  ?? ''));
				$cat_safe   = $this->_safe_utf8((string) ($r['category_name'] ?? ''));
				$pub        = (string) ($r['published_at'] ?? '');
				$pub_disp   = $pub !== '' ? date('d M Y H:i', strtotime($pub))
					: (!empty($r['created_at']) ? date('d M Y H:i', strtotime((string) $r['created_at'])) . ' (created)' : 'Ã¢â‚¬â€');
				$out[] = array(
					'id'             => (int) $r['id'],
					'title'          => $title_safe,
					'slug'           => $slug_safe,
					'status'         => (string) ($r['status'] ?? 'draft'),
					'category_name'  => $cat_safe,
					'published_at'   => $pub,
					'published_label' => $pub_disp,
					'view_count'     => (int) ($r['view_count'] ?? 0),
				);
			}
			$page_count = $per > 0 ? (int) ceil(max(0, $filtered) / $per) : 1;
			if ($page_count < 1) {
				$page_count = 1;
			}
			echo json_encode(array(
				'ok'         => true,
				'page'       => $page,
				'per_page'   => $per,
				'total'      => $total,
				'filtered'   => $filtered,
				'page_count' => $page_count,
				'rows'       => $out,
			), JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
		} catch (Throwable $e) {
			log_message('error', 'blog_posts_feed failed: ' . $e->getMessage());
			echo json_encode(array('ok' => false, 'error' => $e->getMessage()));
		}
	}

	public function blog_posts_table()
	{
		// Make sure DataTables always receives valid JSON, even if anything
		// downstream throws or one of the imported rows contains a character
		// (emoji, smart quote, raw 4-byte UTF-8) that json_encode cannot
		// represent in our utf8 column. Returning empty/HTML used to make
		// the admin tab look empty even though `blog_posts` had rows.
		header('Content-Type: application/json; charset=utf-8');
		$draw = $this->_datatable_draw();

		try {
			$this->load->helper(array('storefront_v2'));
			// Heal schema in case the install pre-dates the importer (avoids
			// "Unknown column" errors when blog_posts was renamed/migrated).
			if (function_exists('storefront_v2_ensure_schema')) {
				storefront_v2_ensure_schema($this);
			}
			if (!$this->db->table_exists('blog_posts')) {
				echo json_encode(array('draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => array()));
				return;
			}

			$start  = max(0, (int) $this->input->post('start'));
			$length = max(1, min(100, (int) $this->input->post('length')));

			$total = 0;
			$filtered = 0;
			$rows = $this->_blog_posts_fetch_raw($start, $length, $total, $filtered);

			$data = array();
			foreach ($rows as $r) {
				$title_safe = $this->_safe_utf8((string) ($r['title'] ?? ''));
				$slug_safe  = $this->_safe_utf8((string) ($r['slug']  ?? ''));
				$cat_safe   = $this->_safe_utf8((string) ($r['category_name'] ?? ''));
				$pub        = (string) ($r['published_at'] ?? '');
				$pub_disp   = $pub !== '' ? date('d M Y H:i', strtotime($pub))
				                          : ($r['created_at'] ? date('d M Y H:i', strtotime((string) $r['created_at'])) . ' (created)' : 'Ã¢â‚¬â€');

				// Indexed rows (0..5) Ã¢â‚¬â€ matches DataTables columns { data: 0 } Ã¢â‚¬Â¦ and
				// avoids object-source quirks with serverSide + some DT builds.
				$data[] = array(
					'<a href="' . base_url('admin/blog-edit/' . (int) $r['id']) . '"><strong>' . html_escape($title_safe) . '</strong></a><br/><small class="text-muted">/' . html_escape($slug_safe) . '</small>',
					$cat_safe !== '' ? html_escape($cat_safe) : 'Ã¢â‚¬â€',
					((string) $r['status']) === 'published'
						? '<span class="badge badge-success">Published</span>'
						: '<span class="badge badge-secondary">Draft</span>',
					$pub_disp,
					(int) $r['view_count'],
					'<a class="btn btn-xs btn-outline-primary" href="' . base_url('admin/blog-edit/' . (int) $r['id']) . '">Edit</a> ' .
						'<a class="btn btn-xs btn-outline-danger blog-delete" data-id="' . (int) $r['id'] . '" href="javascript:void(0);">Delete</a>',
				);
			}

			$payload = array(
				'draw' => $draw, 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data,
			);
			$json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
			if ($json === false) {
				// Last-resort fallback Ã¢â‚¬â€ should never trigger because every
				// string was already passed through _safe_utf8(), but if it
				// does we degrade to a clear error rather than empty body.
				$json = json_encode(array(
					'draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0,
					'data' => array(), 'error' => 'json_encode failed: ' . json_last_error_msg(),
				));
			}
			echo $json;
		} catch (Throwable $e) {
			log_message('error', 'blog_posts_table failed: ' . $e->getMessage());
			echo json_encode(array(
				'draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0,
				'data' => array(), 'error' => $e->getMessage(),
			));
		}
	}

	/**
	 * Force a string into valid UTF-8 so json_encode never silently fails.
	 * WordPress imports often arrive with mixed encodings (Word smart quotes,
	 * raw Latin-1 bytes pasted into editors, emoji on a utf8 column that
	 * truncated mid-codepoint).
	 */
	private function _safe_utf8($s)
	{
		if ($s === '' || $s === null) return '';
		if (function_exists('mb_check_encoding') && mb_check_encoding($s, 'UTF-8')) return $s;
		if (function_exists('mb_convert_encoding')) {
			$conv = @mb_convert_encoding($s, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
			if ($conv !== false && $conv !== '') return $conv;
		}
		// Last-resort: drop any byte that isn't valid UTF-8.
		return @iconv('UTF-8', 'UTF-8//IGNORE', $s) ?: '';
	}

	public function blog_post_save()
	{
		// Always send JSON so the browser $.ajax(dataType:'json') never breaks.
		header('Content-Type: application/json; charset=utf-8');

		// Ã¢â€â‚¬Ã¢â€â‚¬ Auth guard Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
		$role = $this->session->userdata('role');
		if (empty($role) || (string)$role !== '1') {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized. Please log in as admin.'));
			return;
		}

		try {
			// Ã¢â€â‚¬Ã¢â€â‚¬ Load helpers & ensure schema Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
			$this->load->helper(array('storefront_v2', 'storefront'));
			if (function_exists('storefront_v2_ensure_schema')) {
				storefront_v2_ensure_schema($this);
			}

			// Ã¢â€â‚¬Ã¢â€â‚¬ Auto-create tables if they don't exist yet Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
			if (!$this->db->table_exists('blog_posts')) {
				$this->db->query("CREATE TABLE IF NOT EXISTS `blog_posts` (
					`id`               INT(11) NOT NULL AUTO_INCREMENT,
					`title`            VARCHAR(300) NOT NULL DEFAULT '',
					`slug`             VARCHAR(200) NOT NULL DEFAULT '',
					`excerpt`          TEXT NULL,
					`content_html`     MEDIUMTEXT NULL,
					`cover_image`      VARCHAR(400) NULL,
					`status`           VARCHAR(20) NOT NULL DEFAULT 'draft',
					`blog_category_id` INT(11) NULL,
					`published_at`     DATETIME NULL,
					`view_count`       INT(11) NOT NULL DEFAULT 0,
					`seo_title`        VARCHAR(200) NULL,
					`seo_description`  VARCHAR(400) NULL,
					`seo_keywords`     VARCHAR(300) NULL,
					`created_at`       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
					`updated_at`       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
					PRIMARY KEY (`id`),
					UNIQUE KEY `slug` (`slug`)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
			}
			if (!$this->db->table_exists('blog_tags')) {
				$this->db->query("CREATE TABLE IF NOT EXISTS `blog_tags` (
					`id`   INT(11) NOT NULL AUTO_INCREMENT,
					`name` VARCHAR(120) NOT NULL DEFAULT '',
					`slug` VARCHAR(120) NOT NULL DEFAULT '',
					PRIMARY KEY (`id`)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
			}
			if (!$this->db->table_exists('blog_post_tags')) {
				$this->db->query("CREATE TABLE IF NOT EXISTS `blog_post_tags` (
					`post_id` INT(11) NOT NULL,
					`tag_id`  INT(11) NOT NULL,
					PRIMARY KEY (`post_id`, `tag_id`)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
			}

			// Ã¢â€â‚¬Ã¢â€â‚¬ Read POST fields Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
			$id      = (int) $this->input->post('id');
			$title   = trim((string) $this->input->post('title'));
			$slug    = trim((string) $this->input->post('slug'));
			$excerpt = trim((string) $this->input->post('excerpt'));

			// Decode base64-encoded HTML (bypasses Hostinger WAF) or fall back
			if (!empty($_POST['content_html_b64'])) {
				$content = (string) base64_decode($_POST['content_html_b64'], true);
				if ($content === false || $content === '') {
					$content = isset($_POST['content_html']) ? (string) $_POST['content_html'] : '';
				}
			} else {
				$content = isset($_POST['content_html']) ? (string) $_POST['content_html'] : '';
			}

			$status = trim((string) $this->input->post('status')) ?: 'draft';
			$cat_id = (int) $this->input->post('blog_category_id');
			$pub_at = trim((string) $this->input->post('published_at'));
			$tags   = trim((string) $this->input->post('tags_csv'));
			$seo_t  = trim((string) $this->input->post('seo_title'));
			$seo_d  = trim((string) $this->input->post('seo_description'));
			$seo_k  = trim((string) $this->input->post('seo_keywords'));

			if ($title === '') {
				echo json_encode(array('status' => '0', 'msg' => 'Title is required.'));
				return;
			}

			// Ã¢â€â‚¬Ã¢â€â‚¬ Slug Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
			if ($slug === '') {
				$slug = function_exists('storefront_v2_make_slug')
					? storefront_v2_make_slug($title)
					: trim(strtolower(preg_replace('/[^a-z0-9]+/i', '-', $title)), '-');
			}
			if (function_exists('storefront_v2_unique_slug')) {
				$slug = storefront_v2_unique_slug($this, $slug, 'blog_posts', 'slug', $id);
			}

			// Ã¢â€â‚¬Ã¢â€â‚¬ Cover image upload Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
			$cover_existing = trim((string) $this->input->post('cover_image_existing'));
			$cover_image    = $cover_existing;
			if (!empty($_FILES['cover_image']['tmp_name'])) {
				$dir = FCPATH . 'uploads/blog/';
				if (!is_dir($dir)) @mkdir($dir, 0775, true);
				$ext   = strtolower(pathinfo((string) $_FILES['cover_image']['name'], PATHINFO_EXTENSION) ?: 'jpg');
				$fname = 'post_' . time() . '_' . substr(md5(uniqid('', true)), 0, 8) . '.' . $ext;
				if (@move_uploaded_file($_FILES['cover_image']['tmp_name'], $dir . $fname)) {
					$webp_helper = APPPATH . 'helpers/webp_upload_helper.php';
					if (is_file($webp_helper)) {
						require_once $webp_helper;
						if (function_exists('webp_convert_file')) {
							$conv = webp_convert_file($dir . $fname, 82, 1920);
							if ($conv !== '' && is_file($conv)) $fname = basename($conv);
						}
					}
					$cover_image = 'uploads/blog/' . $fname;
				}
			}

			// Ã¢â€â‚¬Ã¢â€â‚¬ Build row Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
			$status_clean = in_array($status, array('draft', 'published'), true) ? $status : 'draft';

			// Determine published_at:
			// - If admin provided a date, use it.
			// - If status=published and no date given, fetch MySQL's NOW() so
			//   timezone differences between PHP and the DB server can't cause
			//   the post to appear "in the future" and be hidden by the API filter.
			// - If status=draft, set to null (hidden from public API).
			if ($pub_at !== '') {
				$pub_ts = strtotime($pub_at);
				$pub_db = ($pub_ts !== false) ? date('Y-m-d H:i:s', $pub_ts) : null;
			} elseif ($status_clean === 'published') {
				// Get the DB server's current timestamp Ã¢â‚¬â€ immune to PHP timezone config
				$now_row = $this->db->query("SELECT NOW() AS now")->row_array();
				$pub_db  = $now_row['now'] ?? date('Y-m-d H:i:s');
			} else {
				$pub_db = null;
			}

			$row = array(
				'title'            => $title,
				'slug'             => $slug,
				'excerpt'          => $excerpt,
				'content_html'     => $content,
				'cover_image'      => $cover_image,
				'status'           => $status_clean,
				'blog_category_id' => $cat_id > 0 ? $cat_id : null,
				'published_at'     => $pub_db,
				'seo_title'        => $seo_t,
				'seo_description'  => $seo_d,
				'seo_keywords'     => $seo_k,
			);

			// Ã¢â€â‚¬Ã¢â€â‚¬ Persist Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
			if ($id > 0) {
				$this->db->where('id', $id)->update('blog_posts', $row);
				// affected_rows() == 0 is OK if data was identical Ã¢â‚¬â€ just check the row exists
				$exists = $this->db->query("SELECT id FROM blog_posts WHERE id=" . (int)$id)->row_array();
				if (empty($exists)) {
					echo json_encode(array('status' => '0', 'msg' => 'Post id=' . $id . ' not found. It may have been deleted.'));
					return;
				}
			} else {
				$this->db->insert('blog_posts', $row);
				$id = (int) $this->db->insert_id();
				if ($id <= 0) {
					$err = $this->db->error();
					echo json_encode(array('status' => '0', 'msg' => 'DB insert failed: ' . ($err['message'] ?? 'unknown')));
					return;
				}
			}

			// Ã¢â€â‚¬Ã¢â€â‚¬ Sync tags Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
			if ($id > 0 && $this->db->table_exists('blog_post_tags')) {
				$this->db->where('post_id', $id)->delete('blog_post_tags');
				if ($tags !== '') {
					$tag_names = array_filter(array_map('trim', explode(',', $tags)));
					foreach ($tag_names as $tag_name) {
						$tag_slug = function_exists('storefront_v2_make_slug')
							? storefront_v2_make_slug($tag_name)
							: trim(strtolower(preg_replace('/[^a-z0-9]+/i', '-', $tag_name)), '-');
						$tag_row = $this->db->query(
							"SELECT id FROM blog_tags WHERE slug=" . $this->db->escape($tag_slug)
						)->row_array();
						if (empty($tag_row)) {
							$this->db->insert('blog_tags', array('name' => $tag_name, 'slug' => $tag_slug));
							$tag_id = (int) $this->db->insert_id();
						} else {
							$tag_id = (int) $tag_row['id'];
						}
						if ($tag_id > 0) {
							$this->db->insert('blog_post_tags', array('post_id' => $id, 'tag_id' => $tag_id));
						}
					}
				}
			}

			// Ã¢â€â‚¬Ã¢â€â‚¬ (Optional) Rebuild queue marker Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
			if (function_exists('storefront_gs')) {
				$tok = storefront_gs($this, 'storefront_rebuild_token', '');
				if ($tok !== '') {
					$payload  = json_encode(array('requested_at' => date('c'), 'reason' => 'blog_post_save', 'status' => 'queued'));
					$existing = $this->db_model->select_data('id', 'general_settings', array('key_text' => 'storefront_rebuild_queue'), 1);
					if (!empty($existing)) {
						$this->db->where('key_text', 'storefront_rebuild_queue')->update('general_settings', array('velue_text' => $payload));
					} else {
						$this->db->insert('general_settings', array('key_text' => 'storefront_rebuild_queue', 'velue_text' => $payload));
					}
				}
			}

			echo json_encode(array('status' => '1', 'id' => $id, 'slug' => $slug));

		} catch (Throwable $e) {
			echo json_encode(array('status' => '0', 'msg' => 'Server error: ' . $e->getMessage()));
		}
	}

	public function blog_post_delete()
	{
		$this->load->helper(array('storefront'));
		$id = (int) $this->input->post('id');
		if ($id <= 0) { echo json_encode(array('status' => '0', 'msg' => 'Invalid id')); return; }
		$this->db->where('post_id', $id)->delete('blog_post_tags');
		$this->db->where('id', $id)->delete('blog_posts');
		
		$tok = storefront_gs($this, 'storefront_rebuild_token', '');
		if ($tok !== '') {
			$payload = array(
				'requested_at' => date('c'),
				'reason'       => 'blog_post_delete',
				'status'       => 'queued',
			);
			$existing = $this->db_model->select_data('id', 'general_settings', array('key_text' => 'storefront_rebuild_queue'), 1);
			if (!empty($existing)) {
				$this->db->where('key_text', 'storefront_rebuild_queue')->update('general_settings', array('velue_text' => json_encode($payload)));
			} else {
				$this->db->insert('general_settings', array('key_text' => 'storefront_rebuild_queue', 'velue_text' => json_encode($payload)));
			}
		}

		echo json_encode(array('status' => '1'));
	}

	public function blog_category_save()
	{
		$this->load->helper(array('storefront_v2'));
		storefront_v2_ensure_schema($this);

		$id     = (int) $this->input->post('id');
		$name   = trim((string) $this->input->post('name'));
		$slug   = trim((string) $this->input->post('slug'));
		$desc   = trim((string) $this->input->post('description'));
		$status = (int) $this->input->post('status');

		if ($name === '') { echo json_encode(array('status' => '0', 'msg' => 'Name required')); return; }
		if ($slug === '') $slug = storefront_v2_make_slug($name);
		$slug = storefront_v2_unique_slug($this, $slug, 'blog_categories', 'slug', $id);

		$row = array('name' => $name, 'slug' => $slug, 'description' => $desc, 'status' => $status === 0 ? 0 : 1);
		if ($id > 0) $this->db->where('id', $id)->update('blog_categories', $row);
		else         $this->db->insert('blog_categories', $row);
		echo json_encode(array('status' => '1'));
	}

	public function blog_category_delete()
	{
		$id = (int) $this->input->post('id');
		if ($id <= 0) { echo json_encode(array('status' => '0', 'msg' => 'Invalid id')); return; }
		// Detach posts (set NULL) then delete
		$this->db->query("UPDATE blog_posts SET blog_category_id = NULL WHERE blog_category_id = " . $id);
		$this->db->where('id', $id)->delete('blog_categories');
		echo json_encode(array('status' => '1'));
	}

	public function blog_tag_save()
	{
		$this->load->helper(array('storefront_v2'));
		storefront_v2_ensure_schema($this);
		$id   = (int) $this->input->post('id');
		$name = trim((string) $this->input->post('name'));
		$slug = trim((string) $this->input->post('slug'));
		if ($name === '') { echo json_encode(array('status' => '0', 'msg' => 'Name required')); return; }
		if ($slug === '') $slug = storefront_v2_make_slug($name);
		$slug = storefront_v2_unique_slug($this, $slug, 'blog_tags', 'slug', $id);

		$row = array('name' => $name, 'slug' => $slug);
		if ($id > 0) $this->db->where('id', $id)->update('blog_tags', $row);
		else         $this->db->insert('blog_tags', $row);
		echo json_encode(array('status' => '1'));
	}

	public function blog_tag_delete()
	{
		$id = (int) $this->input->post('id');
		if ($id <= 0) { echo json_encode(array('status' => '0', 'msg' => 'Invalid id')); return; }
		$this->db->where('tag_id', $id)->delete('blog_post_tags');
		$this->db->where('id', $id)->delete('blog_tags');
		echo json_encode(array('status' => '1'));
	}

	// =====================================================================
	//  Website Builder save endpoint (white-label theme manager)
	// =====================================================================

	/**
	 * Authorisation gate for every Website Builder AJAX endpoint.
	 *
	 * The earlier guard checked `admin_id`, but on this codebase that key is
	 * the *parent_id* (only set for sub-users like teachers) Ã¢â‚¬â€ top-level
	 * super-admins have it empty/0, so the gate falsely returned
	 * "Unauthorized" to the very person who is allowed in.
	 *
	 * The session keys the rest of the LMS uses are:
	 *   - `uid`         Ã¢â€ â€™ the logged-in users.id (always set after admin login)
	 *   - `role`        Ã¢â€ â€™ 1 = admin/sub-admin, 3 = teacher, 'student' = student
	 *   - `super_admin` Ã¢â€ â€™ 1 for the top-level account, 0 for institution admins
	 *
	 * Anyone with role==1 (super-admin OR institution admin) can manage their
	 * own white-label storefront Ã¢â‚¬â€ that matches who can already open the
	 * Website Builder page in the first place.
	 */
	private function _wb_is_admin()
	{
		$uid  = $this->session->userdata('uid');
		$role = $this->session->userdata('role');
		return !empty($uid) && (int) $role === 1;
	}

	public function website_builder_save()
	{
		$this->load->helper(array('website_builder', 'storefront'));

		if (!$this->_wb_is_admin()) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized')); return;
		}

		$schema = wb_field_groups();
		$saved  = 0;

		/* Enabling paid commerce is owner-controlled. The master password is
		 * verified only on the server and is never persisted in settings. An
		 * environment hash can override the built-in deployment hash. */
		$requested_mode = strtolower(trim((string) $this->input->post('storefront_mode')));
		if ($requested_mode === 'commerce' && wb_storefront_mode() !== 'commerce') {
			$unlock_hash = trim((string) getenv('WEBSITE_COMMERCE_UNLOCK_HASH'));
			if ($unlock_hash === '') {
				$unlock_hash = '$2y$10$QouCpPl.Wq6IEjW4v3u.9.EINOORCqaSDkL1rMyF6IWF2GeWE2jbG';
			}
			$unlock_password = (string) $this->input->post('commerce_unlock_password');
			if ($unlock_password === '' || !password_verify($unlock_password, $unlock_hash)) {
				echo json_encode(array('status' => '0', 'msg' => 'The ecommerce unlock password is incorrect.'));
				return;
			}
		}

		// 1) Persist scalar fields submitted via form-data
		foreach ($schema as $key => $meta) {
			if ($meta['type'] === 'image') continue; // handled separately
			$posted = $this->input->post($key);
			if ($posted === null) continue;

			$val = is_array($posted) ? json_encode($posted, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (string) $posted;

			if ($meta['type'] === 'json') {
				// Validate JSON before saving so we don't break the SPA build.
				$decoded = json_decode($val, true);
				if ($val !== '' && $decoded === null && json_last_error() !== JSON_ERROR_NONE) {
					echo json_encode(array('status' => '0', 'msg' => "Invalid JSON for {$meta['label']}: " . json_last_error_msg()));
					return;
				}
			}
			if ($meta['type'] === 'faqs') {
				/* The admin FAQ editor posts a JSON array of {question, answer}
				 * pairs through a hidden field. Decode, drop empty rows, hard-cap
				 * length so a runaway paste can't bloat general_settings, then
				 * re-encode canonically so the API consumer always sees a clean
				 * shape. Keep the human-typed text Ã¢â‚¬â€ the storefront safely renders
				 * it as plain text, never as HTML. */
				$decoded = $val !== '' ? json_decode($val, true) : array();
				if (!is_array($decoded)) {
					echo json_encode(array('status' => '0', 'msg' => "Invalid FAQ payload for {$meta['label']}."));
					return;
				}
				$clean = array();
				foreach ($decoded as $row) {
					if (!is_array($row)) continue;
					$q = isset($row['question']) ? trim((string) $row['question']) : '';
					$a = isset($row['answer'])   ? trim((string) $row['answer'])   : '';
					if ($q === '' || $a === '') continue;
					if (strlen($q) > 240)  $q = substr($q, 0, 240);
					if (strlen($a) > 4000) $a = substr($a, 0, 4000);
					$clean[] = array('question' => $q, 'answer' => $a);
					if (count($clean) >= 30) break;
				}
				$val = json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			}
			if ($meta['type'] === 'team') {
				$decoded = $val !== '' ? json_decode($val, true) : array();
				if (!is_array($decoded)) {
					echo json_encode(array('status' => '0', 'msg' => "Invalid team payload for {$meta['label']}."));
					return;
				}
				$clean_team = array();
				foreach (array_values($decoded) as $idx => $member) {
					if (!is_array($member)) continue;
					$m_name = isset($member['name']) ? trim((string) $member['name']) : '';
					$m_role = isset($member['role']) ? trim((string) $member['role']) : '';
					if ($m_name === '' && $m_role === '') continue;
					$m_img = isset($member['image_url']) ? trim((string) $member['image_url']) : '';
					$photo_field = !empty($member['photo_field']) ? preg_replace('/[^a-zA-Z0-9_]/', '', (string) $member['photo_field']) : ('team_photo_' . $idx);
					if (!empty($_FILES[$photo_field]['tmp_name']) && !empty($_FILES[$photo_field]['name'])) {
						$rel = wb_upload_image($photo_field, 'team_' . $idx);
						if ($rel !== '') {
							$m_img = wb_image_abs_url($rel);
						}
					}
					$clean_team[] = array(
						'name'      => substr($m_name, 0, 120),
						'role'      => substr($m_role, 0, 120),
						'bio'       => isset($member['bio']) ? substr(trim((string) $member['bio']), 0, 800) : '',
						'image_url' => $m_img,
						'linkedin'  => isset($member['linkedin']) ? trim((string) $member['linkedin']) : '',
						'instagram' => isset($member['instagram']) ? trim((string) $member['instagram']) : '',
						'youtube'   => isset($member['youtube']) ? trim((string) $member['youtube']) : '',
					);
					if (count($clean_team) >= 30) break;
				}
				$val = json_encode($clean_team, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			}
			if ($meta['type'] === 'switch') {
				$val = (string) ((int) ((bool) $val));
			}
			if ($meta['type'] === 'color') {
				// Allow #rgb / #rrggbb / #rrggbbaa
				if ($val !== '' && !preg_match('/^#[0-9A-Fa-f]{3,8}$/', $val)) {
					echo json_encode(array('status' => '0', 'msg' => "Invalid color in {$meta['label']}: {$val}"));
					return;
				}
			}
			wb_set($key, $val);
			$saved++;
		}

		/* Website type is the single source of truth. Keep the low-level feature
		 * flags in a valid preset so an old checkbox can never contradict the
		 * selected client site type. This does not delete courses or orders. */
		$posted_mode = $this->input->post('storefront_mode');
		if ($posted_mode !== null) {
			$mode = strtolower(trim((string) $posted_mode));
			if (!in_array($mode, array('standard', 'commerce'), true)) {
				echo json_encode(array('status' => '0', 'msg' => 'Please choose a valid website type.'));
				return;
			}
			$commerce = $mode === 'commerce' ? '1' : '0';
			foreach (array(
				'storefront_catalog_enabled',
				'storefront_checkout_enabled',
				'storefront_product_feed_enabled',
				'storefront_filter_search_enabled',
				'storefront_filter_category_enabled',
				'storefront_filter_subcategory_enabled',
				'storefront_filter_price_enabled',
				'storefront_filter_sort_enabled',
			) as $capability_key) {
				wb_set($capability_key, $commerce);
			}
			wb_set('storefront_standard_enquiry_enabled', $mode === 'standard' ? '1' : '0');
			wb_set('storefront_standard_login_enabled', '1');
		}

		// 2) Handle image uploads Ã¢â‚¬â€ keep existing path if no new file was sent
		foreach ($schema as $key => $meta) {
			if ($meta['type'] !== 'image') continue;
			if (!empty($_FILES[$key]['tmp_name']) && !empty($_FILES[$key]['name'])) {
				$previous_image = (string) wb_get_stored($key);
				$rel = wb_upload_image($key, $key);
				if ($rel !== '') {
					wb_set($key, $rel);
					if ($previous_image !== '' && $previous_image !== $rel
						&& strpos(str_replace('\\', '/', $previous_image), 'uploads/website_builder/') === 0) {
						$previous_file = FCPATH . str_replace('\\', '/', $previous_image);
						$uploads_root = realpath(FCPATH . 'uploads/website_builder');
						$previous_real = is_file($previous_file) ? realpath($previous_file) : false;
						if ($uploads_root && $previous_real && strpos($previous_real, $uploads_root . DIRECTORY_SEPARATOR) === 0) {
							@unlink($previous_real);
						}
					}
					$saved++;
				}
			}
		}

		// 2b) Keep legacy site_details + welcome_email_brand_name synced from Website Builder
		// so emails (subject, sender name, "Team" sign-off), login tab title, and storefront
		// all stay controlled from one place (Website Builder -> Brand & Setup).
		$wb_brand_name = trim((string) wb_get('brand_name', ''));
		$wb_tagline    = trim((string) wb_get('brand_tagline', ''));
		$sd_sync = array();
		if ($wb_brand_name !== '') {
			$sd_sync['site_title'] = $wb_brand_name;
			$this->upsert_general_setting('welcome_email_brand_name', $wb_brand_name, 'Welcome email brand display name');
		}
		if ($wb_tagline !== '') {
			$sd_sync['site_description'] = $wb_tagline;
		}
		if (!empty($sd_sync) && $this->db->table_exists('site_details')) {
			$this->db->where('id', 1)->update('site_details', $sd_sync);
		}

		// 3) Optional: queue an SPA rebuild if requested
		$queued = false;
		if ($this->input->post('rebuild_after_save') === '1') {
			$tok = storefront_gs($this, 'storefront_rebuild_token', '');
			if ($tok !== '') {
				$payload = array(
					'requested_at' => date('c'),
					'reason'       => 'website_builder_save',
					'status'       => 'queued',
				);
				$existing = $this->db_model->select_data('id', 'general_settings', array('key_text' => 'storefront_rebuild_queue'), 1);
				if (!empty($existing)) {
					$this->db->where('key_text', 'storefront_rebuild_queue')->update('general_settings', array('velue_text' => json_encode($payload)));
				} else {
					$this->db->insert('general_settings', array('key_text' => 'storefront_rebuild_queue', 'velue_text' => json_encode($payload)));
				}
				$queued = true;
			}
		}

		echo json_encode(array(
			'status' => '1',
			'msg'    => "Saved {$saved} fields" . ($queued ? ' Ã‚Â· rebuild queued.' : '.'),
			'rebuild_queued' => $queued,
		));
	}

	/**
	 * Admin Ã¢â€ â€™ Super Profile Ã¢â‚¬â€ save hero, toggles and link rows (same keys as Website Builder).
	 */
	public function super_profile_save()
	{
		@header('Content-Type: application/json; charset=utf-8');
		$this->load->helper('website_builder');

		if (!$this->_wb_is_admin()) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized'));
			return;
		}

		$clip = function ($s, $max) {
			$s = (string) $s;
			if (strlen($s) <= $max) {
				return $s;
			}
			return substr($s, 0, $max);
		};

		$en = $this->input->post('super_profile_enabled');
		wb_set('super_profile_enabled', ($en === '1' || $en === 1) ? '1' : '0');
		$nav = $this->input->post('super_profile_show_in_nav');
		wb_set('super_profile_show_in_nav', ($nav === '1' || $nav === 1) ? '1' : '0');

		wb_set('super_profile_nav_label', $clip($this->input->post('super_profile_nav_label'), 120));
		wb_set('super_profile_page_title', $clip($this->input->post('super_profile_page_title'), 200));
		wb_set('super_profile_hero_title', $clip($this->input->post('super_profile_hero_title'), 240));
		wb_set('super_profile_hero_subtitle', $clip($this->input->post('super_profile_hero_subtitle'), 2000));
		wb_set('super_profile_footer_note', $clip($this->input->post('super_profile_footer_note'), 600));

		$lay = strtolower(trim((string) $this->input->post('super_profile_layout')));
		wb_set('super_profile_layout', in_array($lay, array('hub', 'promo'), true) ? $lay : 'hub');
		wb_set('super_profile_handle', $clip($this->input->post('super_profile_handle'), 120));
		wb_set('super_profile_bio_line', $clip($this->input->post('super_profile_bio_line'), 280));
		wb_set('super_profile_footer_badge', $clip($this->input->post('super_profile_footer_badge'), 120));

		$th = strtolower(trim((string) $this->input->post('super_profile_theme_default')));
		wb_set('super_profile_theme_default', in_array($th, array('dark', 'light'), true) ? $th : 'dark');
		$al = $this->input->post('super_profile_allow_light_mode');
		wb_set('super_profile_allow_light_mode', ($al === '1' || $al === 1) ? '1' : '0');

		$mraw = (string) $this->input->post('super_profile_metrics_json');
		$mdec = array();
		if ($mraw !== '') {
			$mdec = json_decode($mraw, true);
			if ($mdec === null && json_last_error() !== JSON_ERROR_NONE) {
				echo json_encode(array('status' => '0', 'msg' => 'Invalid metrics JSON: ' . json_last_error_msg()));
				return;
			}
		}
		if (!is_array($mdec)) {
			$mdec = array();
		}
		$mclean = wb_super_profile_sanitize_metrics($mdec);
		wb_set('super_profile_metrics_json', json_encode($mclean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

		$fraw = (string) $this->input->post('super_profile_feature_json');
		$fdec = array();
		if ($fraw !== '') {
			$fdec = json_decode($fraw, true);
			if ($fdec === null && json_last_error() !== JSON_ERROR_NONE) {
				echo json_encode(array('status' => '0', 'msg' => 'Invalid featured stat JSON: ' . json_last_error_msg()));
				return;
			}
		}
		if (!is_array($fdec)) {
			$fdec = array();
		}
		$fclean = wb_super_profile_sanitize_feature($fdec);
		wb_set('super_profile_feature_json', empty($fclean) ? '{}' : json_encode($fclean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

		$raw = (string) $this->input->post('super_profile_links_json');
		$decoded = array();
		if ($raw !== '') {
			$decoded = json_decode($raw, true);
			if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
				echo json_encode(array('status' => '0', 'msg' => 'Invalid links JSON: ' . json_last_error_msg()));
				return;
			}
		}
		if (!is_array($decoded)) {
			$decoded = array();
		}
		$clean = wb_super_profile_sanitize_links($decoded);
		wb_set('super_profile_links_json', json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

		$rel = wb_upload_image('super_profile_hero_image', 'sp_hero');
		if ($rel !== '') {
			wb_set('super_profile_hero_image', $rel);
		}

		echo json_encode(array('status' => '1', 'msg' => 'Super Profile saved.', 'links_count' => count($clean)));
	}

	/**
	 * One-click import of the bundled WordPress scrape (categories, tags,
	 * 43 posts and their cover images) into the new blog tables.
	 *
	 * Reads from `application/seed/scrape/` (or any path the user pastes).
	 * Always idempotent Ã¢â‚¬â€ running twice updates rows by slug rather than
	 * duplicating them.
	 */
	public function website_builder_import_blogs()
	{
		// Force a JSON content type *before* anything that might warn/echo so
		// the browser parses the body as JSON even if PHP slips a notice in.
		@header('Content-Type: application/json; charset=utf-8');

		if (!$this->_wb_is_admin()) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized')); return;
		}
		set_time_limit(0);
		@ini_set('memory_limit', '512M');

		// Last-resort safety net: if PHP fatal-errors anywhere below (parse
		// error, OOM, time-limit) we still want to send a JSON envelope so
		// the admin sees a useful message instead of "Unexpected end of JSON
		// input". This shutdown function is harmless on a healthy run.
		register_shutdown_function(function () {
			$err = error_get_last();
			if (!$err) return;
			$fatal_types = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR;
			if (!($err['type'] & $fatal_types)) return;
			while (ob_get_level() > 0) { @ob_end_clean(); }
			@header('Content-Type: application/json; charset=utf-8');
			echo json_encode(array(
				'status' => '0',
				'msg'    => 'Importer crashed: ' . $err['message'] . ' (' . basename((string) $err['file']) . ':' . (int) $err['line'] . ')',
			));
		});

		$path = trim((string) $this->input->post('path'));
		if ($path === '' || !is_dir($path)) {
			$candidates = array(
				APPPATH . 'seed/scrape',
				FCPATH  . 'application/seed/scrape',
				FCPATH  . '../scrape',
				FCPATH  . '../nexedu public site/scrape',
				'D:/nexedu public site/scrape',
			);
			$path = '';
			foreach ($candidates as $c) { if (is_dir($c)) { $path = $c; break; } }
		}
		if ($path === '' || !is_dir($path)) {
			echo json_encode(array('status' => '0', 'msg' => 'Scrape folder not found. Pass an absolute path or upload it to application/seed/scrape/'));
			return;
		}

		// Cli_migrate::__construct() refuses non-CLI invocations unless this
		// flag is set Ã¢â‚¬â€ defining it here proves the call came from this
		// admin-gated AJAX endpoint, not a random web hit.
		if (!defined('CLI_MIGRATE_INTERNAL')) define('CLI_MIGRATE_INTERNAL', true);
		require_once APPPATH . 'controllers/Cli_migrate.php';

		// Capture the importer log so we can stream it back to the browser.
		$buf_handle = fopen('php://memory', 'r+');
		ob_start(function ($s) use ($buf_handle) { fwrite($buf_handle, (string) $s); return ''; });

		try {
			$mig = new Cli_migrate();
			$mig->scrape_import($path);
		} catch (Throwable $e) {
			while (ob_get_level() > 0) { @ob_end_clean(); }
			echo json_encode(array('status' => '0', 'msg' => 'Importer error: ' . $e->getMessage()));
			return;
		} catch (Exception $e) {
			while (ob_get_level() > 0) { @ob_end_clean(); }
			echo json_encode(array('status' => '0', 'msg' => 'Importer error: ' . $e->getMessage()));
			return;
		}
		while (ob_get_level() > 0) { @ob_end_clean(); }

		rewind($buf_handle);
		$log = stream_get_contents($buf_handle);
		fclose($buf_handle);

		$counts = array(
			'categories' => (int) $this->db->count_all_results('blog_categories'),
			'tags'       => (int) $this->db->count_all_results('blog_tags'),
			'posts'      => (int) $this->db->count_all_results('blog_posts'),
		);

		// Persist a visible "last imported" stamp so the admin knows it was
		// already run and can compare counts after subsequent imports.
		$this->load->helper('website_builder');
		wb_set('last_blog_import_at',     date('Y-m-d H:i:s'));
		wb_set('last_blog_import_counts', json_encode($counts));

		echo json_encode(array(
			'status' => '1',
			'msg'    => "Blog import finished. Categories: {$counts['categories']}, Tags: {$counts['tags']}, Posts: {$counts['posts']}.",
			'counts' => $counts,
			'log'    => preg_replace('/<br\s*\/?>\s*/i', "\n", strip_tags((string) $log)),
			'path'   => $path,
			'last_import_at' => date('Y-m-d H:i:s'),
		));
	}

	/**
	 * One-click seed of the Website Builder fields with the captured Nex EDU
	 * brand defaults (colors, fonts, hero copy, footer, contact). Existing
	 * non-empty values are preserved.
	 */
	public function website_builder_seed_defaults()
	{
		if (!$this->_wb_is_admin()) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized')); return;
		}
		require_once APPPATH . 'controllers/Cli_migrate.php';

		$buf = fopen('php://memory', 'r+');
		ob_start(function ($s) use ($buf) { fwrite($buf, $s); return ''; });
		try {
			$mig = new Cli_migrate();
			$mig->seed_wb();
		} catch (Throwable $e) {
			ob_end_clean();
			echo json_encode(array('status' => '0', 'msg' => 'Seeder error: ' . $e->getMessage()));
			return;
		}
		ob_end_clean();
		rewind($buf);
		$log = stream_get_contents($buf);
		fclose($buf);

		echo json_encode(array(
			'status' => '1',
			'msg'    => 'Website Builder defaults seeded Ã¢â‚¬â€ refresh the page to see them.',
			'log'    => preg_replace('/<br\s*\/?>\s*/i', "\n", strip_tags($log)),
		));
	}

	// =====================================================================
	//  Free Library Ã¢â‚¬â€ AJAX CRUD for courses / sections / resources
	// =====================================================================

	private function _library_guard()
	{
		// Session uses `admin_id` = users.parent_id (not Ã¢â‚¬Å“is adminÃ¢â‚¬Â). Primary institute admins often have parent_id 0,
		// so testing truthy admin_id wrongly blocks them. Require a logged-in staff uid instead.
		$uid = (int) $this->session->userdata('uid');
		if ($uid <= 0) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized'));
			return false;
		}
		$roleRaw = $this->session->userdata('role');
		if ($roleRaw === 'student' || $roleRaw === 'Student') {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized'));
			return false;
		}
		$allowed = false;
		if ((int) $this->session->userdata('super_admin') === 1) {
			$allowed = true;
		} elseif ((int) $this->session->userdata('role') === 1) {
			$allowed = true;
		} else {
			$uid = (int) $this->session->userdata('uid');
			if ($uid > 0) {
				$last = $this->db_model->select_data('access', 'users', array('id' => $uid), 1, array('id', 'desc'));
				if (!empty($last[0]['access'])) {
					$acc = json_decode($last[0]['access']);
					if (is_object($acc) && isset($acc->library_manager)) {
						$lm = $acc->library_manager;
						if ($lm === '1' || $lm === 1 || $lm === true) {
							$allowed = true;
						}
					}
				}
			}
		}
		if (!$allowed) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized'));
			return false;
		}
		$this->load->helper('library');
		library_ensure_schema($this);
		return true;
	}

	/* ----- Courses ----- */

	private function _queue_storefront_rebuild($reason)
	{
		$this->load->helper(array('storefront'));
		$tok = storefront_gs($this, 'storefront_rebuild_token', '');
		if ($tok !== '') {
			$payload = array(
				'requested_at' => date('c'),
				'reason'       => $reason,
				'status'       => 'queued',
			);
			$existing = $this->db_model->select_data('id', 'general_settings', array('key_text' => 'storefront_rebuild_queue'), 1);
			if (!empty($existing)) {
				$this->db->where('key_text', 'storefront_rebuild_queue')->update('general_settings', array('velue_text' => json_encode($payload)));
			} else {
				$this->db->insert('general_settings', array('key_text' => 'storefront_rebuild_queue', 'velue_text' => json_encode($payload)));
			}
		}
	}

	public function library_course_save()
	{
		if (!$this->_library_guard()) return;

		$id        = (int) $this->input->post('id');
		$name      = trim((string) $this->input->post('name'));
		if ($name === '') { echo json_encode(array('status' => '0', 'msg' => 'Course name required')); return; }

		$slug_raw  = trim((string) $this->input->post('slug'));
		$slug_base = $slug_raw !== '' ? $slug_raw : $name;
		$slug      = library_unique_slug($this, $slug_base, 'library_courses', $id);

		$row = array(
			'name'               => $name,
			'slug'               => $slug,
			'description'        => trim((string) $this->input->post('description')),
			'icon'               => trim((string) $this->input->post('icon')) ?: 'fa-graduation-cap',
			'accent_color'       => trim((string) $this->input->post('accent_color')) ?: '#facc15',
			'meta_title'         => trim((string) $this->input->post('meta_title')),
			'meta_description'   => trim((string) $this->input->post('meta_description')),
			'dashboard_title'    => trim((string) $this->input->post('dashboard_title')),
			'dashboard_subtitle' => trim((string) $this->input->post('dashboard_subtitle')),
			'footer_note'        => trim((string) $this->input->post('footer_note')),
			'sort_order'         => (int) $this->input->post('sort_order'),
			'status'             => $this->input->post('status') === '1' ? 1 : 0,
			'updated_at'         => date('Y-m-d H:i:s'),
		);

		// Optional cover image upload
		if (!empty($_FILES['cover_image']['tmp_name']) && is_uploaded_file($_FILES['cover_image']['tmp_name'])) {
			$dest = FCPATH . 'uploads/library/';
			if (!is_dir($dest)) @mkdir($dest, 0775, true);
			$ext = strtolower(pathinfo((string) $_FILES['cover_image']['name'], PATHINFO_EXTENSION));
			if (in_array($ext, array('png','jpg','jpeg','webp','svg','gif','avif'), true)) {
				$name_file = 'lib_' . time() . '_' . substr(md5(uniqid('', true)), 0, 6) . '.' . $ext;
				if (@move_uploaded_file($_FILES['cover_image']['tmp_name'], $dest . $name_file)) {
					$webp_helper = APPPATH . 'helpers/webp_upload_helper.php';
					if (is_file($webp_helper)) {
						require_once $webp_helper;
						if (function_exists('webp_convert_file')) {
							$conv = webp_convert_file($dest . $name_file, 82, 1920);
							if ($conv !== '' && is_file($conv)) $name_file = basename($conv);
						}
					}
					$row['cover_image'] = 'uploads/library/' . $name_file;
				}
			}
		}

		if ($id > 0) {
			$this->db->where('id', $id)->update('library_courses', $row);
			$this->_queue_storefront_rebuild('library_course_save');
			echo json_encode(array('status' => '1', 'id' => $id, 'slug' => $slug, 'msg' => 'Course updated.'));
		} else {
			$row['created_at'] = date('Y-m-d H:i:s');
			$this->db->insert('library_courses', $row);
			$new_id = (int) $this->db->insert_id();
			$this->_queue_storefront_rebuild('library_course_save');
			echo json_encode(array('status' => '1', 'id' => $new_id, 'slug' => $slug, 'msg' => 'Course created.'));
		}
	}

	public function library_course_delete()
	{
		if (!$this->_library_guard()) return;
		$id = (int) $this->input->post('id');
		if ($id <= 0) { echo json_encode(array('status' => '0', 'msg' => 'Invalid id')); return; }
		// Cascade delete sections + resources
		$sec_ids = $this->db->query("SELECT id FROM library_sections WHERE course_id=" . $id)->result_array();
		foreach ($sec_ids as $s) {
			$this->db->where('section_id', (int) $s['id'])->delete('library_resources');
		}
		$this->db->where('course_id', $id)->delete('library_sections');
		$this->db->where('id', $id)->delete('library_courses');
		$this->_queue_storefront_rebuild('library_course_delete');
		echo json_encode(array('status' => '1', 'msg' => 'Course deleted.'));
	}

	public function library_course_toggle()
	{
		if (!$this->_library_guard()) return;
		$id = (int) $this->input->post('id');
		$status = $this->input->post('status') === '1' ? 1 : 0;
		if ($id <= 0) { echo json_encode(array('status' => '0', 'msg' => 'Invalid id')); return; }
		$this->db->where('id', $id)->update('library_courses', array('status' => $status, 'updated_at' => date('Y-m-d H:i:s')));
		$this->_queue_storefront_rebuild('library_course_toggle');
		echo json_encode(array('status' => '1', 'new_status' => $status));
	}

	/* ----- Sections ----- */

	public function library_section_save()
	{
		if (!$this->_library_guard()) return;
		$id        = (int) $this->input->post('id');
		$course_id = (int) $this->input->post('course_id');
		$label     = trim((string) $this->input->post('label'));
		if ($course_id <= 0 || $label === '') {
			echo json_encode(array('status' => '0', 'msg' => 'Course id and label are required'));
			return;
		}

		$slug_raw = trim((string) $this->input->post('slug'));
		$base     = $slug_raw !== '' ? $slug_raw : $label;
		$slug     = library_unique_slug($this, $base, 'library_sections', $id, "course_id = " . $course_id);

		$row = array(
			'course_id'   => $course_id,
			'label'       => $label,
			'short_label' => trim((string) $this->input->post('short_label')),
			'slug'        => $slug,
			'description' => trim((string) $this->input->post('description')),
			'sort_order'  => (int) $this->input->post('sort_order'),
			'status'      => $this->input->post('status') === '0' ? 0 : 1,
		);

		if ($id > 0) {
			$this->db->where('id', $id)->update('library_sections', $row);
			$this->_queue_storefront_rebuild('library_section_save');
			echo json_encode(array('status' => '1', 'id' => $id, 'msg' => 'Section updated.'));
		} else {
			$row['created_at'] = date('Y-m-d H:i:s');
			$this->db->insert('library_sections', $row);
			$this->_queue_storefront_rebuild('library_section_save');
			echo json_encode(array('status' => '1', 'id' => (int) $this->db->insert_id(), 'msg' => 'Section created.'));
		}
	}

	public function library_section_delete()
	{
		if (!$this->_library_guard()) return;
		$id = (int) $this->input->post('id');
		if ($id <= 0) { echo json_encode(array('status' => '0', 'msg' => 'Invalid id')); return; }
		$this->db->where('section_id', $id)->delete('library_resources');
		$this->db->where('id', $id)->delete('library_sections');
		$this->_queue_storefront_rebuild('library_section_delete');
		echo json_encode(array('status' => '1', 'msg' => 'Section deleted.'));
	}

	/* ----- Resources ----- */

	public function library_resource_save()
	{
		if (!$this->_library_guard()) return;
		$id         = (int) $this->input->post('id');
		$section_id = (int) $this->input->post('section_id');
		$title      = trim((string) $this->input->post('title'));
		$url        = trim((string) $this->input->post('url'));
		if ($section_id <= 0 || $title === '' || $url === '') {
			echo json_encode(array('status' => '0', 'msg' => 'Section, title and URL are required'));
			return;
		}
		if (!preg_match('~^https?://~i', $url) && strpos($url, '/') !== 0) {
			echo json_encode(array('status' => '0', 'msg' => 'URL must start with http(s):// or /')); return;
		}
		$row = array(
			'section_id' => $section_id,
			'title'      => $title,
			'tag'        => trim((string) $this->input->post('tag')) ?: 'PDF Notes',
			'url'        => $url,
			'tooltip'    => trim((string) $this->input->post('tooltip')),
			'sort_order' => (int) $this->input->post('sort_order'),
			'status'     => $this->input->post('status') === '0' ? 0 : 1,
		);

		if ($id > 0) {
			$this->db->where('id', $id)->update('library_resources', $row);
			$this->_queue_storefront_rebuild('library_resource_save');
			echo json_encode(array('status' => '1', 'id' => $id, 'msg' => 'Resource updated.'));
		} else {
			$row['created_at'] = date('Y-m-d H:i:s');
			$this->db->insert('library_resources', $row);
			$this->_queue_storefront_rebuild('library_resource_save');
			echo json_encode(array('status' => '1', 'id' => (int) $this->db->insert_id(), 'msg' => 'Resource added.'));
		}
	}

	public function library_resource_delete()
	{
		if (!$this->_library_guard()) return;
		$id = (int) $this->input->post('id');
		if ($id <= 0) { echo json_encode(array('status' => '0', 'msg' => 'Invalid id')); return; }
		$this->db->where('id', $id)->delete('library_resources');
		$this->_queue_storefront_rebuild('library_resource_delete');
		echo json_encode(array('status' => '1', 'msg' => 'Resource deleted.'));
	}

	/**
	 * Persist a new sort_order for an array of ids (sections or resources).
	 * Posted as `kind=sections|resources` and `ids[]` in the desired order.
	 */
	public function library_reorder()
	{
		if (!$this->_library_guard()) return;
		$kind = $this->input->post('kind');
		$ids  = $this->input->post('ids');
		if (!is_array($ids) || $ids === array()) { echo json_encode(array('status' => '0', 'msg' => 'No ids')); return; }
		$table = $kind === 'sections' ? 'library_sections' : ($kind === 'resources' ? 'library_resources' : ($kind === 'courses' ? 'library_courses' : ''));
		if ($table === '') { echo json_encode(array('status' => '0', 'msg' => 'Bad kind')); return; }
		foreach ($ids as $i => $row_id) {
			$row_id = (int) $row_id;
			if ($row_id <= 0) continue;
			$this->db->where('id', $row_id)->update($table, array('sort_order' => $i + 1));
		}
		$this->_queue_storefront_rebuild('library_reorder');
		echo json_encode(array('status' => '1'));
	}

	// =====================================================================
	//  Home Gallery (Featured + Achievements images on storefront home page)
	// =====================================================================

	/**
	 * POST /ajaxcall/home_gallery_save
	 * fields: gallery_key, image (file), title?, link_url?, caption?
	 *
	 * Creates a new gallery item with the next free sort_order.
	 */
	public function home_gallery_save()
	{
		if (!$this->_wb_is_admin()) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized')); return;
		}
		$this->load->helper(array('home_gallery', 'storefront_v2'));
		storefront_v2_ensure_schema($this);

		$key = trim((string) $this->input->post('gallery_key'));
		if (!home_gallery_is_valid_key($key)) {
			echo json_encode(array('status' => '0', 'msg' => 'Invalid gallery.')); return;
		}
		$link_url = trim((string) $this->input->post('link_url'));
		$rel = home_gallery_save_upload('image', $key);
		$youtube_id = $key === 'featured' ? home_gallery_youtube_id($link_url) : '';
		if ($rel === '' && $youtube_id !== '') {
			// Keep only the public thumbnail URL; the storefront embeds the
			// validated YouTube URL with the privacy-enhanced player.
			$rel = 'https://i.ytimg.com/vi/' . $youtube_id . '/hqdefault.jpg';
		}
		if ($rel === '') {
			echo json_encode(array('status' => '0', 'msg' => $key === 'featured'
				? 'Add a 16:9 image or a valid YouTube URL.'
				: 'Upload failed (file missing, larger than 5 MB or unsupported format).')); return;
		}

		$max = (int) $this->db
			->select_max('sort_order', 'mx')
			->where('gallery_key', $key)
			->get('home_gallery_items')->row()->mx;
		$sort = $max + 10;

		$this->db_model->insert_data('home_gallery_items', array(
			'gallery_key' => $key,
			'title'       => trim((string) $this->input->post('title')),
			'caption'     => trim((string) $this->input->post('caption')),
			'image'       => $rel,
			'link_url'    => $link_url,
			'sort_order'  => $sort,
			'is_active'   => 1,
		));
		echo json_encode(array('status' => '1', 'msg' => $youtube_id !== '' ? 'YouTube banner added.' : 'Image added.'));
	}

	/**
	 * POST /ajaxcall/home_gallery_update
	 * fields: id, title?, caption?, link_url?, sort_order?
	 *
	 * Updates the editable text fields of an existing gallery item. The
	 * image itself is immutable here Ã¢â‚¬â€ admins delete + re-add to swap a
	 * photo, which avoids stale-cache surprises on the static export.
	 */
	public function home_gallery_update()
	{
		if (!$this->_wb_is_admin()) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized')); return;
		}
		$this->load->helper('home_gallery');
		$id = (int) $this->input->post('id');
		if ($id <= 0) {
			echo json_encode(array('status' => '0', 'msg' => 'Missing id.')); return;
		}
		$this->db->where('id', $id)->update('home_gallery_items', array(
			'title'      => trim((string) $this->input->post('title')),
			'caption'    => trim((string) $this->input->post('caption')),
			'link_url'   => trim((string) $this->input->post('link_url')),
			'sort_order' => (int) $this->input->post('sort_order'),
		));
		echo json_encode(array('status' => '1', 'msg' => 'Saved.'));
	}

	/**
	 * POST /ajaxcall/home_gallery_delete
	 * fields: id
	 *
	 * Hard-deletes the row and best-effort removes the image file from disk.
	 */
	public function home_gallery_delete()
	{
		if (!$this->_wb_is_admin()) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized')); return;
		}
		$this->load->helper('home_gallery');
		$id = (int) $this->input->post('id');
		if ($id <= 0) {
			echo json_encode(array('status' => '0', 'msg' => 'Missing id.')); return;
		}
		$row = $this->db_model->select_data('image', 'home_gallery_items', array('id' => $id), 1);
		$this->db->where('id', $id)->delete('home_gallery_items');
		if (!empty($row)) {
			home_gallery_delete_image_file($row[0]['image']);
		}
		echo json_encode(array('status' => '1', 'msg' => 'Removed.'));
	}

	/**
	 * POST /ajaxcall/website_builder_refresh_google_reviews
	 *
	 * Force-fetches the Place Details reviews and updates the cache. Returns
	 * a tiny preview so the admin sees confirmation in the toast.
	 */
	public function website_builder_refresh_google_reviews()
	{
		if (!$this->_wb_is_admin()) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized')); return;
		}
		$this->load->helper('google_reviews');
		$res = google_reviews_resolve(true);
		if (!empty($res['error'])) {
			echo json_encode(array('status' => '0', 'msg' => 'Refresh failed: ' . $res['error'])); return;
		}
		$shown = isset($res['reviews']) ? count($res['reviews']) : 0;
		$raw   = isset($res['raw_count']) ? (int) $res['raw_count'] : $shown;
		$msg   = 'Reviews refreshed. ' . $shown . ' review(s) shown';
		if ($raw > $shown) {
			$msg .= ' (' . $raw . ' had text, ' . ($raw - $shown) . ' filtered by min-stars)';
		}
		$msg .= '.';
		echo json_encode(array(
			'status'    => '1',
			'msg'       => $msg,
			'rating'    => isset($res['rating'])    ? $res['rating']    : 0,
			'total'     => isset($res['total'])     ? $res['total']     : 0,
			'count'     => $shown,
			'raw_count' => $raw,
			'cached_at' => isset($res['cached_at']) ? $res['cached_at'] : '',
		));
	}

	public function website_builder_set_rebuild_token()
	{
		$this->load->helper('storefront');
		if (!$this->_wb_is_admin()) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized')); return;
		}
		$token = trim((string) $this->input->post('token'));
		if (strlen($token) < 8) {
			echo json_encode(array('status' => '0', 'msg' => 'Token must be at least 8 chars.')); return;
		}
		$row = $this->db_model->select_data('id', 'general_settings', array('key_text' => 'storefront_rebuild_token'), 1);
		if (!empty($row)) {
			$this->db->where('key_text', 'storefront_rebuild_token')->update('general_settings', array('velue_text' => $token));
		} else {
			$this->db->insert('general_settings', array('key_text' => 'storefront_rebuild_token', 'velue_text' => $token));
		}
		echo json_encode(array('status' => '1', 'msg' => 'Rebuild token saved.'));
	}

	// =====================================================================
	//  Zoho Payments Ã¢â‚¬â€ credentials save + connection self-test
	// =====================================================================

	/**
	 * Persist Zoho Pay credentials (and optionally toggle the active
	 * storefront gateway) from /admin/zoho-payments.
	 */
	public function zoho_payments_save()
	{
		if (!$this->_wb_is_admin()) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized')); return;
		}

		$zoho_cred_keys = array(
			'zoho_account_id',
			'zoho_client_id',
			'zoho_client_secret',
			'zoho_refresh_token',
			'zoho_accounts_domain',
			'zoho_payments_host',
			'zoho_api_domain',
			'zoho_payments_webhook_secret',
			'zoho_signing_key',
			'zoho_api_key',
		);

		$allowed = array_merge($zoho_cred_keys, array(
			'razorpay_key_id',
			'razorpay_secret_key',
		));

		$saved = 0;
		$touched_zoho_cred = false;
		foreach ($allowed as $key) {
			if ($this->input->post($key, false) === false || $this->input->post($key, false) === null) continue;
			$value = trim((string) $this->input->post($key, true));
			$this->_gs_upsert($key, $value);
			$saved++;
			if (in_array($key, $zoho_cred_keys, true)) {
				$touched_zoho_cred = true;
			}

			if ($key === 'zoho_payments_host' && $value !== '') {
				$this->_gs_upsert('zoho_api_domain', $value);
			}
		}

		$gw = trim((string) $this->input->post('storefront_payment_gateway', true));
		if ($gw === 'zoho' || $gw === 'razorpay') {
			$this->_gs_upsert('storefront_payment_gateway', $gw);
		}

		if ($touched_zoho_cred) {
			$this->_gs_upsert('zoho_access_token', '');
			$this->_gs_upsert('zoho_access_token_expires_at', '0');
		}

		echo json_encode(array('status' => '1', 'msg' => 'Payment settings saved.', 'saved' => $saved));
	}

	/**
	 * Force-refresh the Zoho OAuth token using saved credentials. Surfaces
	 * the raw error message if Zoho rejects the refresh, so the admin knows
	 * exactly which field is wrong.
	 */
	public function zoho_payments_test()
	{
		if (!$this->_wb_is_admin()) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized')); return;
		}
		try {
			$this->load->library('Zoho_payments');
			// Force a real refresh by clearing the cache first.
			$this->_gs_upsert('zoho_access_token', '');
			$this->_gs_upsert('zoho_access_token_expires_at', '0');
			$tok = $this->zoho_payments->ensure_access_token();
			if (!$tok) throw new Exception('No access token returned.');
			echo json_encode(array(
				'status' => '1',
				'msg'    => 'OAuth refresh OK. Token received (' . strlen($tok) . ' chars). You are ready to accept payments.',
			));
		} catch (Throwable $e) {
			echo json_encode(array('status' => '0', 'msg' => $e->getMessage()));
		} catch (Exception $e) {
			echo json_encode(array('status' => '0', 'msg' => $e->getMessage()));
		}
	}

	/**
	 * AJAX: Exchange a one-time Self-Client authorisation code for a permanent
	 * refresh_token + access_token. This implements **Step 2** of the official
	 * Zoho OAuth flow:
	 *
	 *   POST {accounts_domain}/oauth/v2/token
	 *     ?code={code}&client_id={cid}&client_secret={secret}
	 *     &grant_type=authorization_code
	 *
	 * Saves the returned refresh_token to general_settings so the rest of the
	 * Zoho_payments library can use it. Caller posts:
	 *   - code                  (3-min auth code from api-console)
	 *   - client_id             (optional override; defaults to saved value)
	 *   - client_secret         (optional override)
	 *   - accounts_domain       (optional override; e.g. https://accounts.zoho.com)
	 */
	public function zoho_payments_exchange_code()
	{
		if (!$this->_wb_is_admin()) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized')); return;
		}
		try {
			$code = trim((string) $this->input->post('code', true));
			if ($code === '') throw new Exception('Paste the 3-minute authorization code from the Self Client console.');

			$client_id     = trim((string) $this->input->post('client_id', true));
			$client_secret = trim((string) $this->input->post('client_secret', true));
			$accounts_dom  = trim((string) $this->input->post('accounts_domain', true));
			if ($client_id === '')     $client_id     = (string) $this->_gs_get('zoho_client_id', '');
			if ($client_secret === '') $client_secret = (string) $this->_gs_get('zoho_client_secret', '');
			if ($accounts_dom === '')  $accounts_dom  = (string) $this->_gs_get('zoho_accounts_domain', 'https://accounts.zoho.in');
			$accounts_dom = rtrim($accounts_dom, '/');

			if ($client_id === '' || $client_secret === '') {
				throw new Exception('Save Client ID and Client Secret first, then retry.');
			}

			$url = $accounts_dom . '/oauth/v2/token';
			$body = http_build_query(array(
				'code'          => $code,
				'client_id'     => $client_id,
				'client_secret' => $client_secret,
				'grant_type'    => 'authorization_code',
			));
			$ch = curl_init($url);
			curl_setopt_array($ch, array(
				CURLOPT_POST           => true,
				CURLOPT_POSTFIELDS     => $body,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_TIMEOUT        => 30,
				CURLOPT_HTTPHEADER     => array('Content-Type: application/x-www-form-urlencoded'),
			));
			$raw  = curl_exec($ch);
			$err  = curl_error($ch);
			$http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
			curl_close($ch);
			if ($raw === false) throw new Exception('Network error: ' . $err);

			$resp = json_decode($raw, true);
			if (!is_array($resp)) throw new Exception('Zoho returned non-JSON (HTTP ' . $http . ').');
			if (isset($resp['error'])) {
				$hint = '';
				if ($resp['error'] === 'invalid_code')   $hint = ' Authorization codes expire in 3 minutes Ã¢â‚¬â€ generate a fresh one.';
				if ($resp['error'] === 'invalid_client') $hint = ' Double-check Client ID / Client Secret.';
				throw new Exception('Zoho rejected the code: ' . $resp['error'] . '.' . $hint);
			}
			if (empty($resp['refresh_token']) || empty($resp['access_token'])) {
				throw new Exception('Zoho did not return a refresh_token. Make sure the code was generated with scope ZohoPay.payments.CREATE,ZohoPay.payments.READ and offline access.');
			}

			// Persist everything we got so the rest of the system can use it.
			$this->_gs_upsert('zoho_refresh_token', (string) $resp['refresh_token']);
			$this->_gs_upsert('zoho_access_token',  (string) $resp['access_token']);
			$expires = isset($resp['expires_in']) ? (int) $resp['expires_in'] : 3600;
			$this->_gs_upsert('zoho_access_token_expires_at', (string) (time() + $expires));

			echo json_encode(array(
				'status'        => '1',
				'msg'           => 'Refresh token generated and saved. You can now run "Test connection".',
				'refresh_token' => (string) $resp['refresh_token'],
			));
		} catch (Throwable $e) {
			echo json_encode(array('status' => '0', 'msg' => $e->getMessage()));
		} catch (Exception $e) {
			echo json_encode(array('status' => '0', 'msg' => $e->getMessage()));
		}
	}

	/** Tiny wrapper around general_settings reads used by the OAuth helpers. */
	private function _gs_get($key, $default = '')
	{
		$row = $this->db_model->select_data('velue_text', 'general_settings', array('key_text' => $key), 1);
		return (!empty($row) && isset($row[0]['velue_text'])) ? (string) $row[0]['velue_text'] : (string) $default;
	}

	private function _gs_upsert($key, $value)
	{
		$row = $this->db_model->select_data('id', 'general_settings', array('key_text' => $key), 1);
		if (!empty($row)) {
			$this->db_model->update_data_limit('general_settings', array('velue_text' => (string) $value), array('id' => (int) $row[0]['id']), 1);
		} else {
			$this->db_model->insert_data('general_settings', array('key_text' => $key, 'velue_text' => (string) $value));
		}
	}

	// =====================================================================
	//  Coupons CRUD (admin only)
	// =====================================================================

	private function _coupon_payload_from_post()
	{
		$code = strtoupper(preg_replace('/[^A-Z0-9_\-]/', '', strtoupper((string) $this->input->post('code', true))));
		$type = $this->input->post('type', true) === 'fixed' ? 'fixed' : 'percent';

		$value        = max(0.0, (float) $this->input->post('value', true));
		if ($type === 'percent') {
			$value = min(100.0, $value);
		}
		$max_discount    = max(0.0, (float) $this->input->post('max_discount', true));
		$min_subtotal    = max(0.0, (float) $this->input->post('min_subtotal', true));
		$max_redemptions = max(0, (int) $this->input->post('max_redemptions', true));
		$max_per_user    = max(0, (int) $this->input->post('max_per_user', true));

		$valid_from = trim((string) $this->input->post('valid_from', true));
		$valid_to   = trim((string) $this->input->post('valid_to', true));
		$status     = (int) $this->input->post('status', true) === 1 ? 1 : 0;
		$desc       = trim((string) $this->input->post('description', true));

		return array(
			'code'            => $code,
			'description'     => $desc !== '' ? mb_substr($desc, 0, 200) : null,
			'type'            => $type,
			'value'           => $value,
			'max_discount'    => $max_discount,
			'min_subtotal'    => $min_subtotal,
			'max_redemptions' => $max_redemptions,
			'max_per_user'    => $max_per_user,
			'valid_from'      => $valid_from !== '' ? $valid_from : null,
			'valid_to'        => $valid_to   !== '' ? $valid_to   : null,
			'status'          => $status,
		);
	}

	public function coupon_save()
	{
		if (!$this->_wb_is_admin()) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized')); return;
		}
		$this->load->helper('storefront_v2');
		storefront_v2_ensure_schema($this);

		$id   = (int) $this->input->post('id', true);
		$data = $this->_coupon_payload_from_post();

		if ($data['code'] === '' || strlen($data['code']) < 2) {
			echo json_encode(array('status' => '0', 'msg' => 'Coupon code must be at least 2 letters/digits.')); return;
		}
		if ($data['value'] <= 0) {
			echo json_encode(array('status' => '0', 'msg' => 'Discount value must be greater than zero.')); return;
		}
		if ($data['valid_from'] && $data['valid_to'] && $data['valid_from'] > $data['valid_to']) {
			echo json_encode(array('status' => '0', 'msg' => 'Ã¢â‚¬Å“Valid fromÃ¢â‚¬Â must be on or before Ã¢â‚¬Å“Valid toÃ¢â‚¬Â.')); return;
		}

		$dup = $this->db->query("SELECT `id` FROM `coupons` WHERE `code` = " . $this->db->escape($data['code']) . " AND `id` <> " . $id . " LIMIT 1")->row_array();
		if (!empty($dup)) {
			echo json_encode(array('status' => '0', 'msg' => 'Another coupon already uses that code.')); return;
		}

		if ($id > 0) {
			$this->db_model->update_data_limit('coupons', $data, array('id' => $id), 1);
			echo json_encode(array('status' => '1', 'msg' => 'Coupon updated.', 'id' => $id)); return;
		}
		$new_id = $this->db_model->insert_data('coupons', $data);
		echo json_encode(array('status' => '1', 'msg' => 'Coupon created.', 'id' => (int) $new_id));
	}

	public function coupon_delete()
	{
		if (!$this->_wb_is_admin()) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized')); return;
		}
		$id = (int) $this->input->post('id', true);
		if ($id <= 0) { echo json_encode(array('status' => '0', 'msg' => 'Bad id')); return; }
		// Keep redemptions for audit trail; just remove the master row.
		$this->db_model->delete_data('coupons', array('id' => $id));
		echo json_encode(array('status' => '1', 'msg' => 'Coupon deleted.'));
	}

	// =====================================================================
	//  Marketing & pixel settings (admin only)
	// =====================================================================

	public function marketing_save()
	{
		if (!$this->_wb_is_admin()) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized')); return;
		}

		$allowed = array(
			'marketing_ga4_measurement_id',
			'marketing_gtm_container_id',
			'marketing_google_ads_id',
			'marketing_google_ads_purchase_label',
			'marketing_google_merchant_id',
			'marketing_google_remarketing_enabled',
			'marketing_meta_pixel_id',
			'marketing_meta_capi_token',
			'marketing_meta_test_event_code',
			'marketing_meta_catalog_id',
			'marketing_tiktok_pixel_id',
			'marketing_linkedin_partner_id',
			'marketing_snap_pixel_id',
			'marketing_pinterest_tag_id',
			'marketing_twitter_pixel_id',
			'marketing_hotjar_id',
			'marketing_clarity_id',
			'marketing_custom_head_html',
			'marketing_custom_body_html',
			'marketing_tracking_enabled',
		);

		// Light per-key validation: trim everything; light format check on a
		// few high-traffic IDs so a typo doesn't silently break the storefront.
		$patterns = array(
			'marketing_ga4_measurement_id' => '/^G-[A-Z0-9]{4,20}$/i',
			'marketing_gtm_container_id'   => '/^GTM-[A-Z0-9]{4,12}$/i',
			'marketing_google_ads_id'      => '/^AW-\d{6,12}$/i',
			'marketing_meta_pixel_id'      => '/^\d{8,20}$/',
			'marketing_tiktok_pixel_id'    => '/^[A-Z0-9]{16,30}$/i',
		);

		$saved = 0;
		foreach ($allowed as $key) {
			$raw = $this->input->post($key, false);
			if ($raw === false || $raw === null) continue;

			// Custom HTML stays raw; everything else is trimmed/escaped lightly.
			$value = trim((string) $raw);
			if (!in_array($key, array('marketing_custom_head_html', 'marketing_custom_body_html'), true)) {
				$value = trim((string) $this->input->post($key, true));
			}

			if ($value !== '' && isset($patterns[$key]) && !preg_match($patterns[$key], $value)) {
				echo json_encode(array('status' => '0', 'msg' => 'Looks wrong: ' . $key . ' = "' . $value . '"')); return;
			}

			$this->_gs_upsert('wb_' . $key, $value);
			$saved++;
		}

		echo json_encode(array('status' => '1', 'msg' => 'Marketing settings saved.', 'saved' => $saved));
	}

    /**
     * Zoom functions Ã¢â‚¬â€ removed. Return clean error for backwards compatibility.
     */
    public function save_zoom_settings()
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('status' => '0', 'msg' => 'Zoom has been removed from this LMS.'));
    }

    public function regenerate_zoom_meeting_id()
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('status' => '0', 'msg' => 'Zoom has been removed from this LMS.'));
    }

    public function test_zoom_connection()
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('status' => '0', 'msg' => 'Zoom has been removed from this LMS.'));
    }

	public function coupon_toggle()
	{
		if (!$this->_wb_is_admin()) {
			echo json_encode(array('status' => '0', 'msg' => 'Unauthorized')); return;
		}
		$id = (int) $this->input->post('id', true);
		if ($id <= 0) { echo json_encode(array('status' => '0', 'msg' => 'Bad id')); return; }
		$row = $this->db_model->select_data('status', 'coupons', array('id' => $id), 1);
		if (empty($row)) { echo json_encode(array('status' => '0', 'msg' => 'Coupon not found')); return; }
		$new = (int) $row[0]['status'] === 1 ? 0 : 1;
		$this->db_model->update_data_limit('coupons', array('status' => $new), array('id' => $id), 1);
		echo json_encode(array('status' => '1', 'msg' => $new ? 'Coupon activated.' : 'Coupon paused.', 'new_status' => $new));
	}

	function mark_student_attendance(){
		if($this->session->userdata('role') != 1 && $this->session->userdata('role') != 3){
			echo json_encode(array('status'=>0, 'msg'=>'Unauthorized'));
			return;
		}
		$student_id = (int)$this->input->post('student_id');
		$batch_id = (int)$this->input->post('batch_id');
		$date = $this->input->post('date');
		$status = (int)$this->input->post('status');
		
		if($status == 1){
			$this->db->query("INSERT IGNORE INTO student_daily_attendance (student_id, batch_id, attended_date) VALUES (?, ?, ?)", array($student_id, $batch_id, $date));
		}else{
			$this->db->where('student_id', $student_id);
			$this->db->where('batch_id', $batch_id);
			$this->db->where('attended_date', $date);
			$this->db->delete('student_daily_attendance');
		}
		echo json_encode(array('status'=>1));
	}

}


//Added by rajan 





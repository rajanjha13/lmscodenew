<?php
if (!defined('BASEPATH')) exit('No Direct Script Access Allowed');

require_once APPPATH . 'controllers/Ajaxcall.php';

class VideoAjax extends Ajaxcall {
    public function __construct() { parent::__construct(); }

    // =========================================================================
    //  Function: video_edit_manger (extracted from line 5612)
    // =========================================================================
    /**
     * Fetch one video for the edit popup. The old generic table lookup let a
     * browser choose any table name; keep this route video-specific instead.
     */
    public function video_edit_manger(){
        $role = (int) $this->session->userdata('role');
        $video_id = (int) $this->input->post('id', TRUE);
        $admin_id = $role === 1
            ? (int) $this->session->userdata('uid')
            : (int) $this->session->userdata('admin_id');

        if (!in_array($role, array(1, 3), true) || $video_id <= 0 || $admin_id <= 0) {
            echo json_encode(array());
            return;
        }

        $common = $this->db_model->select_data(
            '*',
            'video_lectures',
            array('id' => $video_id, 'admin_id' => $admin_id),
            1
        );
        echo json_encode($common, JSON_UNESCAPED_SLASHES);
    }

    /**
     * Resolve a YouTube title server-side for the add/edit form. This avoids
     * brittle browser JSONP and only permits YouTube hosts to prevent SSRF.
     */
    public function youtube_title()
    {
        $role = (int) $this->session->userdata('role');
        $url = trim((string) $this->input->post('url', TRUE));
        if (!in_array($role, array(1, 3), true) || $url === '') {
            echo json_encode(array('status' => 0, 'title' => ''));
            return;
        }

        $parts = @parse_url($url);
        $host = is_array($parts) && isset($parts['host']) ? strtolower($parts['host']) : '';
        $allowed = array('youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be', 'youtube-nocookie.com', 'www.youtube-nocookie.com');
        if (!in_array($host, $allowed, true)) {
            echo json_encode(array('status' => 0, 'title' => ''));
            return;
        }

        $endpoint = 'https://www.youtube.com/oembed?format=json&url=' . rawurlencode($url);
        $context = stream_context_create(array('http' => array(
            'timeout' => 4,
            'header'  => "User-Agent: NexEdu-LMS/1.0\r\n",
        )));
        $body = @file_get_contents($endpoint, false, $context);
        $payload = is_string($body) ? json_decode($body, true) : array();
        $title = is_array($payload) && isset($payload['title']) ? trim(strip_tags((string) $payload['title'])) : '';
        $title = function_exists('mb_substr') ? mb_substr($title, 0, 255, 'UTF-8') : substr($title, 0, 255);
        echo json_encode(array('status' => $title !== '' ? 1 : 0, 'title' => $title), JSON_UNESCAPED_SLASHES);
    }

    /**
     * Persist a folder chapter's lesson sequence. Every submitted id must
     * belong to the signed-in institute and the same subject/chapter group.
     */
    public function reorder_videos()
    {
        $role = (int) $this->session->userdata('role');
        $admin_id = $role === 1
            ? (int) $this->session->userdata('uid')
            : (int) $this->session->userdata('admin_id');
        $raw_ids = $this->input->post('ids');
        $ids = is_array($raw_ids) ? array_values(array_unique(array_filter(array_map('intval', $raw_ids)))) : array();

        if (!in_array($role, array(1, 3), true) || $admin_id <= 0 || count($ids) < 2 || count($ids) > 200) {
            echo json_encode(array('status' => 0, 'msg' => 'Invalid video order request.'));
            return;
        }

        $videos = $this->db->select('id,admin_id,subject,topic')
            ->from('video_lectures')
            ->where('admin_id', $admin_id)
            ->where_in('id', $ids)
            ->get()->result_array();
        if (count($videos) !== count($ids)) {
            echo json_encode(array('status' => 0, 'msg' => 'One or more videos are unavailable.'));
            return;
        }

        $group = null;
        foreach ($videos as $video) {
            $current_group = (string) $video['subject'] . "\x1F" . (string) $video['topic'];
            if ($group === null) $group = $current_group;
            if ($group !== $current_group) {
                echo json_encode(array('status' => 0, 'msg' => 'Videos must belong to one chapter.'));
                return;
            }
        }

        $this->db->trans_start();
        foreach ($ids as $index => $video_id) {
            $this->db->where('id', $video_id)->where('admin_id', $admin_id)
                ->update('video_lectures', array('display_order' => $index + 1));
        }
        $this->db->trans_complete();
        echo json_encode(array('status' => $this->db->trans_status() ? 1 : 0), JSON_UNESCAPED_SLASHES);
    }

    // =========================================================================
    //  Function: video_table (extracted from line 5616)
    // =========================================================================
 function video_table(){
     
        $is_ajax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest');
        if($is_ajax || isset($_POST['draw']) || isset($_GET['draw'])){
            if(ob_get_level() == 0){
                ob_start();
            }
            $post = $this->input->post(NULL,TRUE);
            $get = $this->input->get(NULL,TRUE);
            $post = is_array($post) ? $post : array();
            $get = is_array($get) ? $get : array();
            $draw = isset($post['draw']) ? (int)$post['draw'] : 0;
            $old_db_debug = $this->db->db_debug;
            $this->db->db_debug = FALSE;
            $role = $this->session->userdata('role');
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
        
            $search_value = isset($post['search']['value']) ? trim($post['search']['value']) : '';
            $filter_subject = isset($get['subject']) ? trim($get['subject']) : '';
            $filter_chapter = isset($get['chapter']) ? trim($get['chapter']) : '';
            $filter_batch = isset($get['batch']) ? trim($get['batch']) : '';
            $filter_admin = isset($get['admin']) ? trim($get['admin']) : '';
            $student_batch_id = '';
            $filter_subject_name = '';
            $filter_chapter_name = '';
            if($filter_subject !== '' && ctype_digit((string)$filter_subject)){
                $sub_row = $this->db->select('subject_name')->from('subjects')->where('id',(int)$filter_subject)->limit(1)->get()->row_array();
                if(!empty($sub_row) && isset($sub_row['subject_name'])){
                    $filter_subject_name = trim($sub_row['subject_name']);
                }
            }
            if($filter_chapter !== '' && ctype_digit((string)$filter_chapter)){
                $chap_row = $this->db->select('chapter_name')->from('chapters')->where('id',(int)$filter_chapter)->limit(1)->get()->row_array();
                if(!empty($chap_row) && isset($chap_row['chapter_name'])){
                    $filter_chapter_name = trim($chap_row['chapter_name']);
                }
            }
            log_message('error','video_table filters => search:'.$search_value.'|batch:'.$filter_batch.'|subject:'.$filter_subject.'|chapter:'.$filter_chapter.'|admin:'.$filter_admin.'|role:'.$role);
            $cond = array();
            if($role == 1 && $this->session->userdata('super_admin')==1){  
                $cond = array('admin_id'=>$this->session->userdata('uid'));
            }else
            if($role == 1 && $this->session->userdata('super_admin')==0){  
                $cond = array('admin_id'=>$this->session->userdata('uid'));
                //  $cond = "";
            }else if($role == 3){
                 $cond = array('admin_id'=>$this->session->userdata('admin_id'),'status'=>1);
                 //$cond = "";
            }else if($role == 'student' || $role == 2){
                $cond = array('admin_id'=>$this->session->userdata('admin_id'),'status'=>1);
                $student_batch_id = trim((string)$this->session->userdata('batch_id'));
                //  $like = array('batch',$this->session->userdata('batch_id'));  
            }  
   
            $this->db->from('video_lectures');
            if(!empty($cond)){
                $this->db->where($cond);
            }
            if($student_batch_id !== ''){
                $batch_sql_parts = array();
                $batch_sql_parts[] = 'batch = '.$this->db->escape($student_batch_id);
                $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%"'.$student_batch_id.'"%');
                $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%['.$student_batch_id.',%');
                $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%,'.$student_batch_id.',%');
                $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%,'.$student_batch_id.']%');
                $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%['.$student_batch_id.']%');
                $this->db->where('('.implode(' OR ',array_unique($batch_sql_parts)).')',NULL,FALSE);
            }
            if($search_value !== ''){
                $this->db->like('title',$search_value);
            }
            if($filter_subject !== ''){
                $subject_sql_parts = array();
                $subject_sql_parts[] = 'subject = '.$this->db->escape($filter_subject);
                $subject_sql_parts[] = 'subject LIKE '.$this->db->escape('%'.$filter_subject.'%');
                if($filter_subject_name !== ''){
                    $subject_sql_parts[] = 'subject = '.$this->db->escape($filter_subject_name);
                    $subject_sql_parts[] = 'subject LIKE '.$this->db->escape('%'.$filter_subject_name.'%');
                }
                $this->db->where('('.implode(' OR ',array_unique($subject_sql_parts)).')',NULL,FALSE);
            }
            if($filter_chapter !== ''){
                $chapter_sql_parts = array();
                $chapter_sql_parts[] = 'topic = '.$this->db->escape($filter_chapter);
                $chapter_sql_parts[] = 'topic LIKE '.$this->db->escape('%'.$filter_chapter.'%');
                if($filter_chapter_name !== ''){
                    $chapter_sql_parts[] = 'topic = '.$this->db->escape($filter_chapter_name);
                    $chapter_sql_parts[] = 'topic LIKE '.$this->db->escape('%'.$filter_chapter_name.'%');
                }
                $this->db->where('('.implode(' OR ',array_unique($chapter_sql_parts)).')',NULL,FALSE);
            }
            if($filter_batch !== ''){
                $batch_sql_parts = array();
                $batch_sql_parts[] = 'batch = '.$this->db->escape($filter_batch);
                $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%"'.$filter_batch.'"%');
                $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%['.$filter_batch.',%');
                $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%,'.$filter_batch.',%');
                $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%,'.$filter_batch.']%');
                $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%['.$filter_batch.']%');
                $this->db->where('('.implode(' OR ',array_unique($batch_sql_parts)).')',NULL,FALSE);
            }
            if($filter_admin !== ''){
                $this->db->where('admin_id',$filter_admin);
            }
            // Explicit folder order wins; untouched legacy records retain the
            // previous newest-first order until a staff member arranges them.
            $this->db->order_by('display_order IS NULL', 'ASC', FALSE);
            $this->db->order_by('display_order', 'ASC');
            $this->db->order_by('id','desc');
            if($limit != ''){
                if(is_array($limit) && count($limit)>1){
                    $this->db->limit($limit['0'] , $limit['1']);
                }else{
                    $this->db->limit($limit);
                }
            }
            $video_query = $this->db->get();
            $video_query_error = $this->db->error();
            if(!empty($video_query_error['code'])){
                log_message('error','video_table db error => '.json_encode($video_query_error));
                $this->db->db_debug = $old_db_debug;
                if(ob_get_level() > 0){
                    ob_clean();
                }
                echo json_encode(array(
                    "draw" => $draw,
                    "recordsTotal" => 0,
                    "recordsFiltered" => 0,
                    "data" => array(),
                    "error" => $video_query_error['message']
                ),JSON_UNESCAPED_SLASHES);
                return;
            }
            $videos = $video_query->result_array();
            $dataarray = array();
            // print_r($videos);  
            // die;    
            // echo $this->db->last_query();die;
            if(!empty($videos)){
                $subNameMap = array();
                $chapNameMap = array();
                foreach($videos as $vid){
                    $video_id = isset($vid['id']) ? $vid['id'] : 0;
                    $video_title = isset($vid['title']) ? $vid['title'] : '';
                    $video_url = isset($vid['url']) ? $vid['url'] : '';
                    $video_type = isset($vid['video_type']) ? $vid['video_type'] : '';
                    $video_desc = isset($vid['description']) ? $vid['description'] : '';
                    $video_status = isset($vid['status']) ? $vid['status'] : 0;
                    $video_subject = isset($vid['subject']) ? $vid['subject'] : '';
                    $video_topic = isset($vid['topic']) ? $vid['topic'] : '';
                    $video_subject_label = $video_subject;
                    if ($video_subject !== '' && ctype_digit((string)$video_subject)) {
                        $sidKey = (int)$video_subject;
                        if (!isset($subNameMap[$sidKey])) {
                            $sRow = $this->db->select('subject_name')->from('subjects')->where('id', $sidKey)->limit(1)->get()->row_array();
                            $subNameMap[$sidKey] = !empty($sRow['subject_name']) ? trim((string)$sRow['subject_name']) : (string)$video_subject;
                        }
                        $video_subject_label = $subNameMap[$sidKey];
                    }
                    $video_topic_label = $video_topic;
                    if ($video_topic !== '' && ctype_digit((string)$video_topic)) {
                        $cidKey = (int)$video_topic;
                        if (!isset($chapNameMap[$cidKey])) {
                            $cRow = $this->db->select('chapter_name')->from('chapters')->where('id', $cidKey)->limit(1)->get()->row_array();
                            $chapNameMap[$cidKey] = !empty($cRow['chapter_name']) ? trim((string)$cRow['chapter_name']) : (string)$video_topic;
                        }
                        $video_topic_label = $chapNameMap[$cidKey];
                    }
                    $video_batch = isset($vid['batch']) ? $vid['batch'] : '';
                    $added_by_id = isset($vid['added_by']) ? $vid['added_by'] : '';

                    // Get batch name from batch ID / JSON array of IDs, and build comma-separated batch IDs for edit action
                    $batch_name_text = '';
                    $batch_ids_csv = '';
                    if (!empty($video_batch)) {
                        $decoded_ids = json_decode($video_batch, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_ids)) {
                            $batch_names = array();
                            $clean_ids = array();
                            foreach ($decoded_ids as $b_id) {
                                $b_id = (int)$b_id;
                                if ($b_id > 0) {
                                    $clean_ids[] = $b_id;
                                    $batch_row = $this->db->select('batch_name')->from('batches')->where('id', $b_id)->limit(1)->get()->row_array();
                                    if (!empty($batch_row)) {
                                        $batch_names[] = $batch_row['batch_name'];
                                    }
                                }
                            }
                            $batch_name_text = implode(', ', $batch_names);
                            $batch_ids_csv = implode(',', $clean_ids);
                        } else {
                            $batch_row = $this->db->select('batch_name')->from('batches')->where('id', (int)$video_batch)->limit(1)->get()->row_array();
                            if (!empty($batch_row)) {
                                $batch_name_text = $batch_row['batch_name'];
                                $batch_ids_csv = (string)(int)$video_batch;
                            } else {
                                $batch_name_text = $video_batch;
                                $batch_ids_csv = $video_batch;
                            }
                        }
                    }
                    
                    $batch_data_attr = $batch_ids_csv;

                    if($video_status == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$video_id.'" data-table ="video_lectures" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$video_id.'" data-table ="video_lectures" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }

                    if(isset($vid['preview_type']) && $vid['preview_type']=="preview"){
                        $preview_type = '<div class="edu-radio-btn"><input type="checkbox" class="changeprvButton" data-id="'.$video_id.'" checked value="not_preview" id="edu-radio-status"><span for="edu-radio-status"></span></div>';
                    }else{
                        $preview_type = '<div class="edu-radio-btn"><input type="checkbox" class="changeprvButton" data-id="'.$video_id.'" value="preview" id="edu-radio-status"><span for="edu-radio-status"></span></div>';
                    }

                    if ($video_type === 'gdrive' || $video_type === 'gdrive_enc') {
                        if (!isset($this->gdrive_cred_mgr)) {
                            $this->load->library('GoogleDriveCredentialManager', null, 'gdrive_cred_mgr');
                        }
                        $row_admin_id = !empty($vid['admin_id'])
                            ? (int) $vid['admin_id']
                            : ($role == 1 ? (int) $this->session->userdata('uid') : (int) $this->session->userdata('admin_id'));
                        if ($role == 'student' || $role == 2) {
                            $preview_url = $this->gdrive_cred_mgr->buildSignedStreamUrl(
                                $row_admin_id,
                                (int) $video_id,
                                (int) $this->session->userdata('uid'),
                                (int) $this->session->userdata('batch_id'),
                                7200
                            );
                        } else {
                            $preview_url = $this->gdrive_cred_mgr->buildSignedStreamUrl(
                                $row_admin_id,
                                (int) $video_id,
                                0,
                                0,
                                3600
                            );
                        }
                        $source_display = ($video_type === 'gdrive_enc')
                            ? '<span class="badge badge-info" style="background:#ecfdf5;color:#047857;font-weight:700;padding:5px 10px;border-radius:6px;white-space:nowrap;"><i class="fa fa-lock mr-1"></i> Encrypted Drive</span>'
                            : '<span class="badge badge-info" style="background:#e8f0fe;color:#1967d2;font-weight:700;padding:5px 10px;border-radius:6px;white-space:nowrap;"><i class="fab fa-google-drive mr-1"></i> Google Drive</span>';
                    } else {
                        $preview_url = base_url($video_url);
                        $source_display = $video_type;
                    }

                    if($role == 1){
                        $added_by = '';
                        if($added_by_id !== ''){
                            $name = $this->db_model->select_data('name,admin_id,super_admin,role','users use index (id)',array('id'=>$added_by_id),1);
                            if(!empty($name)){
                                $added_by = $name[0]['name'];
                            }
                        }
                        $action = "<p class='actions_wrap'><a class='edit_video_url btn_edit' title='Edit' data-batch_id='".$batch_data_attr."' data-subject='".$video_subject."' data-topic='".$video_topic."' data-table='video_lectures' data-id='".$video_id."'><i class='fa fa-edit'></i></a>
                        <a class='viewVideo btn_view' title='View' data-id='".$video_id."' data-url='".$preview_url."' data-type='".$video_type."' data-desc='".$video_desc."'><i class='fa fa-eye'></i></a>
                        <a class='deleteData btn_delete' title='Delete' data-id='".$video_id."' data-table='video_lectures'><i class='fa fa-trash'></i></a></p>";

                        $dataarray[] = array(
                            '<input type="checkbox" class="checkOneRow" value="'.$video_id.'">',
                            $count,
                            $video_title,
                            $batch_name_text,
                            $video_subject_label,
                            $video_topic_label,
                            $source_display,
                            $preview_type,
                            $statusDrop,
                            $added_by,
                            $action
                        );
                    }else if($role == 3){
                        $action = "<p class='actions_wrap'><a class='edit_video_url btn_edit' title='Edit' data-batch_id='".$batch_data_attr."' data-subject='".$video_subject."' data-topic='".$video_topic."' data-table='video_lectures' data-id='".$video_id."'><i class='fa fa-edit'></i></a>
                        <a class='viewVideo btn_view' title='View' data-id='".$video_id."' data-url='".$preview_url."' data-type='".$video_type."' data-desc='".$video_desc."'><i class='fa fa-eye'></i></a></p>";

                        $dataarray[] = array(
                            '<input type="checkbox" class="checkOneRow" value="'.$video_id.'">',
                            $count,
                            $video_title,
                            $batch_name_text,
                            $video_subject_label,
                            $video_topic_label,
                            $source_display,
                            $preview_type,
                            $statusDrop,
                            $action
                        );
                    }else if($role == 'student' || $role == 2){
                        $action = '<p class="actions_wrap"><a class="viewVideo btn_view" title="View" data-id="'.$video_id.'" data-url="'.$preview_url.'" data-type="'.$video_type.'" data-desc="'.$video_desc.'"><i class="fa fa-eye"></i></a></p>';
                        $dataarray[] = array(
                            $count,
                            $video_title,
                            $video_subject_label,
                            $video_topic_label,
                            $action
                        );
                    }
                    
                    $count++;
                }
    
                $this->db->from('video_lectures');
                if(!empty($cond)){
                    $this->db->where($cond);
                }
                if($student_batch_id !== ''){
                    $batch_sql_parts = array();
                    $batch_sql_parts[] = 'batch = '.$this->db->escape($student_batch_id);
                    $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%"'.$student_batch_id.'"%');
                    $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%['.$student_batch_id.',%');
                    $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%,'.$student_batch_id.',%');
                    $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%,'.$student_batch_id.']%');
                    $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%['.$student_batch_id.']%');
                    $this->db->where('('.implode(' OR ',array_unique($batch_sql_parts)).')',NULL,FALSE);
                }
                if($search_value !== ''){
                    $this->db->like('title',$search_value);
                }
                if($filter_subject !== ''){
                    $subject_sql_parts = array();
                    $subject_sql_parts[] = 'subject = '.$this->db->escape($filter_subject);
                    $subject_sql_parts[] = 'subject LIKE '.$this->db->escape('%'.$filter_subject.'%');
                    if($filter_subject_name !== ''){
                        $subject_sql_parts[] = 'subject = '.$this->db->escape($filter_subject_name);
                        $subject_sql_parts[] = 'subject LIKE '.$this->db->escape('%'.$filter_subject_name.'%');
                    }
                    $this->db->where('('.implode(' OR ',array_unique($subject_sql_parts)).')',NULL,FALSE);
                }
                if($filter_chapter !== ''){
                    $chapter_sql_parts = array();
                    $chapter_sql_parts[] = 'topic = '.$this->db->escape($filter_chapter);
                    $chapter_sql_parts[] = 'topic LIKE '.$this->db->escape('%'.$filter_chapter.'%');
                    if($filter_chapter_name !== ''){
                        $chapter_sql_parts[] = 'topic = '.$this->db->escape($filter_chapter_name);
                        $chapter_sql_parts[] = 'topic LIKE '.$this->db->escape('%'.$filter_chapter_name.'%');
                    }
                    $this->db->where('('.implode(' OR ',array_unique($chapter_sql_parts)).')',NULL,FALSE);
                }
                if($filter_batch !== ''){
                    $batch_sql_parts = array();
                    $batch_sql_parts[] = 'batch = '.$this->db->escape($filter_batch);
                    $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%"'.$filter_batch.'"%');
                    $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%['.$filter_batch.',%');
                    $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%,'.$filter_batch.',%');
                    $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%,'.$filter_batch.']%');
                    $batch_sql_parts[] = 'batch LIKE '.$this->db->escape('%['.$filter_batch.']%');
                    $this->db->where('('.implode(' OR ',array_unique($batch_sql_parts)).')',NULL,FALSE);
                }
                if($filter_admin !== ''){
                    $this->db->where('admin_id',$filter_admin);
                }
                $recordsTotal = $this->db->count_all_results();
                $count_query_error = $this->db->error();
                if(!empty($count_query_error['code'])){
                    $this->db->db_debug = $old_db_debug;
                    $draw = isset($post['draw']) ? $post['draw'] : 0;
                    if(ob_get_level() > 0){
                        ob_clean();
                    }
                    echo json_encode(array(
                        "draw" => $draw,
                        "recordsTotal" => 0,
                        "recordsFiltered" => 0,
                        "data" => array(),
                        "error" => $count_query_error['message']
                    ),JSON_UNESCAPED_SLASHES);
                    return;
                }
    
                $output = array(
                    "draw" => $draw,
                    "recordsTotal" => $recordsTotal,
                    "recordsFiltered" => $recordsTotal,
                    "data" => $dataarray,
                );
    
            }else{
                $output = array(
                    "draw" => $draw,
                    "recordsTotal" => 0,
                    "recordsFiltered" => 0,
                    "data" => array(),
                );
            }
            $this->db->db_debug = $old_db_debug;
            if(ob_get_level() > 0){
                ob_clean();
            }
            $json_flags = JSON_UNESCAPED_SLASHES;
            if(defined('JSON_INVALID_UTF8_SUBSTITUTE')){
                $json_flags = $json_flags | JSON_INVALID_UTF8_SUBSTITUTE;
            }
            $json_output = json_encode($output,$json_flags);
            if($json_output === false){
                $json_output = json_encode(array(
                    "draw" => $draw,
                    "recordsTotal" => 0,
                    "recordsFiltered" => 0,
                    "data" => array()
                ),JSON_UNESCAPED_SLASHES);
            }
            echo $json_output;
        }else{
            echo json_encode(array(
                "draw" => 0,
                "recordsTotal" => 0,
                "recordsFiltered" => 0,
                "data" => array()
            ),JSON_UNESCAPED_SLASHES);
        } 
    }

    // =========================================================================
    //  Function: add_video (extracted from line 5958)
    // =========================================================================
    function add_video(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('title',TRUE))){
                $data_arr = $this->input->post();
                $raw_vtype = isset($data_arr['video_type']) ? strtolower(trim((string) $data_arr['video_type'])) : '';
                $is_gdrive = ($raw_vtype === 'gdrive' || $raw_vtype === 'gdrive_enc');
                $enc_ticket_data = null;
                $enc_orig_mime = isset($data_arr['enc_orig_mime']) ? trim((string)$data_arr['enc_orig_mime']) : 'video/mp4';
                $enc_orig_size = isset($data_arr['enc_orig_size']) ? (int)$data_arr['enc_orig_size'] : 0;
                $enc_ticket_raw = isset($data_arr['enc_ticket']) ? trim((string)$data_arr['enc_ticket']) : '';
                unset($data_arr['enc_ticket'], $data_arr['enc_orig_mime'], $data_arr['enc_orig_size']);

                if ($is_gdrive) {
                    require_once APPPATH . 'libraries/GoogleDriveCredentialManager.php';
                    $raw_gdrive_input = isset($data_arr['url']) ? trim((string) $data_arr['url']) : '';
                    $gdrive_file_id = GoogleDriveCredentialManager::extractDriveFileId($raw_gdrive_input);
                    if ($gdrive_file_id === '') {
                        $resp = array('status' => '2', 'msg' => 'Invalid Google Drive link or file ID.');
                        die(json_encode($resp, JSON_UNESCAPED_SLASHES));
                    }
                    if ($raw_vtype === 'gdrive_enc') {
                        $staffAdmin = ($this->session->userdata('role') == 1) ? (int)$this->session->userdata('uid') : (int)$this->session->userdata('admin_id');
                        if (!isset($this->gdrive_cred_mgr)) {
                            $this->load->library('GoogleDriveCredentialManager', null, 'gdrive_cred_mgr');
                        }
                        $enc_ticket_data = $this->gdrive_cred_mgr->verifyUploadEncryptionTicket($staffAdmin, $enc_ticket_raw);
                        if (!$enc_ticket_data) {
                            $resp = array('status' => '2', 'msg' => 'Invalid or expired video encryption ticket.');
                            die(json_encode($resp, JSON_UNESCAPED_SLASHES));
                        }
                        $data_arr['video_type'] = 'gdrive_enc';
                    } else {
                        $data_arr['video_type'] = 'gdrive';
                    }
                    $data_arr['url'] = $gdrive_file_id;
                }
                   
                if(isset($_FILES['video_file']) && !empty($_FILES['video_file']['name']) && !$is_gdrive){
                        $image = $this->upload_media($_FILES,'uploads/video/','video_file');
                        
                        if(is_array($image)){
                            $resp = array('status'=>'2', 'msg' => $image['msg']);
                            die(json_encode($resp));
                        }else{
                            $data_arr['url'] ='uploads/video/'.$image;
                        }
                    }

                unset($data_arr['video_file']);
                if($this->session->userdata('role') == 1){
                    $data_arr['admin_id'] = $this->session->userdata('uid');
                }else{
                    $data_arr['admin_id'] = $this->session->userdata('admin_id');
                }

                // Clean up batch data safely to support arrays (via form POST) or comma-separated strings
                $clean_batches = array();
                if (isset($data_arr['batch'])) {
                    if (is_array($data_arr['batch'])) {
                        $clean_batches = array_values(array_unique(array_filter(array_map('trim', $data_arr['batch']))));
                    } else if (is_string($data_arr['batch'])) {
                        $clean_batches = array_values(array_unique(array_filter(array_map('trim', explode(',', $data_arr['batch'])))));
                    }
                }
                $data_arr['batch'] = json_encode($clean_batches);

                if(empty($data_arr['id'])){
                    unset($data_arr['id']);
                    $data_arr['added_by'] = $this->session->userdata('uid');
                    $data_arr['status'] = 1; 
                    $data_arr['added_at'] = date('Y-m-d H:i:s'); 
                    // New lessons are appended to their chapter. Existing
                    // records remain in legacy order until explicitly sorted.
                    $last_order = $this->db->select_max('display_order', 'max_order')
                        ->from('video_lectures')
                        ->where('admin_id', (int) $data_arr['admin_id'])
                        ->where('subject', (string) $data_arr['subject'])
                        ->where('topic', (string) $data_arr['topic'])
                        ->get()->row_array();
                    $data_arr['display_order'] = !empty($last_order['max_order']) ? ((int) $last_order['max_order'] + 1) : 1;
                    $data_arr = $this->security->xss_clean($data_arr);
                    $target_vtype = ($raw_vtype === 'gdrive_enc') ? 'gdrive_enc' : 'gdrive';
                    $ins = $this->db_model->insert_data('video_lectures', $is_gdrive ? array_merge($data_arr, array('url' => $gdrive_file_id, 'video_type' => $target_vtype)) : $data_arr);
                    $new_vid_id = $ins ? (int)$this->db->insert_id() : 0;
                    if ($ins && $enc_ticket_data && $new_vid_id > 0) {
                        $this->gdrive_cred_mgr->saveVideoEncryptionKey($new_vid_id, (int)$data_arr['admin_id'], $enc_ticket_data['key'], $enc_ticket_data['iv'], $enc_orig_mime, $enc_orig_size);
                    }
                     
                    // notification + FCM push for all enrolled students (primary + sudent_batchs)
                    if($ins) {
                        $batch_data_id = json_decode($data_arr['batch'], true);
                        if (!is_array($batch_data_id)) {
                            $batch_data_id = array_filter(array_map('trim', explode(',', (string)$data_arr['batch'])));
                        }
                        $vidTitle = trim((string)($data_arr['title'] ?? ''));
                        $subIdInt = (int)($data_arr['subject'] ?? 0);
                        $chapIdStr = trim((string)($data_arr['topic'] ?? ''));
                        $subRow = $subIdInt > 0 ? $this->db->select('subject_name')->get_where('subjects', array('id' => $subIdInt), 1)->row_array() : null;
                        $subName = !empty($subRow['subject_name']) ? trim((string)$subRow['subject_name']) : '';
                        $chapRow = ctype_digit($chapIdStr) ? $this->db->select('chapter_name')->get_where('chapters', array('id' => (int)$chapIdStr), 1)->row_array() : null;
                        $chapName = !empty($chapRow['chapter_name']) ? trim((string)$chapRow['chapter_name']) : ($chapIdStr !== '' && !ctype_digit($chapIdStr) ? $chapIdStr : '');

                        $url = (string)($data_arr['url'] ?? '');
                        $match = array();
                        preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                        $notifiedStudents = array();
                        $nowTime = date('Y-m-d H:i:s');
                        foreach ($batch_data_id as $rawBid) {
                            $bid = (int)$rawBid;
                            if ($bid <= 0) continue;
                            $bRow = $this->db->select('batch_name')->get_where('batches', array('id' => $bid), 1)->row_array();
                            $bName = !empty($bRow['batch_name']) ? trim((string)$bRow['batch_name']) : '';
                            $metaParts = array_values(array_filter(array($bName, $subName, $chapName)));
                            $metaStr = !empty($metaParts) ? (' (' . implode(' • ', $metaParts) . ')') : '';
                            $notifMsg = ($vidTitle !== '' ? ('New Video: ' . $vidTitle) : 'New Video Added') . $metaStr;

                            $student_data = $this->db->query(
                                "SELECT DISTINCT s.id
                                   FROM students s
                              LEFT JOIN sudent_batchs sb ON sb.student_id = s.id AND sb.batch_id = ?
                                  WHERE s.status = 1 AND (s.batch_id = ? OR sb.batch_id = ?)",
                                array($bid, $bid, $bid)
                            )->result_array();
                            foreach ($student_data as $st) {
                                $sid = (int)($st['id'] ?? 0);
                                if ($sid <= 0 || isset($notifiedStudents[$sid])) continue;
                                $notifiedStudents[$sid] = true;
                                $this->db_model->insert_data('notifications', array(
                                    'student_id'        => $sid,
                                    'batch_id'          => (string)$bid,
                                    'notification_type' => 'Video-Lecture',
                                    'msg'               => $notifMsg,
                                    'url'               => 'student/video-lecture',
                                    'time'              => $nowTime,
                                    'seen_by'           => '',
                                ));
                            }
                            $push_url = $url;
                            if ($is_gdrive && $new_vid_id > 0) {
                                if (!isset($this->gdrive_cred_mgr)) {
                                    $this->load->library('GoogleDriveCredentialManager', null, 'gdrive_cred_mgr');
                                }
                                $push_url = $this->gdrive_cred_mgr->buildSignedStreamUrl((int)$data_arr['admin_id'], (int)$new_vid_id, 0, $bid, 7200);
                            }
                            try {
                                $this->push_notification_android_video(
                                    (string)$bid,
                                    $vidTitle !== '' ? $vidTitle : 'New Video Lecture',
                                    'video_lecture',
                                    '',
                                    !empty($match) ? current($match) : (string)$new_vid_id,
                                    $push_url,
                                    (string)($data_arr['video_type'] ?? ''),
                                    $subName,
                                    $chapName,
                                    (string)$subIdInt,
                                    $chapIdStr
                                );
                            } catch (Throwable $e) {
                                log_message('error', 'VideoAjax add_video push failed: ' . $e->getMessage());
                            }
                        }
                    }
                }else{
                    $batch_data=$data_arr['batch'];
                    $id = (int)$data_arr['id'];
                    unset($data_arr['id']);
                    // Preserve original added_at & added_by when editing an existing lecture
                    // so folder chronology and audit timestamps are not destroyed.
                    $data_arr['status'] = 1;
                    $data_arr = $this->security->xss_clean($data_arr);
                        
                    $target_vtype = ($raw_vtype === 'gdrive_enc') ? 'gdrive_enc' : 'gdrive';
                    $update_where = array('id' => $id, 'admin_id' => (int)$data_arr['admin_id']);
                    $ins = $this->db_model->update_data_limit('video_lectures', $is_gdrive ? array_merge($data_arr, array('url' => $gdrive_file_id, 'video_type' => $target_vtype)) : $data_arr, $update_where, 1);
                    if ($ins && $enc_ticket_data) {
                        $this->gdrive_cred_mgr->saveVideoEncryptionKey((int)$id, (int)$data_arr['admin_id'], $enc_ticket_data['key'], $enc_ticket_data['iv'], $enc_orig_mime, $enc_orig_size);
                    }
                    $title =$data_arr['title'];
                    $where ="video_lecture";
                    $url = isset($data_arr['url']) ? (string)$data_arr['url'] : '';
                    $match = array();
                    preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                    $batch_data_id = json_decode($data_arr['batch'], true);
                    if (is_array($batch_data_id)) {
                        for($i=0;$i<count($batch_data_id);$i++){
                             $batch_id = $batch_data_id[$i];
                             $push_url = $url;
                             if ($is_gdrive) {
                                 if (!isset($this->gdrive_cred_mgr)) {
                                     $this->load->library('GoogleDriveCredentialManager', null, 'gdrive_cred_mgr');
                                 }
                                 $push_url = $this->gdrive_cred_mgr->buildSignedStreamUrl((int) $data_arr['admin_id'], (int) $id, 0, (int) $batch_id, 7200);
                             }
                             $this->push_notification_android_video($batch_id,$title,$where,'',!empty($match) ? current($match) : (string)$id,$push_url,$data_arr['video_type']);
                        }
                    }
                }
                
                if($ins==true){
                    $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_video_added_msg'));
                }else{
                    $resp = array('status'=>0);
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            } 
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    // =========================================================================
    //  Function: student_video_progress_ping (extracted from line 8109)
    // =========================================================================
    function student_video_progress_ping(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if($this->session->userdata('role') !== 'student'){
                echo json_encode(array('status'=>0,'msg'=>$this->lang->line('ltr_not_allowed_msg')));
                return;
            }
            $this->load->helper('course_progress');
            course_progress_ensure_schema($this->db);
            $student_id = (int)$this->session->userdata('uid');
            $batch_id = (int)$this->session->userdata('batch_id');
            $video_id = (int)$this->input->post('video_id',TRUE);
            $current_time = (float)$this->input->post('current_time',TRUE);
            $duration = (float)$this->input->post('duration',TRUE);
            $delta_sec = (int)$this->input->post('delta_sec',TRUE);
            if($student_id <= 0 || $batch_id <= 0 || $video_id <= 0){
                echo json_encode(array('status'=>0,'msg'=>'Invalid session'));
                return;
            }
            $stu = $this->db_model->select_data('batch_id','students use index (id)',array('id'=>$student_id),1);
            if(empty($stu)){
                echo json_encode(array('status'=>0,'msg'=>'Invalid student'));
                return;
            }
            $pb = (int)$stu[0]['batch_id'];
            if($pb !== $batch_id){
                $enr = $this->db_model->select_data('id','sudent_batchs',array('student_id'=>$student_id,'batch_id'=>$batch_id),1);
                if(empty($enr)){
                    echo json_encode(array('status'=>0,'msg'=>'Batch mismatch'));
                    return;
                }
            }
            $vid = $this->db_model->select_data('id,batch','video_lectures',array('id'=>$video_id,'status'=>1),1);
            if(empty($vid) || !course_progress_video_belongs_to_batch($vid[0]['batch'], $batch_id)){
                echo json_encode(array('status'=>0,'msg'=>'Invalid video'));
                return;
            }
            $progress_pct = 0;
            if(is_finite($duration) && $duration > 0 && is_finite($current_time) && $current_time >= 0){
                $progress_pct = min(100, round(($current_time / $duration) * 100, 2));
            }
            $completed = ($progress_pct >= 90) ? 1 : 0;
            $existing = $this->db_model->select_data('*','student_video_progress',array('student_id'=>$student_id,'video_lecture_id'=>$video_id,'batch_id'=>$batch_id),1);
            $watch_add = ($delta_sec > 0 && $delta_sec <= 120) ? $delta_sec : 0;
            if(!empty($existing)){
                $prev_pct = (float)$existing[0]['progress_pct'];
                $ws = (int)$existing[0]['watch_seconds'] + $watch_add;
                $new_pct = max($prev_pct, $progress_pct);
                $completed = ($completed || !empty($existing[0]['completed']) || $new_pct >= 90) ? 1 : 0;
                $this->db->where('id',(int)$existing[0]['id'])->update('student_video_progress',array(
                    'progress_pct'=>$new_pct,
                    'watch_seconds'=>$ws,
                    'completed'=>$completed,
                    'updated_at'=>date('Y-m-d H:i:s'),
                ));
            }else{
                $this->db->insert('student_video_progress',array(
                    'student_id'=>$student_id,
                    'video_lecture_id'=>$video_id,
                    'batch_id'=>$batch_id,
                    'progress_pct'=>$progress_pct,
                    'watch_seconds'=>$watch_add,
                    'completed'=>$completed,
                    'updated_at'=>date('Y-m-d H:i:s'),
                ));
            }
            course_progress_recompute_student_batch($this,$student_id,$batch_id);
            echo json_encode(array('status'=>1));
            return;
        }
        echo $this->lang->line('ltr_not_allowed_msg');
    }

    // =========================================================================
    //  Function: push_notification_android_video (extracted from line 10749)
    // =========================================================================
    public function push_notification_android_video($batch_id='', $title='', $where='', $student_id='', $videoId='', $url_video='', $videoType='', $subjectName='', $chapterName='', $subjectId='', $chapterId=''){
        $CI =& get_instance();
        if (!isset($CI->onesignalhelper)) {
            $CI->load->library('OneSignalHelper');
        }

        $batch_name = "";
        $batches = array();
        if(!empty($batch_id)){
            $batches = explode(',', $batch_id);
            $first_batch = trim($batches[0]);
            if($first_batch !== ''){
                $batch_data = current($this->db_model->select_data('batch_name','batches',array('id' => $first_batch),'')); 
                $batch_name = (!empty($batch_data['batch_name'])) ? $batch_data['batch_name'] : "";
            }
        }

        $metaParts = array_values(array_filter(array($batch_name, $subjectName, $chapterName)));
        $pushTitle = "New Video Lecture Added";
        $message = $title . (!empty($metaParts) ? (" (" . implode(" • ", $metaParts) . ")") : "");

        // Prepare Video Data Payload matching AppConsts.java & NotificationHandler.java keys
        $data = array(
            'type'       => ($where === '' || $where === 'videoLecture') ? 'video_lecture' : $where,
            'batch_id'   => (string)$batch_id,
            'batch_name' => (string)$batch_name,
            'video_id'   => (string)$videoId,
            'video_name' => (string)$title,
            'subject'    => (string)$subjectName,
            'subject_id' => (string)$subjectId,
            'chapter'    => (string)$chapterName,
            'chapter_id' => (string)$chapterId,
            'url'        => (string)$url_video,
            'video_type' => (string)$videoType
        );

        if(!empty($batches)){
            $results = array();
            foreach($batches as $bid){
                $bid = trim($bid);
                if($bid !== ''){
                    $results[] = $CI->onesignalhelper->sendToBatch($bid, $pushTitle, $message, $data);
                }
            }
            return !empty($results) ? $results[0] : false;
        }else if(!empty($student_id)){
            return $CI->onesignalhelper->sendToStudents(array($student_id), $pushTitle, $message, $data);
        }else{
            return $CI->onesignalhelper->sendToAll($pushTitle, $message, $data);
        }
    }

    // =========================================================================
    //  Function: test_add_video_notification (extracted from line 10919)
    // =========================================================================
    public function test_add_video_notification() {
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {
            // Only admin
            if($this->session->userdata('role') != 1) {
                die(json_encode(['error' => 'Unauthorized']));
            }

            $test_results = [
                'timestamp' => date('Y-m-d H:i:s'),
                'batch_id' => $this->input->post('batch_id', TRUE),
                'video_id' => $this->input->post('video_id', TRUE)
            ];

            try {
                // Step 1: Check if video exists
                $batch_id = $test_results['batch_id'];
                $video_id = $test_results['video_id'];

                if(empty($batch_id) || empty($video_id)) {
                    die(json_encode(['error' => 'Missing batch_id or video_id']));
                }

                // Step 2: Check video in DB
                $video_data = $this->db_model->select_data('*', 'video_lectures', array('id' => $video_id));
                $test_results['video_found'] = !empty($video_data);
                if(!empty($video_data)) {
                    $test_results['video'] = $video_data[0];
                }

                // Step 3: Check students in batch
                $students = $this->db_model->select_data('id', 'students', array('batch_id' => $batch_id, 'status' => 1));
                $test_results['students_in_batch'] = count($students);
                $test_results['student_ids'] = array_map(function($s) { return (string)$s['id']; }, $students);

                // Step 4: Test notification insert
                $notif_data = [
                    'batch_id' => $batch_id,
                    'notification_type' => 'Test-Video',
                    'msg' => 'Test Notification',
                    'url' => 'test',
                    'time' => date('Y-m-d H:i:s'),
                    'seen_by' => '',
                    'student_id' => 0
                ];
                $insert_result = $this->db_model->insert_data('notifications', $notif_data);
                $test_results['notification_insert_success'] = $insert_result;

                // Step 5: Check notification was saved
                $check_notif = $this->db_model->select_data('id', 'notifications', array('batch_id' => $batch_id), array(1, 0), array('id', 'DESC'));
                $test_results['notification_in_db'] = !empty($check_notif);

                // Step 6: Test OneSignal
                $this->load->library('OneSignalHelper');
                
                $data = [
                    'type' => 'test_video',
                    'batch_id' => $batch_id,
                    'video_id' => $video_id
                ];

                $onesignal_result = $this->onesignalhelper->sendToBatch(
                    $batch_id,
                    'TEST: Video Added',
                    'This is a test notification',
                    $data
                );

                $test_results['onesignal_call'] = [
                    'success' => $onesignal_result['success'],
                    'http_code' => $onesignal_result['http_code'],
                    'recipients' => isset($onesignal_result['response']['recipients']) ? $onesignal_result['response']['recipients'] : 'N/A',
                    'errors' => isset($onesignal_result['errors']) ? $onesignal_result['errors'] : 'None'
                ];

                log_message('info', 'TEST VIDEO NOTIFICATION: ' . json_encode($test_results));

                die(json_encode([
                    'status' => 'success',
                    'debug' => $test_results
                ]));

            } catch(Exception $e) {
                log_message('error', 'Test notification error: ' . $e->getMessage());
                die(json_encode([
                    'error' => $e->getMessage(),
                    'debug' => $test_results
                ]));
            }
        }
    }

    // =========================================================================
    //  Function: paidPreviewVideo (extracted from line 13378)
    // =========================================================================
    function paidPreviewVideo(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $data= json_decode($this->input->post('ids',TRUE));
            $table= $this->input->post('table_name',TRUE);
            $column= $this->input->post('column',TRUE);
            for($i=0;$i<count($data);$i++){
                $id = $data[$i];
                //$this->db_model->delete_data($table,array($column=>$id));
                $data_arr =array('preview_type'=>'not_preview');
                $data_arr = $this->security->xss_clean($data_arr);
                $this->db_model->update_data_limit($table,$data_arr,array('id'=>$id));
            }
            $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_updated_msg'));
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    // =========================================================================
    //  Function: freePreviewVideo (extracted from line 13397)
    // =========================================================================
    function freePreviewVideo(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $data= json_decode($this->input->post('ids',TRUE));
            $table= $this->input->post('table_name',TRUE);
            $column= $this->input->post('column',TRUE);
            for($i=0;$i<count($data);$i++){
                $id = $data[$i];
                //$this->db_model->delete_data($table,array($column=>$id));
                $data_arr =array('preview_type'=>'preview');
                $data_arr = $this->security->xss_clean($data_arr);
                $this->db_model->update_data_limit($table,$data_arr,array('id'=>$id));
            }
            $resp = array('status'=>1,'msg'=>$this->lang->line('ltr_updated_msg'));
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    // =========================================================================
    //  Function: send_video_notification (extracted from line 15214)
    // =========================================================================
    public function send_video_notification() {
        $this->load->library('OneSignalHelper');
        
        $batch_id = $this->input->post('batch_id');
        $video_title = $this->input->post('video_title');
        $subject = $this->input->post('subject');
        $chapter = $this->input->post('chapter');
        $video_id = $this->input->post('video_id');
        
        $result = $this->onesignalhelper->sendNewVideoNotification(
            $batch_id,
            $video_title,
            $subject,
            $chapter,
            $video_id
        );
        
        echo json_encode($result);
    }

} // End class VideoAjax

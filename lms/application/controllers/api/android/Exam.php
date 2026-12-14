<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Exam extends CI_Controller {

    function __construct()
    {
         error_reporting(0);
        parent::__construct();
        $timezoneDB = $this->db_model->select_data('timezone','site_details',array('id'=>1));
        if(isset($timezoneDB[0]['timezone']) && !empty($timezoneDB[0]['timezone'])){
            date_default_timezone_set($timezoneDB[0]['timezone']);
        }
		
		$this->load->helper('language');
		$this->lang->load('english_lang', 'english');
        $this->load->model('Device_model');

        $this->enforce_student_access();
    }

    private function enforce_student_access(){
        $data = $_REQUEST;
        $student_id = '';
        if(isset($data['student_id'])){
            $student_id = trim($data['student_id']);
        }else if(isset($data['uid'])){
            $student_id = trim($data['uid']);
        }else if(isset($data['user_id'])){
            $student_id = trim($data['user_id']);
        }
        if($student_id === ''){
            echo json_encode(array('status'=>'false','msg'=>'Authentication required.'));
            exit;
        }
        $student = $this->db_model->select_data('id,status,login_status,token,token_hash,app_version','students use index (id)',array('id'=>$student_id),1);
        if(empty($student) || $student[0]['status'] != '1'){
            echo json_encode(array('status'=>'false','msg'=>$this->lang->line('ltr_contact_to_admin_msg')));
            exit;
        }
        if((int)$student[0]['login_status'] !== 1){
            echo json_encode(array('status'=>'false','msg'=>$this->lang->line('ltr_logout')));
            exit;
        }
        
        // Security: IDOR Protection. Validate per-device token (supports single/dual/multi_login).
        // Temporary compatibility for older pre-v47 Android apps that omit token on exam endpoints.
        $token = isset($data['token']) ? trim($data['token']) : '';
        $token_hash = isset($student[0]['token_hash']) ? (string)$student[0]['token_hash'] : '';
        $legacy_token = (string)$student[0]['token'];
        $app_ver = (int)($student[0]['app_version'] ?? 0);
        $is_legacy_app = ($app_ver < 47);

        $valid_token = ($token !== '' && isset($this->Device_model) && method_exists($this->Device_model, 'validate_student_token'))
            ? $this->Device_model->validate_student_token((int)$student_id, $token, 0, $token_hash, $legacy_token)
            : ($token !== '' && ($token_hash !== '' ? hash_equals($token_hash, hash('sha256', $token)) : ($legacy_token !== '' && hash_equals($legacy_token, $token))));
        if(!$valid_token && !$is_legacy_app){
            echo json_encode(array('status'=>'false','msg'=>$this->lang->line('ltr_logout')));
            exit;
        }
        if($token !== '' && $valid_token && $token_hash === ''){
            $this->db->where('id', (int)$student_id)->update('students', array('token_hash' => hash('sha256', $token), 'token' => ''));
        }
    }
 
    function general_settings($key_text=''){
        $data = $this->db_model->select_data('*','general_settings',array('key_text'=>$key_text),1);
        return $data[0]['velue_text'];
    }

    private function get_student_batch_ids($student_id = 0){
        $student_id = (int)$student_id;
        if($student_id <= 0){
            return array();
        }
        $rows = $this->db_model->select_data('batch_id','sudent_batchs',array('student_id'=>$student_id));
        $batch_ids = array();
        if(!empty($rows)){
            foreach($rows as $row){
                $batch_ids[] = (int)$row['batch_id'];
            }
        }
        return array_values(array_unique(array_filter($batch_ids)));
    }

    /** @deprecated Subjective tests removed; MCQ only. */
    function subjective_tests(){
        echo json_encode(array(
            'status'=>'true',
            'msg'=>$this->lang->line('ltr_record_fetch'),
            'examPaper'=>array(),
            'mockInfo'=>'false'
        ));
    }

    function subjective_test_details(){
        echo json_encode(array('status'=>'false','msg'=>'Written subjective tests are no longer available. Use MCQ tests in the app.'));
    }

    function submit_subjective_answer(){
        echo json_encode(array('status'=>'false','msg'=>'Written subjective tests are no longer available.'));
    }

    function exam_paper(){
        $data = $_REQUEST;
        $this->load->helper('test_platform');
        nexedu_test_platform_ensure_schema($this->db);
      
        if(isset($data['exam_type']) && isset($data['batch_id']) && isset($data['admin_id']) && isset($data['student_id'])){
            $exam_type = $data['exam_type'];
            $batch_id = $data['batch_id'];
            $admin_id = $data['admin_id'];
            $student_id = $data['student_id'];
            
            if($exam_type == 'practice'){
                if(!empty($data['student_id'])){
                $this->viewNotificationStatus($data['student_id'],'practicePaper');
                 }
                $this->load->helper('exam_batch');
                exam_batch_ensure_schema($this->db);
                $b_in = (int)$batch_id;
                $vis = exam_sql_visible_for_batches('e', (string)$b_in);
                $examPaper = $this->db_model->custom_slect_query('SELECT e.id,e.name,e.time_duration as timeDuration,e.total_question as totalQuestion,"practice" AS examType,e.total_marks as Total,e.marking_parcent as negetive,e.folder_id,e.max_attempts as maxAttempts,e.shuffle_options as shuffleOptions,e.show_exam_review as showExamReview,e.passing_percent as passingPercent FROM exams e WHERE e.type=2 AND e.status=1 AND '.$vis.' ORDER BY e.id DESC');
                $tfolders = $this->db_model->custom_slect_query("SELECT * FROM test_folders WHERE batch_id = ".(int)$batch_id." AND exam_type = 2 ORDER BY (parent_id IS NULL) DESC, parent_id ASC, sort_order ASC, id ASC");
                if(!empty($examPaper)){
                    foreach($examPaper as $k=>$exam){
                        $attempt = $this->db_model->select_data('id,percentage,submit_time,date,attempted_question','practice_result use index (id)',array('student_id'=>$student_id,'paper_id'=>$exam['id']),1,array('id','desc'));
                        $examPaper[$k]['hasAttempt'] = (!empty($attempt)) ? '1' : '0';
                        $pr_done = (int)$this->db_model->countAll('practice_result', array('student_id'=>$student_id,'paper_id'=>$exam['id']));
                        $maxAt = isset($exam['maxAttempts']) && $exam['maxAttempts'] !== '' && $exam['maxAttempts'] !== null ? (int)$exam['maxAttempts'] : 0;
                        $examPaper[$k]['canAttempt'] = ($maxAt > 0 && $pr_done >= $maxAt) ? '0' : '1';
                        $examPaper[$k]['latestPercentage'] = (!empty($attempt) ? $attempt[0]['percentage'] : '');
                        $examPaper[$k]['latestAttemptedQuestion'] = (!empty($attempt) ? $attempt[0]['attempted_question'] : '');
                        $examPaper[$k]['latestSubmitDate'] = (!empty($attempt) ? $attempt[0]['date'] : '');
                        $examPaper[$k]['latestSubmitTime'] = (!empty($attempt) ? $attempt[0]['submit_time'] : '');
                    }
                    $arr = array(
                        'status'=>'true',
                        'msg'=>$this->lang->line('ltr_record_fetch'),
                        'examPaper'=>$examPaper,
                        'mockInfo'=>'false',
                        'testFolders'=>($tfolders ? $tfolders : array())
                    );
                }else{
                    $arr 	=	array(
                        'status'=>'false',
                        'msg'=>$this->lang->line('ltr_no_record_msg'),
                        'testFolders'=>($tfolders ? $tfolders : array())
                    );
                }
            }else if($exam_type == 'mock_test'){  
                
                if(!empty($data['student_id'])){
                $this->viewNotificationStatus($data['student_id'],'mockPaper');
                 }
                $str_date =	strtotime(date("d-M-Y"));
                $datesss = date('Y-m-d');
                $dateTimeee = date('Y-m-d H:i:s');  
                
                $this->load->helper('exam_batch');
                exam_batch_ensure_schema($this->db);
                $b_in = (int)$batch_id;
                $vis = exam_sql_visible_for_batches('e', (string)$b_in);
                $examPaper = $this->db_model->custom_slect_query('SELECT e.id,e.name,e.time_duration as timeDuration,e.total_question as totalQuestion,e.mock_sheduled_date as mockSheduledDate,e.mock_sheduled_time as mockSheduledTime,e.total_marks as Total,e.marking_parcent as negetive,e.folder_id,e.max_attempts as maxAttempts,e.shuffle_options as shuffleOptions,e.show_exam_review as showExamReview,e.passing_percent as passingPercent FROM exams e WHERE e.type = 1 AND e.status = 1 AND '.$vis.' ORDER BY e.id DESC');
                $tfolders = $this->db_model->custom_slect_query("SELECT * FROM test_folders WHERE batch_id = ".(int)$batch_id." AND exam_type = 1 ORDER BY (parent_id IS NULL) DESC, parent_id ASC, sort_order ASC, id ASC");
              
                $newexampaper = array();          
                if(!empty($examPaper)){
                    foreach($examPaper as $exam){
                        $scheduled_time = $exam['mockSheduledDate'].' '.$exam['mockSheduledTime'];
                        $minutes_to_add = $exam['timeDuration'];
                        $time = new DateTime($scheduled_time);
                        $time->add(new DateInterval('PT' . $minutes_to_add . 'M'));
                        $stamp = $time->format('Y-m-d H:i');
                        $paperstatus = $this->db_model->select_data('id,percentage,submit_time,date,attempted_question','mock_result use index (id)',array('student_id' => $student_id,'paper_id' => $exam['id']),1,array('id','desc'));

                        $exam['currentTime'] = date('Y-m-d H:i:s');
                        $exam['examType'] = "mock_test";
                        $exam['hasAttempt'] = (!empty($paperstatus)) ? '1' : '0';
                        $exam['latestPercentage'] = (!empty($paperstatus) ? $paperstatus[0]['percentage'] : '');
                        $exam['latestAttemptedQuestion'] = (!empty($paperstatus) ? $paperstatus[0]['attempted_question'] : '');
                        $exam['latestSubmitDate'] = (!empty($paperstatus) ? $paperstatus[0]['date'] : '');
                        $exam['latestSubmitTime'] = (!empty($paperstatus) ? $paperstatus[0]['submit_time'] : '');

                        // Mock test can be attempted once and only while active window is open.
                        if(!empty($paperstatus)){
                            $exam['canAttempt'] = '0';
                        }else if($stamp >= date('Y-m-d H:i')){
                            $exam['canAttempt'] = '1';
                        }else{
                            $exam['canAttempt'] = '0';
                        }

                        array_push($newexampaper,$exam);
                    }

                    if(!empty($newexampaper)){
                        $arr = array(
                            'status' => 'true',
                            'msg' => $this->lang->line('ltr_record_fetch'),
                            'examPaper' => $newexampaper,
                            'mockInfo' => 'true',
                            'serverTime' => date('Y-m-d H:i:s'),
                            'testFolders'=>($tfolders ? $tfolders : array())
                        );
                    }else{
                        $arr = array(
                            'status'=>'false',
                            'testFolders'=>($tfolders ? $tfolders : array())
                        );
                    }
                }else{
                    $arr = array(
                        'status'=>'false',
                        'msg'=>$this->lang->line('ltr_no_record_msg'),
                        'testFolders'=>($tfolders ? $tfolders : array())
                    );
                }
            }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg'),
            );
        }
        echo json_encode($arr);
    }

    function get_exam_paper(){
        $data = $_REQUEST;
            if(isset($data['paper_id']) && isset($data['admin_id'])){
            $paper_id = $data['paper_id'];
            $admin_id = $data['admin_id'];
            $this->load->helper('exam_sections');
            exam_sections_ensure_schema($this->db);
            $paperDetails = $this->db_model->select_data('id,admin_id as adminId, name,type,format,batch_id as batchId,total_question as totalQuestion, time_duration as timeDuration,question_ids as questionIds,sections_json as sectionsJson,mock_sheduled_date as mockSheduledDate,mock_sheduled_time as mockSheduledTime,status,added_by as addedBy,added_at as addedAt','exams use index (id)',array('id'=>$paper_id),1);
            if(!empty($paperDetails)){
                $this->load->helper('exam_batch');
                exam_batch_ensure_schema($this->db);
                $ebrows = $this->db_model->select_data('batch_id','exam_batches',array('exam_id'=>(int)$paper_id));
                $batchIds = array();
                if(!empty($ebrows)){
                    foreach($ebrows as $er){
                        $batchIds[] = (int)$er['batch_id'];
                    }
                }
                if(empty($batchIds) && isset($paperDetails[0]['batchId']) && (int)$paperDetails[0]['batchId'] > 0){
                    $batchIds[] = (int)$paperDetails[0]['batchId'];
                }
                $paperDetails[0]['batchIds'] = $batchIds;
                $time =$paperDetails[0]['timeDuration'];
                if((strtotime($paperDetails[0]['mockSheduledDate'])<=strtotime(date('Y-m-d'))) && $paperDetails[0]['type']==1 && (strtotime(date('H:i:s')) >= strtotime('+'.$time. 'minutes', strtotime($paperDetails[0]['mockSheduledTime'])))){
                    $arr = array(
                            'status'=>'false',
                            'msg'=>$this->lang->line('ltr_exam_over'),
                            );
                    echo json_encode($arr);
                    die();
                }
                $questions = json_decode($paperDetails[0]['questionIds'],true);
                if(!empty($questions)){
                    $sections_raw = isset($paperDetails[0]['sectionsJson']) ? $paperDetails[0]['sectionsJson'] : '';
                    $pack = exam_sections_flatten_questions($this->db_model, $questions, $sections_raw, (int)$paperDetails[0]['format'], $this);
                    $questionData = $pack['questions'];
                    if($paperDetails[0]['totalQuestion'] != count($questionData)){
                        $this->db_model->update_data_limit('exams',array('total_question' => count($questionData)),array('id'=>$paper_id),1);
                        $paperDetails[0]['totalQuestion'] = count($questionData);
                        
                    }

                    $cleanQ = array_values($questionData);
                    foreach ($cleanQ as &$cq) {
                        if (is_array($cq)) unset($cq['answer']);
                    }
                    unset($cq);
                    $paperDetails[0]['questionDetails'] = $cleanQ;
                    $paperDetails[0]['sectionMarkers'] = isset($pack['sectionMarkers']) ? $pack['sectionMarkers'] : array();
                    $arr = array(
                        'status'=>'true',
                        'currentTime' => date('h:i:s A'),
                        'msg'=>$this->lang->line('ltr_question_fetch'),
                        'totalExamData'=>$paperDetails
                    );
                }else{
                    $arr =	array(
                        'status'=>'true',
                        'msg'=>$this->lang->line('ltr_question_no')
                    );
                }
            }else{
                $arr =	array(
                        'status'=>'true',
                        'msg'=>$this->lang->line('ltr_no_record_msg')
                    );
            }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg'),
            );
        }
		echo json_encode($arr);
    }
    
    function shuffle_array($array) {
        $keys = array_keys($array);

        shuffle($keys);

        foreach($keys as $key) {
            $new[$key] = $array[$key];
        }

        return $new;
    }

    function exam_result(){
        $data = $_REQUEST;
        if(isset($data['exam_type']) && isset($data['admin_id']) && isset($data['student_id']) && isset($data['batch_id'])){
            $exam_type = $data['exam_type'];
            $admin_id = $data['admin_id'];
            $student_id = $data['student_id'];
            $batch_id = $data['batch_id'];
            $currnt_mnth                 =   date('m');
            $currnt_yrs                  =   date('y');
             if($exam_type == 'practice'){
                $table = 'practice_result';
             }else{
                $table = 'mock_result';  
             }
            if(isset($data['month']) && isset($data['year']) && !empty($data['month']) && !empty($data['year'])){
                $year = $data['year'];
                $month = $data['month'];  
                $datefiltr = $year.'-'.$month;
                $like = array($table.'.date',$datefiltr); 
                
            }else{
                $datefiltr = $currnt_yrs.'-'.$currnt_mnth;
                $like = array($table.'.date',$datefiltr);  
            }

            if($exam_type == 'practice'){
                $like1 = array('date(added_at)',$datefiltr);  
                $new_condition= array('type'=>2,'batch_id'=>$batch_id);
            }else{
                $like1 = array('mock_sheduled_date',$datefiltr); 
                $adm_id = $this->db_model->select_data('admin_id', 'exams use index (id)',array('type'=>1,'batch_id'=>$data['batch_id']));
         
                $new_condition=array("admin_id"=>$adm_id[0]['admin_id'],'type'=>1,'concat(mock_sheduled_date ," ",mock_sheduled_time)<=' => date('Y-m-d H:i:s'),'batch_id'=>$batch_id);
            } 
           $exam_Data = $this->db_model->select_data('*', 'exams use index (id)',$new_condition,'',array('id','ASC'),$like1);
     
           if(!empty($exam_Data)){
           foreach($exam_Data as $exams){
            $result_data = $this->db_model->select_data($table.'.*,exams.total_marks as paperTotalMarks,exams.marking_parcent', $table.' use index (id)',array($table.'.student_id'=>$student_id,$table.'.paper_id'=>$exams['id']),'',array('id','desc'),$like,array('exams','exams.id='.$table.'.paper_id'));
            if(!empty($result_data)){
                foreach($result_data as $result){
                    $attemptedQuestion = json_decode($result['question_answer'],true);
                    $rightCount = 0;
                    $wrongCount = 0;
                   
                        foreach($attemptedQuestion as $key=>$value){
                            $right_ansrs = $this->db_model->select_data('id,answer', 'questions use index (id)',array('id'=>$key));
                            if(($key == $right_ansrs[0]['id']) && ($value == $right_ansrs[0]['answer'])){
                                $rightCount++;
                            }else{
                                $wrongCount++;
                            }
                          
                        }
                  
                   if($result_data[0]['marking_parcent']==0){
                     $total_score = $rightCount;
                    }else if($result_data[0]['marking_parcent']!=0){
                     $per = $wrongCount*$result_data[0]['marking_parcent'];
                     $total_score = ($rightCount -$per);
                    }
                    $time_taken = '';
                    if($result['start_time']!="" || $result['submit_time']!=""){
                        $stime=strtotime($result['start_time']);
                        $etime=strtotime($result['submit_time']);
                        $elapsed = $etime - $stime;
                        $time_taken = gmdate("H:i:s", $elapsed);
                    }
                   
                    $dataarray[] = array(
                        'resultId' => $result['id'],
                        'paperId' => $result['paper_id'],
                        'paperName' => $result['paper_name'],
                        'date' => date('d-m-Y',strtotime($result['date'])),
                        'startTime' => date('h:i A',strtotime($result['start_time'])),
                        'submitTime' => date('h:i A',strtotime($result['submit_time'])),
                        'totalQuestion' => $result['total_question'],
                        'attemptedQuestion' => $result['attempted_question'],
                        'totalTime' => gmdate("H:i", $result['time_duration']*60),
                        'timeTaken' => $time_taken,
                        'rightAns' => $rightCount,
                        'percentage' => $result['percentage'],
                        'totalScore'=>$total_score,
                        'scheduleTime' => date('h:i A',strtotime($exams['mock_sheduled_time'])),
                        'paperTotalMarks'=>$result['paperTotalMarks'],
                        'paperNegetiveMarks'=>$result['marking_parcent'],
                    ); 
					
                }
 
                $arr = array(
                    'status'=>'true',
                    'msg'=>$this->lang->line('ltr_record_fetch'),
                    'resultData'=>$dataarray
                );
		  //  echo json_encode($arr);
            }else{
                if($exam_type == 'practice'){
                   $dataarray=array(); 
                }else{
                    //$mock_dayTime = strtotime($exams['mock_sheduled_date']." ".$exams['mock_sheduled_time']);
                    $mock_dayTime = strtotime($exams['mock_sheduled_date']." ".$exams['mock_sheduled_time'])+(60*$exams['time_duration']);
                  
                     $curentDayTime =strtotime(date('Y-m-d H:i:s'));
                    if($mock_dayTime>=$curentDayTime){
                        $dataarray=array(); 
                    }else{ 
                        $dataarray[] = array(
                                'resultId' => '0', 
                                'paperId' => $exams['id'],
                                'paperName' =>$exams['name'],
                                'date' => ($exams['type']==1)?date('d-m-Y',strtotime($exams['mock_sheduled_date'])):date('d-m-Y',strtotime($exams['added_at'])),
                                'startTime' => '',
                                'submitTime' => '',
                                'totalQuestion' => $exams['total_question'],
                                'attemptedQuestion' => '0',
                                'totalTime' =>'0',
                                'timeTaken' =>'0',
                                'rightAns' => 0,
                                'percentage' => '0',
                                'totalScore'=>0,
                                'scheduleTime' => date('h:i A',strtotime($exams['mock_sheduled_time'])),
                                'paperTotalMarks'=>$result['paperTotalMarks'],
                                'paperNegetiveMarks'=>$result['marking_parcent'],
                            ); 
                    }
                }
                $arr = array(
                    'status'=>'true',
                    'msg'=>$this->lang->line('ltr_record_fetch'),
                    'resultData'=>$dataarray
                );
                // echo json_encode($arr);
            }
           }
           }else{
                    $arr=	array(
                        'status'=>'false',
                        'msg'=>$this->lang->line('ltr_no_record_msg'),
                    );
                // echo json_encode($arr);
           }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg'),
            );
            
        }
         echo json_encode($arr);
        
    }
    
    function view_ans_sheet(){
        $data = $_REQUEST;
        if(isset($data['exam_type']) && isset($data['result_id'])){
            $paper_type = $data['exam_type'];
            $result_id = $data['result_id'];
            if($paper_type == 'practice'){
                $type = 2;
                $table = 'practice_result';
            }else{
                $type = 1;
                $table = 'mock_result';
            }
             
            $result_details = $this->db_model->select_data("$table.id,$table.admin_id as adminId,$table.student_id as studentId,$table.paper_id as paperId,$table.paper_name as paperName,$table.date,$table.start_time as startTime,$table.submit_time as submitTime,$table.total_question as totalQuestion,$table.time_duration as timeDuration,$table.attempted_question as attemptedQuestion, $table.question_answer as questionAnswer,$table.percentage, $table.added_on as addedOn,exams.question_ids as questionIds",$table.' use index (id)',array("$table.id"=>$result_id),1,'','',array('exams',"exams.id = $table.paper_id",'LEFT'));
           //echo $this->db->last_query();
            if(!empty($result_details)){
                $results = $result_details[0];
                $allQuestionArr = json_decode($results['questionIds'],true);
                $allQuestions = implode(',',$allQuestionArr);
                $questionLists = $this->db_model->select_data('id,question,answer,options', 'questions use index (id)','id in ('.$allQuestions.')');
                $attemptedQuestion = json_decode($results['questionAnswer'],true);
                $results['allQuestions'] = $questionLists;
                $i = 0;
                foreach($results['allQuestions'] as $quest){
                    $ansCheck = array($quest['id']=>$quest['answer']);
                    $optionArr = json_decode($quest['options'],true);
                    if(!array_key_exists($quest['id'],$attemptedQuestion)){
                        $results['allQuestions'][$i]['studentAnswer'] = '';
                        $results['allQuestions'][$i]['rightAnswer'] = 'notattempt';
                    }else if($attemptedQuestion[$quest['id']] != $quest['answer']){
                        $results['allQuestions'][$i]['studentAnswer'] = $attemptedQuestion[$quest['id']];
                        $results['allQuestions'][$i]['rightAnswer'] = 'wrong';
                    }else{
                        $results['allQuestions'][$i]['studentAnswer'] = $attemptedQuestion[$quest['id']];
                        $results['allQuestions'][$i]['rightAnswer'] = 'right';
                    }
                    $i++;
                }
               
                $arr = array(
                    'status'=>'true',
                    'resultData'=>$results,
                    'msg'=>$this->lang->line('ltr_record_fetch'),
                );
            }else{
                $result_details = $this->db_model->select_data("*",'exams use index (id)',array("id"=>$data['paper_id']),1,'','');
                $results['id']=0;
                $results['adminId']=$result_details[0]['admin_id'];
                $results['studentId']=0;
                $results['paperId']=$result_details[0]['id'];
                $results['paperName']=$result_details[0]['name'];
                $results['date']='';
                $results['startTime']=0;
                $results['submitTime']=0;
                $results['totalQuestion']=$result_details[0]['total_question'];
                $results['timeDuration']=0;
                $results['attemptedQuestion']=0;
                $results['questionAnswer']="";
                $results['percentage']=0;
                $results['addedOn']=$result_details[0]['added_at'];
                $results['questionIds']=$result_details[0]['question_ids'];
                $allQuestionArr = json_decode($results['questionIds'],true);
                $allQuestions = implode(',',$allQuestionArr);
                $questionLists = $this->db_model->select_data('id,question,answer,options,"notattempt" as rightAnswer,"" as studentAnswer', 'questions use index (id)','id in ('.$allQuestions.')');
                $attemptedQuestion = json_decode($results['questionAnswer'],true);
                $results['allQuestions'] = $questionLists;
                $arr = array(
                    'status'=>'true',
                    'resultData'=>$results,
                    'msg'=>$this->lang->line('ltr_record_fetch'),
                );
            } 
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg'),
            );
        }
        echo json_encode($arr);
    }

    // function submit_paper(){
    //     $data = $_REQUEST;

    //     if(isset($data['exam_type']) && isset($data['admin_id']) && isset($data['student_id']) && isset($data['question_answer']) && isset($data['paper_id']) && isset($data['paper_name']) && isset($data['total_question']) && isset($data['start_time']) && isset($data['time_duration'])){
    //       $this->db_model->insert_data('temp_data',array('temp'=>json_encode($data)));
    //         $paper_type = $data['exam_type'];
    //         $admin_id = $data['admin_id'];
    //         $student_id = $data['student_id'];
    //         $date = date('Y-m-d');
    //         $question_answer = $data['question_answer'];
    //         $attempted_question = count(json_decode($data['question_answer'],true));
            
    //         $paper_id = $data['paper_id'];
    //         $paper_name = $data['paper_name'];
    //         $total_question = $data['total_question'];
    //         $start_time = date('H:i', strtotime($data['start_time']));
    //         $submit_time = date('H:i');
    //         $time_duration = $data['time_duration'];
    //         $attemptedQuestion = json_decode($question_answer,true);
    //                 $rightCount = 0;
    //                 $wrongCount = 0;
    //                 $c = 0;
    //                     foreach($attemptedQuestion as $key=>$value){
    //                         $right_ansrs = $this->db_model->select_data('id,answer', 'questions use index (id)',array('id'=>$key));
    //                         if(($key == $right_ansrs[0]['id']) && ($value == $right_ansrs[0]['answer'])){
    //                             $rightCount++;
    //                         }else{
    //                             $wrongCount++;
    //                         }
    //                         $c++;
    //                     }
                  
        
    //                 $total_score = ($rightCount - ($wrongCount*0.25));
    //                 $percData = ($total_score*100)/$total_question;
    //                 if($percData < 0){
				// 		$percentage = 0;
				// 	}else{
				// 		$percentage = $percData;
				// 	}
    //             $adm_id = $this->db_model->select_data('admin_id,id','exams use index (id)',array('name'=>$data['paper_name']));
                  
    //         $data_arr =	array(
    //             'admin_id'=>$adm_id[0]['admin_id'],
    //             'student_id'=>$student_id,
    //             'paper_id'=> $adm_id[0]['id'],
    //             'paper_name'=>$paper_name,
    //             'date'=>$date,
    //             'start_time'=>$start_time,
    //             'submit_time'=>$submit_time,
    //             'total_question'=>$total_question,
    //             'time_duration'=>$time_duration,
    //             'attempted_question'=>$attempted_question, 
    //             'question_answer'=>$question_answer,
    //             'percentage'=>number_format($percentage, 2, '.', '')
    //         );
    
    //         if($paper_type=='practice'){
    //             $table = 'practice_result';
    //             $prevdata = array();
    //         }else{
    //             $table = 'mock_result';
    //             $prevdata = $this->db_model->select_data('id','mock_result use index (id)',array('student_id'=>$student_id,'admin_id'=>$admin_id,'paper_id'=>$paper_id),1);
    //         }
   
    //         if(empty($prevdata)){
    //             $ins = $this->db_model->insert_data($table,$data_arr);
    //             if(!empty($ins)){
    //                 $time_taken = '';
    //                 if($start_time!="" || $submit_time!=""){
    //                     $stime=strtotime($start_time);
    //                     $etime=strtotime($submit_time);
    //                     $elapsed = $etime - $stime;
    //                     $time_taken = gmdate("H:i", $elapsed);
    //                 } 
    
    //                 $arr = array(
    //                     'status'=>'true',
    //                     'msg'=>$this->lang->line('ltr_paper_submitted'),
    //                     'totalQuestion'=>$total_question,
    //                     'totalAttempt'=>$attempted_question,
    //                     'attemptQuestion'=>$attempted_question,
    //                     'correctAns'=>$rightCount,
    //                     'wrongAns'=>$wrongCount,
    //                     'totalScore'=>number_format($total_score, 2, '.', ''),
    //                     'percentage'=>number_format($percentage, 2, '.', ''),
    //                     'startTime'=>$start_time,
    //                     'submitTime'=>$submit_time,
    //                     'date'=>$date,
    //                     'timeTaken'=>$time_taken
    //                 );
    //             }else{
    //                 $arr = array(
    //                     'status'=>'false'
    //                 );
    //             }
    //         }else{
    //             $arr = array('status'=>'false','msg'=>$this->lang->line('ltr_paper_this_test'));
    //         }
    //     }else{
    //         $arr = array(
    //             'status'=>'false',
    //             'msg'=>$this->lang->line('ltr_missing_parameters_msg'),
    //         );
    //     }
    //     echo json_encode($arr);
    // }
        function submit_paper(){
        $data = $_REQUEST;

        if(isset($data['exam_type']) && isset($data['admin_id']) && isset($data['student_id']) && isset($data['question_answer']) && isset($data['paper_id']) && isset($data['paper_name']) && isset($data['total_question']) && isset($data['start_time']) && isset($data['time_duration'])){
           // Do not retain answer payloads in temp_data. The normal attempt
           // persistence below remains the single source of exam records.
            $paper_type = $data['exam_type'];
            $admin_id = $data['admin_id'];
            $student_id = $data['student_id'];
            $date = date('Y-m-d');
            $question_answer = $data['question_answer'];
            $attempted_question = count(json_decode($data['question_answer'],true));
            
            $paper_id = $data['paper_id'];
            $paper_name = $data['paper_name'];
            $total_question = $data['total_question'];
            $start_time = date('H:i:s', strtotime($data['start_time']));
            $submit_time = date('H:i:s');
            $time_duration = $data['time_duration'];
            $adm_id = $this->db_model->select_data('*','exams use index (id)',array('name'=>$data['paper_name']));
        
            $attemptedQuestion = json_decode($question_answer,true);
            
                    $rightCount = 0;
                    $wrongCount = 0;
                    $c = 0;
                        foreach($attemptedQuestion as $key=>$value){
                           
                            $right_ansrs = $this->db_model->select_data('id,answer', 'questions use index (id)',array('id'=>$key));
                            if(($key == $right_ansrs[0]['id']) && ($value == $right_ansrs[0]['answer'])){
                                $rightCount++;
                            }else{
                                $wrongCount++;
                            }
                            $c++;
                        }
                        
             
                if($adm_id[0]['marking_parcent']==0){
                    $total_score = ($rightCount )/$adm_id[0]['total_question'];
                }else if($adm_id[0]['marking_parcent']!=0){
                    $per = $wrongCount*$adm_id[0]['marking_parcent'];
                    $total_score = ($rightCount -$per)/$adm_id[0]['total_question'];
                }
          
          
                 $percent = $total_score*100;
                 if($percent<0){
                     $percentage = 0;
                 }else{
                     $percentage =$percent;
                 }
         
                $data_arr =	array(
                    // 'admin_id'=>$admin_id,
                    'admin_id'=>$adm_id[0]['admin_id'],
                    'student_id'=>$student_id,
                    'paper_id'=>$paper_id,
                    'paper_name'=>$paper_name,
                    'date'=>$date,
                    'start_time'=>$start_time,
                    'submit_time'=>$submit_time,
                    'total_question'=>$total_question,
                    'time_duration'=>$time_duration,
                    'attempted_question'=>$attempted_question, 
                    'question_answer'=>$question_answer,
                    'percentage'=>number_format($percentage, 2, '.', '')
                );
      
            if($paper_type=='practice'){
                $table = 'practice_result';
                $prevdata = array();
            }else{
                $table = 'mock_result';
                $prevdata = $this->db_model->select_data('id','mock_result use index (id)',array('student_id'=>$student_id,'admin_id'=>$admin_id,'paper_id'=>$paper_id),1);
            }
   
            if(empty($prevdata)){
               
                $ins = $this->db_model->insert_data($table,$data_arr);
                if(!empty($ins)){
                    if($table === 'mock_result'){
                        $this->load->helper('course_progress');
                        course_progress_ensure_schema($this->db);
                        $strow = $this->db_model->select_data('batch_id','students use index (id)',array('id'=>$student_id),1);
                        if(!empty($strow)){
                            course_progress_recompute_student_batch($this,(int)$student_id,(int)$strow[0]['batch_id']);
                        }
                    }
                    $time_taken = '';
                    if($start_time!="" || $submit_time!=""){
                        $stime=strtotime($start_time);
                        $etime=strtotime($submit_time);
                        $elapsed = $etime - $stime;
                        $time_taken = gmdate("H:i:s", $elapsed);
                    } 
    
                    $this->load->helper('exam_leaderboard');
                    $lb_type = ($paper_type == 'practice') ? 2 : 1;
                    if(!empty($adm_id[0]['type'])){
                        $lb_type = (int)$adm_id[0]['type'];
                    }
                    $lb_pack = nexedu_mcqp_leaderboard_with_user($this->db_model, (int)$paper_id, $lb_type, (int)$student_id, 5);
                    $top_rows = isset($lb_pack['top_rows']) ? $lb_pack['top_rows'] : array();
                    $topScorers = array();
                    foreach($top_rows as $ti => $tr){
                        $topScorers[] = array(
                            'rank'=>(string)($ti + 1),
                            'name'=>isset($tr['student_name']) ? $tr['student_name'] : '',
                            'percentage'=>isset($tr['percentage']) ? number_format((float)$tr['percentage'], 2, '.', '') : '0.00',
                        );
                    }
                    $arr = array(
                        'status'=>'true',
                        'msg'=>$this->lang->line('ltr_paper_submitted'),
                        'totalQuestion'=>$total_question,
                        'totalAttempt'=>$attempted_question,
                        'attemptQuestion'=>$attempted_question,
                        'correctAns'=>$rightCount,
                        'wrongAns'=>$wrongCount,
                        'totalScore'=>number_format($total_score, 2, '.', ''),
                        'percentage'=>number_format($percentage, 2, '.', ''),
                        'yourPercentage'=>(isset($lb_pack['your_percentage']) && $lb_pack['your_percentage'] !== null) ? number_format((float)$lb_pack['your_percentage'], 2, '.', '') : $data_arr['percentage'],
                        'yourRank'=>(isset($lb_pack['your_rank']) ? (string)$lb_pack['your_rank'] : null),
                        'topScorers'=>$topScorers,
                        'startTime'=>$start_time,
                        'submitTime'=>$submit_time,
                        'date'=>$date,
                        'timeTaken'=>$time_taken,
                        'paperTotalMarks'=>$adm_id[0]['total_marks'],
                        'paperNegetiveMarks'=>$adm_id[0]['marking_parcent']
                    );
                }else{
                    $arr = array(
                        'status'=>'false'
                    );
                }
            }else{
                $arr = array('status'=>'false','msg'=>$this->lang->line('ltr_paper_this_test'));
            }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg'),
            );
        }
        echo json_encode($arr);
    }
    function viewNotificationStatus($student_id='',$notice_type=''){
            $data = $_REQUEST;
            if(!empty($student_id) && !empty($notice_type)){
                
               
                 $data_arr=array();
                 $cu_date = date('Y-m-d h:i:s');
                 $data_arr['student_id']=$student_id;
                 $data_arr['notice_type']=$notice_type;
                 $noticeD = $this->db_model->select_data('*','views_notification_student',array('student_id'=>$student_id,'notice_type'=>$notice_type),1);
                 if(!empty($noticeD)){
                     $this->db_model->update_data_limit('views_notification_student ',array('views_time'=>$cu_date),array('n_id'=>$noticeD[0]['n_id']),1);
                 }else{
                     $data_arr = $this->security->xss_clean($data_arr);
                     $ins = $this->db_model->insert_data('views_notification_student',$data_arr);
                    
                 }
            }
                    
                return;
                
        }
}

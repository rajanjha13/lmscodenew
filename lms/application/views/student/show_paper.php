<section class="edu_admin_content">
	<div class="edu_admin_right sectionHolder">
		<div class="edu_admin_informationdiv sectionHolder showQuestionPaperWrapper">           
            <style>
                .showQuestionPaperWrapper {
                    background: linear-gradient(180deg, #f7fbff 0%, #ffffff 100%);
                    border-radius: 18px;
                    padding: 18px;
                }
                .student-test-hero {
                    background: radial-gradient(circle at top right, #c8f0e4 0%, #e7f3ff 45%, #ffffff 100%);
                    border: 1px solid #d9e8f5;
                    border-radius: 16px;
                    padding: 16px 18px;
                    margin-bottom: 20px;
                }
                .student-test-hero h3 {
                    font-size: 1.2rem;
                    margin: 0 0 4px;
                    font-weight: 700;
                    color: #123a5c;
                }
                .student-test-hero p {
                    margin: 0;
                    color: #4c6780;
                    font-size: 0.95rem;
                }
                .showQuestionPaperWrapper .edu_main_wrapper {
                    border: 1px solid #e4edf6;
                    border-radius: 16px;
                    box-shadow: 0 8px 24px rgba(10, 35, 66, 0.06);
                    background: #ffffff;
                }
                .showQuestionPaperWrapper .question_paper_select {
                    padding: 18px;
                }
                .showQuestionPaperWrapper .edu_sub_title {
                    color: #133f62;
                    font-weight: 700;
                }
                .showQuestionPaperWrapper .edu_paper_info {
                    background: #f8fbff;
                    border: 1px solid #e4edf7;
                    border-radius: 12px;
                    padding: 10px 12px;
                    height: 100%;
                }
                .showQuestionPaperWrapper .edu_paper_info p {
                    margin: 0;
                }
                .showQuestionPaperWrapper .edu_paper_smallinfo {
                    color: #5d7690;
                    margin-right: 4px;
                }
                .showQuestionPaperWrapper .edu_btn_wrapper.edu_paper_continue_btn {
                    background: #f5f9ff;
                    border: 1px dashed #c8dff4;
                    border-radius: 12px;
                    padding: 14px;
                }
                .showQuestionPaperWrapper .edu_btn_wrapper strong {
                    display: block;
                    color: #13456c;
                    margin-bottom: 10px;
                }
                .showQuestionPaperWrapper .edu_admin_btn {
                    border-radius: 10px;
                    font-weight: 600;
                }
                .showQuestionPaperWrapper .mockPaperTimerWrapper {
                    margin-bottom: 16px;
                }
                .showQuestionPaperWrapper .edu_count_timer {
                    background: #f5fbf9;
                    border: 1px solid #cce9df;
                    border-radius: 10px;
                    padding: 8px 12px;
                    display: inline-flex;
                }
                .showQuestionPaperWrapper .edu_table_wrapper {
                    margin-top: 18px;
                }
                .showQuestionPaperWrapper .table {
                    border-radius: 10px;
                    overflow: hidden;
                }
                .student-folder-divider {
                    margin: 14px 0 10px;
                    padding: 8px 12px;
                    border-radius: 10px;
                    background: linear-gradient(90deg, #e7f3ff 0%, #ffffff 100%);
                    border: 1px solid #d9e8f5;
                    font-weight: 700;
                    color: #123a5c;
                    font-size: 0.95rem;
                }
                .student-folder-divider i { margin-right: 8px; color: #ff9800; }
                .question_paper_wrapper { width: 100%; max-width: 100%; box-sizing: border-box; }
                .question_paper_inner { overflow-x: auto; }
                @media (max-width: 991px) {
                    .question_paper_header .edu_paper_info { text-align: center !important; margin-bottom: 8px; }
                    .question_paper_header .text-right { text-align: center !important; }
                }
                @media (max-width: 767px) {
                    .showQuestionPaperWrapper {
                        padding: 12px;
                    }
                    .student-test-hero {
                        padding: 12px 14px;
                    }
                    .showQuestionPaperWrapper .question_paper_select {
                        padding: 12px;
                    }
                }
            </style>
            <div class="student-test-hero">
                <h3><?php echo ($paper_type == 'practice') ? 'Practice Test Center' : 'Mock Test Center'; ?></h3>
                <p><?php echo ($paper_type == 'practice') ? 'Choose a practice paper and start when ready.' : 'Track upcoming mocks and start on time.'; ?></p>
            </div>
            <!------- Paper Selecion Start -------->
            <?php if($paper_type == 'practice'){
              $tfolders_pr = isset($test_folders_list) ? $test_folders_list : array();
              $tfolder_map_pr = array();
              foreach($tfolders_pr as $tff){
                  $tfolder_map_pr[(int)$tff['id']] = $tff;
              }
              $papers_by_folder_pr = array();
              $papers_uncat_pr = array();
              if(!empty($paper_list)){
                  foreach($paper_list as $paper){
                      $pf = isset($paper['folder_id']) ? (int)$paper['folder_id'] : 0;
                      if($pf > 0){
                          if(!isset($papers_by_folder_pr[$pf])){
                              $papers_by_folder_pr[$pf] = array();
                          }
                          $papers_by_folder_pr[$pf][] = $paper;
                      }else{
                          $papers_uncat_pr[] = $paper;
                      }
                  }
              }
              $practice_folder_label = function($fid) use ($tfolder_map_pr){
                  $parts = array();
                  $guard = 0;
                  $cur_id = (int)$fid;
                  while(isset($tfolder_map_pr[$cur_id]) && $guard < 32){
                      $row = $tfolder_map_pr[$cur_id];
                      array_unshift($parts, $row['name']);
                      $pid = ($row['parent_id'] === null || $row['parent_id'] === '') ? 0 : (int)$row['parent_id'];
                      if($pid <= 0){
                          break;
                      }
                      $cur_id = $pid;
                      $guard++;
                  }
                  return implode(' / ', $parts);
              };
              if(!empty($practice_data)) { ?>
                <div class="sectionHolder select_paper_wrapper mb_30 text-center">
                    <div class="edu_main_wrapper question_paper_select">
                        <h4 class="edu_sub_title padderTop10"><?php echo html_escape($this->common->languageTranslator('ltr_select_paper'));?></h4>
                        <div class="row selectPpaerWrapper">
                            <div class="col-lg-12 col-md-12 col-sm-12 col-12">
                                <div class="form-group">
                                    <select class="form-control selectPracticePaper edu_selectbox_with_search" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_paper'));?>">
                                        <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_paper'));?></option>
                                        <?php
                                        foreach($papers_by_folder_pr as $fid => $plist){
                                            $og_label = $practice_folder_label($fid);
                                            echo '<optgroup label="'.html_escape($og_label ?: ('Folder #'.$fid)).'">';
                                            foreach($plist as $paper){
                                                echo '<option value="'.$paper['id'].'" data-ques="'.$paper['total_question'].'" data-time="'.$paper['time_duration'].'">'.html_escape($paper['name']).'</option>';
                                            }
                                            echo '</optgroup>';
                                        }
                                        if(!empty($papers_uncat_pr)){
                                            echo '<optgroup label="General">';
                                            foreach($papers_uncat_pr as $paper){
                                                echo '<option value="'.$paper['id'].'" data-ques="'.$paper['total_question'].'" data-time="'.$paper['time_duration'].'">'.html_escape($paper['name']).'</option>';
                                            }
                                            echo '</optgroup>';
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="paperDescriptionDiv row hide">
                                <div class="col-lg-12 col-md-12 col-sm-12 col-12">
                                    <div class="edu_paper_info responsive_center">
                                        <p><span class="edu_paper_smallinfo"><?php echo html_escape($this->common->languageTranslator('ltr_paper_name'));?>:</span><span class="paperName"></span></p>
                                    </div>
                                </div>
                                <div class="col-lg-6 col-md-12 col-sm-12 col-12">
                                    <div class="edu_paper_info responsive_center">
                                        <p><span class="edu_paper_smallinfo"><?php echo html_escape($this->common->languageTranslator('ltr_total_questions'));?>:</span><span class="totalQuest"></span></p>
                                    </div>
                                </div>
                                <div class="col-lg-6 col-md-12 col-sm-12 col-12">
                                    <div class="edu_paper_info responsive_center text-right">
                                        <p><span class="edu_paper_smallinfo"><?php echo html_escape($this->common->languageTranslator('ltr_total_time'));?>:</span><span class="totalTime"></span> <?php echo html_escape($this->common->languageTranslator('ltr_min'));?>.</p>
                                    </div>
                                </div>
                                <div class="col-lg-12 col-md-12 col-sm-12 col-12 text-center">
                                    <div class="edu_btn_wrapper edu_paper_continue_btn">
                                        <strong><?php echo html_escape($this->common->languageTranslator('ltr_continue_exam'));?></strong>
                                        <button class="edu_admin_btn continuePaper" data-type="practice" ><?php echo html_escape($this->common->languageTranslator('ltr_yes'));?></button>
                                        <a href="" class="edu_admin_btn ml-2"><?php echo html_escape($this->common->languageTranslator('ltr_no'));?></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php 
              }else{
                  echo '<section class="edu_admin_content">
                        <div class="edu_admin_right sectionHolder edu_add_users">
                            <div class="edu_admin_informationdiv edu_main_wrapper">
                                <div class="eac_text eac_page_re">'.html_escape($this->common->languageTranslator('ltr_no_any_exam')).'</div>
                            </div>
                        </div>
                    </section>';
              }
            }else{ 
                if(!empty($mock_data)){
                if(!empty($paper_list)){
                    $folder_lookup_mock = array();
                    foreach((isset($test_folders_list) ? $test_folders_list : array()) as $tfx){
                        $folder_lookup_mock[(int)$tfx['id']] = $tfx['name'];
                    }
                    $last_folder_header_mock = null;
                    foreach($paper_list as $paper){
                        $pfid_mock = isset($paper['folder_id']) ? (int)$paper['folder_id'] : 0;
                        if($pfid_mock !== $last_folder_header_mock){
                            if($pfid_mock > 0 && isset($folder_lookup_mock[$pfid_mock])){
                                echo '<div class="student-folder-divider"><i class="fa fa-folder-open"></i> '.html_escape($folder_lookup_mock[$pfid_mock]).'</div>';
                            }elseif($pfid_mock <= 0){
                                echo '<div class="student-folder-divider"><i class="fa fa-folder-open"></i> General</div>';
                            }
                            $last_folder_header_mock = $pfid_mock;
                        }

                        $resultArr = $this->db_model->select_data('id','mock_result use index (id)',array('student_id'=>$this->session->userdata('uid'),'paper_id'=>$paper['id']),1);

                        if(empty($resultArr)){
                            $start_time = $paper['mock_sheduled_date'].' '.$paper['mock_sheduled_time'];
                            $new_dateTime = date('M d, Y h:i:s A',strtotime($start_time));
                            $end_time = date('Y-m-d H:i:s', strtotime($start_time.' +'.$paper['time_duration'].' minutes'));
                       
                            if(date('Y-m-d H:i:s') <= $end_time){
                            
                            ?>
                                <div class="sectionHolder mockPaperTimerWrapper mb_30 text-center">
                                    <span class="mock_actual_date hide"><?php echo html_escape($new_dateTime);?></span>
                                    <div class="edu_main_wrapper">
                                        <div class="edu_question_paper_infomation">
                                            <div class="row">
                                                <div class="col-lg-4 col-md-12 col-sm-12 col-12">
                                                    <div class="edu_paper_info responsive_center">
                                                        <p><span class="edu_paper_smallinfo"><?php echo html_escape($this->common->languageTranslator('ltr_paper_name'));?>:</span><span class="paperName"><?php echo html_escape($paper['name']);?></span></p>
                                                    </div>
                                                </div>
                                                <div class="col-lg-4 col-md-12 col-sm-12 col-12">
                                                    <div class="edu_paper_info responsive_center text-center">
                                                        <p><span class="edu_paper_smallinfo"><?php echo html_escape($this->common->languageTranslator('ltr_total_questions'));?>:</span><span class="totalQuest"><?php echo html_escape($paper['total_question']);?></span></p>
                                                    </div>
                                                </div>
                                                <div class="col-lg-4 col-md-12 col-sm-12 col-12">
                                                    <div class="edu_paper_info responsive_center text-right">
                                                        <p><span class="edu_paper_smallinfo"><?php echo html_escape($this->common->languageTranslator('ltr_total_time'));?>:</span><span class="totalTime"><?php echo html_escape($paper['time_duration']);?></span> <?php echo html_escape($this->common->languageTranslator('ltr_min'));?>.</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-lg-12 col-md-12 col-sm-12 col-12 mockPaperTimer hide">
                                                <ul class="edu_sub_title edu_count_timer justify-content-center">
                                                    <li><span class="remain_days"></span> :</li>
                                                    <li><span class="remain_hours"></span> :</li>
                                                    <li><span class="remain_minutes"></span> :</li>
                                                    <li><span class="remain_seconds"></span></li>
                                                </ul>
                                            </div>
                                            <div class="col-lg-12 col-md-12 col-sm-12 col-12 text-center paperDescriptionDiv hide">
                                                <div class="edu_btn_wrapper edu_paper_continue_btn">
                                                    <strong><?php echo html_escape($this->common->languageTranslator('ltr_continue_exam'));?></strong>
                                                    <button class="edu_admin_btn continuePaper" data-type="mock" data-id="<?php echo html_escape($paper['id']);?>"><?php echo html_escape($this->common->languageTranslator('ltr_yes'));?></button>
                                                    <a href="" class="edu_admin_btn ml-2"><?php echo html_escape($this->common->languageTranslator('ltr_no'));?></a>
                                                </div>
                                            </div>
                                        </div>
                                        
                                    </div>
                                </div>
                            <?php 
                            }else{
                               
                                echo '<div class="sectionHolder mockPaperTimerWrapper mb_30 text-center">
                                    <div class="edu_main_wrapper">
                                        <div class="edu_question_paper_infomation">
                                            <div class="row">
                                                <div class="col-lg-4 col-md-12 col-sm-12 col-12">
                                                    <div class="edu_paper_info responsive_center">
                                                        <p><span class="edu_paper_smallinfo">'.html_escape($this->common->languageTranslator('ltr_paper_name')).':</span><span class="paperName">'.$paper['name'].'</span></p>
                                                    </div>
                                                </div>
                                                <div class="col-lg-4 col-md-12 col-sm-12 col-12">
                                                    <div class="edu_paper_info responsive_center text-center">
                                                        <p><span class="edu_paper_smallinfo">'.html_escape($this->common->languageTranslator('ltr_total_questions')).':</span><span class="totalQuest">'.$paper['total_question'].'</span></p>
                                                    </div>
                                                </div>
                                                <div class="col-lg-4 col-md-12 col-sm-12 col-12">
                                                    <div class="edu_paper_info responsive_center text-right">
                                                        <p><span class="edu_paper_smallinfo">'.html_escape($this->common->languageTranslator('ltr_total_time')).':</span><span class="totalTime">'.$paper['time_duration'].'</span> '.html_escape($this->common->languageTranslator('ltr_min')).'.</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-lg-12 col-md-12 col-sm-12 col-12">
                                                <h4 class="edu_sub_title nomarginbtm">'.html_escape($this->common->languageTranslator('ltr_time_over')).'</h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>';
                            }
                        }
                    }
                ?>
                <div class="edu_main_wrapper edu_table_wrapper">
    	       <div class="tableFullWrapper">
                    <table class="server_datatable datatable table table-striped table-hover dt-responsive" cellspacing="0" width="100%" data-url="front_ajax/result_table/mock">
                        <thead>
                            <tr>  
                                <th>#</th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_paper_name'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_date'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_start_time'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_submit_time'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_total_questions'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_attempted_question'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_time_duration'));?></th>
								<th><?php echo html_escape($this->common->languageTranslator('ltr_time_taken'));?></th>
								<th><?php echo html_escape($this->common->languageTranslator('ltr_right_answer'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_percentage'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_action'));?></th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
	        </div>
	        <?php
                }else{
                    echo '<div class="sectionHolder mb_30 text-center">
                    <div class="edu_main_wrapper">
                        <h4 class="edu_sub_title nomarginbtm">'.html_escape($this->common->languageTranslator('ltr_no_any_mock')).'</h4>
                    </div>
                </div>';
                } 
            }else{
                echo '<section class="edu_admin_content padding_none">
                        <div class="edu_admin_right sectionHolder edu_add_users padding_none">
                            <div class="edu_admin_informationdiv edu_main_wrapper">
                                <div class="eac_text eac_page_re">'.html_escape($this->common->languageTranslator('ltr_no_any_exam')).'</div>
                            </div>
                        </div>
                    </section>';
            }
            } ?>
		</div>
	</div>
</section>
<!-- Submit popup start-->
<div id="submitPopup" class="edu_popup_container mfp-hide">
    <div class="edu_popup_wrapper">
        <div class="edu_popup_inner text-center">
            <h4 class="edu_title edu_logt_title padderBottom20"><?php echo html_escape($this->common->languageTranslator('ltr_submit_paper'));?></h4>
            <button type="button" class="edu_admin_btn SubmitPaperForm mb-2" id="autosubmit"><?php echo html_escape($this->common->languageTranslator('ltr_yes'));?></button>
            <button type="button" class="edu_admin_btn edu_admin_btn_black edu_btn_black PopupCancelBtn ml-2 mb-2"><?php echo html_escape($this->common->languageTranslator('ltr_no'));?></button>
        </div>
    </div>
</div>
<!-- Submit popup end-->

<!-- Auto Submit popup start-->
<div id="autoSubmitPopup" class="edu_popup_container mfp-hide">
    <div class="edu_popup_wrapper">
        <div class="edu_popup_inner text-center">
            <h4 class="edu_sub_title nomarginbtm" style="font-weight: 900;"><?php echo html_escape($this->common->languageTranslator('ltr_time_out'));?></h4>
            <h3 class="edu_sub_title nomarginbtm"><?php echo html_escape($this->common->languageTranslator('ltr_time_out_s'));?></h3>
            <button type="button" class="edu_admin_btn SubmitPaperForm hide" ><?php echo html_escape($this->common->languageTranslator('ltr_yes'));?></button>
        </div>
    </div>
</div>
<div id="restartPracticePaper" class="edu_popup_container mfp-hide">
    <div class="edu_popup_wrapper">
        <div class="edu_popup_inner text-center">
            <h4 class="edu_sub_title nomarginbtm" style="font-weight: 900;"><?php echo html_escape($this->common->languageTranslator('ltr_time_out'));?></h4>
            <button type="button" class="edu_admin_btn restartPepar" ><?php echo html_escape($this->common->languageTranslator('ltr_restartpaper'));?></button>
        </div>
    </div>
</div>
<!-- Auto Submit popup end-->


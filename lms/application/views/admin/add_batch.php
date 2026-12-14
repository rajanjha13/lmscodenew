<section class="edu_admin_content">
    <div class="edu_admin_right sectionHolder edu_add_users">
        <div class="edu_admin_informationdiv edu_main_wrapper">
            <form class="form" method="post">
                <div class="row">
                    <?php if(isset($batch_data) && !empty($batch_data)){
                        $batchData = $batch_data[0];
                        $subjectData = $this->db_model->select_data('batch_subjects.*,subjects.subject_name','batch_subjects use index (batch_id)',array('batch_subjects.batch_id'=>$batch_id),'','','',array('subjects','subjects.id = batch_subjects.subject_id'));
                    }else{
                        $batchData = array();
                    }?>
                    	<div class="col-lg-6 col-md-12 col-sm-12 col-12 edu_bottom_20">
    						<div class="form-group">
    							<label><?php echo html_escape($this->common->languageTranslator('ltr_select_category'));?> <sup>*</sup></label>								
    							<select class="form-control edu_selectbox_with_search category_dropdown" id="category_dropdown" name="category" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_category'));?>">
    								<option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_category'));?></option>
    								<?php foreach($category_data as $cat){?>
    									<option value="<?php echo $cat['id'];?>"<?php if(!empty($batchData['cat_id'])){if($cat['id']== $batchData['cat_id']){ echo "selected"; }} ;?>><?php echo $cat['name']; ?>	</option>
    								<?php }?>
    							</select>								
			    			</div>	 
					    </div>
						<div class="col-lg-6 col-md-12 col-sm-12 col-12 edu_bottom_20">
						<div class="form-group">
							<label><?php echo html_escape($this->common->languageTranslator('ltr_select_subcategory'));?> <sup>*</sup></label>								
							<select class="form-control edu_selectbox_with_search subcategory_dropdown" id="subcategory_dropdown" name="subcategory" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_subcategory'));?>">
								<option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_subcategory'));?></option>
							               <?php
                                        if(!empty($batchData['cat_id'])){
                                             $subcat = $this->db_model->select_data('id,name,slug','batch_subcategory use index (id)',array('cat_id'=>$batchData['cat_id'],'status'=> 1),'',array('id','desc'));
                                        // $subcat = current($this->db_model->select_data('*','batch_subcategory use index (id)', array('cat_id'=>$batchData['cat_id'])));
                                            
                                         foreach($subcat as $sub_cat){?>
                                         
                                          <option value="<?php echo $sub_cat['id'];?>"<?php if(!empty($batchData['sub_cat_id'])){if($sub_cat['id']== $batchData['sub_cat_id']){ echo "selected"; }} ;?>><?php echo $sub_cat['name']; ?>	</option>        
                                                  
                                           
                                                       <?php } } ?>
							</select>							
						</div>	
					</div>
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20">
                        <div class="form-group">
                            <label><?php echo html_escape($this->common->languageTranslator('ltr_pay_mode'));?> <sup>*</sup></label>
                            <select class="form-control require" name="payMode" id="payMode">
                                <option value="Online" <?php echo (isset($batchData['pay_mode']) && $batchData['pay_mode'] == 'Online') ? 'selected' : ''; ?>>Online</option>
                                <option value="offline" <?php echo (isset($batchData['pay_mode']) && $batchData['pay_mode'] == 'offline') ? 'selected' : ''; ?>>Offline</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20">
    					<div class="form-group">
    						<label><?php echo html_escape($this->common->languageTranslator('ltr_batch_name'));?><sup>*</sup></label>
    						<input type="text" class="form-control require"  placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_batch_name'));?>" name="batch_name"  id="batchName" value="<?php echo (isset($batchData['batch_name']) && !empty($batchData['batch_name']))?$batchData['batch_name']:'';?>">			
    					</div>
    				</div>
                    <?php
                    $batch_end_mode_pref = 'months';
                    if (!empty($batchData) && isset($batchData['validity_months']) && (int)$batchData['validity_months'] > 0) {
                        $batch_end_mode_pref = 'months';
                    } elseif (!empty($batchData)) {
                        $batch_end_mode_pref = 'fixed';
                    }
                    ?>
    				<div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20">
    					<div class="form-group">
    						<label><?php echo html_escape($this->common->languageTranslator('ltr_start_date'));?> <sup>*</sup></label>
     						<input type="text" class="form-control require" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_start_date'));?>" name="start_date" id="b_startDate" value="<?php echo (isset($batchData['start_date']) && !empty($batchData['start_date']))?date('d-m-Y',strtotime($batchData['start_date'])):'';?>">
    					</div>
    				</div>
    				<div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20">
    					<label class="d-block mb-2 font-weight-bold">How should this batch end? <sup>*</sup></label>
    					<div class="form-group mb-2">
    						<label class="mr-3 font-weight-normal"><input type="radio" name="batch_end_mode" id="batch_end_mode_months" value="months" <?php echo ($batch_end_mode_pref === 'months') ? 'checked' : ''; ?>> Duration (months from start date)</label>
    						<label class="font-weight-normal"><input type="radio" name="batch_end_mode" id="batch_end_mode_fixed" value="fixed" <?php echo ($batch_end_mode_pref === 'fixed') ? 'checked' : ''; ?>> Fixed end date</label>
    					</div>
    					<p class="small text-muted mb-0">Use one option only: month-based duration, or a specific end date. Times of day are not used for the batch window.</p>
    				</div>
    				<div class="col-lg-6 col-md-12 col-sm-12 col-12 edu_bottom_20" id="batch_end_months_wrap">
    					<div class="form-group">
    						<label><?php echo html_escape($this->common->languageTranslator('ltr_validity_months'));?> <sup>*</sup></label>
    						<input type="number" class="form-control require" min="1" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_validity_months'));?>" name="validity_months" id="validity_months" value="<?php echo (isset($batchData['validity_months']) && (int)$batchData['validity_months'] > 0) ? (int)$batchData['validity_months'] : ''; ?>">
    						<small class="form-text text-muted">End date is set to start + this many months.</small>
    					</div>
    				</div>
    				<div class="col-lg-6 col-md-12 col-sm-12 col-12 edu_bottom_20" id="batch_end_fixed_wrap">
    					<div class="form-group">
    						<label><?php echo html_escape($this->common->languageTranslator('ltr_end_date'));?> <sup>*</sup></label>
    						<input type="text" class="form-control" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_end_date'));?>" name="end_date" id="b_endDate" value="<?php echo (isset($batchData['end_date']) && !empty($batchData['end_date']))?date('d-m-Y',strtotime($batchData['end_date'])):'';?>">
    					</div>
    				</div>

                </div>
                


                <div class="row">
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20">
                        <div class="edu_accordion_container">
                            <?php 
                            if(!empty($subjectData)){
                                foreach($subjectData as $sublst){ ?>
                                <div class="edu_accord_parent">
                                    <span class="edu_accordion_header">
                                        <span class="subjects_name"><?php echo isset($sublst['subject_name'])?$sublst['subject_name']:'';?></span> 
                                        <i>
                                            <i class="fa fa-angle-right upDownI"></i>
                                            <i class="fa fa-trash removeAccSub eb_removeacc"></i>
                                        </i>
                                    </span>
                                    <div class="edu_accordion_content">
                                        <div class="row">
                                            <div class="col-lg-12 col-md-12 col-sm-12 col-12">
                                                <div class="form-group">
                                                    <label><?php echo html_escape($this->common->languageTranslator('ltr_subject'));?><sup>*</sup></label>
                                                    <select class="edu_selectbox_with_search form-control require filter_subject" name="batch_subject[]" data-teacher="yes" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_subject'));?>">
                                                        <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_subject'));?></option>
                                                        <?php if(!empty($subject))
                                                        {
                                                            foreach($subject as $sub){ 
                                                                if($sub['id'] == $sublst['subject_id']){
                                                                    $sel = 'selected';
                                                                }else{
                                                                    $sel = '';
                                                                }
                                                                echo '<option value="'.$sub['id'].'" '.$sel.'>'.$sub['subject_name'].'</option>';
                                                            }
                                                        }?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-lg-6 col-md-12 col-sm-12 col-12">
                                                <div class="form-group">
                                                    <label><?php echo html_escape($this->common->languageTranslator('ltr_chapters'));?><sup>*</sup></label>
                                                    <select class="edu_selectbox_with_search form-control require filter_chapter" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_chapter'));?>" multiple>
                                                        <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_chapter'));?></option>
                                                        <?php
                                                           if(isset($sublst['chapter']) && !empty($sublst['chapter'])){
                                                                //$chapters = $this->db_model->select_data('id,chapter_name','chapters use index (id)', 'id in ('.implode(',',json_decode($sublst['chapter'],true)).')');
                                                                $chapters = $this->db_model->select_data('id,chapter_name','chapters use index (id)', array('subject_id'=>$sublst['subject_id']));
                                                            }else{
                                                                $chapters = '';
                                                            }

                                                            if(!empty($chapters)){
                                                                foreach($chapters as $chap){
                                                                    $chaperArr = json_decode($sublst['chapter'],true);
                                                                   
                                                                    if(in_array($chap['id'],$chaperArr)){
                                                                        $sel = 'selected';
                                                                    }else{
                                                                        $sel = '';
                                                                    }
                                                                    echo '<option value="'.$chap['id'].'" '.$sel.'>'.$chap['chapter_name'].'</option>';
                                                                }
                                                            }
                                                        ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-lg-6 col-md-12 col-sm-12 col-12">
                                                <div class="form-group">
                                                    <label><?php echo html_escape($this->common->languageTranslator('ltr_teacher'));?><sup>*</sup></label>
                                                     <select class="edu_selectbox_with_search form-control require filter_teacher" name="batch_teacher[]" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_teacher'));?>">
                                                         <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_teacher'));?></option>
                                                         <?php 
                                                         if(isset($sublst['teacher_id']) && !empty($sublst['teacher_id'])){ 
                                                             $teach_name = $this->db_model->select_data('name','users',array('id'=>$sublst['teacher_id']),1);
                                                             $t_name = !empty($teach_name) ? $teach_name[0]['name'] : 'Assigned Teacher';
                                                             echo '<option value="'.$sublst['teacher_id'].'" selected>'.$t_name.'</option>'; 
                                                         } 
                                                         ?>
                                                     </select>
                                                </div>
                                            </div>
                                          
                                        </div>
                                    </div>
                                </div>
                               <?php }
                            }else{ ?>
                            <div class="edu_accord_parent">
                                <span class="edu_accordion_header">
                                    <span class="subjects_name"><?php echo html_escape($this->common->languageTranslator('ltr_subject'));?></span> 
                                    <i>
                                        <i class="fa fa-angle-right upDownI"></i>
                                        <i class="fa fa-trash removeAccSub eb_removeacc"></i>
                                    </i>
                                </span>
                                <div class="edu_accordion_content">
                                    <div class="row">
                                        <div class="col-lg-12 col-md-12 col-sm-12 col-12">
                                            <div class="form-group">
                                                <label><?php echo html_escape($this->common->languageTranslator('ltr_subject'));?><sup>*</sup></label>
                                                <select class="edu_selectbox_with_search form-control require filter_subject" name="batch_subject[]" data-teacher="yes" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_subject'));?>">
                                                    <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_subject'));?></option>
                                                    <?php if(!empty($subject))
                                                    {
                                                        foreach($subject as $sub){ 
                                                            echo '<option value="'.$sub['id'].'" >'.$sub['subject_name'].'</option>';
                                                        }
                                                    }?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-lg-6 col-md-12 col-sm-12 col-12">
                                            <div class="form-group">
                                                <label><?php echo html_escape($this->common->languageTranslator('ltr_chapters'));?><sup>*</sup></label>
                                                <select class="edu_selectbox_with_search form-control require filter_chapter" multiple data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_chapter'));?>">
                                                    <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_chapter'));?></option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-lg-6 col-md-12 col-sm-12 col-12">
                                            <div class="form-group">
                                                <label><?php echo html_escape($this->common->languageTranslator('ltr_teacher'));?><sup>*</sup></label>
                                                <select class="edu_selectbox_with_search form-control require filter_teacher" name="batch_teacher[]" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_teacher'));?>">
                                                    <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_teacher'));?></option>
                                                </select>
                                            </div>
                                        </div>
                                       
                                    </div>
                                </div>
                            </div>
                            <?php } ?>
                        </div>
                     </div>
                </div>
                <?php
                    $bt = isset($batch_tracking) ? $batch_tracking : null;
                    $courses_opts = isset($courses_list) && is_array($courses_list) ? $courses_list : array();
                    $nex_auto = ($bt && isset($bt['auto_issue_certificate']) && (int)$bt['auto_issue_certificate'] === 0) ? false : true;
                ?>
                <div class="row">
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20">
                        <div class="edu_admin_informationdiv" style="border:1px solid #dde8f3;border-radius:12px;padding:18px;background:#fafbff;">
                            <h4 class="mb-2" style="font-size:1.1rem;font-weight:700;">Course progress &amp; attendance</h4>
                            <p class="text-muted small mb-3" style="line-height:1.45;">Configure how <strong>video watch time</strong>, <strong>live classes joined</strong> (counted after the session ends), and <strong>mock tests attempted</strong> (not practice) combine into overall progress. When certificate rules are on and attendance is mandatory, students must meet both to become certificate-ready. If <strong>Auto-issue certificate</strong> is on, a certificate row is created automatically when a student first meets all rules (same as Moodle-style completion).</p>
                            <input type="hidden" name="nex_apply_tracking_with_batch" value="1">
                            <input type="hidden" id="nex_tracking_batch_id" value="<?php echo !empty($batch_id) ? (int)$batch_id : 0; ?>">
                            <div class="row">
                                <div class="col-lg-6 col-md-6 col-12 mb-2">
                                    <label class="d-block small font-weight-bold mb-1">Linked course (optional)</label>
                                    <select class="form-control" id="nex_track_course_id" name="nex_course_id">
                                        <option value="0">— None —</option>
                                        <?php foreach($courses_opts as $co){
                                            $sel = ($bt && isset($bt['course_id']) && (int)$bt['course_id'] === (int)$co['id']) ? ' selected' : '';
                                            echo '<option value="'.(int)$co['id'].'"'.$sel.'>'.html_escape($co['course_name']).'</option>';
                                        } ?>
                                    </select>
                                </div>
                                <div class="col-lg-6 col-md-6 col-12 mb-2 d-flex align-items-end">
                                    <label class="d-flex align-items-center mb-0"><input type="checkbox" id="nex_track_attendance" name="nex_attendance_enabled" value="1" <?php echo ($bt && !empty($bt['attendance_enabled'])) ? 'checked' : ''; ?> class="mr-2"> Mandatory attendance tracking (videos + ended live sessions)</label>
                                </div>
                                <div class="col-lg-4 col-md-6 col-12 mb-2">
                                    <label class="d-block small font-weight-bold mb-1">Minimum attendance % required</label>
                                    <input type="number" step="0.01" min="0" max="100" class="form-control" id="nex_mandatory_attendance_pct" name="nex_mandatory_attendance_pct" value="<?php echo $bt ? html_escape($bt['mandatory_attendance_pct']) : '75'; ?>">
                                </div>
                                <div class="col-lg-4 col-md-6 col-12 mb-2 d-flex align-items-end">
                                    <label class="d-flex align-items-center mb-0"><input type="checkbox" id="nex_cert_progress" name="nex_certificate_progress_enabled" value="1" <?php echo ($bt && !empty($bt['certificate_progress_enabled'])) ? 'checked' : ''; ?> class="mr-2"> Require minimum course progress % for certificate</label>
                                </div>
                                <div class="col-lg-4 col-md-6 col-12 mb-2">
                                    <label class="d-block small font-weight-bold mb-1">Min overall progress % (for certificate)</label>
                                    <input type="number" step="0.01" min="0" max="100" class="form-control" id="nex_cert_min_pct" name="nex_certificate_min_progress_pct" value="<?php echo $bt ? html_escape($bt['certificate_min_progress_pct']) : '80'; ?>">
                                </div>
                                <div class="col-lg-4 col-md-6 col-12 mb-2">
                                    <label class="d-block small font-weight-bold mb-1">Video weight % (rest = mock tests)</label>
                                    <input type="number" step="0.01" min="0" max="100" class="form-control" id="nex_video_weight_pct" name="nex_video_weight_pct" value="<?php echo $bt ? html_escape($bt['video_weight_pct']) : '50'; ?>">
                                </div>
                                <div class="col-lg-8 col-md-6 col-12 mb-2 d-flex align-items-end">
                                    <label class="d-flex align-items-center mb-0"><input type="checkbox" id="nex_enforce_cert" name="nex_enforce_progress_for_certificate" value="1" <?php echo ($bt && !empty($bt['enforce_progress_for_certificate'])) ? 'checked' : ''; ?> class="mr-2"> Block manual certificate until rules are met</label>
                                </div>
                                <div class="col-lg-12 col-md-6 col-12 mb-2 d-flex align-items-end">
                                    <label class="d-flex align-items-center mb-0"><input type="checkbox" id="nex_auto_issue_cert" name="nex_auto_issue_certificate" value="1" <?php echo $nex_auto ? 'checked' : ''; ?> class="mr-2"> Automatically issue certificate when student meets progress + attendance rules</label>
                                </div>
                                <?php if(!empty($batch_id)){ ?>
                                <div class="col-lg-12 col-12">
                                    <button type="button" class="edu_admin_btn" id="nexSaveBatchTracking">Save progress settings only</button>
                                    <span class="text-muted small ml-2">Or use <strong>Update batch</strong> below to save everything together.</span>
                                </div>
                                <?php } else { ?>
                                <div class="col-lg-12 col-12"><p class="small text-muted mb-0">These settings are saved when you click <strong>Save batch</strong> below.</p></div>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <?php if(!empty($batch_id)){
                        echo '<input type="hidden" name="batch_id" id="batch_id" value="'.$batch_id.'">';
                        $type = 'edit';
                    }else{
                        $type = 'add';
                    }?>
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12">
                        <div class="edu_btn_wrapper">
                            <div class='hide subjectArrayDiv'><?php echo json_encode($subject);?></div>
							<button type="button" class="edu_admin_btn AssignSubBatch res-380-bottom">+ <?php echo html_escape($this->common->languageTranslator('ltr_assign_subject'));?></button>
                            <button type="button" class="edu_admin_btn addEditBatch res-380-bottom" data-type="<?php echo $type;?>"><?php echo !empty($batch_data)? html_escape($this->common->languageTranslator('ltr_update_batch')): html_escape($this->common->languageTranslator('ltr_save_batch'));?></button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>
<script>
(function() {
    function nexeduSyncBatchEndMode() {
        if (!$('#batch_end_mode_months').length) {
            return;
        }
        var fixed = $('input[name="batch_end_mode"]:checked').val() === 'fixed';
        if (fixed) {
            $('#batch_end_months_wrap').hide();
            $('#validity_months').removeClass('require').removeClass('error');
            $('#batch_end_fixed_wrap').show();
            $('#b_endDate').addClass('require');
            $('#b_startDate').addClass('require');
        } else {
            $('#batch_end_months_wrap').show();
            $('#validity_months').addClass('require');
            $('#batch_end_fixed_wrap').hide();
            $('#b_endDate').removeClass('require').removeClass('error');
            $('#b_startDate').addClass('require');
        }
        if ($('#b_startDate').length && $('#b_endDate').length) {
            var sd = $('#b_startDate').datepicker('getDate');
            if (sd && fixed) {
                $('#b_endDate').datepicker('option', 'minDate', sd);
            }
        }
    }
    function init() {
        $(document).on('change', 'input[name="batch_end_mode"]', nexeduSyncBatchEndMode);
        nexeduSyncBatchEndMode();
    }
    if (window.jQuery) {
        init();
    } else {
        window.addEventListener('DOMContentLoaded', init);
    }
})();
</script>
<?php if(!empty($batch_id)){ ?>
<script>
(function() {
    function init() {
        $(document).on('click', '#nexSaveBatchTracking', function(){
            var bid = $('#nex_tracking_batch_id').val();
            $.ajax({
                type:'POST',
                url: base_url + 'ajaxcall/batch_course_tracking_save',
                headers:{'X-Requested-With':'XMLHttpRequest'},
                data:{
                    batch_id: bid,
                    course_id: $('#nex_track_course_id').val(),
                    attendance_enabled: $('#nex_track_attendance').is(':checked') ? 1 : 0,
                    mandatory_attendance_pct: $('#nex_mandatory_attendance_pct').val(),
                    certificate_progress_enabled: $('#nex_cert_progress').is(':checked') ? 1 : 0,
                    certificate_min_progress_pct: $('#nex_cert_min_pct').val(),
                    video_weight_pct: $('#nex_video_weight_pct').val(),
                    enforce_progress_for_certificate: $('#nex_enforce_cert').is(':checked') ? 1 : 0,
                    auto_issue_certificate: $('#nex_auto_issue_cert').is(':checked') ? 1 : 0
                },
                dataType:'json',
                success:function(resp){
                    if(resp && resp.status === 1){ toastr.success(resp.msg || 'Saved'); }
                    else { toastr.error((resp && resp.msg) ? resp.msg : 'Save failed'); }
                },
                error:function(){ toastr.error('Save failed'); }
            });
        });
    }
    if (window.jQuery) {
        init();
    } else {
        window.addEventListener('DOMContentLoaded', init);
    }
})();
</script>
<?php } ?>
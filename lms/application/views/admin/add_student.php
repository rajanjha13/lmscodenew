
<section class="edu_admin_content">
    <div class="edu_admin_right edu_admin_right_addStudent sectionHolder edu_add_users">
        <div class="edu_admin_informationdiv edu_main_wrapper edu_add_student_wrapper">
            <form class="form" id="add_student_form" method="post" enctype="multipart/form-data" autocomplete="off" >
                <div class="row">
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12">
                        <div class="edu_title_wrapper">
                            <h4 class="edu_sub_title"><?php echo html_escape($this->common->languageTranslator('ltr_PERSONAL_INFORMATION'));?></h4>
                        </div>
                    </div>
                    <div class="col-lg-6 col-md-6 col-sm-12 col-12 edu_bottom_20">
                        <div class="form-group edu_file_upload">
                            <label><?php echo html_escape($this->common->languageTranslator('ltr_image'));?></label>
                            <input type="file" id="file" name="stu_pic" value="<?php echo !empty($student_data)?base_url('uploads/students').$student_data[0]['image']:'';?>">
                            <p class="fileNameShow"></p>
                        </div>
                    </div>
                    <div class="col-lg-6 col-md-6 col-sm-12 col-12 edu_bottom_20">
                        <div class="form-group"> 
                            <label><?php echo html_escape($this->common->languageTranslator('ltr_name'));?><sup>*</sup></label>
                            <input type="text" class="form-control require alphaField" name="name" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_name'));?>" value="<?php echo !empty($student_data)?$student_data[0]['name']:'';?>">
                        </div>
                    </div>
                   
                   
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12">
                        <div class="edu_title_wrapper">
                            <h4 class="edu_sub_title"><?php echo html_escape($this->common->languageTranslator('ltr_CONTACT_INFORMATION'));?></h4>
                        </div>
                    </div>
                     <div class="col-lg-6 col-md-6 col-sm-12 col-12 edu_bottom_20">
                        <div class="form-group"> 
                            <label><?php echo html_escape($this->common->languageTranslator('ltr_contact_number'));?><sup>*</sup></label>
                             <input type="text" class="form-control require" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_contact_number'));?>"  name="contact_no" maxlength="12" value="<?php echo !empty($student_data)?$student_data[0]['contact_no']:'';?>" data-valid="mobile" data-error="<?php echo html_escape($this->common->languageTranslator('ltr_valid_contact_msg'));?>">
                        </div>
                    </div>
                    <div class="col-lg-6 col-md-6 col-sm-12 col-12 edu_bottom_20">
                        <div class="form-group"> 
                            <label><?php echo html_escape($this->common->languageTranslator('ltr_email'));?><sup>*</sup></label>
                             <input type="text" class="form-control require" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_email'));?>" name="email" value="<?php echo !empty($student_data)?$student_data[0]['email']:'';?>" data-valid="email" data-error="<?php echo html_escape($this->common->languageTranslator('ltr_valid_email_msg'));?>" <?php echo !empty($student_data)?'readonly':'';?>>
                        </div>
                    </div>
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20" >
                        <div class="edu_title_wrapper">
                            <h4 class="edu_sub_title"><?php echo html_escape($this->common->languageTranslator('ltr_BATCH_INFORMATION'));?></h4>
                            <input type="radio" name="payMode"value="offline" class="payMode">Offline
                            <input type="radio" name="payMode"value="Online" class="payMode" checked>Online
                        </div>
                    </div>                      
                         <div class="col-lg-6 col-md-6 col-sm-12 col-12 multibatchAdd edu_bottom_20">
                        <div class="form-group"> 
                            <label><?php echo html_escape($this->common->languageTranslator('ltr_batch'));?><sup>*</sup></label>
                            <select class="form-control require edu_selectbox_with_search multibatchr" name="multi_batch_id[]" multiple data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_batch'));?>">
                                <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_batch'));?></option>
                                <?php
                            
                            if(!empty($batch_name_online)){
                                
                                 $bName = "";
                                // print_r($student_batch_dtail);
                                  foreach($batch_name_online as $batch){
                                     $student_batch_dtail = $this->db_model->select_data('batch_id','sudent_batchs',array('student_id'=>$student_id,'batch_id'=>$batch['id']));
                                 
                                    if(!empty($student_batch_dtail))
                                      {
                                    $bName .= $batch['batch_name'].' ,';
                                      $selected = 'selected';
                                      }
                                    else
                                      {
                                      $selected = "";
                                      }
                              
                                    echo '<option value="'.$batch['id'].'" '.$selected.'>'.$batch['batch_name'].'</option>';
                              
                                
                            }
                        }
                          
                            ?>
                            </select>
                        </div>
                    </div>
                        <div class="col-lg-6 col-md-6 col-sm-12 col-12 edit_batch_hide_fileds" >
                            <div class="form-group" > 
                                <label><?php echo html_escape($this->common->languageTranslator('ltr_batch'));?><sup>*</sup></label>
                                <select class="form-control edu_selectbox_with_search get_batch_price" name="batch_id[]" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_batch'));?>">
                                    <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_batch'));?></option>
                                    <?php
                                
                                    if(!empty($batch_name_offline)){
                                    
                                          foreach($batch_name_offline as $batch){
                                             $student_batch_dtail = $this->db_model->select_data('batch_id','sudent_batchs',array('student_id'=>$student_id,'batch_id'=>$batch['id']));
                                         
                                            if(!empty($student_batch_dtail))
                                              {
                                               $bName .= $batch['batch_name'].' ,';
                                              $selected = 'selected';
                                              }
                                            else
                                              {
                                              $selected = "";
                                              }
                                      
                                            echo '<option value="'.$batch['id'].'" '.$selected.'>'.$batch['batch_name'].'</option>';
                                        }
                                    }
                                  
                                    ?>
                                </select>
                            </div>
                            <!--<div class='hide subjectArrayDiv'><?php echo json_encode($batch_name);?></div>-->
                        </div>
                        <div class="col-lg-6 col-md-6 col-sm-12 col-12 batchPrice">
                            <div class="form-group bt">                                  
                                <label><?php echo html_escape($this->common->languageTranslator('ltr_price'));?><sup>*</sup></label>
                                 <input type="text" class="form-control batch_price" maxlength="5" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_price'));?>" name="price" value="">
                            </div>
                        </div>
                    <div class="batch_new_fields_add col-lg-12 col-md-12 col-sm-12 col-12">                   
                    </div>
                </div>
                <?php if(!empty($student_id)){
                    echo '<input type="hidden" value="'.$student_id.'" name="student_id">';
                    $type = 'edit';
                }else{
                    $type = 'add';
                }
                $ltr_add_student = html_escape($this->common->languageTranslator('ltr_add_student'));
                $ltr_update_student = html_escape($this->common->languageTranslator('ltr_update_student'));
                ?>
                <div class="col-lg-12 col-md-12 col-sm-12 col-12 p-0">
                    <input type="button" value="<?php echo !empty($student_data)? $ltr_update_student : $ltr_add_student ;?>" class="edu_admin_btn  addNewStudent" data-type="<?php echo html_escape($type);?>" />
                </div>
               
        </div>
    </div>
</section>
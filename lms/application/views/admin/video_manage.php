<section class="edu_admin_content">
	<div class="edu_admin_right sectionHolder edu_video_manager">
        <?php
        $ci =& get_instance();
        $role = $ci->session->userdata('role');
        $gdrive_admin_id = ((int) $role === 1)
            ? (int) $ci->session->userdata('uid')
            : (int) $ci->session->userdata('admin_id');
        $ci->load->library('GoogleDriveCredentialManager', null, 'gdrive_view_mgr');
        $gdrive_mgr = isset($ci->gdrive_view_mgr) ? $ci->gdrive_view_mgr : null;
        $gdrive_connected = ($gdrive_mgr && $gdrive_admin_id > 0) ? $gdrive_mgr->isConnected($gdrive_admin_id) : false;
        $gdrive_status_meta = ($gdrive_mgr && $gdrive_admin_id > 0 && $gdrive_connected) ? $gdrive_mgr->status($gdrive_admin_id) : array();
        ?>				
	    <div class="edu_btn_wrapper sectionHolder padderBottom30 text-right d-flex align-items-center justify-content-end" style="flex-wrap:wrap;gap:8px;">
	        <?php if ((int) $role === 1): ?>
	            <a href="<?php echo base_url('admin/google-drive-settings'); ?>" class="edu_admin_btn mr-1"><i class="fab fa-google-drive"></i> Drive Storage</a>
	        <?php endif; ?>
	        <a href="<?php echo base_url('admin/video-view-policy'); ?>" class="edu_admin_btn mr-2"><i class="fa fa-eye"></i> View Policies</a>
            <?php echo ($role != 'student')?'<a href="#add_video_popup" class="edu_admin_btn openPopupLink edu_admin_btn_video"><i class="icofont-plus"></i>'.html_escape($this->common->languageTranslator('ltr_add_video')).'</a>':''; ?>
	    </div>
	    
        
        <div class="createDivWrapper edu_add_question create_ppr_popup hide">
    		<div class="edu_admin_informationdiv sectionHolder">
    		    <div class="ppr_popup_inner">
        			<div class="row align-items-center text-center">
        			    <div class="col-lg-12 col-md-12 col-sm-12 col-12">
					<?php if($role != 'student'){?>
                    <button class="multiDelete btn_delete btn btn-primary"  data-placement="top" title="Delete" data-table="video_lectures" data-column="id"><?php echo html_escape($this->common->languageTranslator('ltr_delete'));?>
                    </button>
                    <button class="paidPreviewVideo btn_delete btn btn-primary"  data-placement="top" title="Delete" data-table="video_lectures" data-column="id"><?php echo html_escape($this->common->languageTranslator('ltr_not_preview'));?>
                    </button>
                    <button class="freePreviewVideo btn_delete btn btn-primary"  data-placement="top" title="Delete" data-table="video_lectures" data-column="id"><?php echo html_escape($this->common->languageTranslator('ltr_preview'));?>
                    </button>
                    <?php }?>
        		</div>
					</div>
        		</div>
    		</div>
		</div>
		<?php 
    		if(!empty($video_data)){
    		?> 
	    <div class="edu_table_wrapper">
			<div class="edu_admin_informationdiv sectionHolder">
                <div class="tableFullWrapper edu_main_wrapper">
	                <div id="folder_view_search_bar" class="mb-3">
                      <div class="input-group" style="box-shadow: 0 4px 12px rgba(0,0,0,0.02); border-radius: 8px; overflow: hidden; border: 1px solid #e8edf5;">
                        <div class="input-group-prepend"><span class="input-group-text bg-white border-0"><i class="icofont-search text-muted" style="font-size:18px;"></i></span></div>
                        <input type="text" id="folder_search_input" class="form-control border-0" placeholder="Search batches, subjects, chapters, or videos..." style="box-shadow:none; border:none; height:45px; font-size:15px; outline:none;">
                      </div>
                    </div>
                    <div id="folder_top_filter_bar" class="mt-3"><div class="row"><div class="col-lg-3 col-md-3 col-sm-12 mb-2"><select id="folder_filter_batch" class="form-control"><option>Select Batch</option></select></div><div class="col-lg-3 col-md-3 col-sm-12 mb-2"><select id="folder_filter_subject" class="form-control"><option>Select Subject</option></select></div><div class="col-lg-3 col-md-3 col-sm-12 mb-2"><select id="folder_filter_chapter" class="form-control"><option>Select Chapter</option></select></div><div class="col-lg-2 col-md-3 col-sm-12 mb-2"><button type="button" id="folder_filter_search" class="edu_admin_btn w-100">Search</button></div></div></div>
	                    <div id="folder_view_container" class="mt-4 mb-4" aria-live="polite"><div class="text-center py-4 text-muted" style="font-size:14px;"><i class="fas fa-spinner fa-spin mr-2"></i> Loading batches...</div></div>
                    <?php if(!empty($video_data) && $role != 'student'){ ?>
        <div class="edu_table_wrapper mb_30" style="display:none;">
            <div class="edu_admin_informationdiv sectionHolder">
                <div class="row">
                    <div class="col-lg-3 col-md-3 col-sm-12 col-xs-12 res-bottom-20">
                        <div class="form-group">
                            <span>
                                <select class="form-control edu_selectbox_with_search" id="filter_video_batch" name="filter_video_batch" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_batch'));?>">
                                    <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_batch'));?></option>
                                    <?php
                                    if(!empty($batch)){
                                        foreach($batch as $bat){
                                            echo '<option value="'.$bat['id'].'">'.$bat['batch_name'].'</option>';
                                        }
                                    }
                                    ?>
                                </select>
                            </span>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-3 col-sm-12 col-xs-12 res-bottom-20">
                        <div class="form-group">
                            <span>
                                <select class="form-control video_subject filter_subject edu_selectbox_with_search" id="filter_video_subject" name="filter_subject" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_subject'));?>" data-count="no">
                                    <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_subject'));?></option>
                                    <?php
                                    if(!empty($subject)){
                                        foreach($subject as $sub){
                                            echo '<option value="'.$sub['id'].'">'.$sub['subject_name'].'</option>';
                                        }
                                    }
                                    ?> 
                                </select>
                            </span>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-3 col-sm-12 col-xs-12 res-bottom-20">
                        <div class="form-group">
                            <span>
                                <select  class="form-control filter_chapter get_chapter edu_selectbox_with_search" id="filter_video_chapter" name="filter_chapter" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_chapter'));?>"> 
                                    <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_chapter'));?></option>
                                </select>
                            </span>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-3 col-sm-12 col-xs-12">
                        <div class="form-group">
                            <span>
                                <div class="pxn_admin_btnsection">
                                    <input type="button" value="<?php echo html_escape($this->common->languageTranslator('ltr_search'));?>" class="btn btn-primary searchVideo"/>
                                </div>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
                    <?php }else if(!empty($video_data) && $role == 'student'){ ?>
        <div class="edu_table_wrapper mb_30" style="display:none;">
			<div class="edu_admin_informationdiv sectionHolder">
				<div class="row">
					<div class="col-lg-4 col-md-4 col-sm-12 col-xs-12 res-bottom-20">
						<div class="form-group">
							<span>
                                <select class="form-control video_subject filter_subject edu_selectbox_with_search" id="filter_video_subject" name="filter_subject" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_subject'));?>" data-count="no">
                                    <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_subject'));?></option>
                                    <?php
                                    if(!empty($subject)){
                                        foreach($subject as $sub){
                                            echo '<option value="'.$sub['id'].'">'.$sub['subject_name'].'</option>';
                                        }
                                    }
                                    ?> 
                                </select>
							</span>
						</div>
					</div>
                    <div class="col-lg-4 col-md-4 col-sm-12 col-xs-12 res-bottom-20">
						<div class="form-group">
							<span>
                                <select  class="form-control filter_chapter get_chapter edu_selectbox_with_search" id="filter_video_chapter" name="filter_chapter" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_chapter'));?>"> 
                                    <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_chapter'));?></option>
                                </select>
							</span>
						</div>
					</div>
					<div class="col-lg-4 col-md-4 col-sm-12 col-xs-12">
						<div class="form-group">
							<span>
								<div class="pxn_admin_btnsection">
									<input type="button" value="<?php echo html_escape($this->common->languageTranslator('ltr_search'));?>" class="btn btn-primary searchVideo"/>
								</div>
							</span>
						</div>
					</div>
				</div>
			</div>
		</div>
        <?php } ?>
                    <table class="server_datatable datatable table table-striped table-hover dt-responsive legacy-video-table-source" cellspacing="0" width="100%" data-url="ajaxcall/video_table" aria-hidden="true">
                        <thead>
                            <tr>
                                <?php echo ($role != 'student')?'<th><input type="checkbox" class="checkAllAttendance"></th>':''; ?>
                                <th>#</th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_title'));?></th>
                                <?php echo ($role != 'student')?'<th>'.html_escape($this->common->languageTranslator('ltr_batch')).'</th>':''; ?>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_subject'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_chapter'));?></th>
                               
                                <?php echo ($role != 'student')?'<th>'.html_escape($this->common->languageTranslator('ltr_Source')).'</th>':''; ?>
                                <?php echo ($role != 'student')?'<th>'.html_escape($this->common->languageTranslator('ltr_preview')).'</th>':''; ?>
                                <?php echo ($role != 'student')?'<th>'.html_escape($this->common->languageTranslator('ltr_status')).'</th>':''; ?>
                                <?php echo ($role == 1)?'<th>'.html_escape($this->common->languageTranslator('ltr_added_by')).'</th>':''; ?>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_actions'));?></th>
                            </tr>
                        </thead>
    			        <tbody>
    			        </tbody>
    		        </table> 
		        </div>
			</div> 
		</div>
		<?php 
			}else{ 
			    if($role=='student'){
    		        echo '<section class="edu_admin_content">
                        <div class="edu_admin_right sectionHolder edu_add_users">
                            <div class="edu_admin_informationdiv edu_main_wrapper">
                                <div class="eac_text eac_page_re">'.html_escape($this->common->languageTranslator('ltr_video_no_data_student')).'</div>
                            </div>
                        </div>
                    </section>';
    		    }else if($role==3){
    		         echo '<section class="edu_admin_content">
                        <div class="edu_admin_right sectionHolder edu_add_users">
                            <div class="edu_admin_informationdiv edu_main_wrapper">
                                <div class="eac_text eac_page_re">'.html_escape($this->common->languageTranslator('ltr_video_no_data_teacher')).'</div>
                            </div>
                        </div>
                    </section>';
    		    }else{
			     echo '<section class="edu_admin_content">
                        <div class="edu_admin_right sectionHolder edu_add_users">
                            <div class="edu_admin_informationdiv edu_main_wrapper">
                                <div class="eac_text eac_page_re">'.html_escape($this->common->languageTranslator('ltr_video_no_data_admin')).'</div>
                            </div>
                        </div>
                    </section>';
    		    }
			} ?>
	</div>
</section>


<!-- video Pop Up Start  -->
<style>
/* ─── Redesigned Premium Video Popup CSS ─── */
.video-popup-container {
    max-width: 760px;
    width: calc(100% - 24px);
    margin: 30px auto;
    background: #ffffff;
    border-radius: 20px;
    box-shadow: 0 20px 50px rgba(15,23,42,0.15);
    overflow: hidden;
    border: 1px solid rgba(226, 232, 240, 0.8);
}
.video-popup-header {
    background: linear-gradient(135deg, var(--Primary-Color, #1e3a5f) 0%, color-mix(in srgb, var(--Primary-Color, #1e3a5f) 70%, #2563eb) 100%);
    padding: 24px;
    color: #ffffff;
}
.video-popup-header h4 {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -0.5px;
    color: #ffffff !important;
}
.video-popup-body {
    padding: 32px;
}
.video-popup-container .hide {
    display: none !important;
}
.video-source-selector {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 24px;
}
.video-source-card {
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    padding: 14px 6px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.22, 1, 0.36, 1);
    background: #fff;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-width: 0;
}
.video-source-card:hover {
    border-color: var(--Primary-Color, #1e3a5f);
    background: #f8fafc;
}
.video-source-card.active {
    border-color: var(--Primary-Color, #1e3a5f);
    background: rgba(30,58,95,0.04);
}
.video-source-card i {
    font-size: 23px;
    color: var(--Primary-Color, #1e3a5f);
}
.video-source-card span {
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    line-height: 1.25;
    overflow-wrap: break-word;
    word-break: break-word;
    max-width: 100%;
}
.gdrive-status-banner {
    border-radius: 10px;
    padding: 11px 14px;
    font-size: 13px;
    line-height: 1.45;
    margin-bottom: 14px;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
    overflow-wrap: break-word;
    word-break: break-word;
}
.gdrive-status-banner.connected {
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #065f46;
}
.gdrive-status-banner.disconnected {
    background: #fffbeb;
    border: 1px solid #fde68a;
    color: #92400e;
}
.video-popup-body label {
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 6px;
    display: block;
}
.video-popup-body .form-control {
    border-radius: 10px;
    border: 1.5px solid #cbd5e1;
    padding: 10px 14px;
    font-size: 14px;
    transition: all 0.2s;
    height: auto;
}
.video-popup-body .form-control:focus {
    border-color: var(--Primary-Color, #1e3a5f);
    box-shadow: 0 0 0 3px rgba(30,58,95,0.1);
}

@media(max-width:767.98px) {
    .video-popup-body {
        padding: 20px;
    }
    .video-source-selector {
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
    }
}
@media(max-width:480px) {
    .video-source-selector {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<div id="add_video_popup" class="video-popup-container mfp-hide">
    <div class="video-popup-header d-flex align-items-center justify-content-between">
        <h4 id="myModalLabel1" data-add-label="<?php echo html_escape($this->common->languageTranslator('ltr_add_video'));?>" style="margin:0;"><?php echo html_escape($this->common->languageTranslator('ltr_add_video'));?></h4>
        <button type="button" class="close text-white border-0 bg-transparent" onclick="if(window.resetVideoModalForm){window.resetVideoModalForm($('#add_video_popup'));}else{$('#add_video_popup input[name=id]').val('');} $.magnificPopup.close();" style="font-size:24px; line-height:1; cursor:pointer; outline:none; padding:0; margin:0;">&times;</button>
    </div>
    <div class="video-popup-body">
        <form class="pxn_amin form" method="post" id="uploadForm">
            <input type="hidden" name="id" value="">
            <input type="hidden" name="preview_type" value="not_preview">
            
            <div class="row">
                <!-- Title Field -->
                <div class="col-12 mb-3">
                    <div class="form-group">
                        <label><?php echo html_escape($this->common->languageTranslator('ltr_title'));?> <sup>*</sup></label>
                        <input type="text" class="form-control require video_title" name="title" placeholder="e.g. Introduction to Calculus">
                    </div>
                </div>

                <!-- Batch Selection -->
                <div class="col-12 mb-3">
                    <div class="form-group">
                        <label><?php echo html_escape($this->common->languageTranslator('ltr_batch'));?> <sup>*</sup></label>
                        <select class="form-control require video_batch" name="batch[]" multiple="multiple" style="width:100%;" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_batch'));?>">
                            <?php 
                            if(!empty($batch)) {
                                foreach($batch as $bat){ 
                                    echo '<option value="'.$bat['id'].'" >'.$bat['batch_name'].'</option>';
                                }
                            } ?>
                        </select>
                    </div>
                </div>

                <!-- Subject Selection -->
                <div class="col-md-6 col-12 mb-3">
                    <div class="form-group">
                        <label><?php echo html_escape($this->common->languageTranslator('ltr_subject'));?> <sup>*</sup></label>
                        <select class="form-control require video_subject filter_subject" name="subject" style="width:100%;" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_subject'));?>" data-count="no">
                            <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_subject'));?></option>
                            <?php if(!empty($subject)) {
                                foreach($subject as $sub){ 
                                    echo '<option value="'.$sub['id'].'" >'.$sub['subject_name'].'</option>';
                                }
                            } ?>
                        </select>
                    </div>
                </div>

                <!-- Chapter Selection -->
                <div class="col-md-6 col-12 mb-3">
                    <div class="form-group">
                        <label><?php echo html_escape($this->common->languageTranslator('ltr_chapter'));?> <sup>*</sup></label>
                        <select class="form-control require filter_chapter" name="topic" style="width:100%;" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_chapter'));?>">
                            <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_chapter'));?></option>
                        </select>
                    </div>
                </div>

                <!-- Source Selector Card Layout -->
                <div class="col-12 mb-4">
                    <label><?php echo html_escape($this->common->languageTranslator('ltr_Source'));?> <sup>*</sup></label>
                    <div class="video-source-selector">
                        <div class="video-source-card active" data-source="youtube">
                            <i class="fab fa-youtube"></i>
                            <span>YouTube</span>
                        </div>
                        <div class="video-source-card" data-source="vimeo">
                            <i class="fab fa-vimeo-v"></i>
                            <span>Vimeo</span>
                        </div>
                        <div class="video-source-card" data-source="gdrive">
                            <i class="fab fa-google-drive"></i>
                            <span>Google Drive</span>
                        </div>
                    </div>
                    
                    <!-- Hidden radios to keep standard form posts working -->
                    <div style="display:none;">
                        <input type="radio" name="video_type" id="inlineRadio1" value="youtube" checked>
                        <input type="radio" name="video_type" id="inlineRadio2" value="vimeo">
                        <input type="radio" name="video_type" id="inlineRadio3" value="dropbox">
                        <input type="radio" name="video_type" id="inlineRadio4" value="embed">
                        <input type="radio" name="video_type" id="inlineRadio5" value="video">
                        <input type="radio" name="video_type" id="inlineRadio6" value="gdrive">
                    </div>
                </div>

                <!-- URL or File Input Field -->
                <div class="col-12 mb-3">
                    <div class="form-group video_type_all">
                        <label id="video_url_label"><?php echo html_escape($this->common->languageTranslator('ltr_url'));?> <sup>*</sup></label>
                        <input type="text" class="form-control require video_url" name="url" data-valid="youtube" data-error="<?php echo html_escape($this->common->languageTranslator('ltr_valid_url_msg'));?>" placeholder="Paste video link here..." data-symb="no">
                    </div>
                    <div class="form-group hide video_type_video">
                        <label><?php echo html_escape($this->common->languageTranslator('ltr_file'));?> <sup>*</sup></label>
                        <input type="file" class="form-control video_file" name="video_file" data-valid="video" data-error="<?php echo html_escape($this->common->languageTranslator('ltr_video_msg'));?>" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_file'));?>" data-symb="no">
                        <p class="fileNameShow edu_top_10 font-weight-bold text-primary"></p>
                    </div>
                    <div class="form-group hide video_type_gdrive">
                        <?php if (!$gdrive_connected): ?>
                            <div class="gdrive-status-banner disconnected">
                                <div>
                                    <strong><i class="fa fa-exclamation-triangle mr-1"></i> Google Drive Not Connected</strong>
                                    <div style="font-size:12px;margin-top:2px;">
                                        <?php if ((int) $role === 1): ?>
                                            Connect your institute Google Drive account before uploading private Drive lectures.
                                        <?php else: ?>
                                            Ask your Institute Admin to connect Google Drive in Drive Storage settings before uploading.
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if ((int) $role === 1): ?>
                                    <a href="<?php echo base_url('admin/google-drive-settings'); ?>" class="btn btn-sm btn-warning font-weight-bold" style="white-space:nowrap;">Connect Drive &rarr;</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <label for="gdrive_existing_file_id">Paste Private Google Drive Video Link or File ID <sup>*</sup></label>
                        <input type="text" id="gdrive_existing_file_id" class="form-control" placeholder="Paste Google Drive link (https://drive.google.com/file/d/.../view) or File ID" autocomplete="off">
                        <div id="gdrive_parsed_id_hint" class="small mt-1" style="color:#047857;font-weight:600;overflow-wrap:break-word;word-break:break-word;"></div>
                        <div class="small text-muted mt-1" style="font-size:11.5px;line-height:1.4;">
                            Keep the file <strong>Restricted / Private</strong> inside your connected Google Drive — students stream securely without ever seeing your Drive link.
                        </div>

                        <div class="d-flex align-items-center my-3" style="gap:10px;">
                            <div style="flex:1;height:1px;background:#e2e8f0;"></div>
                            <span style="font-size:11px;font-weight:800;color:#64748b;letter-spacing:0.05em;">OR UPLOAD VIDEO FILE DIRECTLY</span>
                            <div style="flex:1;height:1px;background:#e2e8f0;"></div>
                        </div>

                        <label for="gdrive_video_file" style="font-size:11px;color:#64748b;">Upload Local Video to Google Drive <span style="text-transform:none;font-weight:500;">(optional — 5 MB resumable chunks)</span></label>
                        <input type="file" id="gdrive_video_file" class="form-control" accept="video/mp4,video/webm,video/quicktime,video/x-matroska,.mp4,.mov,.mkv,.webm">
                        <div id="gdrive_selected_file_meta" class="small font-weight-bold text-primary mt-2" style="overflow-wrap:break-word;word-break:break-word;"></div>
                    </div>
                    
                    <div class="progress hide" style="height: 10px; border-radius: 5px; margin-top: 10px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 0%;"></div>
                    </div>
                    <div id="uploadStatus" class="mt-2 text-center small font-weight-bold"></div>
                </div>

                <!-- Description -->
                <div class="col-12 mb-4">
                    <div class="form-group">
                        <label><?php echo html_escape($this->common->languageTranslator('ltr_description'));?></label>
                        <textarea class="form-control video_description" name="description" placeholder="Write video summary or chapter objectives..." style="height: 80px;"></textarea>
                    </div>
                </div>

                <!-- Buttons -->
                <div class="col-12">
                    <div class="edu_button_wrapper d-flex gap-3 justify-content-end">
                        <button type="button" class="btn btn-secondary mr-2" onclick="$.magnificPopup.close();">Cancel</button>
                        <input type="button" value="<?php echo html_escape($this->common->languageTranslator('ltr_add'));?>" data-add-label="<?php echo html_escape($this->common->languageTranslator('ltr_add'));?>" id="video_submit_button" class="edu_admin_btn addNewVideo" />
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="<?php echo base_url('assets/js/mp4box.all.min.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/mp4-muxer.min.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/gdrive-video-compressor.js?v=4'); ?>"></script>
<script>
window.nexGdriveConnected = <?php echo $gdrive_connected ? 'true' : 'false'; ?>;
window.nexGdriveBaseUrl = "<?php echo rtrim(base_url(), '/') . '/'; ?>";

window.addEventListener('load', function() {
    var CHUNK_SIZE = 5 * 1024 * 1024; // 5 MB resumable chunks
    var MAX_CHUNK_RETRIES = 3;
    var isGdriveUploading = false;

    function notifyMsg(type, msg) {
        if (typeof toastr !== 'undefined' && toastr[type]) {
            toastr[type](msg);
        } else if (type === 'error') {
            alert(msg);
        }
    }

    function formatMB(bytes) {
        return (bytes / (1024 * 1024)).toFixed(1);
    }

    function inferVideoMimeType(file) {
        if (file && file.type && /^video\/[A-Za-z0-9.+-]+$/i.test(file.type)) {
            return file.type;
        }
        var name = (file && file.name ? file.name : '').toLowerCase();
        if (name.slice(-5) === '.webm') return 'video/webm';
        if (name.slice(-4) === '.mov') return 'video/quicktime';
        if (name.slice(-4) === '.mkv') return 'video/x-matroska';
        return 'video/mp4';
    }

    function buildTitleFilename(title, originalFileName) {
        var ext = '.mp4';
        var dotIdx = String(originalFileName || '').lastIndexOf('.');
        if (dotIdx > 0) {
            var rawExt = originalFileName.slice(dotIdx).toLowerCase();
            if (/^\.[a-z0-9]{2,6}$/.test(rawExt)) {
                ext = rawExt;
            }
        }
        var cleanTitle = String(title || '').replace(/[\\/:*?"<>|]+/g, ' ').replace(/\s+/g, ' ').trim();
        if (!cleanTitle) {
            return originalFileName || ('lecture' + ext);
        }
        if (cleanTitle.toLowerCase().slice(-ext.length) === ext) {
            return cleanTitle;
        }
        return cleanTitle + ext;
    }

    function extractDriveFileId(input) {
        var str = $.trim(String(input || ''));
        if (!str) return '';
        if (/^[A-Za-z0-9_-]{15,120}$/.test(str)) {
            return str;
        }
        var mPath = str.match(/(?:drive\.google\.com|docs\.google\.com)\/(?:u\/\d+\/)?(?:file\/)?d\/([A-Za-z0-9_-]{15,120})(?:[/?#&]|$)/i);
        if (mPath && mPath[1]) {
            return mPath[1];
        }
        var mFolder = str.match(/drive\.google\.com\/(?:drive\/)?(?:u\/\d+\/)?folders\/([A-Za-z0-9_-]{15,120})(?:[/?#&]|$)/i);
        if (mFolder && mFolder[1]) {
            return mFolder[1];
        }
        var mQuery = str.match(/(?:drive\.google\.com|drive\.usercontent\.google\.com|docs\.google\.com)\/[^#]*[?&]id=([A-Za-z0-9_-]{15,120})(?:[&#]|$)/i);
        if (mQuery && mQuery[1]) {
            return mQuery[1];
        }
        if (/^[A-Za-z0-9_-]{10,120}$/.test(str)) {
            return str;
        }
        return '';
    }

    function resetGdriveUiState(clearExistingId) {
        var fileEl = document.getElementById('gdrive_video_file');
        if (fileEl) fileEl.value = '';
        $('#gdrive_selected_file_meta').text('');
        if (clearExistingId) {
            $('#gdrive_existing_file_id').val('');
            $('#gdrive_parsed_id_hint').text('').css('color', '#047857');
        }
        $('#uploadForm .progress').addClass('hide');
        $('#uploadForm .progress-bar').css('width', '0%');
        $('#uploadStatus').text('').removeClass('text-danger text-success');
    }

    // ─── Video Source Tab Cards Interactivity ───
    $(document).on('click', '.video-source-card', function() {
        if (isGdriveUploading) return;
        var source = $(this).data('source');
        $('.video-source-card').removeClass('active');
        $(this).addClass('active');

        // Check/Select corresponding radio
        if (source === 'youtube') $('#inlineRadio1').prop('checked', true).trigger('change');
        if (source === 'vimeo') $('#inlineRadio2').prop('checked', true).trigger('change');
        if (source === 'dropbox') $('#inlineRadio3').prop('checked', true).trigger('change');
        if (source === 'embed') $('#inlineRadio4').prop('checked', true).trigger('change');
        if (source === 'video') $('#inlineRadio5').prop('checked', true).trigger('change');
        if (source === 'gdrive') $('#inlineRadio6').prop('checked', true).trigger('change');
    });

    // Mirror updates back to the UI when core radios change (e.g. during Edit flow resets)
    $('input[name="video_type"]').on('change', function() {
        var val = $(this).val();
        $('.video-source-card').removeClass('active');
        $('.video-source-card[data-source="' + val + '"]').addClass('active');

        if (val === 'gdrive') {
            $('.video_type_all, .video_type_video').addClass('hide').hide();
            $('.video_type_gdrive').removeClass('hide').show();
        } else if (val === 'video') {
            $('.video_type_gdrive, .video_type_all').addClass('hide').hide();
            $('.video_type_video').removeClass('hide').show();
        } else {
            $('.video_type_gdrive, .video_type_video').addClass('hide').hide();
            $('.video_type_all').removeClass('hide').show();
            if (val === 'embed') {
                $('#video_url_label').html('Embed Code <sup>*</sup>');
                $('.video_url').attr('placeholder', 'Paste iframe embed HTML code here...');
            } else {
                $('#video_url_label').html('Video URL <sup>*</sup>');
                $('.video_url').attr('placeholder', 'Paste video link here...');
            }
        }
    });

    // Live feedback when pasting a Google Drive URL or File ID
    $(document).on('input change', '#gdrive_existing_file_id', function() {
        var raw = $.trim($(this).val());
        var $hint = $('#gdrive_parsed_id_hint');
        if (!raw) {
            $hint.text('');
            return;
        }
        var parsedId = extractDriveFileId(raw);
        if (parsedId) {
            $hint.css('color', '#047857').text('✓ Ready — Drive File ID: ' + parsedId);
        } else {
            $hint.css('color', '#dc2626').text('Could not recognize a Google Drive link or File ID. Paste a link like https://drive.google.com/file/d/.../view');
        }
    });

    // Display chosen file size immediately
    $(document).on('change', '#gdrive_video_file', function() {
        var f = this.files && this.files[0] ? this.files[0] : null;
        if (f) {
            $('#gdrive_selected_file_meta').text('Selected for direct upload: ' + f.name + ' (' + formatMB(f.size) + ' MB)');
        } else {
            $('#gdrive_selected_file_meta').text('');
        }
    });

    // Reset Google Drive picker when opening "Add Video"
    $(document).on('click', '.edu_admin_btn_video', function() {
        $('#uploadForm input[name="id"]').val('').attr('value', '');
        $('#uploadForm input[name="preview_type"]').val('not_preview');
        if (!isGdriveUploading) {
            resetGdriveUiState(true);
            setTimeout(function() {
                if (!$('#uploadForm input[name="id"]').val()) {
                    $('#inlineRadio1').prop('checked', true).trigger('change');
                }
            }, 60);
        }
    });

    // Populate Google Drive state seamlessly when editing an existing gdrive video
    $(document).ajaxComplete(function(event, xhr, settings) {
        if (!settings || !settings.url || settings.url.indexOf('video_edit_manger') === -1) {
            return;
        }
        try {
            var rows = typeof xhr.responseJSON !== 'undefined' ? xhr.responseJSON : JSON.parse(xhr.responseText);
            if (Array.isArray(rows) && rows[0]) {
                resetGdriveUiState(true);
                if (rows[0].video_type === 'gdrive' || rows[0].video_type === 'gdrive_enc') {
                    $('#inlineRadio6').prop('checked', true).trigger('change');
                    $('#gdrive_existing_file_id').val(rows[0].url || '').trigger('input');
                    $('#uploadForm .video_url').val(rows[0].url || '');
                    $('#gdrive_selected_file_meta').text('Leave local file picker empty to keep current Drive video, or choose a file to upload a replacement.');
                }
            }
        } catch (err) {}
    });

    function sleepMs(ms) {
        if (ms <= 25 && typeof MessageChannel !== 'undefined') {
            return new Promise(function(resolve) {
                var ch = new MessageChannel();
                ch.port2.onmessage = function() { ch.port2.close(); ch.port1.close(); resolve(); };
                ch.port1.postMessage(null);
            });
        }
        if (typeof Worker !== 'undefined') {
            try {
                var wb = new Blob(['setTimeout(function(){self.postMessage(1);}, ' + Math.max(0, Number(ms) || 0) + ');'], { type: 'application/javascript' });
                var wu = URL.createObjectURL(wb);
                return new Promise(function(resolve) {
                    var wk = new Worker(wu);
                    var done = function() {
                        try { wk.terminate(); } catch (_) {}
                        try { URL.revokeObjectURL(wu); } catch (_) {}
                        resolve();
                    };
                    wk.onmessage = done;
                    wk.onerror = function() { done(); };
                });
            } catch (_) {}
        }
        return new Promise(function(resolve) { setTimeout(resolve, ms); });
    }

    function parseRangeEnd(rangeHeader) {
        if (!rangeHeader) return -1;
        var m = String(rangeHeader).match(/bytes=\d+-(\d+)/i);
        return (m && m[1]) ? parseInt(m[1], 10) : -1;
    }

    function probeUploadSessionStatus(uploadUrl, totalSize) {
        return new Promise(function(resolve) {
            var xhr = new XMLHttpRequest();
            xhr.open('PUT', uploadUrl, true);
            xhr.timeout = 30000;
            xhr.setRequestHeader('Content-Range', 'bytes */' + totalSize);
            xhr.onload = function() {
                if (xhr.status === 200 || xhr.status === 201) {
                    var parsed = null;
                    try { parsed = JSON.parse(xhr.responseText || '{}'); } catch (e) {}
                    resolve({ done: true, file: parsed });
                } else if (xhr.status === 308) {
                    var lastByte = parseRangeEnd(xhr.getResponseHeader('Range'));
                    resolve({ done: false, nextOffset: lastByte >= 0 ? (lastByte + 1) : null });
                } else {
                    resolve({ done: false, nextOffset: null });
                }
            };
            xhr.onerror = function() { resolve({ done: false, nextOffset: null }); };
            xhr.ontimeout = function() { resolve({ done: false, nextOffset: null }); };
            xhr.send();
        });
    }

    function putSingleChunk(uploadUrl, chunkBlob, startByte, endByte, totalSize, mimeType, onProgress) {
        return new Promise(function(resolve, reject) {
            var xhr = new XMLHttpRequest();
            xhr.open('PUT', uploadUrl, true);
            xhr.timeout = 180000; // 3 min per 5 MB chunk
            xhr.setRequestHeader('Content-Type', mimeType);
            xhr.setRequestHeader('Content-Range', 'bytes ' + startByte + '-' + endByte + '/' + totalSize);

            if (xhr.upload && typeof onProgress === 'function') {
                xhr.upload.onprogress = function(evt) {
                    if (evt.lengthComputable) {
                        onProgress(startByte + evt.loaded);
                    }
                };
            }

            xhr.onload = function() {
                if (xhr.status === 308) {
                    var lastByte = parseRangeEnd(xhr.getResponseHeader('Range'));
                    var nextOffset = lastByte >= 0 ? (lastByte + 1) : (endByte + 1);
                    resolve({ complete: false, nextOffset: nextOffset });
                    return;
                }
                if (xhr.status === 200 || xhr.status === 201) {
                    var data = null;
                    try { data = JSON.parse(xhr.responseText || '{}'); } catch (e) {}
                    resolve({ complete: true, file: data });
                    return;
                }
                var retryable = (xhr.status === 429 || xhr.status >= 500 || xhr.status === 0);
                var errMsg = 'Google Drive upload failed with HTTP ' + xhr.status + '.';
                try {
                    var errJson = JSON.parse(xhr.responseText || '{}');
                    if (errJson && errJson.error && errJson.error.message) {
                        errMsg = errJson.error.message;
                    }
                } catch (e) {}
                var err = new Error(errMsg);
                err.retryable = retryable;
                reject(err);
            };

            xhr.onerror = function() {
                var err = new Error('Network interruption while uploading chunk to Google Drive.');
                err.retryable = true;
                reject(err);
            };

            xhr.ontimeout = function() {
                var err = new Error('Chunk upload timed out.');
                err.retryable = true;
                reject(err);
            };

            xhr.send(chunkBlob);
        });
    }

    // ─── YouTube-Style Floating Upload Queue Dock ───
    var gdriveJobs = [];
    var gdriveJobSeq = 0;
    var gdriveQueueBusy = false;
    var gdriveDockCollapsed = false;

    function ensureUploadDock() {
        var dock = document.getElementById('nexGdriveUploadDock');
        if (dock) return dock;

        dock = document.createElement('div');
        dock.id = 'nexGdriveUploadDock';
        dock.style.cssText = 'position:fixed;bottom:18px;right:18px;width:360px;max-width:calc(100vw - 28px);background:#ffffff;border:1px solid #cbd5e1;border-radius:12px;box-shadow:0 16px 38px rgba(15,23,42,0.25);z-index:99999;overflow:hidden;font-family:inherit;';
        dock.innerHTML = ''
            + '<div id="nexDockHeader" style="background:#0f172a;color:#ffffff;padding:11px 14px;display:flex;align-items:center;justify-content:space-between;cursor:pointer;">'
            + '  <span id="nexDockTitle" style="font-size:13px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">Google Drive Uploads</span>'
            + '  <div style="display:flex;align-items:center;gap:10px;flex-shrink:0;">'
            + '    <button type="button" id="nexDockToggleBtn" style="background:transparent;border:none;color:#cbd5e1;font-size:15px;cursor:pointer;padding:0 4px;" title="Minimize / Expand">&#9662;</button>'
            + '    <button type="button" id="nexDockCloseBtn" style="background:transparent;border:none;color:#cbd5e1;font-size:17px;cursor:pointer;padding:0 2px;display:none;" title="Close">&times;</button>'
            + '  </div>'
            + '</div>'
            + '<div id="nexDockBody" style="max-height:260px;overflow-y:auto;padding:10px 12px;background:#f8fafc;"></div>';
        document.body.appendChild(dock);

        document.getElementById('nexDockToggleBtn').addEventListener('click', function(e) {
            e.stopPropagation();
            gdriveDockCollapsed = !gdriveDockCollapsed;
            renderUploadDock();
        });
        document.getElementById('nexDockHeader').addEventListener('click', function() {
            gdriveDockCollapsed = !gdriveDockCollapsed;
            renderUploadDock();
        });
        document.getElementById('nexDockCloseBtn').addEventListener('click', function(e) {
            e.stopPropagation();
            var hasActive = gdriveJobs.some(function(j) { return j.state === 'queued' || j.state === 'uploading'; });
            if (hasActive) return;
            gdriveJobs = [];
            dock.remove();
        });
        return dock;
    }

    function renderUploadDock() {
        if (!gdriveJobs.length) return;
        ensureUploadDock();

        var activeCount = 0;
        var compCount = 0;
        var doneCount = 0;
        var errCount = 0;
        gdriveJobs.forEach(function(j) {
            if (j.state === 'queued' || j.state === 'uploading') {
                activeCount++;
                if (j.phase === 'compressing') compCount++;
            }
            else if (j.state === 'done') doneCount++;
            else if (j.state === 'error') errCount++;
        });

        var titleEl = document.getElementById('nexDockTitle');
        var closeBtn = document.getElementById('nexDockCloseBtn');
        var toggleBtn = document.getElementById('nexDockToggleBtn');
        var bodyEl = document.getElementById('nexDockBody');

        if (compCount > 0) {
            titleEl.textContent = 'Compressing ' + compCount + ' video' + (compCount > 1 ? 's' : '') + ' (720p) before upload...';
            closeBtn.style.display = 'none';
        } else if (activeCount > 0) {
            titleEl.textContent = 'Uploading ' + activeCount + ' video' + (activeCount > 1 ? 's' : '') + ' to Drive...';
            closeBtn.style.display = 'none';
        } else if (errCount > 0) {
            titleEl.textContent = doneCount + ' uploaded, ' + errCount + ' failed';
            closeBtn.style.display = 'inline-block';
        } else {
            titleEl.textContent = doneCount + ' upload' + (doneCount > 1 ? 's' : '') + ' complete ✓';
            closeBtn.style.display = 'inline-block';
        }

        toggleBtn.innerHTML = gdriveDockCollapsed ? '&#9652;' : '&#9662;';
        bodyEl.style.display = gdriveDockCollapsed ? 'none' : 'block';

        bodyEl.innerHTML = '';
        gdriveJobs.slice().reverse().forEach(function(job) {
            var row = document.createElement('div');
            row.style.cssText = 'background:#ffffff;border:1px solid #e2e8f0;border-radius:8px;padding:9px 10px;margin-bottom:8px;';

            var top = document.createElement('div');
            top.style.cssText = 'display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:4px;';
            var nameEl = document.createElement('div');
            nameEl.style.cssText = 'font-size:12.5px;font-weight:700;color:#0f172a;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1;';
            nameEl.textContent = job.displayName;
            var pctEl = document.createElement('span');
            pctEl.style.cssText = 'font-size:11.5px;font-weight:700;flex-shrink:0;color:' + (job.state === 'done' ? '#047857' : (job.state === 'error' ? '#dc2626' : '#1d4ed8')) + ';';
            pctEl.textContent = job.state === 'done' ? '100%' : (job.state === 'error' ? 'Error' : (job.percent + '%'));
            top.appendChild(nameEl);
            top.appendChild(pctEl);

            var barWrap = document.createElement('div');
            barWrap.style.cssText = 'height:5px;background:#e2e8f0;border-radius:999px;overflow:hidden;margin-bottom:5px;';
            var barFill = document.createElement('div');
            barFill.style.cssText = 'height:100%;width:' + (job.state === 'done' ? 100 : job.percent) + '%;background:' + (job.state === 'done' ? '#059669' : (job.state === 'error' ? '#dc2626' : '#2563eb')) + ';transition:width 0.2s;';
            barWrap.appendChild(barFill);

            var msgRow = document.createElement('div');
            msgRow.style.cssText = 'display:flex;align-items:center;justify-content:space-between;gap:6px;';
            var msgEl = document.createElement('div');
            msgEl.style.cssText = 'font-size:11px;color:' + (job.state === 'error' ? '#dc2626' : '#64748b') + ';overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1;';
            msgEl.textContent = job.statusText;
            msgRow.appendChild(msgEl);

            if (job.state === 'error') {
                var retryBtn = document.createElement('button');
                retryBtn.type = 'button';
                retryBtn.textContent = 'Retry';
                retryBtn.style.cssText = 'background:#1e3a8a;color:#fff;border:none;border-radius:4px;padding:2px 8px;font-size:11px;font-weight:700;cursor:pointer;flex-shrink:0;';
                retryBtn.onclick = function() {
                    job.state = 'queued';
                    job.percent = 0;
                    job.statusText = 'Queued for retry...';
                    renderUploadDock();
                    processGdriveQueue();
                };
                msgRow.appendChild(retryBtn);
            }

            row.appendChild(top);
            row.appendChild(barWrap);
            row.appendChild(msgRow);
            bodyEl.appendChild(row);
        });
    }

    window.addEventListener('beforeunload', function(e) {
        var active = gdriveJobs.some(function(j) { return j.state === 'queued' || j.state === 'uploading'; });
        if (active) {
            e.preventDefault();
            e.returnValue = 'Video uploads are still running in the background.';
        }
    });

    function hexToBytes(hex) {
        var bytes = new Uint8Array(hex.length / 2);
        for (var i = 0; i < bytes.length; i++) {
            bytes[i] = parseInt(hex.substr(i * 2, 2), 16);
        }
        return bytes;
    }

    function deriveCtrCounter(baseIvBytes, byteOffset) {
        var ctr = new Uint8Array(baseIvBytes);
        var carry = Math.floor(byteOffset / 16);
        for (var i = 15; i >= 0 && carry > 0; i--) {
            var sum = ctr[i] + (carry % 256);
            ctr[i] = sum % 256;
            carry = Math.floor(carry / 256) + Math.floor(sum / 256);
        }
        return ctr;
    }

    async function uploadFileInChunksToDrive(file, uploadFileName, mimeType, subjectId, chapterId, encryptUpload, onProgress) {
        var useCrypto = Boolean(encryptUpload && window.crypto && window.crypto.subtle);
        onProgress(0, 'Initializing Google Drive upload...');

        var initResp = await new Promise(function(resolve, reject) {
            $.ajax({
                url: window.nexGdriveBaseUrl + 'admin/gdrive-video/init-upload',
                type: 'POST',
                dataType: 'json',
                data: {
                    file_name: useCrypto ? ((uploadFileName || file.name) + '.nexv') : (uploadFileName || file.name),
                    file_size: String(file.size),
                    mime_type: useCrypto ? 'application/octet-stream' : mimeType,
                    subject_id: subjectId,
                    chapter_id: chapterId || '',
                    encrypt_mode: useCrypto ? '1' : '0'
                },
                success: function(res) {
                    if (res && res.success && res.upload_url) {
                        resolve(res);
                    } else {
                        reject(new Error((res && res.message) ? res.message : 'Failed to initialize Google Drive upload session.'));
                    }
                },
                error: function(xhr) {
                    var msg = 'Failed to initialize Google Drive upload session.';
                    if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    reject(new Error(msg));
                }
            });
        });

        var uploadUrl = initResp.upload_url;
        var chunkSize = parseInt(initResp.chunk_size, 10) || CHUNK_SIZE;
        var isEncReady = Boolean(useCrypto && initResp.encrypted && initResp.enc_key && initResp.enc_iv && initResp.enc_ticket);
        var uploadMime = isEncReady ? 'application/octet-stream' : mimeType;

        async function runChunkLoopInWorker() {
            var workerSrc = [
                "function parseRangeEnd(h){if(!h)return -1;var m=String(h).match(/bytes=\\d+-(\\d+)/i);return(m&&m[1])?parseInt(m[1],10):-1;}",
                "function formatMB(b){return(b/(1024*1024)).toFixed(1);}",
                "function hexToBytes(hex){var a=new Uint8Array(hex.length/2);for(var i=0;i<a.length;i++)a[i]=parseInt(hex.substr(i*2,2),16);return a;}",
                "function deriveCtrCounter(baseIv,offset){var c=new Uint8Array(baseIv);var carry=Math.floor(offset/16);for(var i=15;i>=0&&carry>0;i--){var s=c[i]+(carry%256);c[i]=s%256;carry=Math.floor(carry/256)+Math.floor(s/256);}return c;}",
                "function sleepW(ms){return new Promise(function(r){setTimeout(r,ms);});}",
                "function probeStatus(url,tot){return new Promise(function(res){var x=new XMLHttpRequest();x.open('PUT',url,true);x.timeout=30000;x.setRequestHeader('Content-Range','bytes */'+tot);x.onload=function(){if(x.status===200||x.status===201){var p=null;try{p=JSON.parse(x.responseText||'{}');}catch(e){}res({done:true,file:p});}else if(x.status===308){var l=parseRangeEnd(x.getResponseHeader('Range'));res({done:false,nextOffset:l>=0?(l+1):null});}else res({done:false,nextOffset:null});};x.onerror=function(){res({done:false,nextOffset:null});};x.ontimeout=function(){res({done:false,nextOffset:null});};x.send();});}",
                "function putChunk(url,blob,st,en,tot,mime,onP){return new Promise(function(res,rej){var x=new XMLHttpRequest();x.open('PUT',url,true);x.timeout=180000;x.setRequestHeader('Content-Type',mime);x.setRequestHeader('Content-Range','bytes '+st+'-'+en+'/'+tot);if(x.upload&&onP){x.upload.onprogress=function(ev){if(ev.lengthComputable)onP(st+ev.loaded);};}x.onload=function(){if(x.status===308){var l=parseRangeEnd(x.getResponseHeader('Range'));res({complete:false,nextOffset:l>=0?(l+1):(en+1)});}else if(x.status===200||x.status===201){var p={};try{p=JSON.parse(x.responseText||'{}');}catch(e){}res({complete:true,file:p});}else{var err=new Error('Drive upload failed (HTTP '+x.status+')');err.retryable=x.status===408||x.status===429||x.status>=500;rej(err);}};x.onerror=function(){var e=new Error('Network interruption while uploading chunk to Google Drive.');e.retryable=true;rej(e);};x.ontimeout=function(){var e=new Error('Chunk upload timed out.');e.retryable=true;rej(e);};x.send(blob);});}",
                "self.onmessage=async function(ev){",
                "  var cfg=ev.data;",
                "  try{",
                "    var aesKey=null,baseIv=null;",
                "    if(cfg.isEncReady){aesKey=await self.crypto.subtle.importKey('raw',hexToBytes(cfg.encKey),{name:'AES-CTR'},false,['encrypt']);baseIv=hexToBytes(cfg.encIv);}",
                "    var tot=cfg.file.size,totMB=formatMB(tot),off=0,df=null;",
                "    while(off<tot){",
                "      var endB=Math.min(off+cfg.chunkSize,tot)-1;",
                "      var cb=cfg.file.slice(off,endB+1);",
                "      if(cfg.isEncReady){var pb=await cb.arrayBuffer();var ctr=deriveCtrCounter(baseIv,off);var encB=await self.crypto.subtle.encrypt({name:'AES-CTR',counter:ctr,length:64},aesKey,pb);cb=new Blob([encB],{type:'application/octet-stream'});}",
                "      var att=0,done=false;",
                "      while(!done){",
                "        try{",
                "          var r=await putChunk(cfg.uploadUrl,cb,off,endB,tot,cfg.uploadMime,function(ub){var sb=Math.min(tot,Math.max(off,ub));var p=Math.min(99,Math.round((sb/tot)*100));self.postMessage({type:'progress',pct:p,text:formatMB(sb)+' / '+totMB+' MB'});});",
                "          if(r.complete){df=r.file||{};if(!df.id){var pf=await probeStatus(cfg.uploadUrl,tot);if(pf.done&&pf.file&&pf.file.id)df=pf.file;}off=tot;done=true;}",
                "          else{off=r.nextOffset;var pd=Math.min(99,Math.round((off/tot)*100));self.postMessage({type:'progress',pct:pd,text:formatMB(off)+' / '+totMB+' MB'});done=true;}",
                "        }catch(ce){",
                "          att++;if(!ce.retryable||att>cfg.maxRetries)throw ce;",
                "          self.postMessage({type:'progress',pct:Math.min(99,Math.round((off/tot)*100)),text:'Retrying chunk ('+att+'/'+cfg.maxRetries+')...'});",
                "          await sleepW(Math.pow(2,att-1)*1000);",
                "          var pr=await probeStatus(cfg.uploadUrl,tot);",
                "          if(pr.done&&pr.file&&pr.file.id){df=pr.file;off=tot;done=true;}",
                "          else if(typeof pr.nextOffset==='number'&&pr.nextOffset>off){off=pr.nextOffset;done=true;}",
                "        }",
                "      }",
                "    }",
                "    self.postMessage({type:'done',driveFile:df});",
                "  }catch(err){",
                "    self.postMessage({type:'error',message:(err&&err.message)?err.message:'Chunk upload failed'});",
                "  }",
                "};"
            ].join('\n');

            var wb = new Blob([workerSrc], { type: 'application/javascript' });
            var wu = URL.createObjectURL(wb);
            var wk = new Worker(wu);
            return await new Promise(function(resolve, reject) {
                var clean = function() {
                    try { wk.terminate(); } catch (_) {}
                    try { URL.revokeObjectURL(wu); } catch (_) {}
                };
                wk.onmessage = function(ev) {
                    var m = ev.data || {};
                    if (m.type === 'progress') onProgress(m.pct, m.text);
                    else if (m.type === 'done') { clean(); resolve(m.driveFile); }
                    else if (m.type === 'error') { clean(); reject(new Error(m.message || 'Upload error')); }
                };
                wk.onerror = function(err) {
                    clean();
                    reject(new Error((err && err.message) ? err.message : 'Upload worker failed'));
                };
                wk.postMessage({
                    file: file,
                    uploadUrl: uploadUrl,
                    chunkSize: chunkSize,
                    uploadMime: uploadMime,
                    isEncReady: isEncReady,
                    encKey: initResp.enc_key || '',
                    encIv: initResp.enc_iv || '',
                    maxRetries: MAX_CHUNK_RETRIES
                });
            });
        }

        var driveFile = null;
        if (typeof Worker !== 'undefined') {
            driveFile = await runChunkLoopInWorker();
        } else {
            var aesKeyObj = null;
            var baseIvBytes = null;
            if (isEncReady) {
                aesKeyObj = await window.crypto.subtle.importKey('raw', hexToBytes(initResp.enc_key), { name: 'AES-CTR' }, false, ['encrypt']);
                baseIvBytes = hexToBytes(initResp.enc_iv);
            }

            var totalSize = file.size;
            var totalMB = formatMB(totalSize);
            var offset = 0;

            while (offset < totalSize) {
                var endByte = Math.min(offset + chunkSize, totalSize) - 1;
                var chunkBlob = file.slice(offset, endByte + 1);
                if (isEncReady) {
                    var plainBuf = await chunkBlob.arrayBuffer();
                    var ctr = deriveCtrCounter(baseIvBytes, offset);
                    var cipherBuf = await window.crypto.subtle.encrypt({ name: 'AES-CTR', counter: ctr, length: 64 }, aesKeyObj, plainBuf);
                    chunkBlob = new Blob([cipherBuf], { type: 'application/octet-stream' });
                }
                var attempt = 0;
                var chunkDone = false;

                while (!chunkDone) {
                    try {
                        var result = await putSingleChunk(
                            uploadUrl,
                            chunkBlob,
                            offset,
                            endByte,
                            totalSize,
                            uploadMime,
                            function(uploadedBytes) {
                                var safeBytes = Math.min(totalSize, Math.max(offset, uploadedBytes));
                                var pct = Math.min(99, Math.round((safeBytes / totalSize) * 100));
                                onProgress(pct, formatMB(safeBytes) + ' / ' + totalMB + ' MB');
                            }
                        );

                        if (result.complete) {
                            driveFile = result.file || {};
                            if (!driveFile.id) {
                                var probedFinal = await probeUploadSessionStatus(uploadUrl, totalSize);
                                if (probedFinal.done && probedFinal.file && probedFinal.file.id) {
                                    driveFile = probedFinal.file;
                                }
                            }
                            offset = totalSize;
                            chunkDone = true;
                        } else {
                            offset = result.nextOffset;
                            var pctDone = Math.min(99, Math.round((offset / totalSize) * 100));
                            onProgress(pctDone, formatMB(offset) + ' / ' + totalMB + ' MB');
                            chunkDone = true;
                        }
                    } catch (chunkErr) {
                        attempt++;
                        if (!chunkErr.retryable || attempt > MAX_CHUNK_RETRIES) {
                            throw chunkErr;
                        }
                        var delayMs = Math.pow(2, attempt - 1) * 1000;
                        onProgress(Math.min(99, Math.round((offset / totalSize) * 100)), 'Retrying chunk (' + attempt + '/' + MAX_CHUNK_RETRIES + ')...');
                        await sleepMs(delayMs);

                        var probe = await probeUploadSessionStatus(uploadUrl, totalSize);
                        if (probe.done && probe.file && probe.file.id) {
                            driveFile = probe.file;
                            offset = totalSize;
                            chunkDone = true;
                        } else if (typeof probe.nextOffset === 'number' && probe.nextOffset > offset) {
                            offset = probe.nextOffset;
                            chunkDone = true;
                        }
                    }
                }
            }
        }

        if (!driveFile || !driveFile.id) {
            throw new Error('Upload completed, but Google Drive did not return a file ID.');
        }

        onProgress(99, 'Verifying file & saving lecture...');

        await new Promise(function(resolve, reject) {
            $.ajax({
                url: window.nexGdriveBaseUrl + 'admin/gdrive-video/verify-file',
                type: 'POST',
                dataType: 'json',
                data: { file_id: driveFile.id },
                success: function(vRes) {
                    if (vRes && vRes.success) {
                        resolve(vRes.file);
                    } else {
                        reject(new Error((vRes && vRes.message) ? vRes.message : 'Could not verify uploaded file on Google Drive.'));
                    }
                },
                error: function(xhr) {
                    var msg = 'Could not verify uploaded file on Google Drive.';
                    if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    reject(new Error(msg));
                }
            });
        });

        return { fileId: driveFile.id, encrypted: isEncReady, encTicket: isEncReady ? initResp.enc_ticket : '' };
    }

    async function processGdriveQueue() {
        if (gdriveQueueBusy) return;
        gdriveQueueBusy = true;
        var runLoop = async function() {
            while (true) {
                var nextJob = null;
                for (var i = 0; i < gdriveJobs.length; i++) {
                    if (gdriveJobs[i].state === 'queued') {
                        nextJob = gdriveJobs[i];
                        break;
                    }
                }
                if (!nextJob) break;

                nextJob.state = 'uploading';
                nextJob.phase = 'compressing';
                renderUploadDock();

                var activeUploadFile = nextJob.file;
                var activeMime = nextJob.mimeType;
                var activeUploadName = nextJob.uploadFileName;
                try {
                    nextJob.compSummary = '';
                    if (window.NexGdriveVideoCompressor && window.NexGdriveVideoCompressor.isSupported()) {
                        try {
                            nextJob.percent = 0;
                            nextJob.statusText = 'Preparing 720p browser compression...';
                            renderUploadDock();
                            var compFn = window.NexGdriveVideoCompressor.compressVideoInWorker || window.NexGdriveVideoCompressor.compressVideo;
                            var compRes = await compFn({
                                file: activeUploadFile,
                                preset: nextJob.compressPreset || 'standard',
                                onProgress: function(cpct, cmsg) {
                                    nextJob.percent = Math.min(99, Math.round(cpct));
                                    nextJob.statusText = cmsg || ('Compressing: ' + cpct + '%');
                                    renderUploadDock();
                                }
                            });
                            if (compRes && !compRes.skipped && compRes.file) {
                                activeUploadFile = compRes.file;
                                activeMime = 'video/mp4';
                                activeUploadName = buildTitleFilename(nextJob.displayName, compRes.file.name);
                                nextJob.compSummary = formatMB(compRes.origBytes) + ' -> ' + formatMB(compRes.compressedBytes) + ' MB';
                                nextJob.statusText = 'Compressed (' + nextJob.compSummary + '). Starting upload...';
                            } else if (compRes && compRes.reason) {
                                nextJob.compSummary = compRes.reason;
                                nextJob.statusText = compRes.reason;
                                notifyMsg('warning', nextJob.displayName + ': ' + compRes.reason);
                            }
                            compRes = null;
                            renderUploadDock();
                        } catch (compErr) {
                            console.warn('Browser video compression failed:', compErr);
                            var errTxt = (compErr && compErr.message) ? compErr.message : 'Unknown encoder error';
                            nextJob.compSummary = 'Fallback orig (' + errTxt + ')';
                            nextJob.statusText = 'Compression fallback: ' + errTxt;
                            notifyMsg('warning', nextJob.displayName + ': Compression fallback (' + errTxt + ')');
                            renderUploadDock();
                        }
                    } else {
                        nextJob.compSummary = 'WebCodecs unsupported in browser';
                        notifyMsg('warning', 'Your browser does not support WebCodecs 720p compression; uploading original file.');
                    }

                    nextJob.phase = 'uploading';
                    nextJob.percent = 0;
                    renderUploadDock();

                    var uploadOut = await uploadFileInChunksToDrive(
                        activeUploadFile,
                        activeUploadName,
                        activeMime,
                        nextJob.subjectId,
                        nextJob.chapterId,
                        Boolean(nextJob.encryptMode),
                        function(pct, msg) {
                            nextJob.percent = pct;
                            nextJob.statusText = nextJob.compSummary ? (nextJob.compSummary + ' · ' + msg) : msg;
                            renderUploadDock();
                        }
                    );

                    nextJob.formData.set('video_type', uploadOut.encrypted ? 'gdrive_enc' : 'gdrive');
                    nextJob.formData.set('url', uploadOut.fileId);
                    if (uploadOut.encrypted && uploadOut.encTicket) {
                        nextJob.formData.set('enc_ticket', uploadOut.encTicket);
                        nextJob.formData.set('enc_orig_mime', activeMime || 'video/mp4');
                        nextJob.formData.set('enc_orig_size', String(activeUploadFile.size || 0));
                    }

                    var saveResp = await new Promise(function(resolve, reject) {
                        $.ajax({
                            url: window.nexGdriveBaseUrl + 'ajaxcall/add_video',
                            type: 'POST',
                            data: nextJob.formData,
                            processData: false,
                            contentType: false,
                            dataType: 'json',
                            success: function(res) { resolve(res); },
                            error: function() { reject(new Error('Failed to save lecture metadata.')); }
                        });
                    });

                    if (saveResp && (saveResp.status == 1 || saveResp.status === true)) {
                        nextJob.state = 'done';
                        nextJob.percent = 100;
                        nextJob.statusText = 'Uploaded as "' + activeUploadName + '" (' + formatMB(activeUploadFile ? activeUploadFile.size : 0) + ' MB) & saved ✓';
                        nextJob.file = null;
                        nextJob.formData = null;
                        notifyMsg('success', '"' + nextJob.displayName + '" uploaded & saved.');
                        if ($.fn.DataTable && $('.server_datatable').length && $.fn.DataTable.isDataTable('.server_datatable')) {
                            $('.server_datatable').DataTable().ajax.reload(null, false);
                        }
                    } else {
                        throw new Error((saveResp && saveResp.msg) ? saveResp.msg : 'Unable to save video lecture.');
                    }
                } catch (err) {
                    nextJob.state = 'error';
                    nextJob.statusText = (err && err.message) ? err.message : 'Upload failed.';
                    notifyMsg('error', nextJob.displayName + ': ' + nextJob.statusText);
                } finally {
                    activeUploadFile = null;
                    renderUploadDock();
                    await sleepMs(150);
                }
            }
        };
        try {
            if (navigator.locks && typeof navigator.locks.request === 'function') {
                await navigator.locks.request('nex_gdrive_upload_queue', { mode: 'exclusive' }, runLoop);
            } else {
                await runLoop();
            }
        } finally {
            gdriveQueueBusy = false;
        }
    }

    // ─── Intercept .addNewVideo in Capture Phase when video_type === 'gdrive' ───
    document.addEventListener('click', function(e) {
        var btn = e.target && e.target.closest ? e.target.closest('.addNewVideo') : null;
        if (!btn) return;

        var selectedType = $('input[name="video_type"]:checked').val();
        if (selectedType !== 'gdrive') {
            return; // Let standard YouTube/Vimeo/Dropbox/Embed/Upload flow run untouched
        }

        e.preventDefault();
        e.stopPropagation();
        if (typeof e.stopImmediatePropagation === 'function') {
            e.stopImmediatePropagation();
        }

        if (isGdriveUploading) {
            return;
        }

        var $form = $('#uploadForm');
        var title = $.trim($form.find('.video_title').val());
        var batches = $form.find('.video_batch').val();
        var subject = $.trim($form.find('select[name="subject"]').val());
        var topic = $.trim($form.find('select[name="topic"]').val());
        var fileInput = document.getElementById('gdrive_video_file');
        var chosenFile = (fileInput && fileInput.files && fileInput.files[0]) ? fileInput.files[0] : null;
        var rawLinkOrId = $.trim($('#gdrive_existing_file_id').val());
        var parsedDriveId = extractDriveFileId(rawLinkOrId);

        if (!title) {
            notifyMsg('error', 'Please enter a Video Title.');
            return;
        }
        if (!batches || (Array.isArray(batches) && batches.length === 0)) {
            notifyMsg('error', 'Please select at least one Batch.');
            return;
        }
        if (!subject) {
            notifyMsg('error', 'Please select a Subject.');
            return;
        }
        if (!topic) {
            notifyMsg('error', 'Please select a Chapter.');
            return;
        }
        if (!chosenFile && !rawLinkOrId) {
            notifyMsg('error', 'Paste your Google Drive video link (or File ID), or choose a local video file to upload.');
            return;
        }
        if (!chosenFile && !parsedDriveId) {
            notifyMsg('error', 'Invalid Google Drive link or File ID. Paste a link like https://drive.google.com/file/d/.../view');
            return;
        }
        if (chosenFile && !window.nexGdriveConnected) {
            notifyMsg('error', 'Google Drive is not connected yet. Connect Google Drive in Drive Storage settings first.');
            return;
        }

        // If local file selected, queue background upload (like YouTube Studio) and close modal immediately
        if (chosenFile) {
            var mimeType = inferVideoMimeType(chosenFile);
            var uploadFileName = buildTitleFilename(title, chosenFile.name);
            var snapshotFd = new FormData(document.getElementById('uploadForm'));
            snapshotFd.delete('video_file');
            snapshotFd.set('video_type', 'gdrive');

            gdriveJobs.push({
                id: ++gdriveJobSeq,
                displayName: title,
                uploadFileName: uploadFileName,
                file: chosenFile,
                mimeType: mimeType,
                subjectId: subject,
                chapterId: topic,
                encryptMode: true,
                compressMode: true,
                compressPreset: 'standard',
                phase: 'compressing',
                formData: snapshotFd,
                state: 'queued',
                percent: 0,
                statusText: 'Queued for 720p compression & encryption (' + formatMB(chosenFile.size) + ' MB)...'
            });

            gdriveDockCollapsed = false;
            renderUploadDock();
            processGdriveQueue();

            // Reset modal so teacher can immediately add another video
            if (window.resetVideoModalForm) {
                window.resetVideoModalForm($('#add_video_popup'));
            } else {
                $form[0].reset();
                $form.find('input[name="id"]').val('').attr('value', '');
                $form.find('select').trigger('change');
            }
            resetGdriveUiState(true);
            if ($.magnificPopup) {
                $.magnificPopup.close();
            }
            notifyMsg('info', 'Upload started in background as "' + uploadFileName + '". You can add more videos.');
            return;
        }

        var $btn = $(btn);
        var originalLabel = $btn.val();
        isGdriveUploading = true;
        $btn.prop('disabled', true).val('Saving...');

        (async function() {
            try {
                var finalFileId = parsedDriveId;

                if (fileInput) fileInput.value = '';
                $('#gdrive_existing_file_id').val(finalFileId);
                $form.find('.video_url').val(finalFileId);

                var formData = new FormData(document.getElementById('uploadForm'));
                formData.delete('video_file');
                formData.set('video_type', 'gdrive');
                formData.set('url', finalFileId);

                var saveResp = await new Promise(function(resolve, reject) {
                    $.ajax({
                        url: window.nexGdriveBaseUrl + 'ajaxcall/add_video',
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        dataType: 'json',
                        success: function(res) { resolve(res); },
                        error: function() { reject(new Error('Failed to save lecture metadata.')); }
                    });
                });

                if (saveResp && (saveResp.status == 1 || saveResp.status === true)) {
                    $('#uploadStatus').removeClass('text-danger').addClass('text-success').text('Saved!');
                    notifyMsg('success', saveResp.msg || 'Video lecture saved successfully.');
                    if (window.resetVideoModalForm) {
                        window.resetVideoModalForm($('#add_video_popup'));
                    } else {
                        $form.find('input[name="id"]').val('').attr('value', '');
                    }
                    resetGdriveUiState(true);
                    if ($.magnificPopup) {
                        $.magnificPopup.close();
                    }
                    if ($.fn.DataTable && $('.server_datatable').length && $.fn.DataTable.isDataTable('.server_datatable')) {
                        $('.server_datatable').DataTable().ajax.reload(null, false);
                    } else {
                        window.location.reload();
                    }
                } else {
                    throw new Error((saveResp && saveResp.msg) ? saveResp.msg : 'Unable to save video lecture.');
                }
            } catch (err) {
                var message = (err && err.message) ? err.message : 'Save failed. Please try again.';
                $('#uploadStatus').removeClass('text-success').addClass('text-danger').text(message);
                notifyMsg('error', message);
            } finally {
                isGdriveUploading = false;
                $btn.prop('disabled', false).val(originalLabel);
            }
        })();
    }, true);

    // ─── Intercept Admin/Teacher .viewVideo preview for Google Drive lectures ───
    document.addEventListener('click', function(e) {
        var viewBtn = e.target && e.target.closest ? e.target.closest('.viewVideo') : null;
        if (!viewBtn) return;

        var vType = $(viewBtn).attr('data-type') || '';
        if (vType !== 'gdrive' && vType !== 'gdrive_enc') return;

        e.preventDefault();
        e.stopPropagation();
        if (typeof e.stopImmediatePropagation === 'function') {
            e.stopImmediatePropagation();
        }

        var streamUrl = $(viewBtn).attr('data-url') || '';
        var desc = $(viewBtn).attr('data-desc') || '';
        if (!streamUrl) {
            notifyMsg('error', 'Preview stream URL is unavailable.');
            return;
        }

        var $container = $('#view_video_popup .videoIframeShow');
        $container.empty();

        var $col = $('<div class="col-lg-12 col-md-12 col-sm-12 col-12"></div>');
        var $video = $('<video controls autoplay playsinline controlsList="nodownload" preload="metadata" oncontextmenu="return false;"></video>');
        $video.css({
            width: '100%',
            maxHeight: '72vh',
            background: '#000',
            borderRadius: '10px',
            outline: 'none'
        });
        $video.attr('src', streamUrl);
        $col.append($video);

        if ($.trim(desc) !== '') {
            var $descEl = $('<p class="mt-3 mb-0 text-muted" style="overflow-wrap:break-word;word-break:break-word;"></p>').text(desc);
            $col.append($descEl);
        }

        $container.append($col);

        if ($.magnificPopup) {
            $.magnificPopup.open({
                items: {
                    src: '#view_video_popup',
                    type: 'inline'
                },
                callbacks: {
                    close: function() {
                        $('#view_video_popup .videoIframeShow').empty();
                    }
                }
            });
        }
    }, true);
});
</script>
<!-- view Pop Up Start  -->
<div id="view_video_popup" class="edu_popup_container mfp-hide">
    <div class="edu_popup_wrapper">
        <div class="edu_popup_inner">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h4 class="edu_sub_title mb-0" id="viewVideoTopic"><?php echo html_escape($this->common->languageTranslator('ltr_view_video'));?></h4>
                <button type="button" class="close border-0 bg-transparent" onclick="$.magnificPopup.close();" style="font-size:24px; line-height:1; cursor:pointer; outline:none; padding:0; margin:0; color:#475569;">&times;</button>
            </div>
            <div class="row videoIframeShow">
            </div>
        </div>
    </div>
</div>

<style>
.edu_folder_subject_card {
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.02);
    border: 1px solid #e8edf5;
    overflow: hidden;
}
.edu_folder_subject_header {
    background: #ffffff;
    transition: background 0.2s ease;
}
.edu_folder_subject_header:hover {
    background: #f8fafc;
}
.edu_folder_chapter_card {
    border-radius: 8px;
    border: 1px solid #eef2f6;
    overflow: hidden;
}
.edu_folder_chapter_header {
    background: #f1f5f9;
    transition: background 0.2s ease;
}
.edu_folder_chapter_header:hover {
    background: #e2e8f0;
}
.edu_folder_video_row {
    transition: background 0.2s ease;
    border: 1px solid transparent;
}
.edu_folder_video_row:hover {
    background: #f8fafc !important;
    border-color: #e2e8f0;
}
.legacy-video-table-source { display: none !important; }
.edu_folder_video_row[draggable="true"] { cursor: grab; }
.edu_folder_video_row.video-sort-dragging { opacity: .45; cursor: grabbing; }
.edu_folder_video_row.video-sort-target { border-top: 3px solid var(--Primary-Color, #1e3a5f); }
.video-order-handle { color: #94a3b8; cursor: grab; font-size: 18px; padding: 6px 8px 6px 0; }
.folder_video_actions .btn_edit,
.folder_video_actions .btn_view,
.folder_video_actions .btn_delete { min-width: 34px; min-height: 34px; display: inline-flex; align-items: center; justify-content: center; }
.folder_video_actions .actions_wrap { display: flex !important; align-items: center; gap: 8px; margin: 0 !important; visibility: visible !important; opacity: 1 !important; }
.folder_video_actions .folder-edit-video { min-height: 36px; padding: 8px 11px !important; border-radius: 7px; background: var(--Primary-Color, #1e3a5f) !important; color: #fff !important; text-decoration: none !important; font-size: 13px; font-weight: 700; }
.folder_video_actions .folder-edit-video:hover { filter: brightness(.94); color: #fff !important; }
.gap-3 {
    gap: 1rem;
}
.toggle-icon-rotated {
    transform: rotate(180deg);
}
.edu_folder_tree i {
    transition: transform 0.2s ease;
}
</style>

<script>
window.userRole = "<?php echo $role; ?>";
</script>
<script>
// Keep existing filters at the top in the folder-only Video Manager.
jQuery(function ($) { function copy(from,to){var $f=$(from),$t=$(to),v=$f.val();$t.empty();$f.find('option').each(function(){$t.append($('<option>').val($(this).val()).text($(this).text()));});$t.val(v);} function sync(){copy('#filter_video_batch','#folder_filter_batch');copy('#filter_video_subject','#folder_filter_subject');copy('#filter_video_chapter','#folder_filter_chapter');} sync();window.setTimeout(sync,500);window.setTimeout(sync,1200);$(document).on('change','#folder_filter_batch',function(){$('#filter_video_batch').val($(this).val()).trigger('change');window.setTimeout(sync,400);});$(document).on('change','#folder_filter_subject',function(){$('#filter_video_subject').val($(this).val()).trigger('change');window.setTimeout(sync,400);});$(document).on('change','#folder_filter_chapter',function(){$('#filter_video_chapter').val($(this).val()).trigger('change');});$(document).on('click','#folder_filter_search',function(){$('#filter_video_batch').val($('#folder_filter_batch').val());$('#filter_video_subject').val($('#folder_filter_subject').val());$('#filter_video_chapter').val($('#folder_filter_chapter').val());$('.searchVideo').trigger('click');}); });
</script>

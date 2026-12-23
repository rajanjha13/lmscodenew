
<section class="edu_admin_content">
	<div class="edu_admin_right sectionHolder edu_video_manager">
        <?php $role = $this->session->userdata('role');?>				
	    <div class="edu_btn_wrapper sectionHolder padderBottom30 text-right ">
	    
                        <?php echo ($role != 'student')?'<button class="edu_admin_btn addnotePop"><i class="icofont-plus"></i>'. html_escape($this->common->languageTranslator('ltr_add_notes')) .'</button>':''; ?>
              
            
	    </div>
        <style>
        .library_filter_card{background:#fff;border:1px solid #e6eaf0;border-radius:10px;padding:14px 14px 0;margin-bottom:15px}
        .library_filter_card .form-group label{font-weight:600;font-size:13px;color:#3b4a66;margin-bottom:6px;display:block}
        .library_filter_card .form-group label i{margin-right:6px;color:#5b6df7}
        .library_filter_btn{width:100%}
        .library_cards_wrap{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:10px;margin-top:10px}
        .library_doc_card{background:#fff;border:1px solid #e8edf5;border-radius:10px;padding:8px 10px;box-shadow:0 3px 10px rgba(16,24,40,.05);transition:.2s all;display:flex;align-items:center;gap:8px}
        .library_doc_card:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(16,24,40,.10)}
        .library_doc_link{text-decoration:none !important;display:block}
        .library_doc_icon{width:26px;height:26px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#eef2ff;color:#4f46e5;font-size:14px;margin-bottom:0;overflow:hidden;flex:0 0 26px}
        .library_doc_icon img{width:15px;height:15px;object-fit:contain;display:block}
        .library_doc_title{font-weight:700;color:#22304a;font-size:12px;line-height:1.2;min-height:auto;margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;flex:1}
        .library_empty_state{padding:20px;text-align:center;background:#fff;border:1px dashed #d0d7e2;border-radius:10px;color:#667085}
        @media (max-width:767px){.library_filter_card{padding:12px 12px 0}}
        #notes_folder_container { overflow-x: hidden; padding: 0 8px; }
        #notes_folder_container .row { margin-left: -8px; margin-right: -8px; }
        #notes_folder_container .row > [class*="col-"] { padding-left: 8px; padding-right: 8px; }
        #notes_folder_container p.actions_wrap { display: inline-flex !important; align-items: center; gap: 6px; margin: 0 !important; flex-wrap: nowrap; }
        #notes_folder_container p.actions_wrap a { display: inline-flex !important; align-items: center; justify-content: center; gap: 5px; height: 34px; padding: 0 11px; border-radius: 8px; font-size: 12px; font-weight: 700; text-decoration: none !important; cursor: pointer; white-space: nowrap; transition: filter .15s, transform .12s; }
        #notes_folder_container p.actions_wrap a:hover { filter: brightness(0.94); transform: translateY(-1px); }
        #notes_folder_container p.actions_wrap a i { width: auto !important; height: auto !important; line-height: 1 !important; background: transparent !important; color: inherit !important; margin: 0 !important; font-size: 13px !important; }
        #notes_folder_container p.actions_wrap a.btn_edit { background: #e0f2fe !important; color: #0369a1 !important; border: 1px solid #bae6fd !important; }
        #notes_folder_container p.actions_wrap a.btn_edit::after { content: 'Edit'; }
        #notes_folder_container p.actions_wrap a.btn_view { background: #ecfeff !important; color: #0e7490 !important; border: 1px solid #a5f3fc !important; }
        #notes_folder_container p.actions_wrap a.btn_view::after { content: 'View'; }
        #notes_folder_container p.actions_wrap a.btn_delete { background: #fef2f2 !important; color: #b91c1c !important; border: 1px solid #fecaca !important; }
        #notes_folder_container p.actions_wrap a.btn_delete::after { content: 'Delete'; }
        </style>
	    
        <?php if($role == 'student'){ ?>
        <div class="edu_table_wrapper margin_bottom_none">
            <div class="edu_admin_informationdiv sectionHolder edu_main_wrapper library_filter_card">
                <div class="row">
                    <div class="col-lg-4 col-md-4 col-sm-12 col-xs-12 res-bottom-20">
						<div class="form-group">
                            <label><i class="fa fa-book"></i><?php echo html_escape($this->common->languageTranslator('ltr_subject'));?></label>
							<span>
                                <select class="form-control edu_selectbox_with_search" id="filter_notes_subject" name="filter_subject" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_subjects'));?>" data-count="no">
                                    <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_subjects'));?></option>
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
                            <label><i class="fa fa-list-alt"></i><?php echo html_escape($this->common->languageTranslator('ltr_chapter'));?></label>
                            <span>
                                <select id="filter_notes_chapter" class="form-control edu_selectbox_with_search" name="filter_chapter" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_chapter'));?>" disabled="disabled"> 
                                    <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_chapter'));?></option>
                                </select>
                            </span>
                        </div>
					</div>
				</div>
			</div>
		</div>
        <?php } ?>
        <div class="createDivWrapper edu_add_question create_ppr_popup hide">
    		<div class="edu_admin_informationdiv sectionHolder">
    		    <div class="ppr_popup_inner">
        			<div class="row align-items-center text-center">
        			    <div class="col-lg-12 col-md-12 col-sm-12 col-12">
					<?php if($role != 'student'){?>
                    <button class="multiDelete btn_delete btn btn-primary"  data-placement="top" title="<?php echo html_escape($this->common->languageTranslator('ltr_delete'));?>" data-table="notes_pdf" data-column="id"><?php echo html_escape($this->common->languageTranslator('ltr_delete'));?></button>
                    <?php }?>
        		</div>
					</div>
        		</div>
    		</div>
		</div>
		<?php 
    		// if(!empty($notes_data)){
    		?> 
        <?php if($role == 'student'){ ?>
        <div class="edu_table_wrapper edu_main_wrapper">
            <div class="edu_admin_informationdiv sectionHolder">
                <div class="tableFullWrapper padding_none">
                    <div class="library_cards_wrap student_notes_cards" data-url="ajaxcall/student_notes_cards"></div>
                    <div class="library_empty_state student_notes_empty" style="display:none;"><?php echo html_escape($this->common->languageTranslator('ltr_no_data')); ?></div>
                </div>
            </div> 
        </div>
        <?php }else{ ?>
        <div class="edu_table_wrapper edu_main_wrapper">
			<div class="edu_admin_informationdiv sectionHolder">
                <div class="tableFullWrapper padding_none">
                    <div id="notes_folder_search_bar" class="mb-3">
                        <div class="input-group" style="box-shadow:0 4px 12px rgba(0,0,0,0.02);border-radius:8px;overflow:hidden;border:1px solid #e8edf5;">
                            <div class="input-group-prepend"><span class="input-group-text bg-white border-0"><i class="icofont-search text-muted" style="font-size:18px;"></i></span></div>
                            <input type="text" id="notes_folder_search_input" class="form-control border-0" placeholder="Search batches, subjects, chapters, or notes..." style="box-shadow:none;border:none;height:45px;font-size:15px;outline:none;">
                        </div>
                    </div>
                    <div id="notes_folder_filter_bar" class="mt-3">
                        <div class="row">
                            <div class="col-lg-3 col-md-4 col-sm-12 mb-2">
                                <select id="notes_filter_batch" class="form-control"><option value="">All Batches</option></select>
                            </div>
                            <div class="col-lg-3 col-md-4 col-sm-12 mb-2">
                                <select id="notes_filter_subject" class="form-control"><option value="">All Subjects</option></select>
                            </div>
                            <div class="col-lg-3 col-md-4 col-sm-12 mb-2">
                                <select id="notes_filter_chapter" class="form-control"><option value="">All Chapters</option></select>
                            </div>
                            <div class="col-lg-2 col-md-4 col-sm-12 mb-2">
                                <button type="button" id="notes_filter_reset" class="edu_admin_btn w-100">Reset</button>
                            </div>
                        </div>
                    </div>
                    <div id="notes_folder_container" class="mt-4 mb-4" aria-live="polite">
                        <div class="text-center py-4 text-muted" style="font-size:14px;"><i class="fas fa-spinner fa-spin mr-2"></i> Loading batches...</div>
                    </div>

                    <div style="display:none !important;" aria-hidden="true">
                    <table id="notesTable" class="server_datatable datatable table table-striped table-hover dt-responsive" cellspacing="0" width="100%" data-url="ajaxcall/notes_table">
                        <thead>
                            <tr>
                                <?php echo ($role != 'student')?'<th><input type="checkbox" class="checkAllAttendance"></th>':''; ?>
                                <th>#</th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_title'));?></th>
                                <?php echo ($role != 'student')?'<th>'.html_escape($this->common->languageTranslator('ltr_batch')).'</th>':''; ?>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_subject'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_chapter'));?></th>
                                <?php echo ($role != 'student')?'<th>'.html_escape($this->common->languageTranslator('ltr_status')).'</th>':''; ?>
                                <?php echo ($role != 'student')?'<th>'.html_escape($this->common->languageTranslator('ltr_added_by')).'</th>':''; ?>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_actions'));?></th>
                            </tr>
                        </thead>
    			        <tbody>
    			        </tbody>
    		        </table>
                    </div>
		        </div>
			</div> 
		</div>
            <?php } ?>
	
	</div>
</section>


<!-- Notes Add / Edit Pop Up Start -->
<div id="add_note_popup" class="edu_popup_container mfp-hide">
    <div class="edu_popup_wrapper">
        <div class="edu_popup_inner">
            <h4 class="edu_sub_title" id="myModalLabel1"><?php echo html_escape($this->common->languageTranslator('ltr_add_notes'));?></h4>
            <form class="pxn_amin form" method="post" id="notesManageForm" enctype="multipart/form-data">
            <input type="hidden" name="id" id="note_id">
                <div class="row">
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20">
    					<div class="form-group">
                            <label><?php echo html_escape($this->common->languageTranslator('ltr_title'));?> <sup>*</sup></label>
                            <input type="text" class="form-control require video_title" name="title" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_title'));?>">
                        </div>
    				</div>
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20">
    					<div class="form-group">
                            <label><?php echo html_escape($this->common->languageTranslator('ltr_batch'));?> (Select one or multiple batches) <sup>*</sup></label>
                            <select class="form-control require edu_selectbox_with_search notes_multi_batch" name="batch[]" multiple="multiple" style="width:100%;" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_batch'));?>">
                                <?php if(!empty($batch))
                                {
                                    foreach($batch as $bat){ 
                                        echo '<option value="'.(int)$bat['id'].'">'.html_escape($bat['batch_name']).'</option>';
                                    }
                                }?>
                            </select>
                            <small class="text-muted">Selecting multiple batches automatically shows subjects common to all selected batches.</small>
                        </div>
    				</div>

                    <div class="col-lg-6 col-md-12 col-sm-12 col-12 edu_bottom_20">
    					<div class="form-group">
                            <label><?php echo html_escape($this->common->languageTranslator('ltr_subject'));?> <sup>*</sup></label>
                            <select id="notes_subject_select" class="form-control require edu_selectbox_with_search notes_subject_select" name="subject" style="width:100%;" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_subject'));?>" data-count="no">
                                <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_subject'));?></option>
                            </select>
                        </div>
    				</div>
                    <div class="col-lg-6 col-md-12 col-sm-12 col-12 edu_bottom_20">
                        <div class="form-group">
                            <label><?php echo html_escape($this->common->languageTranslator('ltr_chapter'));?> <sup>*</sup></label>
                            <select id="notes_topic_select" class="form-control require edu_selectbox_with_search notes_topic_select" name="topic" style="width:100%;" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_chapter'));?>">
                                <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_select_chapter'));?></option>
                            </select>
                        </div>
                    </div>
    				<div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20">
    					<div class="form-group">
                            <label><?php echo html_escape($this->common->languageTranslator('ltr_file'));?> <sup>*</sup></label>
                            <input type="file" class="form-control file_note require" accept="application/pdf,.pdf" name="pdf_file" data-valid="pdfimage" data-error="<?php echo html_escape($this->common->languageTranslator('ltr_pdf_msg'));?>">
                            <p class="fileNameShow edu_top_10"></p>
                            <?php
                                $gd_role = (int) $this->session->userdata('role');
                                $gd_admin_id = ($gd_role === 1) ? (int) $this->session->userdata('uid') : (int) $this->session->userdata('admin_id');
                                $gd_connected = false;
                                if ($gd_admin_id > 0) {
                                    try {
                                        $this->load->library('GoogleDriveCredentialManager', null, 'gdrive');
                                        $gd_connected = (bool) $this->gdrive->isConnected($gd_admin_id);
                                    } catch (Throwable $e) {
                                        $gd_connected = false;
                                    }
                                }
                            ?>
                            <input type="checkbox" class="noteDriveToggle" <?php echo $gd_connected ? 'checked' : ''; ?> style="display:none;">
                            <input type="hidden" name="gdrive_file_id" class="noteGdriveFileId" value="">
                            <small class="noteDriveProgress text-primary font-weight-bold d-block mt-1"></small>
                        </div>
                    </div>
					<div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20">
    					<div class="edu_button_wrapper">
							<input type="button" value="<?php echo html_escape($this->common->languageTranslator('ltr_add'));?>" class="edu_admin_btn addNewNotesMulti" />
						</div>
    				</div>
				</div>
            </form>
        </div>
    </div>
</div>
<script src="<?php echo base_url('assets/js/gdrive-material-upload.js?v=2'); ?>"></script>
<script>
window.addEventListener('load', function() {
    if (!window.jQuery) return;
    (function($) {
        var pendingNoteSub = '';
        var pendingNoteTopic = '';

        function loadNoteChapters(subjectId, preselectTopic) {
            var $topic = $('#add_note_popup #notes_topic_select');
            if (!subjectId) {
                $topic.html('<option value="">Select Chapter</option>').trigger('change.select2');
                return;
            }
            $topic.html('<option value="">Loading...</option>');
            $.ajax({
                method: 'POST',
                url: base_url + 'ajaxcall/get_subject_chapters',
                data: { subject_id: subjectId },
                success: function(raw) {
                    var resp = typeof raw === 'string' ? $.parseJSON(raw) : raw;
                    if (resp && resp.html) {
                        $topic.html(resp.html);
                        var targetTopic = preselectTopic || pendingNoteTopic;
                        if (targetTopic) {
                            $topic.val(String(targetTopic));
                            pendingNoteTopic = '';
                        }
                        $topic.trigger('change.select2');
                    }
                }
            });
        }

        function loadSharedNoteSubjects(batches) {
            var $sub = $('#add_note_popup #notes_subject_select');
            var $topic = $('#add_note_popup #notes_topic_select');
            if (!batches || batches.length === 0) {
                $sub.html('<option value="">Select Subject</option>').trigger('change.select2');
                $topic.html('<option value="">Select Chapter</option>').trigger('change.select2');
                return;
            }
            $sub.html('<option value="">Loading...</option>');
            $.ajax({
                method: 'POST',
                url: base_url + 'ajaxcall/get_subjects',
                traditional: true,
                data: { batch_id: batches },
                success: function(raw) {
                    var resp = typeof raw === 'string' ? $.parseJSON(raw) : raw;
                    if (resp && resp.status == 1) {
                        $sub.html(resp.html);
                        if (pendingNoteSub) {
                            $sub.val(String(pendingNoteSub));
                            var chosen = pendingNoteSub;
                            pendingNoteSub = '';
                            $sub.trigger('change.select2');
                            loadNoteChapters(chosen, pendingNoteTopic);
                        } else {
                            $sub.trigger('change.select2');
                            $topic.html('<option value="">Select Chapter</option>').trigger('change.select2');
                        }
                    }
                }
            });
        }

        $(document).on('change', '#add_note_popup .notes_multi_batch', function() {
            var val = $(this).val() || [];
            if (!Array.isArray(val)) val = [val];
            val = val.filter(function(v) { return v && v !== ''; });
            loadSharedNoteSubjects(val);
        });

        $(document).on('change', '#add_note_popup #notes_subject_select', function() {
            loadNoteChapters($(this).val(), pendingNoteTopic);
        });

        $(document).off('click', '.addnotePop, .edit_note').on('click', '.addnotePop, .edit_note', function(e) {
            e.preventDefault();
            var $popup = $('#add_note_popup');
            var $batch = $popup.find('.notes_multi_batch');
            if ($batch.hasClass('select2-hidden-accessible')) {
                $batch.select2('destroy');
            }
            $batch.select2({ width: '100%', placeholder: 'Select Batch(es)' });

            if ($(this).hasClass('addnotePop')) {
                pendingNoteSub = '';
                pendingNoteTopic = '';
                $popup.find('form')[0].reset();
                $popup.find('#note_id').val('');
                $popup.find('.file_note').addClass('require');
                $popup.find('.fileNameShow').html('');
                $popup.find('#myModalLabel1').text('Add Notes');
                $popup.find('.addNewNotesMulti').val('Add');
                $batch.val([]).trigger('change');
            } else {
                var id = $(this).attr('data-id') || '';
                var batchCsv = $(this).attr('data-batch_id') || '';
                var subId = $(this).attr('data-subject_id') || $(this).attr('data-subject') || '';
                var topicId = $(this).attr('data-topic_id') || '';
                var file = $(this).attr('data-file') || '';
                var rowTitle = $(this).attr('data-title') || $.trim($(this).closest('tr').find('td:eq(2)').text());
                var batchArr = batchCsv.split(',').map(function(s){ return $.trim(s); }).filter(Boolean);

                pendingNoteSub = subId;
                pendingNoteTopic = topicId;
                $popup.find('#note_id').val(id);
                $popup.find('[name="title"]').val(rowTitle);
                $popup.find('.file_note').removeClass('require').val('');
                $popup.find('.fileNameShow').text(file);
                $popup.find('#myModalLabel1').text('Edit Notes');
                $popup.find('.addNewNotesMulti').val('Update');
                $batch.val(batchArr).trigger('change');
            }

            $.magnificPopup.open({ items: { src: '#add_note_popup' }, type: 'inline' });
        });

        $(document).on('click', '.addNewNotesMulti', function() {
            var $form = $(this).closest('form');
            var title = $.trim($form.find('[name="title"]').val());
            var batches = $form.find('.notes_multi_batch').val() || [];
            var sub = $.trim($form.find('[name="subject"]').val());
            var topic = $.trim($form.find('[name="topic"]').val());
            var id = $.trim($form.find('#note_id').val());
            var hasFile = $form.find('.file_note')[0].files.length > 0;

            if (!title) { toastr.error('Please enter notes title.'); return; }
            if (!batches.length) { toastr.error('Please select at least one batch.'); return; }
            if (!sub) { toastr.error('Please select a shared subject.'); return; }
            if (!topic) { toastr.error('Please select a chapter / topic.'); return; }
            if (!id && !hasFile) { toastr.error('Please choose a PDF file.'); return; }

            var $btn = $(this);
            $btn.prop('disabled', true);
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');

            var submitNote = function(fd) {
                var cm = document.cookie.match(/(?:^|; )csrf_cookie_name=([^;]*)/);
                if (cm && cm[1] && fd && fd.set) {
                    fd.set('csrf_test_name', decodeURIComponent(cm[1]));
                }
                $.ajax({
                    method: 'POST',
                    url: base_url + 'ajaxcall/add_notes',
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: function(raw) {
                        var resp = typeof raw === 'string' ? $.parseJSON(raw) : raw;
                        $('.edu_preloader').hide();
                        $btn.prop('disabled', false);
                        if (resp && resp.status == 1) {
                            toastr.success(resp.msg || 'Notes saved successfully.');
                            $.magnificPopup.close();
                            if ($('#notesTable').length && $.fn.DataTable && $.fn.DataTable.isDataTable('#notesTable')) {
                                $('#notesTable').DataTable().ajax.reload(null, false);
                            } else {
                                location.reload();
                            }
                        } else {
                            toastr.error((resp && resp.msg) || 'Could not save notes.');
                        }
                    },
                    error: function() {
                        $('.edu_preloader').hide();
                        $btn.prop('disabled', false);
                        toastr.error('Server error while saving notes.');
                    }
                });
            };

            var fileInput = $form.find('input[name="pdf_file"]')[0];
            var useDrive = $form.find('.noteDriveToggle').is(':checked');
            if (useDrive && hasFile && fileInput && fileInput.files && fileInput.files[0] && window.NexGdriveMaterialUpload) {
                var $prog = $form.find('.noteDriveProgress').text('Uploading to Google Drive...');
                window.NexGdriveMaterialUpload.uploadFile({
                    file: fileInput.files[0],
                    title: title,
                    subjectId: sub,
                    chapterId: topic,
                    materialType: 'notes',
                    baseUrl: base_url,
                    onProgress: function(pct) { $prog.text('Encrypting & uploading to Drive: ' + pct + '%'); }
                }).then(function(upRes) {
                    var driveId = typeof upRes === 'string' ? upRes : (upRes && upRes.fileId ? upRes.fileId : '');
                    var fd = new FormData($form[0]);
                    fd.delete('pdf_file');
                    fd.set('gdrive_file_id', driveId);
                    if (upRes && upRes.encrypted && upRes.encTicket) {
                        fd.set('gdrive_enc_ticket', upRes.encTicket);
                        fd.set('gdrive_orig_mime', upRes.origMime || 'application/pdf');
                        fd.set('gdrive_orig_size', String(upRes.origSize || 0));
                    }
                    $prog.text('Encrypted & saved to Drive ✓');
                    submitNote(fd);
                }).catch(function() {
                    $prog.text('Google Drive unavailable — saving PDF on server...');
                    var fallbackFd = new FormData($form[0]);
                    fallbackFd.delete('gdrive_file_id');
                    fallbackFd.delete('gdrive_enc_ticket');
                    fallbackFd.delete('gdrive_orig_mime');
                    fallbackFd.delete('gdrive_orig_size');
                    submitNote(fallbackFd);
                });
                return;
            }

            var fd = new FormData($form[0]);
            submitNote(fd);
            return;

            $.ajax({
                method: 'POST',
                url: base_url + 'ajaxcall/add_notes',
                data: fd,
                processData: false,
                contentType: false,
                success: function(raw) {
                    var resp = typeof raw === 'string' ? $.parseJSON(raw) : raw;
                    $('.edu_preloader').hide();
                    $btn.prop('disabled', false);
                    if (resp && resp.status == 1) {
                        toastr.success(resp.msg || 'Notes saved successfully.');
                        $.magnificPopup.close();
                        setTimeout(function(){ window.location.reload(); }, 500);
                    } else {
                        toastr.error((resp && resp.msg) || 'Could not save notes.');
                    }
                },
                error: function() {
                    $('.edu_preloader').hide();
                    $btn.prop('disabled', false);
                    toastr.error('Request failed. Please try again.');
                }
            });
        });
        // ─── Video-Manager-Style Batch -> Subject -> Chapter -> Notes Folder View ───
        if ($('#notes_folder_container').length) {
            var noteState = { batch: '', subject: '', chapter: '' };
            var noteTree = {};

            function stripHtmlNote(html) {
                if (!html) return '';
                var d = document.createElement('div');
                d.innerHTML = html;
                return (d.textContent || d.innerText || '').trim();
            }
            function escNote(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }

            function populateNoteFilters() {
                var batches = Object.keys(noteTree).sort();
                var bHtml = '<option value="">All Batches</option>';
                batches.forEach(function(b) {
                    bHtml += '<option value="' + escNote(b) + '"' + (b === noteState.batch ? ' selected' : '') + '>' + escNote(b) + '</option>';
                });
                $('#notes_filter_batch').html(bHtml);

                var sHtml = '<option value="">All Subjects</option>';
                var subs = noteState.batch && noteTree[noteState.batch] ? Object.keys(noteTree[noteState.batch]).sort() : [];
                subs.forEach(function(s) {
                    sHtml += '<option value="' + escNote(s) + '"' + (s === noteState.subject ? ' selected' : '') + '>' + escNote(s) + '</option>';
                });
                $('#notes_filter_subject').html(sHtml);

                var cHtml = '<option value="">All Chapters</option>';
                var chaps = (noteState.batch && noteState.subject && noteTree[noteState.batch] && noteTree[noteState.batch][noteState.subject])
                    ? Object.keys(noteTree[noteState.batch][noteState.subject]).sort() : [];
                chaps.forEach(function(c) {
                    cHtml += '<option value="' + escNote(c) + '"' + (c === noteState.chapter ? ' selected' : '') + '>' + escNote(c) + '</option>';
                });
                $('#notes_filter_chapter').html(cHtml);
            }

            function renderNoteFolders() {
                var $c = $('#notes_folder_container');
                var q = ($('#notes_folder_search_input').val() || '').toLowerCase().trim();
                var allBatches = Object.keys(noteTree);
                if (!allBatches.length) {
                    $c.html('<div class="text-center p-5 bg-white rounded border text-muted">No notes added yet. Click <strong>+ Add Notes</strong> to upload one.</div>');
                    return;
                }

                var html = '';
                // Level 1: Batches
                if (!noteState.batch) {
                    var bList = allBatches.filter(function(b) {
                        return !q || b.toLowerCase().indexOf(q) !== -1 || Object.keys(noteTree[b]).some(function(s) {
                            return s.toLowerCase().indexOf(q) !== -1 || Object.keys(noteTree[b][s]).some(function(ch) {
                                return ch.toLowerCase().indexOf(q) !== -1 || noteTree[b][s][ch].some(function(r) { return stripHtmlNote(r[2]).toLowerCase().indexOf(q) !== -1; });
                            });
                        });
                    });
                    if (!bList.length) {
                        $c.html('<div class="text-center p-5 text-muted">No batches or notes found matching "<strong>' + escNote(q) + '</strong>"</div>');
                        return;
                    }
                    html += '<div class="row">';
                    bList.forEach(function(b) {
                        var subKeys = Object.keys(noteTree[b]);
                        var totalNotes = 0;
                        subKeys.forEach(function(s) { Object.keys(noteTree[b][s]).forEach(function(ch) { totalNotes += noteTree[b][s][ch].length; }); });
                        html += '<div class="col-xl-4 col-lg-6 col-md-6 col-sm-12 mb-3">' +
                            '<div class="note-folder-batch p-3 d-flex align-items-center justify-content-between" data-batch="' + encodeURIComponent(b) + '" style="cursor:pointer;background:#ffffff;border-radius:12px;border:1px solid #e8edf5;box-shadow:0 4px 12px rgba(0,0,0,0.03);">' +
                            '<div class="d-flex align-items-center" style="min-width:0;"><i class="icofont-layers text-primary mr-3" style="font-size:28px;flex-shrink:0;"></i><div style="min-width:0;"><h5 class="m-0 font-weight-bold text-truncate" style="color:#1e293b;">' + escNote(b) + '</h5><small class="text-muted">' + subKeys.length + ' Subject(s) &bull; ' + totalNotes + ' Note(s)</small></div></div>' +
                            '<i class="icofont-rounded-right text-secondary ml-2" style="font-size:18px;flex-shrink:0;"></i>' +
                            '</div></div>';
                    });
                    html += '</div>';
                }
                // Level 2: Subjects
                else if (!noteState.subject) {
                    html += '<div class="d-flex flex-wrap align-items-center mb-4 justify-content-between" style="gap:8px;">' +
                        '<button type="button" class="btn btn-sm btn-outline-secondary note-back-batches"><i class="icofont-rounded-left"></i> Back to Batches</button>' +
                        '<span class="font-weight-semibold text-muted">Path: <strong class="text-dark">' + escNote(noteState.batch) + '</strong></span>' +
                        '</div>';
                    var subMap = noteTree[noteState.batch] || {};
                    var sList = Object.keys(subMap).filter(function(s) {
                        return !q || s.toLowerCase().indexOf(q) !== -1 || Object.keys(subMap[s]).some(function(ch) {
                            return ch.toLowerCase().indexOf(q) !== -1 || subMap[s][ch].some(function(r) { return stripHtmlNote(r[2]).toLowerCase().indexOf(q) !== -1; });
                        });
                    });
                    if (!sList.length) {
                        html += '<div class="text-center p-4 text-muted">No subjects found matching "<strong>' + escNote(q) + '</strong>"</div>';
                    } else {
                        html += '<div class="row">';
                        sList.forEach(function(s) {
                            var chKeys = Object.keys(subMap[s]);
                            html += '<div class="col-xl-4 col-lg-6 col-md-6 col-sm-12 mb-3">' +
                                '<div class="note-folder-subject p-3 d-flex align-items-center justify-content-between" data-subject="' + encodeURIComponent(s) + '" style="cursor:pointer;background:#ffffff;border-radius:12px;border:1px solid #e8edf5;box-shadow:0 4px 12px rgba(0,0,0,0.03);">' +
                                '<div class="d-flex align-items-center" style="min-width:0;"><i class="icofont-folder-open text-warning mr-3" style="font-size:28px;flex-shrink:0;"></i><div style="min-width:0;"><h5 class="m-0 font-weight-bold text-truncate" style="color:#1e293b;">' + escNote(s) + '</h5><small class="text-muted">' + chKeys.length + ' Chapter(s)</small></div></div>' +
                                '<i class="icofont-rounded-right text-secondary ml-2" style="font-size:18px;flex-shrink:0;"></i>' +
                                '</div></div>';
                        });
                        html += '</div>';
                    }
                }
                // Level 3: Chapters
                else if (!noteState.chapter) {
                    html += '<div class="d-flex flex-wrap align-items-center mb-4 justify-content-between" style="gap:8px;">' +
                        '<button type="button" class="btn btn-sm btn-outline-secondary note-back-subjects"><i class="icofont-rounded-left"></i> Back to Subjects</button>' +
                        '<span class="font-weight-semibold text-muted">Path: <strong class="text-dark">' + escNote(noteState.batch) + '</strong> &rsaquo; <strong class="text-dark">' + escNote(noteState.subject) + '</strong></span>' +
                        '</div>';
                    var chMap = (noteTree[noteState.batch] || {})[noteState.subject] || {};
                    var cList = Object.keys(chMap).filter(function(ch) {
                        return !q || ch.toLowerCase().indexOf(q) !== -1 || chMap[ch].some(function(r) { return stripHtmlNote(r[2]).toLowerCase().indexOf(q) !== -1; });
                    });
                    if (!cList.length) {
                        html += '<div class="text-center p-4 text-muted">No chapters found matching "<strong>' + escNote(q) + '</strong>"</div>';
                    } else {
                        html += '<div class="row">';
                        cList.forEach(function(ch) {
                            var cnt = chMap[ch].length;
                            html += '<div class="col-xl-4 col-lg-6 col-md-6 col-sm-12 mb-3">' +
                                '<div class="note-folder-chapter p-3 d-flex align-items-center justify-content-between" data-chapter="' + encodeURIComponent(ch) + '" style="cursor:pointer;background:#ffffff;border-radius:12px;border:1px solid #e8edf5;box-shadow:0 4px 12px rgba(0,0,0,0.03);">' +
                                '<div class="d-flex align-items-center" style="min-width:0;"><i class="icofont-folder text-info mr-3" style="font-size:28px;flex-shrink:0;"></i><div style="min-width:0;"><h5 class="m-0 font-weight-bold text-truncate" style="color:#1e293b;">' + escNote(ch) + '</h5><small class="text-muted">' + cnt + ' Note(s)</small></div></div>' +
                                '<i class="icofont-rounded-right text-secondary ml-2" style="font-size:18px;flex-shrink:0;"></i>' +
                                '</div></div>';
                        });
                        html += '</div>';
                    }
                }
                // Level 4: Notes List
                else {
                    html += '<div class="d-flex flex-wrap align-items-center mb-4 justify-content-between" style="gap:8px;">' +
                        '<button type="button" class="btn btn-sm btn-outline-secondary note-back-chapters"><i class="icofont-rounded-left"></i> Back to Chapters</button>' +
                        '<span class="font-weight-semibold text-muted">Path: <strong class="text-dark">' + escNote(noteState.batch) + '</strong> &rsaquo; <strong class="text-dark">' + escNote(noteState.subject) + '</strong> &rsaquo; <strong class="text-dark">' + escNote(noteState.chapter) + '</strong></span>' +
                        '</div>';
                    var items = (((noteTree[noteState.batch] || {})[noteState.subject] || {})[noteState.chapter] || []).filter(function(r) {
                        return !q || stripHtmlNote(r[2]).toLowerCase().indexOf(q) !== -1;
                    });
                    if (!items.length) {
                        html += '<div class="text-center p-4 text-muted">No notes found matching "<strong>' + escNote(q) + '</strong>"</div>';
                    } else {
                        html += '<div class="d-flex flex-column" style="gap:10px;">';
                        items.forEach(function(r) {
                            var titleTxt = stripHtmlNote(r[2]);
                            var statusHtml = r[6] || '';
                            var addedBy = stripHtmlNote(r[7]);
                            var actionsHtml = r[8] || '';
                            html += '<div class="p-3 bg-white d-flex flex-wrap align-items-center justify-content-between" style="border-radius:12px;border:1px solid #e8edf5;box-shadow:0 2px 8px rgba(15,23,42,0.03);gap:12px;">' +
                                '<div class="d-flex align-items-center" style="min-width:200px;flex:1;gap:12px;">' +
                                    '<div style="width:40px;height:40px;border-radius:10px;background:#ecfeff;color:#0891b2;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;"><i class="fa fa-file-pdf-o"></i></div>' +
                                    '<div style="min-width:0;flex:1;">' +
                                        '<div class="font-weight-bold" style="color:#0f172a;font-size:15px;overflow-wrap:break-word;word-break:break-word;">' + escNote(titleTxt) + '</div>' +
                                        '<div class="small text-muted">' + (addedBy ? ('Added by ' + escNote(addedBy)) : '') + '</div>' +
                                    '</div>' +
                                '</div>' +
                                '<div class="d-flex align-items-center flex-wrap" style="gap:10px;">' +
                                    '<div>' + statusHtml + '</div>' +
                                    '<div class="d-flex align-items-center" style="gap:4px;">' + actionsHtml + '</div>' +
                                '</div>' +
                            '</div>';
                        });
                        html += '</div>';
                    }
                }
                $c.html(html);
            }

            function rebuildNoteTreeFromDT() {
                if (!$.fn.DataTable || !$.fn.DataTable.isDataTable('#notesTable')) return;
                var dt = $('#notesTable').DataTable();
                if (dt.page.len() !== -1 && dt.page.len() < 1000) {
                    dt.page.len(1000).draw(false);
                    return;
                }
                var rows = dt.rows().data().toArray();
                noteTree = {};
                rows.forEach(function(r) {
                    var bRaw = stripHtmlNote(r[3]) || 'General Batch';
                    var sTxt = stripHtmlNote(r[4]) || 'General Subject';
                    var cTxt = stripHtmlNote(r[5]) || 'General Chapter';
                    bRaw.split(',').map(function(x){ return x.trim(); }).filter(Boolean).forEach(function(b) {
                        if (!noteTree[b]) noteTree[b] = {};
                        if (!noteTree[b][sTxt]) noteTree[b][sTxt] = {};
                        if (!noteTree[b][sTxt][cTxt]) noteTree[b][sTxt][cTxt] = [];
                        noteTree[b][sTxt][cTxt].push(r);
                    });
                });
                if (noteState.batch && !noteTree[noteState.batch]) { noteState.batch = ''; noteState.subject = ''; noteState.chapter = ''; }
                if (noteState.subject && (!noteTree[noteState.batch] || !noteTree[noteState.batch][noteState.subject])) { noteState.subject = ''; noteState.chapter = ''; }
                if (noteState.chapter && (!noteTree[noteState.batch] || !noteTree[noteState.batch][noteState.subject] || !noteTree[noteState.batch][noteState.subject][noteState.chapter])) { noteState.chapter = ''; }
                populateNoteFilters();
                renderNoteFolders();
            }

            $('#notesTable').on('draw.dt', rebuildNoteTreeFromDT);
            setTimeout(rebuildNoteTreeFromDT, 600);

            $(document).on('click', '.note-folder-batch', function() {
                noteState.batch = decodeURIComponent($(this).attr('data-batch') || '');
                noteState.subject = ''; noteState.chapter = '';
                populateNoteFilters(); renderNoteFolders();
            });
            $(document).on('click', '.note-folder-subject', function() {
                noteState.subject = decodeURIComponent($(this).attr('data-subject') || '');
                noteState.chapter = '';
                populateNoteFilters(); renderNoteFolders();
            });
            $(document).on('click', '.note-folder-chapter', function() {
                noteState.chapter = decodeURIComponent($(this).attr('data-chapter') || '');
                populateNoteFilters(); renderNoteFolders();
            });
            $(document).on('click', '.note-back-batches', function() {
                noteState.batch = ''; noteState.subject = ''; noteState.chapter = '';
                populateNoteFilters(); renderNoteFolders();
            });
            $(document).on('click', '.note-back-subjects', function() {
                noteState.subject = ''; noteState.chapter = '';
                populateNoteFilters(); renderNoteFolders();
            });
            $(document).on('click', '.note-back-chapters', function() {
                noteState.chapter = '';
                populateNoteFilters(); renderNoteFolders();
            });
            $('#notes_filter_batch').on('change', function() {
                noteState.batch = $(this).val() || ''; noteState.subject = ''; noteState.chapter = '';
                populateNoteFilters(); renderNoteFolders();
            });
            $('#notes_filter_subject').on('change', function() {
                noteState.subject = $(this).val() || ''; noteState.chapter = '';
                populateNoteFilters(); renderNoteFolders();
            });
            $('#notes_filter_chapter').on('change', function() {
                noteState.chapter = $(this).val() || '';
                renderNoteFolders();
            });
            $('#notes_filter_reset').on('click', function() {
                noteState.batch = ''; noteState.subject = ''; noteState.chapter = '';
                $('#notes_folder_search_input').val('');
                populateNoteFilters(); renderNoteFolders();
            });
            $('#notes_folder_search_input').on('input', renderNoteFolders);
        }
    })(window.jQuery);
});
</script>
<!-- view Pop Up Start  -->
<div id="view_video_popup" class="edu_popup_container mfp-hide">
    <div class="edu_popup_wrapper">
        <div class="edu_popup_inner">
            <h4 class="edu_sub_title" id="viewVideoTopic"><?php echo html_escape($this->common->languageTranslator('ltr_view_video'));?></h4>
            <div class="row videoIframeShow">
            </div>
        </div>
    </div>
</div>
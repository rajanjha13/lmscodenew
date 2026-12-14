<section class="edu_admin_content">
<style>
/* ─── Modern Premium Student Manager UI ─── */
.edu_student_manager {
    background: #f8fafc;
    padding: 30px;
    border-radius: 16px;
}
/* Filter & Search Bar */
.edu_manage_studer_filter {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    margin-bottom: 24px;
}
.edu_manage_studer_filter .form-control {
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    height: 44px;
    font-size: 14px;
    transition: all 0.2s ease;
}
.edu_manage_studer_filter .form-control:focus {
    border-color: var(--Primary-Color, #1e3a5f);
    box-shadow: 0 0 0 3px rgba(30, 58, 95, 0.1);
}
.edu_manage_studer_filter .btn-primary {
    background: var(--Primary-Color, #1e3a5f);
    border: none;
    height: 44px;
    border-radius: 8px;
    font-weight: 700;
    padding: 0 24px;
    transition: all 0.2s ease;
}
.edu_manage_studer_filter .btn-primary:hover {
    background: #0f172a;
    transform: translateY(-1px);
}
.edu_manage_studer_filter .edu_admin_btn {
    height: 44px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    font-weight: 700;
    padding: 0 20px;
    background: #10b981;
    color: #ffffff !important;
    border: none;
    box-shadow: 0 4px 10px rgba(16, 185, 129, 0.2);
    transition: all 0.2s ease;
}
.edu_manage_studer_filter .edu_admin_btn:hover {
    background: #059669;
    transform: translateY(-1px);
}

/* Modernized Data Table Card */
.edu_table_wrapper {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    overflow: visible !important; /* Critical to prevent action dropdown clipping */
}
.edu_admin_informationdiv {
    overflow: visible !important;
}
.tableFullWrapper {
    overflow-x: auto !important;
    overflow-y: visible !important;
    padding-bottom: 8px;
}
.dataTables_wrapper {
    overflow: visible !important;
}

/* Actions Dropdown Fixes */
.actions_wrap_dot {
    position: relative;
    overflow: visible !important;
}
.tbl_action_drop {
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    transition: background 0.2s ease;
}
.tbl_action_drop:hover {
    background: #f1f5f9;
}
.tbl_action_ul {
    position: absolute;
    right: 0;
    top: 100%;
    z-index: 99999 !important;
    background: #ffffff !important;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15) !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 8px !important;
    min-width: 200px;
    padding: 8px 0 !important;
    margin: 4px 0 0 0 !important;
    list-style: none;
    display: none;
    text-align: left;
}
.tbl_action_drop:hover .tbl_action_ul,
.tbl_action_ul:hover {
    display: block !important;
}
.tbl_action_ul li a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 16px !important;
    color: #334155 !important;
    font-size: 13.5px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s ease;
}
.tbl_action_ul li a:hover {
    background: #f8fafc !important;
    color: var(--Primary-Color, #1e3a5f) !important;
}
.action_drop_icon {
    font-size: 16px;
    color: #64748b;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 20px;
}
.tbl_action_ul li a:hover .action_drop_icon {
    color: var(--Primary-Color, #1e3a5f);
}

/* Custom Status Badges */
.admin_tbl_status_wrap {
    display: inline-block;
}
.tbl_status_btn {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 5px 12px;
    border-radius: 20px;
    text-decoration: none !important;
    transition: all 0.2s ease;
}
.tbl_status_btn.light_sky_bg {
    background: #ecfdf5 !important;
    color: #059669 !important;
}
.tbl_status_btn.light_sky_bg:hover {
    background: #d1fae5 !important;
}
.tbl_status_btn.light_red_bg {
    background: #fef2f2 !important;
    color: #dc2626 !important;
}
.tbl_status_btn.light_red_bg:hover {
    background: #fee2e2 !important;
}

/* Table Enhancements */
.server_datatable th {
    background: #f8fafc !important;
    color: #1e3a5f !important;
    font-weight: 700 !important;
    font-size: 12.5px !important;
    text-transform: uppercase !important;
    letter-spacing: 0.05em !important;
    border-bottom: 2px solid #cbd5e1 !important;
    padding: 14px 16px !important;
}
.tableFullWrapper, .edu_table_wrapper {
    overflow: visible !important;
}
.actions_wrap_dot, .tbl_action_drop {
    position: relative !important;
}
.tbl_action_ul {
    left: auto !important;
    right: 0 !important;
}
.server_datatable td {
    padding: 12px 16px !important;
    vertical-align: middle !important;
    border-bottom: 1px solid #f1f5f9 !important;
}
/* Pin the action control: wide student rows never hide its menu trigger. */
#studentManager th:last-child,
#studentManager td:last-child {
    background: #ffffff !important;
    box-shadow: -8px 0 12px -12px rgba(15, 23, 42, .55);
    min-width: 92px;
    position: sticky;
    right: 0;
}
#studentManager th:last-child { z-index: 4; }
#studentManager td:last-child { z-index: 3; }
.server_datatable img.view_large_image {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    object-fit: cover;
    margin-right: 10px;
    border: 2px solid #e2e8f0;
}
.server_datatable p.email {
    margin: 0;
    color: #64748b;
    font-size: 13px;
}
.batches_icon {
    fill: var(--Primary-Color, #1e3a5f);
    cursor: pointer;
    transition: transform 0.2s ease;
}
.batches_icon:hover {
    transform: scale(1.1);
}

/* Premium Enrolled Batches Modal styling */
.charactersViewResultBatch {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: 10px !important;
    justify-content: center !important;
    padding: 15px 0 !important;
}
.charactersViewResultBatch a {
    display: inline-flex !important;
    align-items: center !important;
    padding: 8px 16px !important;
    background: #f0fdf4 !important;
    color: #15803d !important;
    border: 1px solid #bbf7d0 !important;
    border-radius: 20px !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.03em !important;
    box-shadow: 0 2px 4px rgba(22, 163, 74, 0.04) !important;
    transition: all 0.2s ease !important;
    text-decoration: none !important;
}
.charactersViewResultBatch a:hover {
    background: #dcfce7 !important;
    border-color: #86efac !important;
    transform: translateY(-1.5px) !important;
    box-shadow: 0 4px 8px rgba(22, 163, 74, 0.08) !important;
}

/* Floating Actions Bar */
.createDivWrapper.create_ppr_popup.stdn_mng {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 9999;
    background: #ffffff;
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 15px 25px;
    transition: all 0.3s ease;
}
.createDivWrapper.create_ppr_popup.stdn_mng.hide {
    display: none !important;
}
.footer_popup_inner {
    display: flex;
    gap: 12px;
    align-items: center;
}
.footer_popup_inner button {
    border-radius: 6px;
    font-weight: 700;
    font-size: 13px;
    padding: 8px 16px;
}

/* ─── Mobile App-Like Responsive Overrides ─── */
@media (max-width: 767px) {
    .edu_student_manager {
        padding: 12px;
        background: #f1f5f9;
    }
    .edu_manage_studer_filter {
        padding: 16px;
        border-radius: 12px;
        margin-bottom: 16px;
    }
    .edu_manage_studer_filter .row > div {
        margin-bottom: 12px;
    }
    .edu_manage_studer_filter .row > div:last-child {
        margin-bottom: 0;
    }
    .edu_manage_studer_filter .text-right {
        text-align: left !important;
    }
    .edu_manage_studer_filter .d-flex {
        flex-direction: column;
        width: 100%;
        gap: 8px !important;
    }
    .edu_manage_studer_filter .btn, 
    .edu_manage_studer_filter .edu_admin_btn {
        width: 100% !important;
        justify-content: center;
    }
    
    .tableFullWrapper, .edu_table_wrapper, .edu_admin_informationdiv {
        overflow-x: hidden !important;
        width: 100% !important;
        max-width: 100% !important;
        padding: 0 !important;
    }
    .edu_table_wrapper {
        padding: 8px !important;
        background: transparent;
        border: none;
        box-shadow: none;
    }
    
    /* Convert table to cards on mobile */
    #studentManager {
        display: block !important;
        width: 100% !important;
        max-width: 100% !important;
        border: none !important;
        margin: 0 !important;
    }
    #studentManager thead {
        display: none !important; /* Hide header */
    }
    #studentManager tbody {
        display: block !important;
        width: 100% !important;
    }
    #studentManager tbody tr {
        display: block !important;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 16px;
        margin-bottom: 16px;
        box-shadow: 0 4px 10px rgba(15, 23, 42, 0.04);
        position: relative;
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
    }
    #studentManager tbody tr td {
        display: block !important;
        border: none !important;
        padding: 8px 0 !important;
        font-size: 13.5px;
        color: #334155;
        text-align: left !important;
        word-break: break-all !important;
        white-space: normal !important;
    }
    #studentManager tbody tr td.dtr-hidden {
        display: block !important;
    }
    
    /* Custom spacing and styling for key fields */
    /* Checkbox & count: display inline at top */
    #studentManager tbody tr td:nth-child(1) {
        position: absolute;
        top: 16px;
        left: 16px;
        z-index: 2;
        padding: 0 !important;
        width: auto;
    }
    #studentManager tbody tr td:nth-child(2) {
        display: none !important; /* Hide count index */
    }
    /* Photo + Name: Profile Header */
    #studentManager tbody tr td:nth-child(3) {
        padding-left: 32px !important;
        padding-bottom: 12px !important;
        border-bottom: 1px solid #f1f5f9 !important;
        margin-bottom: 8px;
        font-weight: 700;
        font-size: 16px;
        color: #0f172a;
        display: flex;
        align-items: center;
    }
    /* Email */
    #studentManager tbody tr td:nth-child(4):before {
        content: "Email: ";
        font-weight: 600;
        color: #64748b;
    }
    /* Contact */
    #studentManager tbody tr td:nth-child(5):before {
        content: "Mobile: ";
        font-weight: 600;
        color: #64748b;
    }
    /* Enrollment */
    #studentManager tbody tr td:nth-child(6):before {
        content: "Enroll ID: ";
        font-weight: 600;
        color: #64748b;
    }
    /* Batch */
    #studentManager tbody tr td:nth-child(7) {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    #studentManager tbody tr td:nth-child(7):before {
        content: "Batch: ";
        font-weight: 600;
        color: #64748b;
    }
    /* Admission date */
    #studentManager tbody tr td:nth-child(8):before {
        content: "Admission: ";
        font-weight: 600;
        color: #64748b;
    }
    /* Status Badge */
    #studentManager tbody tr td:nth-child(9) {
        display: inline-block;
        margin-right: 12px;
    }
    /* Actions Menu float top right */
    #studentManager tbody tr td:last-child {
        display: block !important;
        position: absolute !important;
        top: 16px !important;
        right: 16px !important;
        z-index: 10 !important;
        width: auto !important;
        padding: 0 !important;
    }
    
    /* Sleek Floating bottom action bar on mobile */
    .createDivWrapper.create_ppr_popup.stdn_mng {
        left: 10px !important;
        right: 10px !important;
        bottom: 12px !important;
        width: auto !important;
        padding: 12px !important;
        border-radius: 20px !important;
        box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.1), 0 4px 20px rgba(0, 0, 0, 0.1) !important;
        display: flex !important;
        justify-content: center;
        align-items: center;
    }
    .footer_popup_inner {
        width: 100%;
        justify-content: space-around;
    }
    .footer_popup_inner button {
        flex: 1;
        text-align: center;
        padding: 10px !important;
        font-size: 12px !important;
    }
    
    /* Dropdown alignment for action buttons on mobile */
    .tbl_action_ul {
        right: 0 !important;
        left: auto !important;
        position: absolute !important;
        min-width: 190px !important;
    }
    /* Popup responsiveness in smartphone */
    .edu_popup_container {
        max-width: 92% !important;
        margin: 30px auto !important;
        padding: 16px !important;
        border-radius: 12px !important;
    }
    .edu_popup_wrapper {
        padding: 0 !important;
    }
}
</style>

<?php if($this->session->userdata('admin_id') == 1 || $this->session->userdata('super_admin') == 1 || $this->session->userdata('role') == 3): ?>
    <div class="edu_admin_right sectionHolder edu_student_manager">
        <!-- Filter & Actions Bar -->
        <div class="edu_manage_studer_filter">
            <form method="post" action="" autocomplete="off">
                <div class="row align-items-center">
                    <div class="col-lg-6 col-md-6 col-sm-12 col-12 mb-3 mb-md-0">
                        <?php if(!empty($student_data)): ?>
                            <div class="form-group mb-0"> 
                                <select class="form-control edu_selectbox_with_search" id="user_batch" name="user_batch[]" multiple="multiple" data-placeholder="Select Batch">
                                    <option value="">Select Batch</option>
                                    <?php if(!empty($batch_name)){
                                        foreach($batch_name as $batch){
                                            echo '<option value="'.$batch['id'].'">'.$batch['batch_name'].'</option>';    
                                        }
                                    } ?>
                                </select>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-lg-2 col-md-2 col-sm-6 col-6 mb-3 mb-md-0">
                        <?php if(!empty($student_data)): ?>
                            <div class="form-group mb-0"> 
                                <input type="button" value="<?php echo html_escape($this->common->languageTranslator('ltr_search'));?>" class="btn btn-primary w-100 find_student"> 
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-lg-4 col-md-4 col-sm-6 col-6 text-right">
                        <div class="form-group mb-0 d-flex justify-content-end align-items-center" style="gap: 12px;">
                            <button type="submit" formaction="<?php echo base_url('admin_profile/export_students');?>" class="btn btn-primary" style="height: 44px; display: inline-flex; align-items: center; justify-content: center; gap: 6px;"><i class="fa fa-download"></i> Export</button>
                            <a href="<?php echo base_url('admin/add-student');?>" class="edu_admin_btn"><i class="icofont-plus"></i> <?php echo html_escape($this->common->languageTranslator('ltr_add_student'));?></a>
                        </div>
                    </div>
                </div>
            </form>  
        </div>

        <!-- Student Attendance / Bulk Actions Popup Bar -->
        <div class="createDivWrapper edu_add_question create_ppr_popup stdn_mng hide">
            <div class="edu_admin_informationdiv sectionHolder p-0">
                <div class="ppr_popup_inner student_mng_m">
                    <div class="footer_popup_inner">
                        <?php if($this->session->userdata('role')==1): ?>
                            <button class="multiDelete btn btn-danger" data-table="students" data-column="id"><i class="fa fa-trash"></i> <?php echo html_escape($this->common->languageTranslator('ltr_delete'));?></button>
                        <?php else: ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Table Container Card -->
        <div class="edu_table_wrapper">
            <div class="edu_admin_informationdiv dropdown_height">
                <div class="tableFullWrapper">
                    <table class="server_datatable datatable table table-striped table-hover" id="studentManager" data-responsive="false" cellspacing="0" width="100%" data-url="ajaxcall/student_table">
                        <thead>
                            <tr>
                                <th><input type="checkbox" class="checkAllAttendance"></th>
                                <th>#</th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_name'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_email'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_contact_number'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_enrolment_id'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_batch'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_admission_date'));?></th>
                                <?php if($this->session->userdata('role') == 1){  echo '<th class="no-sort">'.html_escape($this->common->languageTranslator('ltr_status')).'</th>'; } ?>
                                <th class="no-sort"><?php echo html_escape($this->common->languageTranslator('ltr_actions'));?></th>
                            </tr>
                        </thead>
                        <tbody> 
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <?php if($this->session->userdata('admin_id') == 1 || $this->session->userdata('super_admin') == 0): ?>
        <div class="edu_admin_right sectionHolder edu_add_users">
            <div class="edu_admin_informationdiv edu_main_wrapper">
                <div class="eac_text eac_page_re"><?php echo html_escape($this->common->languageTranslator('ltr_students_no_data'));?></div>
            </div>
        </div>
    <?php else: ?>
        <div class="edu_admin_right sectionHolder edu_add_users">
            <div class="edu_admin_informationdiv edu_main_wrapper">
                <div class="eac_text eac_page_re"><?php echo html_escape($this->common->languageTranslator('ltr_students_no_data_te'));?></div>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>
</section>

<!-- Pop Up Start  -->
<div id="stImgModal" class="edu_popup_container mfp-hide">
    <div class="edu_popup_wrapper">
        <div class="edu_popup_inner">
            <h4 class="edu_sub_title" id="stImgModalLabel"><?php echo html_escape($this->common->languageTranslator('ltr_student_image'));?></h4>
            <div class="row">
                <div class="col-lg-12 col-md-12 col-sm-12 col-12">
                    <div class="form-group text-center">
                        <img id="std_img" class="stdnt_proflie_img" src="" alt="Student Image"/>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Pop Up Change Password Start  -->
<div id="changePassword" class="edu_popup_container mfp-hide">
    <div class="edu_popup_wrapper">
        <div class="edu_popup_inner">
            <h4 class="edu_sub_title"><?php echo html_escape($this->common->languageTranslator('ltr_change_password'));?></h4>
            <form method="post">
                <div class="row">
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20">
                        <div class="form-group">
                            <input type="password" id="newPass" class="form-control require" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_enter_new_password'));?>">
                        </div>
                    </div>
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12">
                        <div class="form-group">
                            <input type="password" id="confirmPass" class="form-control require" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_confirm_new_password'));?>">
                        </div>
                    </div>
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_top_10">
                        <div class="edu_btn_wrapper">
                            <button type="button" class="edu_admin_btn updateStudPassword"><?php echo html_escape($this->common->languageTranslator('ltr_change_password'));?></button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.notice-manager-shell {
    padding: 12px 0 0;
}
.notice-manager-hero {
    background: linear-gradient(135deg, #103783 0%, #0f766e 52%, #d97706 100%);
    border-radius: 22px;
    padding: 28px;
    color: #fff;
    box-shadow: 0 20px 45px rgba(16, 55, 131, 0.18);
    margin-bottom: 24px;
}
.notice-manager-hero h2 {
    color: #fff;
    font-size: 28px;
    font-weight: 700;
    margin: 0 0 8px;
}
.notice-manager-hero p {
    margin: 0;
    max-width: 720px;
    color: rgba(255,255,255,0.88);
}
.notice-hero-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    height: 100%;
}
.notice-outline-btn,
.notice-solid-btn {
    border-radius: 999px;
    padding: 12px 20px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.notice-solid-btn {
    background: #fff;
    color: #103783;
}
.notice-solid-btn:hover,
.notice-solid-btn:focus {
    color: #103783;
}
.notice-outline-btn {
    background: rgba(255,255,255,0.14);
    border: 1px solid rgba(255,255,255,0.28);
    color: #fff;
}
.notice-outline-btn:hover,
.notice-outline-btn:focus {
    color: #fff;
}
.notice-manager-panel {
    background: #fff;
    border-radius: 22px;
    box-shadow: 0 16px 35px rgba(17, 24, 39, 0.08);
    overflow: hidden;
}
.notice-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    padding: 20px 24px 16px;
    border-bottom: 1px solid #e8edf4;
    flex-wrap: wrap;
}
.notice-toolbar-copy h4 {
    margin: 0;
    font-size: 20px;
    font-weight: 700;
    color: #172033;
}
.notice-toolbar-copy span {
    display: block;
    margin-top: 4px;
    color: #5b6475;
}
.notice-bulk-bar {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    padding: 10px 14px;
    border-radius: 14px;
    background: #f6f8fc;
}
.notice-bulk-bar strong {
    color: #172033;
}
.notice-bulk-bar .btn {
    border-radius: 999px;
}
.notice-tabs {
    padding: 0 24px;
    border-bottom: 1px solid #e8edf4;
}
.notice-tabs .nav-tabs {
    border-bottom: 0;
    gap: 10px;
}
.notice-tabs .nav-item {
    margin-bottom: 0;
}
.notice-tabs .nav-link {
    border: 0;
    border-radius: 999px;
    padding: 12px 18px;
    font-weight: 600;
    color: #4b5565;
    background: transparent;
}
.notice-tabs .nav-link.active,
.notice-tabs .nav-link:hover {
    background: #e9f1ff;
    color: #103783;
}
.notice-table-wrap {
    padding: 24px;
}
.notice-table-card {
    border: 1px solid #e8edf4;
    border-radius: 18px;
    padding: 18px;
    background: linear-gradient(180deg, #ffffff 0%, #f9fbff 100%);
}
.notice-table-card .table {
    margin-bottom: 0;
}
.notice-table-card .table thead th {
    border-top: 0;
    border-bottom: 1px solid #dde5f0;
    color: #526074;
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .03em;
}
.notice-table-card .table tbody td {
    vertical-align: top;
}
.noticeCheckAll, .noticeRowCheck {
    width: 17px;
    height: 17px;
    cursor: pointer;
    accent-color: #103783;
    vertical-align: middle;
}
.notice-title-cell {
    font-weight: 700;
    color: #172033;
    min-width: 180px;
}
.notice-description-cell {
    min-width: 250px;
    max-width: 460px;
    color: #415166;
    line-height: 1.65;
    white-space: normal;
    word-break: break-word;
}
.notice-description-cell a {
    color: #0f766e;
    font-weight: 600;
    text-decoration: underline;
}
.notice-compose-form .form-group label {
    font-weight: 600;
    color: #172033;
}
.notice-compose-form .form-control,
.notice-compose-form .select2-container .select2-selection--single {
    border-radius: 14px;
    min-height: 46px;
}
.notice-compose-form textarea.form-control {
    min-height: 130px;
    resize: vertical;
}
.notice-compose-help {
    display: block;
    margin-top: 6px;
    color: #677489;
    font-size: 13px;
}
@media (max-width: 767px) {
    .notice-manager-hero {
        padding: 22px 18px;
    }
    .notice-toolbar,
    .notice-table-wrap,
    .notice-tabs {
        padding-left: 16px;
        padding-right: 16px;
    }
    .notice-bulk-bar {
        width: 100%;
        justify-content: space-between;
    }
}
</style>

<section class="edu_admin_content">
    <div class="edu_admin_right sectionHolder edu_notice_manage notice-manager-shell">
        <div class="edu_admin_informationdiv edu_admin_informationdiv_new">
            <div class="container-fluid">
                <div class="notice-manager-hero">
                    <div class="row align-items-center">
                        <div class="col-lg-8 col-md-7 col-sm-12 col-12">
                            <h2><?php echo html_escape($this->common->languageTranslator('ltr_notice_manager'));?></h2>
                            <p>Send cleaner announcements, include direct links, and remove one or many notices without leaving this screen.</p>
                        </div>
                        <div class="col-lg-4 col-md-5 col-sm-12 col-12">
                            <div class="notice-hero-actions">
                                <a href="javascript:void(0);" class="notice-outline-btn bulkDeleteNoticeBtn"><i class="fa fa-trash"></i>Delete Selected</a>
                                <a href="#input_feilds_notice" class="notice-solid-btn openPopupLink"><i class="icofont-plus"></i><?php echo html_escape($this->common->languageTranslator('ltr_add_notice'));?></a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="notice-manager-panel">
                    <div class="notice-toolbar">
                        <div class="notice-toolbar-copy">
                            <h4><?php echo html_escape($this->common->languageTranslator('ltr_notification_library'));?></h4>
                            <span>Send each notice to all students from one simple library.</span>
                        </div>
                        <div class="notice-bulk-bar">
                            <strong><span class="noticeSelectedCount">0</span> selected</strong>
                            <button type="button" class="btn btn-danger bulkDeleteNoticeBtn">Delete Selected</button>
                        </div>
                    </div>

                    <div class="notice-table-wrap">
                        <div role="tabpanel" class="tab-pane fade active in show" id="common">
                            <div class="notice-table-card">
                                <div class="tableFullWrapper">
                                    <table class="server_datatable datatable table table-striped table-hover dt-responsive" data-url="ajaxcall/notice_table/common" cellspacing="0" width="100%">
                                        <thead>
                                            <tr>
                                                <th style="width:38px;"><input type="checkbox" class="noticeCheckAll" title="Select all"></th>
                                                <th>#</th>
                                                <th><?php echo html_escape($this->common->languageTranslator('ltr_title'));?></th>
                                                <th><?php echo html_escape($this->common->languageTranslator('ltr_description'));?></th>
                                                <th><?php echo html_escape($this->common->languageTranslator('ltr_notice_for'));?></th>
                                                <th><?php echo html_escape($this->common->languageTranslator('ltr_added_by'));?></th>
                                                <th><?php echo html_escape($this->common->languageTranslator('ltr_status'));?></th>
                                                <th><?php echo html_escape($this->common->languageTranslator('ltr_date'));?></th>
                                                <th><?php echo html_escape($this->common->languageTranslator('ltr_action'));?></th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        
            </div>
        </div>
    </div>
</section>

<div id="input_feilds_notice" class="edu_popup_container mfp-hide">
    <div class="edu_popup_wrapper">
        <div class="edu_popup_inner">
            <h4 class="edu_sub_title" id="myModalLabel1"><?php echo html_escape($this->common->languageTranslator('ltr_add_notice'));?></h4>
            <form method="post" class="notice-compose-form">
                <div class="row">
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20">
                        <div class="form-group">
                            <label><?php echo html_escape($this->common->languageTranslator('ltr_notice_title'));?><sup>*</sup></label>
                            <input type="text" class="form-control require" name="title" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_notice_title'));?>">
                        </div>
                    </div>
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20">
                        <div class="form-group">
                            <label>Delivery</label>
                            <div class="form-control" style="background:#f8f9fa;">All students</div>
                            <input type="hidden" name="notice_for" value="Student">
                        </div>
                    </div>
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20">
                        <div class="form-group">
                            <label><?php echo html_escape($this->common->languageTranslator('ltr_type_notice_here'));?><sup>*</sup></label>
                            <textarea class="form-control require" name="description" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_notice_description'));?>"></textarea>
                            <span class="notice-compose-help">Write your announcement message. You can also attach a link below.</span>
                        </div>
                    </div>
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20">
                        <div class="form-group">
                            <label>Attach Link / URL <span style="font-weight:400;color:#64748b;">(Optional — YouTube, Google Drive, PDF, Image, or Website)</span></label>
                            <input type="url" class="form-control" name="link_url" placeholder="https://youtu.be/... or https://drive.google.com/...">
                            <span class="notice-compose-help">YouTube links show a video preview card; Google Drive &amp; PDF links show a quick-open card in the app.</span>
                        </div>
                    </div>
                    <div class="col-lg-12 col-md-12 col-sm-12 col-12 edu_bottom_20">
                        <div class="edu_btn_wrapper">
                            <input type="button" value="<?php echo html_escape($this->common->languageTranslator('ltr_add_notice'));?>" class="edu_admin_btn addNewNotice" />
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="charactersViewPopup" class="edu_popup_container mfp-hide">
    <div class="edu_popup_wrapper">
        <div class="edu_popup_inner">
            <h4 class="edu_sub_title" id="charaTitele">Questions</h4>
            <div class="row">
                <div class="col-lg-12 col-md-12 col-sm-12 col-12">
                    <div class="form-group">
                        <div class="charactersViewResult"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
/* Send notification — bulk delete + checkbox wiring only.
   Single-row delete is handled by the existing deleteDataNotice handler in backend.js. */
window.addEventListener('load', function () {
    // This view is rendered before the shared footer scripts. Bind only once
    // jQuery and DataTables have loaded, otherwise the notice page can halt.
    if (!window.jQuery) { return; }
    var $ = window.jQuery;
    // Helper: return the DataTable instance of the currently visible notice table.
    function activeNoticeDT() {
        var $pane = $('.tab-pane.active.show, .tab-pane.active').first();
        var $tbl = $pane.find('table.server_datatable');
        if ($tbl.length && $.fn.DataTable && $.fn.DataTable.isDataTable($tbl[0])) {
            return $tbl.DataTable();
        }
        return null;
    }

    function updateCount() {
        var $pane = $('.tab-pane.active.show, .tab-pane.active').first();
        $('.noticeSelectedCount').text($pane.find('.noticeRowCheck:checked').length);
    }

    // Select-all checkbox in thead
    $(document).on('change', '.noticeCheckAll', function () {
        var checked = $(this).prop('checked');
        $(this).closest('table').find('.noticeRowCheck').prop('checked', checked);
        updateCount();
    });

    // Per-row checkbox — update select-all state
    $(document).on('change', '.noticeRowCheck', function () {
        var $tbl = $(this).closest('table');
        var total = $tbl.find('.noticeRowCheck').length;
        var sel   = $tbl.find('.noticeRowCheck:checked').length;
        $tbl.find('.noticeCheckAll').prop('checked', total > 0 && total === sel);
        updateCount();
    });

    // Reset ticks when a different tab becomes active
    $('a[data-toggle="tab"]').on('shown.bs.tab', function () {
        $('.noticeCheckAll').prop('checked', false);
        updateCount();
    });

    // Bulk delete
    $(document).on('click', '.bulkDeleteNoticeBtn', function () {
        var $pane = $('.tab-pane.active.show, .tab-pane.active').first();
        var ids = [];
        $pane.find('.noticeRowCheck:checked').each(function () { ids.push($(this).val()); });

        if (!ids.length) {
            toastr.warning('Select at least one notice first.');
            return;
        }

        swal({
            title: ltr_are_deleted_alert_msg,
            text: ltr_once_deleted_alert_msg,
            icon: 'warning',
            buttons: [ltr_cancel, ltr_ok],
            dangerMode: true
        }).then(function (ok) {
            if (!ok) { return; }
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: 'POST',
                url: base_url + 'ajaxcall/multi_delete_notice',
                data: { ids: JSON.stringify(ids) },
                success: function (raw) {
                    var resp = {};
                    try { resp = $.parseJSON(raw); } catch(e) {}
                    if (resp.status == '1') {
                        toastr.success(resp.msg || ltr_deleted_msg);
                        var dt = activeNoticeDT();
                        if (dt) { dt.ajax.reload(null, false); }
                        $('.noticeCheckAll').prop('checked', false);
                        updateCount();
                    } else {
                        toastr.error(ltr_something_msg);
                    }
                    $('.edu_preloader').fadeOut();
                },
                error: function () { toastr.error(ltr_something_msg); $('.edu_preloader').fadeOut(); }
            });
        });
    });
});
</script>
<script src="<?php echo base_url(); ?>assets/js/modules/notice-manager.js?v=<?php echo @filemtime(FCPATH . 'assets/js/modules/notice-manager.js'); ?>" defer></script>

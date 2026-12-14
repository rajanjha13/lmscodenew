<style>
.device-stat-card { border-radius: 10px; padding: 18px 22px; color: #fff; display: flex; align-items: center; gap: 16px; }
.device-stat-card .stat-icon { font-size: 32px; opacity: 0.85; }
.device-stat-card .stat-info .stat-num { font-size: 28px; font-weight: 700; line-height: 1; }
.device-stat-card .stat-info .stat-label { font-size: 13px; opacity: 0.9; margin-top: 4px; }
.bg-stat-total   { background: linear-gradient(135deg, #4a6cf7, #6a3de8); }
.bg-stat-app     { background: linear-gradient(135deg, #0ea5e9, #0369a1); }
.bg-stat-web     { background: linear-gradient(135deg, #10b981, #047857); }
.bg-stat-student { background: linear-gradient(135deg, #f59e0b, #d97706); }
.filter-card { background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0; padding: 18px; margin-bottom: 20px; }
.filter-card h6 { font-weight: 600; color: #475569; margin-bottom: 12px; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; }
.badge-app  { background: #dbeafe; color: #1d4ed8; border-radius: 20px; padding: 3px 10px; font-size: 11px; font-weight: 600; }
.badge-web  { background: #d1fae5; color: #065f46; border-radius: 20px; padding: 3px 10px; font-size: 11px; font-weight: 600; }
.badge-policy { border-radius: 20px; padding: 3px 10px; font-size: 11px; font-weight: 600; }
.badge-single { background: #fee2e2; color: #991b1b; }
.badge-dual   { background: #fef3c7; color: #92400e; }
.badge-multi  { background: #d1fae5; color: #065f46; }
.action-btns .btn { padding: 4px 8px; font-size: 12px; margin: 1px; border-radius: 5px; }
.action-btns .btn i { margin-right: 2px; }
.device-table-card { border-radius: 8px; border: 1px solid #e2e8f0; overflow: hidden; }
.device-table-card .card-header { background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between; }
.device-table-card .card-header h6 { margin: 0; font-weight: 600; color: #1e293b; font-size: 15px; }
.override-section { background: #f0f9ff; border-radius: 8px; border: 1px solid #bae6fd; padding: 14px; }
.override-section .override-row { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }
.override-section label { font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 4px; }
.bulk-bar { background: #1e293b; border-radius: 8px; padding: 10px 18px; display: flex; align-items: center; gap: 12px; color: #fff; margin-top: 10px; }
.bulk-bar .selected-count { font-weight: 700; font-size: 16px; }
</style>

<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder">

    <div class="edu_btn_wrapper sectionHolder padderBottom20">
        <div class="row align-items-center">
            <div class="col-lg-6 col-md-6 col-sm-12 col-12">
                <h4><i class="fa fa-mobile" style="color:#4a6cf7;margin-right:8px;"></i> Device Manage</h4>
                <p class="text-muted mb-0" style="font-size:13px;">View and manage all active student device sessions</p>
            </div>
            <div class="col-lg-6 col-md-6 col-sm-12 col-12 text-right">
                <a href="<?php echo base_url('admin/device-lock'); ?>" class="btn btn-outline-primary btn-sm">
                    <i class="fa fa-lock"></i> Device Lock Settings
                </a>
            </div>
        </div>
    </div>

    <!-- Stats Row -->
    <div class="row mb-4" id="deviceStatsRow">
        <div class="col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
            <div class="device-stat-card bg-stat-total">
                <div class="stat-icon"><i class="fa fa-list"></i></div>
                <div class="stat-info">
                    <div class="stat-num" id="stat-total">—</div>
                    <div class="stat-label">Total Sessions</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
            <div class="device-stat-card bg-stat-app">
                <div class="stat-icon"><i class="fa fa-mobile"></i></div>
                <div class="stat-info">
                    <div class="stat-num" id="stat-app">—</div>
                    <div class="stat-label">App Sessions</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
            <div class="device-stat-card bg-stat-web">
                <div class="stat-icon"><i class="fa fa-globe"></i></div>
                <div class="stat-info">
                    <div class="stat-num" id="stat-web">—</div>
                    <div class="stat-label">Web Sessions</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
            <div class="device-stat-card bg-stat-student">
                <div class="stat-icon"><i class="fa fa-users"></i></div>
                <div class="stat-info">
                    <div class="stat-num" id="stat-students">—</div>
                    <div class="stat-label">Active Students</div>
                </div>
            </div>
        </div>
    </div>

    <div class="pxn_amin">
        <div class="pxn_amin_inner bg-white">

            <!-- Filter Section -->
            <div class="filter-card">
                <h6><i class="fa fa-filter" style="margin-right:6px;"></i> Filter Sessions</h6>
                <div class="row align-items-end">
                    <div class="col-lg-4 col-md-5 col-sm-12 mb-2">
                        <label style="font-size:12px;font-weight:600;color:#64748b;">Device Type</label>
                        <select class="form-control form-control-sm filter_device_type">
                            <option value="">All Types</option>
                            <option value="app">Mobile App</option>
                            <option value="web">Web Browser</option>
                        </select>
                    </div>
                    <div class="col-lg-5 col-md-5 col-sm-12 mb-2">
                        <label style="font-size:12px;font-weight:600;color:#64748b;">Search Student</label>
                        <input type="text" class="form-control form-control-sm filter_student_search" placeholder="Name, enrollment ID, email, or phone...">
                    </div>
                    <div class="col-lg-3 col-md-2 col-sm-12 mb-2">
                        <button type="button" class="btn btn-primary btn-sm filterDevices mr-1"><i class="fa fa-search"></i> Search</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm resetFilter"><i class="fa fa-times"></i></button>
                    </div>
                </div>
            </div>

            <!-- Table Card -->
            <div class="device-table-card">
                <div class="card-header">
                    <h6><i class="fa fa-table" style="margin-right:6px;color:#4a6cf7;"></i> Active Device Sessions</h6>
                    <span class="badge badge-primary" id="tableRowCount" style="font-size:12px;">Loading...</span>
                </div>
                <div class="p-3">
                    <div class="tableFullWrapper table-responsive">
                        <table class="server_datatable table table-hover" style="width:100%;" data-url="ajaxcall/device_table">
                            <thead style="background:#f1f5f9;">
                                <tr>
                                    <th width="30"><input type="checkbox" class="checkAllAttendance" style="width:16px;height:16px;"></th>
                                    <th width="40">#</th>
                                    <th>Student</th>
                                    <th width="120">Type</th>
                                    <th>Device</th>
                                    <th width="130">Policy</th>
                                    <th width="90">Login Time</th>
                                    <th width="170">Actions</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Bulk Action Bar -->
            <div class="bulk-bar createDivWrapper" style="display:none;">
                <span class="badge badge-light" style="font-size:14px;padding:6px 12px;">
                    <span class="SelectedQuestionCount">0</span> selected
                </span>
                <button class="btn btn-danger btn-sm multiDeleteDevices" data-table="devices" data-column="id">
                    <i class="fa fa-trash"></i> Delete Selected
                </button>
                <button class="btn btn-outline-light btn-sm ml-auto cancel-bulk">
                    <i class="fa fa-times"></i> Cancel
                </button>
            </div>

        </div>
    </div>
</div>
</section>

<!-- Override Modal -->
<div class="modal fade" id="overrideModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-md" role="document">
    <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 20px 60px rgba(0,0,0,0.15);">
      <div class="modal-header" style="background:linear-gradient(135deg,#4a6cf7,#6a3de8);border-radius:12px 12px 0 0;border:none;">
        <h5 class="modal-title text-white"><i class="fa fa-sliders" style="margin-right:8px;"></i> Per-Student Device Override</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity:0.8;">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body p-4">
        <input type="hidden" id="override_student_id" value="">

        <div class="d-flex align-items-center mb-3 p-3" style="background:#f8fafc;border-radius:8px;border:1px solid #e2e8f0;">
            <i class="fa fa-user-circle" style="font-size:28px;color:#4a6cf7;margin-right:12px;"></i>
            <div>
                <div style="font-weight:700;font-size:15px;color:#1e293b;" id="override_student_name"></div>
                <div style="font-size:12px;color:#64748b;">Setting a per-student override will override the global policy for this student only.</div>
            </div>
        </div>

        <div class="override-section">
            <label style="font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;"><i class="fa fa-shield" style="color:#4a6cf7;margin-right:4px;"></i> Device Policy (applies to app + web combined)</label>
            <select class="form-control form-control-sm" id="override_setting">
                <option value="single_device">&#128274; Single Device — 1 session total</option>
                <option value="dual_device">&#128273; Dual Device — 2 sessions total</option>
                <option value="multi_login">&#128275; Multi Device — unlimited</option>
            </select>
        </div>

        <div class="mt-3 p-2" style="background:#fffbeb;border-radius:6px;border-left:3px solid #f59e0b;font-size:12px;color:#78350f;">
            <i class="fa fa-info-circle" style="margin-right:4px;"></i>
            To reset this student to global defaults, save with the same values as the global policy, or contact your developer to add a "Reset" feature.
        </div>
      </div>
      <div class="modal-footer" style="border-top:1px solid #e2e8f0;">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary btn-sm" id="saveStudentOverride"><i class="fa fa-save"></i> Save Override</button>
      </div>
    </div>
  </div>
</div>

<script>
(function initDeviceManagePage(attempt) {
    if (typeof window.jQuery === 'undefined') {
        if (attempt < 50) {
            setTimeout(function() { initDeviceManagePage(attempt + 1); }, 100);
        }
        return;
    }

    var $ = window.jQuery;

    $(document).ready(function() {

    function safeParse(resp) {
        if (resp !== null && typeof resp === 'object') { return resp; }
        try { return JSON.parse(resp); } catch (e) { return null; }
    }

    function getTableObj() {
        if (typeof dataTableObj !== 'undefined' && dataTableObj && dataTableObj.ajax) {
            return dataTableObj;
        }
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('.server_datatable')) {
            return $('.server_datatable').DataTable();
        }
        return null;
    }

    function reloadTable() {
        var tableObj = getTableObj();
        if (tableObj && tableObj.ajax) {
            tableObj.ajax.reload();
        }
    }

    // Load stats after table draws
    function loadDeviceStats() {
        $.ajax({
            url: base_url + 'ajaxcall/device_table?stats=1&start=0&length=1',
            success: function(resp) {
                var d = safeParse(resp);
                if (!d) { return; }
                if (d.stats) {
                    $('#stat-total').text(d.stats.total || 0);
                    $('#stat-app').text(d.stats.app || 0);
                    $('#stat-web').text(d.stats.web || 0);
                    $('#stat-students').text(d.stats.students || 0);
                }
                if (d.recordsTotal !== undefined) {
                    $('#tableRowCount').text(d.recordsTotal + ' sessions');
                }
            }
        });
    }
    loadDeviceStats();

    $(document).on('click', '.filterDevices', function() {
        var deviceType = $('.filter_device_type').val();
        var studentSearch = $('.filter_student_search').val();
        var targetTableUrl = $('.server_datatable').attr('data-url');
        var filterUrl = base_url + targetTableUrl + '?device_type=' + deviceType + '&search=' + encodeURIComponent(studentSearch);
        var tableObj = getTableObj();
        if (tableObj && tableObj.ajax) {
            tableObj.ajax.url(filterUrl).load();
        }
        setTimeout(loadDeviceStats, 800);
    });

    $('.filter_student_search').on('keydown', function(e) {
        if (e.key === 'Enter') { $('.filterDevices').click(); }
    });

    $(document).on('click', '.resetFilter', function() {
        $('.filter_device_type').val('').trigger('change');
        $('.filter_student_search').val('');
        var tableObj = getTableObj();
        if (tableObj && tableObj.ajax) {
            tableObj.ajax.url(base_url + $('.server_datatable').attr('data-url')).load();
        }
        setTimeout(loadDeviceStats, 800);
    });

    $(document).on('click', '.cancel-bulk', function() {
        $('.checkAllAttendance').prop('checked', false);
        $('.checkOneRow').prop('checked', false);
        $('.createDivWrapper').hide();
    });

    $(document).on('click', '.deleteDevice', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var id = $(this).attr('data-id');
        swal({ title: ltr_are_you_so_msg, text: "This will remove the device registration", icon: "warning", buttons: [ltr_cancel, ltr_ok], dangerMode: true })
        .then(function(willDelete) {
            if (willDelete) {
                $('.edu_preloader').css('display', 'block');
                $.ajax({ method: "POST", url: base_url + "ajaxcall/delete_device", data: { id: id },
                    success: function(resp) {
                        var parsed = safeParse(resp);
                        if (!parsed) { toastr.error('Invalid server response'); }
                        else if (parsed.status == '1') { toastr.success(parsed.msg); reloadTable(); setTimeout(loadDeviceStats, 600); }
                        else { toastr.error(parsed.msg || 'Failed to remove device'); }
                        $('.edu_preloader').fadeOut();
                    }, error: function() { toastr.error(ltr_something_msg); $('.edu_preloader').fadeOut(); }
                });
            }
        });
    });

    $(document).on('click', '.forceLogoutDevice', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var id = $(this).attr('data-id');
        var name = $(this).attr('data-name') || 'this student';
        swal({ title: 'Force Logout?', text: 'This will immediately log out ' + name + ' from this device. A push notification will be sent.', icon: "warning", buttons: [ltr_cancel, 'Force Logout'], dangerMode: true })
        .then(function(yes) {
            if (yes) {
                $('.edu_preloader').css('display', 'block');
                $.ajax({ method: "POST", url: base_url + "ajaxcall/force_logout_device", data: { id: id },
                    success: function(resp) {
                        var parsed = safeParse(resp);
                        if (!parsed) { toastr.error('Invalid server response'); }
                        else if (parsed.status == '1') { toastr.success(parsed.msg || 'Device session terminated'); reloadTable(); setTimeout(loadDeviceStats, 600); }
                        else { toastr.error(parsed.msg || 'Failed to force logout'); }
                        $('.edu_preloader').fadeOut();
                    }, error: function() { toastr.error(ltr_something_msg); $('.edu_preloader').fadeOut(); }
                });
            }
        });
    });

    $(document).on('click', '.setOverride', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var studentId = $(this).attr('data-student-id');
        var studentName = $(this).attr('data-student-name');
        $('#override_student_id').val(studentId);
        $('#override_student_name').text(studentName);

        $('.edu_preloader').css('display', 'block');
        $.ajax({ method: "POST", url: base_url + "ajaxcall/get_student_device_override", data: { student_id: studentId },
            success: function(resp) {
                var parsed = safeParse(resp);
                if (!parsed) { toastr.error('Invalid server response'); }
                else if (parsed.status == '1') {
                    var currentVal = (parsed.current_setting) ? parsed.current_setting : 'single_device';
                    $('#override_setting').val(currentVal);
                    $('#overrideModal').modal('show');
                } else { toastr.error(parsed.msg || 'Unable to load override'); }
                $('.edu_preloader').fadeOut();
            }, error: function() { toastr.error(ltr_something_msg); $('.edu_preloader').fadeOut(); }
        });
    });

    $(document).on('click', '#saveStudentOverride', function() {
        var studentId = $('#override_student_id').val();
        var setting = $('#override_setting').val();
        $('.edu_preloader').css('display', 'block');
        $.ajax({ method: "POST", url: base_url + "ajaxcall/save_student_device_override", data: { student_id: studentId, setting: setting },
            success: function(resp) {
                var parsed = safeParse(resp);
                if (!parsed) { toastr.error('Invalid server response'); }
                else if (parsed.status == '1') { toastr.success(parsed.msg || 'Override saved'); $('#overrideModal').modal('hide'); reloadTable(); setTimeout(loadDeviceStats, 600); }
                else { toastr.error(parsed.msg || 'Failed to save override'); }
                $('.edu_preloader').fadeOut();
            }, error: function() { toastr.error(ltr_something_msg); $('.edu_preloader').fadeOut(); }
        });
    });

    $(document).on('click', '.multiDeleteDevices', function() {
        if ($('.tableFullWrapper').find('.checkOneRow:checked').length == 0) { toastr.error('Please select at least one device'); return false; }
        swal({ title: ltr_are_you_so_msg, text: "This will remove selected device registrations", icon: "warning", buttons: [ltr_cancel, ltr_ok], dangerMode: true })
        .then(function(willDelete) {
            if (willDelete) {
                var ids = [];
                $('.tableFullWrapper').find('.checkOneRow:checked').each(function() { ids.push($(this).val()); });
                $('.edu_preloader').css('display', 'block');
                $.ajax({ method: "POST", url: base_url + "ajaxcall/multi_delete_devices", data: { ids: JSON.stringify(ids) },
                    success: function(resp) {
                        var parsed = safeParse(resp);
                        if (!parsed) { toastr.error('Invalid server response'); }
                        else if (parsed.status == '1') { toastr.success(parsed.msg); reloadTable(); $('.createDivWrapper').hide(); $('.checkAllAttendance').prop('checked', false); setTimeout(loadDeviceStats, 600); }
                        else { toastr.error(parsed.msg || 'Failed to remove selected devices'); }
                        $('.edu_preloader').fadeOut();
                    }, error: function() { toastr.error(ltr_something_msg); $('.edu_preloader').fadeOut(); }
                });
            }
        });
    });
    });
})(0);
</script>

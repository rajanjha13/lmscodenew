<div class="pxn_admin_main_content">
    <?php
        $appSetting = isset($settings['app_device_setting']) ? $settings['app_device_setting'] : 'single_device';
        $webSetting = isset($settings['web_device_setting']) ? $settings['web_device_setting'] : 'single_device';
    ?>
    <div class="pxn_page_title_wrapper">
        <div class="row align-items-center">
            <div class="col-lg-6 col-md-6 col-sm-12 col-12">
                <h4><?php echo html_escape($this->common->languageTranslator('ltr_device_manage'));?></h4>
            </div>
        </div>
    </div>
    
    <div class="pxn_amin">
        <div class="pxn_amin_inner bg-white">

            <div class="p-3 border-bottom">
                <h5 class="mb-3">Device Lock Settings</h5>
                <div class="row">
                    <div class="col-lg-6 col-md-6 col-sm-12 col-12 mb-3">
                        <label class="font-weight-bold">Mobile App Lock</label>
                        <select class="form-control app_device_setting">
                            <option value="single_device" <?php echo ($appSetting == 'single_device' || $appSetting == 'last_login') ? 'selected' : ''; ?>>Single Device</option>
                            <option value="dual_device" <?php echo ($appSetting == 'dual_device') ? 'selected' : ''; ?>>Dual Device</option>
                            <option value="multi_login" <?php echo ($appSetting == 'multi_login') ? 'selected' : ''; ?>>Multi Device</option>
                        </select>
                        <button type="button" class="btn btn-primary btn-sm mt-2 saveDeviceSetting" data-type="app">Save App Policy</button>
                    </div>
                    <div class="col-lg-6 col-md-6 col-sm-12 col-12 mb-3">
                        <label class="font-weight-bold">Web Lock</label>
                        <select class="form-control web_device_setting">
                            <option value="single_device" <?php echo ($webSetting == 'single_device' || $webSetting == 'last_login') ? 'selected' : ''; ?>>Single Device</option>
                            <option value="dual_device" <?php echo ($webSetting == 'dual_device') ? 'selected' : ''; ?>>Dual Device</option>
                            <option value="multi_login" <?php echo ($webSetting == 'multi_login') ? 'selected' : ''; ?>>Multi Device</option>
                        </select>
                        <button type="button" class="btn btn-primary btn-sm mt-2 saveDeviceSetting" data-type="web">Save Web Policy</button>
                    </div>
                </div>
                <small class="text-muted">Single = only 1 active device, Dual = up to 2 active devices, Multi = unlimited active devices.</small>
            </div>
            
            <!-- Filter Section -->
            <div class="device-filter-section mb-4 p-3 border-bottom">
                <h5 class="mb-3"><?php echo html_escape($this->common->languageTranslator('ltr_filter_devices'));?></h5>
                <form id="deviceFilterForm">
                    <div class="row">
                        <div class="col-lg-4 col-md-6 col-sm-12 col-12 mb-3">
                            <div class="form-group">
                                <label><?php echo html_escape($this->common->languageTranslator('ltr_device_type'));?></label>
                                <select class="form-control edu_selectbox_with_search filter_device_type" name="device_type" data-placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_select_device_type'));?>">
                                    <option value=""><?php echo html_escape($this->common->languageTranslator('ltr_all'));?></option>
                                    <option value="app"><?php echo html_escape($this->common->languageTranslator('ltr_mobile_app'));?></option>
                                    <option value="web"><?php echo html_escape($this->common->languageTranslator('ltr_web_browser'));?></option>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-6 col-sm-12 col-12 mb-3">
                            <div class="form-group">
                                <label><?php echo html_escape($this->common->languageTranslator('ltr_search_student'));?></label>
                                <input type="text" class="form-control filter_student_search" name="student_search" placeholder="<?php echo html_escape($this->common->languageTranslator('ltr_search_by_name_enrollment'));?>">
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-6 col-sm-12 col-12 mb-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="button" class="btn btn-primary filterDevices">
                                        <i class="fa fa-search"></i> <?php echo html_escape($this->common->languageTranslator('ltr_filter'));?>
                                    </button>
                                    <button type="button" class="btn btn-secondary resetFilter">
                                        <i class="fa fa-sync"></i> <?php echo html_escape($this->common->languageTranslator('ltr_reset'));?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Device Table Section -->
            <div class="device-table-section p-3">
                <div class="tableFullWrapper">
                    <table class="server_datatable table table-bordered table-striped" data-url="ajaxcall/device_table">
                        <thead>
                            <tr>
                                <th width="30"><input type="checkbox" class="checkAllAttendance"></th>
                                <th width="50">#</th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_student_name'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_enrollment_id'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_device_type'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_device_name'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_device_version'));?></th>
                                <th><?php echo html_escape($this->common->languageTranslator('ltr_time'));?></th>
                                <th width="80"><?php echo html_escape($this->common->languageTranslator('ltr_action'));?></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            
            <!-- Info Section -->
            <div class="m-3 alert alert-info">
                <h6><strong><?php echo html_escape($this->common->languageTranslator('ltr_device_info'));?>:</strong></h6>
                <ul class="mb-0">
                    <li><?php echo html_escape($this->common->languageTranslator('ltr_device_info_desc_1'));?></li>
                    <li><?php echo html_escape($this->common->languageTranslator('ltr_device_info_desc_2'));?></li>
                </ul>
            </div>
            
            <!-- Multi Action Buttons -->
            <div class="create_ppr_popup createDivWrapper" style="display:none;">
                <div class="create_ppr_popup_inner">
                    <span class="SelectedQuestionCount">0</span> <?php echo html_escape($this->common->languageTranslator('ltr_selected'));?>
                    <button class="btn btn-danger btn-sm multiDeleteDevices" data-table="devices" data-column="id">
                        <i class="fa fa-trash"></i> <?php echo html_escape($this->common->languageTranslator('ltr_delete'));?>
                    </button>
                </div>
            </div>
            
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Save Device Policy
    $(document).on('click', '.saveDeviceSetting', function() {
        var type = $(this).attr('data-type');
        var setting = (type === 'app') ? $('.app_device_setting').val() : $('.web_device_setting').val();

        $('.edu_preloader').css('display', 'block');
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/save_device_settings",
            data: { type: type, setting: setting },
            success: function(resp) {
                var parsed = JSON.parse(resp);
                if (parsed.status === '1') {
                    toastr.success(parsed.msg || 'Device policy updated');
                } else {
                    toastr.error(parsed.msg || 'Failed to update device policy');
                }
                $('.edu_preloader').fadeOut();
            },
            error: function() {
                toastr.error(ltr_something_msg);
                $('.edu_preloader').fadeOut();
            }
        });
    });

    // Filter Devices
    $(document).on('click', '.filterDevices', function() {
        var deviceType = $('.filter_device_type').val();
        var studentSearch = $('.filter_student_search').val();
        
        var targetTableUrl = $('.server_datatable').attr('data-url');
        var filterUrl = base_url + targetTableUrl + '?device_type=' + deviceType + '&search=' + studentSearch;
        
        dataTableObj.ajax.url(filterUrl).load();
    });
    
    // Reset Filter
    $(document).on('click', '.resetFilter', function() {
        $('.filter_device_type').val('').trigger('change');
        $('.filter_student_search').val('');
        
        var targetTableUrl = $('.server_datatable').attr('data-url');
        dataTableObj.ajax.url(base_url + targetTableUrl).load();
    });
    
    // Delete Single Device
    $(document).on('click', '.deleteDevice', function() {
        var id = $(this).attr('data-id');
        swal({
            title: ltr_are_you_so_msg,
            text: ltr_device_delete_warning || "This will remove the device registration",
            icon: "warning",
            buttons: [ltr_cancel, ltr_ok],
            dangerMode: true,
        }).then((willDelete) => {
            if (willDelete) {
                $('.edu_preloader').css('display', 'block');
                $.ajax({
                    method: "POST",
                    url: base_url + "ajaxcall/delete_device",
                    data: { id: id },
                    success: function(resp) {
                        var resp = JSON.parse(resp);
                        if (resp.status == '1') {
                            toastr.success(resp.msg);
                            var targetTableUrl = $('.server_datatable').attr('data-url');
                            dataTableObj.ajax.url(base_url + targetTableUrl).load();
                        } else {
                            toastr.error(resp.msg);
                        }
                        $('.edu_preloader').fadeOut();
                    },
                    error: function() {
                        toastr.error(ltr_something_msg);
                        $('.edu_preloader').fadeOut();
                    }
                });
            }
        });
    });
    
    // Multi Delete Devices
    $(document).on('click', '.multiDeleteDevices', function() {
        if ($('.tableFullWrapper').find('.checkOneRow:checked').length == 0) {
            toastr.error(ltr_select_atleast_one || 'Please select at least one device');
            return false;
        }
        
        swal({
            title: ltr_are_you_so_msg,
            text: ltr_multi_device_delete_warning || "This will remove selected device registrations",
            icon: "warning",
            buttons: [ltr_cancel, ltr_ok],
            dangerMode: true,
        }).then((willDelete) => {
            if (willDelete) {
                var ids = [];
                $('.tableFullWrapper').find('.checkOneRow:checked').each(function() {
                    ids.push($(this).val());
                });
                
                $('.edu_preloader').css('display', 'block');
                $.ajax({
                    method: "POST",
                    url: base_url + "ajaxcall/multi_delete_devices",
                    data: { ids: JSON.stringify(ids) },
                    success: function(resp) {
                        var resp = JSON.parse(resp);
                        if (resp.status == '1') {
                            toastr.success(resp.msg);
                            var targetTableUrl = $('.server_datatable').attr('data-url');
                            dataTableObj.ajax.url(base_url + targetTableUrl).load();
                            $('.create_ppr_popup').hide();
                            $('.checkAllAttendance').prop('checked', false);
                        } else {
                            toastr.error(resp.msg);
                        }
                        $('.edu_preloader').fadeOut();
                    },
                    error: function() {
                        toastr.error(ltr_something_msg);
                        $('.edu_preloader').fadeOut();
                    }
                });
            }
        });
    });
});
</script>
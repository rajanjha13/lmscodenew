/**
 * Notice Manager — page-only behavior.
 * Dependencies: jQuery, toastr, SweetAlert, validate_form, base_url and DataTables.
 * Kept separate from backend.js to reduce dashboard JavaScript and isolate notice changes.
 */
(function (window, $) {
    'use strict';
    if (!$) { return; }
    $(function () {
        if (!$('#noticePage').length && !$('.edu_notice_manage').length && !$('#input_feilds_notice').length) { return; }
    //notice js

    function validateForm($form) {
        if (typeof window.validate_form === 'function') {
            return window.validate_form($form);
        }
        var isValid = true;
        $form.find('.require').each(function () {
            var $el = $(this);
            var val = $.trim($el.val() || '');
            if (!val) {
                isValid = false;
                $el.addClass('error').css('border-color', '#ef4444');
            } else {
                $el.removeClass('error').css('border-color', '');
            }
        });
        if (!isValid && typeof toastr !== 'undefined') {
            toastr.error('Please fill all required fields.');
        }
        return isValid ? 'valid' : 'invalid';
    }

    if ($('#noticePage').length)
        $('span.notice_count').remove();

    $(document).on('click', '.addNewNotice', function() {
        // Notice Manager uses one all-students list; older layouts used tabs.
        var url_data = $('.tabTableCls').find('.active').prop('href') || '#common';
        var arr = url_data.split('#');

        var validchk = validateForm($(this).closest('form'));
        if (validchk == 'valid') {
            var formdata = new FormData($(this).closest('form')[0]);

            var notice_for = formdata.get('notice_for');

            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/add_notice",
                data: formdata,
                processData: false,
                contentType: false,
                success: function(rawResp) {
                    var resp = {};
                    try {
                        resp = (typeof rawResp === 'string') ? $.parseJSON(rawResp) : rawResp;
                    } catch (e) {
                        resp = {};
                    }
                    if (resp && resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        $('#input_feilds_notice').find('form').trigger('reset');
                        if (typeof dataTableObj !== 'undefined' && dataTableObj && dataTableObj.ajax) {
                            if (arr[1] == "common") {
                                dataTableObj.ajax.url(base_url + "ajaxcall/notice_table/common").load();
                            } else if (arr[1] == "student") {
                                dataTableObj.ajax.url(base_url + "ajaxcall/notice_table/student").load();
                            } else if (arr[1] == "teacher") {
                                dataTableObj.ajax.url(base_url + "ajaxcall/notice_table/teacher").load();
                            } else {
                                dataTableObj.ajax.reload(null, false);
                            }
                        }

                        if (notice_for) {
                            $("." + notice_for).trigger("click");
                            $(".tabTableCls").find(".nav-link").removeClass('active show');
                            $("." + notice_for).find(".nav-link").addClass('active show');
                        }

                        var no_data = $('.eac_page_re').html();
                        if (no_data != undefined) {
                            setTimeout(function() {
                                window.location.reload(true);
                            }, 500);
                        }
                        $('#input_feilds_notice').find('.mfp-close').trigger('click');
                    } else {
                        toastr.error((resp && resp['msg']) ? resp['msg'] : ltr_something_msg);
                    }
                    $('.edu_preloader').fadeOut();
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    $('.edu_preloader').fadeOut();
                }
            });
        }
    });

    $(document).on('click', '.addPrsnlNotice', function() {
        var validchk = validateForm($(this).closest('form'));
        if (validchk == 'valid') {
            var formdata = new FormData($(this).closest('form')[0]);
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/add_personal_notice",
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();

                    } else {
                        toastr.error(ltr_something_msg);
                    }
                    $('#input_feilds_notice').find('.mfp-close').trigger('click');
                    $('input[name="title"]').val('');
                    $('textarea[name="description"]').val('');
                    $('.edu_preloader').fadeOut();
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    $('.edu_preloader').fadeOut();
                }
            });
        }
    });

    $('.tabTableCls').on('click', function() {
        targetTableUrl = $(this).attr('data-url');
        dataTableObj.ajax.url(base_url + targetTableUrl).load();
    });

    });
})(window, window.jQuery);

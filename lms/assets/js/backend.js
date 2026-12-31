$(document).ready(function() {
    toastr.clear();
    toastr.options = {
            "debug": false,
            "positionClass": "toast-top-right",
            "onclick": null,
            "fadeIn": 300,
            "fadeOut": 1000,
            "timeOut": 5000,
            "extendedTimeOut": 1000
        }
        //$('[data-toggle="tooltip"]').tooltip(); 
        // datatable 
        
    var table_msg = ltr_matching_msg;
    if ($('.server_datatable').hasClass("live_class_list_teacher")) {
        var table_msg = ltr_live_class_msg;
    }
    if (typeof MathJax !== 'undefined') { MathJax.Hub.Queue(["Typeset", MathJax.Hub]); }
    var isVideoTable = ($('.server_datatable').attr('data-url') == 'ajaxcall/video_table');
    /*
     * Keep audit and action columns visible on desktop/tablet. DataTables'
     * responsive plugin was hiding them as child rows even on large screens.
     * Small phones retain the existing responsive disclosure control unless a
     * page explicitly opts out with data-responsive="false".
     */
    var responsiveSetting = $('.server_datatable').attr('data-responsive');
    var useResponsiveTable = responsiveSetting === 'true' ||
        (responsiveSetting !== 'false' && window.matchMedia && window.matchMedia('(max-width: 767px)').matches);
    window.dataTableObj = $('.server_datatable').DataTable({
        searching: true,
        processing: true,
        dom: 'lf<"table-responsive" t >ip',
        language: {
            paginate: {
                previous: '<i class="fa fa-chevron-left"></i>',
                next: '<i class="fa fa-chevron-right"></i>',
            },
            emptyTable: table_msg,
            search: ltr_search + ':',

        },
        pageLength: isVideoTable ? -1 : 10,
        lengthMenu: [
            [10, 25, 50, 100, -1],
            [10, 25, 50, 100, "All"]
        ],
        responsive: useResponsiveTable,
        serverSide: true,
        columnDefs: [{
            targets: "_all",
            orderable: false
        }],
        ajax: {
            "url": base_url + $('.server_datatable').attr('data-url'),
            "type": "POST"
        },
        initComplete: function(settings, json) {
            if (isVideoTable) {
                var container = $('#folder_view_container');
                var searchBar = $('#folder_view_search_bar');
                container.show();
                searchBar.show();
                // Keep only the clean batch/subject/chapter row in folder mode.
                container.siblings().not('#folder_view_search_bar, #folder_top_filter_bar, .folder-video-filter-row').hide();
                // First draw already fetched all rows (pageLength:-1), call rebuild directly
                setTimeout(function() { rebuildFolderView(); }, 0);
            }

            if ($('.server_datatable').attr('data-url') == 'ajaxcall/teacher_table') {
                $("table.dataTable td").css("white-space", "initial");
            }
            if ($('.server_datatable').attr('data-url') == 'ajaxcall/student_table') {
                $("table.dataTable td").css("white-space", "initial");
            }
            $('.datatableSelect').select2({
                minimumResultsForSearch: -1
            });
            $('.datatableSelectSrch').select2();
            $('.server_datatable').on('draw.dt', function() {
                $('.datatableSelect').select2({
                    minimumResultsForSearch: -1
                });
                $('.datatableSelectSrch').select2();
            });
        },

    });
$(document).on('click','.genrateMeetingId',function (){
    let x = Math.floor((Math.random() * 10000000000) + 1);
    $('#meeting_number').val('mid='+x);
    $("#meeting_number").css("border", "1px solid floralwhite;color")
  
   toastr.success('Meeting Id Create - '+x);
});

    // Datepicker
    $(".basic_datatable").DataTable({
        /* No ordering applied by DataTables during initialisation */
        "ordering": false
    });
    $(".chooseDate").datepicker({
        changeMonth: true,
        changeYear: true,
        dateFormat: 'dd-mm-yy',
        yearRange: "c-30:c+15",

    });
    $(".chooseDate_extra").datepicker({
        changeMonth: true,
        changeYear: true,
        dateFormat: 'dd-mm-yy',
        yearRange: "c-30:c+15",
        minDate: 0
    });

    $(".chooseCurrDate").datepicker({
        changeMonth: true,
        changeYear: true,
        dateFormat: 'dd-mm-yy',
        minDate: '-1m',
        maxDate: '-1d'
    });

    if ($('#b_startDate').length && $('#b_endDate').length) {
        var batchstart_date = $('#b_startDate').val();
        var batchend_date = $('#b_endDate').val();
        if (batchstart_date && batchend_date) {
            var startbatchDateArr = batchstart_date.split('-');
            var endbatchDateArr = batchend_date.split('-');
            if (startbatchDateArr.length >= 3 && endbatchDateArr.length >= 3) {
                batchstart_date = startbatchDateArr[1] + '-' + startbatchDateArr[0] + '-' + startbatchDateArr[2];
                batchend_date = endbatchDateArr[1] + '-' + endbatchDateArr[0] + '-' + endbatchDateArr[2];
                $('.edu_accordion_container .chooseDate').datepicker('option', 'minDate', new Date(batchstart_date));
                $('.edu_accordion_container .chooseDate').datepicker('option', 'maxDate', new Date(batchend_date));
            }
        }
    }



    $("#b_startDate").datepicker({
        dateFormat: "dd-mm-yy",
        changeMonth: true,
        changeYear: true,
        onSelect: function(date) {
            var minDate = $(this).datepicker('getDate');
            $('.edu_accordion_container .chooseDate').datepicker('option', 'minDate', minDate);
            $('#b_endDate').datepicker('option', 'minDate', minDate);
        }
    });
    $("#mockPaperStartDate").datepicker({
        dateFormat: "dd-mm-yy",
        changeMonth: true,
        changeYear: true,
        onSelect: function(date) {
            var minDate = $(this).datepicker('getDate');
            $('.edu_accordion_container .mockPaperStartDate').datepicker('option', 'minDate', minDate);
            $('#b_endDate').datepicker('option', 'minDate', minDate);
        }
    });
    $('#b_endDate').datepicker({
        dateFormat: "dd-mm-yy",
        changeMonth: true,
        changeYear: true,
        onSelect: function(date) {
            var maxDate = $(this).datepicker('getDate');
            $('.edu_accordion_container .chooseDate').datepicker('option', 'maxDate', maxDate);
        }
    });

    $.magnificPopup.instance._onFocusIn = function(e) {

        if ($(e.target).hasClass('ui-datepicker-month')) {
            return true;
        }
        if ($(e.target).hasClass('ui-datepicker-year')) {
            return true;
        }
        $.magnificPopup.proto._onFocusIn.call(this, e);
    };

    //Accordian js
    $(document).on("click", ".edu_accord_parent > span", function() {
        if ($(this).hasClass("active")) {
            $(this).removeClass("active");
            $(this)
                .siblings(".edu_accordion_content")
                .slideUp(200);
            $(".edu_accord_parent > span .upDownI")
                .removeClass("fa-angle-down")
                .addClass("fa-angle-right");
        } else {
            $(".edu_accord_parent > span .upDownI")
                .removeClass("fa-angle-down")
                .addClass("fa-angle-right");
            $(this)
                .find(".upDownI")
                .removeClass("fa-angle-right")
                .addClass("fa-angle-down");
            $(".edu_accord_parent > span").removeClass("active");
            $(this).addClass("active");
            $(".edu_accordion_content").slideUp(200);
            $(this)
                .siblings(".edu_accordion_content")
                .slideDown(200);
        }
    });

    $('.AssignSubBatch').on('click', function() {
        $('.edu_accord_parent > span').removeClass("active");
        $('.edu_accord_parent > span')
            .siblings(".edu_accordion_content")
            .slideUp(200);

        var optionArr = $.parseJSON($('.subjectArrayDiv').html());
        var options = '<option value="">' + ltr_select_subject + '</option>';

        if (optionArr.length) {
            var i;
            for (i = 0; i < optionArr.length; ++i) {
                options += '<option value="' + optionArr[i]['id'] + '">' + optionArr[i]['subject_name'] + '</option>';
            }
        }

        var b_startTime = $('#b_startTime').val();
        var b_endTime = $('#b_endTime').val();
        var appendHtml = '<div class="edu_accord_parent"><span class="edu_accordion_header"><span class="subjects_name">' + ltr_subject + '</span><i><i class="fa fa-angle-right upDownI"></i><i class="fa fa-trash eb_removeacc removeAccSub"></i></i></span><div class="edu_accordion_content"><div class="row"><div class="col-lg-12 col-md-12 col-sm-12 col-12"><div class="form-group"><label>Subject <sup>*</sup></label><select class="edu_selectbox_with_search form-control require filter_subject" name="batch_subject[]" data-teacher="yes" data-placeholder="' + ltr_select_subject + '">' + options + '</select></div></div><div class="col-lg-6 col-md-12 col-sm-12 col-12"><div class="form-group"><label>' + ltr_chapters + ' <sup>*</sup></label><select class="edu_selectbox_with_search form-control require filter_chapter" multiple data-placeholder="' + ltr_select_chapter + '"><option value="">' + ltr_select_chapter + '</option></select></div></div><div class="col-lg-6 col-md-12 col-sm-12 col-12"><div class="form-group"><label>' + ltr_teacher + '<sup>*</sup></label><select class="edu_selectbox_with_search form-control require filter_teacher" name="batch_teacher[]" data-placeholder="' + ltr_select_teacher + '"><option value="">' + ltr_select_teacher + '</option></select></div></div></div>';

        $('.edu_accordion_container').append(appendHtml);

        $('.edu_accordion_container').find('.edu_accord_parent:last select').each(function() {
            $(this).select2({
                placeholder: $(this).attr("data-placeholder"),
                width: '100%'
            });
            $('.select2-search__field').css('width', '100%');
        });

        $('.edu_accordion_container').find('.edu_accord_parent:last edu_accord_parent > span').addClass("active").siblings(".edu_accordion_content").slideDown(200);

    
    });

    $('.AssignBatchHeading').on('click', function() {
        $('.edu_accord_parent > span').removeClass("active");
        $('.edu_accord_parent > span')
            .siblings(".edu_accordion_content")
            .slideUp(200);


        var appendHtml = '<div class="edu_accord_parent"><span class="edu_accordion_header"><span class="speci_heading">' + ltr_benefit + '</span> <i><i class="fa fa-angle-right upDownI"></i><i class="fa fa-trash eb_removeacc removeAccHeading"></i></i></span><div class="edu_accordion_content count_heading"><div class="row"><div class="col-lg-12 col-md-12 col-sm-12 col-12"><div class="form-group"><label>' + ltr_heading + '</label><input type="text" class="form-control"  placeholder="' + ltr_i_learn + '" name="batch_speci_heading[]" ><input value="" type="hidden" name="batch_speci_id[]"></div></div><div class="col-lg-12 col-md-12 col-sm-12 col-12"><div class="form-group"><label>' + ltr_fecherd + '</label><div class="batch_sub_heading"><div class="sub_input"><input type="text" class="form-control fecherd"  placeholder="' + ltr_fecherd + '" ><div class="eb_subhead_icon"><i class="fa fa-plus eb_add_sheading assSubHeading"></i><i class="fa fa-trash eb_rem_sheading removeSubHeading"></i></div></div></div></div></div></div></div></div>';
        $('.edu_accordion_container_heading').append(appendHtml);


    });

    $(document).on('click', '.assSubHeading', function() {
        var appendHtml = '<div class="sub_input"><input type="text" class="form-control fecherd"  placeholder="' + ltr_fecherd + '" ><div class="eb_subhead_icon"><i class="fa fa-plus eb_add_sheading assSubHeading"></i><i class="fa fa-trash eb_rem_sheading removeSubHeading"></i></div></div>';

        $(this).closest('.batch_sub_heading').append(appendHtml);


    });
    $(document).on('click', '.removeSubHeading', function() {
        if ($('.batch_sub_heading').closest('.sub_input').length == 1) {
            toastr.error(ltr_cant_msg);
            return false;
        } else {
            swal({
                    title: ltr_are_you_so_msg,
                    text: ltr_you_delete,
                    icon: "warning",
                    buttons: [ltr_cancel, ltr_ok],
                    dangerMode: true,
                })
                .then((willDelete) => {
                    if (willDelete) {

                        $(this).closest('.sub_input').remove();
                    }

                });
        }
    });

    $(document).on('click', '.removeAccHeading', function() {
        if ($('.edu_accordion_container_heading .edu_accord_parent').length == 1) {
            toastr.error(ltr_batch_spe_msg);
            return false;
        } else {
            swal({
                    title: ltr_are_you_so_msg,
                    text: ltr_you_delete,
                    icon: "warning",
                    buttons: [ltr_cancel, ltr_ok],
                    dangerMode: true,
                })
                .then((willDelete) => {
                    if (willDelete) {
                        if ($(this).attr('data-id') != '') {
                            $.ajax({
                                method: "POST",
                                url: base_url + "ajaxcall/deleteData",
                                data: { 'id': $(this).attr('data-id'), 'table': 'batch_fecherd' },
                                success: function(resp) {
                                    var resp = $.parseJSON(resp);
                                },
                            });
                        }
                        $(this).closest('.edu_accord_parent').remove();
                    }
                });
        }
    });

    function getTwentyFourHourTime(amPmString) {
        var d = new Date("1/1/2013 " + amPmString);
        return d.getHours() + ':' + d.getMinutes();
    }
    $(document).on('click', '.clockpicker-button-done', function() {
        var b_endTime = $('#b_endTime').val();
        var b_startTime = $('#b_startTime').val();
        var a_star = $('input[name="sub_start_time[]"]').val();
        var a_end = $('input[name="sub_end_time[]"]').val();

        if (a_star == '') {
            $('input[name="sub_start_time[]"]').val(b_startTime);

        }

        if (a_end == '') {
            $('input[name="sub_end_time[]"]').val(b_endTime);

        }


    });
    $(document).on('click', '.removeAccSub', function() {
        if ($('.edu_accordion_container .edu_accord_parent').length == 1) {
            toastr.error(ltr_cant_msg);
            return false;
        } else {
            swal({
                    title: ltr_are_you_so_msg,
                    text: ltr_you_delete,
                    icon: "warning",
                    buttons: [ltr_cancel, ltr_ok],
                    dangerMode: true,
                })
                .then((willDelete) => {
                    if (willDelete) {

                        $(this).closest('.edu_accord_parent').remove();
                    }

                });
        }
    });

    // Course list: open full-page editor (legacy modal path removed).
    $(document).on('click', '.add_course, .edit_course', function() {
        if ($(this).hasClass('add_course')) {
            window.location.href = base_url + 'admin/course-edit';
        } else {
            var _ecid = $(this).attr('data-id');
            window.location.href = base_url + 'admin/course-edit/' + (_ecid ? String(_ecid) : '');
        }
        return false;
    });

    $(document).on('click', '.add_blog,.edit_blog', function() {
        var parentDiv = $('#courseModal');
        if ($(this).hasClass('add_blog')) {
            parentDiv.find('#blogModalLabel').html(ltr_add_blog);
            parentDiv.find('#c_crsImg').addClass('require').closest('.form-group').find('label sup').removeClass('hide');
            parentDiv.find('.fileNameShow').html('');
            parentDiv.find('form').trigger('reset');
            parentDiv.find('input[name="image"]').addClass('require');
            parentDiv.find('input[name="image"]').removeClass('error');
            $(".summernote").summernote("code", '');
            parentDiv.find('.addEditBlog').attr('data-type', 'add');
        } else if ($(this).hasClass('edit_blog')) {
            parentDiv.find('#blogModalLabel').html(ltr_add_blog);
            parentDiv.find('#c_crsImg').addClass('require').closest('.form-group').find('label sup').removeClass('hide');
            parentDiv.find('.fileNameShow').html('');
            parentDiv.find('form').trigger('reset');
            parentDiv.find('.addEditBlog').attr('data-type', 'add');
            parentDiv.find('#blogTitle').val($(this).closest('tr').find('td:eq(3)').text());
            parentDiv.find('.fileNameShow').html($(this).attr('data-img'));
            parentDiv.find('#blog_id').val($(this).attr('data-id'));
            parentDiv.find('#c_crsImg').removeClass('require');
            $(".summernote").summernote("code", $('<div/>').html($(this).attr('data-des')));

            parentDiv.find('.addEditBlog').attr('data-type', 'edit');
        }
        $.magnificPopup.open({
            items: {
                src: '#courseModal',
            },
            type: 'inline'
        });
    });
    // upcoming exam
    $(document).on('click', '.edit_vacancy, .add_doubt_ask, .add_vacancy, .appointmentDate', function() {
        var parentDiv = $('#input_feilds_vacancy');
        if ($(this).hasClass('appointmentDate')) {
            var doubt_id = $(this).attr('data-id');
            parentDiv.find('#myModalLabel1').html(ltr_add_doubts_date_class);
            parentDiv.find('#c_crsImg').addClass('require').closest('.form-group').find('label sup').removeClass('hide');
            parentDiv.find('form').trigger('reset');
            parentDiv.find('#doubt_id').val(doubt_id);
            var userid = $(this).attr('data-userid');
            $('#user_id').val(userid);
            var batch_id = $(this).attr('data-batchid');
            $('#batch_id').val(batch_id);
            var doubtdate = $(this).attr('data-doubtdate');
            var doubtdes = $(this).attr('data-doubtdes');
            var doubttime = $(this).attr('data-doubttime');

            parentDiv.find('#doubts_date').val(doubtdate);
            parentDiv.find('#doubts_time').val(doubttime);
            parentDiv.find('#description').val(doubtdes);

            var batchstart_date = $(this).attr('data-startDate');
            var batchend_date = $(this).attr('data-endDate');

            parentDiv.find('#b_startDate').val(batchstart_date);
            parentDiv.find('#b_endDate').val(batchend_date);

            var startbatchDateArr = batchstart_date.split('-');
            var endbatchDateArr = batchend_date.split('-');

            var batchstart_date = startbatchDateArr[1] + '-' + startbatchDateArr[0] + '-' + startbatchDateArr[2];
            var batchend_date = endbatchDateArr[1] + '-' + endbatchDateArr[0] + '-' + endbatchDateArr[2];

            $('.chooseDate').datepicker('option', 'minDate', new Date(batchstart_date));
            $('.chooseDate').datepicker('option', 'maxDate', new Date(batchend_date));


        } else if ($(this).hasClass('add_doubt_ask')) {
            parentDiv.find('form').trigger('reset');
        } else if ($(this).hasClass('add_vacancy')) {
         
            parentDiv.find('#myModalLabel1').html(ltr_add_new_exam);
            parentDiv.find('#c_crsImg').addClass('require').closest('.form-group').find('label sup').removeClass('hide');
            parentDiv.find('.fileNameShow').html('');
            parentDiv.find('form').trigger('reset');
            parentDiv.find('.addNewVacancy').attr('data-type', 'add');
        } else {

            parentDiv.find('#myModalLabel1').html('Edit Exam');
            var tttt = $(this).closest('tr').find('td:eq(2)').find('a').attr('data-word');
            if (tttt != undefined) {
                parentDiv.find('#title').val(tttt);
            } else {
                parentDiv.find('#title').val($(this).closest('tr').find('td:eq(2)').text());
            }

            var ttt = $(this).closest('tr').find('td:eq(3)').find('a').attr('data-word');
            if (ttt != undefined) {
                parentDiv.find('#description').val(ttt);
            } else {
                parentDiv.find('#description').val($(this).closest('tr').find('td:eq(3)').text());
            }
            parentDiv.find('#start_date').val($(this).closest('tr').find('td:eq(4)').text());
            parentDiv.find('#last_date').val($(this).closest('tr').find('td:eq(5)').text());
            parentDiv.find('#mode').val($(this).closest('tr').find('td:eq(6)').text()).trigger('change');
            parentDiv.find('.fileNameShow').html($(this).attr('data-img'));
            parentDiv.find('.addNewVacancy').attr('data-type', 'edit');
            parentDiv.find('#vac_id').val($(this).attr('data-id'));
        }
        $.magnificPopup.open({
            items: {
                src: '#input_feilds_vacancy',
            },
            type: 'inline'
        });
    });

    $(document).on('click', '.MultiappointmentDate', function() {
        var parentDiv = $('#input_feilds_vacancy');

        parentDiv.find('#myModalLabel1').html(ltr_add_doubts_date_class);
        parentDiv.find('#c_crsImg').addClass('require').closest('.form-group').find('label sup').removeClass('hide');
        parentDiv.find('form').trigger('reset');
        parentDiv.find('#doubt_id').val("all");

        $('#user_id').val("all");




        $.magnificPopup.open({
            items: {
                src: '#input_feilds_vacancy',
            },
            type: 'inline'
        });
    });
    // Batch Js

    $(document).on('click', '.addEditCourse, .addEditBatch', function() {
        var formdata = new FormData($(this).closest('form')[0]);
        var type = $(this).attr('data-type');
        formdata.append('type', type)
        if ($(this).hasClass('addEditBatch')) {
            // toastr.error('Demo site not access');
            // return false;
            var url = base_url + "ajaxcall/addbatch";
            var modal_id = $('#batchModal');
            var name = 'Batch';
            var value = 0;
            var batchType = $("input[name='batchType']:checked").val();
            var batchPrice = $('#batchPrice').val();
            var batchOfferPrice = $('#batchOfferPrice').val();
            if (batchType == 2 && batchPrice == '') {
                $('#batchPrice').focus();
                toastr.error(ltr_batch_price_msg);
                return false;
            }

            if (batchPrice != '' && batchPrice != undefined) {
                var amount = batchPrice;
                $.ajax({
                    method: "POST",
                    url: base_url + "ajaxcall/convertCurrency",
                    data: { 'amount': amount },
                    success: function(resp) {
                        var resp = $.parseJSON(resp);
                        if (resp['status'] == '1') {
                            if (resp['convert'] < 1) {
                                $('#batchPrice').addClass('error').focus();
                                toastr.error(ltr_payment_msg);
                                return false;
                            }
                        }
                    }
                });
                //toastr.error(ltr_offer_price_msg);
            }

            if (batchOfferPrice != '' && batchOfferPrice != undefined) {
                var amount = batchOfferPrice;
                $.ajax({
                    method: "POST",
                    url: base_url + "ajaxcall/convertCurrency",
                    data: { 'amount': amount },
                    success: function(resp) {
                        var resp = $.parseJSON(resp);
                        console.log(resp['convert']);
                        if (resp['status'] == '1') {
                            if (resp['convert'] < 1) {
                                $('#batchOfferPrice').addClass('error').focus();
                                toastr.error(ltr_payment_msg);
                                return false;
                            }
                        }
                    }
                });
                //toastr.error(ltr_offer_price_msg);
            }


        } else {
            var url = base_url + "ajaxcall/addcourse";
            var modal_id = $('#courseModal');
            var name = 'Course';
            formdata.append('sell_online', $('#sell_online_course').is(':checked') ? '1' : '0');
            formdata.append('online_sale_price', $('#online_sale_price').val() || '0');
            formdata.append('price_regular', $('#price_regular').val() || '0');
            formdata.append('offer_delivery_online', $('#offer_delivery_online').is(':checked') ? '1' : '0');
            formdata.append('price_delivery_online', $('#price_delivery_online').val() || '0');
            formdata.append('offer_delivery_recording', $('#offer_delivery_recording').is(':checked') ? '1' : '0');
            formdata.append('price_delivery_recording', $('#price_delivery_recording').val() || '0');
            formdata.append('offer_hardcopy_books', $('#offer_hardcopy_books').is(':checked') ? '1' : '0');
            formdata.append('price_hardcopy_books', $('#price_hardcopy_books').val() || '0');
            formdata.append('offer_extra_validity', $('#offer_extra_validity').is(':checked') ? '1' : '0');
            formdata.append('price_extra_validity', $('#price_extra_validity').val() || '0');
            formdata.append('extra_validity_days', $('#extra_validity_days').val() || '0');
            formdata.append('extra_validity_label', $('#extra_validity_label').val() || '');
            // Storefront v2 catalog fields
            formdata.append('slug', $('#sf_slug').val() || '');
            formdata.append('is_published', $('#sf_is_published').val() || '1');
            formdata.append('mrp', $('#sf_mrp').val() || '');
            formdata.append('sale_price', $('#sf_sale_price').val() || '');
            formdata.append('short_description', $('#sf_short_description').val() || '');
            formdata.append('long_description', $('#sf_long_description').val() || '');
            formdata.append('seo_title', $('#sf_seo_title').val() || '');
            formdata.append('seo_description', $('#sf_seo_description').val() || '');
            formdata.append('seo_keywords', $('#sf_seo_keywords').val() || '');
            formdata.append('offer_extra_devices', $('#sf_offer_extra_devices').is(':checked') ? '1' : '0');
            formdata.append('extra_devices_count', $('#sf_extra_devices_count').val() || '0');
            formdata.append('price_extra_devices', $('#sf_price_extra_devices').val() || '0');
            var sfShip = [];
            $('.sf_ship_mode:checked').each(function () { sfShip.push($(this).val()); });
            $('#sf_book_shipping_modes').val(sfShip.join(','));
            formdata.append('book_shipping_modes', sfShip.join(','));
            // Serialize add-ons table to JSON.
            var addons = [];
            $('#sf_addons_tbody tr').each(function () {
                var $tr = $(this);
                var type = $tr.find('.sf_a_type').val();
                if (!type) return;
                addons.push({
                    type: type,
                    sku: $tr.find('.sf_a_sku').val() || '',
                    label: $tr.find('.sf_a_label').val() || '',
                    price: parseFloat($tr.find('.sf_a_price').val() || '0') || 0,
                    quantity: parseInt($tr.find('.sf_a_qty').val() || '0', 10) || 0,
                    meta: (function () {
                        var raw = $tr.find('.sf_a_meta').val() || '';
                        if (!raw) return null;
                        try { return JSON.parse(raw); } catch (e) { return raw; }
                    })(),
                    active: $tr.find('.sf_a_active').is(':checked') ? 1 : 0
                });
            });
            $('#sf_addons_json').val(JSON.stringify(addons));
            formdata.append('addons_json', JSON.stringify(addons));
        }

        var valid_check = validate_form($(this).closest('form'));

        if (valid_check == 'valid') {
            var $btn = $(this);
            var doCourseOrBatchAjax = function () {
                if ($btn.hasClass('addEditBatch')) {
                    var batchChapter = [];
                    $('select.filter_chapter').each(function() {
                        batchChapter.push($(this).val());
                        console.log($(this).val());
                    });
                    console.log(batchChapter);
                    formdata.append('batch_chapter', JSON.stringify(batchChapter));

                    var batchSubFecherd = [];
                    $('.count_heading').each(function() {
                        var arrayFecherd = [];
                        $(this).find('.fecherd').each(function() {
                            arrayFecherd.push($(this).val());
                        });
                        batchSubFecherd.push(arrayFecherd);
                    });

                    formdata.append('batch_sub_fecherd', JSON.stringify(batchSubFecherd));
                }

                $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
                $.ajax({
                    method: "POST",
                    url: url,
                    data: formdata,
                    processData: false,
                    contentType: false,
                    success: function(resp) {
                        var resp = $.parseJSON(resp);
                        if (resp['status'] == '1') {
                            toastr.success(resp['msg']);
                            if (resp['url']) {
                                window.location.href = resp['url'];
                            } else {
                                targetTableUrl = $('.server_datatable').attr('data-url');
                                dataTableObj.ajax.url(base_url + targetTableUrl).load();
                                modal_id.find('.mfp-close').trigger('click');
                            }
                        } else if (resp['status'] == '2') {
                            toastr.error(resp['msg']);
                        } else {
                            toastr.error(ltr_something_msg);
                        }
                        $('.edu_preloader').fadeOut();
                    },
                    error: function(xmlhttprequest, textstatus, message) {
                        if (textstatus === 'timeout') {
                            toastr.error(ltr_something_msg);
                            $('.edu_preloader').fadeOut();
                        }
                    }
                });
            };

            if ($btn.hasClass('addEditBatch')) {
                var startDate;
                var endDate;
                var bMode = $('input[name="batch_end_mode"]:checked').val();
                if (bMode === 'fixed') {
                    startDate = $('#b_startDate').val();
                    endDate = $('#b_endDate').val();
                    if (!endDate) {
                        toastr.error('End date is required.');
                        return false;
                    }
                } else {
                    var vmB = parseInt($('#validity_months').val(), 10) || 0;
                    if (vmB < 1) {
                        toastr.error('Enter validity in months (minimum 1).');
                        return false;
                    }
                    startDate = $('#b_startDate').val();
                    if (!startDate) {
                        toastr.error(ltr_end_date_msg);
                        return false;
                    }
                    var p0 = startDate.split('-');
                    var dB = new Date(parseInt(p0[2], 10), parseInt(p0[1], 10) - 1, parseInt(p0[0], 10));
                    dB.setMonth(dB.getMonth() + vmB);
                    endDate = ('0' + dB.getDate()).slice(-2) + '-' + ('0' + (dB.getMonth() + 1)).slice(-2) + '-' + dB.getFullYear();
                }
                var startDateArr = startDate.split('-');
                var endDateArr = endDate.split('-');
                startDate = startDateArr[1] + '-' + startDateArr[0] + '-' + startDateArr[2];
                endDate = endDateArr[1] + '-' + endDateArr[0] + '-' + endDateArr[2];
                if (new Date(endDate) <= new Date(startDate)) {
                    toastr.error(ltr_end_date_msg);
                    return false;
                }
                if ($('.edu_accordion_container .edu_accord_parent').length == 0) {
                    toastr.error(ltr_subject_msg);
                    return false;
                }
                doCourseOrBatchAjax();
            } else {
                // Course legacy modal: start/end/class size/time fields removed from DB/UI.
                doCourseOrBatchAjax();
            }
        }

    });

    $(document).on('keyup paste keypress Keydown', '#batchPrice, #batchOfferPrice', function(e) {
        var hval = $(this).val();
        $(this).attr('data-conv', hval);

    });

    // Student Js

    $('.find_student').on('click', function() {
        targetTableUrl = $('.server_datatable').attr('data-url');
        var user_batch = $('#user_batch').val();
        var params = {
            user_batch: Array.isArray(user_batch) ? user_batch.join(',') : (user_batch || '')
        };
        dataTableObj.ajax.url(base_url + targetTableUrl + '?' + $.param(params)).load();
        $('.create_ppr_popup').hide();
    });

    $('.search_studentsFind').on('click', function() {
        targetTableUrl = $('.server_datatable').attr('data-url');
        var id = $('.usersName').val();
        dataTableObj.ajax.url(base_url + targetTableUrl + '?id=' + id).load();
    });
    
 
    
    $(document).on('click', '.addNewStudent', function() {
        var formdata = new FormData($('#add_student_form')[0]);
        var type = $(this).attr('data-type');
        formdata.append('type', type)
    //   if(type=="edit"){
    //         toastr.error('test');
    //     	return false;
    //     }
        var valid_check = validate_form($(this).closest('form'));
        var student_name = $('#add_student_form input[name="name"]').val();

        if (valid_check == 'valid') {

            if (student_name.length >= 50) {
                toastr.error(ltr_characters_msg);
                $('#add_student_form input[name="name"]').addClass('error').focus();
                return false;
            } else {
                $('#add_student_form input[name="name"]').removeClass("error");
            }


            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/addNewStudent",
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        if (type == 'add') {
                            if (resp['enroll_id'] != '' && resp['password'] != '') {
                                $('#add_student_form').html('<div class="enrollmentDetails text-center"><p >' + ltr_password_student_msg + '<b> ' + student_name + '</b> is </p><h5 class="padderTop20">' + ltr_enrollment_id + ' : ' + resp['enroll_id'] + '</h5><h5 class="padderBottom20">' + ltr_password + ' : ' + resp['password'] + '</h5><a href="' + base_url + 'admin/add-student" class="btn btn-primary">' + ltr_add_another_student + '</a></div>');
                            }
                        } else {
                            setTimeout(function() {
                                window.location.href = base_url + 'admin/student-manage';
                                // location.reload();
                            }, 1000);
                        }
                    } else if (resp['status'] == '0') {
                        toastr.error(resp['msg']);
                    } else {
                        toastr.error(ltr_something_msg);
                    }
                    $('.edu_preloader').fadeOut();
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    // 	toastr.error(ltr_duplicate_email);
                    $('.edu_preloader').fadeOut();
                }
            });
        }

    });

    $(document).on('click', '.addEditBlog', function() {
        var formdata = new FormData($('#blogForm')[0]);
        var type = $(this).attr('data-type');
        formdata.append('type', type)
        var valid_check = validate_form($(this).closest('form'));
        targetTableUrl = $('.server_datatable').attr('data-url');
        if (valid_check == 'valid') {

            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/addBlog",
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        $('#courseModal').find('.mfp-close').trigger('click');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();
                    } else if (resp['status'] == '0') {
                        toastr.error(resp['msg']);
                        $('#courseModal').find('.mfp-close').trigger('click');
                    } else {
                        toastr.error(ltr_something_msg);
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

    $(document).on('change', '.changeStudBatch', function() {
        var batch_id = $(this).val();
        if (batch_id == '') {
            toastr.error(ltr_select_batch_msg);
        } else {
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/change_student_batch",
                data: { 'batch_id': batch_id, 'id': $(this).attr('data-id') },
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(ltr_changed_batch_msg);
                    } else {
                        toastr.error(ltr_something_msg);
                    }
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                }
            });
        }

    });

    $(document).on('click', '.changePassModal', function() {
        $('#changePassword .updateStudPassword').attr('data-id', $(this).attr('data-id'));
        $('#changePassword #newPass').val();
        $('#changePassword #confirmPass').val();
        $('#changePassword .modal-title').html(ltr_changed_password_for_msg + $(this).closest('tr').find('td:eq(1)').text());
        $.magnificPopup.open({
            items: {
                src: '#changePassword',
            },
            type: 'inline'
        });
    });

    $(document).on('click', '.updateStudPassword', function() {

        var valid_check = validate_form($(this).closest('form'));
        if (valid_check == 'valid') {
            if ($('#newPass').val() != $('#confirmPass').val()) {
                toastr.error(ltr_confirm_password_msg);
                $('#confirmPass').focus();
                $('#newPass').val('');
                $('#confirmPass').val('');
                return false;
            } else {
                $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
                $.ajax({
                    method: "POST",
                    url: base_url + "ajaxcall/update_student_pass",
                    data: { 'id': $(this).attr('data-id'), 'password': $('#newPass').val() },
                    success: function(resp) {
                        var resp = $.parseJSON(resp);
                        if (resp['status'] == '1') {
                            toastr.success(ltr_password_msg);
                            $('#changePassword').find('.mfp-close').trigger('click');
                            $('#newPass').val('');
                            $('#confirmPass').val('');
                        } else {
                            toastr.error(ltr_something_msg);
                        }
                        $('.edu_preloader').fadeOut();
                    },
                    error: function(resp) {
                        toastr.error(ltr_something_msg);
                        $('.edu_preloader').fadeOut();
                    }
                });
            }
        }
    });

    $(document).on('keypress', '.alphaField', function(e) {
        var key = e.keyCode;
        if (key >= 48 && key <= 57) {
            e.preventDefault();
        }
    });

    // subject js
    if ($(".addSubject").length) {
        //console.log();
        var input = document.getElementById("subjectName");
        input.addEventListener("keyup", function(event) {
            if (event.keyCode === 13) {
                event.preventDefault();
                $(".addSubject").trigger("click");
            }
        });
    }

    $(document).on('click', '.edit_SbjectChaptr,.addSubjctPop', function() {

        if ($(this).hasClass('addSubjctPop')) {
            $('#subjectName').val('').removeClass('error');
             $.magnificPopup.open({
                items: {
                    src: '#subjectsPopup',
                },
                type: 'inline'
            });
         }else{
             
             $('#subjectEditName').val($(this).closest('tr').find('td:eq(2)').text()).removeClass('error');
             $('.editSubject').attr('data-id', $(this).attr('data-id'));
             $.magnificPopup.open({
                items: {
                    src: '#subjectsEditPopup',
                },
                type: 'inline'
             });
        }
     });

    $(document).on('click', '.addSubject, .editSubject', function() {
        var inputfld = $(this).closest('form').find('input[type="text"]');
        var id = $(this).attr('data-id');
        // 		var TagReg = /[<>`;&=+/()|^%*+]/g;
        if (inputfld.val() == '') {
            toastr.error(ltr_subject_name_msg);
            inputfld.addClass('error').focus();
            return false;
            // 		}else if(TagReg.test(inputfld.val()) == true){
            // 			toastr.error(ltr_letters_characters_msg);
            // 			return false;
        } else {
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/add_subject",
                data: { 'name': inputfld.val(), 'id': id },
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        inputfld.val('');
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();
                        var no_data = $('.eac_page_re').html();
                        if (no_data != undefined) {
                            setTimeout(function() {
                                window.location.reload(true);
                            }, 500);
                        }
                        if (id != '') {
                            toastr.success(inputfld.val() + ltr_subject_updated_msg);
                            $('#subjectsEditPopup').find('.mfp-close').trigger('click');
                        } else {
                            toastr.success(inputfld.val() + ltr_subject_add_msg);
                            $('#subjectsPopup').find('.mfp-close').trigger('click');
                        }
                    } else if (resp['status'] == '2') {
                        toastr.error(ltr_subject_exists_msg);
                    } else {
                        toastr.error(ltr_something_msg);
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

    $(document).on('click', '.edit_Category,.addcatPop', function() {

        if ($(this).hasClass('addcatPop')) {
            $('#categoryName').val('').removeClass('error');
            $.magnificPopup.open({
                items: {
                    src: '#categoryPopup',
                },
                type: 'inline'
            });
        } else {
            $('#categoryEditName').val($(this).closest('tr').find('td:eq(2)').text()).removeClass('error');
            $('.editCategory').attr('data-id', $(this).attr('data-id'));
            $.magnificPopup.open({
                items: {
                    src: '#categoryEditPopup',
                },
                type: 'inline'
            });
        }
    });


    $(document).on('click', '.addCategory,.editCategory',function() {
        var inputfld = $(this).closest('form').find('input[type="text"]');
        var id = $(this).attr('data-id');
        var TagReg = /[<>`;&=+/()|^%*+]/g;
        if (inputfld.val() == '') {
            toastr.error(ltr_cat_name_msg);
            inputfld.addClass('error').focus();
            return false;
        } else if (TagReg.test(inputfld.val()) == true) {
            toastr.error(ltr_letters_characters_msg);
            return false;
        } else {
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/add_category",
                data: { 'name': inputfld.val(), 'id': id },
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        inputfld.val('');
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();
                        var no_data = $('.eac_page_re').html();
                        if (no_data != undefined) {
                            setTimeout(function() {
                                window.location.reload(true);
                            }, 500);
                        }
                        if (id != '') {
                            toastr.success(inputfld.val() + ltr_cat_updated_msg);
                            $('#categoryEditPopup').find('.mfp-close').trigger('click');
                        } else {
                            toastr.success(inputfld.val() + ltr_cat_add_msg);
                            $('#categoryPopup').find('.mfp-close').trigger('click');
                        }
                    }else if (resp['status'] == '2') {
                        toastr.error(ltr_cat_exists_msg);
                    }else {
                        toastr.error(ltr_something_msg);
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

    $(document).on('click', '.editsub_Category,.addsubcatPop', function() {

        if ($(this).hasClass('addsubcatPop')) {
            $('#subcategoryName').val('').removeClass('error');
          
        } else {
           
            $('#subcategoryEditName').val($(this).closest('tr').find('td:eq(3)').text()).removeClass('error');
            $('#categoryData').val($(this).attr('data-catid')).trigger('change');
            $('.editsubCategory').attr('data-id', $(this).attr('data-id'));
            $.magnificPopup.open({
                items: {
                    src: '#subcategoryEditPopup',
                },
                type: 'inline'
            });
        }
          $.magnificPopup.open({
                items: {
                    src: '#subcategoryPopup',
                },
                type: 'inline'
            });
    });

    $(document).on('click', '.addsubCategory, .editsubCategory', function() {

        var inputfld = $(this).closest('form').find('input[type="text"]');
        var cat_id = $(this).closest('form').find('select[name="category"]');
        var id = $(this).attr('data-id');
        var TagReg = /[<>`;&=+/()|^%*+]/g;
        if (inputfld.val() == '') {
            toastr.error(ltr_cat_name_msg);
            inputfld.addClass('error').focus();
            return false;
        } else if (TagReg.test(inputfld.val()) == true) {
            toastr.error(ltr_letters_characters_msg);
            return false;
        } else {
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/add_subcategory",
                data: { 'name': inputfld.val(), 'id': id, 'cat_id': cat_id.val() },
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        inputfld.val('');
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();
                        var no_data = $('.eac_page_re').html();
                        if (no_data != undefined) {
                            setTimeout(function() {
                                window.location.reload(true);
                            }, 500);
                        }
                        if (id != '') {
                            toastr.success(inputfld.val() + ltr_cat_updated_msg);
                            $('#subcategoryEditPopup').find('.mfp-close').trigger('click');
                        } else {
                            toastr.success(inputfld.val() + ltr_cat_add_msg);
                            $('#subcategoryPopup').find('.mfp-close').trigger('click');
                        }
                    } else if (resp['status'] == '2') {

                        toastr.error(ltr_cat_exists_msg);
                    } else {
                        toastr.error(ltr_something_msg);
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

    $(document).on('click', '.deleteSubject', function() {
	
        swal({
                title: ltr_are_you_so_msg,
                text: ltr_subject_delete_alert_msg,
                icon: "warning",
                buttons: [ltr_cancel, ltr_ok],
                dangerMode: true,
            })
            .then((willDelete) => {
                if (willDelete) {

                    $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
                    $.ajax({
                        method: "POST",
                        url: base_url + "ajaxcall/deleteSubjects",
                        data: { 'id': $(this).attr('data-id') },
                        success: function(resp) {
                            var resp = $.parseJSON(resp);
                            if (resp['status'] == '1') {
                                toastr.success(resp['msg']);
                                targetTableUrl = $('.server_datatable').attr('data-url');
                                dataTableObj.ajax.url(base_url + targetTableUrl).load();

                            } else {
                                toastr.error(ltr_something_msg);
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
    });

    $(document).on('click', '.addChapers, .editChapterName', function() {
        if ($(this).hasClass('editChapterName')) {
     
            $('#chapterEditPopup #chapterEditName').val('');
            var id = $(this).closest('.ChapterEditDltWrap').attr('data-id');
            var sid = $(this).closest('.ChapterEditDltWrap').attr('data-sid');

            $('.editChapterofSub').attr('data-sid', sid).attr('data-id', id);
            var ttt = $(this).closest('.ChapterEditDltWrap').attr('data-word');
            //alert(ttt);
            if (ttt != undefined) {
                $('#chapterEditPopup #chapterEditName').val(ttt);
            } else {
                $('#chapterEditPopup #chapterEditName').val($(this).closest('.chapter_wrap').text());
            }
            $('#chapterEditPopup .subject_name').html(ltr_subject + ': ' + $(this).closest('tr').find('td:eq(2)').text()).removeClass('error');

            $.magnificPopup.open({
                items: {
                    src: '#chapterEditPopup',
                },
                type: 'inline'
            });
        } else {
            $('.addChapterofSub').attr('data-sid', $(this).attr('data-id'));
            $('#chapterPopup .subject_name').html(ltr_subject + ': ' + $(this).closest('tr').find('td:eq(2)').text());
            $('#chapterPopup #chapterName').val('').removeClass('error');
            $.magnificPopup.open({
                items: {
                    src: '#chapterPopup',
                },
                type: 'inline'
            });
        }
    });

    $(document).on('click', '.charaViewPopupModel', function() {

        var word = $(this).attr('data-word');
        var title = $(this).attr('data-title');
        $('#charactersViewPopup #charaTitele').html(title);
        $('#charactersViewPopup .charactersViewResult').html(word);
        $.magnificPopup.open({
            items: {
                src: '#charactersViewPopup',
            },
            type: 'inline'
        });
    });
    $(document).on('click', '.addChapterofSub', function() {
        var inputfld = $(this).closest('form').find('textarea');
        var sid = $(this).attr('data-sid');
        // 		var TagReg = /[<>`;&=+/()|^%*+]/g;
        if (inputfld.val() == '') {
            toastr.error(ltr_atleast_chapter_msg);
            inputfld.focus().addClass('error');
            return false;
            // 		}else if(TagReg.test(inputfld.val()) == true){
            // 			toastr.error(ltr_letters_characters_msg);
            // 			return false;
        } else {
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/add_chapter",
                data: { 'name': inputfld.val(), 'sid': sid },
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        inputfld.val('');
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();

                        toastr.success(ltr_add_chapter_msg);
                        $('#chapterPopup').find('.mfp-close').trigger('click');
                    } else if (resp['status'] == '2') {
                        var char = resp['char'];
                        toastr.error(char + ' ' + ltr_exists_chapter_msg);
                    } else {
                        toastr.error(ltr_something_msg);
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

    $(document).on('click', '.editChapterofSub', function() {
        var inputfld = $('#chapterEditName');
        var sid = $(this).attr('data-sid');
        var id = $(this).attr('data-id');
        var TagReg = /[<>`;&=+/()|^%*+]/g;
        if (inputfld.val() == '') {
            toastr.error(ltr_chapter_name_msg);
            inputfld.focus();
            return false;
        } else if (TagReg.test(inputfld.val()) == true) {
            toastr.error(ltr_letters_characters_msg);
            return false;
        } else {
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/edit_chapter",
                data: { 'name': inputfld.val(), 'sid': sid, 'id': id },
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        inputfld.val('');
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();

                        toastr.success(ltr_chapter_updated_msg);
                        $('#chapterEditPopup').find('.mfp-close').trigger('click');
                    } else if (resp['status'] == '2') {
                        toastr.error(ltr_exists_chapter_msg);
                    } else {
                        toastr.error(ltr_something_msg);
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

    $(document).on('click', '.deleteChapterName', function() {
      
        swal({
                title: ltr_are_you_so_msg,
                text: ltr_chapter_delete_msg,
                icon: "warning",
                buttons: [ltr_cancel, ltr_ok],
                dangerMode: true,
            })
            .then((willDelete) => {
                if (willDelete) {

                    var id = $(this).closest('.ChapterEditDltWrap').attr('data-id');
                    var sid = $(this).closest('.ChapterEditDltWrap').attr('data-sid');
                    $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
                    $.ajax({
                        method: "POST",
                        url: base_url + "ajaxcall/deleteChapter",
                        data: { 'id': id, 'sid': sid },
                        success: function(resp) {
                            var resp = $.parseJSON(resp);
                            if (resp['status'] == '1') {
                                toastr.success(resp['msg']);
                                targetTableUrl = $('.server_datatable').attr('data-url');
                                dataTableObj.ajax.url(base_url + targetTableUrl).load();

                            } else {
                                toastr.error(ltr_something_msg);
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
    });

    //question js
    $(document).on('change', '.filter_subject', function() {
        var subject = $(this).val();

        if (subject != '') {
            if ($(this).hasClass('modalSubjectCls')) {

                get_chapter($('.filter_modal_chapter'), subject);

            } else if ($(this).attr('data-teacher') == 'yes') {
                get_chapter('filter_chapter', subject, 'filter_teacher', $(this));
                $(this).closest('.edu_accord_parent').find('.edu_accordion_header span.subjects_name').text($(this).find('option:selected').text());
            } else if ($(this).hasClass('video_subject')) {
                get_chapter($('.filter_chapter'), subject, '', '', $(this).attr('data-count'));
            } else {
                get_chapter($('.filter_chapter'), subject, '', '', $(this).attr('data-count'));
            }

        }
    });

    $(document).on('change', '.filter_batch', function() {

        var batch = $(this).val();
        if (batch != '') {
            if ($(this).hasClass('video_batch')) {
                get_teacher('filter_subject', batch, 'subject', $(this));

            } else if ($(this).hasClass('book_batch')) {
                console.log(batch);
                get_subject('filter_subject', batch, 'subject', $(this));
                console.log(batch);
            } else {

                if ($(this).attr('data-teacherbatch') == 'yes') {
                    var tid = $('.extra_class_batch').find('[name="teachr_id"]').val();
                    if (tid != '') {
                        get_teacher('filter_teacher', batch, tid, $(this));
                    } else {

                        get_teacher('filter_teacher', batch, 'yes', $(this));
                    }
                    $('.extra_class_batch').find('[name="teachr_id"]').val('');

                } else {
                    console.log($('.filter_chapter'));
                    //	get_chapter($('.filter_chapter'),subject,'','',$(this).attr('data-count'));
                }
            }
        }

    });

    $(document).on('change', '.video_batch', function() {

        var popup = $(this).closest('#add_video_popup');
        var batch = $(this).val();
        var subjectSelect = popup.find('.video_subject');
        var chapterSelect = popup.find('.filter_chapter');

        chapterSelect.html('<option value="">' + ltr_select_chapter + '</option>').trigger('change');

        // Normalize to array and filter out empty values
        if (!batch) batch = [];
        if (!Array.isArray(batch)) batch = [batch];
        batch = batch.filter(function(v) { return v && v !== ''; });

        if (batch.length === 0) {
            subjectSelect.html('<option value="">' + ltr_select_subject + '</option>').trigger('change');
            return;
        }

        subjectSelect.html('<option>' + ltr_loading_msg + ' ... </option>');

        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/get_subjects",
            // traditional:true ensures batch_id[] is sent correctly as PHP array
            traditional: true,
            data: { 'batch_id': batch },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                if (resp['status'] == '1') {
                    subjectSelect.html(resp['html']).trigger('change');
                } else {
                    subjectSelect.html('<option value="">' + ltr_select_subject + '</option>').trigger('change');
                    toastr.error(ltr_something_msg);
                }
            },
            error: function() {
                subjectSelect.html('<option value="">' + ltr_select_subject + '</option>').trigger('change');
                toastr.error(ltr_something_msg);
            }
        });

    });

    function get_subject(subject_cls, batchId, subject = '', _this, count = '') {
        if (subject_cls != '') {
            $('.' + subject_cls).html("<option> " + ltr_loading_msg + " ... </option>");
        }

        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/get_subjects",
            data: { 'batch_id': batchId },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                console.log(resp);
                if (resp['status'] == '1') {
                    if (subject != '') {
                        if (subject == "subject") {

                            $('.' + subject_cls).html(resp['html']);
                        } else {

                            $('.' + subject_cls).html(resp['html']);
                        }
                    }
                } else {
                    toastr.error(ltr_something_msg);
                }
            },
            error: function(msg) {
                toastr.error(ltr_something_msg);
            }
        });
    }

    function get_chapter(chapter_cls, subject, teacher = '', _this, count = '', batch_id = '') {
        if (teacher != '') {
            _this.closest('.edu_accord_parent').find('.' + chapter_cls).html("<option> " + ltr_loading_msg + " ... </option>");
            _this.closest('.edu_accord_parent').find('.' + teacher).html("<option> " + ltr_loading_msg + " ... </option>");
        } else {
            chapter_cls.html("<option> " + ltr_loading_msg + " ... </option>");
        }

        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/get_chapter",
            data: { 'subject': subject, 'teacher': teacher, 'count': count, 'batch_id': batch_id },
            success: function(resp) {
                var resp = $.parseJSON(resp);

                if (resp['status'] == '1') {
                    if (teacher != '') {
                        var $chapSelect = _this.closest('.edu_accord_parent').find('.' + chapter_cls);
                        var $teacherSelect = _this.closest('.edu_accord_parent').find('.' + teacher);
                        $chapSelect.html(resp['html']).val('').trigger('change');
                        $teacherSelect.html(resp['teacherHtml']).val('').trigger('change');
                    } else {
                        chapter_cls.html(resp['html']);

                    }
                } else {
                    toastr.error(ltr_something_msg);
                }
            },
            error: function(msg) {
                toastr.error(ltr_something_msg);
            }
        });
    }

    function get_teacher(teacher_cls, batchId, teacher = '', _this, count = '') {
        if (teacher_cls != '') {
            _this.closest('.extra_class_batch').find('.' + teacher_cls).html("<option> " + ltr_loading_msg + " ... </option>");
        }

        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/get_batch_teacher",
            data: { 'batchId': batchId, 'teacher': teacher, 'count': count },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                if (resp['status'] == '1') {
                    if (teacher != '') {
                        if (teacher == "subject") {

                            _this.closest('.video_lecture_batch').find('.' + teacher_cls).html(resp['teacherHtml']);
                        } else {

                            _this.closest('.extra_class_batch').find('.' + teacher_cls).html(resp['teacherHtml']);
                        }
                    }
                } else {
                    toastr.error(ltr_something_msg);
                }
            },
            error: function(msg) {
                toastr.error(ltr_something_msg);
            }
        });
    }

    $('.filter_question').on('click', function() {
        if ($('.filter_subject').val() == '') {
            toastr.error(ltr_select_subject_msg);
            return false;
        } else if ($('.filter_subject').val() == '' && $('.filter_chapter').val() != '') {
            toastr.error(ltr_select_subject_both_msg);
            return false;
        } else {
            targetTableUrl = $('.server_datatable').attr('data-url');
            var subject = $('.filter_subject').val();
            var chapter = $('.filter_chapter').val();
            dataTableObj.ajax.url(base_url + targetTableUrl + '?subject=' + subject + '&chapter=' + chapter).load();

        }
        $('.create_ppr_popup').hide();
    });

    $('.filter_by_word').on('click', function() {
        if ($('.filter_word').val() == '') {
            toastr.error(ltr_word_msg);
            return false;
        } else {
            targetTableUrl = $('.server_datatable').attr('data-url');
            var word = $('.filter_word').val();
            dataTableObj.ajax.url(base_url + targetTableUrl + '?word=' + word).load();

        }
    });

    $(document).on('click', '.addQuestionPopShow, .edit_question', function() {
        //CKEDITOR.remove('question');
        if (CKEDITOR.instances.question) CKEDITOR.instances.question.destroy();
        if ($(this).hasClass('addQuestionPopShow')) {

            $('.bulk_upload').removeClass("hide");
            $('#questionPopup').find('form').trigger('reset');
            $('#questionPopup').find('#questionPopupLabel').html('Add Question');
            $('#questionPopup').find('.add_Newquestion').attr('data-id', '').val('Add Question');
            $('#questionPopup').find('select[name="subject_id"]').val('').trigger('change');
            $('#questionPopup').find('select[name="chapter_id"]').html('').trigger('change');
        } else {
    
            $('.bulk_upload').addClass("hide");
            $('#questionPopup').find('#questionPopupLabel').html('Edit Question');
            $('#questionPopup').find('.add_Newquestion').attr('data-id', $(this).attr('data-id')).val('Update Question');
            $('#questionPopup').find('select[name="subject_id"]').val($(this).attr('data-sub')).trigger('change');
            var chapter = $(this).attr('data-chap');
            setTimeout(function() {
                $('#questionPopup').find('select[name="chapter_id"]').val(chapter).trigger('change');
            }, 500);
            var ttt = $(this).closest('tr').find('a').attr('data-word');
            if (ttt != undefined) {
                $('#questionPopup').find('[name="question"]').val(ttt);
            } else {
                $('#questionPopup').find('[name="question"]').val($(this).closest('tr').find('td:eq(2)').text());
            }
            $('#questionPopup').find('[value="' + $(this).closest('tr').find('td:eq(4)').text() + '"].ansRadioChck').prop('checked', 'checked');
            var optionTd = $(this).closest('tr').find('td:eq(3)');
            var i = 1;
            $('#questionPopup #question_options').find('input').each(function() {
                $(this).val(optionTd.find('span.option_' + i).text());
                i++;
            });
        }
        $.magnificPopup.open({
            items: {
                src: '#questionPopup',
            },
            type: 'inline'
        });
        CKEDITOR.replace('question', {
            extraPlugins: 'mathjax',
            mathJaxLib: 'https://cdnjs.cloudflare.com/ajax/libs/mathjax/2.7.4/MathJax.js?config=TeX-AMS_HTML',
        });

    });

    $(document).on('click', '.add_Newquestion', function() {
        var validchk = validate_form($(this).closest('form'));
        var value = CKEDITOR.instances['question'].getData();
        var option1 = CKEDITOR.instances['option1'].getData();
        var option2 = CKEDITOR.instances['option2'].getData();
        var option3 = CKEDITOR.instances['option3'].getData();
        var option4 = CKEDITOR.instances['option4'].getData();

        if (value == "") {
            toastr.error('Some required fields are missing.');
            return false;
        }
        if (option1 == "") {
            toastr.error('Some required fields are missing.');
            return false;
        }
        if (option2 == "") {
            toastr.error('Some required fields are missing.');
            return false;
        }
        if (option3 == "") {
            toastr.error('Some required fields are missing.');
            return false;
        }
        if (option4 == "") {
            toastr.error('Some required fields are missing.');
            return false;
        }

        if (validchk == 'valid') {
            if ($('input[type=radio].ansRadioChck:checked').length > 0) {
                var formdata = new FormData($(this).closest('form')[0]);
                formdata.append('question', value);
                var id = $(this).attr('data-id');
                formdata.append('question_id', id);
                formdata.append('option1', option1);
                formdata.append('option2', option2);
                formdata.append('option3', option3);
                formdata.append('option4', option4);

                $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
                $.ajax({
                    method: "POST",
                    url: base_url + "ajaxcall/add_question",
                    data: formdata,
                    processData: false,
                    contentType: false,
                    success: function(resp) {
                        console.log(resp);
                        var resp = $.parseJSON(resp);
                        $('.create_ppr_popup').hide();
                        $(".checkOneRow").prop("checked", false);
                        $(".checkAllAttendance").prop("checked", false);
                        if (resp['status'] == '1') {
                            toastr.success(resp['msg']);
                            setTimeout(function() {
                                window.location.href = resp['url'];
                            }, 500);
                            targetTableUrl = $('.server_datatable').attr('data-url');
                            dataTableObj.ajax.url(base_url + targetTableUrl).load();
                            var no_data = $('.eac_page_re').html();
                            if (no_data != undefined) {
                                setTimeout(function() {
                                    window.location.reload(true);
                                }, 500);
                            }

                        } else if (resp['status'] == '2') {
                            toastr.error(resp['msg']);

                        } else {
                            toastr.error(ltr_something_msg);
                        }
                        $('#questionPopup').find('.mfp-close').trigger('click');
                        $('.edu_preloader').fadeOut();
                    },
                    error: function(resp) {
                        toastr.error(ltr_something_msg);
                        $('.edu_preloader').fadeOut();
                    }
                });
            } else {
                toastr.error(ltr_answer_msg);
                return false;
            }
        }
    });

    //vacancy js

    $(document).on('click', '.addNewVacancy', function() {
        var validchk = validate_form($(this).closest('form'));
        if (validchk == 'valid') {
            var _this = $(this);

            if ($(this).attr('data-type') == 'add') {
                var aurl = "ajaxcall/add_vacancy";
            } else {
                var aurl = "ajaxcall/edit_vacancy";
            }
            var startDateArr = $('#start_date').val().split('-');
            var endDateArr = $('#last_date').val().split('-');
            var startDate = startDateArr[1] + '-' + startDateArr[0] + '-' + startDateArr[2];
            var endDate = endDateArr[1] + '-' + endDateArr[0] + '-' + endDateArr[2];

            if (new Date(endDate) <= new Date(startDate)) {
                toastr.error(ltr_start_date_greater_msg);
                return false;
            } else {
                var formdata = new FormData($(this).closest('form')[0]);
                $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
                $.ajax({
                    method: "POST",
                    url: base_url + aurl,
                    data: formdata,
                    processData: false,
                    contentType: false,
                    success: function(resp) {
                        var resp = $.parseJSON(resp);
                        if (resp['status'] == '1') {
                            toastr.success(resp['msg']);
                            targetTableUrl = $('.server_datatable').attr('data-url');
                            dataTableObj.ajax.url(base_url + targetTableUrl).load();
                            var no_data = $('.eac_page_re').html();
                            if (no_data != undefined) {
                                setTimeout(function() {
                                    window.location.reload(true);
                                }, 500);
                            }
                            $('#input_feilds_vacancy').find('.mfp-close').trigger('click');
                        } else {
                            toastr.error(ltr_something_msg);
                        }
                        $('.edu_preloader').fadeOut();
                    },
                    error: function(resp) {
                        toastr.error(ltr_something_msg);
                        $('.edu_preloader').fadeOut();
                    }
                });
            }
        }
    });

    $(document).on('click', '.showinPopData', function() {
        var _this = $(this);
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/showinPopData",
            data: { 'id': $(this).attr('data-id'), 'table': $(this).attr('data-table') },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                if (resp['status'] == '1') {
                    $('#view_vacancy_files #VacancyTitlePop').html('Files - ' + _this.closest('tr').find('td:eq(1)').text());
                    $('#view_vacancy_files #VacancyDataPop').html(resp['html']);
                    $('#view_vacancy_files').find('.mfp-close').trigger('click');
                    $.magnificPopup.open({
                        items: {
                            src: '#view_vacancy_files',
                        },
                        type: 'inline'
                    });
                } else {
                    toastr.error(ltr_something_msg);
                }
            },
            error: function(resp) {
                toastr.error(ltr_something_msg);
            }
        });
    });

    //video js
    $(document).on('click', '.viewVideo', function() {
        var src = parseVideo($(this).attr('data-url'), $(this).attr('data-type'));
        var description = $(this).attr("data-desc");
        if (description = '') {
            var desc = description;
        } else {
            desc = '';
        }
        // 		console.log(src);
        var html = '<div class="col-lg-12 col-md-12 col-sm-12 col-12"><iframe width="100%" width="500" height="350" src="' + src + '" frameborder="0" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe><span>' + desc + '</span></div>';
        $('#view_video_popup .videoIframeShow').html(html);
        $.magnificPopup.open({
            items: {
                src: '#view_video_popup',
            },
            type: 'inline'
        });
        $('#view_video_popup #viewVideoTopic').html($(this).closest('tr').find('td:eq(2)').text());
        $('#view_video_popup #viewVideoTitle').html($(this).closest('tr').find('td:eq(1)').text());
    });


    $('input[name=video_type]').on('change', function() {
        var video_type = $('input[name=video_type]:checked').val();
        if (video_type == "video") {
            $('.video_type_all').addClass("hide");
            $('.video_type_video').removeClass("hide");
            $('.video_type_video').find('input').addClass("require");
            $('.video_type_all').find('input').removeClass("require");

        } else {
            $('.video_type_video').addClass("hide");
            $('.video_type_all').removeClass("hide");
            $('.video_type_all').find('input').addClass("require");
            $('.video_type_video').find('input').removeClass("require");
        }

        $(".video_url").attr("data-valid", $('input[name=video_type]:checked').val());
    });
    $('input[name=payment_type]').on('change', function() {
        //alert($('input[name=video_type]:checked').val()); 
        if ($('input[name=payment_type]:checked').val() == 2) {
            $("input[name=paypal_client_id]").addClass("require");
            $("input[name=sandbox_accounts]").addClass("require");

        } else {
            $("input[name=razorpay_key_id]").addClass("require");
        }

    });



    $(document).on('click', '.addNewVideo', function() {

        var currentForm = $(this).closest('form');
        var validchk = validate_form(currentForm);
        var formdata = new FormData(currentForm[0]);
        // alert("ok");
        if (validchk == 'valid') {
            //console.log($('input[name=video_type]:checked').val());
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            formdata.append('title', $.trim($('.video_title').val()));
            // Support multiple selected batches: append each selected batch as `batch[]` so PHP receives an array
            var batchVal = currentForm.find('.video_batch').val();
            if (Array.isArray(batchVal)) {
                for (var bi = 0; bi < batchVal.length; bi++) {
                    formdata.append('batch[]', batchVal[bi]);
                }
            } else {
                formdata.append('batch[]', batchVal);
            }
            formdata.append('subject', $.trim(currentForm.find('select[name="subject"] option:selected').text()));
            formdata.append('topic', $.trim(currentForm.find('select[name="topic"] option:selected').text()));
            formdata.append('url', $.trim(currentForm.find('.video_url').val()));
            formdata.append('video_type', $.trim(currentForm.find('input[name=video_type]:checked').val()));
            formdata.append('preview_type', $.trim(currentForm.find('input[name=preview_type]').val()));
            if (typeof formdata.set === 'function') {
                formdata.set('id', $.trim(currentForm.find('input[name="id"]').val()));
            } else {
                formdata.append('id', $.trim(currentForm.find('input[name="id"]').val()));
            }

            $.ajax({
                xhr: function() {
                    var xhr = new window.XMLHttpRequest();
                    $('.progress').removeClass('hide');
                    xhr.upload.addEventListener("progress", function(evt) {
                        if (evt.lengthComputable) {
                            var percentComplete = ((evt.loaded / evt.total) * 100).toFixed(0);
                            $(".progress-bar").width(percentComplete + '%');
                            $(".progress-bar").html(percentComplete + '%');
                        }
                    }, false);
                    return xhr;
                },
                method: "POST",
                url: base_url + "ajaxcall/add_video",
                data: formdata,
                processData: false,
                contentType: false,
                beforeSend: function() {
                    $(".progress-bar").width('0%');
                    // $('#uploadStatus').html('<img src="'+base_url+'assets/images/loading.gif"/>');
                },
                error: function() {
                    $('#uploadStatus').html('<p style="color:#EA4335;">File upload failed, please try again.</p>');
                },

                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        resetVideoModalForm($('#add_video_popup'));
                        $('#uploadStatus').html('<p style="color:#28A74B;">File has uploaded successfully!</p>');
                        toastr.success(resp['msg']);

                        if ($(".progress-bar").html('100%')) {
                            setTimeout(function() {
                                window.location.reload();
                            }, 300);
                        }
                        // 		targetTableUrl = $('.server_datatable').attr('data-url');
                        // 		dataTableObj.ajax.url(base_url+targetTableUrl).load();
                        $('.pxn_amin form').find('form').trigger('reset');
                        var no_data = $('.eac_page_re').html();

                        if (no_data != undefined) {
                            setTimeout(function() {
                                window.location.reload();
                            }, 300);
                        }
                    } else {
                        toastr.error(ltr_something_msg);
                    }
                    // 	$('#add_video_popup').find('.mfp-close').trigger('click');
                    // 	$('.edu_preloader').fadeOut();
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    // $('.edu_preloader').fadeOut();
                }
            });
        }
    });

    $('.searchVideo').on('click', function() {
        targetTableUrl = $('.server_datatable').attr('data-url');
        var batch = $.trim($('#filter_video_batch').val() || '');
        var subject = $.trim($('#filter_video_subject').val() || '');
        var chapter = $.trim($('#filter_video_chapter').val() || '');
        var params = {
            batch: batch,
            subject: subject,
            chapter: chapter
        };
        dataTableObj.ajax.url(base_url + targetTableUrl + '?' + $.param(params)).load();
    });

    //Teacher js

    function teacher_edit(id, subject_id) {
        var id = id;
        //  alert(subject_id);
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/techaer_edit_new",
            data: { id: id },
            // processData: false,
            // contentType: false,
            success: function(resp) {
                var data = JSON.parse(resp);
                // var subject =JSON.parse(data[0]['teach_subject']);
                // alert(subject);
                $('#input_feilds_teacher').find('[name="teach_image"]').removeClass('require');
                $('#input_feilds_teacher').find('[name="teach_image"]').val('');
                $('#input_feilds_teacher').find('#PopupTitle').html(ltr_edit_teacher);
                $('#input_feilds_teacher').find('.addNewTeacher').attr('data-id', data[0]['id']).val(ltr_update_teacher);
                var ttt = $(this).closest('tr').find('td:eq(2)').find('a').attr('data-word');
                if (ttt != undefined) {
                    $('#input_feilds_teacher').find('[name="name"]').val(data[0]['name']);
                } else {
                    $('#input_feilds_teacher').find('[name="name"]').val(data[0]['name']);
                }

                $('#input_feilds_teacher').find('[name="email"]').val(data[0]['email']).attr('readonly', 'readonly');
                $('#input_feilds_teacher').find('[name="teach_education"]').val(data[0]['teach_education']);
                $('#input_feilds_teacher').find('[name="teach_gender"]').val(data[0]['teach_gender']).trigger('change');
                $('#input_feilds_teacher').find('[name="password"]').removeClass('require').closest('.form-group').find('label sup').addClass('hide');
                $('#input_feilds_teacher').find('[value="' + $(this).closest('tr').find('td:eq(4)').text() + '"].ansRadioChck').prop('checked', 'checked');
                $('#input_feilds_teacher').find('.fileNameShow').html(data[0]['teach_image']);
                // var subject = $(this).attr('data-subject');
                // alert(subject_id);
                $('[name="teach_subject[]"]').val(subject_id.split(",")).trigger('change');
            }
        });
    }

    //Teacher js
    // $(document).on('click', '.addTeacherPop, .edit_teacher', function() {
    //     if ($(this).hasClass('addTeacherPop')) {
    //         if (($('#input_feilds_teacher').find('[name="teach_image"]').hasClass('require')) == false) {
    //             $('#input_feilds_teacher').find('[name="teach_image"]').addClass('require');
    //         }
    //         $('#input_feilds_teacher').find('form').trigger('reset');
    //         $('#input_feilds_teacher').find('#PopupTitle').html(ltr_add_teacher);
    //         $('#input_feilds_teacher').find('[name="teach_image"]').val('');
    //         $('#input_feilds_teacher').find('.addNewTeacher').attr('data-id', '').val(ltr_add_teacher);
    //         $('#input_feilds_teacher').find('[name="password"]').addClass('require').closest('.form-group').find('label sup').removeClass('hide');
    //         $('#input_feilds_teacher').find('[name="email"]').removeAttr('readonly');
    //         $('#input_feilds_teacher').find('.fileNameShow').html('');
    //         $('#input_feilds_teacher [name="teach_subject[]"]').next("span.select2-container").find('.select2-selection__choice').remove();
    //         $('#input_feilds_teacher [name="teach_subject[]"]').select2({ placeholder: ltr_select_subject });
    //         $('#input_feilds_teacher').find('[name="teach_gender"]').val('').trigger('change');
    //     } else {
    //         var id = $(this).attr('data-id');
    //         var subject = $(this).attr('data-subject');
    //         teacher_edit(id, subject);
    //         // $('#input_feilds_teacher').find('[name="teach_image"]').removeClass('require');
    //         // $('#input_feilds_teacher').find('[name="teach_image"]').val('');
    //         // $('#input_feilds_teacher').find('#PopupTitle').html(ltr_edit_teacher);
    //         // $('#input_feilds_teacher').find('.addNewTeacher').attr('data-id', $(this).attr('data-id')).val(ltr_update_teacher);
    //         // var ttt = $(this).closest('tr').find('td:eq(2)').find('a').attr('data-word');
    //         // if (ttt != undefined) {
    //         //     $('#input_feilds_teacher').find('[name="name"]').val(ttt);
    //         // } else {
    //         //     $('#input_feilds_teacher').find('[name="name"]').val($(this).closest('tr').find('td:eq(2)').text());
    //         // }

    //         // $('#input_feilds_teacher').find('[name="email"]').val($(this).closest('tr').find('td:eq(3)').text()).attr('readonly', 'readonly');
    //         // $('#input_feilds_teacher').find('[name="teach_education"]').val($(this).closest('tr').find('td:eq(4)').text());
    //         // $('#input_feilds_teacher').find('[name="teach_gender"]').val($(this).closest('tr').find('td:eq(5)').text()).trigger('change');
    //         // $('#input_feilds_teacher').find('[name="password"]').removeClass('require').closest('.form-group').find('label sup').addClass('hide');
    //         // $('#input_feilds_teacher').find('[value="' + $(this).closest('tr').find('td:eq(4)').text() + '"].ansRadioChck').prop('checked', 'checked');
    //         // $('#input_feilds_teacher').find('.fileNameShow').html($(this).attr('data-img'));
    //         // var subject = $(this).attr('data-subject');
    //         // $('[name="teach_subject[]"]').val(subject.split(",")).trigger('change');

    //     }
    //     $.magnificPopup.open({
    //         items: {
    //             src: '#input_feilds_teacher',
    //         },
    //         type: 'inline'
    //     });
    // });
    $(document).on('click', '.addTeacherPop, .edit_teacher', function() {
        if ($(this).hasClass('addTeacherPop')) {
            if (($('#input_feilds_teacher').find('[name="teach_image"]').hasClass('require')) == false) {
                $('#input_feilds_teacher').find('[name="teach_image"]').addClass('require');
            }
            $('#input_feilds_teacher').find('form').trigger('reset');
            $('#input_feilds_teacher').find('#PopupTitle').html(ltr_add_teacher);
            $('#input_feilds_teacher').find('.addNewTeacher').attr('data-id', '').val(ltr_add_teacher);
            $('#input_feilds_teacher').find('[name="password"]').addClass('require').closest('.form-group').find('label sup').removeClass('hide');
            $('#input_feilds_teacher').find('[name="email"]').removeAttr('readonly');
            $('#input_feilds_teacher').find('.fileNameShow').html('');
            $('#input_feilds_teacher [name="teach_subject[]"]').next("span.select2-container").find('.select2-selection__choice').remove();
            $('#input_feilds_teacher [name="teach_subject[]"]').select2({ placeholder: ltr_select_subject });
            $('#input_feilds_teacher').find('[name="teach_gender"]').val('').trigger('change');
             
        } else {
       

            $('#input_feilds_teacher').find('[name="teach_image"]').removeClass('require');
            $('#input_feilds_teacher').find('#PopupTitle').html(ltr_edit_teacher);
            $('#input_feilds_teacher').find('.addNewTeacher').attr('data-id', $(this).attr('data-id')).val(ltr_update_teacher);

            var name = $(this).attr('data-name') || $(this).closest('tr').find('td:eq(2)').text();
            var email = $(this).attr('data-email') || $(this).closest('tr').find('td:eq(3)').text();
            var edu = $(this).attr('data-education') || $(this).closest('tr').find('td:eq(4)').text();
            var gender = $(this).attr('data-gender') || $(this).closest('tr').find('td:eq(5)').text();
            var subject = $(this).attr('data-subject') || '';
            var img = $(this).attr('data-img') || '';
            var access_json = $(this).attr('data-access') || '{}';

            $('#input_feilds_teacher').find('[name="name"]').val(name);
            $('#input_feilds_teacher').find('[name="email"]').val(email).attr('readonly', 'readonly');
            $('#input_feilds_teacher').find('[name="teach_education"]').val(edu);
            $('#input_feilds_teacher').find('[name="teach_gender"]').val(gender).trigger('change');
            $('#input_feilds_teacher').find('[name="password"]').removeClass('require').closest('.form-group').find('label sup').addClass('hide');
            $('#input_feilds_teacher').find('.fileNameShow').html(img);

            if (subject) {
                $('[name="teach_subject[]"]').val(subject.split(",")).trigger('change');
            } else {
                $('[name="teach_subject[]"]').val([]).trigger('change');
            }

            try {
                var acc = typeof access_json === 'string' ? JSON.parse(access_json) : access_json;
                $('#input_feilds_teacher').find('.adminAccessControlDiv input[type="checkbox"]').prop('checked', false);
                if (acc && typeof acc === 'object') {
                    $.each(acc, function(k, v) {
                        if (v == '1' || v == 1) {
                            $('#input_feilds_teacher').find('input[name="' + k + '"]').prop('checked', true);
                        }
                    });
                }
            } catch(e) {}

        }
        $.magnificPopup.open({
            items: {
                src: '#input_feilds_teacher',
            },
            type: 'inline'
        });
    });
    // $(document).on('click','.addTeacherPop, .edit_teacher',function(){
    // 	if($(this).hasClass('addTeacherPop')){
    // 	    if(($('#input_feilds_teacher').find('[name="teach_image"]').hasClass('require'))==false){
    // 	        $('#input_feilds_teacher').find('[name="teach_image"]').addClass('require');
    // 	    }
    // 		$('#input_feilds_teacher').find('form').trigger('reset');
    // 		$('#input_feilds_teacher').find('#PopupTitle').html(ltr_add_teacher);
    // 		 $('#input_feilds_teacher').find('[name="teach_image"]').val(''); 
    // 		$('#input_feilds_teacher').find('.addNewTeacher').attr('data-id','').val(ltr_add_teacher);
    // 		$('#input_feilds_teacher').find('[name="password"]').addClass('require').closest('.form-group').find('label sup').removeClass('hide');
    // 		$('#input_feilds_teacher').find('[name="email"]').removeAttr('readonly');
    // 		$('#input_feilds_teacher').find('.fileNameShow').html('');
    // 		$('#input_feilds_teacher [name="teach_subject[]"]').next("span.select2-container").find('.select2-selection__choice').remove();
    // 		$('#input_feilds_teacher [name="teach_subject[]"]').select2({placeholder: ltr_select_subject});
    // 		$('#input_feilds_teacher').find('[name="teach_gender"]').val('').trigger('change');
    // 	}else{
    // 	    $('#input_feilds_teacher').find('[name="teach_image"]').removeClass('require');
    // 	    $('#input_feilds_teacher').find('[name="teach_image"]').val(''); 
    // 		$('#input_feilds_teacher').find('#PopupTitle').html(ltr_edit_teacher);
    // 		$('#input_feilds_teacher').find('.addNewTeacher').attr('data-id',$(this).attr('data-id')).val(ltr_update_teacher);
    // 		var ttt = $(this).closest('tr').find('td:eq(2)').find('a').attr('data-word');
    // 		if(ttt != undefined){
    // 		    $('#input_feilds_teacher').find('[name="name"]').val(ttt);
    // 		}else{
    // 		    $('#input_feilds_teacher').find('[name="name"]').val($(this).closest('tr').find('td:eq(2)').text());
    // 		}

    // 		$('#input_feilds_teacher').find('[name="email"]').val($(this).closest('tr').find('td:eq(3)').text()).attr('readonly','readonly');
    // 		$('#input_feilds_teacher').find('[name="teach_education"]').val($(this).closest('tr').find('td:eq(4)').text());
    // 		$('#input_feilds_teacher').find('[name="teach_gender"]').val($(this).closest('tr').find('td:eq(5)').text()).trigger('change');
    // 		$('#input_feilds_teacher').find('[name="password"]').removeClass('require').closest('.form-group').find('label sup').addClass('hide');
    // 		$('#input_feilds_teacher').find('[value="'+$(this).closest('tr').find('td:eq(4)').text()+'"].ansRadioChck').prop('checked','checked');
    // 		$('#input_feilds_teacher').find('.fileNameShow').html($(this).attr('data-img'));
    // 		var subject = $(this).attr('data-subject');
    // 		$('[name="teach_subject[]"]').val(subject.split(",")).trigger('change');

    // 	}
    // 	$.magnificPopup.open({
    // 		items: {
    // 			src: '#input_feilds_teacher',
    // 		},
    // 		type: 'inline'
    // 	});
    // });

    $(document).on('click', '.addNewTeacher', function() {
        var validchk = validate_form($(this).closest('form'));
        if (validchk == 'valid') {
            var formdata = new FormData($(this).closest('form')[0]);
            var id = $(this).attr('data-id');
            formdata.append('teacher_id', id);
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/add_teacher",
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();
                        $('#input_feilds_teacher').find('[name="teach_image"]').removeClass('error');
                        var no_data = $('.eac_page_re').html();
                        if (no_data != undefined) {
                            setTimeout(function() {
                                window.location.reload(true);
                            }, 500);
                        }
                    } else if (resp['status'] == '2') {
                        toastr.error(resp['msg']);
                        $('.edu_preloader').fadeOut();
                        return false;
                    } else {
                        toastr.error(ltr_something_msg);
                        $('.edu_preloader').fadeOut();
                        return false;
                    }
                    $('.edu_preloader').fadeOut();
                    $('#input_feilds_teacher').find('.mfp-close').trigger('click');

                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    $('.edu_preloader').fadeOut();
                    return false;
                }
            });
        }
    });

    $(document).on('click', '.add_extaClassPop, .edit_extraclass', function() {
        if ($(this).hasClass('add_extaClassPop')) {
            $('#pxn_extra_class').find('form').trigger('reset');
            $('#pxn_extra_class').find('#PopupTitle').html(ltr_add_extra_class);
            $('#pxn_extra_class').find('.addNewExtraClss').attr('data-id', '').val(ltr_add_class);
            $('#pxn_extra_class').find('[name="teacher_id"]').val('').trigger('change');
            $('#pxn_extra_class').find('[name="batch_id[]"]').val('').trigger("change");

        } else {
       

            $('#pxn_extra_class').find('#PopupTitle').html(ltr_edit_extra_class);
            $('#pxn_extra_class').find('.addNewExtraClss').attr('data-id', $(this).attr('data-id')).val(ltr_update_class);
            $('#pxn_extra_class').find('[name="date"]').val($(this).closest('tr').find('td:eq(2)').text());
            var time = $(this).closest('tr').find('td:eq(3)').text().split('-');
            $('#pxn_extra_class').find('[name="start_time"]').val(time[0]);
            $('#pxn_extra_class').find('[name="end_time"]').val(time[1]);
            var ttt = $(this).closest('tr').find('td:eq(4)').find('a').attr('data-word');
            if (ttt != undefined) {
                $('#pxn_extra_class').find('[name="description"]').val(ttt);
            } else {
                $('#pxn_extra_class').find('[name="description"]').val($(this).closest('tr').find('td:eq(4)').text());
            }

            $('.extra_class_batch').find('[name="teachr_id"]').val($(this).attr('data-teacher'));
            //var vals =JSON.parse($(this).attr('data-batch'));
            $('#pxn_extra_class').find('[name="batch_id[]"]').val(JSON.parse($(this).attr('data-batch'))).trigger("change");
        }
        $.magnificPopup.open({
            items: {
                src: '#pxn_extra_class',
            },
            type: 'inline'
        });
    });

    $('.searchExtraClass').on('click', function() {
        targetTableUrl = $('.server_datatable').attr('data-url');
        var teacher = $.trim($('#teacherIdSrch').val());
        var status = $.trim($('#classStatus').val());
        dataTableObj.ajax.url(base_url + targetTableUrl + '?teacher=' + teacher + '&status=' + status).load();

    });

    function GetTodayDate() {
        var tdate = new Date();
        var dd = tdate.getDate(); //yields day
        var MM = tdate.getMonth(); //yields month
        var yyyy = tdate.getFullYear(); //yields year
        var currentDate = dd + "-" + (MM + 1) + "-" + yyyy;

        return currentDate;
    }
    $(document).on('click', '.addNewExtraClss', function() {
        var validchk = validate_form($(this).closest('form'));
        if (validchk == 'valid') {
            var formdata = new FormData($(this).closest('form')[0]);
            var id = $(this).attr('data-id');
            formdata.append('edit_id', id);

            var dateAr = $('#pxn_extra_class .chooseDate_extra').val().split('-');
            var newDate = dateAr[1] + '-' + dateAr[0] + '-' + dateAr[2];
            var CDate = new Date(newDate);
            var today = new Date();
            var addnew = dateAr[0] + '-' + dateAr[1] + '-' + dateAr[2];
            var tday = GetTodayDate();
            var start_time = $('[name="start_time"]').val();
            var end_time = $('[name="end_time"]').val();
            var currentdate = new Date();
            var datetime = currentdate.getHours() + ":" +
                currentdate.getMinutes();
            var st = getTwentyFourHourTime(start_time);
            var et = getTwentyFourHourTime(end_time);
            if (tday == addnew) {

                if (datetime > st || datetime > et) {
                    toastr.error(ltr_past_time_msg);
                    return false;
                }
            }
            if (st >= et) {
                toastr.error(ltr_end_greater_msg);
                return false;
            }

            today.setDate(today.getDate() - 1);
            if (CDate < today) {
                toastr.error(ltr_today_greater_msg);
                return false;
            } else {
                $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
                $.ajax({
                    method: "POST",
                    url: base_url + "ajaxcall/add_extracls",
                    data: formdata,
                    processData: false,
                    contentType: false,
                    success: function(resp) {
                        var resp = $.parseJSON(resp);
                        if (resp['status'] == '1') {
                            toastr.success(resp['msg']);
                            targetTableUrl = $('.server_datatable').attr('data-url');
                            dataTableObj.ajax.url(base_url + targetTableUrl).load();
                            var no_data = $('.eac_page_re').html();
                            if (no_data != undefined) {
                                setTimeout(function() {
                                    window.location.reload(true);
                                }, 500);
                            }
                        } else if (resp['status'] == '2') {
                            toastr.error(ltr_class_already_added_msg);
                            $('.edu_preloader').fadeOut();
                            return false;
                        } else if (resp['status'] == '3') {
                            toastr.error(ltr_valid_time_msg);
                            $('.edu_preloader').fadeOut();
                            return false;
                        } else {
                            toastr.error(ltr_something_msg);
                            $('.edu_preloader').fadeOut();
                            return false;
                        }
                        $('#pxn_extra_class').find('.mfp-close').trigger('click');
                        $('.edu_preloader').fadeOut();
                    },
                    error: function(resp) {
                        toastr.error(ltr_something_msg);
                        $('.edu_preloader').fadeOut();
                        return false;
                    }
                });
            }
        }
    });

    $('.searchPRevCls').on('click', function() {
        var date = $('.filter_date').val();
       
        if (date == '') {
            toastr.error(ltr_select_date_msg);
            $('.filter_date').focus()
            return false;
        } else {
            targetTableUrl = $('.server_datatable').attr('data-url');
            dataTableObj.ajax.url(base_url + targetTableUrl + '?date=' + date).load();

        }
    });

    $(document).on('click', '.extraClsCmplete', function() {
        var table = $(this).attr('data-table');
        if ($(this).prop('checked') == true) {
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/change_extraCls_status",
                data: { 'id': $(this).attr('data-id') },
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(ltr_status_msg);
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();

                    } else {
                        toastr.error(ltr_something_msg);
                    }
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                }
            });
        }
    });

    //exam js

    var AllQuesArray = [];

    $(document).on('click', '.checkAllTableRow', function() {
        $('.createDivWrapper').removeClass('hide');
        if ($(this).prop('checked') == true) {
            $(this).closest('table').find('.checkOneRow').prop('checked', true);
            $(this).closest('table').find('.checkOneRow:checked').each(function() {
                var value = $(this).val();
                if (AllQuesArray.indexOf(value) === -1) AllQuesArray.push(value);
                $('.create_ppr_popup').show();
            });
        } else {
            $(this).closest('table').find('.checkOneRow').prop('checked', false);
            $(this).closest('table').find('.checkOneRow').each(function() {
                var value = $(this).val();
                if ($(this).prop('checked') == false && AllQuesArray.indexOf(value) != -1) {
                    AllQuesArray = $.grep(AllQuesArray, function(value) {
                        return value != value;
                    });
                    $('.create_ppr_popup').hide();
                }
            });
        }
        $('.SelectedQuestionCount').html(AllQuesArray.length);
    });

    $(document).on('click', '.checkOneRow', function() {
        var value = $(this).val();
        $('.createDivWrapper').removeClass('hide');
        if ($(this).prop('checked') == true) {
            if (AllQuesArray.indexOf(value) === -1) AllQuesArray.push(value);
            $('.create_ppr_popup').show();
        } else {
            if ($(this).prop('checked') == false && AllQuesArray.indexOf(value) != -1) {
                AllQuesArray = $.grep(AllQuesArray, function(values) {
                    return values != value;
                });
                if (AllQuesArray.length == 0) {
                    $('.create_ppr_popup').hide();
                }

            }
        }
        $('.SelectedQuestionCount').html(AllQuesArray.length);
    });

    $(document).on('click', '.addQuestionLocalStorage', function() {
        AllQuesArray = [];
        $('.SelectedQuestionCount').html(AllQuesArray.length);
        $('.checkOneRow, .checkAllTableRow').prop('checked', false);
    });

    $('.showCreatePaperModal').on('click', function() {
        if ($.trim($('.SelectedQuestionCount').html()) == 0) {
            toastr.error(ltr_atleast_question_msg);
            return false;
        } else {
            $('#no_of_totalselected_que b').html(AllQuesArray.length);
            $('.quetionIdsArr').html(JSON.stringify(AllQuesArray));
            $('.totalQuestions').val(AllQuesArray.length);
            $.magnificPopup.open({
                items: {
                    src: '#createExamModal',
                },
                type: 'inline'
            });
        }
    });

    $(document).on('change', '.changePaperType', function() {
        if ($(this).val() == '1') {
            $('.mocktesthideshow').removeClass('hide');
            $('.mocktesthideshow .chooseDate').addClass('require');
            $('.mocktesthideshow .chooseTime').addClass('require');
        } else {
            $('.mocktesthideshow').addClass('hide');
            $('.mocktesthideshow .chooseDate').removeClass('require');
            $('.mocktesthideshow .chooseTime').removeClass('require');
        }
    });


    function GetTodayDate() {
       var tdate = new Date();
       var dd = tdate.getDate(); //yields day
       var MM = tdate.getMonth(); //yields month
       var yyyy = tdate.getFullYear(); //yields year
       var currentDate= dd + "-" +( MM+1) + "-" + yyyy;
    
       return currentDate;
    }
    function formatAMPM(date) {
      var hours = date.getHours();
      var minutes = date.getMinutes();
      var ampm = hours >= 12 ? 'PM' : 'AM';
      hours = hours % 12;
      hours = hours ? hours : 12; // the hour '0' should be '12'
      minutes = minutes < 10 ? '0'+minutes : minutes;
      var strTime = hours + ':' + minutes + ' ' + ampm;
      return strTime;
    }

    $(document).on('click', '.createFinalExamPaper', function() {
        var validchk = validate_form($(this).closest('form'));
        // if (GetTodayDate() >=  $('.mockPaperStartDate').val()) {
        //      toastr.error(`${$('.mockPaperStartDate').val()} is less than ${GetTodayDate()}`);
        //     return false;
        // }
        // if (formatAMPM(new Date) >= $('.chooseTime').val()) {
        //   toastr.error(`${$('.chooseTime').val()} is less than ${formatAMPM(new Date)}`);
        //   return false;
        // } 
        
     
        if (validchk == 'valid') {
            var formdata = new FormData($(this).closest('form')[0]);
            var question_ids = $.trim($('.quetionIdsArr').html());
            formdata.append('question_ids', question_ids);
            var secPayloadCreate = [];
            $('#examSectionsRowsCreateModal .exam-sec-row').each(function() {
                var c = parseInt($(this).find('.sec-count').val(), 10) || 0;
                if (c > 0) {
                    secPayloadCreate.push({
                        title: $(this).find('.sec-title').val() || '',
                        instruction: $(this).find('.sec-inst').val() || '',
                        count: c
                    });
                }
            });
            var qCountCreate = 0;
            try {
                var _qarr = JSON.parse(question_ids);
                if ($.isArray(_qarr)) {
                    qCountCreate = _qarr.length;
                }
            } catch (e1) {}
            if (!qCountCreate) {
                qCountCreate = parseInt($('#createExamModal .totalQuestions').val(), 10) || 0;
            }
            var sumCreate = 0;
            $.each(secPayloadCreate, function(_, r) { sumCreate += r.count; });
            if (secPayloadCreate.length && sumCreate !== qCountCreate) {
                toastr.error('Section question counts must equal the number of questions in the paper (' + qCountCreate + '). Current sum is ' + sumCreate + '.');
                return false;
            }
            formdata.append('sections_json', JSON.stringify(secPayloadCreate));
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/add_exam_paper",
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                data: formdata,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(resp) {
                    var jsonResp = resp;
                    if (typeof jsonResp === 'string') {
                        try {
                            jsonResp = $.parseJSON(jsonResp);
                        } catch (e) {
                            toastr.error('Unexpected server response.');
                            $('.edu_preloader').fadeOut();
                            return false;
                        }
                    }
                    if (jsonResp['status'] == '1') {
                        toastr.success(jsonResp['msg']);
                        setTimeout(function() {
                            window.location.href = jsonResp['url'];
                        }, 1000)
                    } else if (jsonResp['status'] == '2') {
                        toastr.error(jsonResp['msg']);
                        $('.edu_preloader').fadeOut();
                        return false;
                    } else {
                        toastr.error((jsonResp && jsonResp['msg']) ? jsonResp['msg'] : ltr_something_msg);
                        $('.edu_preloader').fadeOut();
                        return false;
                    }
                    $('#createExamModal').find('.mfp-close').trigger('click');
                    $('.edu_preloader').fadeOut();
                },
                error: function(xhr) {
                    var msg = ltr_something_msg;
                    if (xhr && xhr.responseJSON && xhr.responseJSON.msg) {
                        msg = xhr.responseJSON.msg;
                    }
                    toastr.error(msg);
                    $('.edu_preloader').fadeOut();
                    return false;
                }
            });
        }
    });

    $(document).on('change', '.modernMcqPaperType', function() {
        if ($(this).val() === '1') {
            $('.modernMcqMockFields').removeClass('hide');
            $('.modernMcqMockFields').find('input').addClass('require');
        } else {
            $('.modernMcqMockFields').addClass('hide');
            $('.modernMcqMockFields').find('input').removeClass('require');
        }
    });

    $(document).on('click', '.createModernMcqTest', function() {
        var form = $('#modernMcqCreatorForm');
        var topicVal = '';
        if ($('.modernMcqTopicSelect').length) {
            topicVal = String($('.modernMcqTopicSelect').val() || '').trim();
        }
        if (!topicVal || topicVal === '__add_new__') {
            toastr.error('Please select or create topic before creating test.');
            return false;
        }
        var validchk = validate_form(form);
        if (validchk !== 'valid') {
            return false;
        }
        var formdata = new FormData(form[0]);
        $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
        $.ajax({
            method: 'POST',
            url: base_url + 'ajaxcall/create_mcq_test_from_excel',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            data: formdata,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(resp) {
                var jsonResp = resp;
                if (typeof jsonResp === 'string') {
                    try {
                        jsonResp = $.parseJSON(jsonResp);
                    } catch (e) {
                        toastr.error('Unexpected server response.');
                        $('.edu_preloader').fadeOut();
                        return;
                    }
                }
                if (jsonResp.status == '1') {
                    toastr.success(jsonResp.msg);
                    form[0].reset();
                    $('#modernMcqCreatorForm').find('select, input, textarea').val('');
                    $('.modernMcqTopicSelect').html('<option value="">Select topic</option><option value="__add_new__">+ Add new topic...</option>').val('').trigger('change.select2');
                } else {
                    toastr.error(jsonResp.msg ? jsonResp.msg : ltr_something_msg);
                }
                $('.edu_preloader').fadeOut();
            },
            error: function(xhr) {
                var msg = ltr_something_msg;
                if (xhr && xhr.responseJSON && xhr.responseJSON.msg) {
                    msg = xhr.responseJSON.msg;
                }
                toastr.error(msg);
                $('.edu_preloader').fadeOut();
            }
        });
    });

    function nexeduEscapeHtml(str) {
        return $('<div/>').text(str == null ? '' : String(str)).html();
    }

    function nexeduTopScorersPopupHtml(topScorers, yourPct, yourRank) {
        var rows = '';
        var list = topScorers || [];
        if (!list.length) {
            rows = '<tr><td colspan="3" class="text-center text-muted">No rankings yet for this paper.</td></tr>';
        } else {
            list.forEach(function(r) {
                rows += '<tr><td>' + nexeduEscapeHtml(r.rank) + '</td><td>' + nexeduEscapeHtml(r.name) + '</td><td>' + nexeduEscapeHtml(r.percentage) + '%</td></tr>';
            });
        }
        var yours = '';
        if (yourPct !== undefined && yourPct !== null && yourPct !== '') {
            yours += '<p class="mb-1"><strong>Your score:</strong> ' + nexeduEscapeHtml(yourPct) + '%</p>';
        }
        if (yourRank !== undefined && yourRank !== null && yourRank !== '') {
            yours += '<p class="mb-2"><strong>Your rank:</strong> #' + nexeduEscapeHtml(yourRank) + '</p>';
        }
        return '<div class="edu_popup_inner" style="max-width:420px;"><h4 class="edu_sub_title mb-2">Top scorers</h4>' + yours + '<div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead><tr><th>#</th><th>Name</th><th>%</th></tr></thead><tbody>' + rows + '</tbody></table></div><p class="mt-3 mb-0 text-center"><button type="button" class="edu_admin_btn nexeduLeaderboardContinue">Continue</button></p></div>';
    }

    $(document).on('click', '.exam_leaderboard_btn', function() {
        var pid = $(this).attr('data-paper-id');
        var et = $(this).attr('data-exam-type');
        $.ajax({
            method: 'POST',
            url: base_url + 'ajaxcall/exam_leaderboard',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            data: { paper_id: pid, exam_type: et },
            success: function(resp) {
                var j = (typeof resp === 'object') ? resp : $.parseJSON(resp);
                if (j.status == '1' || j.status === 1) {
                    $.magnificPopup.open({
                        items: { src: '<div class="edu_popup_container">' + nexeduTopScorersPopupHtml(j.top_scorers, '', '') + '</div>', type: 'inline' }
                    });
                } else {
                    toastr.error(j.msg ? j.msg : ltr_something_msg);
                }
            },
            error: function() {
                toastr.error(ltr_something_msg);
            }
        });
    });

    window.downloadMcqTemplate = function() {
        window.location.href = base_url + 'ajaxcall/download_excel_template/mcq';
    };

    $('.filter_result_by_monyr').on('click', function() {
        if ($('.filter_month').val() == '') {
            toastr.error('Please select month.');
            return false;
        } else if ($('.filter_year').val() == '') {
            toastr.error(ltr_select_year_msg);
            return false;
        } else {
            targetTableUrl = $('.server_datatable').attr('data-url');
            var month = $('.filter_month').val();
            var year = $('.filter_year').val();
            dataTableObj.ajax.url(base_url + targetTableUrl + '?month=' + month + '&year=' + year).load();

        }
    });

    $('.filter_paper_by_name').on('click', function() {
        if ($('.filter_paper').val() == '' && $('.filter_batch').val() == '') {
            toastr.error(ltr_select_paper_msg);
            return false;
        } else {
            targetTableUrl = $('.server_datatable').attr('data-url');
            var paper = $('.filter_paper').val();
            var batch_id = $('.filter_batch').val();
            dataTableObj.ajax.url(base_url + targetTableUrl + '?paper=' + paper + '&batch_id=' + batch_id).load();

        }
    });

    if ($('.filter_paper').length || $('.filter_batch').length) {
        var searchParams = new URLSearchParams(window.location.search);
        var paperParam = searchParams.get('paper');
        var batchParam = searchParams.get('batch_id');
        if (paperParam !== null && $('.filter_paper').length) {
            $('.filter_paper').val(paperParam).trigger('change');
        }
        if (batchParam !== null && $('.filter_batch').length) {
            $('.filter_batch').val(batchParam).trigger('change');
        }
        if ((paperParam !== null && paperParam !== '') || (batchParam !== null && batchParam !== '')) {
            $('.filter_paper_by_name').trigger('click');
        }
    }

    //facility js
    $(document).on('click', '.edit_facility, .add_facility', function() {
        var parentDiv = $('#faciModal');
        if ($(this).hasClass('add_facility')) {
            parentDiv.find('#faciModalLabel').html(ltr_add_facility);
            parentDiv.find('form').trigger('reset');
            parentDiv.find('.addEditFacility').attr('data-id', '');
        } else {
            parentDiv.find('#faciModalLabel').html(ltr_edit_facility);
            parentDiv.find('input[name="title"]').val($(this).closest('tr').find('td:eq(2)').text());
            parentDiv.find('input[name="icon"]').val($(this).closest('tr').find('td:eq(3) i').attr('class'));
            var ttt = $(this).closest('tr').find('a').attr('data-word');
            if (ttt != undefined) {
                parentDiv.find('textarea[name="description"]').val(ttt);
            } else {
                parentDiv.find('textarea[name="description"]').val($(this).closest('tr').find('td:eq(4)').text());
            }
            parentDiv.find('.addEditFacility').attr('data-id', $(this).attr('data-id'));
        }
        $.magnificPopup.open({
            items: {
                src: '#faciModal',
            },
            type: 'inline'
        });
    });

    $(document).on('click', '.addEditFacility', function() {
        var validchk = validate_form($(this).closest('form'));
        if (validchk == 'valid') {
            var formdata = new FormData($(this).closest('form')[0]);
            var id = $(this).attr('data-id');
            formdata.append('edit_id', id);
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/add_facility",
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
                        $('.edu_preloader').fadeOut();
                        return false;
                    }
                    $('#faciModal').find('.mfp-close').trigger('click');
                    $('.edu_preloader').fadeOut();
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    $('.edu_preloader').fadeOut();
                    return false;
                }
            });
        }
    });

    //gallery js

    $(document).on('change', '.galleryType', function() {
        if ($(this).val() == 'Image') {
            $('.galleryImgFld').removeClass('hide').find('input').addClass('require');
            $('.galleryBannerLinkFld').removeClass('hide');
            $('.galleryVideoFld').addClass('hide').find('input').removeClass('require');
            $('.galleryVideofile').addClass('hide').find('input').removeClass('require');
            $('.galleryVideolink').addClass('hide').find('input').removeClass('require');
        } else {
            $('.galleryImgFld').addClass('hide').find('input').removeClass('require');
            $('.galleryBannerLinkFld').addClass('hide').find('input[name="banner_link"]').val('');
            $('.galleryVideoFld').removeClass('hide').find('input').addClass('require');
            $('.galleryVideofile').removeClass('hide').find('input').addClass('require');
        }
    });

    $(document).on('change', '.galleryTypefile', function() {
        if ($(this).val() == 'URL') {

            $('.galleryVideolink').removeClass('hide').find('input').addClass('require');
            $('.galleryVideofile').addClass('hide').find('input').removeClass('require');
        } else {
            $('.galleryVideolink').addClass('hide').find('input').removeClass('require');
            $('.galleryVideofile').removeClass('hide').find('input').addClass('require');

        }
    });
  $(document).on('click', '.addGalleryPop, .editVideoImgGalry', function() {
        var parentDiv = $('#add_image_video');
      
        if ($(this).hasClass('addGalleryPop')) {
            parentDiv.find('#myModalLabel1').html(ltr_add_image);
            parentDiv.find('form').trigger('reset');
            parentDiv.find('.addVideoImgGalry').val('add');
            parentDiv.find('#gallery_id').val('');
            parentDiv.find('.fileNameShow').html('');
            parentDiv.find('input[name="banner_link"]').val('');
            
        } else {
 
            parentDiv.find('#myModalLabel1').html(ltr_edit_image);
            parentDiv.find('.addVideoImgGalry').val('Edit');


            parentDiv.find('input[name="title"]').val($(this).closest('tr').find('td:eq(2)').text());
            var type = $(this).attr('data-type');
            parentDiv.find('.galleryType').val($(this).attr('data-type')).trigger('change');
            parentDiv.find('input[name="banner_link"]').val($(this).attr('data-link') || '');
            parentDiv.find('.video').removeClass('require');
            if (type == 'Image') {
                parentDiv.find('.Image').removeClass('require');
                parentDiv.find('.fileNameShow').html($(this).attr('data-img'));
            } else {
               
                var video = $(this).attr('data-video');
                if (video == null) {
                    parentDiv.find('.video').removeClass('require');
                    parentDiv.find('.galleryTypefile').val('URL').trigger('change');
                    parentDiv.find('input[name="video_url"]').val($(this).attr('data-url'));

                } else {
                    parentDiv.find('.fileNameShow').html($(this).attr('data-video'));
                }
                parentDiv.find('.editVideoImgGalry').attr('data-id', $(this).attr('data-id'));
            }

            //  parentDiv.find('.editVideoImgGalry').val($(this).attr('data-img'));

            $(".video_url").attr("data-valid", $(this).closest('tr').find('td:eq(4)').text());
            parentDiv.find('#gallery_id').val($(this).attr('data-id'));

        }
$.magnificPopup.open({
            items: {
                src: '#add_image_video',
            },
            type: 'inline'
        });
        
    });

//     $(document).on('click', '.addGalleryPop, .editVideoImgGalry', function() {
    
//         var parentDiv = $('#add_image_video');
//         var pxn_amin = $('.pxn_amin');
//         var pxn_amin = $('.pxn_amin');
      
//         if ($(this).hasClass('addGalleryPop')) {
//                         pxn_amin.trigger('reset');
//             parentDiv.find('#myModalLabel1').html(ltr_add_image);
//             parentDiv.find('.addVideoImgGalry').attr('data-id', 'add');
//             parentDiv.find('#gallery_id').val('');
//         } else {
//             parentDiv.find('#myModalLabel1').html(ltr_edit_image);
//             parentDiv.find('.addVideoImgGalry').val('Edit');


//             parentDiv.find('input[name="title"]').val($(this).closest('tr').find('td:eq(2)').text());
//             var type = $(this).attr('data-type');
//             parentDiv.find('.galleryType').val($(this).attr('data-type')).trigger('change');
//             parentDiv.find('.video').removeClass('require');
//             if (type == 'Image') {
//                 parentDiv.find('.Image').removeClass('require');
//                 parentDiv.find('.fileNameShow').html($(this).attr('data-img'));
//             } else {
               
//                 var video = $(this).attr('data-video');
//                 if (video == null) {
//                     parentDiv.find('.video').removeClass('require');
//                     parentDiv.find('.galleryTypefile').val('URL').trigger('change');
//                     parentDiv.find('input[name="video_url"]').val($(this).attr('data-url'));

//                 } else {
//                     parentDiv.find('.fileNameShow').html($(this).attr('data-video'));
//                 }
//                 parentDiv.find('.editVideoImgGalry').attr('data-id', $(this).attr('data-id'));
               
//             }

//             //  parentDiv.find('.editVideoImgGalry').val($(this).attr('data-img'));

//             $(".video_url").attr("data-valid", $(this).closest('tr').find('td:eq(4)').text());
//             parentDiv.find('#gallery_id').val($(this).attr('data-id'));

//         }
//   $.magnificPopup.open({
//             items: {
//                 src: '#add_image_video',
//             },
//             type: 'inline'
//         });
        
//     });


    $(document).on('click', '.addVideoImgGalry', function() {
      
        var validchk = validate_form($(this).closest('form'));
        var id = $('#gallery_id').val();

        if (validchk == 'valid') {
            var formdata = new FormData($(this).closest('form')[0]);
            formdata.append('id', id);

            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/add_gallery",
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();
                        var no_data = $('.eac_page_re').html();
                        if (no_data != undefined) {
                            setTimeout(function() {
                                window.location.reload(true);
                            }, 500);
                        }
                    } else if (resp['status'] == '2') {
                        toastr.error(resp['msg']);
                    } else {
                        toastr.error(ltr_something_msg);
                        $('.edu_preloader').fadeOut();
                        return false;
                    }
                    $('#add_image_video').find('.mfp-close').trigger('click');
                    $('.edu_preloader').fadeOut();
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    $('.edu_preloader').fadeOut();
                    return false;
                }
            });
        }
    });

    $(document).on('click', '.viewImage', function() {
        var src = base_url + $(this).attr('data-img');
        $('#view_image_popup img').attr('src', src);
        $.magnificPopup.open({
            items: {
                src: '#view_image_popup',
            },
            type: 'inline'
        });

        $('#view_image_popup #viewImgTitle').html($(this).closest('tr').find('td:eq(1)').text());
    });
 

    //homework js 
    var val_sub1 = '';
    $(document).on('click', '.add_homework, .edit_homework', function() {
        if ($(this).hasClass('add_homework')) {
            $('#homeworkPopup').find('form').trigger('reset');
            $('#homeworkPopup').find('#homeworkPopupLabel').html(ltr_add_assignment);
            $('#homeworkPopup').find('.addEditHomewrk').attr('data-id', '').val(ltr_add_assignment);
            $('#homeworkPopup').find('[name="subject_id"]').val('').trigger('change');
            $('#homeworkPopup').find('[name="batch_id"]').val('').trigger('change');
        } else {
           
            // var sub = $(this).attr('data-sub');
            let Subject = $(this).closest('tr').find('td:eq(3)').text();
            val_sub1 = $('#homeworkPopup [name="subject_id"]').find("option:contains('" + Subject + "')").val()
                // $('#homeworkPopup [name="subject_id"]').val(val_sub1).trigger('change');
                // alert(sub);
            var batch = $(this).attr('data-batch');
            $('#homeworkPopup').find('#homeworkPopupLabel').html(ltr_edit_assignment);
            $('#homeworkPopup').find('.addEditHomewrk').attr('data-id', $(this).attr('data-id')).val(ltr_update_assignment);
            //  $('#homeworkPopup').find('[name="subject_id"]').val(sub).trigger('change');
            $('#homeworkPopup').find('[name="batch_id"]').val(batch).trigger('change');
            $('#homeworkPopup').find('[name="description"]').val($(this).closest('tr').find('td:eq(5)').text());
            $('#homeworkPopup').find('[name="date"]').val($(this).closest('tr').find('td:eq(4)').text());
        }
        $.magnificPopup.open({
            items: {
                src: '#homeworkPopup',
            },
            type: 'inline'
        });
    });

    $(document).on('click', '.addEditHomewrk', function() {
        var validchk = validate_form($(this).closest('form'));
        var id = $(this).attr('data-id');
        if (validchk == 'valid') {
            var formdata = new FormData($(this).closest('form')[0]);
            formdata.append('edit_id', id);
            var dateAr = $('#homeworkPopup input[name="date"]').val().split('-');
            var newDate = dateAr[1] + '-' + dateAr[0] + '-' + dateAr[2];
            var HDate = new Date(newDate);
            var today = new Date();
            today.setDate(today.getDate() - 1);

            if (HDate < today) {
                toastr.error(ltr_today_greater_msg);
                return false;
            } else {
                $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
                $.ajax({
                    method: "POST",
                    url: base_url + "ajaxcall/add_homework",
                    data: formdata,
                    processData: false,
                    contentType: false,
                    success: function(resp) {
                        var resp = $.parseJSON(resp);
                        if (resp['status'] == '1') {
                            toastr.success(resp['msg']);
                            targetTableUrl = $('.server_datatable').attr('data-url');
                            dataTableObj.ajax.url(base_url + targetTableUrl).load();
                            var no_data = $('.eac_page_re').html();
                            if (no_data != undefined) {
                                setTimeout(function() {
                                    window.location.reload(true);
                                }, 500);
                            }
                        } else if (resp['status'] == '2') {
                            toastr.error(resp['msg']);
                        } else {
                            toastr.error(ltr_something_msg);
                            return false;
                        }
                        $('.edu_preloader').fadeOut();
                        $('#homeworkPopup').find('.mfp-close').trigger('click');
                    },
                    error: function(resp) {
                        toastr.error(ltr_something_msg);
                        $('.edu_preloader').fadeOut();
                        return false;
                    }
                });
            }
        }
    });

    $('.filter_homework').on('click', function() {
        if ($('.from_date').val() == '') {
            toastr.error(ltr_select_from_date_msg);
            return false;
        } else if ($('.to_date').val() == '') {
            toastr.error(ltr_select_to_date_msg);
            return false;
        } else {
            targetTableUrl = $('.server_datatable').attr('data-url');
            var from_date = $('.from_date').val();
            var to_date = $('.to_date').val();
            dataTableObj.ajax.url(base_url + targetTableUrl + '?from_date=' + from_date + '&to_date=' + to_date).load();

        }
    });
    $('.filter_doubts').on('click', function() {
        if ($('.filter_subject').val() == '') {
            toastr.error(ltr_select_from_date_msg);
            return false;
        } else {
            targetTableUrl = $('.server_datatable').attr('data-url');
            var subject = $('.filter_subject').val();

            dataTableObj.ajax.url(base_url + targetTableUrl + '?subject=' + subject).load();

        }
    });
    $('.filter_payment_history').on('click', function() {
        if ($('.from_date').val() == '') {
            toastr.error(ltr_select_from_date_msg);
            return false;
        } else if ($('.to_date').val() == '') {
            toastr.error(ltr_select_to_date_msg);
            return false;
        } else {
            targetTableUrl = $('.server_datatable').attr('data-url');
            var from_date = $('.from_date').val();
            var to_date = $('.to_date').val();
            dataTableObj.ajax.url(base_url + targetTableUrl + '?from_date=' + from_date + '&to_date=' + to_date).load();

        }
    });
    $('.filter_batchdetails, .filter_progress').on('click', function() {
        targetTableUrl = $('.server_datatable').attr('data-url');
        var subject = $('.slctSubject').val();
        var batch = $('.slctBatch').val();
        dataTableObj.ajax.url(base_url + targetTableUrl + '?subject=' + subject + '&batch=' + batch).load();

    });

    $('.filter_progress').on('click', function() {
        $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/get_progress",
            data: { 'batch': $('.slctBatch').val(), 'subject': $('.slctSubject').val(), 'teacher_id': $('#teacher_id').val() },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                console.log(resp);
                if (resp['status'] == '1') {
                    var config = {
                        type: 'pie',
                        data: {
                            datasets: [{
                                data: [
                                    resp['complete'],
                                    resp['pending']
                                ],
                                backgroundColor: [
                                    '#109618',
                                    '#ee0808'
                                ],
                            }],
                            labels: [
                                'Complete',
                                'Pending'
                            ]
                        },
                        options: {
                            responsive: true,
                            tooltips: {
                                enabled: false
                            }
                        }
                    };
                    $('#canvas-holder').html(''); // this is my <canvas> element
                    $('#canvas-holder').append('<canvas id="chart-area"><canvas>');
                    var ctx = document.getElementById('chart-area').getContext('2d');
                    window.myPie = new Chart(ctx, config);

                } else {
                    toastr.error(resp['msg']);
                    var config = {
                        type: 'pie',
                        data: {
                            datasets: [{
                                data: [
                                    resp['complete'],
                                    resp['pending']
                                ],
                                backgroundColor: [
                                    '#109618',
                                    '#ee0808'
                                ],
                            }],
                            labels: [
                                'Complete',
                                'Pending'
                            ]
                        },
                        options: {
                            responsive: true,
                            tooltips: {
                                enabled: false
                            }
                        }
                    };
                    $('#canvas-holder').html(''); // this is my <canvas> element
                    $('#canvas-holder').append('<canvas id="chart-area"><canvas>');
                    var ctx = document.getElementById('chart-area').getContext('2d');
                    window.myPie = new Chart(ctx, config);
                }
                $('.edu_preloader').fadeOut();
                $('#homeworkPopup').find('.mfp-close').trigger('click');
            },
            error: function(resp) {
                toastr.error(ltr_something_msg);
                $('.edu_preloader').fadeOut();
                return false;
            }
        });
    });

    $(document).on('click', '.edit_batchDetails', function() {
        if ($(this).attr('data-batchon') == 1) {
            toastr.error(ltr_batch_inactive_msg);
            $('.edu_preloader').fadeOut();
            return false;
        } else {
            var html = '<div class="col-lg-12 col-md-12 col-sm-12 col-12">';
            var indexes = $(this).attr('data-index');
            var i = 0;
            $(this).closest('tr').find('td:eq(7) p').each(function() {
                console.log($(this).attr('data-chapter'));
                if (indexes != '' && (indexes.indexOf($(this).attr('data-chapter')) != -1)) {
                    var checkbox = 'Complete';
                } else {
                    var checkbox = '<input type="checkbox" class="markChptrCmpl" data-id="' + $(this).attr('data-id') + '" data-chapter="' + $(this).attr('data-chapter') + '"> <label>' + ltr_mark_complete + '</label>';
                }
                html += '<div class="row chptrlistwrap"><div class="col-lg-6 col-md-6 col-sm-6 col-12"><label>' + $(this).text() + '</label></div> <div class="col-lg-6 col-md-6 col-sm-6 col-12">' + checkbox + '</div></div>';
                i++;
            });
            html += '</div>';
            $('#chapterModal').find('.chapter_wrapperDiv').html(html);
            $.magnificPopup.open({
                items: {
                    src: '#chapterModal',
                },
                type: 'inline'
            });
        }
    });

    $(document).on('click', '.markChptrCmpl', function() {
        if ($(this).prop('checked') == true) {
            var _this = $(this);
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/change_chapter_staus",
                data: { 'id': $(this).attr('data-id'), 'chapter': $(this).attr('data-chapter') },
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(ltr_status_msg);
                        _this.addClass('hide');
                        _this.next('label').replaceWith('<label>' + ltr_complete + '</label>');
                        $('#chapterModal').find('.mfp-close').trigger('click');
                        location.reload();
                    } else {
                        toastr.error(ltr_something_msg);
                    }
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                }
            });
        }
    });

    //profile js

    $('.changePassword').on('click', function() {
        var new_pass = $.trim($('#admin_new_pass').val());
        var rep_pass = $.trim($('#admin_rep_pass').val());
        var TagReg = /[<>`;&=+/()|^%*+]/g;

        if (new_pass == "") {
            toastr.error(ltr_all_fields_msg);
            return false;
        } else if (new_pass != rep_pass) {
            toastr.error(ltr_password_same_msg);
            return false;
        } else {
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/admin_change_password",
                data: { 'new_pass': new_pass },
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        $('#admin_new_pass').val('');
                        $('#admin_rep_pass').val('')
                    } else {
                        toastr.error(ltr_something_msg);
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

    $('.openPassFld').on('click', function() {
        if ($(this).hasClass('hidedfld')) {
            $('.passwordFields').slideDown();
            $(this).removeClass('hidedfld').addClass('showdfld').html(ltr_hide_password);
        } else {
            $('.passwordFields').slideUp();
            $(this).addClass('hidedfld').removeClass('showdfld').html(ltr_change_password);
        }
    });

    $(document).on('change', 'input[type="file"]', function(e) {
        if (e.target.files[0]) {
            var length = e.target.files.length - parseInt(1);
            if (length > 0) {
                var fileName = e.target.files[0].name + ' + ' + length + ' files';
            } else {
                var fileName = e.target.files[0].name;
            }
            $(this).parent().find('p.fileNameShow').html(fileName);
        }
    });

    $(document).on('click', '.view_large_image', function() {
        $('#stImgModal').find('img#std_img').attr('src', $(this).attr('src'));
        $.magnificPopup.open({
            items: {
                src: '#stImgModal',
            },
            type: 'inline'
        });
    });

    $('.updateTeachrStudProfile').on('click', function() {
        var TagReg = /[<>`;&=+/()|^%*+]/g;
        if ($('.username').val() == '') {
            toastr.error("Name can't be empty.");
            $('.username').addClass('error').focus()
            return false;
        } else if ($('.openPassFld').hasClass('showdfld') && $('#newPasswrd').val() == '') {
            toastr.error(ltr_new_password_msg);
            $('#newPasswrd').addClass('error').focus()
            return false;
        } else if ($('.openPassFld').hasClass('showdfld') && ($('#reNewPasswrd').val() != $('#newPasswrd').val())) {
            toastr.error(ltr_password_same_msg);
            $('#reNewPasswrd').addClass('error').focus()
            return false;
        } else {
            var formdata = new FormData($(this).closest('form')[0]);
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/update_teacher_profile",
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    $('.edu_preloader').fadeOut();
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        setTimeout(function() {
                            location.reload();
                        }, 500);
                    } else if (resp['status'] == '2') {
                        toastr.error(resp['msg']);
                    } else {
                        toastr.error(ltr_something_msg);
                    }
                },
                error: function(resp) {
                    $('.edu_preloader').fadeOut();
                    toastr.error(ltr_something_msg);
                }
            });
        }
    });

    /* Student Section Js */

    /** Question map / overview for MCQ papers loaded via get_paper_details */
    function nexeduInitExamQuestionOverview() {
        var $root = $('.showQuestionPaperWrapper');
        var $toggle = $root.find('#nexExamOverviewToggle');
        var $panel = $root.find('#nexExamOverviewPanel');
        if (!$toggle.length || !$panel.length) {
            return;
        }
        $toggle.off('click.nexOv').on('click.nexOv', function() {
            $panel.slideToggle(120);
        });
        function refreshBookmarkPills() {
            var $host = $root.find('#nexOverviewBookmarkPills');
            if (!$host.length) return;
            $host.empty();
            var hasAny = false;
            $root.find('.questionDesrpWrap').each(function() {
                var $q = $(this);
                if ($q.attr('data-bookmarked') === '1') {
                    hasAny = true;
                    var qn = $q.data('q');
                    var sec = $q.attr('data-section') || 'Questions';
                    $host.append('<button type="button" class="nex-q-pill bookmarked" data-q="' + qn + '" data-target="#exam-q-' + qn + '" data-section="' + sec.replace(/"/g, '&quot;') + '" aria-label="Go to bookmarked question ' + qn + '">' + qn + '</button>');
                }
            });
            if (!hasAny) {
                $host.append('<span class="text-muted small">No bookmarks yet.</span>');
            }
        }
        function filterOverviewBySection(sec) {
            var section = sec || '__all__';
            $root.find('#nexOverviewAllPills .nex-q-pill').each(function() {
                var mine = $(this).attr('data-section') || 'Questions';
                if (section === '__all__' || mine === section) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        }
        function syncAnsweredFromRadios() {
            $root.find('.nex-q-pill').removeClass('answered');
            $root.find('.questionDesrpWrap').each(function() {
                var $w = $(this);
                var qn = $w.data('q');
                if ($w.find('.questionOptionRad:checked').length) {
                    $root.find('.nex-q-pill[data-q="' + qn + '"]').addClass('answered');
                }
                if ($w.attr('data-bookmarked') === '1') {
                    $root.find('.nex-q-pill[data-q="' + qn + '"]').addClass('bookmarked');
                }
            });
        }
        $root.find('.nex-overview-tab').off('click.nexOvTab').on('click.nexOvTab', function() {
            var pane = $(this).attr('data-pane');
            $root.find('.nex-overview-tab').removeClass('active');
            $(this).addClass('active');
            $root.find('.nex-overview-pane').removeClass('active');
            $root.find('.nex-overview-pane[data-pane="' + pane + '"]').addClass('active');
        });
        $root.find('.nex-ov-sec-chip').off('click.nexOvSec').on('click.nexOvSec', function() {
            var sec = $(this).attr('data-section') || '__all__';
            $root.find('.nex-ov-sec-chip').removeClass('active');
            $(this).addClass('active');
            filterOverviewBySection(sec);
        });
        syncAnsweredFromRadios();
        refreshBookmarkPills();
        filterOverviewBySection('__all__');
        $root.find('.nex-q-pill').off('click.nexOv').on('click.nexOv', function() {
            var sel = $(this).data('target');
            var $t = $(sel);
            if ($t.length) {
                var top = $t.offset().top - 80;
                $('html, body').animate({ scrollTop: top > 0 ? top : 0 }, 280);
                $root.find('.nex-q-pill').removeClass('current');
                $(this).addClass('current');
            }
        });
        $root.find('.questionOptionRad').off('change.nexOv').on('change.nexOv', function() {
            var qn = $(this).closest('.questionDesrpWrap').data('q');
            $root.find('.nex-q-pill[data-q="' + qn + '"]').addClass('answered');
        });
        $root.find('.bookmarkQuestionBtn').off('click.nexBmk').on('click.nexBmk', function() {
            var $btn = $(this);
            var $q = $btn.closest('.questionDesrpWrap');
            var qn = $q.data('q');
            var on = $q.attr('data-bookmarked') === '1';
            if (on) {
                $q.attr('data-bookmarked', '0');
                $btn.removeClass('active').text('Bookmark');
                $root.find('.nex-q-pill[data-q="' + qn + '"]').removeClass('bookmarked');
            } else {
                $q.attr('data-bookmarked', '1');
                $btn.addClass('active').text('Bookmarked');
                $root.find('.nex-q-pill[data-q="' + qn + '"]').addClass('bookmarked');
            }
            refreshBookmarkPills();
        });
        $root.off('click.nexJump').on('click.nexJump', '#nexOverviewBookmarkPills .nex-q-pill, #nexOverviewAllPills .nex-q-pill', function() {
            var sel = $(this).attr('data-target');
            var $t = $(sel);
            if ($t.length) {
                var top = $t.offset().top - 80;
                $('html, body').animate({ scrollTop: top > 0 ? top : 0 }, 280);
                $root.find('.nex-q-pill').removeClass('current');
                $root.find('.nex-q-pill[data-q="' + $(this).attr('data-q') + '"]').addClass('current');
            }
        });
    }

    $('.selectPracticePaper').on('change', function() {
        if ($(this).val() != '') {
            $('.paperDescriptionDiv').find('.totalQuest').html($(this).find('option:selected').attr('data-ques'));
            $('.paperDescriptionDiv').find('.totalTime').html($(this).find('option:selected').attr('data-time'));
            $('.paperDescriptionDiv').find('.paperName').html($(this).find('option:selected').text());
            $('.paperDescriptionDiv').find('.continuePaper').attr('data-id', $(this).val());
            $('.paperDescriptionDiv').removeClass('hide');
        } else {
            $('.paperDescriptionDiv').addClass('hide');
        }
    });

    var timeInterval, totalTime, paper_type;

    $(document).on('click', '.continuePaper', function() {
        $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
        $.ajax({
            method: "POST",
            url: base_url + "front_ajax/get_paper_details",
            data: { 'id': $(this).attr('data-id'), 'paper_type': $(this).attr('data-type') },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                $('.edu_preloader').fadeOut()
                if (resp['status'] == '1') {

                    $('.showQuestionPaperWrapper').html(resp['html']);
                    nexeduInitExamQuestionOverview();
                    totalTime = resp['totalTime'] * 60;
                    paper_type = resp['paper_type'];
                    if (typeof MathJax !== 'undefined') { MathJax.Hub.Queue(["Typeset", MathJax.Hub]); }
                    var dt = new Date();
                    var time = dt.getHours() + ":" + dt.getMinutes();
                    if (typeof timeInterval !== 'undefined' && timeInterval) {
                        clearInterval(timeInterval);
                    }
                    setTimeout(function() {
                        var st = $('.question_paper_footer #start_time');
                        if (st.length) {
                            st.val(time);
                            timeInterval = setInterval(paper_count_down, 1000);
                        }
                    }, 100);
                } else {
                    if (typeof timeInterval !== 'undefined' && timeInterval) {
                        clearInterval(timeInterval);
                    }
                    toastr.error(resp['msg'] ? resp['msg'] : ltr_something_msg);
                }
            },
            error: function(resp) {
                $('.edu_preloader').fadeOut()
                toastr.error(ltr_something_msg);
            },
            complete: function(data) {
            }
        });
    });

    $(document).on('click', '.resetAnswer', function() {
        $(this).closest('.questionDesrpWrap').find('input[type="radio"]').prop('checked', false);
        var qn = $(this).closest('.questionDesrpWrap').data('q');
        if (qn !== undefined) {
            $('.showQuestionPaperWrapper .nex-q-pill[data-q="' + qn + '"]').removeClass('answered');
        }
        var count = $('.questionDesrpWrap .edu_question_options').find('input[type="radio"]:checked').length;
        $('.edu_question_options ol li label input:not(:checked)').parent().removeClass("selected");
        var total = $('.questionDesrpWrap').length;
        var remaining = parseInt(total) - parseInt(count);
        $('.remainingQuest').html(remaining);
    });

    function startTime() {
      const today = new Date();
      let h = today.getHours();
      let m = today.getMinutes();
      let s = today.getSeconds();
      var meridian = h >= 12 ? "PM" : "AM";
      h = h % 12;
      h = h ? h : 12;
      m = m < 10 ? "0" + m : m;
      s = s < 10 ? "0" + s : s;
      var strTime = h + ":" + m + ":" + s ;
     return strTime;
    //   document.getElementById('time').innerText = strTime;
    //   setTimeout(startTime, 1000);
    }
    $(document).on('click', '.submitPopupShow', function() {
        var dt = new Date();
        var time = dt.getHours() + ":" + dt.getMinutes() + ":" + dt.getSeconds();
        //alert(dt);
        var n = dt.toLocaleString([], { hour: '2-digit', minute: '2-digit' ,second :'2-digit'});
        $('.question_paper_footer #submit_time').val(startTime());
       
        $.magnificPopup.open({
            items: {
                src: '#submitPopup',
            },
            type: 'inline',
        });
    });

    $(document).on('click', '.PopupCancelBtn', function() {
        $('#submitPopup').find('.mfp-close').trigger('click');
    });
    $('#start_time').hide();
    $(document).on('click', '.SubmitPaperForm', function() {

        $('#submitPopup').find('.mfp-close').trigger('click');
        var stime = $('#start_time').attr('stime');
       
        $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
        var questionAttmp = {};

        $('.showQuestionPaperWrapper .questionDesrpWrap').each(function() {
            if ($(this).find('input[type="radio"]:checked').length) {
                var ques_id = $(this).attr('data-id');
                var ans = $(this).find('input[type="radio"]:checked').val();
                questionAttmp[ques_id] = ans;
            }
        });

        var formdata = new FormData($('.showQuestionPaperWrapper form')[0]);
        formdata.append('question_answer', JSON.stringify(questionAttmp));
        formdata.append('start_time', stime);
     
        $.ajax({
            method: "POST",
            url: base_url + "front_ajax/submit_paper",
            data: formdata,
            processData: false,
            contentType: false,
            success: function(resp) {
                var resp = $.parseJSON(resp);
                console.log(resp);
                $('.edu_preloader').fadeOut();
                if (resp['status'] == '1') {
                    toastr.success(resp['msg']);
                    var nextUrl = resp['url'];
                    var tops = resp.top_scorers;
                    if (tops && tops.length) {
                        $.magnificPopup.open({
                            items: { src: '<div class="edu_popup_container">' + nexeduTopScorersPopupHtml(tops, resp.your_percentage, resp.your_rank) + '</div>', type: 'inline' },
                            callbacks: {
                                close: function() {
                                    window.location.href = nextUrl;
                                }
                            }
                        });
                        $(document).off('click.nexLbContinue').on('click.nexLbContinue', '.nexeduLeaderboardContinue', function() {
                            $.magnificPopup.close();
                        });
                    } else {
                        window.location.href = nextUrl;
                    }
                } else if (resp['status'] == '2') {
                    toastr.success(resp['msg']);
                } else if (resp['status'] == '3') {
                    window.location.href = resp['url'];
                } else if (resp['status'] == '5'){
                    toastr.error(resp['msg']);
                } else if (resp['status'] == '4') {
                    toastr.error(resp['msg'] ? resp['msg'] : ltr_something_msg);
                }else{
                    toastr.error(ltr_something_msg);
                }
            },
            error: function(resp) {
                $('.edu_preloader').fadeOut();
                toastr.error(ltr_something_msg);
            }
        });
    });

    function paper_count_down() {
        totalTime = --totalTime;
        if (totalTime > 0) {
            update_time(totalTime);
        } else {
            clearInterval(timeInterval);
            update_time(totalTime);
            time_completed();
        }

    }

    function update_time(totalTime) {
        var hours = parseInt(totalTime / 3600) % 24;
        var minutes = parseInt(totalTime / 60) % 60;
        var seconds = totalTime % 60;

        var result = (hours < 10 ? "0" + hours : hours) + ":" + (minutes < 10 ? "0" + minutes : minutes) + ":" + (seconds < 10 ? "0" + seconds : seconds);

        $('#timer').html(result);
    }

    function time_completed() {
        $('.question_paper_wrapper').css('background', 'rgba(255, 110, 102, 0.19)');
       
        if (paper_type == 'mock') {
            clearInterval();
            var dt = new Date();
            var time = dt.getHours() + ":" + dt.getMinutes();
            $('.question_paper_footer #submit_time').val(time);
            $.magnificPopup.open({
                items: {
                    src: '#autoSubmitPopup',
                },
                type: 'inline',
                closeOnBgClick: false
            });
            $('#autoSubmitPopup .mfp-close').hide();
            $('#autoSubmitPopup .SubmitPaperForm').hide();
            $('#autoSubmitPopup .nomarginbtm').css('margin-bottom', '0');
            return false;
            setTimeout(function() {
                $('.SubmitPaperForm').trigger('click');
            }, 500);
        }else{
             $.magnificPopup.open({
                items: {
                    src: '#restartPracticePaper',
                },
                type: 'inline',
                closeOnBgClick: false
            });
        }
    }
    $(document).on('click','.restartPepar',function refreshPage(){
        window.location.reload();
    });
    if ($('.mockPaperTimerWrapper').length) {
        $('.mockPaperTimerWrapper').each(function() {
            var second = 1000,
                minute = second * 60,
                hour = minute * 60,
                day = hour * 24;
            var _this = $(this);
            var countDown = new Date(_this.find('.mock_actual_date').text()).getTime();

            //let countDown = new Date('Oct 13, 2018 03:00:00').getTime(),
            x = setInterval(function() {
                var now = new Date().getTime();
                distance = countDown - now;

                days_show = Math.floor(distance / (day));
                hr_show = Math.floor((distance % (day)) / (hour));
                min_show = Math.floor((distance % (hour)) / (minute));
                sec_show = Math.floor((distance % (minute)) / second);

                _this.find('.remain_days').text(((days_show < 10) ? '0' + days_show : days_show));
                _this.find('.remain_hours').text(((hr_show < 10) ? '0' + hr_show : hr_show));
                _this.find('.remain_minutes').text(((min_show < 10) ? '0' + min_show : min_show));
                _this.find('.remain_seconds').text(((sec_show < 10) ? '0' + sec_show : sec_show));

                //do something later when date is reached
                if (distance <= 0) {
                    _this.find(".mockPaperTimer").addClass('hide');
                    _this.find(".paperDescriptionDiv").removeClass('hide');
                }

            }, second);
        });
        setTimeout(function() {
            $('.mockPaperTimerWrapper .mockPaperTimer').removeClass('hide');
        }, 500);
    }

    $(document).on('click', '.questionOptionRad', function() {
        if ($(this).prop('checked') == true) {
            var count = $('.questionDesrpWrap .edu_question_options').find('input[type="radio"]:checked').length;
            var total = $('.questionDesrpWrap').length;
            var remaining = parseInt(total) - parseInt(count);
            $('.remainingQuest').html(remaining);
        }
    });

    /* Student Section Js */

    //common js

    //prevent to white space in begining
    // $(document).on('keypress','input,textarea',function(){
    // 	if(/^\s/.test($(this).val())){
    // 		return false;
    // 	}
    // });


    $(document).on('click', '.deleteData', function() {
        
        var t = $(this).attr('data-table');
        if (t == 'questions' || t == 'exams') {
            var cnf = ltr_all_test_record_msg;
        } else {
            var cnf = ltr_once_deleted_alert_msg;
        }
        swal({
                title: ltr_are_deleted_alert_msg,
                text: cnf,
                icon: "warning",
                buttons: [ltr_cancel, ltr_ok],
                dangerMode: true,
            })
            .then((willDelete) => {
                if (willDelete) {
                    var file = $(this).attr('data-file');
                    if (file != 'undefined' || file != '') {
                        file = file;
                    } else {
                        file = '';
                    }

                    $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
                    $.ajax({
                        method: "POST",
                        url: base_url + "ajaxcall/deleteData",
                        data: { 'id': $(this).attr('data-id'), 'table': $(this).attr('data-table'), 'file': file },
                        success: function(resp) {
                            var resp = $.parseJSON(resp);
                            if (resp['status'] == '1') {
                                toastr.success(resp['msg']);
                                targetTableUrl = $('.server_datatable').attr('data-url');
                                dataTableObj.ajax.url(base_url + targetTableUrl).load();

                            } else {
                                toastr.error(ltr_something_msg);
                            }
                            $('.edu_preloader').fadeOut();
                            $('.create_ppr_popup').hide();
                            $(".checkOneRow").prop("checked", false);
                            $(".checkAllAttendance").prop("checked", false);
                        },
                        error: function(resp) {
                            toastr.error(ltr_something_msg);
                            $('.edu_preloader').fadeOut();
                        }
                    });
                }
            });



    });

    $(document).on('click', '.deleteDataBlogComment', function() {
        
        var t = $(this).attr('data-table');
        if (t == 'questions' || t == 'exams') {
            var cnf = ltr_all_test_record_msg;
        } else {
            var cnf = ltr_once_deleted_alert_msg;
        }
        swal({
                title: ltr_are_deleted_alert_msg,
                text: cnf,
                icon: "warning",
                buttons: [ltr_cancel, ltr_ok],
                dangerMode: true,
            })
            .then((willDelete) => {
                if (willDelete) {
                    var file = $(this).attr('data-file');
                    if (file != 'undefined' || file != '') {
                        file = file;
                    } else {
                        file = '';
                    }

                    $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
                    $.ajax({
                        method: "POST",
                        url: base_url + "ajaxcall/deleteData",
                        data: { 'id': $(this).attr('data-id'), 'table': $(this).attr('data-table'), 'file': file },
                        success: function(resp) {
                            var resp = $.parseJSON(resp);
                            if (resp['status'] == '1') {
                                toastr.success(resp['msg']);
                                targetTableUrl = $('.server_datatable').attr('data-url');
                                dataTableObj.ajax.url(base_url + targetTableUrl).load();
                                location.reload();
                            } else {
                                toastr.error(ltr_something_msg);
                            }
                            $('.edu_preloader').fadeOut();
                            $('.create_ppr_popup').hide();
                            $(".checkOneRow").prop("checked", false);
                            $(".checkAllAttendance").prop("checked", false);
                        },
                        error: function(resp) {
                            toastr.error(ltr_something_msg);
                            $('.edu_preloader').fadeOut();
                        }
                    });
                }
            });



    });
    $(document).on('click', '.deleteDataNotice', function() {
        var _this = $(this);

        var cnf = ltr_once_deleted_alert_msg;

        swal({
                title: ltr_are_deleted_alert_msg,
                text: cnf,
                icon: "warning",
                buttons: [ltr_cancel, ltr_ok],
                dangerMode: true,
            })
            .then((willDelete) => {
                if (willDelete) {
                    var file = _this.attr('data-file');
                    if (typeof file === 'undefined' || file === '') {
                        file = '';
                    }

                    $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
                    $.ajax({
                        method: "POST",
                        url: base_url + "ajaxcall/deleteData",
                        data: { 'id': _this.attr('data-id'), 'table': _this.attr('data-table'), 'file': file },
                        success: function(resp) {
                            var resp = $.parseJSON(resp);
                            if (resp['status'] == '1') {
                                toastr.success(resp['msg']);
                                if ($.fn.DataTable && $.fn.DataTable.isDataTable(_this.closest('table')[0])) {
                                    _this.closest('table').DataTable().ajax.reload(null, false);
                                } else {
                                    _this.closest('tr').remove();
                                }

                            } else {
                                toastr.error(ltr_something_msg);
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



    });
    $(document).on('change', '.changeDropVal', function() {
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/change_dropdown_Value",
            data: { 'id': $(this).attr('data-id'), 'table': $(this).attr('data-table'), 'value': $(this).val(), 'column': $(this).attr('name') },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                if (resp['status'] == '1') {
                    toastr.success(ltr_updated_msg);
                } else {
                    toastr.error(ltr_something_msg);
                }
            },
            error: function(resp) {
                toastr.error(ltr_something_msg);
            }
        });
    });

    $(document).on('change', '.changeStatus', function() {
        var table = $(this).attr('data-table');
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/change_status",
            data: { 'id': $(this).attr('data-id'), 'table': $(this).attr('data-table'), 'status': $(this).val() },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                if (resp['status'] == '1') {
                    toastr.success(ltr_status_msg);
                    if (table == 'extra_classes') {
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();

                    }
                } else {
                    toastr.error(ltr_something_msg);
                }
            },
            error: function(resp) {
                toastr.error(ltr_something_msg);
            }
        });
    });

    $(document).on('click', '.changeStatusButton', function() {
        var table = $(this).attr('data-table');
        var status = $(this).attr('data-status');
        var data_tabel = $(this).attr('data-table');

        if ((data_tabel == 'questions') && (status != 1)) {
            swal({
                    title: ltr_alert_updated_msg,
                    text: ltr_all_test_record_msg,
                    icon: "warning",
                    buttons: [ltr_cancel, ltr_ok],
                    dangerMode: true,
                })
                .then((willDelete) => {
                    if (willDelete) {

                        $.ajax({
                            method: "POST",
                            url: base_url + "ajaxcall/change_status",
                            data: { 'id': $(this).attr('data-id'), 'table': $(this).attr('data-table'), 'status': $(this).attr('data-status') },
                            success: function(resp) {
                                var resp = $.parseJSON(resp);
                                if (resp['status'] == '1') {
                                    toastr.success(ltr_status_msg);
                                    targetTableUrl = $('.server_datatable').attr('data-url');
                                    dataTableObj.ajax.url(base_url + targetTableUrl).load();

                                } else {
                                    toastr.error(ltr_something_msg);
                                }
                                $('.create_ppr_popup').hide();
                                $(".checkOneRow").prop("checked", false);
                                $(".checkAllAttendance").prop("checked", false);
                            },
                            error: function(resp) {
                                toastr.error(ltr_something_msg);
                            }
                        });

                    }
                });
        } else {
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/change_status",
                data: { 'id': $(this).attr('data-id'), 'table': $(this).attr('data-table'), 'status': $(this).attr('data-status') },
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(ltr_status_msg);
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();

                    } else {
                        toastr.error(ltr_something_msg);
                    }
                    $('.create_ppr_popup').hide();
                    $(".checkOneRow").prop("checked", false);
                    $(".checkAllAttendance").prop("checked", false);
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                }
            });
        }

    });
    $(document).on('change', '.changeCategory', function() {
        var table = $(this).attr('data-table');
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/change_category",
            data: { 'id': $(this).attr('data-id'), 'table': $(this).attr('data-table'), 'category': $(this).val() },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                if (resp['status'] == '1') {
                    toastr.success(ltr_category_changed_msg);
                    if (table == 'extra_classes') {
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();

                    }
                } else {
                    toastr.error(ltr_something_msg);
                }
            },
            error: function(resp) {
                toastr.error(ltr_something_msg);
            }
        });
    });

    $('.cnfmlogOutBtn').on('click', function() {
        $.magnificPopup.open({
            items: {
                src: '#logoutPopup',
            },
            type: 'inline'
        });
    });

    $('.logOutBtn, .logoutBtnCncl').on('click', function() {
        if ($(this).hasClass('logOutBtn')) {
            window.location.href = base_url + "front_ajax/logout";
        }
        $('#logoutPopup').find('.mfp-close').trigger('click');
    });

    $('.dobpicker').on('change', function() {
        var mybirthdate = $(this).val();
        var mybirthdate_arr = mybirthdate.split('-');
        var dat = new Date();
        var curday = dat.getDate();
        var curmon = dat.getMonth() + 1;
        var curyear = dat.getFullYear();
        var calday = mybirthdate_arr[0];
        var calmon = mybirthdate_arr[1];
        var calyear = mybirthdate_arr[2];
        var curd = new Date(curyear, curmon - 1, curday);
        var cald = new Date(calyear, calmon - 1, calday);
        var diff =
            Date.UTC(curyear, curmon, curday, 0, 0, 0) - Date.UTC(calyear, calmon, calday, 0, 0, 0);
        var dife = datediff(curd, cald);
        if (dife[0] == 0 && dife[1] == 0 && curmon != calmon) {
            var dayss = parseInt(dife[2]) + parseInt(2);
            $('#age_year').val(dife[0] + ' years');
            $('#age_month').val(dife[1] + ' months');
            $('#age_day').val(dayss + ' days');
        } else if (dife[0] < 0 || dife[1] < 0) {
            toastr.error(ltr_invalid_birth_msg, 'Date Error');
            return false;
        } else {
            $('#age_year').val(dife[0] + ' years');
            $('#age_month').val(dife[1] + ' months');
            $('#age_day').val(dife[2] + ' days');
        }
    });

    function datediff(date1, date2) {
        var y1 = date1.getFullYear(),
            m1 = date1.getMonth(),
            d1 = date1.getDate(),
            y2 = date2.getFullYear(),
            m2 = date2.getMonth(),
            d2 = date2.getDate();
        if (d1 < d2) {
            m1--;
            d1 += DaysInMonth(y2, m2);
        }
        if (m1 < m2) {
            y1--;
            m1 += 12;
        }
        return [y1 - y2, m1 - m2, d1 - d2];
    }

    function DaysInMonth(Y, M) {
        with(new Date(Y, M, 1, 12)) {
            setDate(0);
            return getDate();
        }
    }

    function validate_form(target) {
        var check = 'valid';
        target.find('input , textarea , select').each(function() {
            var email = /^([\w-]+(?:\.[\w-]+)*)@((?:[\w-]+\.)*\w[\w-]{0,66})\.([a-z]{2,6}(?:\.[a-z]{2})?)$/;
            var url = /(http|ftp|https):\/\/[\w-]+(\.[\w-]+)+([\w.,@?^=%&amp;:\/~+#-]*[\w@?^=%&amp;\/~+#-])?/;
            var websiteUrl = /^(?:http(s)?:\/\/)?[\w.-]+(?:\.[\w\.-]+)+[\w\-\._~:/?#[\]@!\$&'\(\)\*\+,;=.]+$/;
            var image = /\.(jpe?g|gif|png|PNG|SVG|svg|JPE?G)$/;
            var images = /\.(jpe?g|png|PNG|JPE?G)$/;
            var video = /\.(flv|avi|mov|mpg|wmv|m4v|mp4|mp3|wma|3gp)$/;
            var mobile = /((?:\+|00)[17](?: |\-)?|(?:\+|00)[1-9]\d{0,2}(?: |\-)?|(?:\+|00)1\-\d{3}(?: |\-)?)?(0\d|\([0-9]{3}\)|[1-9]{0,3})(?:((?: |\-)[0-9]{2}){4}|((?:[0-9]{2}){4})|((?: |\-)[0-9]{3}(?: |\-)[0-9]{4})|([0-9]{7}))/;
            var facebook = /^(https?:\/\/)?(www\.)?facebook.com\/[a-zA-Z0-9(\.\?)?]/;
            var twitter = /^(https?:\/\/)?(www\.)?twitter.com\/[a-zA-Z0-9(\.\?)?]/;
            var google_plus = /^(https?:\/\/)?(www\.)?plus.google.com\/[a-zA-Z0-9(\.\?)?]/;
            var number = /^[\s()+-]*([0-9][\s()+-]*){1,20}$/;
            var password = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[$@$!%*?&#])[A-Za-z\d$@$!%*?&#]{8,}$/;
            var pdfimage = /\.(pdf|PDF)$/;
            var float_num = /^[-+]?[0-9]+\.[0-9]+$/;
            var youtube = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|\&v=|\?v=)([^#\&\?]*).*/;
            var vimeo = /^.*((http|https)?:\/\/(www\.)?vimeo.com\/(?:channels\/(?:\w+\/)?|groups\/([^\/]*)\/videos\/|)(\d+)(?:|\/\?)).*/;
            var TagReg = /[<>`;&=+/()|^%*+]/g;
            var text_only = /^[a-zA-Z ]*$/g;

            var dropbox = /^(http:\/\/www\.|https:\/\/www\.|http:\/\/|https:\/\/)?([a-z0-9]+([\-\.]dropboxusercontent)|dropbox)\.[a-z]{2,5}(:[0-9]{1,5})?(\/.*)?$/;
            var embed = /embed/g;
            var excel = /\.(xlsx)$/;
            if ($(this).hasClass('require')) {

                if ((typeof $(this).val() == 'object' && isEmpty($(this).val()) == true) || (typeof $(this).val() != 'object' && $(this).val().trim() == '')) {
                    toastr.error('Some required fields are missing.');
                    $(this).addClass('error').focus();
                    if ($('.edu_accord_parent').length)
                        $(this).closest('.edu_accord_parent').addClass('error');
                    check = 'novalid';
                    return false;
                } else {
                    $(this).removeClass('error');
                    if ($('.edu_accord_parent').length)
                        $(this).closest('.edu_accord_parent').removeClass('error');
                    check = 'valid';
                }
            }

            if ((typeof $(this).val() == 'object' && isEmpty($(this).val()) == true) || (typeof $(this).val() != 'object' && $(this).val().trim() != '')) {
                var valid = $(this).attr('data-valid');
                if (typeof valid != 'undefined') {
                    if (!eval(valid).test($(this).val().trim())) {
                        $(this).addClass('error').focus();
                        toastr.error($(this).attr('data-error'));
                        check = 'novalid';
                        return false;
                    } else {
                        $(this).removeClass('error');
                        check = 'valid';
                    }
                }
            }

        });
        return check;
    }

    function isEmpty(obj) {
        for (var key in obj) {
            if (obj.hasOwnProperty(key))
                return false;
        }
        return true;
    }

    function parseVideoold(url) {
        url.match(/(http:|https:|)\/\/(player.|www.)?(vimeo\.com|youtu(be\.com|\.be|be\.googleapis\.com))\/(video\/|embed\/|watch\?v=|v\/)?([A-Za-z0-9._%-]*)(\&\S+)?/);
        if (RegExp.$3.indexOf('youtu') > -1) {
            var YregEx = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|\&v=|\?v=)([^#\&\?]*).*/;
            var Ymatch = url.match(YregEx);
            if (Ymatch != null && Ymatch[0].indexOf('youtu') > -1) {
                var src = 'https://www.youtube-nocookie.com/embed/' + Ymatch[2];
            }
        } else if (RegExp.$3.indexOf('vimeo') > -1) {
            var src = 'https://player.vimeo.com/video/' + RegExp.$6;
        } else {
            var src = url;
        }
        return src;
    }

    function parseVideo(url, type) {
        if (type == "youtube") {
            var YregEx = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|\&v=|\?v=)([^#\&\?]*).*/;
            var Ymatch = url.match(YregEx);
            if (Ymatch != null && Ymatch[0].indexOf('youtu') > -1) {
                var src = 'https://www.youtube-nocookie.com/embed/' + Ymatch[2];
            }
        } else if (type == "vimeo") {
            url.match(/(http:|https:|)\/\/(player.|www.)?(vimeo\.com|youtu(be\.com|\.be|be\.googleapis\.com))\/(video\/|embed\/|watch\?v=|v\/)?([A-Za-z0-9._%-]*)(\&\S+)?/);
            var src = 'https://player.vimeo.com/video/' + RegExp.$6;
        } else if (type == "dropbox") {
            var src = url.replace("dropbox.com", "dl.dropboxusercontent.com");
        } else if (type == "drive") {
            var src = url.replace("view?usp=sharing", "preview");
        } else {
            var src = url;
        }
        return src;

    }
    $(document).on('click', '.apply_leave_btn', function() {
        var validchk = validate_form($(this).closest('form'));
        if (validchk == 'valid') {
            var startDateArr = $('.from_date').val().split('-');
            var endDateArr = $('.to_date').val().split('-');
            var startDate = startDateArr[1] + '-' + startDateArr[0] + '-' + startDateArr[2];
            var endDate = endDateArr[1] + '-' + endDateArr[0] + '-' + endDateArr[2];

            if (new Date(endDate) <= new Date(startDate)) {
                toastr.error(ltr_to_greater_msg);
                return false;
            } else {
                $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
                $.ajax({
                    method: "POST",
                    url: base_url + "ajaxcall/apply_leave",
                    data: { 'from_date': $.trim($('.from_date').val()), 'to_date': $.trim($('.to_date').val()), 'subject': $.trim($('#leave_sub').val()), 'leave_msg': $.trim($('#leave_msg').val()) },
                    success: function(resp) {
                        var resp = $.parseJSON(resp);
                        if (resp['status'] == '1') {
                            toastr.success(resp['msg']);
                            targetTableUrl = $('.server_datatable').attr('data-url');
                            dataTableObj.ajax.url(base_url + targetTableUrl).load();
                            var no_data = $('.eac_page_re').html();
                            if (no_data != undefined) {
                                setTimeout(function() {
                                    window.location.reload(true);
                                }, 500);
                            }

                        } else {
                            toastr.error(ltr_something_msg);
                        }
                        $('#leave_apply_popup').find('.mfp-close').trigger('click');
                        $('.edu_preloader').fadeOut();
                    },
                    error: function(resp) {
                        toastr.error(ltr_something_msg);
                        $('.edu_preloader').fadeOut();
                    }
                });
            }
        }
    })

    $(document).on('click', '.viewLeave', function() {
        var id = $(this).attr('data-id');
        if (id != '') {
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/get_leave_data",
                data: { 'id': id },
                success: function(resp) {
                    var resp = $.parseJSON(resp);

                    if (resp['status'] == '1') {
                        var html = '<div class="col-lg-12 col-md-12 col-sm-12 col-12"><div class="form-group"><label>Suject :</label><span> ' + resp.data['subject'] + '</span></div><div class="form-group"><label>' + ltr_message + ' :</label><br><span> ' + resp.data['leave_msg'] + '</span></div></div>';

                        $('#view_leave_popup .leaveShow').html(html);
                    } else {
                        toastr.error(ltr_something_msg);
                    }
                    $('.edu_preloader').fadeOut();
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    $('.edu_preloader').fadeOut();
                }
            });
        }
        $.magnificPopup.open({
            items: {
                src: '#view_leave_popup',
            },
            type: 'inline'
        });
    })

    $('.search_students').select2({
        ajax: {
            url: base_url + "ajaxcall/get_student_name",
            processResults: function(resp) {
                var userName = [];
                var resp = $.parseJSON(resp);
                if (resp.status == '1') {
                    $.each(resp.data, function(index, value) {
                        var dta = { 'id': value.id, 'text': value.name }
                        userName.push(dta)
                    })
                }
                return {
                    results: userName
                };
            }
        }
    });

    $('.search_teachers').select2({
        ajax: {
            url: base_url + "ajaxcall/get_teacher_name",
            processResults: function(resp) {
                var userName = [];
                var resp = $.parseJSON(resp);
                if (resp.status == '1') {
                    $.each(resp.data, function(index, value) {
                        var dta = { 'id': value.id, 'text': value.name }
                        userName.push(dta)
                    })
                }
                return {
                    results: userName
                };
            }
        }
    });

    function common_ajax_funxtion(id, table_name, custom_value) {
        var edit_id = id;
        var edit_table_name = table_name;
     
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/live_class_edit_common",
            data: {
                'id': edit_id,
                'table': edit_table_name
            },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                var parentDiv = $('#input_feilds_liveclass');
                parentDiv.find('#classModalLabel').html(ltr_edit_live_class);
                parentDiv.find('#batch').val(custom_value).trigger('change');
                parentDiv.find('#platform').val(resp[0]['platform'] || 'jitsi').trigger('change');
                parentDiv.find('#meeting_number').val(resp[0]['meeting_number'] || '');
                parentDiv.find('#password').val(resp[0]['password'] || '');
                parentDiv.find('.addjetsiClass').attr('data-type', 'edit');
                parentDiv.find('#live_class_id').val(resp[0]['id']);
            }
        });
    }

    $(document).on('click', '.addLiveclass, .edit_live_class', function() {
        var parentDiv = $('#input_feilds_liveclass');
        if ($(this).hasClass('addLiveclass')) {
            parentDiv.find('#classModalLabel').html(ltr_add_live_class);
            parentDiv.find('form').trigger('reset');
            parentDiv.find('#platform').val('jitsi').trigger('change');
            parentDiv.find('.addjetsiClass').attr('data-type', 'add');
            
        } else {

            var id = $(this).attr('data-id');
            var table_name = $(this).attr('data-table-name');
            common_ajax_funxtion(id, table_name, $(this).attr('data-batch'));
             parentDiv.find('.addjetsiClass').attr('data-type', 'edit');
        }
        $.magnificPopup.open({
                items: {
                    src: '#input_feilds_liveclass',
                },
                type: 'inline'
            });
    });

    /* Video edit uses the same form as add.  Stored subject/chapter values in
       older LMS records may be names rather than select option IDs, so select
       by either value or display text to keep legacy videos editable. */
    function videoSelectByValueOrText($select, storedValue) {
        var value = $.trim(String(storedValue || ''));
        if (!value) return false;

        var $option = $select.find('option').filter(function() {
            return String($(this).val()) === value || $.trim($(this).text()) === value;
        }).first();
        if (!$option.length) return false;

        $select.val($option.val()).trigger('change.select2');
        return true;
    }

    function videoBatchIds(rawValue, fallbackValue) {
        var raw = rawValue || fallbackValue || '';
        if ($.isArray(raw)) return $.map(raw, function(value) { return String(value); });
        try {
            var decoded = JSON.parse(raw);
            if ($.isArray(decoded)) return $.map(decoded, function(value) { return String(value); });
            raw = decoded || raw;
        } catch (ignore) {}
        return $.map(String(raw).split(','), function(value) {
            value = $.trim(value);
            return value ? value : null;
        });
    }

    function prepareVideoBatchSelect($popup) {
        var $batch = $popup.find('[name="batch[]"]');
        if ($batch.hasClass('select2-hidden-accessible')) {
            $batch.select2('destroy');
        }
        $batch.select2({
            width: '100%',
            placeholder: $batch.attr('data-placeholder') || ltr_select_batch,
            dropdownParent: $popup
        });
    }

    function resetVideoModalForm($popup) {
        if (!$popup || !$popup.length) {
            $popup = $('#add_video_popup');
        }
        var $form = $popup.find('form');
        if ($form.length) {
            $form.trigger('reset');
        }
        // HTML form.reset() does NOT clear <input type="hidden"> values in browsers.
        // Always wipe hidden id & preview_type explicitly so adding a video after an edit
        // can NEVER silently overwrite the previously edited video row.
        $popup.find('input[name="id"]').val('').attr('value', '');
        $popup.find('input[name="preview_type"]').val('not_preview');
        $popup.find('#myModalLabel1').text($popup.find('#myModalLabel1').data('add-label') || 'Add Video');
        $popup.find('#video_submit_button').val($popup.find('#video_submit_button').data('add-label') || 'Submit');
        $popup.find('[name="batch[]"]').val(null).trigger('change');
        $popup.find('[name="subject"]').val('').trigger('change.select2');
        $popup.find('[name="topic"]').val('').trigger('change.select2');
        $popup.find('textarea[name="description"]').val('');
        $popup.find('input[name="url"]').val('');
        $popup.find('input[name="title"]').val('');
        $popup.find('.fileNameShow').empty();
        $popup.find('#uploadStatus').empty();
    }
    window.resetVideoModalForm = resetVideoModalForm;

    $(document).on('click', '.edit_video_url', function() {
        var id = $(this).attr('data-id');
        var tableName = $(this).attr('data-table');
        var fallbackBatchIds = $(this).attr('data-batch_id');
        var parentDiv = $('#add_video_popup');

        resetVideoModalForm(parentDiv);
        parentDiv.find('#myModalLabel1').text('Edit Video');
        parentDiv.find('#video_submit_button').val('Update Video');

        $.magnificPopup.open({
            items: { src: '#add_video_popup' },
            type: 'inline',
            callbacks: {
                close: function() {
                    resetVideoModalForm(parentDiv);
                }
            }
        });
        prepareVideoBatchSelect(parentDiv);

        $.ajax({
            method: 'POST',
            url: base_url + 'ajaxcall/video_edit_manger',
            data: { id: id, table_name: tableName },
            success: function(response) {
                var records;
                try { records = $.parseJSON(response); } catch (error) {
                    toastr.error(ltr_something_msg);
                    return;
                }
                var video = records && records[0];
                if (!video) {
                    toastr.error(ltr_something_msg);
                    return;
                }

                parentDiv.find('input[name="title"]').val(video.title || '');
                parentDiv.find('input[name="id"]').val(video.id || id);
                parentDiv.find('textarea[name="description"]').val(video.description || '');
                parentDiv.find('input[name="preview_type"]').val(video.preview_type || 'not_preview');
                parentDiv.find('[name="batch[]"]').val(videoBatchIds(video.batch, fallbackBatchIds)).trigger('change');

                var $subject = parentDiv.find('[name="subject"]');
                var $chapter = parentDiv.find('[name="topic"]');
                videoSelectByValueOrText($subject, video.subject);

                /* Chapters load after their subject is selected.  Polling here
                   keeps this compatible with the legacy asynchronous endpoint. */
                get_chapter($chapter, $subject.val(), '', '', $subject.attr('data-count') || 'no');
                (function restoreChapter(remaining) {
                    if (videoSelectByValueOrText($chapter, video.topic) || remaining <= 0) return;
                    window.setTimeout(function() { restoreChapter(remaining - 1); }, 150);
                })(12);

                var videoType = video.video_type || 'youtube';
                parentDiv.find('input[name="video_type"][value="' + videoType + '"]').prop('checked', true).trigger('change');
                if (videoType === 'video') {
                    var fileName = String(video.url || '').split('?')[0].split('/').pop();
                    parentDiv.find('.video_type_all,.video_url').removeClass('require').addClass('hide');
                    parentDiv.find('.video_type_video').removeClass('hide').find('input').removeClass('require');
                    parentDiv.find('.fileNameShow').text(fileName ? 'Current file: ' + fileName : 'Current uploaded video');
                } else {
                    parentDiv.find('.video_type_all').removeClass('hide');
                    parentDiv.find('.video_type_video').addClass('hide');
                    parentDiv.find('input[name="url"]').val(video.url || '');
                }
            },
            error: function() { toastr.error(ltr_something_msg); }
        });
    });
    $(document).on('click', '.addjetsiClass', function() {
       var validchk = validate_form($(this).closest('form'));
        
        if (validchk == 'valid') {
            var type = $(this).attr('data-type');
            if (type == 'add') {
              var url = 'ajaxcall/add_live_class_jetsi';
            }else {
              var url = 'ajaxcall/edit_live_class_jetsi';
            }
            var formdata = new FormData($(this).closest('form')[0]);
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + url,
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();
                        var no_data = $('.eac_page_re').html();
                        if (no_data != undefined) {
                            setTimeout(function() {
                                window.location.reload(true);
                            }, 500);
                        }

                    } else if (resp['status'] == '2') {
                        toastr.error(resp['msg']);
                    } else {
                        toastr.error(ltr_something_msg);
                    }
                    $('#input_feilds_liveclass').find('.mfp-close').trigger('click');
                    $('.edu_preloader').fadeOut();
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    $('.edu_preloader').fadeOut();
                }
            });
        }
    });

    $(document).on('click', '.addLiveClassAndroid', function() {
        var validchk = validate_form($(this).closest('form'));
        if (validchk == 'valid') {

            var formdata = new FormData($(this).closest('form')[0]);
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/add_live_class_Android",
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();

                    } else if (resp['status'] == '2') {
                        toastr.error(resp['msg']);
                    } else {
                        toastr.error(ltr_something_msg);
                    }
                    $('#input_feilds_android').find('.mfp-close').trigger('click');
                    $('.edu_preloader').fadeOut();
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    $('.edu_preloader').fadeOut();
                }
            });
        }
    });

    $(document).on('click', '.upload_new_question', function() {
        var validchk = validate_form($(this).closest('form'));
        if (validchk == 'valid') {

            var formdata = new FormData($(this).closest('form')[0]);

            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/insert_excell",
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                     setTimeout(function() {
                        window.location.reload(true);
                    }, 500);
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();

                    } else if (resp['status'] == '2') {
                        toastr.error(resp['msg']);
                    } else {
                        toastr.error(ltr_something_msg);
                    }
                    $('#questionPopup').find('.mfp-close').trigger('click');
                    $('.edu_preloader').fadeOut();
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    $('.edu_preloader').fadeOut();
                }
            });

        }
    });

    $(document).on('click', '.checkAllAttendance', function() {
        if ($(this).prop('checked') == true) {
            $(this).closest('table').find('.checkOneRow').prop('checked', true);
            $('.create_ppr_popup').show();
        } else {
            $(this).closest('table').find('.checkOneRow').prop('checked', false);
            $('.create_ppr_popup').hide();
        }
    });

    $(document).on('click', '.add_attendance', function() {

        if ($('.tableFullWrapper').find('.checkOneRow:checked').length == 0) {
            toastr.error(ltr_atleast_student_msg);
            return false;
        } else {

            AllIdArray = [];
            $('.tableFullWrapper').find('.checkOneRow:checked').each(function() {
                var value = $(this).val();
                if (AllIdArray.indexOf(value) === -1) AllIdArray.push(value);
            });

            var formdata = new FormData();
            formdata.append('ids', JSON.stringify(AllIdArray))
            $('.tableFullWrapper').find('.checkOneRow').prop('checked', false);
            $('.checkAllAttendance').prop('checked', false);
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/add_attendance",
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {

                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        $('.create_ppr_popup').hide();
                    } else {
                        toastr.error(ltr_something_msg);
                    }
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);

                }
            });
        }

    });


    /*Multi delete*/
    $(document).on('click', '.multiDelete', function() {
      
        var t = $(this).attr('data-table');

        if (t == 'questions') {
            var cnf = ltr_all_test_record_msg;
        } else {
            var cnf = ltr_once_deleted_alert_msg;
        }
        if ($('.tableFullWrapper').find('.checkOneRow:checked').length == 0) {
            toastr.error(ltr_atleast_date_msg);
            return false;
        } else {

            swal({
                    title: ltr_are_deleted_alert_msg,
                    text: cnf,
                    icon: "warning",
                    buttons: [ltr_cancel, ltr_ok],
                    dangerMode: true,
                })
                .then((willDelete) => {
                    if (willDelete) {
                        AllIdArray = [];
                        $('.tableFullWrapper').find('.checkOneRow:checked').each(function() {
                            var value = $(this).val();
                            if (AllIdArray.indexOf(value) === -1) AllIdArray.push(value);
                        });
                        var formdata = new FormData();
                        formdata.append('ids', JSON.stringify(AllIdArray));
                        formdata.append('table_name', $(this).attr('data-table'));
                        formdata.append('column', $(this).attr('data-column'));
                        $('.tableFullWrapper').find('.checkOneRow').prop('checked', false);

                        $.ajax({
                            method: "POST",
                            url: base_url + "ajaxcall/multiDelete",
                            data: formdata,
                            processData: false,
                            contentType: false,
                            success: function(resp) {
                                var resp = $.parseJSON(resp);
                                if (resp['status'] == '1') {
                                    toastr.success(resp['msg']);
                                    targetTableUrl = $('.server_datatable').attr('data-url');
                                    $('.create_ppr_popup').hide();
                                    dataTableObj.ajax.url(base_url + targetTableUrl).load();
                                } else {
                                    toastr.error(ltr_something_msg);
                                }
                            },
                            error: function(resp) {
                                toastr.error(ltr_something_msg);

                            }
                        });
                    }
                });


        }

    });


    $(document).on('click', '.paidPreviewVideo', function() {

        var t = $(this).attr('data-table');
        if ($('.tableFullWrapper').find('.checkOneRow:checked').length == 0) {
            toastr.error(ltr_atleast_date_msg);
            return false;
        } else {

            AllIdArray = [];
            $('.tableFullWrapper').find('.checkOneRow:checked').each(function() {
                var value = $(this).val();
                if (AllIdArray.indexOf(value) === -1) AllIdArray.push(value);
            });
            var formdata = new FormData();
            formdata.append('ids', JSON.stringify(AllIdArray));
            formdata.append('table_name', $(this).attr('data-table'));
            formdata.append('column', $(this).attr('data-column'));
            $('.tableFullWrapper').find('.checkOneRow').prop('checked', false);

            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/paidPreviewVideo",
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        $('.checkAllAttendance').prop('checked', false);
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        $('.create_ppr_popup').hide();
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();
                    } else {
                        toastr.error(ltr_something_msg);
                    }
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);

                }
            });

        }

    });


    $(document).on('click', '.freePreviewVideo', function() {

        var t = $(this).attr('data-table');
        if ($('.tableFullWrapper').find('.checkOneRow:checked').length == 0) {
            toastr.error(ltr_atleast_date_msg);
            return false;
        } else {

            AllIdArray = [];
            $('.tableFullWrapper').find('.checkOneRow:checked').each(function() {
                var value = $(this).val();
                if (AllIdArray.indexOf(value) === -1) AllIdArray.push(value);
            });
            var formdata = new FormData();
            formdata.append('ids', JSON.stringify(AllIdArray));
            formdata.append('table_name', $(this).attr('data-table'));
            formdata.append('column', $(this).attr('data-column'));
            $('.tableFullWrapper').find('.checkOneRow').prop('checked', false);

            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/freePreviewVideo",
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        $('.checkAllAttendance').prop('checked', false);
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        $('.create_ppr_popup').hide();
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();
                    } else {
                        toastr.error(ltr_something_msg);
                    }
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);

                }
            });

        }

    });



    $(document).on('click', '.certificate', function() {
        // if($('.tableFullWrapper').find('.checkOneRow:checked').length == 0){
        // 	toastr.error(ltr_atleast_date_msg);
        // 	return false;
        // }else{

        //     AllIdArray=[];
        // 	$('.tableFullWrapper').find('.checkOneRow:checked').each(function(){
        // 		var value = $(this).val();
        // 		if (AllIdArray.indexOf(value) === -1) AllIdArray.push(value);
        // 	});
        var formdata = new FormData();
        // formdata.append('ids',JSON.stringify(AllIdArray));
        formdata.append('id', $(this).attr('data-id'));
        formdata.append('batch_id', $(this).attr('data-batch-id'));
        formdata.append('table_name', $(this).attr('data-table'));
        formdata.append('column', $(this).attr('data-column'));
        // $(this).closest('.tableFullWrapper').find('.checkOneRow').prop('checked',false);
        // $(this).closest('.tableFullWrapper').find('.checkAllAttendance').prop('checked',false);
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/generateCertificate",
            data: formdata,
            processData: false,
            contentType: false,
            success: function(resp) {
                var resp = $.parseJSON(resp);
                if (resp['status'] == '1') {
                    toastr.success(resp['msg']);
                    targetTableUrl = $('.server_datatable').attr('data-url');
                    $('.create_ppr_popup').hide();
                    dataTableObj.ajax.url(base_url + targetTableUrl).load();
                } else {
                    toastr.error(ltr_something_msg);
                }
            },
            error: function(resp) {
                toastr.error(ltr_something_msg);

            }

        });


    });

    $(document).on('click', '.add_live_class', function() {
        var parentDiv = $('#classSettingModal');
        parentDiv.find('#live_class_id').val($(this).attr('data-id'));

        $.magnificPopup.open({
            items: {
                src: '#classSettingModal',
            },
            type: 'inline'
        });
    });
    $(document).on('click', '.jetsi_add_live_class', function() {
        var parentDiv = $('#JetsiclassSettingModal');
        parentDiv.find('#jetsi_add_live_class').val($(this).attr('data-id'));

        $.magnificPopup.open({
            items: {
                src: '#JetsiclassSettingModal',
            },
            type: 'inline'
        });
    });

    $(document).on('click', '.add_live_class_admin', function() {
        var parentDiv = $('#classSettingModal');
        parentDiv.find('#live_class_id').val($(this).attr('data-id'));
        var formdata = new FormData();

        formdata.append('batch_id', $(this).attr('data-batch'));
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/get_subject_list",
            data: formdata,
            processData: false,
            contentType: false,
            success: function(resp) {

                var resp = $.parseJSON(resp);
                if (resp['status'] == '1') {
                    parentDiv.find('#filter_subject').html(resp['html']);
                } else {
                    toastr.error(ltr_something_msg);
                }
            },
            error: function(resp) {
                toastr.error(ltr_something_msg);

            }

        });
        $.magnificPopup.open({
            items: {
                src: '#classSettingModal',
            },
            type: 'inline'
        });
    });

    /* ── 🔄 Regenerate Zoom Meeting ID ─────────────────────────────────── */
    $(document).on('click', '.regen-zoom-id', function () {
        var btn = $(this);
        var rowId = btn.data('id');
        if (!rowId) return;

        btn.prop('disabled', true).text('⏳');

        $.ajax({
            method: 'POST',
            url: base_url + 'ajaxcall/regenerate_zoom_meeting_id',
            data: { id: rowId },
            success: function (resp) {
                try { resp = (typeof resp === 'string') ? JSON.parse(resp) : resp; } catch(e){}
                btn.prop('disabled', false).text('🔄');
                if (resp && resp.status == 1) {
                    toastr.success('New Zoom meeting ID assigned: ' + resp.meeting_id);
                    /* Update the cell live */
                    var cell = btn.closest('td').find('.zm-id-' + rowId);
                    if (cell.length) {
                        cell.replaceWith(
                            '<code class="zm-id-' + rowId + '" style="font-size:12px;background:#eef4ff;padding:2px 6px;border-radius:4px;">'
                            + resp.meeting_id + '</code>'
                        );
                    }
                } else {
                    toastr.error(resp && resp.msg ? resp.msg : 'Failed to regenerate meeting ID.');
                }
            },
            error: function () {
                btn.prop('disabled', false).text('🔄');
                toastr.error('Network error — could not regenerate meeting ID.');
            }
        });
    });

    $(document).on('click', '.liveClassSetting', function() {
        var validchk = validate_form($(this).closest('form'));
        if (validchk == 'valid') {
            $("#classForm").submit();
        }
    });
    
    $('.updateCertificateSetting').on('click', function() {
        var formdata = new FormData($(this).closest('form')[0]);
        var valid_check = validate_form($(this).closest('form'));
        if (valid_check == 'valid') {
            $.ajax({
                method: "POST",
                url: base_url + 'ajaxcall/updateCertificateSetting',
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        location.reload();
                    } else if (resp['status'] == '2') {
                        toastr.error(resp['msg']);
                    } else {
                        toastr.error(ltr_something_msg);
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
    $('.startjetsiMeet').on('click', function() {
        var formdata = new FormData($(this).closest('form')[0]);
        var valid_check = validate_form($(this).closest('form'));
        if (valid_check == 'valid') {
            $.ajax({
                method: "POST",
                url: base_url + 'ajaxcall/JetsiMeeting',
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    console.log(resp);
                    return false;
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        location.reload();
                    } else if (resp['status'] == '2') {
                        toastr.error(resp['msg']);
                    } else {
                        toastr.error(ltr_something_msg);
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

    $('.updatePrivacyPolicy').on('click', function() {
        var description = CKEDITOR.instances['description'].getData();
        var formdata = new FormData($(this).closest('form')[0]);
            formdata.append('privacy',description);
        var valid_check = validate_form($(this).closest('form'));
        if (valid_check == 'valid') {
            $.ajax({
                method: "POST",
                url: base_url + 'ajaxcall/updatePrivacyPolicy',
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                           setTimeout(function() {
                                window.location.reload(true);
                            }, 1500);
                    } else if (resp['status'] == '2') {
                        toastr.error(resp['msg']);
                    } else {
                        toastr.error(ltr_something_msg);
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

    $('.updatetermscondition').on('click', function() {
        var term_condition = CKEDITOR.instances['term_condition'].getData();
        var formdata = new FormData($(this).closest('form')[0]);
        formdata.append('term_condition',term_condition)
        var valid_check = validate_form($(this).closest('form'));
        if (valid_check == 'valid') {
            $.ajax({
                method: "POST",
                url: base_url + 'ajaxcall/updatetermcondition',
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        setTimeout(function() {
                            window.location.reload(true);
                        }, 1500);
                    } else if (resp['status'] == '2') {
                        toastr.error(resp['msg']);
                    } else {
                        toastr.error(ltr_something_msg);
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


    /*graph */
    if (document.getElementById('chart_area') != null) {
        var ctx = document.getElementById('chart_area').getContext('2d');
        window.myPie = new Chart(ctx, config);
    }
    if (document.getElementById('practice_paper') != null) {
        var ctx1 = document.getElementById('practice_paper').getContext('2d');
        window.myPie = new Chart(ctx1, practice_config);
    }
    if (Array.isArray(mock_config)) {
        for (var gr = 0; gr < graph_count; gr++) {
            if (document.getElementById('mock_paper_' + gr) != null) {
                var ctx2 = document.getElementById('mock_paper_' + gr).getContext('2d');
                window.myPie = new Chart(ctx2, mock_config[gr]);
            }
        }
    } else {
        if (document.getElementById('mock_paper') != null) {
            var ctx2 = document.getElementById('mock_paper').getContext('2d');
            window.myPie = new Chart(ctx2, mock_config);
        }
    }

    if (document.getElementById('chart-area') != null) {
        var ctx = document.getElementById('chart-area').getContext('2d');
        window.myPie = new Chart(ctx, config);
    }
    $("#liveclssPopup").hide();
    $("#liveclssJetsiPopup").hide();
      $.ajax({
          method: "POST",
          url: base_url + "ajaxcall/checkActiveLiveClass",
          // The shared legacy AJAX prefilter appends the CSRF token to a string
          // payload. Supplying an explicit empty payload keeps this passive
          // dashboard poll compatible with current jQuery and PHP 8.
          data: "",
          dataType: "json",
        success: function(resp) {
            if (resp['status'] == '1') {
                if (resp['data']['teachImage'] == '') {
                    var src1 = base_url + "assets/images/student_img.png";
                } else {
                    var src1 = base_url + "uploads/teachers/" + resp['data']['teachImage'];

                }

                $(".live_teacher_image").attr("src", src1);
                $('.tname_title').html(resp['data']['name']);
                $('.liveclss_sub').html(resp['data']['subjectName']);
                $('.liveclss_topic').html(resp['data']['chapterName']);
            } else {

                // $("#liveclssPopup").hide();
            }
        },
        error: function(resp) {
            toastr.error(ltr_something_msg);
            $('.edu_preloader').fadeOut();
        }
    });

    // form data value clear (only when closing a popup or clicking an open-popup button outside a modal, never on modal submit buttons)
    $(document).on('click', '.mfp-close,.edu_admin_btn', function() {
        if ($(this).hasClass('edu_admin_btn') && $(this).closest('.edu_popup_container, form').length) {
            return;
        }
        $('textarea[name="description"]').val('');
        //$('input[name="url"]').val('');
        $('.videoIframeShow iframe').remove();
        $('#newPass').val('');
        $('#confirmPass').val('');
        $('#input_feilds_teacher').find('[name="teach_image"]').removeClass('error');
        $('#input_feilds_teacher').find('[name="name"]').removeClass('error');
    });


    $(document).on('click', '.mfp-close,.edu_admin_btn_video', function() {
        var $popup = $('#add_video_popup');
        resetVideoModalForm($popup);
        if ($(this).hasClass('edu_admin_btn_video')) {
            window.setTimeout(function() { prepareVideoBatchSelect($popup); }, 0);
        }
        $('#newPass').val('');
        $('#confirmPass').val('');
        $('#input_feilds_teacher').find('[name="teach_image"]').removeClass('error');
        $('#input_feilds_teacher').find('[name="name"]').removeClass('error');
    });

    $(document).on('keyup paste keypress Keydown', '.alphaField, input[name="father_designtn"]', function(e) {
        toastr.clear();
        var student_name = $('#add_student_form input[name="name"]').val();
        if (student_name != undefined) {
            if (student_name.length >= 41) {
                e.preventDefault();
                toastr.error(ltr_maximum40_characters_msg);
                $('#add_student_form input[name="name"]').addClass('error').focus();
                return false;
            } else {
                $('#add_student_form input[name="name"]').removeClass("error");
            }
        }

        var father_name = $('#add_student_form input[name="father_name"]').val();
        if (father_name != undefined) {
            if (father_name.length >= 41) {
                toastr.error(ltr_maximum40_characters_msg);
                $('#add_student_form input[name="father_name"]').addClass('error').focus();
                return false;
            } else {
                $('#add_student_form input[name="father_name"]').removeClass("error");
            }
        }
        var father_designtn = $('#add_student_form input[name="father_designtn"]').val();
        if (father_designtn != undefined) {
            if (father_designtn.length >= 50) {
                toastr.error(ltr_maximum40_characters_msg);
                $('#add_student_form input[name="father_designtn"]').addClass('error').focus();
                return false;
            } else {
                $('#add_student_form input[name="father_designtn"]').removeClass("error");
            }
        }

    });


    $('.alphaField, input[name="teach_education"]').on('keyup paste keypress Keydown', function(e) {
        toastr.clear();
        var teacher_name = $('.pxn_amin input[name="name"]').val();
        if (teacher_name != undefined) {
            if (teacher_name.length >= 41) {
                toastr.error(ltr_maximum40_characters_msg);
                $('.pxn_amin input[name="name"]').addClass('error').focus();
                return false;
            } else {
                $('.pxn_amin input[name="name"]').removeClass("error");
            }
        }

        var teach_education = $('.pxn_amin input[name="teach_education"]').val();
        if (teach_education != undefined) {
            if (teach_education.length >= 50) {
                toastr.error(ltr_maximum40_characters_msg);
                $('.pxn_amin input[name="teach_education"]').addClass('error').focus();
                return false;
            } else {
                $('.pxn_amin input[name="teach_education"]').removeClass("error");
            }
        }
    });


    $(document).on('click', '.tc_progress_popup', function() {
        $('.teacher_progres').attr('id', 'scrollGraph');
        if ($('.teacher_progress_popup').hasClass("hide")) {

            $(this).closest('tr').find('td:eq(8)').find('.tc_progress_popup').html('<i class="fa fa-eye-slash" aria-hidden="true"></i>');
            // //alert(eye);
            var teacher_id = $('#teacher_id').val();
            var batch = $(this).attr('data-tcbid');
            var subject = $(this).attr('data-tcsid');
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/get_progress",
                data: { 'batch': batch, 'subject': subject, 'teacher_id': teacher_id },
                success: function(resp) {
                    $('.teacher_progress_popup').removeClass("hide");
                    $('.teacher_progress_popup').attr('id', 'scrollGraph');

                    var resp = $.parseJSON(resp);
                    console.log(resp);
                    if (resp['status'] == '1') {
                        var config = {
                            type: 'doughnut',
                            data: {
                                datasets: [{
                                    data: [
                                        resp['complete'],
                                        resp['pending']
                                    ],
                                    backgroundColor: [
                                        'rgb(54, 162, 235)',
                                        'rgb(255, 99, 132)',
                                    ],
                                }],
                                labels: [
                                    'Complete',
                                    'Pending'
                                ]
                            },
                            options: {
                                responsive: true,
                                tooltips: {
                                    enabled: false
                                }
                            }
                        };
                        $('#canvas-holder').html(''); // this is my <canvas> element
                        $('#canvas-holder').append('<canvas id="chart-area"><canvas>');
                        var ctx = document.getElementById('chart-area').getContext('2d');
                        window.myPie = new Chart(ctx, config);
                        $('html, body').animate({
                            scrollTop: $("#scrollGraph").offset().top
                        }, 1500);
                    } else {
                        toastr.error(resp['msg']);
                        var config = {
                            type: 'pie',
                            data: {
                                datasets: [{
                                    data: [
                                        resp['complete'],
                                        resp['pending']
                                    ],
                                    backgroundColor: [
                                        '#109618',
                                        '#ee0808'
                                    ],
                                }],
                                labels: [
                                    'Complete',
                                    'Pending'
                                ]
                            },
                            options: {
                                responsive: true,
                                tooltips: {
                                    enabled: false
                                }
                            }
                        };
                        $('#canvas-holder').html(''); // this is my <canvas> element
                        $('#canvas-holder').append('<canvas id="chart-area"><canvas>');
                        var ctx = document.getElementById('chart-area').getContext('2d');
                        window.myPie = new Chart(ctx, config);
                    }
                    $('.edu_preloader').fadeOut();
                    $('#homeworkPopup').find('.mfp-close').trigger('click');
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    $('.edu_preloader').fadeOut();
                    return false;
                }
            });
        } else {
            $(this).closest('tr').find('td:eq(8)').find('.tc_progress_popup').html('<i class="fa fa-eye" aria-hidden="true"></i>');
            $('.teacher_progress_popup').addClass("hide");
        }
    });

    $(document).on('change', '.doubtStatus', function() {
        var table = $(this).attr('data-table');
        var student_id = $(this).attr('data-userid');
        var apru = $(this).attr('data-apru');
        var batch_id = $(this).attr('data-batchid');
        var s = $(this).val();
        if (s == 1 && apru == 'no') {
            $(this).closest('tr').find('td:eq(8)').find('.appointmentDate').click();
            toastr.error(ltr_double_class_date_msg);
            return false;
        }
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/change_status_doubts",
            data: { 'id': $(this).attr('data-id'), 'table': $(this).attr('data-table'), 'status': $(this).val(), 'student_id': student_id, 'batch_id': batch_id },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                if (resp['status'] == '1') {
                    toastr.success(ltr_status_msg);
                    if (table == 'extra_classes') {
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();

                    }
                } else {
                    toastr.error(ltr_something_msg);
                }
            },
            error: function(resp) {
                toastr.error(ltr_something_msg);
            }
        });
    });

    $(document).on('click', '.doubtDeleteData', function() {
           
        var t = $(this).attr('data-table');

        var cnf = ltr_once_deleted_alert_msg;

        swal({
                title: ltr_are_deleted_alert_msg,
                text: cnf,
                icon: "warning",
                buttons: [ltr_cancel, ltr_ok],
                dangerMode: true,
            })
            .then((willDelete) => {
                if (willDelete) {
                    var file = $(this).attr('data-file');
                    if (file != 'undefined' || file != '') {
                        file = file;
                    } else {
                        file = '';
                    }

                    $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
                    $.ajax({
                        method: "POST",
                        url: base_url + "ajaxcall/doubtsDeleteData",
                        data: { 'id': $(this).attr('data-id'), 'table': $(this).attr('data-table'), 'file': file },
                        success: function(resp) {
                            var resp = $.parseJSON(resp);
                            if (resp['status'] == '1') {
                                toastr.success(resp['msg']);
                                targetTableUrl = $('.server_datatable').attr('data-url');
                                dataTableObj.ajax.url(base_url + targetTableUrl).load();

                            } else {
                                toastr.error(ltr_something_msg);
                            }
                            $('.edu_preloader').fadeOut();
                            $('.create_ppr_popup').hide();
                            $(".checkOneRow").prop("checked", false);
                            $(".checkAllAttendance").prop("checked", false);
                        },
                        error: function(resp) {
                            toastr.error(ltr_something_msg);
                            $('.edu_preloader').fadeOut();
                        }
                    });
                }
            });

    });


    $(document).on('click', '.addDoubtsDate', function() {
        var validchk = validate_form($(this).closest('form'));
        var batch_id = $('#batch_id').val();
        var student_id = $('#user_id').val();

        console.log($(this).closest('form'));
        AllIdArray = [];
        $('.tableFullWrapper').find('.checkOneRow:checked').each(function() {
            var value = $(this).val();
            if (AllIdArray.indexOf(value) === -1) AllIdArray.push(value);
        });

        if (validchk == 'valid') {
            var _this = $(this);
            var aurl = "ajaxcall/edit_doubts";

            var formdata = new FormData($(this).closest('form')[0]);
            formdata.append('batch_id', batch_id);
            formdata.append('student_id', student_id);
            formdata.append('ids', JSON.stringify(AllIdArray));
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + aurl,
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();

                        var no_data = $('.eac_page_re').html();
                        if (no_data != undefined) {
                            setTimeout(function() {
                                window.location.reload(true);
                            }, 500);
                        }
                        $('#input_feilds_vacancy').find('.mfp-close').trigger('click');
                    } else {
                        toastr.error(resp['msg']);
                    }
                    $('.edu_preloader').fadeOut();
                    $('.create_ppr_popup').hide();
                    $(".checkOneRow").prop("checked", false);
                    $(".checkAllAttendance").prop("checked", false);
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    $('.edu_preloader').fadeOut();
                }
            });
        }
    });

    //Teacher js
    $(document).on('click', '.viewDoubt,.studentViewDoubt', function() {

        var userName = $(this).closest('tr').find('td:eq(1)').find('a').attr('data-word');
        if (userName != undefined) {
            $('#input_feilds_teacher').find('[name="name"]').val(userName);
        } else {
            $('#input_feilds_teacher').find('[name="name"]').val($(this).closest('tr').find('td:eq(1)').text());
        }
        var batchName = $(this).closest('tr').find('td:eq(2)').find('a').attr('data-word');
        if (batchName != undefined) {
            $('#input_feilds_teacher').find('[name="batch"]').val(batchName);
        } else {
            $('#input_feilds_teacher').find('[name="batch"]').val($(this).closest('tr').find('td:eq(2)').text());
        }
        var subName = $(this).closest('tr').find('td:eq(3)').find('a').attr('data-word');
        if (subName != undefined) {
            $('#input_feilds_teacher').find('[name="subject"]').val(subName);
        } else {
            $('#input_feilds_teacher').find('[name="subject"]').val($(this).closest('tr').find('td:eq(3)').text());
        }
        var charName = $(this).closest('tr').find('td:eq(4)').find('a').attr('data-word');
        if (charName != undefined) {
            $('#input_feilds_teacher').find('[name="chapter"]').val(charName);
        } else {
            $('#input_feilds_teacher').find('[name="chapter"]').val($(this).closest('tr').find('td:eq(4)').text());
        }
        var des = $(this).closest('tr').find('td:eq(5)').find('a').attr('data-word');

        if (des != undefined) {
            $('#input_feilds_teacher').find('[name="studescription"]').val(des);
        } else {
            $('#input_feilds_teacher').find('[name="studescription"]').val($(this).closest('tr').find('td:eq(5)').text());
        }
        if ($(this).hasClass('studentViewDoubt')) {
            $('#input_feilds_teacher').find('.doubts_date').html($(this).attr('data-doubtdate'));

            $('#input_feilds_teacher').find('.doubts_time').html($(this).attr('data-doubttime'));

            $('#input_feilds_teacher').find('.teacdescription').text($(this).attr('data-doubtdes'));
        } else {
            $('#input_feilds_teacher').find('[name="doubts_date"]').val($(this).closest('tr').find('td:eq(7)').find('.appointmentDate').attr('data-doubtdate'));

            $('#input_feilds_teacher').find('[name="doubts_time"]').val($(this).closest('tr').find('td:eq(7)').find('.appointmentDate').attr('data-doubttime'));

            $('#input_feilds_teacher').find('[name="teacdescription"]').val($(this).closest('tr').find('td:eq(7)').find('.appointmentDate').attr('data-doubtdes'));
        }

        $.magnificPopup.open({
            items: {
                src: '#input_feilds_teacher',
            },
            type: 'inline'
        });
    });

    $(document).on('click', '.batchType', function() {
        var chk = $(this).val();
        if (chk == 1) {
            $('.batchPrice').hide();
            $('#batchPrice').removeClass('require');
        } else {
            $('.batchPrice').show();
            $('#batchPrice').addClass('require')
        }
    });

    $(document).on('change', '.filter_subject_doubt', function() {
        var subject = $(this).val();
        if (subject != '') {

            if ($(this).attr('data-teacher') == 'yes') {

                var batchId = $(this).attr('data-batchId');
                get_chapter_tech('filter_chapter', subject, 'filter_teacher', $(this), '', batchId);
                //$(this).closest('.edu_accord_parent').find('.edu_accordion_header span.subjects_name').text($(this).find('option:selected').text());
            } else {
                get_chapter_tech($('.filter_chapter'), subject, '', '', $(this).attr('data-count'));
            }

        }
    });

    function get_chapter_tech(chapter_cls, subject, teacher = '', _this, count = '', batchId = '') {

        if (teacher != '') {
            $('.' + chapter_cls).html("<option> " + ltr_loading_msg + " ... </option>");
            $('.' + teacher).html("<option> " + ltr_loading_msg + " ... </option>");
        } else {
            chapter_cls.html("<option> " + ltr_loading_msg + " ... </option>");
        }

        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/get_chapter_tech",
            data: { 'subject': subject, 'teacher': teacher, 'count': count, 'batchId': batchId },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                if (resp['status'] == '1') {
                    if (teacher != '') {
                        $('.' + chapter_cls).html(resp['html']);
                        $('.' + teacher).html(resp['teacherHtml']);
                    } else {
                        chapter_cls.html(resp['html']);
                    }
                } else {
                    toastr.error(ltr_something_msg);
                }
            },
            error: function(msg) {
                toastr.error(ltr_something_msg);
            }
        });
    }

    $(document).on('keyup paste keypress Keydown', 'input[name="batch_speci_heading[]"]', function(e) {
        toastr.clear();
        var heading_val = $(this).val();
        $(this).closest('.edu_accord_parent').find('.speci_heading').text(heading_val);

    });

    $(document).on('click', '.updateEmailDetails', function() {
        var validchk = validate_form($(this).closest('form'));
        if (validchk == 'valid') {
            var _this = $(this);
            var aurl = "ajaxcall/edit_email_setting";

            var formdata = new FormData($(this).closest('form')[0]);
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + aurl,
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        $('.edu_preloader').fadeOut();
                    } else {
                        toastr.error(resp['msg']);
                        $('.edu_preloader').fadeOut();
                    }
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    $('.edu_preloader').fadeOut();
                }
            });
        }
    });

    $(document).on('click', '.saveWelcomeEmailDetails', function() {
        var aurl = "ajaxcall/save_welcome_email_settings";
        var formdata = new FormData($(this).closest('form')[0]);
        $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
        $.ajax({
            method: "POST",
            url: base_url + aurl,
            data: formdata,
            processData: false,
            contentType: false,
            success: function(resp) {
                var resp = $.parseJSON(resp);
                if (resp['status'] == '1') {
                    toastr.success(resp['msg']);
                    $('.edu_preloader').fadeOut();
                    window.location.reload();
                } else {
                    toastr.error(resp['msg']);
                    $('.edu_preloader').fadeOut();
                }
            },
            error: function(resp) {
                toastr.error(ltr_something_msg);
                $('.edu_preloader').fadeOut();
            }
        });
    });

    $(document).on('click', '.updateFirebaseDetails', function() {
        var validchk = validate_form($(this).closest('form'));
        if (validchk == 'valid') {
            var _this = $(this);
            var aurl = "ajaxcall/edit_firebase_setting";

            var formdata = new FormData($(this).closest('form')[0]);
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + aurl,
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    resp = (typeof resp === 'string') ? $.parseJSON(resp) : resp;
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        $('.edu_preloader').fadeOut();
                        window.location.reload();
                    } else {
                        toastr.error(resp['msg']);
                        $('.edu_preloader').fadeOut();
                    }
                },
                error: function(resp) {
                    var message = (resp.responseJSON && resp.responseJSON.msg) ? resp.responseJSON.msg : ltr_something_msg;
                    toastr.error(message);
                    $('.edu_preloader').fadeOut();
                }
            });
        }
    });

 $('.description').each(function(e) {

    CKEDITOR.replace('description', {
        extraPlugins: 'imageuploader',
        filebrowserBrowseUrl: base_url + 'view_server_image/wiew_image',
        filebrowserUploadUrl: base_url + 'view_server_image/upload_blog_image',
        filebrowserUploadMethod: "form",
        extraPlugins: 'mathjax',
        mathJaxLib: 'https://cdnjs.cloudflare.com/ajax/libs/mathjax/2.7.4/MathJax.js?config=TeX-AMS_HTML',
    });
});
 $('.term_condition').each(function(e) {

    CKEDITOR.replace('term_condition', {
        extraPlugins: 'imageuploader',
        filebrowserBrowseUrl: base_url + 'view_server_image/wiew_image',
        filebrowserUploadUrl: base_url + 'view_server_image/upload_blog_image',
        filebrowserUploadMethod: "form",
        extraPlugins: 'mathjax',
        mathJaxLib: 'https://cdnjs.cloudflare.com/ajax/libs/mathjax/2.7.4/MathJax.js?config=TeX-AMS_HTML',
    });
});
    if ($('.add_edit_question').length > 0) {
        CKEDITOR.replace('question', {
            extraPlugins: 'imageuploader',
            filebrowserBrowseUrl: base_url + 'view_server_image/wiew_image',
            filebrowserUploadUrl: base_url + 'view_server_image/upload_blog_image',
            filebrowserUploadMethod: "form",
            extraPlugins: 'mathjax',
            mathJaxLib: 'https://cdnjs.cloudflare.com/ajax/libs/mathjax/2.7.4/MathJax.js?config=TeX-AMS_HTML',

        });

        $('.editor').each(function(e) {

            CKEDITOR.replace(this.id, {
                extraPlugins: 'imageuploader',
                filebrowserBrowseUrl: base_url + 'view_server_image/wiew_image',
                filebrowserUploadUrl: base_url + 'view_server_image/upload_blog_image',
                filebrowserUploadMethod: "form",
                extraPlugins: 'mathjax',
                mathJaxLib: 'https://cdnjs.cloudflare.com/ajax/libs/mathjax/2.7.4/MathJax.js?config=TeX-AMS_HTML',
            });
        });

        if ($('.add_edit_question').attr('data-id') != '') {
            $(".filter_subject").trigger("change");
            console.log($('.add_edit_question').attr('data-id'));
            //$( ".filter_modal_chapter" ).val($(this).attr('data-id')).trigger('change');
            setTimeout(function() {
                $('.add_edit_question').find('select[name="chapter_id"]').val($('.add_edit_question').attr('data-id')).trigger('change');
            }, 500);
        }


    }

    //new update
    $(document).on('click', '.addNewBook,.addNewLibrary', function() {
        var validchk = validate_form($(this).closest('form'));
        if (validchk == 'valid') {
            var formdata = new FormData($(this).closest('form')[0]);
            if ($(this).hasClass('addNewLibrary')) {
                var url = "ajaxcall/add_library";
            } else {
                var batch = $('.get_teacher_subject').val();
                // alert(batch);
                var sub = $('.teacher_subject').val();
                var id = $('#book_id').val();
                formdata.append('batch', batch);
                formdata.append('subject_id', sub);
                formdata.append('id', id);
                var url = "ajaxcall/add_book";
            }
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + url,
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);

                    if (resp['status'] == '1') {

                        toastr.success(resp['msg']);
                        setTimeout(function() {
                            window.location.reload(true);
                        }, 500);
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();
                        var no_data = $('.eac_page_re').html();
                        if (no_data != undefined) {
                            setTimeout(function() {
                                window.location.reload(true);
                            }, 500);
                        }

                    } else if (resp['status'] == '2') {
                        toastr.error(resp['msg']);
                    } else {
                        toastr.error(ltr_something_msg);
                        $('.edu_preloader').fadeOut();
                        return false;
                    }
                    // $('#add_book_popup').find('.mfp-close').trigger('click');
                    // $('#add_book_popup').find('form').trigger('reset');
                    // $('#add_book_popup [name="batch[]"]').next("span.select2-container").find('.select2-selection__choice').remove();
                    // $('#add_book_popup [name="batch[]"]').select2({ placeholder: ltr_select_batch });
                    // $('#add_book_popup').find('[name="subject"]').val('').trigger('change');
                    // $('#add_book_popup').find('[name="topic"]').val('').trigger('change');

                    // $(".fileNameShow").html("");
                    // $('input[name="title"]').val('');

                    // $('.edu_preloader').fadeOut();
                    $('#add_book_popup').find('.mfp-close').trigger('click');
                    $('.edu_preloader').fadeOut();
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    $('.edu_preloader').fadeOut();
                    return false;
                }
            });
        }
    });
    $(document).on('click', '.viewPdf', function() {
        var src = base_url + $(this).attr('data-url');
        var html = '<div class="col-lg-12 col-md-12 col-sm-12 col-12"><iframe width="100%" width="500" height="350" src="' + src + '#toolbar=0" frameborder="0" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>';
        $('#view_video_popup .videoIframeShow').html(html);
        $.magnificPopup.open({
            items: {
                src: '#view_video_popup',
            },
            type: 'inline'
        });
        $('#view_video_popup #viewVideoTopic').html($(this).closest('tr').find('td:eq(2)').text());
        $('#view_video_popup #viewVideoTitle').html($(this).closest('tr').find('td:eq(1)').text());
    });
    function escapeLibraryText(value) {
        return $('<div/>').text(value == null ? '' : value).html();
    }

    function parseLibraryResponse(resp) {
        if (typeof resp === 'object' && resp !== null) {
            return resp;
        }
        try {
            return $.parseJSON(resp);
        } catch (e) {
            return { data: [] };
        }
    }

    function libraryViewLabel() {
        return (typeof ltr_view !== 'undefined' && ltr_view) ? ltr_view : 'View';
    }

    function libraryIconUrl() {
        return base_url + 'assets/images/subjects.png';
    }

    function renderStudentBooksCards(items) {
        var container = $('.student_books_cards');
        var emptyBox = $('.student_books_empty');
        if (!container.length) {
            return;
        }
        container.html('');
        if (!items || !items.length) {
            emptyBox.show();
            return;
        }
        emptyBox.hide();
        var html = '';
        $.each(items, function(_, item) {
            html += '<a class="library_doc_link" href="' + escapeLibraryText(item.view_url || '#') + '" target="_blank">';
            html += '<div class="library_doc_card">';
            html += '<div class="library_doc_icon"><img src="' + escapeLibraryText(libraryIconUrl()) + '" alt="icon" onerror="this.style.display=\'none\';"></div>';
            html += '<p class="library_doc_title">' + escapeLibraryText(item.title || '') + '</p>';
            html += '</div>';
            html += '</a>';
        });
        container.html(html);
    }

    function loadStudentBooksCards(subjectId) {
        var container = $('.student_books_cards');
        if (!container.length) {
            return;
        }
        var url = base_url + (container.attr('data-url') || 'ajaxcall/student_books_cards');
        if (subjectId && subjectId !== '') {
            url += '?subject=' + encodeURIComponent(subjectId);
        }
        $.ajax({
            method: 'GET',
            url: url,
            success: function(resp) {
                var parsed = parseLibraryResponse(resp);
                renderStudentBooksCards(parsed.data || []);
            },
            error: function() {
                renderStudentBooksCards([]);
            }
        });
    }

    if ($('.student_books_cards').length) {
        loadStudentBooksCards('');
    }

    $('.searchBook').on('click', function() {
        var subject = $.trim($('#filter_book_subject').val() || '');
        if ($('.student_books_cards').length) {
            loadStudentBooksCards(subject);
            return;
        }
        if (subject !== '') {
            targetTableUrl = $('.server_datatable').attr('data-url');
            dataTableObj.ajax.url(base_url + targetTableUrl + '?subject=' + encodeURIComponent(subject)).load();
        } else {
            toastr.error(ltr_select_subject_both_msg);
        }
    });

    $(document).on('click', '.addNewNotes', function() {
        var validchk = validate_form($(this).closest('form'));
        if (validchk == 'valid') {
            var formdata = new FormData($(this).closest('form')[0]);
            var sub = $.trim($('.filter_subject option:selected').val());
            var topic = $.trim($('.filter_chapter option:selected').val())
            var id = $('#note_id').val();
            formdata.append('id', id);
            formdata.append('subject', sub);
            formdata.append('topic', topic);
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/add_notes",
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {

                        toastr.success(resp['msg']);
                        setTimeout(function() {
                            window.location.reload(true);
                        }, 500);
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();
                        var no_data = $('.eac_page_re').html();
                        $('#add_note_popup').find('.mfp-close').trigger('click');
                        if (no_data != undefined) {
                            setTimeout(function() {
                                window.location.reload(true);
                            }, 500);
                        }

                    } else if (resp['status'] == '2') {
                        toastr.error(resp['msg']);
                    } else {
                        toastr.error(ltr_something_msg);
                        $('.edu_preloader').fadeOut();
                        return false;
                    }
                    // $('#add_book_popup').find('.mfp-close').trigger('click');
                    // $('#add_book_popup').find('form').trigger('reset');
                    // $('#add_book_popup [name="batch[]"]').next("span.select2-container").find('.select2-selection__choice').remove();
                    // $('#add_book_popup [name="batch[]"]').select2({ placeholder: ltr_select_batch });
                    // $('#add_book_popup').find('[name="subject"]').val('').trigger('change');
                    // $('#add_book_popup').find('[name="topic"]').val('').trigger('change');

                    // $(".fileNameShow").html("");
                    // $('input[name="title"]').val('');

                    // $('.edu_preloader').fadeOut();
                    $('#add_note_popup').find('.mfp-close').trigger('click');
                    $('.edu_preloader').fadeOut();
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    $('.edu_preloader').fadeOut();
                    return false;
                }
            });
        }
    });
    function renderStudentNotesCards(items) {
        var container = $('.student_notes_cards');
        var emptyBox = $('.student_notes_empty');
        if (!container.length) {
            return;
        }
        container.html('');
        if (!items || !items.length) {
            emptyBox.show();
            return;
        }
        emptyBox.hide();
        var html = '';
        $.each(items, function(_, item) {
            html += '<a class="library_doc_link" href="' + escapeLibraryText(item.view_url || '#') + '" target="_blank">';
            html += '<div class="library_doc_card">';
            html += '<div class="library_doc_icon"><img src="' + escapeLibraryText(libraryIconUrl()) + '" alt="icon" onerror="this.style.display=\'none\';"></div>';
            html += '<p class="library_doc_title">' + escapeLibraryText(item.title || '') + '</p>';
            html += '</div>';
            html += '</a>';
        });
        container.html(html);
    }

    function loadStudentNotesChapters(subjectId) {
        var chapterEl = $('#filter_notes_chapter');
        chapterEl.html('<option value="">' + ltr_select_chapter + '</option>').prop('disabled', true);
        if (subjectId === '') {
            renderStudentNotesCards([]);
            return;
        }
        $.ajax({
            method: 'GET',
            url: base_url + 'ajaxcall/student_notes_chapters?subject=' + encodeURIComponent(subjectId),
            success: function(resp) {
                var parsed = parseLibraryResponse(resp);
                var options = '<option value="">' + ltr_select_chapter + '</option>';
                if (parsed.data && parsed.data.length) {
                    $.each(parsed.data, function(_, chapter) {
                        options += '<option value="' + escapeLibraryText(chapter.id) + '">' + escapeLibraryText(chapter.chapter_name) + '</option>';
                    });
                    chapterEl.html(options).prop('disabled', false);
                } else {
                    chapterEl.html(options).prop('disabled', true);
                }
                renderStudentNotesCards([]);
            },
            error: function() {
                chapterEl.html('<option value="">' + ltr_select_chapter + '</option>').prop('disabled', true);
                renderStudentNotesCards([]);
            }
        });
    }

    function loadStudentNotesCards(subjectId, chapterId) {
        if ($.trim(subjectId) === '' || $.trim(chapterId) === '') {
            renderStudentNotesCards([]);
            return;
        }
        $.ajax({
            method: 'GET',
            url: base_url + 'ajaxcall/student_notes_cards?subject=' + encodeURIComponent(subjectId) + '&chapter=' + encodeURIComponent(chapterId),
            success: function(resp) {
                var parsed = parseLibraryResponse(resp);
                renderStudentNotesCards(parsed.data || []);
            },
            error: function() {
                renderStudentNotesCards([]);
            }
        });
    }

    $(document).on('change', '#filter_notes_subject', function() {
        var subject = $.trim($(this).val() || '');
        if ($('.student_notes_cards').length) {
            loadStudentNotesChapters(subject);
            return;
        }
        var chapterEl = $('#filter_notes_chapter');
        chapterEl.html('<option value="">' + ltr_select_chapter + '</option>').prop('disabled', true);
        if (subject !== '') {
            get_chapter(chapterEl, subject);
            chapterEl.prop('disabled', false);
        }
    });

    $(document).on('change', '#filter_notes_chapter', function() {
        if ($('.student_notes_cards').length) {
            var subject = $.trim($('#filter_notes_subject').val() || '');
            var chapter = $.trim($(this).val() || '');
            loadStudentNotesCards(subject, chapter);
        }
    });

    $('.searchNotes').on('click', function() {
        var subject = $.trim($('#filter_notes_subject').val() || '');
        var chapter = $.trim($('#filter_notes_chapter').val() || '');
        if ($('.student_notes_cards').length) {
            loadStudentNotesCards(subject, chapter);
            return;
        }
        if (subject !== '' && chapter !== '') {
            targetTableUrl = $('.server_datatable').attr('data-url');
            dataTableObj.ajax.url(base_url + targetTableUrl + '?subject=' + encodeURIComponent(subject) + '&chapter=' + encodeURIComponent(chapter)).load();
        } else {
            toastr.error(ltr_select_subject_both_msg);
        }
    });

    function edit_book_library(id, table_name, batch_id) {
        // alert(batch_id);	   
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/edit_library_module",
            data: {
                id: id,
                table_name: table_name
            },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                // console.log(resp);
                $('#add_book_popup').find('form').trigger('reset');
                $('#add_book_popup').find('[name="title"]').val(resp[0]['title']);
                $('#add_book_popup').find('[name="id"]').val(resp[0]['id']);
                // $('#add_book_popup').find('[name="subject"]').val(resp[0]['subject']).trigger('change');
                $('#add_book_popup').find('[name="file"]').val(resp[0]['file_name']);
                $('#add_book_popup').find('.fileNameShow').html(resp[0]['file_name']);
                $('#add_book_popup').find('#book_id').val(resp[0]['id']);
                $('[name="batch_id[]"]').val(batch_id.split(",")).trigger('change');
                setTimeout(function() {
                    $('#subject_id').val(resp[0]['subject']).trigger('change');
                }, 250);

            }
        });
    }
    $(document).on('click', '.addBookPop, .edit_book', function() {
        if ($(this).hasClass('addBookPop')) {
            $('#add_book_popup').find('.mfp-close').trigger('click');
            $('#add_book_popup').find('#myModalLabel1').html(ltr_add_book);
            $('#add_book_popup').find('.addNewBook').val(ltr_add);
            $('#add_book_popup').find('form').trigger('reset');
            $('#add_book_popup').find('[name="batch"]').val('').trigger('change');
            // $('#add_book_popup [name="batch[]"]').next("span.select2-container").find('.select2-selection_choice').remove();
            $('#add_book_popup [name="batch[]"]').select2({ placeholder: ltr_select_batch });
            $('#add_book_popup').find('[name="subject"]').val('').trigger('change');
            $('#add_book_popup').find('[name="topic"]').val('').trigger('change');
            $(".fileNameShow").html("");
            $('input[name="title"]').val('');
            $('#add_book_popup').find('#book_id').val('');
           
        } else {

            edit_book_library($(this).attr('data-id'), $(this).attr('data-table'), $(this).attr('data-batch'));
            $('#add_book_popup').find('.file_book').removeClass('require');
            $('#add_book_popup').find('.addNewBook').val(ltr_edit);
            $('#add_book_popup').find('#myModalLabel1').html(ltr_edit_book);
        }
          $.magnificPopup.open({
            items: {
                src: '#add_book_popup',
            },
            type: 'inline'
        });
      
    });


    //     $(document).on('click', '.addnotePop, .edit_note', function() {
    //         if ($(this).hasClass('addnotePop')) {
    //             $('#add_note_popup').find('.mfp-close').trigger('click');
    // 			$('#add_note_popup').find('#myModalLabel1').html(ltr_add_notes);
    // 			$('#add_note_popup').find('.addNewNotes').val(ltr_add);
    //             $('#add_note_popup').find('form').trigger('reset');
    //             $('#add_note_popup [name="batch[]"]').next("span.select2-container").find('.select2-selection_choice').remove();
    //             //$('#add_note_popup [name="batch[]"]').select2({placeholder: ltr_select_batch});
    //             $('#add_note_popup').find('[name="subject"]').val('').trigger('change');
    //             $('#add_note_popup').find('[name="topic"]').val('').trigger('change');
    //             $(".fileNameShow").html("");
    //             $('input[name="title"]').val('');
    // 			$('#add_note_popup').find('#note_id').val('');

    //         } else {
    //             $('#add_note_popup').find('.file_note').removeClass('require');
    //             $('#add_note_popup').find('.addNewNotes').val(ltr_edit);
    //             $('#add_note_popup').find('#myModalLabel1').html(ltr_edit_notes);
    //             $('#add_note_popup').find('[name="title"]').val($(this).closest('tr').find('td:eq(2)').text());
    //             // $('#add_note_popup').find('[name="batch[]"]').val($(this).closest('tr').find('td:eq(3)').text()).trigger('change');
    // 			$('#add_note_popup').find('[name="subject"]').val($(this).closest('tr').find('td:eq(4)').text()).trigger('change');
    // 			$('#add_note_popup').find('[name="file"]').val($(this).attr('data-file'));
    //             $('#add_note_popup').find('.fileNameShow').html($(this).attr('data-file'));
    // 			$('#add_note_popup').find('#note_id').val($(this).attr('data-id'));

    //             var batch = $(this).attr('data-batch');
    //             // $('[name="batch[]"]').val(batch.split(",")).trigger('change');

    //         }
    //         $.magnificPopup.open({
    //             items: {
    //                 src: '#add_note_popup',
    //             },
    //             type: 'inline'
    //         });
    //     });
    function edit_notes_library(id, table_name, batch_id, subject_id, topic_id) {
        // alert(batch_id);	   
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/edit_library_module",
            data: {
                id: id,
                table_name: table_name
            },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                $('#add_note_popup').find('[name="batch[]"]').val(batch_id.split(",")).trigger('change');
                setTimeout(function() {
                    $('#add_note_popup').find('[name="subject"]').val(resp[0]['subject']).trigger('change');
                }, 300);
                setTimeout(function() {
                    $('#add_note_popup').find('[name="topic"]').val(resp[0]['topic']).trigger('change');
                }, 350);

                $('#add_note_popup').find('[name="file"]').val(resp[0]['file_name']);
                $('#add_note_popup').find('.fileNameShow').html(resp[0]['file_name']);
                $('#add_note_popup').find('#note_id').val(resp[0]['id']);

            }
        });
    }
    $(document).on('click', '.addnotePop, .edit_note', function() {
        if ($(this).hasClass('addnotePop')) {
            $('#add_note_popup').find('.mfp-close').trigger('click');
            $('#add_note_popup').find('#myModalLabel1').html(ltr_add_notes);
            $('#add_note_popup').find('.addNewNotes').val(ltr_add);
            $('#add_note_popup').find('form').trigger('reset');
            $('#add_book_popup').find('[name="batch[]"]').val('').trigger('change');

            // $('#add_note_popup [name="batch[]"]').next("span.select2-container").find('.select2-selection_choice').remove();
            $('#add_note_popup [name="batch[]"]').select2({ placeholder: ltr_select_batch });
            $('#add_note_popup').find('[name="subject"]').val('').trigger('change');
            $('#add_note_popup').find('[name="topic"]').val('').trigger('change');
            $(".fileNameShow").html("");
            $('input[name="title"]').val('');
            $('#add_note_popup').find('#note_id').val('');
            
        } else {
           
            edit_notes_library($(this).attr('data-id'), $(this).attr('data-table'), $(this).attr('data-batch_id'), $(this).attr('data-subject_id'), $(this).attr('data-topic_id'));
            $('#add_note_popup').find('.file_note').removeClass('require');
            $('#add_note_popup').find('.addNewNotes').val(ltr_edit);
            $('#add_note_popup').find('#myModalLabel1').html(ltr_edit_notes);
            $('#add_note_popup').find('[name="title"]').val($(this).closest('tr').find('td:eq(2)').text());
        }
        $.magnificPopup.open({
            items: {
                src: '#add_note_popup',
            },
            type: 'inline'
        });
    });


    // 	$(document).on('click', '.addoldpaper_popup, .edit_oldpaper', function() {
    //         if ($(this).hasClass('addoldpaper_popup')) {
    //             $('#add_oldpaper_popup').find('.mfp-close').trigger('click');
    // 			$('#add_oldpaper_popup').find('#myModalLabel1').html(ltr_add_old_paper);
    // 			$('#add_oldpaper_popup').find('.addNewOldPaper').val(ltr_add);
    //             $('#add_oldpaper_popup').find('form').trigger('reset');
    //             $('#add_oldpaper_popup [name="batch[]"]').next("span.select2-container").find('.select2-selection_choice').remove();
    //             //$('#add_oldpaper_popup [name="batch[]"]').select2({placeholder: ltr_select_batch});
    //             $('#add_oldpaper_popup').find('[name="subject"]').val('').trigger('change');
    //             // $('#add_oldpaper_popup').find('[name="topic"]').val('').trigger('change');
    //             $(".fileNameShow").html("");
    //             $('input[name="title"]').val('');
    // 			$('#add_oldpaper_popup').find('#oldpaper_id').val('');

    //         } else {
    //             $('#add_oldpaper_popup').find('.file_old_paper').removeClass('require');
    //             $('#add_oldpaper_popup').find('.addNewOldPaper').val(ltr_edit);
    //             $('#add_oldpaper_popup').find('#myModalLabel1').html(ltr_edit_old_paper);
    //             $('#add_oldpaper_popup').find('[name="title"]').val($(this).closest('tr').find('td:eq(2)').text());
    //             // $('#add_oldpaper_popup').find('[name="batch[]"]').val($(this).closest('tr').find('td:eq(3)').text()).trigger('change');
    // 			$('#add_oldpaper_popup').find('[name="subject"]').val($(this).closest('tr').find('td:eq(4)').text()).trigger('change');
    // 			$('#add_oldpaper_popup').find('[name="file"]').val($(this).attr('data-file'));
    //             $('#add_oldpaper_popup').find('.fileNameShow').html($(this).attr('data-file'));
    // 			$('#add_oldpaper_popup').find('#oldpaper_id').val($(this).attr('data-id'));

    //             var batch = $(this).attr('data-batch');
    //             // $('[name="batch[]"]').val(batch.split(",")).trigger('change');

    //         }
    //         $.magnificPopup.open({
    //             items: {
    //                 src: '#add_oldpaper_popup',
    //             },
    //             type: 'inline'
    //         });
    //     });
    function edit_oldpaper_library(id, table_name, batch_id, subject_id) {
        // alert(batch_id);	   
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/edit_library_module",
            data: {
                id: id,
                table_name: table_name
            },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                $('#add_oldpaper_popup').find('[name="title"]').val(resp[0]['title']);
                $('#add_oldpaper_popup').find('[name="batch[]"]').val(batch_id.split(",")).trigger('change');
                setTimeout(function() {
                    $('#add_oldpaper_popup').find('[name="subject"]').val(resp[0]['subject']).trigger('change');
                }, 300);

                $('#add_oldpaper_popup').find('[name="file"]').val(resp[0]['file_name']);
                $('#add_oldpaper_popup').find('.fileNameShow').html(resp[0]['file_name']);
                $('#add_oldpaper_popup').find('#oldpaper_id').val(resp[0]['id']);

            }
        });
    }

    function resetformcommon() {
        $("select").closest("form").on("reset", function(ev) {
            var targetJQForm = $(ev.target);
            setTimeout((function() {
                this.find("select").trigger("change");
            }).bind(targetJQForm), 0);
        });
    }
    $(document).on('click', '.addoldpaper_popup, .edit_oldpaper', function() {
        if ($(this).hasClass('addoldpaper_popup')) {
            $('#add_oldpaper_popup').find('.mfp-close').trigger('click');
            $('#add_oldpaper_popup').find('#myModalLabel1').html(ltr_add_old_paper);
            $('#add_oldpaper_popup').find('.addNewOldPaper').val(ltr_add);
            $('#add_oldpaper_popup').find('form').trigger('reset');
            $('#add_oldpaper_popup [name="batch[]"]').next("span.select2-container").find('.select2-selection_choice').remove();
            $('#add_oldpaper_popup [name="batch[]"]').select2({ placeholder: ltr_select_batch });
            $('#add_oldpaper_popup').find('[name="subject"]').val('').trigger('change');
            // $('#add_oldpaper_popup').find('[name="topic"]').val('').trigger('change');
            $(".fileNameShow").html("");
            $('input[name="title"]').val('');
            $('#add_oldpaper_popup').find('#oldpaper_id').val('');
       
        } else {
           
            edit_oldpaper_library($(this).attr('data-id'), $(this).attr('data-table'), $(this).attr('data-batch_id'), $(this).attr('data-subject'));
            $('#add_oldpaper_popup').find('.file_old_paper').removeClass('require');
            $('#add_oldpaper_popup').find('.addNewOldPaper').val(ltr_edit);
            $('#add_oldpaper_popup').find('#myModalLabel1').html(ltr_edit_old_paper);
        }
       $.magnificPopup.open({
            items: {
                src: '#add_oldpaper_popup',
            },
            type: 'inline'
        });
    });



    $(document).on('click', '.addNewOldPaper', function() {
        var validchk = validate_form($(this).closest('form'));
        if (validchk == 'valid') {
            var formdata = new FormData($(this).closest('form')[0]);
            var sub = $.trim($('.filter_subject option:selected').val());
            var topic = $.trim($('.filter_chapter option:selected').val())
            formdata.append('subject', sub);
            formdata.append('topic', topic);
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/add_old_paper",
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {

                        toastr.success(resp['msg']);
                        setTimeout(function() {
                            window.location.reload(true);
                        }, 500);
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();
                        var no_data = $('.eac_page_re').html();
                        if (no_data != undefined) {
                            setTimeout(function() {
                                window.location.reload(true);
                            }, 500);
                        }


                    } else if (resp['status'] == '2') {
                        toastr.error(resp['msg']);
                    } else {
                        toastr.error(ltr_something_msg);
                        $('.edu_preloader').fadeOut();
                        return false;
                    }
                    // $('#add_book_popup').find('.mfp-close').trigger('click');
                    // $('#add_book_popup').find('form').trigger('reset');
                    // $('#add_book_popup [name="batch[]"]').next("span.select2-container").find('.select2-selection__choice').remove();
                    // $('#add_book_popup [name="batch[]"]').select2({ placeholder: ltr_select_batch });
                    // $('#add_book_popup').find('[name="subject"]').val('').trigger('change');
                    // $('#add_book_popup').find('[name="topic"]').val('').trigger('change');

                    // $(".fileNameShow").html("");
                    // $('input[name="title"]').val('');

                    // $('.edu_preloader').fadeOut();
                    $('#add_oldpaper_popup').find('.mfp-close').trigger('click');
                    $('.edu_preloader').fadeOut();
                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    $('.edu_preloader').fadeOut();
                    return false;
                }
            });
        }
    });
    $('.enrollNowSubmit').on('click', function() {
        var formdata = new FormData();
        formdata.append('batchId', $(this).attr('data-id'));
        formdata.append('email', $(this).attr('data-email'));
        formdata.append('name', $(this).attr('data-name'));
        formdata.append('mobile', $(this).attr('data-mobile'));

        // 		formdata.append('mobile','');

        var valid_check = validate_form($(this).closest('form'));
        var form = $(this).closest('form');
        if (valid_check == 'valid') {
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + 'front_ajax/enroll_check',
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    console.log(resp);
                    if (resp['status'] == '1') {
                        if (resp['payment_type'] == 1) {
                            $('.edu_preloader').fadeOut();
                            var data = resp['data'];
                            razorpay_form(data['amount'], data['batchId'], data['name'], data['email'], data['mobile']);
                        } else {
                            window.setTimeout(function() {
                                window.location.href = resp['url'];
                            }, 1000);
                        }

                    } else if (resp['status'] == '2') {
                        toastr.success("Course purchased successfully.");
                        window.setTimeout(function() {
                            window.location.href = base_url + 'student/my-course';
                        }, 1000);
                    } else {
                        toastr.error(resp['msg']);
                    }
                    $('.edu_preloader').fadeOut();
                },
                error: function(resp) {
                    toastr.error("Something went wrong, please try again.");
                    $('.edu_preloader').fadeOut();
                }
            });
        }
    });

    function razorpay_form(totalAmount, product_id, name, email, mobile) {

        var options = {
            "key": rzp_key,
            "amount": totalAmount * 100, // 2000 paise = INR 20
            "name": name,
            "image": site_logo,
            "handler": function(response) {
                console.log(response);
                $.ajax({
                    url: base_url + 'front_ajax/razorPaySuccess',
                    type: 'post',
                    dataType: 'json',
                    data: {
                        razorpay_payment_id: response.razorpay_payment_id,
                        totalAmount: totalAmount,
                        product_id: product_id,
                        name: name,
                        email: email,
                        mobile: mobile
                    },
                    success: function(msg) {
                        toastr.success("Course purchased successfully.");
                        window.setTimeout(function() {
                            // window.location.href = base_url + 'student/courses-data/All';
                            window.location.href = base_url + 'student/my-course';
                        }, 1000);
                    }
                });
            },
            "theme": {
                "color": "#528FF0"
            },
            "prefill": {
                "name": name,
                "email": email,
                "contact": '91' + mobile
            },
        };
        var rzp1 = new Razorpay(options);
        rzp1.open();

    };

    /** Notification**/
    var counting = 0;
    $('.notification-info').on("click", function() {
        var id = $('#student_id').val();
        if (counting == '0') {
            $('.recent-notification').addClass('show');
            counting++;

            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/change_notification_status",
                data: {
                    id: id
                },

                success: function(resp) {

                    var resp = $.parseJSON(resp);

                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                }
            });
        } else {
            $('.recent-notification').removeClass('show');
            counting--;
        }
    });

    $(".recent-notification, .notification-info").on('click', function(event) {
        event.stopPropagation();

    });

    $('body').on("click", function() {
        if (counting == '1') {
            $('.recent-notification').removeClass('show');
            counting--;
        }
    });

    // 	 $('.filter_batches').on('change', function(){
    //             var id = $('.filter_batches').val();

    //             	$.ajax({
    //             			method: "POST",
    //             			url: base_url+"ajaxcall/batch_data",
    //             			data: {
    //             			    id : id
    //             			},

    //             			success: function(resp){

    //             			    var resp = $.parseJSON(resp);
    //             			    $('#allbatchdata').html(resp.data);

    //             			},
    //             			error:function(resp){
    //             				toastr.error(ltr_something_msg);
    //             			}
    //             		});
    // 	 }); 

    $('.filter_batches_teacher').on('change', function() {
        var id = $('.filter_batches_teacher').val();

        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/batch_data_teacher",
            data: {
                id: id
            },

            success: function(resp) {

                var resp = $.parseJSON(resp);
                $('#allbatchdata_teacher').html(resp.data);

            },
            error: function(resp) {
                toastr.error(ltr_something_msg);
            }
        });
    });


    $('.filter_stud_batches').on('change', function() {
        var id = $('.filter_stud_batches').val();

        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/batch_data_student",
            data: {
                id: id
            },

            success: function(resp) {

                var resp = $.parseJSON(resp);
                $('#student_batch_data').html(resp.data);

            },
            error: function(resp) {
                toastr.error(ltr_something_msg);
            }
        });
    });


    $(document).on('click', '.changeprvButton', function() {
        var id = $(this).attr('data-id');
        var preview_type = $(this).val();
        // alert(preview_type);                
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/preview_change",
            data: { 'id': id, 'preview_type': preview_type },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                if (resp['status'] == '1') {
                    toastr.success(ltr_status_msg);
                    targetTableUrl = $('.server_datatable').attr('data-url');
                    dataTableObj.ajax.url(base_url + targetTableUrl).load();
                } else {
                    toastr.error(ltr_something_msg);
                }
            },
            error: function(resp) {
                toastr.error(ltr_something_msg);
            }
        });

    });


    $('#category_dropdown').on('change', function() {


        if ($(this).hasClass('category_dropdown')) {
            $('#category_dropdown').addClass("require");
            $('#subcategory_dropdown').addClass("require");
        } else {
            $('#category_dropdown').removeClass("require");
            $('#subcategory_dropdown').removeClass("require");
        }
        var category_id = this.value;
        // alert(category_id);
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/subcategory_data",
            data: {
                category_id: category_id
            },
            cache: false,
            success: function(result) {
                var resp = $.parseJSON(result);
                if (resp['status'] == '1') {
                    var subcat = '';
                    for (var k = 0; k < resp.data.length; k++) {
                        subcat += '<option value="' + resp.data[k]['id'] + '">' + resp.data[k]['name'] + '</option>';
                    }
                    $("#subcategory_dropdown").html(subcat);
                } else {
                    var subcat = '<option value="">' + ltr_no_result + '</option>';
                    $("#subcategory_dropdown").html(subcat);
                }
            }
        });
    });

    $('.single_batch_sub').on('change', function() {
        var batch_id = this.value;

        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/single_batchdata",
            data: { 'batch_id': batch_id },
            success: function(resp) {
                var resp = $.parseJSON(resp);

                $("#subject_dropdown").html(resp.data);


            },
            error: function(resp) {
                toastr.error(ltr_something_msg);
            }
        });
    });

    $('.courseData').on('click', function() {
        var batch_id = $(this).attr('data-batchId');
        //  alert(batch_id);
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/my_batchcourse",
            data: { 'id': batch_id },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                console.log(resp);
                if (resp['status'] == '1') {
                    setTimeout(function() {
                        // 			 	var pageURL = $(location).attr("href");
                        // alert(pageURL);
                        window.location.reload(true);
                    }, 500);
                }
            },
            error: function(resp) {
                toastr.error(ltr_something_msg);
            }
        });
    });


    $(document).on('click', '#search_button', function(e) {
        var course = $('#search_field').val();
        $.ajax({
            method: "POST",
            url: base_url + 'front_ajax/search_student_batch',
            data: { 'course_name': course },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                $('#search_data_course').html(resp.data);

            },
            error: function(resp) {
                toastr.error(ltr_something_msg);
            }
        });

    });


    if ($("#search_field").length) {

        var input = document.getElementById("search_field");
        input.addEventListener("keyup", function(event) {
            if (event.keyCode === 13) {
                event.preventDefault();

                $("#search_button").trigger("click");
            }
        });
    }


    $(document).on('click', '.subcatData', function() {
        var id = $(this).attr('data-id');
        $.ajax({
            method: "POST",
            url: base_url + 'front_ajax/search_student_cat',
            data: { 'id': id },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                $('#search_data_course').html(resp.data);
            },
            error: function(resp) {
                toastr.error(ltr_something_msg);
            }
        });

    });


    (function() {
        var
            form = $('.form'),
            cache_width = form.width(),
            a4 = [595.28, 841.89]; // for a4 size paper width and height  

        $('#create_pdf').on('click', function() {
            $('body').scrollTop(0);
            $(this).hide();
            createPDF();
        });
        //create pdf  
        function createPDF() {
            getCanvas().then(function(canvas) {
                var
                    img = canvas.toDataURL("image/png"),
                    doc = new jsPDF({
                        unit: 'px',
                        format: [545.28, 725],
                        orientation: 'landscape'
                    });

                doc.addImage(img, 'JPEG', 20, 20);
                doc.save('<?php echo $this->session->userdata("name");?>"+".pdf');
                form.width(cache_width);
            });
        }

        // create canvas object  
        function getCanvas() {
            form.width((a4[0] * 1)).css('max-width', 'none');
            return html2canvas(form, {
                imageTimeout: 2000,
                removeContainer: true
            });
        }

    }());

    /* 
     * jQuery helper plugin for examples and tests 
     */

    //     $(document).on('click','#dwl_create_pdf',function(){

    //     var pdfu = $(this).attr('data-pdfu');
    //     var pdfb = $(this).attr('data-pdfb');
    //     var base_url = $(this).attr('data-pdf_url');
    //         if(pdfu){
    //         	$.ajax({
    // 				method: "POST",
    // 				url: base_url+'ajaxcall/certificate_pdf_view',
    // 				data: {'pdfb':pdfb, 'pdfu':pdfu},
    // 				success: function(resp){
    // 					var resp = $.parseJSON(resp);
    // 					if(resp['status'] == '1'){
    // 					    var file_path = resp['filesUrl']+resp['fileName'];
    //                         var a = document.createElement('A');
    //                         a.href = file_path;
    //                         a.download = file_path.substr(file_path.lastIndexOf('/') + 1);
    //                         document.body.appendChild(a);
    //                         a.click();
    //                         document.body.removeChild(a);
    // 					}else if(resp['status'] == '2'){
    // 						console.log(resp['msg']);
    // 					}else{
    // 						console.log('Something went wrong, Please try again.');
    // 					}
    // 					$('.edu_preloader').fadeOut();
    // 				},
    // 				error:function(resp){
    // 					console.log('Something went wrong, Please try again.');
    // 					$('.edu_preloader').fadeOut();
    // 				}
    // 			});   
    //         }
    //     });
    //     (function ($) {  
    //         $.fn.html2canvas = function (options) {  
    //             var date = new Date(),  
    //             $message = null,  
    //             timeoutTimer = false,  
    //             timer = date.getTime();  
    //             html2canvas.logging = options && options.logging;  
    //             html2canvas.Preload(this[0], $.extend({  
    //                 complete: function (images) {  
    //                     var queue = html2canvas.Parse(this[0], images, options),  
    //                     $canvas = $(html2canvas.Renderer(queue, options)),  
    //                     finishTime = new Date();  

    //                     $canvas.css({ position: 'absolute', left: 0, top: 0 }).appendTo(document.body);  
    //                     $canvas.siblings().toggle();  

    //                     $(window).click(function () {  
    //                         if (!$canvas.is(':visible')) {  
    //                             $canvas.toggle().siblings().toggle();  
    //                             throwMessage("Canvas Render visible");  
    //                         } else {  
    //                             $canvas.siblings().toggle();  
    //                             $canvas.toggle();  
    //                             throwMessage("Canvas Render hidden");  
    //                         }  
    //                     });  
    //                     throwMessage('Screenshot created in ' + ((finishTime.getTime() - timer) / 1000) + " seconds<br />", 4000);  
    //                 }  
    //             }, options));  

    //             function throwMessage(msg, duration) {  
    //                 window.clearTimeout(timeoutTimer);  
    //                 timeoutTimer = window.setTimeout(function () {  
    //                     $message.fadeOut(function () {  
    //                         $message.remove();  
    //                     });  
    //                 }, duration || 2000);  
    //                 if ($message)  
    //                     $message.remove();  
    //                 $message = $('<div ></div>').html(msg).css({  
    //                     margin: 0,  
    //                     padding: 10,  
    //                     background: "#000",  
    //                     opacity: 0.7,  
    //                     position: "fixed",  
    //                     top: 10,  
    //                     right: 10,  
    //                     fontFamily: 'Tahoma',  
    //                     color: '#fff',  
    //                     fontSize: 12,  
    //                     borderRadius: 12,  
    //                     width: 'auto',  
    //                     height: 'auto',  
    //                     textAlign: 'center',  
    //                     textDecoration: 'none'  
    //                 }).hide().fadeIn().appendTo('body');  
    //             }  
    //         };  
    //     })(jQuery);   

    $(document).on('click', '#dwl_create_pdf', function() {

        var pdfu = $(this).attr('data-pdfu');
        var pdfb = $(this).attr('data-pdfb');
        var base_url = $(this).attr('data-pdf_url');
        if (pdfu) {
            $.ajax({
                method: "POST",
                url: base_url + 'ajaxcall/certificate_pdf_view',
                data: { 'pdfb': pdfb, 'pdfu': pdfu },
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        var file_path = resp['filesUrl'] + resp['fileName'];
                        var a = document.createElement('A');
                        a.href = file_path;
                        a.download = file_path.substr(file_path.lastIndexOf('/') + 1);
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                    } else if (resp['status'] == '2') {
                        console.log(resp['msg']);
                    } else {
                        console.log('Something went wrong, Please try again.');
                    }
                    $('.edu_preloader').fadeOut();
                },
                error: function(resp) {
                    console.log('Something went wrong, Please try again.');
                    $('.edu_preloader').fadeOut();
                }
            });
        }
    });
    (function($) {
        $.fn.html2canvas = function(options) {
            var date = new Date(),
                $message = null,
                timeoutTimer = false,
                timer = date.getTime();
            html2canvas.logging = options && options.logging;
            html2canvas.Preload(this[0], $.extend({
                complete: function(images) {
                    var queue = html2canvas.Parse(this[0], images, options),
                        $canvas = $(html2canvas.Renderer(queue, options)),
                        finishTime = new Date();

                    $canvas.css({ position: 'absolute', left: 0, top: 0 }).appendTo(document.body);
                    $canvas.siblings().toggle();

                    $(window).click(function() {
                        if (!$canvas.is(':visible')) {
                            $canvas.toggle().siblings().toggle();
                            throwMessage("Canvas Render visible");
                        } else {
                            $canvas.siblings().toggle();
                            $canvas.toggle();
                            throwMessage("Canvas Render hidden");
                        }
                    });
                    throwMessage('Screenshot created in ' + ((finishTime.getTime() - timer) / 1000) + " seconds<br />", 4000);
                }
            }, options));

            function throwMessage(msg, duration) {
                window.clearTimeout(timeoutTimer);
                timeoutTimer = window.setTimeout(function() {
                    $message.fadeOut(function() {
                        $message.remove();
                    });
                }, duration || 2000);
                if ($message)
                    $message.remove();
                $message = $('<div ></div>').html(msg).css({
                    margin: 0,
                    padding: 10,
                    background: "#000",
                    opacity: 0.7,
                    position: "fixed",
                    top: 10,
                    right: 10,
                    fontFamily: 'Tahoma',
                    color: '#fff',
                    fontSize: 12,
                    borderRadius: 12,
                    width: 'auto',
                    height: 'auto',
                    textAlign: 'center',
                    textDecoration: 'none'
                }).hide().fadeIn().appendTo('body');
            }
        };
    })(jQuery);

    $(document).on('change', '.get_teacher_subject', function() {

        var batchId = $(this).val();
        // alert(batchId);
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/get_teacher_subject",
            data: { 'batch_id': batchId },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                // console.log(resp);
                if (resp['status'] == '1') {
                    $('.teacher_subject').html(resp['html']);

                }
                if (val_sub1 != '') {
                    $('#homeworkPopup [name="subject_id"]').val(val_sub1).trigger('change');
                }
            },
            error: function(msg) {
                toastr.error(ltr_something_msg);
            }
        });


    });


    $(document).on('change', '.get_batch_price', function() {
        var batchId = $(this).val();

        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/get_batchPrice",
            data: { 'batch_id': batchId },
            success: function(resp) {
                var resp = $.parseJSON(resp);
                if (resp['status'] == '1') {
                    // console.log(resp.data['batch_type']);
                    if (resp.data['batch_type'] == '2') {
                        // 	$('.batchPrice_set').addClass(batch_price);

                        $('.batch_price').val(resp.data['price']);

                    } else if (resp.data['batch_type'] == '1') {
                        $('.batch_price').val('free');
                    } else {
                        toastr.error(ltr_something_msg);
                    }

                }
            },
            error: function(msg) {
                toastr.error(ltr_something_msg);
            }
        });


    });

    $('.add_batch_fileds').on('click', function() {

        function className_bat(length) {
            for (var s = ''; s.length < length; s += 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'.charAt(Math.random() * 62 | 0));
            return s;
        }
        var optionArr = $.parseJSON($('.subjectArrayDiv').html());

        var options = '<option value="">' + ltr_select_subject + '</option>';
        if (optionArr.length) {
            var i;
            for (i = 0; i < optionArr.length; ++i) {
                options += '<option value="' + optionArr[i]['id'] + '">' + optionArr[i]['batch_name'] + '</option>';
            }
        }

        var appendHtml = '<div class="parentRow"><div class="col-lg-6 col-md-6 col-sm-12 col-12"><div class="form-group"><select name="batch_id[]" class="form-control require edu_selectbox_with_search get_batch_price" input_class="set_batch_price" data-placeholder="' + ltr_select_batch + '">' + options + '</select></div></div><div class="col-lg-6 col-md-6 col-sm-12 col-12 batch_price"> <input type="text" class="form-control require batchPrice_set" bt_price="' + className_bat(8) + '" maxlength="5"  placeholder="Price" name="price[]" value=""><div class="edu_detele_row_wrapper"><i class="icofont-ui-delete removeRow" title="Remove"></i></div></div></div></div>';

        $('.batch_new_fields_add').append(appendHtml);
        // $(this).closest('.parentFormWrappr').find('.parentRow:first').before(appendHtml);
        $(this).closest('.parentFormWrappr').find('.parentRow:first select').select2({
            placeholder: $(this).attr("data-placeholder"),
            width: '100%'
        });

    });

    $(document).on('click', '.removeRow', function() {
        if ($(this).closest('.parentFormWrappr').find('.parentRow').length == 1) {
            toastr.error(ltr_can_remove_msg);
            return false;
        } else {
            $(this).closest('.parentRow').remove();
        }
    });

    $(document).on('click', '.off_pay_popup', function() {

        $.magnificPopup.open({
            items: {
                src: '#offline_payment_popup',
            },
            type: 'inline'
        });
    });


    /*multi admin start*/
    $(document).on('click', '.addAdmin', function() {
        var validchk = validate_form($(this).closest('form'));
        if (validchk == 'valid') {
            var formdata = new FormData($(this).closest('form')[0]);
            var id = $(this).attr('data-id');
            formdata.append('id', id);
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
            $.ajax({
                method: "POST",
                url: base_url + "ajaxcall/add_admin",
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp['status'] == '1') {
                        toastr.success(resp['msg']);
                        targetTableUrl = $('.server_datatable').attr('data-url');
                        dataTableObj.ajax.url(base_url + targetTableUrl).load();
                        $('#input_feilds_teacher').find('[name="teach_image"]').removeClass('error');
                        var no_data = $('.eac_page_re').html();
                        if (no_data != undefined) {
                            setTimeout(function() {
                                window.location.reload(true);
                            }, 500);
                        }
                    } else if (resp['status'] == '2') {
                        toastr.error(resp['msg']);
                        $('.edu_preloader').fadeOut();
                        return false;
                    } else {
                        toastr.error(ltr_something_msg);
                        $('.edu_preloader').fadeOut();
                        return false;
                    }
                    $('.edu_preloader').fadeOut();
                    $('#input_feilds_admin').find('.mfp-close').trigger('click');

                },
                error: function(resp) {
                    toastr.error(ltr_something_msg);
                    $('.edu_preloader').fadeOut();
                    return false;
                }
            });
        }
    });

    $(document).on('click', '.addAdminPop, .edit_admin', function() {
         
        if ($(this).hasClass('addAdminPop')) {
            if (($('#input_feilds_admin').find('[name="admin_image"]').hasClass('require')) == false) {
                $('#input_feilds_admin').find('[name="admin_image"]').addClass('require');
            }
            $('#input_feilds_admin').find('form').trigger('reset');
            $('#input_feilds_admin').find('#PopupTitle').html('add user');
            $('#input_feilds_admin').find('.addAdmin').attr('data-id', '').val('add user');
            $('#input_feilds_admin').find('[name="password"]').addClass('require').closest('.form-group').find('label sup').removeClass('hide');
            $('#input_feilds_admin').find('[name="email"]').removeAttr('readonly');
            $('#input_feilds_admin').find('.fileNameShow').html('');
            $('#input_feilds_admin').find('[name="teach_gender"]').val('').trigger('change');
            // 		$('#input_feilds_admin').find('[name="primary_color"]').val('#4d4a81');
            // 		$('#input_feilds_admin').find('[name="border_color"]').val('#e7e7e9');
            // 		$('#input_feilds_admin').find('[name="font_color"]').val('#888888');
            // 		$myColorPicker = $('input.color').colorPicker({
            // 			customBG: '#222',

            // 			init: function(elm, colors) { // colors is a different instance (not connected to colorPicker)
            // 				elm.style.backgroundColor = elm.value;
            // 				elm.style.color = colors.rgbaMixCustom.luminance > 0.22 ? '#222' : '#ddd';
            // 			},
            // 		}).each(function(idx, elm) { });
        } else {
           
            $('#input_feilds_admin').find('form').trigger('reset');
            $('#input_feilds_admin').find('[name="admin_image"]').removeClass('require');
            $('#input_feilds_admin').find('#PopupTitle').html('Edit user');
            $('#input_feilds_admin').find('.addAdmin').attr('data-id', $(this).attr('data-id')).val("update user");
            var ttt = $(this).closest('tr').find('td:eq(2)').find('a').attr('data-word');
            if (ttt != undefined) {
                $('#input_feilds_admin').find('[name="name"]').val(ttt);
            } else {
                $('#input_feilds_admin').find('[name="name"]').val($(this).closest('tr').find('td:eq(2)').text());
            }
            $('#input_feilds_admin').find('[name="email"]').val($(this).closest('tr').find('td:eq(3)').text()).attr('readonly', 'readonly');
            $('#input_feilds_admin').find('[name="teach_gender"]').val($(this).closest('tr').find('td:eq(5)').text()).trigger('change');
            $('#input_feilds_admin').find('[name="password"]').removeClass('require').closest('.form-group').find('label sup').addClass('hide');
            $('#input_feilds_admin').find('.fileNameShow').html($(this).attr('data-img'));
            // 		$('#input_feilds_admin').find('[name="primary_color"]').val($(this).attr('data-primarycolor'));
            // 		$('#input_feilds_admin').find('[name="border_color"]').val($(this).attr('data-bordercolor'));
            // 		$('#input_feilds_admin').find('[name="font_color"]').val($(this).attr('data-fontcolor'));
            // 		$myColorPicker = $('input.color').colorPicker({
            // 			customBG: '#222',
            // 			init: function(elm, colors) { // colors is a different instance (not connected to colorPicker)
            // 				elm.style.backgroundColor = elm.value;
            // 				elm.style.color = colors.rgbaMixCustom.luminance > 0.22 ? '#222' : '#ddd';
            // 			},
            // 		}).each(function(idx, elm) {
            // 		});
        }
        $.magnificPopup.open({
            items: {
                src: '#input_feilds_admin',
            },
            type: 'inline'
        });
    });
    /*multi admin end */


    $('.filter_by_admin').on('click', function() {
        if ($('.filter_admin').val() == '') {
            toastr.error(ltr_select_subject_msg);
            return false;
        } else {
            targetTableUrl = $('.server_datatable').attr('data-url');
            var admin = $('.filter_admin').val();
            dataTableObj.ajax.url(base_url + targetTableUrl + '?admin=' + admin).load();

        }
        $('.create_ppr_popup').hide();
    });

});

$('.filter_by_admin').on('click', function() {
    var admin_id = $('.filter_admin').val();
    var batch_id = $('.filter_batches').val();
    $.ajax({
        method: "POST",
        url: base_url + "ajaxcall/batch_data",
        data: {
            id: batch_id,
            admin_id: admin_id
        },

        success: function(resp) {

            var resp = $.parseJSON(resp);
            $('#allbatchdata').html(resp.data);
            if (typeof window.initProgressBars === 'function') {
                window.initProgressBars();
            }

        },
        error: function(resp) {
            toastr.error(ltr_something_msg);
        }
    });
});


$('.edit_batch_hide_fileds').hide();
$('.batchPrice').hide();
$('.payMode').on('click', function() {
    var payMode = $(this).val()
    if (payMode == 'Online') {
        $('.edit_batch_hide_fileds').hide();
        $('.batchPrice').hide();
        $('.multibatchAdd').show();
        $('.multibatchr').addClass("require");
    } else {
        $('.edit_batch_hide_fileds').show();
        $('.batchPrice').show();
        $('.multibatchAdd').hide();
        $('.multibatchr').removeClass("require");
    }
    // alert(payMode);
});
$(document).on('click', '.edit_teacher,.edit_admin ', function() {
   
    var id = $(this).attr('data-id');
    $.ajax({
        method: "POST",
        url: base_url + "ajaxcall/getdatateacher",
        data: { id: id },
        success: function(resp) {

            var resp = $.parseJSON(resp);
            //   console.log(resp);
            if (resp.academics == 1) {
                $('.academics').prop('checked', 'checked')
            } else {
                console.log("hello");
                $('.academics').prop('checked', false)
            }
            if (resp.live_class == 1) {
                $('.live_class').prop('checked', 'checked')
            } else {
                console.log("hello");
                $('.live_class').prop('checked', false)
            }
            if (resp.notice == 1) {
                $('.notice').prop('checked', 'checked')
            } else { $('.notice').prop('checked', false) }
            if (resp.assignment == 1) {
                $('.assignment').prop('checked', 'checked')
            } else { $('.assignment').prop('checked', false) }
            if (resp.video_lecture == 1) {
                $('.video_lecture').prop('checked', 'checked')
            } else { $('.video_lecture').prop('checked', false) }
            if (resp.course_content == 1) {
                $('.course_content').prop('checked', 'checked')
            } else { $('.course_content').prop('checked', false) }
            if (resp.question_manager == 1) {
                $('.question_manager').prop('checked', 'checked')
            } else { $('.question_manager').prop('checked', false) }
            if (resp.exam == 1) {
                $('.exam').prop('checked', 'checked')
            } else { $('.exam').prop('checked', false) }
            if (resp.student_manage == 1) {
                $('.student_manage').prop('checked', 'checked')
            } else { $('.student_manage').prop('checked', false) }
            if (resp.gallary_manage == 1) {
                $('.gallary_manage').prop('checked', 'checked')
            } else { $('.gallary_manage').prop('checked', false) }
            if (resp.library_manager == 1) {
                $('.library_manager').prop('checked', 'checked')
            } else { $('.library_manager').prop('checked', false) }
            if (resp.teacher_manager == 1) {
                $('.teacher_manager').prop('checked', 'checked')
            } else { $('.teacher_manager').prop('checked', false) }
        },
        error: function(resp) {
            toastr.error(ltr_something_msg);
            $('.edu_preloader').fadeOut();
        }
    });
});
$(".remove_svg").hover(function(){
  $('.hint').css("display", "block");
  }, function(){
  $('.hint').css("display", "none");
});
$(document).on('click', '.themesColorAdd', function() {
        if (typeof window.nexSyncThemeSpectrumHex === 'function') {
            window.nexSyncThemeSpectrumHex();
        }
       var formdata = new FormData($(this).closest('form')[0]);
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/themesOption",
            data: formdata,
            processData: false,
            contentType: false,
            success: function(resp) {
                var resp = $.parseJSON(resp);
                if (resp['status'] == '1') {
                    toastr.success(resp['msg']);
                    setTimeout(function(){ window.location.reload();},1000);
                } else if (resp['status'] == '2') {
                    toastr.error(resp['msg']);
                } else {
                    toastr.error(ltr_something_msg);
                }
                $('#questionPopup').find('.mfp-close').trigger('click');
                $('.edu_preloader').fadeOut();
              
            },
            error: function(resp) {
                toastr.error(ltr_something_msg);
                $('.edu_preloader').fadeOut();
            }
        });
    });
var x = 1; 
$(document).on('click', '.remove_button', function(e){
e.preventDefault();
$(this).parent('li').remove();
x--; 
});
$('.quetion_hide_show').hide();
$('.create_question_new').hide();
  
 $(document).on('click','#addQuestion',function(){
    var chk = $(this).val();
    // alert(chk);
    if($(this).is(":checked")) {
        $(".quetion_hide_show").show(300);
        $('#addQuestion').val('1');
    } else {
        $(".quetion_hide_show").hide(200);
        $('#addQuestion').val('');
    }
});
$(document).on('click','#CreateQuestion',function(){
    var chk = $(this).val();
    // alert(chk);
    if($(this).is(":checked")) {
        $(".create_question_new").show(300);
        $('#CreateQuestion').val('1');
    } else {
        $(".create_question_new").hide(200);
        $('#CreateQuestion').val('');
    }
});
$(".marking_value").hide();
$(document).on('click','#add_marking',function(){
    var chk = $(this).val();
    // alert(chk);
    if($(this).is(":checked")) {
        $(".marking_value").show(300);
        $(".markingNegative").addClass('require');
    } else {
        $(".marking_value").hide(200);
         $(".markingNegative").removeClass('require');
    }
});
function nexAppendExamSectionRow(title, inst, count, rowsSelector) {
    var $host = rowsSelector ? $(rowsSelector) : $('#examSectionsRows');
    if (!$host.length) {
        $host = $('#examSectionsRows');
    }
    var $r = $('<div class="exam-sec-row row align-items-end mb-2"></div>');
    $r.append('<div class="col-md-4 mb-2 mb-md-0"><label class="small d-block font-weight-bold">Section title</label><input type="text" class="form-control sec-title" placeholder="e.g. Quantitative"></div>');
    $r.append('<div class="col-md-5 mb-2 mb-md-0"><label class="small d-block font-weight-bold">Instructions (optional)</label><input type="text" class="form-control sec-inst" placeholder="Shown above questions"></div>');
    $r.append('<div class="col-md-2 mb-2 mb-md-0"><label class="small d-block font-weight-bold"># Qs</label><input type="number" min="1" class="form-control sec-count" placeholder="10"></div>');
    $r.append('<div class="col-md-1 mb-2 mb-md-0"><label class="small d-block">&nbsp;</label><button type="button" class="btn btn-sm btn-outline-danger btn-block exam-sec-remove" title="Remove">&times;</button></div>');
    $r.find('.sec-title').val(title || '');
    $r.find('.sec-inst').val(inst || '');
    if (count !== undefined && count !== null && count !== '') {
        $r.find('.sec-count').val(count);
    }
    $host.append($r);
}
$(document).on('click', '#examSectionAddRow', function() {
    nexAppendExamSectionRow('', '', '');
});
$(document).on('click', '#examSectionClear', function() {
    $('#examSectionsRows').empty();
});
$(document).on('click', '#examSectionAddRowModal', function() {
    nexAppendExamSectionRow('', '', '', '#examSectionsRowsCreateModal');
});
$(document).on('click', '#examSectionClearModal', function() {
    $('#examSectionsRowsCreateModal').empty();
});
$(document).on('click', '.exam-sec-remove', function() {
    $(this).closest('.exam-sec-row').remove();
});

$('.paper_update_edit').hide();    
$(document).on('click', '.edit_paper_manage', function() {
    var id = $(this).attr('data-id'); 
    $('.PaperTable').hide();
    $.ajax({
        method: "POST",
        url: base_url + "ajaxcall/paper_manage_edit",
        data: { id: id },
        success: function(resp) {
            $('.paper_update_edit').show();
            var resp = $.parseJSON(resp);
            // console.log(resp);
            $('.edit_manage_paper').find('form').trigger('reset');
              $('.edit_manage_paper').find('[name="modifyType"]').val('existing');
              $('.edit_manage_paper').find('[name="type"]').val('').trigger('change');
                $('.edit_manage_paper').find('[name="batch_ids[]"]').val(null).trigger('change');
                  $('input[name="name"]').val('');
                    $('input[name="mock_sheduled_date"]').val('');
                     $('input[name="mock_sheduled_time"]').val('');
                       $('input[name="time_duration"]').val('');
                         $('input[name="mock_sheduled_date"]').val('');
                          $('input[name="mock_sheduled_date"]').val('');
            setTimeout(function() {
                $('.q_data .question_m').remove();
                $('#examSectionsRows').empty();
                var sj = resp['exam_paper'][0]['sections_json'];
                if (sj) {
                    try {
                        var arr = (typeof sj === 'string') ? JSON.parse(sj) : sj;
                        if ($.isArray(arr)) {
                            $.each(arr, function(_, s) {
                                nexAppendExamSectionRow(s.title || '', s.instruction || '', s.count || '');
                            });
                        }
                    } catch (e) {}
                }
                $('.edit_manage_paper').find('[name="name"]').val(resp['exam_paper'][0]['name']);
                $('.edit_manage_paper').find('[name="expid"]').val(resp['exam_paper'][0]['id']);
                $('.edit_manage_paper').find('[name="modifyType"]').val('existing');
                $('.edit_manage_paper').find('[name="type"]').val(resp['exam_paper'][0]['type']).trigger('change');
                $('.edit_manage_paper').find('[name="mock_sheduled_date"]').val(resp['exam_paper'][0]['mock_sheduled_date']);
                $('.edit_manage_paper').find('[name="mock_sheduled_time"]').val(resp['exam_paper'][0]['mock_sheduled_time']);
                $('.edit_manage_paper').find('[name="time_duration"]').val(resp['exam_paper'][0]['time_duration']);
                if(resp['exam_batch_ids'] && resp['exam_batch_ids'].length){
                    $('.edit_manage_paper').find('[name="batch_ids[]"]').val(resp['exam_batch_ids']).trigger('change');
                }else{
                    $('.edit_manage_paper').find('[name="batch_ids[]"]').val(resp['exam_paper'][0]['batch_id'] ? [resp['exam_paper'][0]['batch_id']] : null).trigger('change');
                }
                $('#examEditFolderId').val(resp['exam_folder_id'] ? resp['exam_folder_id'] : '');
                var _sh = parseInt(resp['exam_paper'][0]['shuffle_options'] || 0, 10) === 1;
                $('#examNexShuffle').prop('checked', _sh);
                $('#examNexMaxAttempts').val(resp['exam_paper'][0]['max_attempts'] ? resp['exam_paper'][0]['max_attempts'] : '');
                $('#examNexShowReview').val((resp['exam_paper'][0]['show_exam_review'] === 0 || resp['exam_paper'][0]['show_exam_review'] === '0') ? '0' : '1');
                $('#examNexPassPct').val(resp['exam_paper'][0]['passing_percent'] !== undefined && resp['exam_paper'][0]['passing_percent'] !== null && resp['exam_paper'][0]['passing_percent'] !== '' ? resp['exam_paper'][0]['passing_percent'] : '');
                $('.edit_manage_paper').find('[name="mock_sheduled_date"]').val(resp['exam_paper'][0]['mock_sheduled_date']);
                $('.edit_manage_paper').find('[name="mock_sheduled_date"]').val(resp['exam_paper'][0]['mock_sheduled_date']);
                var i =1;
                $.each(resp['question_data'], function(key,val) {
                   var ht_q  = '<li class="question_m paper_update_e" style="list-style: none;"><i class="fa fa-times remove_button"></i><input hidden type="text" name="old_question_id[]" value="'+val[0]['id']+'"><div class="edu_single_questionView_wrap "><div class="edu_singleView_question questionsDiv"><div class="quest">Q'+i+++'  '+val[0]['question']+'</div><br></div></div></li>';
                //   var html_q = '<div class="col-lg-6 col-md-12 col-sm-12 col-12"><div class="form-group"><input type="text"id="time_durarion" value="'+val['question']+'" class="form-control require" name="question_old"></div></div>';
                      $('.q_data').append(ht_q);
                    //   console.log(val);
                });
            }, 200);
        }
    });
});

$(document).on('click', '.Update_paper', function() {
    var value = CKEDITOR.instances['question'].getData();
    var option1 = CKEDITOR.instances['option1'].getData();
    var option2 = CKEDITOR.instances['option2'].getData();
    var option3 = CKEDITOR.instances['option3'].getData();
    var option4 = CKEDITOR.instances['option4'].getData();
        
        var formdata = new FormData($(this).closest('form')[0]);
        formdata.append('question', value);
        formdata.append('option1', option1);
        formdata.append('option2', option2);
        formdata.append('option3', option3);
        formdata.append('option4', option4);
        var secPayload = [];
        $('#examSectionsRows .exam-sec-row').each(function() {
            var c = parseInt($(this).find('.sec-count').val(), 10) || 0;
            if (c > 0) {
                secPayload.push({
                    title: $(this).find('.sec-title').val() || '',
                    instruction: $(this).find('.sec-inst').val() || '',
                    count: c
                });
            }
        });
        var qCount = $('.q_data input[name="old_question_id[]"]').length;
        var sum = 0;
        $.each(secPayload, function(_, r) { sum += r.count; });
        if (secPayload.length && sum !== qCount) {
            toastr.error('Section question counts must equal the number of questions in the paper (' + qCount + '). Current sum is ' + sum + '.');
            return false;
        }
        formdata.append('sections_json', JSON.stringify(secPayload));
        // var ans= $('.ansRadioChck').val();
        // alert(ans);
        // return false;
        if ($('#addQuestion').val()=="1"){
            if($('#old_queston_p').val()==""){
                toastr.error('Please Selecet Any Question');
                return false;
            }
        }
        if($('#CreateQuestion').val()=="1"){
            if($('.modalSubjectCls').val()==""){
                toastr.error('Please Select Subject ');
                return false;
            }else if($('.filter_modal_chapter ').val()==""){
                toastr.error('Please Select Chapter  ');
                return false;
            }else if(value==""){
                toastr.error('Question Are Blank ');
                return false;
            }else if(option1==""){
                toastr.error('Option one Is Blank ');
                return false;
            }else if(option2==""){
                toastr.error('Option Two Is Blank ');
                return false;
            }else if(option3==""){
                toastr.error('Option Three Is Blank ');
                return false;
            }else if(option4==""){
                 toastr.error('Option Four Is Blank ');
                return false;
            }else if($('.ansRadioChck').val()==""){
                 toastr.error('Please Select Any Answer');
                return false;
            } 
        }
        $.ajax({
            method: "POST",
            url: base_url + "ajaxcall/update_paper",
            data:formdata ,
            processData: false,
            contentType: false,
            success: function(resp) {
                var resp = $.parseJSON(resp);
                if(resp.status==1){
                   toastr.success(resp.msg);
                   setTimeout(function(){
                       location.reload();
                   },1000);
                }
                if(resp.status==2){
                      toastr.error(resp.msg);
                }       
            },
            error: function(resp) {
                toastr.error(ltr_something_msg);
                $('.edu_preloader').fadeOut();
            }
        });
       
});
    $(document).on('click', '.loginSubAdmin', function() {
       var subAdminId = $(this).attr('data-id'); //32 admin id 
      $.ajax({
            method: "POST",
            url: base_url + "front_ajax/login",
            data: {subAdminId:subAdminId},
            success: function(resp) {
                var resp = $.parseJSON(resp);
               if(resp.status==1){
                    toastr.success(resp.msg);
                    setTimeout(function(){
                        // window.location.reload();
                        window.location.href=resp.url;
                    },1000);
               }else{
                   toastr.error(resp.msg);
                    $('.edu_preloader').fadeOut();
               }
            },
            error: function(resp) {
                toastr.error(resp.msg);
                $('.edu_preloader').fadeOut();
            }
        });
    });

$(document).on('click','.batchesGet',function(){
    var sid = $(this).attr('sis');
    $('.charactersViewResultBatch').empty();
    $.ajax({
        method: "POST",
        url: base_url + "ajaxcall/getBatches",
        data: {sid:sid},
        success: function(resp) {
            var resp = $.parseJSON(resp);
            console.log(resp.data.length==0);
            if(resp.data.length==0){
                 toastr.error('No Batch Purchased');
            }else{
                $.each(resp.data, function (index, value) {
                  $('.charactersViewResultBatch').append('<a class="tbl_status_btn edu_btn_width light_sky_bg" href="javascript:;">'+value.batch_name+'</a>&nbsp;&nbsp;'); 
                });
                
                $.magnificPopup.open({
                    items: {
                        src: '#batchesData',
                    },
                    type: 'inline'
                });
            }
      
        },
        error: function(resp) {
            toastr.error(resp.msg);
            $('.edu_preloader').fadeOut();
        }
    });
});
$(document).on('click', '.add_mask', function() {
    var formdata = new FormData();
    var t = $(this).attr('data-table');
    var c = $(this).attr('data-column');
    var add_mask = $('#add_mask').val();
    AllIdArray = [];
    $('.tableFullWrapper').find('.checkOneRow:checked').each(function() {
        var value = $(this).val();
        if (AllIdArray.indexOf(value) === -1) AllIdArray.push(value);
    });
    formdata.append('ids', JSON.stringify(AllIdArray));
    formdata.append('table_name', t);
    formdata.append('column', c);
    formdata.append('mask', add_mask);
    // console.log(formdata);
    // return false;
    if (t == 'questions') {
        var cnf = ltr_all_test_record_msg;
    } else {
        var cnf = ltr_once_deleted_alert_msg;
    }
   
    $('.tableFullWrapper').find('.checkOneRow').prop('checked', false);

    $.ajax({
        method: "POST",
        url: base_url + "ajaxcall/add_mask",
        data: formdata,
        processData: false,
        contentType: false,
        success: function(resp) {
            var resp = $.parseJSON(resp);
            if (resp['status'] == '1') {
                toastr.success(resp['msg']);
                setTimeout(function(){
                    location.reload();
                  targetTableUrl = $('.server_datatable').attr('data-url');
                  $('.create_ppr_popup').hide();
                  dataTableObj.ajax.url(base_url + targetTableUrl).load();  
                },1000);
            } else {
                toastr.error(ltr_something_msg);
            }
        },
        error: function(resp) {
            toastr.error(ltr_something_msg);

        }
    });
});
$(".academics").on('click', function() {
  // in the handler, 'this' refers to the box clicked on
  var $box = $(this);
  if ($box.is(":checked")) {
    // the name of the box is retrieved using the .attr() method
    // as it is assumed and expected to be immutable
    var group = "input:checkbox[name='" + $box.attr("name") + "']";
    // the checked state of the group/box on the other hand will change
    // and the current value is retrieved using .prop() method
    $(group).prop("checked", false);
    $box.prop("checked", true);
  } else {
    $box.prop("checked", false);
  }
});
  $(document).on('change', '#template_id', function() {
      $('.optionCheckOld').hide();
      $('.optionCheck').show();
       $('.optionCheck').empty();
        if ($(this).val() == '1') {
            $('.optionCheck').append('<img src="'+base_url+'assets/images/certificate/default.png" class="default" width="300" height="200" >');
        } else if ($(this).val() == '2'){
            $('.optionCheck').append('<img src="'+base_url+'assets/images/certificate/template_one.png" class="default" width="300" height="200" >');
        }else{
            $('.optionCheck').append('<img src="'+base_url+'assets/images/certificate/template_two.png" class="default" width="300" height="200" >');
        }
    });

    // 1. YouTube auto-title fetcher. Uses our permission-checked endpoint,
    // not third-party JSONP, so it works with modern browser privacy rules.
    var youtubeTitleTimer = null;
    $(document).on('input change paste', '.video_url', function() {
        var input = $(this);
        var url = input.val().trim();
        window.clearTimeout(youtubeTitleTimer);
        if (!url || !/(youtube\.com|youtu\.be)/i.test(url)) return;
        youtubeTitleTimer = window.setTimeout(function() {
            $.ajax({
                method: 'POST',
                url: base_url + 'ajaxcall/youtube_title',
                dataType: 'json',
                data: { url: url },
                success: function(response) {
                    // Never overwrite a title an editor has already entered.
                    if (response && response.status === 1 && response.title && !$.trim($('.video_title').val())) {
                        $('.video_title').val(response.title).trigger('change');
                    }
                }
            });
        }, 450);
    });

    // 2. ClassPlus Folder View logic
    var folderState = {
        batch: null,
        subject: null,
        chapter: null
    };

    function rebuildFolderView() {
        var container = $('#folder_view_container');
        container.empty();
        
        if (typeof dataTableObj === 'undefined') {
            return;
        }
        var allRows = dataTableObj.rows().data().toArray();
        if (allRows.length === 0) {
            container.html('<div class="edu_admin_informationdiv edu_main_wrapper text-center p-5"><p class="m-0">No videos found.</p></div>');
            return;
        }
        
        var role = window.userRole || "student";
        var idxSubject = 4;
        var idxChapter = 5;
        var idxTitle = 2;
        var idxActions = 10;
        var idxStatus = 8;
        var idxPreview = 7;
        var idxCheckbox = 0;
        var idxBatch = 3;
        
        if (role === 'student' || role === '2') {
            idxSubject = 2;
            idxChapter = 3;
            idxTitle = 1;
            idxActions = 4;
            idxBatch = -1;
        } else if (role === '3') {
            idxSubject = 4;
            idxChapter = 5;
            idxTitle = 2;
            idxActions = 9;
            idxStatus = 8;
            idxPreview = 7;
            idxCheckbox = 0;
            idxBatch = 3;
        }

        // Helper: extract plain text from HTML string
        function stripHtml(html) {
            if (!html) return '';
            var d = document.createElement('div');
            d.innerHTML = html;
            return (d.textContent || d.innerText || '').trim();
        }

        // Build full tree from ALL rows (ignoring DT pagination)
        var tree = {};
        for (var i = 0; i < allRows.length; i++) {
            var row = allRows[i];
            var batchTextRaw = (idxBatch !== -1 && row[idxBatch]) ? stripHtml(row[idxBatch]) : 'General Batch';
            var subText = stripHtml(row[idxSubject]) || 'Uncategorized';
            var chapText = stripHtml(row[idxChapter]) || 'General';

            var batchesList = batchTextRaw.split(',').map(function(item) { return item.trim(); });
            batchesList.forEach(function(batchText) {
                if (!batchText) batchText = 'General Batch';
                if (!tree[batchText]) tree[batchText] = {};
                if (!tree[batchText][subText]) tree[batchText][subText] = {};
                if (!tree[batchText][subText][chapText]) tree[batchText][subText][chapText] = [];
                tree[batchText][subText][chapText].push(row);
            });
        }

        var html = '<div class="edu_folder_tree">';

        // ── CONTEXT-AWARE SEARCH: filters at current drill-down level ──
        var query = ($('#folder_search_input').val() || '').toLowerCase().trim();

        // ── LEVEL 1: Batch folders (filter by batch name if query) ──
        if (!folderState.batch) {
            var batchKeys = Object.keys(tree).filter(function(b) {
                return !query || b.toLowerCase().indexOf(query) !== -1;
            });
            if (query && batchKeys.length === 0) {
                html += '<div class="text-center p-5 text-muted">No batches found matching "<strong>' + query + '</strong>"</div>';
            } else {
                if (query) html += '<div class="mb-3 text-muted small">Found <strong>' + batchKeys.length + '</strong> batch(es) matching "<strong>' + query + '</strong>"</div>';
                html += '<div class="row">';
                batchKeys.forEach(function(batch) {
                    var subCount = Object.keys(tree[batch]).length;
                    html += '<div class="col-xl-4 col-lg-6 col-md-6 col-sm-12 mb-3">';
                    html += '  <div class="edu_folder_batch_select_card p-3 d-flex align-items-center justify-content-between" data-batch="' + encodeURIComponent(batch) + '" style="cursor:pointer; background:#ffffff; border-radius:12px; border:1px solid #e8edf5; box-shadow:0 4px 12px rgba(0,0,0,0.02);">';
                    html += '    <div class="d-flex align-items-center"><i class="icofont-layers text-primary mr-3" style="font-size:28px;"></i><div><h5 class="m-0 font-weight-bold" style="color:#1e293b;">' + batch + '</h5><small class="text-muted">' + subCount + ' Subject(s)</small></div></div>';
                    html += '    <i class="icofont-rounded-right text-secondary" style="font-size:18px;"></i>';
                    html += '  </div>';
                    html += '</div>';
                });
                html += '</div>';
            }
        }
        // LEVEL 2: Select Subject (filter by subject name if query)
        else if (!folderState.subject) {
            html += '<div class="d-flex align-items-center mb-4 justify-content-between">';
            html += '  <button class="btn btn-sm btn-outline-secondary back-to-batches-btn"><i class="icofont-rounded-left"></i> Back to Batches</button>';
            html += '  <span class="font-weight-semibold text-muted">Path: <strong class="text-dark">' + folderState.batch + '</strong></span>';
            html += '</div>';
            
            var batchData = tree[folderState.batch] || {};
            var subKeys = Object.keys(batchData).filter(function(s) {
                return !query || s.toLowerCase().indexOf(query) !== -1;
            });
            if (query && subKeys.length === 0) {
                html += '<div class="text-center p-4 text-muted">No subjects found matching "<strong>' + query + '</strong>"</div>';
            } else {
                if (query) html += '<div class="mb-3 text-muted small">Found <strong>' + subKeys.length + '</strong> subject(s) matching "<strong>' + query + '</strong>"</div>';
                html += '<div class="row">';
                subKeys.forEach(function(sub) {
                    var chapCount = Object.keys(batchData[sub]).length;
                    html += '<div class="col-xl-4 col-lg-6 col-md-6 col-sm-12 mb-3">';
                    html += '  <div class="edu_folder_subject_select_card p-3 d-flex align-items-center justify-content-between" data-subject="' + encodeURIComponent(sub) + '" style="cursor:pointer; background:#ffffff; border-radius:12px; border:1px solid #e8edf5; box-shadow:0 4px 12px rgba(0,0,0,0.02);">';
                    html += '    <div class="d-flex align-items-center"><i class="icofont-folder-open text-warning mr-3" style="font-size:28px;"></i><div><h5 class="m-0 font-weight-bold" style="color:#1e293b;">' + sub + '</h5><small class="text-muted">' + chapCount + ' Chapter(s)</small></div></div>';
                    html += '    <i class="icofont-rounded-right text-secondary" style="font-size:18px;"></i>';
                    html += '  </div>';
                    html += '</div>';
                });
                html += '</div>';
            }
        }
        // LEVEL 3: Select Chapter (filter by chapter name if query)
        else if (!folderState.chapter) {
            html += '<div class="d-flex align-items-center mb-4 justify-content-between">';
            html += '  <button class="btn btn-sm btn-outline-secondary back-to-subjects-btn"><i class="icofont-rounded-left"></i> Back to Subjects</button>';
            html += '  <span class="font-weight-semibold text-muted">Path: <strong class="text-dark">' + folderState.batch + '</strong> &rsaquo; <strong class="text-dark">' + folderState.subject + '</strong></span>';
            html += '</div>';
            
            var subjectData = (tree[folderState.batch] || {})[folderState.subject] || {};
            var chapKeys = Object.keys(subjectData).filter(function(c) {
                return !query || c.toLowerCase().indexOf(query) !== -1;
            });
            if (query && chapKeys.length === 0) {
                html += '<div class="text-center p-4 text-muted">No chapters found matching "<strong>' + query + '</strong>"</div>';
            } else {
                if (query) html += '<div class="mb-3 text-muted small">Found <strong>' + chapKeys.length + '</strong> chapter(s) matching "<strong>' + query + '</strong>"</div>';
                html += '<div class="row">';
                chapKeys.forEach(function(chap) {
                    var vidCount = subjectData[chap].length;
                    html += '<div class="col-xl-4 col-lg-6 col-md-6 col-sm-12 mb-3">';
                    html += '  <div class="edu_folder_chapter_select_card p-3 d-flex align-items-center justify-content-between" data-chapter="' + encodeURIComponent(chap) + '" style="cursor:pointer; background:#ffffff; border-radius:12px; border:1px solid #e8edf5; box-shadow:0 4px 12px rgba(0,0,0,0.02);">';
                    html += '    <div class="d-flex align-items-center"><i class="icofont-folder text-info mr-3" style="font-size:28px;"></i><div><h5 class="m-0 font-weight-bold" style="color:#1e293b;">' + chap + '</h5><small class="text-muted">' + vidCount + ' Video(s)</small></div></div>';
                    html += '    <i class="icofont-rounded-right text-secondary" style="font-size:18px;"></i>';
                    html += '  </div>';
                    html += '</div>';
                });
                html += '</div>';
            }
        }
        // LEVEL 4: Show Videos (filter by video title if query)
        else {
            html += '<div class="d-flex align-items-center mb-4 justify-content-between">';
            html += '  <button class="btn btn-sm btn-outline-secondary back-to-chapters-btn"><i class="icofont-rounded-left"></i> Back to Chapters</button>';
            html += '  <span class="font-weight-semibold text-muted">Path: <strong class="text-dark">' + folderState.batch + '</strong> &rsaquo; <strong class="text-dark">' + folderState.subject + '</strong> &rsaquo; <strong class="text-dark">' + folderState.chapter + '</strong></span>';
            html += '</div>';
            
            var allVideos = ((tree[folderState.batch] || {})[folderState.subject] || {})[folderState.chapter] || [];
            var videos = allVideos.filter(function(row) {
                return !query || stripHtml(row[idxTitle]).toLowerCase().indexOf(query) !== -1;
            });
            if (query && videos.length === 0) {
                html += '<div class="text-center p-4 text-muted">No videos found matching "<strong>' + query + '</strong>"</div>';
            } else {
                if (query) html += '<div class="mb-3 text-muted small">Found <strong>' + videos.length + '</strong> video(s) matching "<strong>' + query + '</strong>"</div>';
                html += '<div class="edu_folder_videos_list p-2" style="background:#ffffff; border-radius:12px; border:1px solid #e8edf5; box-shadow:0 4px 12px rgba(0,0,0,0.02);">';
                videos.forEach(function(row) {
                    var title = row[idxTitle];
                    var actions = row[idxActions];
                    // Reuse the existing, fully-populated edit action (batch,
                    // subject and chapter IDs) but present it as a clear button
                    // in Folder View rather than an icon hidden in table CSS.
                    var actionNode = $('<div>').html(actions || '');
                    var editNode = actionNode.find('.edit_video_url').first();
                    if (editNode.length) {
                        editNode.addClass('folder-edit-video')
                            .html('<i class="fa fa-edit" aria-hidden="true"></i><span> Edit video</span>');
                    }
                    var folderActionsHtml = actionNode.html();
                    var checkbox = (role !== 'student' && role !== '2') ? row[idxCheckbox] : '';
                    var status   = (role !== 'student' && role !== '2') ? row[idxStatus] : '';
                    var preview  = (role !== 'student' && role !== '2') ? row[idxPreview] : '';
                    
                    var idMatch = String(folderActionsHtml).match(/data-id=['\"](\d+)['\"]/);
                    var videoId = idMatch ? idMatch[1] : '';
                    var canReorder = videoId && role !== 'student' && role !== '2';
                    html += '<div class="edu_folder_video_row d-flex align-items-center justify-content-between p-2 mb-1 border-bottom"' +
                        (canReorder ? ' draggable="true" data-video-id="' + videoId + '"' : '') +
                        ' style="background:#ffffff; border-radius:6px;">';
                    html += '  <div class="d-flex align-items-center">';
                    if (checkbox) html += '<div class="mr-2">' + checkbox + '</div>';
                    if (canReorder) html += '<i class="icofont-drag video-order-handle" title="Drag to change lesson order"></i>';
                    html += '    <i class="icofont-video-clapper text-danger mr-2" style="font-size:18px;"></i>';
                    html += '    <span class="video-title-text" style="color:#1e293b; font-size:14px; font-weight:500;">' + title + '</span>';
                    html += '  </div>';
                    html += '  <div class="d-flex align-items-center gap-3">';
                    if (preview) html += '<div class="mr-3 d-flex align-items-center"><span class="text-muted mr-1" style="font-size:12px;">Preview:</span>' + preview + '</div>';
                    if (status)  html += '<div class="mr-3">' + status + '</div>';
                    html += '    <div class="folder_video_actions">' + folderActionsHtml + '</div>';
                    html += '  </div>';
                    html += '</div>';
                });
                html += '</div>';
            }
        }
        
        html += '</div>';
        container.html(html);
    }


    // Toggle button handler
    $(document).on('click', '.toggle_video_view', function() {
        var btn = $(this);
        var container = $('#folder_view_container');
        var searchBar = $('#folder_view_search_bar');
        
        if (container.is(':hidden')) {
            container.show();
            searchBar.show();
            // Keep only the clean batch/subject/chapter row in folder mode.
            container.siblings().not('#folder_view_search_bar, #folder_top_filter_bar, .folder-video-filter-row').hide();
            btn.html('<i class="icofont-list"></i> List View');
            if (typeof dataTableObj !== 'undefined') {
                dataTableObj.page.len(-1).draw();
            }
        } else {
            container.hide();
            searchBar.hide();
            container.siblings().show();
            btn.html('<i class="icofont-folder"></i> Folder View');
            if (typeof dataTableObj !== 'undefined') {
                dataTableObj.page.len(10).draw();
            }
        }
    });

    // Folder Real-time Search Input Handler
    $(document).on('input', '#folder_search_input', function() {
        rebuildFolderView();
    });

    // Select card clicks
    $(document).on('click', '.edu_folder_batch_select_card', function() {
        folderState.batch = decodeURIComponent($(this).data('batch'));
        rebuildFolderView();
    });
    $(document).on('click', '.edu_folder_subject_select_card', function() {
        folderState.subject = decodeURIComponent($(this).data('subject'));
        rebuildFolderView();
    });
    $(document).on('click', '.edu_folder_chapter_select_card', function() {
        folderState.chapter = decodeURIComponent($(this).data('chapter'));
        rebuildFolderView();
    });

    // Back buttons
    $(document).on('click', '.back-to-batches-btn', function() {
        folderState.batch = null;
        rebuildFolderView();
    });
    $(document).on('click', '.back-to-subjects-btn', function() {
        folderState.subject = null;
        rebuildFolderView();
    });
    $(document).on('click', '.back-to-chapters-btn', function() {
        folderState.chapter = null;
        rebuildFolderView();
    });

    // Folder-only lesson ordering. Dragging is deliberately limited to the
    // current chapter; the server verifies ownership and chapter consistency.
    var draggedVideoRow = null;
    $(document).on('dragstart', '.edu_folder_video_row[draggable="true"]', function(event) {
        draggedVideoRow = this;
        $(this).addClass('video-sort-dragging');
        event.originalEvent.dataTransfer.effectAllowed = 'move';
    });
    $(document).on('dragend', '.edu_folder_video_row[draggable="true"]', function() {
        $(this).removeClass('video-sort-dragging');
        $('.edu_folder_video_row').removeClass('video-sort-target');
        draggedVideoRow = null;
    });
    $(document).on('dragover', '.edu_folder_video_row[draggable="true"]', function(event) {
        event.preventDefault();
        if (draggedVideoRow && draggedVideoRow !== this) $(this).addClass('video-sort-target');
    });
    $(document).on('dragleave', '.edu_folder_video_row[draggable="true"]', function() {
        $(this).removeClass('video-sort-target');
    });
    $(document).on('drop', '.edu_folder_video_row[draggable="true"]', function(event) {
        event.preventDefault();
        var target = this;
        $(target).removeClass('video-sort-target');
        if (!draggedVideoRow || draggedVideoRow === target) return;
        var rect = target.getBoundingClientRect();
        if (event.originalEvent.clientY > rect.top + rect.height / 2) target.after(draggedVideoRow);
        else target.before(draggedVideoRow);
        var ids = $('.edu_folder_videos_list .edu_folder_video_row[data-video-id]').map(function() {
            return $(this).data('video-id');
        }).get();
        $.ajax({
            method: 'POST',
            url: base_url + 'ajaxcall/reorder_videos',
            dataType: 'json',
            data: { ids: ids },
            success: function(response) {
                if (!response || response.status !== 1) {
                    toastr.error((response && response.msg) || 'Could not save video order.');
                    rebuildFolderView();
                    return;
                }
                toastr.success('Lesson order saved.');
                if (typeof dataTableObj !== 'undefined') dataTableObj.ajax.reload(null, false);
            },
            error: function() {
                toastr.error('Could not save video order.');
                rebuildFolderView();
            }
        });
    });

    // Direct draw.dt listener on target table to prevent registration race conditions
    $('.server_datatable').on('draw.dt', function() {
        if ($('#folder_view_container').is(':visible')) {
            rebuildFolderView();
        }
    });

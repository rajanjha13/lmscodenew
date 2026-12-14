(function ($) {
    'use strict';

    function showLoader(on) {
        if (on) {
            $('.edu_preloader').css('background-color', 'rgba(255,255,255,0.80)').css('display', 'block');
        } else {
            $('.edu_preloader').fadeOut();
        }
    }

    function deliveryMode() {
        var $r = $('input[name="delivery_mode"]:radio:checked');
        if ($r.length) {
            return $r.val() || '';
        }
        var $h = $('input[name="delivery_mode"]').filter('[type="hidden"]');
        if ($h.length) {
            return $h.val() || '';
        }
        return '';
    }

    function optBooks() {
        var $c = $('#opt_hardcopy_books');
        if ($c.length && $c.attr('type') === 'checkbox' && $c.is(':checked')) {
            return 1;
        }
        if ($c.length && $c.attr('type') !== 'checkbox' && String($c.val()) === '1') {
            return 1;
        }
        return 0;
    }

    function optValidity() {
        var $c = $('#opt_extra_validity');
        if ($c.length && $c.attr('type') === 'checkbox' && $c.is(':checked')) {
            return 1;
        }
        return 0;
    }

    function bookShippingChoice() {
        var $r = $('input[name="book_shipping"]:radio:checked');
        if ($r.length) {
            return $r.val() || '';
        }
        var $h = $('input[name="book_shipping"]').filter('[type="hidden"]');
        if ($h.length) {
            return $h.val() || '';
        }
        return '';
    }

    function syncBookShippingUi() {
        var books = optBooks();
        var $wrap = $('#bookShipModeWrap');
        var $addr = $('#shopAddressWrap');
        if ($wrap.length) {
            $wrap.toggle(books === 1);
        }
        var needAddr = books === 1 && bookShippingChoice() === 'home_delivery';
        if ($addr.length) {
            $addr.toggle(needAddr);
        }
    }

    function refreshQuote() {
        var courseId = parseInt($('#shopCourseId').val(), 10) || 0;
        if (!courseId) {
            return;
        }
        $.ajax({
            method: 'POST',
            url: base_url + 'front_ajax/course_checkout_quote',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            data: {
                course_id: courseId,
                delivery_mode: deliveryMode(),
                opt_hardcopy_books: optBooks(),
                opt_extra_validity: optValidity(),
                book_shipping: bookShippingChoice()
            },
            success: function (raw) {
                var resp = typeof raw === 'object' ? raw : $.parseJSON(raw);
                if (resp.status === '1' || resp.status === 1) {
                    $('#shopTotal').text((typeof currency_decimal !== 'undefined' ? currency_decimal : '') + parseFloat(resp.amount).toFixed(2));
                }
            }
        });
    }

    $(document).on('change', 'input[name="delivery_mode"], #opt_hardcopy_books, #opt_extra_validity, input[name="book_shipping"]', function () {
        syncBookShippingUi();
        refreshQuote();
    });

    $(function () {
        syncBookShippingUi();
        refreshQuote();
    });

    $(document).on('click', '#btnPayCourse', function () {
        var courseId = parseInt($('#shopCourseId').val(), 10) || 0;
        var useSession = $('#shopStudentCheckout').length && $('#shopStudentCheckout').val() === '1';
        var name = '';
        var email = '';
        var mobile = '';
        var $pf = $('#shopBuyerPrefill');
        if ($pf.length) {
            name = $.trim($pf.data('name') || '');
            email = $.trim($pf.data('email') || '');
            mobile = $.trim(String($pf.data('mobile') || ''));
        }
        if (!useSession) {
            name = $.trim($('#shopName').val());
            email = $.trim($('#shopEmail').val());
            mobile = $.trim($('#shopMobile').val());
            if (!name || !email || !mobile) {
                if (typeof toastr !== 'undefined') {
                    toastr.error(typeof ltr_all_fields_msg !== 'undefined' ? ltr_all_fields_msg : 'Please fill all fields.');
                }
                return;
            }
        }
        if (optBooks() === 1 && bookShippingChoice() === 'home_delivery') {
            var a1 = $.trim($('#shopShipLine1').val());
            var city = $.trim($('#shopShipCity').val());
            var st = $.trim($('#shopShipState').val());
            var pin = $.trim($('#shopShipPin').val());
            if (!a1 || !city || !st || !pin) {
                if (typeof toastr !== 'undefined') {
                    toastr.error('Please complete the delivery address for home delivery.');
                }
                return;
            }
        }
        if (optBooks() === 1) {
            var bs = bookShippingChoice();
            if (bs !== 'home_delivery' && bs !== 'self_pickup') {
                if (typeof toastr !== 'undefined') {
                    toastr.error('Choose how you want to receive your books.');
                }
                return;
            }
        }
        showLoader(true);
        var postData = {
            course_id: courseId,
            delivery_mode: deliveryMode(),
            opt_hardcopy_books: optBooks(),
            opt_extra_validity: optValidity(),
            book_shipping: bookShippingChoice()
        };
        if (!useSession) {
            postData.name = name;
            postData.email = email;
            postData.mobile = mobile;
        }
        if (optBooks() === 1 && bookShippingChoice() === 'home_delivery') {
            postData.ship_line1 = $.trim($('#shopShipLine1').val());
            postData.ship_line2 = $.trim($('#shopShipLine2').val());
            postData.ship_city = $.trim($('#shopShipCity').val());
            postData.ship_state = $.trim($('#shopShipState').val());
            postData.ship_pin = $.trim($('#shopShipPin').val());
        }
        $.ajax({
            method: 'POST',
            url: base_url + 'front_ajax/course_purchase_start',
            data: postData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function (raw) {
                var resp = typeof raw === 'object' ? raw : $.parseJSON(raw);
                if (resp.status !== '1' && resp.status !== 1) {
                    showLoader(false);
                    if (typeof toastr !== 'undefined') {
                        toastr.error(resp.msg || ltr_something_msg);
                    }
                    return;
                }
                if (resp.gateway === 'zoho' && resp.access_key) {
                    if (typeof ZPWidget === 'undefined') {
                        showLoader(false);
                        if (typeof toastr !== 'undefined') {
                            toastr.error('Zoho Payment Widget failed to load.');
                        }
                        return;
                    }
                    ZPWidget.initialize({
                        payment_session_id: resp.session_id,
                        environment: 'production',
                        onPaymentSuccess: function(response) {
                            showLoader(true);
                            $.ajax({
                                url: base_url + 'zoho-widget-success',
                                type: 'POST',
                                dataType: 'json',
                                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                                data: {
                                    public_token: resp.public_token,
                                    payment_id: response.payment_id || '',
                                    payment_session_status: 'succeeded'
                                },
                                success: function (msg) {
                                    showLoader(false);
                                    if (msg.status === '1' || msg.status === 1) {
                                        window.location.href = base_url + 'login?course_paid=1';
                                    } else if (typeof toastr !== 'undefined') {
                                        toastr.error(msg.msg || ltr_something_msg);
                                    }
                                },
                                error: function () {
                                    showLoader(false);
                                    if (typeof toastr !== 'undefined') {
                                        toastr.error(ltr_something_msg);
                                    }
                                }
                            });
                        },
                        onPaymentFailure: function(response) {
                            showLoader(false);
                            if (typeof toastr !== 'undefined') {
                                toastr.error('Payment failed or cancelled.');
                            }
                        }
                    });
                    ZPWidget.open();
                    showLoader(false);
                    return;
                }

                if (typeof Razorpay === 'undefined') {
                    showLoader(false);
                    if (typeof toastr !== 'undefined') {
                        toastr.error('Payment library not loaded.');
                    }
                    return;
                }
                var options = {
                    key: resp.key_id,
                    amount: Math.round(parseFloat(resp.amount) * 100),
                    currency: resp.currency,
                    order_id: resp.order_id,
                    name: resp.description || 'Course',
                    description: resp.description || '',
                    handler: function (response) {
                        showLoader(true);
                        $.ajax({
                            url: base_url + 'front_ajax/course_purchase_razorpay_verify',
                            type: 'POST',
                            dataType: 'json',
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            data: {
                                razorpay_order_id: response.razorpay_order_id,
                                razorpay_payment_id: response.razorpay_payment_id,
                                razorpay_signature: response.razorpay_signature,
                                course_order_id: resp.course_order_id
                            },
                            success: function (msg) {
                                showLoader(false);
                                if (msg.status === '1' || msg.status === 1) {
                                    window.location.href = base_url + 'login?course_paid=1';
                                } else if (typeof toastr !== 'undefined') {
                                    toastr.error(msg.msg || ltr_something_msg);
                                }
                            },
                            error: function () {
                                showLoader(false);
                                if (typeof toastr !== 'undefined') {
                                    toastr.error(ltr_something_msg);
                                }
                            }
                        });
                    },
                    theme: { color: '#528FF0' },
                    prefill: { name: name || '', email: email || '', contact: mobile || '' }
                };
                var rzp = new Razorpay(options);
                rzp.open();
                showLoader(false);
            },
            error: function () {
                showLoader(false);
                if (typeof toastr !== 'undefined') {
                    toastr.error(ltr_something_msg);
                }
            }
        });
    });
})(jQuery);

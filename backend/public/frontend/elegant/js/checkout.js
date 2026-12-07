var appUrl = document.getElementById("app_url").dataset.appUrl;
if (appUrl.charAt(appUrl.length - 1) !== '/') {
    appUrl += '/';
}
var user_id = $('#user_id').val()
const d = new Date();

function initListner(event, selector, callback) {
    $(selector).off(event)
    $(selector).on(event, callback)
}

function razorpay_setup(
    key,
    amount,
    app_name,
    logo,
    razorpay_order_id,
    order_id,
    username,
    user_email,
    user_contact
) {

    var options = {

        key: key,
        amount: amount * 100,
        currency: 'INR',
        name: app_name,
        description: 'Purchase Product',
        image: logo,
        order_id: razorpay_order_id,
        handler: function (response) {
            $('#razorpay_payment_id').val(response.razorpay_payment_id)
            $('#razorpay_signature').val(response.razorpay_signature)
            place_order().done(function (result) {
                if (result.error == false) {
                    iziToast.destroy();
                    iziToast.success({
                        message: result.message,
                        position: "topRight",
                    });
                    Livewire.navigate(appUrl + 'payments?response=order_success');
                    return
                }
                else {
                    iziToast.error({
                        message: result.message,
                        position: "topRight",
                    });
                }
                return
            })
        },
        prefill: {
            name: username,
            email: user_email,
            contact: user_contact
        },
        notes: {
            order_id: order_id
        },
        theme: {
            color: '#3399cc'
        },
        escape: false,
        modal: {
            ondismiss: function () {
                $('#place_order_btn').attr('disabled', false).html('Place Order')
            }
        }
    }
    var rzp = new Razorpay(options)
    return rzp
}


function place_order() {
    let myForm = document.getElementById('place_order_form');
    let formdata = new FormData(myForm);
    formdata.append('promo_code', $('#coupon-code').val());
    let latitude = sessionStorage.getItem("latitude") === null ? '' : sessionStorage.getItem("latitude");
    let longitude = sessionStorage.getItem("longitude") === null ? '' : sessionStorage.getItem("longitude");
    formdata.append('latitude', latitude);
    formdata.append('status', "awaiting");
    formdata.append('longitude', longitude);

    return $.ajax({
        type: "post",
        url: appUrl + "cart/place_order",
        data: formdata,
        dataType: "json",
        cache: false,
        processData: false,
        contentType: false,
        success: function (response) {
            if (response.error == false) {
                iziToast.destroy();
                iziToast.success({
                    message: response.message,
                    position: "topRight",
                });
                return
            }
            iziToast.destroy();
            iziToast.error({
                message: response.message,
                position: "topRight",
            });
            return
        }
    });
}

Livewire.on('validate_promo_code', (e) => {
    $('.apply-coupon-btn').addClass('d-none');
    $('.remove-coupon-btn').removeClass('d-none');
    if (e.is_promo_valid.error == false) {
        setTimeout(() => {
            if (e.is_promo_valid.data[0].is_cashback == 1) {
                $('.cashback-text').removeClass('d-none');
                $('.cashback-amount').text(e.is_promo_valid.data[0].final_discount);
            } else {
                $('.coupon-box').removeClass('d-none');
                $('.coupon-field').text(e.is_promo_valid.data[0].final_discount);
            }
        }, 500);
        $('#discount').val(e.is_promo_valid.data[0].final_discount);
        iziToast.success({
            message: "Promo Code Applied Successfully",
            position: "topRight",
        });
    } else {
        iziToast.error({
            message: e.is_promo_valid.message,
            position: "topRight",
        });
    }
})

const handleComplete = async function () {
    // Destroy Checkout instance
    checkout.destroy()

    // Retrieve details from server (which loads Checkout Session)
    const details = await retrievePurchaseDetails();

    // Show custom purchase summary
    showPurchaseSummary(details);
}
function renderStripePopup(clientSecret, publicKey) {
    var stripe = Stripe(publicKey);
    stripe.initEmbeddedCheckout({
        clientSecret,
        onComplete: handleComplete
    }).then(function (checkout) {
        checkout.mount('#stripe-checkout');
        var iframe = document.querySelector('#stripe-checkout iframe');
        iframe.addEventListener('load', function () {
            var iframeWindow = iframe.contentWindow;
            iframeWindow.addEventListener('message', function (event) {
                if (event.data === 'embedded_checkout.closed') {
                    console.log('Checkout closed');
                } else if (event.data === 'embedded_checkout.complete') {
                    console.log('Payment successful');
                    // Perform any additional actions for successful payment
                }
            });
        });
    }).catch(function (error) {
        console.error('Initialization error:', error);
    });
}

function payWithPaystack(email, amount, public_key, reference_id) {
    if (email == "") {
        iziToast.error({
            message: "Email is Required.",
            position: "topRight",
        });
    }
    if (public_key == "") {
        iziToast.error({
            message: "Something Went Wrong!!",
            position: "topRight",
        });
    }
    let handler = PaystackPop.setup({
        key: public_key,
        email,
        amount: amount * 100,
        ref: reference_id,
        onClose: function () {
            console.log('Window closed.');
        },
        callback: function (response) {
            console.log(response)
            if (response.status == "success") {
                $('#paystack_reference').val(response.reference)
                place_order().done(function (result) {
                    if (result.error == false) {
                        Livewire.navigate(appUrl + 'payments?response=order_success');
                        return
                    }
                })
            }
        },
        onClose: function () {
            $('#place_order_btn').attr('disabled', false).html('Place Order')
        },
    });
    handler.openIframe();
}
document.addEventListener('livewire:navigated', () => {

    // select address
    $("#address-modal").on('show.bs.modal', function () {
        let address_id = $('#selected_address_id').val();
        if (address_id != "") {
            $('#select-address' + address_id).prop('checked', true)
            $('#select-address' + address_id).parent().siblings().children().prop('checked', false);
        }
    });
// keep selected address id globally
let selectedAddressId = null;

$(document).on("click", ".address-radio", function () {
    selectedAddressId = $(this).data('address-id');
    $(".address-radio").prop("checked", false);
    $(this).prop("checked", true);
});

// when user confirms address
$(document).on("click", ".set-address", function () {
    if (!selectedAddressId) return;

    // remove focus so aria-hidden won't trap it
    if (document.activeElement) document.activeElement.blur();

    // dispatch Livewire update immediately (doesn't depend on hiding)
    Livewire.dispatch("get_selected_address", { address_id: selectedAddressId });

    // hide modal
    $("#address-modal").modal("hide");
});

// cleanup after modal hides (Bootstrap event)
$("#address-modal").on("hidden.bs.modal", function () {
    // 1) Remove any manual blur class you apply to the page when modal opens
    // Replace '.page-content' and 'is-blurred' with your real selectors/classes.
    $(".page-content, body").removeClass("is-blurred");
    $(".page-content, body").css("filter", "");
    // 2) Remove stray backdrop elements if Bootstrap left any
    $(".modal-backdrop").remove();

    // 3) Ensure body doesn't keep modal-open class
    $("body").removeClass("modal-open").css("overflow", "");

    // 4) Restore focus to a sensible element (address header)
    const addrName = document.getElementById("address-name");
    if (addrName) addrName.focus();
});


    // select promo code
    $(document).on("click", '.promo-radio', function () {
        let promo_id = $(this).data('promocode-id');
        let promo_code = $(this).data('promocode');
        $(this).parent().siblings().children().prop('checked', false);
        if (promo_code != "" && promo_code != null) {
            $(document).on("click", ".set-promo", function () {
                $('#promo-modal').modal('hide')
                $('#coupon-code').val(promo_code)
                $('#coupon-code').attr('data-promocode-id', promo_id)
            })
        }
    })
    initListner("click", '.apply-coupon-btn', function (e) {
        e.preventDefault()
        let promo_code = $('#coupon-code').attr('data-promocode-id');
        if (promo_code != "" && promo_code != null) {
            Livewire.dispatch('get_selected_promo', { promo_code: promo_code });
            $('#promo_set').val(1)
            $('.promo-code-id').val(promo_code)
        } else {
            $('#promo-modal').modal('show')
            iziToast.error({
                message: "Please Select Promo code From List",
                position: "topRight",
            });
        }
    })

    initListner("click", '.remove-coupon-btn', function (e) {
        e.preventDefault()
        let promo_code = "";
        Livewire.dispatch('get_selected_promo', { promo_code: promo_code });
        $('.apply-coupon-btn').removeClass('d-none');
        $('.remove-coupon-btn').addClass('d-none');
        $('#coupon-code').val(promo_code)
        $('#coupon-code').attr('data-promocode-id', promo_code)
        $('#promo_set').val(0)
        $('.promo-code-id').val('')
        iziToast.error({
            message: "Promo Code Removed Successfully",
            position: "topRight",
        });
    })

    $('#datepicker').attr({
        placeholder: 'Preferred Delivery Date',
        autocomplete: 'off'
    })
    $('#datepicker').on('cancel.daterangepicker', function (ev, picker) {
        $(this).val('')
        $('#start_date').val('')
    })
    $('#datepicker').on('apply.daterangepicker', function (ev, picker) {
        var drp = $('#datepicker').data('daterangepicker')
        var current_time = moment().format('HH:mm')
        if (moment(drp.startDate).isSame(moment(), 'd')) {
            $('.time-slot-inputs').each(function (i, e) {
                if ($(this).data('last_order_time') < current_time) {
                    $(this).prop('checked', false).attr('required', false)
                    $(this).parent().hide()
                } else {
                    $(this).attr('required', true)
                    $(this).parent().show()
                }
            })
        } else {
            $('.time-slot-inputs').each(function (i, e) {
                $(this).attr('required', true)
                $(this).parent().show()
            })
        }
        $('#start_date').val(drp.startDate.format('YYYY-MM-DD'))
        $('#delivery_date').val(drp.startDate.format('YYYY-MM-DD'))
        $(this).val(picker.startDate.format('DD/MM/YYYY'))
    })
    let mindate = '',
        maxdate = ''
    if ($('#delivery_starts_from').val() != '') {
        mindate = moment().add($('#delivery_starts_from').val() - 1, 'days')
    } else {
        mindate = null
    }

    if ($('#delivery_ends_in').val() != '') {
        maxdate = moment(mindate).add($('#delivery_ends_in').val() - 1, 'days')
    } else {
        maxdate = null
    }

    // wallet
    $(document).on('change', '#wallet-pay', function () {
        if ($('#wallet-pay').prop('checked')) {
            let wallet_balance = parseFloat($(this).data('wallet-balance')) || 0;
            let final_total = parseFloat($('#final_total').val()) || 0;
            if (wallet_balance <= 0 || wallet_balance < final_total) {
                iziToast.destroy();
                iziToast.error({
                    message: wallet_balance <= 0
                        ? "You Don't Have Enough Balance"
                        : "Insufficient wallet balance. Please choose another payment method.",
                    position: "topRight",
                });
                $(this).prop('checked', false);
                Livewire.dispatch('is_wallet_use', { is_wallet_use: false });
                $('.payment-type').removeClass('d-none');
                $('input[name="payment_method"]').prop('disabled', false);
                return;
            }
            Livewire.dispatch('is_wallet_use', { is_wallet_use: true });
            if (wallet_balance >= final_total) {
                $('.payment-type').addClass('d-none')
            }
            return
        }
        Livewire.dispatch('is_wallet_use', { is_wallet_use: false });
        $('.payment-type').removeClass('d-none')
    })

    $(document).on('change', "input[name='payment_method']", function (e) {
        var payment_method = $(this).val() || '';
        if (payment_method == "bank_transfer") {
            $('#bank_transfer_slide').slideDown();
        } else {
            $('#bank_transfer_slide').slideUp();
        }

        // Toggle COD deposit panel
        if (payment_method === 'cod' && $('#checkout_requires_deposit').val() === '1') {
            $('#cod-deposit-panel').removeClass('d-none');
        } else {
            $('#cod-deposit-panel').addClass('d-none');
        }

        // Toggle Manual payment panel
        $('.manual-payment-panel').addClass('d-none');
        $('.manual-ref-input, .manual-receipt-input').prop('disabled', true);
        if (payment_method.startsWith('manual_')) {
            $('#manual-payment-details-wrapper').removeClass('d-none');
            const $panel = $('.manual-payment-panel[data-manual-code="' + payment_method + '"]');
            $panel.removeClass('d-none');
            $panel.find('.manual-ref-input, .manual-receipt-input').prop('disabled', false);
        } else {
            $('#manual-payment-details-wrapper').addClass('d-none');
        }
    });

    $(document).on('change', '.split-group-method-select', function () {
        const gIdx = $(this).data('group-index');
        const val = $(this).val() || '';
        const $depositBox = $('.split-deposit-box[data-group-index="' + gIdx + '"]');
        if ($depositBox.length) {
            if (val === 'cod') {
                $depositBox.removeClass('d-none');
            } else {
                $depositBox.addClass('d-none');
            }
        }
        $('.split-manual-panel[data-group-index="' + gIdx + '"]').addClass('d-none');
        if (val.startsWith('manual_')) {
            $('.split-manual-panel[data-group-index="' + gIdx + '"][data-manual-code="' + val + '"]').removeClass('d-none');
        }
    });


    initListner('submit', '#place_order_form', (e) => {
        e.preventDefault();

        let address_id = $("#selected_address_id").val();
        let address_mobile_no = $("#address-mobile").val();
        let product_type = $("#product_type").val();
        let wallet_used = 0
        let wallet_balance = $('#wallet-pay').data('wallet-balance')
        if ($('#wallet-pay').is(":checked")) {
            wallet_used = 1;
        }

        let promo_set = $('#promo_set').val();
        let promo_code = '';
        let promo_code_id = '';
        if (promo_set == 1) {
            promo_code = $('#coupon-code').val();
            promo_code_id = $('#coupon-code').attr('data-promocode-id');
        }
        let final_total = $("#final_total").val();
        let btn_html = $('#place_order_btn').html();

        $('#place_order_btn').attr('disabled', true).html('Please Wait...');
        if (($('#is_time_slots_enabled').val() == 1 && ($('input[name="delivery_time"]').is(':checked') == false || $('input[type=hidden][id="start_date"]').val() == "") && product_type != 'digital_product')) {
            iziToast.error({
                message: "Please select Delivery Date & Time.",
                position: "topRight",
            });
            $('#place_order_btn').attr('disabled', false).html(btn_html);
            return false;
        }
        if ((address_id == null || address_id == undefined || address_id == '') && product_type != 'digital_product') {
            iziToast.destroy();
            iziToast.error({
                message: "Please add/choose address.",
                position: "topRight",
            });
            $('#place_order_btn').attr('disabled', false).html(btn_html);
            return false;
        }

        // Handle split cart flow first
        if ($('#checkout_requires_split').val() === '1') {
            let missingSelection = false;
            $('.split-group-method-select').each(function () {
                if (!$(this).val()) {
                    missingSelection = true;
                }
            });
            if (missingSelection) {
                iziToast.destroy();
                iziToast.error({
                    message: "Please select a payment method for each shipment.",
                    position: "topRight",
                });
                $('#place_order_btn').attr('disabled', false).html(btn_html);
                return false;
            }
            place_order().done(function (result) {
                if (result && result.error == false) {
                    if (result.redirect_url) {
                        window.location.replace(result.redirect_url);
                        return;
                    }
                    window.location.replace(appUrl + 'payments?response=order_success');
                    return;
                }
                $('#place_order_btn').attr('disabled', false).html(btn_html);
            }).fail(function () {
                $('#place_order_btn').attr('disabled', false).html(btn_html);
            });
            return;
        }

        let payment_methods = $("input[name='payment_method']:checked").val();
        if (payment_methods == undefined && final_total != 0) {
            iziToast.destroy();
            iziToast.error({
                message: "Please Select One Payment Method.",
                position: "topRight",
            });
            $('#place_order_btn').attr('disabled', false).html(btn_html);
            return false;
        }

        let effective_gateway = payment_methods;
        let is_deposit_only = false;
        if (payment_methods === 'cod' && $('#checkout_requires_deposit').val() === '1') {
            let depositGateway = $('#deposit_gateway').val();
            if (!depositGateway) {
                iziToast.destroy();
                iziToast.error({
                    message: "Please select an online gateway to pay the required deposit.",
                    position: "topRight",
                });
                $('#place_order_btn').attr('disabled', false).html(btn_html);
                return false;
            }
            effective_gateway = depositGateway;
            is_deposit_only = true;
        }

        final_total = parseFloat(final_total).toFixed(2);
        let setupPayload = {
            address_id,
            wallet_used,
            promo_code,
            product_type,
            promo_code_id,
            payment_method: effective_gateway
        };
        if (is_deposit_only) {
            setupPayload.deposit_only = 1;
        }

        if (effective_gateway == 'tabby' || effective_gateway == 'tamara') {
            place_order().done(function (result) {
                if (result && result.error == false) {
                    if (result.redirect_url) {
                        window.location.replace(result.redirect_url);
                        return;
                    }
                    window.location.replace(appUrl + 'payments?response=order_success');
                    return;
                }
                $('#place_order_btn').attr('disabled', false).html(btn_html);
            }).fail(function () {
                $('#place_order_btn').attr('disabled', false).html(btn_html);
            });
            return;
        } else if (effective_gateway == 'phonepe') {
            let phonepeTotal = is_deposit_only ? (parseFloat($('#checkout_deposit_amount').val()) || final_total) : final_total;
            $.post(appUrl + "payments/phonepe", {
                final_total: phonepeTotal,
                user_id,
                mobile: address_mobile_no
            },
                function (response) {
                    if (response.error == false) {

                        $('#phonepe_transaction_id').val(response.transaction_id);
                        if (response.payment_url != "") {
                            place_order().done(function (result) {
                                if (result.error == false) {
                                    window.location.replace(response.payment_url);
                                    return
                                }
                                $('#place_order_btn').attr('disabled', false).html(btn_html);
                                return
                            })
                        }
                        return
                    }
                    iziToast.error({
                        message: response.message,
                        position: "topRight",
                    });
                    $('#place_order_btn').attr('disabled', false).html(btn_html);
                },
                "json"
            );
        } else if (effective_gateway == 'paypal') {
            $.ajax({
                type: "POST",
                url: appUrl + "pre-payment-setup",
                data: setupPayload,
                dataType: "json",
                success: function (response) {
                    $('#paypal-button-container').removeClass('d-none');
                    let reference_id = d.getTime() + Math.round("100", "999");
                    if (response.error == false) {
                        paypal.Buttons({
                            createOrder: function (data, actions) {
                                return actions.order.create({
                                    purchase_units: [{
                                        amount: {
                                            value: response.final_amount,
                                        },
                                        reference_id: reference_id,
                                    }]
                                });
                            },
                            onApprove: function (data, actions) {
                                return actions.order.capture().then(function (details) {
                                    if (details.status == "COMPLETED") {
                                        $('#paypal_transaction_id').val(details.purchase_units[0].reference_id);
                                        place_order().done(function (result) {
                                            if (result.error == false) {
                                                Livewire.navigate(appUrl + 'payments?response=order_success');
                                                return
                                            }
                                        })
                                    }
                                });
                            },
                            onCancel: function (data) {
                                console.log("Payment Cancel");
                                console.log(data);
                            }
                        }).render('#paypal-button-container');
                        return
                    }
                    iziToast.error({
                        message: response.message,
                        position: "topRight",
                    });
                    $('#place_order_btn').attr('disabled', false).html(btn_html);
                    return
                }
            });
        } else if (effective_gateway == 'paystack') {
            $.ajax({
                type: "POST",
                url: appUrl + "pre-payment-setup",
                data: setupPayload,
                dataType: "json",
                success: function (response) {
                    let reference_id = d.getTime() + Math.round("100", "999");
                    let public_key = $('#paystack_public_key').val();
                    let email = $("#user-email").val();
                    if (response.error == false) {
                        payWithPaystack(email, response.final_amount, public_key, reference_id)
                        return
                    }
                    iziToast.error({
                        message: response.message,
                        position: "topRight",
                    });
                    $('#place_order_btn').attr('disabled', false).html(btn_html);
                    return
                }
            });
            return
        } else if (effective_gateway == 'stripe') {
            $.ajax({
                type: "POST",
                url: appUrl + "pre-payment-setup",
                data: setupPayload,
                dataType: "json",
                success: function (response) {
                    if (response.error == false) {
                        let myForm = document.getElementById('place_order_form');
                        let formdata = new FormData(myForm);
                        formdata.append('promo_code', $('#coupon-code').val());
                        let latitude = sessionStorage.getItem("latitude") === null ? '' : sessionStorage.getItem("latitude");
                        let longitude = sessionStorage.getItem("longitude") === null ? '' : sessionStorage.getItem("longitude");
                        formdata.append('latitude', latitude);
                        formdata.append('longitude', longitude);
                        formdata.append('amount', response.final_amount);
                        formdata.append('product_name', response.product_name);
                        $.ajax({
                            type: 'POST',
                            url: `${appUrl}payments/stripe`,
                            data: formdata,
                            dataType: 'json',
                            cache: false,
                            processData: false,
                            contentType: false,
                            success: response => {
                                if (response && response.url) {
                                    window.location.href = response.url;
                                    return;
                                }

                                if (response && response.client_secret && response.publicKey) {
                                    renderStripePopup(response.client_secret, response.publicKey);
                                    return;
                                }

                                iziToast.error({
                                    message: "Stripe session is created but redirect URL is missing.",
                                    position: "topRight",
                                });
                                $('#place_order_btn').attr('disabled', false).html(btn_html);
                            },
                            error: function () {
                                iziToast.error({
                                    message: "Unable to start Stripe checkout. Please try again.",
                                    position: "topRight",
                                });
                                $('#place_order_btn').attr('disabled', false).html(btn_html);
                            }
                        });
                        return
                    }
                    iziToast.error({
                        message: response.message,
                        position: "topRight",
                    });
                    $('#place_order_btn').attr('disabled', false).html(btn_html);
                    return
                }
            });
            return
        } else if (effective_gateway == 'razorpay') {
            $.ajax({
                type: "POST",
                url: appUrl + "pre-payment-setup",
                data: setupPayload,
                dataType: "json",
                success: function (result) {
                    if (result.error == false) {
                        let amount = result.data.amount
                        $.ajax({
                            type: 'POST',
                            url: appUrl + "payments/razorpay",
                            data: {
                                amount,
                            },
                            dataType: 'json',
                            success: response => {
                                if (response.status == "created") {
                                    let key = response.public_key
                                    let amount = response.amount
                                    let razorpay_order_id = response.id
                                    let order_id = response.id
                                    let app_name = $('#app_name').val()
                                    let logo = $('#logo').val()
                                    let username = $('#username').val()
                                    let user_email = $('#user-email').val()
                                    let user_contact = $('#mobile').val()
                                    let rzp1 = razorpay_setup(key, amount, app_name, logo, razorpay_order_id, order_id, username, user_email, user_contact);
                                    rzp1.open()
                                    rzp1.on('payment.failed', function (response) {
                                        Livewire.navigate(appUrl + 'payments?response=wallet_failed')
                                    })
                                }
                            }
                        });
                        return
                    }
                    iziToast.error({
                        message: result.message,
                        position: "topRight",
                    });
                    $('#place_order_btn').attr('disabled', false).html(btn_html);
                    return
                }
            });
            return
        }
        else if (payment_methods == 'cod' || payment_methods == 'bank_transfer' || (payment_methods && payment_methods.startsWith('manual_'))) {
            place_order().done(function (result) {
                if (result && result.error == false) {
                    if (result.redirect_url) {
                        window.location.replace(result.redirect_url);
                        return;
                    }
                    window.location.replace(appUrl + 'payments?response=order_success');
                    return;
                }
                $('#place_order_btn').attr('disabled', false).html(btn_html);
            }).fail(function () {
                $('#place_order_btn').attr('disabled', false).html(btn_html);
            });
        } else if (final_total == 0 && wallet_used == 1) {
            place_order().done(function (result) {
                $('#place_order_btn').attr('disabled', false).html(btn_html);
                if (result.error == false) {
                    window.location.replace(appUrl + 'payments?response=order_success');
                    return
                }
            })
        }
    })
})

// select only one payment either wallet or payment gateway
$(document).ready(function () {
    const $walletCheckbox = $('#wallet-pay');
    const $paymentRadios = $('input[name="payment_method"]');
    let lastCheckedRadio = null;

    function toggleInputs() {
        if ($walletCheckbox.is(':checked')) {
            $paymentRadios.prop('disabled', true);
        } else if ($paymentRadios.is(':checked')) {
            $walletCheckbox.prop('disabled', true);
        } else {
            $walletCheckbox.prop('disabled', false);
            $paymentRadios.prop('disabled', false);
        }
    }

    // Toggleable radios logic
    $paymentRadios.each(function () {
        $(this).on('click', function () {
            if (this === lastCheckedRadio) {
                this.checked = false;
                lastCheckedRadio = null;
            } else {
                lastCheckedRadio = this;
            }
            toggleInputs();
        });
    });

    // Wallet checkbox change
    $walletCheckbox.on('change', function () {
        toggleInputs();
    });

    toggleInputs();
});

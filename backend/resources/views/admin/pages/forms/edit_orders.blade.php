@extends('admin/layout')
@section('title')
    {{ labels('admin_labels.edit_orders', 'Edit Orders') }}
@endsection
@section('content')

    <x-admin.breadcrumb :title="labels('admin_labels.update_order_details', 'Update Order Details')" :subtitle="labels('admin_labels.see_every_detail_steer_every_step', 'See Every Detail Steer Every Step')" :breadcrumbs="[
        ['label' => labels('admin_labels.manage_orders', 'Manage Orders')],
        ['label' => labels('admin_labels.orders', 'Orders')],
    ]" />

    @php
        use App\Models\OrderCharges;
        use App\Services\MediaService;
        use App\Services\ShiprocketService;
        use App\Services\CurrencyService;
        use App\Services\OrderService;
    @endphp
    <section>

        <div class="card content-area p-3">
            <div class="align-items-center d-flex justify-content-between">
                <div>
                    <span class="body-default text-muted">{{ labels('admin_labels.order_number', 'Order Number') }}</span>
                    <p class="lead">#{{ $order_detls[0]->id }}</p>
                </div>
                <div class="align-items-center d-flex">
                    <span class="body-default text-muted">{{ labels('admin_labels.order_date', 'Order Date') }} :</span>
                    <span class="body-default me-3"><?= date('d M, Y', strtotime($order_detls[0]->created_at)) ?></span>
                    <a href="{{ route('admin.orders.generatInvoicePDF', ['id' => $order_detls[0]->order_id, 'user_id' => $order_detls[0]->user_id]) }}"
                        class="btn btn-primary btn-sm instructions_files" target=""><i
                            class='bx bx-download me-1'></i>{{ labels('admin_labels.invoice', 'Invoice') }}
                    </a>



                </div>
            </div>
        </div>
        <div class="row mt-5 order-info">
            <div class="col-md-4">
                <div class="card mb-2">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6>{{ labels('admin_labels.customer_info', 'Customer Info') }}</h6>
                            <div class="d-flex mt-3 align-items-center">
                                <span class="body-default me-1">{{ labels('admin_labels.name', 'Name') }}:</span>
                                <span class="caption text-muted">{{ $order_detls[0]->user_name }}</span>
                            </div>

                            <div class="d-flex mt-2 align-items-center">
                                <span class="body-default me-1">{{ labels('admin_labels.mobile', 'Contact') }}:</span>
                                @if ($order_detls[0]->mobile != '' && isset($order_detls[0]->mobile))
                                    <span class="caption text-muted">{{ $order_detls[0]->mobile }}</span>
                                @else
                                    <span
                                        class="caption text-muted">{{ isset($mobile_data) ? $mobile_data[0]->mobile : '' }}</span>
                                @endif
                            </div>
                            <div class="d-flex mt-2 align-items-center">
                                <span class="body-default me-1">{{ labels('admin_labels.email', 'Email') }}:</span>
                                <span class="caption text-muted">{{ $order_detls[0]->email }}</span>
                            </div>
                        </div>
                        <div>
                            <img alt="" src="{{ $items[0]['user_profile'] }}" class="customer-img-box">
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card mb-2">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6>{{ labels('admin_labels.shipping_info', 'Shipping Info') }}</h6>
                            <div class="d-flex mt-3 align-items-center">
                                <span class="body-default me-1">{{ labels('admin_labels.name', 'Name') }}:</span>
                                <span class="caption text-muted">{{ $order_detls[0]->user_name }}</span>
                            </div>

                            <div class="d-flex mt-2 align-items-center">
                                <span class="body-default me-1">{{ labels('admin_labels.mobile', 'Contact') }}:</span>
                                @if ($order_detls[0]->mobile != '' && isset($order_detls[0]->mobile))
                                    <span class="caption text-muted">{{ $order_detls[0]->mobile }}</span>
                                @else
                                    <span
                                        class="caption text-muted">{{ isset($mobile_data) ? $mobile_data[0]->mobile : '' }}</span>
                                @endif
                            </div>
                            <div class="d-flex mt-2 align-items-center">
                                <span class="body-default me-1">{{ labels('admin_labels.address', 'Address') }}:</span>
                                <span class="caption text-muted">{{ $order_detls[0]->address }}</span>
                            </div>
                        </div>
                        <div>
                            <img alt="" src="{{ $items[0]['user_profile'] }}" class="customer-img-box">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6>{{ labels('admin_labels.seller_info', 'Seller Info') }}</h6>
                            <div class="d-flex mt-3 align-items-center">
                                <span
                                    class="body-default me-1">{{ labels('admin_labels.seller_name', 'Seller Name') }}:</span>
                                <span class="caption text-muted">{{ $sellers[0]['seller_name'] }}</span>
                            </div>

                            <div class="d-flex mt-2 align-items-center">
                                <span class="body-default me-1">{{ labels('admin_labels.mobile', 'Contact') }}:</span>
                                <span class="caption text-muted">{{ $sellers[0]['seller_mobile'] }}</span>
                            </div>
                            <div class="d-flex mt-2 align-items-center">
                                <span class="body-default me-1">{{ labels('admin_labels.email', 'Email') }}:</span>
                                <span class="caption text-muted">{{ $sellers[0]['seller_email'] }}</span>
                            </div>
                        </div>
                        <div>
                            <img alt=""
                                src="{{ !empty($sellers[0]['shop_logo']) ? app(MediaService::class)->getMediaImageUrl($sellers[0]['shop_logo']) : '' }}"
                                class="customer-img-box">
                        </div>

                    </div>
                </div>
            </div>

        </div>
        <div class="row mt-5 order-detail">
            <div class="col-lg-8 col-xl-9">

                <form id="update_form">
                    @for ($i = 0; $i < count($sellers); $i++)
                        @php
                            $seller_data = fetchDetails(
                                \App\Models\User::class,
                                ['id' => $sellers[$i]['user_id']],
                                ['username', 'fcm_id'],
                            );
                            $seller_otp = fetchDetails(
                                \App\Models\OrderItems::class,
                                ['order_id' => $order_detls[0]->order_id, 'seller_id' => $sellers[$i]['id']],
                                'otp',
                            )[0]->otp;
                            $order_charges_data = fetchDetails(OrderCharges::class, [
                                'order_id' => $order_detls[0]->order_id,
                                'seller_id' => $sellers[$i]['id'],
                            ]);
                            $seller_order = app(OrderService::class)->getOrderDetails(
                                ['o.id' => $order_detls[0]->order_id, 'oi.seller_id' => $sellers[$i]['id']],
                                '',
                                '',
                                $store_id,
                            );
                            $pickup_location = collect($seller_order)
                                ->pluck('pickup_location')
                                ->unique()
                                ->values()
                                ->all();
                        @endphp
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <span
                                            class="caption text-muted">{{ labels('admin_labels.seller', 'Seller') }}</span>

                                        <p>{{ $seller_data[0]->username }}</p>
                                    </div>
                                    <div>
                                        <span>{{ labels('admin_labels.otp', 'OTP') }}</span>
                                        <p class="btn-primary btn-sm">
                                            {{ isset($order_charges_data[0]->otp) ? $order_charges_data[0]->otp : $seller_otp }}
                                        </p>

                                    </div>
                                </div>

                                @for ($j = 0; $j < count($pickup_location); $j++)
                                    @php
                                        // --------------------------------------- code for shiprocket
                                        //-----------------------------------------------

                                        $ids = '';
                                        foreach ($seller_order as $row) {
                                            if ($row->pickup_location == $pickup_location[$j]) {
                                                $ids .= $row->order_item_id . ',';
                                            }
                                        }
                                    @endphp
                                    <input type="hidden" name="edit_order_id" value="{{ $order_detls[0]->order_id }}">
                                    @php
                                        $total = 0;
                                        $tax_amount = 0;
                                    @endphp

                                    <div class="table-responsive mt-4">
                                        <table
                                            class="table table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100 edit-order-table">
                                            <thead class="thead-light thead-50 text-capitalize">
                                                <tr>

                                                    <th class="w-40">
                                                        {{ labels('admin_labels.product_items', 'Product Items') }}
                                                    </th>
                                                    <th>{{ labels('admin_labels.variations', 'Variation') }}</th>
                                                    <th>{{ labels('admin_labels.selling_price', 'Selling Price') }}</th>
                                                    <th>{{ labels('admin_labels.list_price', 'List Price') }}</th>
                                                    <th>{{ labels('admin_labels.quantity', 'Qty') }}</th>
                                                    <th>{{ labels('admin_labels.deliver_by', 'Deliver By') }}</th>
                                                    <th>{{ labels('admin_labels.active_status', 'Active Status') }}</th>

                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    $item_subtotal = 0;
                                                    $total = 0;
                                                    $tax_amount = 0;
                                                @endphp

                                                @foreach ($items as $item)
                                                    @php
                                                        $selected = '';
                                                        $item['discounted_price'] =
                                                            $item['discounted_price'] == ''
                                                                ? 0
                                                                : $item['discounted_price'];
                                                        $total += $subtotal =
                                                            $item['quantity'] != 0 &&
                                                            ($item['discounted_price'] != '' &&
                                                                $item['discounted_price'] > 0) &&
                                                            $item['price'] > $item['discounted_price']
                                                                ? $item['price'] - $item['discounted_price']
                                                                : $item['price'] * $item['quantity'];
                                                        $tax_amount += $item['tax_amount'];
                                                        $total += $subtotal = $tax_amount;
                                                        $item_subtotal += $item['item_subtotal'];
                                                    @endphp

                                                    @if ($sellers[$i]['id'] == $item['seller_id'])
                                                        @if ($pickup_location[$j] == $item['pickup_location'])
                                                            @php
                                                                $order_tracking_data = app(
                                                                    ShiprocketService::class,
                                                                )->getShipmentId($item['id'], $order_detls[0]->id);
                                                                $langCode = app(\App\Services\TranslationService::class)->getLanguageCode();
                                                                $decoded_name = json_decode($item['pname'] ?? '', true);
                                                                $product_name = is_array($decoded_name)
                                                                    ? ($decoded_name[$langCode] ?? ($decoded_name['en'] ?? reset($decoded_name)))
                                                                    : ($item['pname'] ?? '');
                                                                $selling_price = (float) ($item['discounted_price'] > 0 ? $item['discounted_price'] : $item['price']);
                                                                $list_price = (float) ($item['price'] ?? 0);
                                                            @endphp
                                                            <tr>
                                                                <td class="align-items-center d-flex">
                                                                    <img alt=""
                                                                        class="avatar avatar-60 rounded ms-3"
                                                                        src="{{ app(MediaService::class)->getMediaImageUrl($item['product_image']) }}"
                                                                        alt="{{ labels('admin_labels.image_description_alt', 'Image Description') }}">
                                                                    <div class="ms-2">
                                                                        <h6 class="title-color">{{ $product_name }}</h6>
                                                                    </div>
                                                                </td>
                                                                <td>{{ isset($item['product_variants']) && !empty($item['product_variants']) ? str_replace(',', ' | ', $item['product_variants'][0]['variant_values']) : '-' }}
                                                                </td>
                                                                <td>{{ app(CurrencyService::class)->formateCurrency(formatePriceDecimal($selling_price)) }}</td>
                                                                <td>{{ app(CurrencyService::class)->formateCurrency(formatePriceDecimal($list_price)) }}</td>
                                                                <td>{{ $item['quantity'] }}</td>
                                                                <td>{{ $item['deliver_by'] }}</td>

                                                                @php
                                                                    $badges = [
                                                                        'awaiting' => 'secondary',
                                                                        'received' => 'primary',
                                                                        'processed' => 'info',
                                                                        'shipped' => 'warning',
                                                                        'delivered' => 'success',
                                                                        'returned' => 'danger',
                                                                        'cancelled' => 'danger',
                                                                        'return_request_approved' => 'success',
                                                                        'return_request_decline' => 'danger',
                                                                        'return_request_pending' => 'warning',
                                                                        'return_pickedup' => 'success',
                                                                    ];

                                                                    if (
                                                                        $item['active_status'] ==
                                                                        'return_request_pending'
                                                                    ) {
                                                                        $status = 'Return Requested';
                                                                    } elseif (
                                                                        $item['active_status'] ==
                                                                        'return_request_approved'
                                                                    ) {
                                                                        $status = 'Return Approved';
                                                                    } elseif (
                                                                        $item['active_status'] ==
                                                                        'return_request_decline'
                                                                    ) {
                                                                        $status = 'Return Declined';
                                                                    } else {
                                                                        $status = $item['active_status'];
                                                                    }
                                                                @endphp

                                                                <td>
                                                                    <small><span
                                                                            class="mt-1 badge badge-sm bg-{{ $badges[$item['active_status']] }}">{{ $status }}</span></small>
                                                                </td>

                                                                @if ($item['product_type'] == 'digital_product' && $item['download_allowed'] == 0 && $item['is_sent'] == 0)
                                                                    <td>
                                                                        <a href="javascript:void(0)"
                                                                            class="btn reset-btn ml-3"
                                                                            id="sendDigitalProductMail"
                                                                            data-bs-target="#sendMailModal"
                                                                            data-bs-toggle="modal" title="Edit"
                                                                            data-id="{{ $item['id'] }}">
                                                                            <i class="fas fa-paper-plane"></i>
                                                                        </a>
                                                                        <a href="https://mail.google.com/mail/?view=cm&fs=1&tf=1&to={{ $item['user_email'] }}"
                                                                            class="btn btn-danger ml-3" target="_blank">
                                                                            <i class="fab fa-google"></i>
                                                                        </a>
                                                                    </td>
                                                                @endif
                                                            </tr>
                                                        @endif
                                                    @endif
                                                @endforeach

                                            </tbody>
                                        </table>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    @endfor
                </form>
            </div>
            <div class="col-lg-4 col-xl-3">


                <div class="card">
                    <h6 class="mb-3">{{ labels('admin_labels.payment_info', 'Payment Info') }}</h6>
                    @if (isset($order_detls[0]->txn_id) && !empty($order_detls[0]->txn_id))
                        <div class="d-flex ">
                            <span>{{ labels('admin_labels.id', 'ID') }}:</span>
                            <span class="text-muted ms-1">#{{ $order_detls[0]->txn_id }}</span>
                        </div>
                    @endif
                    <div class="d-flex mt-2 align-items-center flex-wrap">
                        <span>{{ labels('admin_labels.payment_method', 'Payment Method') }}:</span>
                        <span class="text-muted ms-1">
                            @if (isset($orderModel) && $orderModel?->manualPaymentMethod)
                                {{ $orderModel->manualPaymentMethod->name_en ?: $orderModel->manualPaymentMethod->name_ar }}
                                <small class="text-muted">({{ $order_detls[0]->payment_method }})</small>
                            @else
                                {{ ucfirst(str_replace('_', ' ', $order_detls[0]->payment_method)) }}
                            @endif
                        </span>
                        @if (isset($transaction_search_res) && !empty($transaction_search_res))
                            <a href="javascript:void(0)" class="edit_transaction btn active ms-5"
                                title="{{ labels('admin_labels.title_update_bank_transfer_status', 'Update bank transfer receipt status') }}"
                                data-id="{{ $transaction_search_res[0]->id }}"
                                data-txn_id="{{ $transaction_search_res[0]->txn_id }}"
                                data-status="{{ $transaction_search_res[0]->status }}"
                                data-message="{{ $transaction_search_res[0]->message }}"
                                data-bs-target="#payment_transaction_modal" data-bs-toggle="modal">
                                <i class='bx bxs-pencil me-1'></i>{{ labels('admin_labels.edit', 'Edit') }}
                            </a>
                        @endif
                    </div>

                    @if (isset($orderModel) && !empty($orderModel->gateway_session_id))
                        <div class="d-flex mt-2">
                            <span>{{ labels('admin_labels.gateway_session_id', 'Gateway Session') }}:</span>
                            <span class="text-muted ms-1 text-break">{{ $orderModel->gateway_session_id }}</span>
                        </div>
                    @endif
                    @if (isset($orderModel) && !empty($orderModel->gateway_payment_id))
                        <div class="d-flex mt-2">
                            <span>{{ labels('admin_labels.gateway_payment_id', 'Gateway Payment') }}:</span>
                            <span class="text-muted ms-1 text-break">{{ $orderModel->gateway_payment_id }}</span>
                        </div>
                    @endif

                    @if (isset($orderModel) && ($orderModel->manual_payment_method_id || !empty($orderModel->payment_reference_number) || !empty($orderModel->payment_receipt_path)))
                        <div class="border-top mt-3 pt-2">
                            <div class="fw-semibold mb-1">{{ labels('admin_labels.manual_payment_details', 'Manual Payment Details') }}</div>
                            @if (!empty($orderModel->payment_reference_number))
                                <div class="d-flex justify-content-between small mb-1">
                                    <span>{{ labels('admin_labels.reference_number', 'Reference #') }}:</span>
                                    <span class="fw-semibold">{{ $orderModel->payment_reference_number }}</span>
                                </div>
                            @endif
                            @if (!empty($orderModel->payment_receipt_path))
                                @php
                                    $receiptUrl = str_starts_with($orderModel->payment_receipt_path, 'http')
                                        ? $orderModel->payment_receipt_path
                                        : asset('storage/' . ltrim($orderModel->payment_receipt_path, '/'));
                                    $isPdfReceipt = str_ends_with(strtolower($orderModel->payment_receipt_path), '.pdf');
                                @endphp
                                <div class="mt-2">
                                    <div class="small mb-1">{{ labels('admin_labels.payment_receipt', 'Payment Receipt') }}:</div>
                                    @if ($isPdfReceipt)
                                        <a href="{{ $receiptUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                            <i class="bx bxs-file-pdf me-1"></i>{{ labels('admin_labels.view_receipt_pdf', 'View Receipt PDF') }}
                                        </a>
                                    @else
                                        <a href="{{ $receiptUrl }}" target="_blank" rel="noopener" class="d-inline-block">
                                            <img src="{{ $receiptUrl }}" alt="Payment Receipt" class="img-thumbnail" style="max-height: 120px;">
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif

                    @if (isset($orderModel) && (float) $orderModel->deposit_amount > 0)
                        <div class="border-top mt-3 pt-2">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold">{{ labels('admin_labels.deposit_earnest_money', 'Deposit (Earnest Money)') }}</span>
                                @if ($orderModel->deposit_paid)
                                    <span class="badge bg-success">{{ labels('admin_labels.paid', 'Paid') }}</span>
                                @else
                                    <span class="badge bg-warning text-dark">{{ labels('admin_labels.pending_status', 'Pending') }}</span>
                                @endif
                            </div>
                            <div class="d-flex justify-content-between small">
                                <span>{{ labels('admin_labels.deposit_amount', 'Deposit Paid Online') }}:</span>
                                <span class="fw-semibold">{{ app(CurrencyService::class)->formateCurrency(formatePriceDecimal($orderModel->deposit_amount)) }}</span>
                            </div>
                            <div class="d-flex justify-content-between small mt-1">
                                <span>{{ labels('admin_labels.remaining_cod_amount', 'Remaining COD on Delivery') }}:</span>
                                <span class="fw-semibold">{{ app(CurrencyService::class)->formateCurrency(formatePriceDecimal($orderModel->remaining_cod_amount)) }}</span>
                            </div>
                        </div>
                    @endif

                    @if (isset($orderModel) && ($orderModel->is_split_order || !empty($orderModel->split_group_id)))
                        <div class="alert alert-info mt-3 mb-0 p-2 small">
                            <div class="fw-semibold">{{ labels('admin_labels.split_order', 'Split Order Group') }}</div>
                            <div>Group ID: <code>{{ $orderModel->split_group_id }}</code></div>
                            @if (!empty($orderModel->split_reason))
                                <div>Reason: {{ ucfirst(str_replace('_', ' ', $orderModel->split_reason)) }}</div>
                            @endif
                            @if (isset($siblingOrders) && $siblingOrders->isNotEmpty())
                                <div class="mt-1">
                                    <span>{{ labels('admin_labels.sibling_orders', 'Related Shipments') }}:</span>
                                    @foreach ($siblingOrders as $sibling)
                                        <a href="{{ route('admin.orders.edit', $sibling->id) }}" class="badge bg-primary text-decoration-none me-1">
                                            #{{ $sibling->id }} ({{ $sibling->payment_method }})
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                    @if (!empty($bank_transfer))
                        <table class="table">
                            <th></th>
                            <tbody>
                                <tr>
                                    <td>
                                        @php
                                            $status = ['history', 'ban', 'check'];
                                        @endphp

                                        <div class="row">
                                            @php $i = 1; @endphp
                                            @foreach ($bank_transfer as $row1)
                                                @php
                                                    $imagePath = asset('/storage/' . $row1->attachments);
                                                @endphp
                                                <div
                                                    class="col-md-12 align-items-center d-flex justify-content-between mb-2 mt-2">
                                                    <small>[<a href="{{ $imagePath }}"
                                                            target="_blank">{{ labels('admin_labels.attachment_text', 'Attachment') }}{{ $i }}
                                                        </a>]</small>
                                                    @if ($row1->status == 0)
                                                        <label for=""
                                                            class="badge bg-warning ms-1">{{ labels('admin_labels.pending_status', 'Pending') }}</label>
                                                    @elseif ($row1->status == 1)
                                                        <label for=""
                                                            class="badge bg-danger ms-1">{{ labels('admin_labels.rejected_status', 'Rejected') }}</label>
                                                    @elseif ($row1->status == 2)
                                                        <label for=""
                                                            class="badge bg-primary ms-1">{{ labels('admin_labels.accepted_status', 'Accepted') }}</label>
                                                    @else
                                                        <label for="" class="badge bg-danger ms-1">{{ labels('admin_labels.invalid_value_text', 'Invalid Value') }}</label>
                                                    @endif
                                                    <button class="btn btn-primary btn-xs ms-1 mb-1 delete-data"
                                                        title="{{ labels('admin_labels.title_delete', 'Delete') }}"
                                                        data-url="{{ route('admin.orders.delete_receipt', $row1->id) }}"
                                                        data-id="{{ $row1->id }}">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </div>
                                                @php $i++; @endphp
                                            @endforeach
                                        </div>

                                        <div class="col-md-12">
                                            <select name="update_receipt_status" id="update_receipt_status"
                                                class="form-select status" data-id="{{ $order_detls[0]->id }}"
                                                data-user_id="{{ $order_detls[0]->user_id }}">
                                                <option value=''>
                                                    {{ labels('admin_labels.select', 'Select Status') }}
                                                </option>
                                                <option value="1"
                                                    {{ isset($bank_transfer[0]->status) && $bank_transfer[0]->status == 1 ? 'selected' : '' }}>
                                                    {{ labels('admin_labels.rejected_status', 'Rejected') }}
                                                </option>
                                                <option value="2"
                                                    {{ isset($bank_transfer[0]->status) && $bank_transfer[0]->status == 2 ? 'selected' : '' }}>
                                                    {{ labels('admin_labels.accepted_status', 'Accepted') }}
                                                </option>
                                            </select>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    @endif
                </div>
                <div class="card mt-5">
                    @php
                        $displayDeliveryCharge = (float) ('' . ($order_detls[0]->delivery_charge ?? 0));

                        // Fallback to seller delivery charge when order delivery charge is zero (e.g. after returns)
                        if ($displayDeliveryCharge == 0 && isset($items[0]['seller_delivery_charge'])) {
                            $displayDeliveryCharge = (float) $items[0]['seller_delivery_charge'];
                        }
                    @endphp
                    <h6>{{ labels('admin_labels.total_order_amount', 'Total Order Amount') }}</h6>
                    <div class="mt-3">
                        <span class="text-muted float-start">{{ labels('admin_labels.sub_total', 'Sub Total') }}</span>
                        <span
                            class="float-end">{{ app(CurrencyService::class)->formateCurrency(formatePriceDecimal($item_subtotal)) }}</span>
                    </div>
                    <div class="mt-3">
                        <span
                            class="text-muted float-start">{{ labels('admin_labels.delivery_charges', 'Shipping Charges') }}</span>
                        <span
                            class="float-end">{{ app(CurrencyService::class)->formateCurrency(formatePriceDecimal($displayDeliveryCharge)) }}</span>
                    </div>
                    <div class="mt-3">
                        <span
                            class="text-muted float-start">{{ labels('admin_labels.wallet_balance', 'Wallet Balance') }}</span>
                        <span
                            class="float-end">{{ app(CurrencyService::class)->formateCurrency(formatePriceDecimal($items[0]['wallet_balance'])) }}</span>
                    </div>

                    <div class="mt-3">
                        <span
                            class="text-muted float-start">{{ labels('admin_labels.discount_amount', 'Discount Amount') }}</span>
                        <span class="float-end">
                            {{ app(CurrencyService::class)->formateCurrency(formatePriceDecimal($order_detls[0]->promo_discount ?? 0)) }}
                        </span>

                    </div>
                    <hr class="mt-3">
                    <div>
                        @php
                            $total =
                                $item_subtotal +
                                $displayDeliveryCharge -
                                ($order_detls[0]->promo_discount ?? 0) -
                                $items[0]['wallet_balance'];
                        @endphp

                        <span class="float-start">{{ labels('admin_labels.total_amount', 'Total Amount') }}</span>
                        <h6 class="float-end">
                            {{ app(CurrencyService::class)->formateCurrency(formatePriceDecimal($total)) }}</h6>
                    </div>
                </div>
            </div>

                @php
                    $bostaOrderId = $order_detls[0]->order_id ?? $order_detls[0]->id;
                    $bostaStatusMeta = isset($bostaShipment) && $bostaShipment
                        ? \App\Models\BostaShipment::statusMeta($bostaShipment->status)
                        : null;
                    $flextockStatusMeta = isset($flextockOrder) && $flextockOrder
                        ? \App\Models\FlextockOrder::statusMeta($flextockOrder->status)
                        : null;
                @endphp

                <div class="col-12 mt-4">
                    <div class="card p-4" id="bosta-flextock-panel">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <h5 class="mb-1">
                                    <i class="bx bxs-truck text-primary me-1"></i>
                                    {{ labels('admin_labels.bosta_shipping', 'Bosta (Egypt)') }} &amp;
                                    {{ labels('admin_labels.flextock_fulfillment', 'Flextock Fulfillment') }}
                                </h5>
                                <p class="text-muted small mb-0">
                                    {{ labels('admin_labels.tracking_timeline', 'Live Tracking Timeline') }} · COD · PDF Waybill · Warehouse Dispatch
                                </p>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('admin.shipping.bosta.index') }}" class="btn btn-outline-secondary btn-sm">
                                    <i class="bx bx-list-ul me-1"></i>{{ labels('admin_labels.bosta_shipments', 'Bosta Shipments') }}
                                </a>
                                <a href="{{ route('admin.fulfillment.flextock.index') }}" class="btn btn-outline-secondary btn-sm">
                                    <i class="bx bx-package me-1"></i>{{ labels('admin_labels.flextock_fulfillment', 'Flextock Fulfillment') }}
                                </a>
                            </div>
                        </div>

                        <div class="row g-4">
                            {{-- Bosta Shipping Column --}}
                            <div class="col-lg-7">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                        <h6 class="mb-0">{{ labels('admin_labels.bosta_shipping', 'Bosta (Egypt)') }}</h6>
                                        @if (isset($bostaShipment) && $bostaShipment && $bostaStatusMeta)
                                            <span class="bosta-badge {{ $bostaStatusMeta['badge_class'] }}">
                                                <i class="{{ $bostaStatusMeta['icon'] }}"></i>
                                                {{ $bostaStatusMeta['label'] }}
                                            </span>
                                        @elseif (empty($bostaConfigured))
                                            <span class="badge bg-warning text-dark">Not Configured</span>
                                        @endif
                                    </div>

                                    @if (isset($bostaShipment) && $bostaShipment)
                                        <div class="row g-2 mb-3 small">
                                            <div class="col-sm-6">
                                                <span class="text-muted d-block">{{ labels('admin_labels.tracking_number', 'Tracking Number') }}</span>
                                                <a href="{{ route('shipping.bosta.track', ['trackingNumber' => $bostaShipment->tracking_number]) }}"
                                                    target="_blank" class="fw-bold text-primary">
                                                    {{ $bostaShipment->tracking_number }}
                                                    <i class="bx bx-link-external ms-1"></i>
                                                </a>
                                            </div>
                                            <div class="col-sm-6">
                                                <span class="text-muted d-block">{{ labels('admin_labels.current_city', 'Current City') }}</span>
                                                <span class="fw-semibold">{{ $bostaShipment->current_city ?: '—' }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <span class="text-muted d-block">{{ labels('admin_labels.estimated_delivery', 'Estimated Delivery') }}</span>
                                                <span class="fw-semibold">{{ $bostaShipment->estimated_delivery_date?->format('Y-m-d') ?? '—' }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <span class="text-muted d-block">COD</span>
                                                @if ($bostaShipment->cod_amount > 0)
                                                    <span class="fw-semibold">{{ number_format($bostaShipment->cod_amount, 2) }} EGP</span>
                                                    @if ($bostaShipment->cod_collected_at)
                                                        <span class="badge bg-success ms-1">{{ labels('admin_labels.cod_collected', 'COD Collected') }}</span>
                                                    @else
                                                        <span class="badge bg-warning text-dark ms-1">{{ labels('admin_labels.cod_pending', 'COD Pending') }}</span>
                                                    @endif
                                                @else
                                                    <span class="text-muted">Prepaid</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="d-flex flex-wrap gap-2 mb-3">
                                            <a href="{{ route('shipping.bosta.waybill', ['orderId' => $bostaOrderId]) }}"
                                                target="_blank" class="btn btn-sm btn-primary bosta-action-btn">
                                                <i class="bx bx-printer me-1"></i>{{ labels('admin_labels.print_waybill', 'Print Waybill (PDF)') }}
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-primary bosta-action-btn js-bosta-refresh"
                                                data-url="{{ route('shipping.bosta.track', ['trackingNumber' => $bostaShipment->tracking_number]) }}?refresh=1&format=json">
                                                <i class="bx bx-refresh me-1"></i>{{ labels('front_messages.refresh_tracking', 'Refresh Status') }}
                                            </button>
                                            @if ($bostaShipment->cod_amount > 0 && !$bostaShipment->cod_collected_at)
                                                <button type="button" class="btn btn-sm btn-success bosta-action-btn js-bosta-post-action"
                                                    data-url="{{ route('shipping.bosta.collect_cash', ['orderId' => $bostaOrderId]) }}"
                                                    data-confirm="Mark Bosta COD cash as collected for order #{{ $bostaOrderId }}?">
                                                    <i class="bx bx-money me-1"></i>{{ labels('admin_labels.collect_cod', 'Mark COD Collected') }}
                                                </button>
                                            @endif
                                            @if (!$bostaShipment->isTerminal())
                                                <button type="button" class="btn btn-sm btn-outline-danger bosta-action-btn js-bosta-post-action"
                                                    data-url="{{ route('shipping.bosta.cancel', ['orderId' => $bostaOrderId]) }}"
                                                    data-confirm="Cancel Bosta shipment {{ $bostaShipment->tracking_number }}?">
                                                    <i class="bx bx-x-circle me-1"></i>{{ labels('admin_labels.cancel_shipment', 'Cancel Shipment') }}
                                                </button>
                                            @endif
                                        </div>

                                        @php
                                            $bostaEvents = array_reverse($bostaShipment->webhook_events ?? []);
                                        @endphp
                                        <div class="mt-3 pt-3 border-top">
                                            <p class="small fw-semibold mb-2">{{ labels('admin_labels.tracking_timeline', 'Live Tracking Timeline') }}</p>
                                            @if (!empty($bostaEvents))
                                                <ul class="bosta-timeline">
                                                    @foreach ($bostaEvents as $ev)
                                                        <li class="bosta-timeline-item">
                                                            <span class="bosta-timeline-dot"></span>
                                                            <div class="small fw-semibold">{{ $ev['status_label'] ?? $ev['status'] ?? 'Update' }}</div>
                                                            <div class="text-muted small">
                                                                {{ $ev['city'] ?? '' }}
                                                                @if (!empty($ev['timestamp']))
                                                                    · {{ $ev['timestamp'] }}
                                                                @endif
                                                            </div>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <p class="text-muted small mb-0">{{ labels('front_messages.no_tracking_events_yet', 'Your shipment has been registered and is awaiting courier scan.') }}</p>
                                            @endif
                                        </div>
                                    @endif

                                    @if (!isset($bostaShipment) || !$bostaShipment || $bostaShipment->status === \App\Models\BostaShipment::STATUS_CANCELLED)
                                        <form id="bostaCreateShipmentForm" action="{{ route('shipping.bosta.create') }}" method="POST"
                                            class="{{ isset($bostaShipment) && $bostaShipment ? 'mt-3 pt-3 border-top' : '' }}">
                                            @csrf
                                            <input type="hidden" name="order_id" value="{{ $bostaOrderId }}">
                                            <div class="row g-2">
                                                <div class="col-md-5">
                                                    <label for="bosta_create_city" class="form-label small mb-1">{{ labels('admin_labels.current_city', 'City (Optional)') }}</label>
                                                    <input type="text" class="form-control form-control-sm" id="bosta_create_city" name="city"
                                                        placeholder="Cairo, Giza, Alexandria...">
                                                </div>
                                                <div class="col-md-7">
                                                    <label for="bosta_create_notes" class="form-label small mb-1">{{ labels('admin_labels.message', 'Delivery Notes') }}</label>
                                                    <input type="text" class="form-control form-control-sm" id="bosta_create_notes" name="notes"
                                                        placeholder="Courier instructions (optional)">
                                                </div>
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm mt-3 bosta-action-btn">
                                                <i class="bx bxs-truck me-1"></i>{{ labels('admin_labels.create_bosta_shipment', 'Create Bosta Shipment') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            {{-- Flextock Fulfillment Column --}}
                            <div class="col-lg-5">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                        <h6 class="mb-0">{{ labels('admin_labels.flextock_fulfillment', 'Flextock Fulfillment') }}</h6>
                                        @if (isset($flextockOrder) && $flextockOrder && $flextockStatusMeta)
                                            <span class="bosta-badge {{ $flextockStatusMeta['badge_class'] }}">
                                                <i class="{{ $flextockStatusMeta['icon'] }}"></i>
                                                {{ $flextockStatusMeta['label'] }}
                                            </span>
                                        @elseif (empty($flextockConfigured))
                                            <span class="badge bg-secondary">Not Configured</span>
                                        @endif
                                    </div>

                                    @if (isset($flextockOrder) && $flextockOrder)
                                        <div class="row g-2 mb-3 small">
                                            <div class="col-12">
                                                <span class="text-muted d-block">Flextock Order ID</span>
                                                <span class="fw-bold">{{ $flextockOrder->flextock_order_id }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <span class="text-muted d-block">Warehouse</span>
                                                <span class="fw-semibold">{{ $flextockOrder->warehouse_location ?: '—' }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <span class="text-muted d-block">{{ labels('admin_labels.tracking_number', 'Tracking Number') }}</span>
                                                <span class="fw-semibold">{{ $flextockOrder->tracking_number ?: '—' }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <span class="text-muted d-block">Packed At</span>
                                                <span>{{ $flextockOrder->packed_at?->format('Y-m-d H:i') ?? '—' }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <span class="text-muted d-block">Shipped At</span>
                                                <span>{{ $flextockOrder->shipped_at?->format('Y-m-d H:i') ?? '—' }}</span>
                                            </div>
                                        </div>

                                        <div class="d-flex flex-wrap gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-primary bosta-action-btn js-bosta-refresh"
                                                data-url="{{ route('admin.fulfillment.flextock.track_order', ['flextockOrderId' => $flextockOrder->flextock_order_id]) }}">
                                                <i class="bx bx-refresh me-1"></i>{{ labels('front_messages.refresh_tracking', 'Refresh Status') }}
                                            </button>
                                            @if (!in_array($flextockOrder->status, [\App\Models\FlextockOrder::STATUS_CANCELLED, \App\Models\FlextockOrder::STATUS_DELIVERED], true))
                                                <button type="button" class="btn btn-sm btn-outline-danger bosta-action-btn js-bosta-post-action"
                                                    data-url="{{ route('admin.fulfillment.flextock.cancel_order', ['flextockOrderId' => $flextockOrder->flextock_order_id]) }}"
                                                    data-confirm="Cancel Flextock fulfillment order {{ $flextockOrder->flextock_order_id }}?">
                                                    <i class="bx bx-x-circle me-1"></i>Cancel Fulfillment
                                                </button>
                                            @endif
                                        </div>
                                    @else
                                        <p class="text-muted small mb-3">
                                            Dispatch this order to the Flextock warehouse for automated pick, pack, and Bosta handoff.
                                        </p>
                                        <button type="button" class="btn btn-outline-primary btn-sm bosta-action-btn js-bosta-post-action"
                                            data-url="{{ route('admin.fulfillment.flextock.create_order', ['order' => $bostaOrderId]) }}"
                                            data-confirm="Send order #{{ $bostaOrderId }} to Flextock fulfillment?">
                                            <i class="bx bx-send me-1"></i>Send to Flextock Warehouse
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- model for update bank transfer recipt  -->
    <div class="modal fade" tabindex="-1" role="dialog" aria-hidden="true" id="payment_transaction_modal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="user_name"></h5>
                    <div class="d-flex justify-content-end"><button type="button" class="btn-close"
                            data-bs-dismiss="modal" aria-label="Close"></button></div>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card card-info">
                                <!-- form start -->
                                <form class="form-horizontal " id="edit_transaction_form"
                                    action="{{ route('admin.customers.edit_transactions') }}" method="POST"
                                    enctype="multipart/form-data">
                                    <input type="hidden" name="id" id="id">
                                    <div class="modal-body">
                                        <div class="col-md-12">
                                            <label for="transaction" class="mb-2 mt-2">
                                                {{ labels('admin_labels.update_transaction', 'Update Transaction') }}
                                            </label>
                                            <select class="form-control form-select" name="status" id="t_status">
                                                <option value="awaiting"> {{ labels('admin_labels.awaiting_status', 'Awaiting') }} </option>
                                                <option value="success"> {{ labels('admin_labels.success_status', 'Success') }} </option>
                                                <option value="failed"> {{ labels('admin_labels.failed_status', 'Failed') }} </option>
                                            </select>
                                        </div>
                                        <div class="col-md-12">
                                            <label for="txn_id"
                                                class="mb-2 mt-2">{{ labels('admin_labels.transaction_id', 'Transaction ID') }}</label>
                                            <input type="text" class="form-control" name="txn_id" id="txn_id"
                                                placeholder="txn_id" />
                                        </div>
                                        <div class="col-md-12">
                                            <label for="message"
                                                class="mb-2 mt-2">{{ labels('admin_labels.message', 'Message') }}</label>
                                            <input type="text" class="form-control" name="message"
                                                id="transaction_message" placeholder="{{ labels('admin_labels.placeholder_message', 'Message') }}" />
                                        </div>

                                    </div>
                                    <div class="modal-footer">
                                        <div class="d-flex justify-content-end mt-4">
                                            <button type="reset"
                                                class="btn mx-2 reset_button">{{ labels('admin_labels.reset', 'Reset') }}</button>
                                            <button type="submit" class="btn btn-primary submit_button"
                                                id="">{{ labels('admin_labels.update_transaction', 'Update Transaction') }}
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>

                        </div>

                    </div>


                </div>
                </form>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
    <script>
        (function() {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            function notify(ok, msg) {
                if (window.iziToast) {
                    iziToast[ok ? 'success' : 'error']({
                        message: msg || (ok ? 'Completed.' : 'Request failed.'),
                        position: 'topRight'
                    });
                } else {
                    alert(msg || (ok ? 'Completed.' : 'Request failed.'));
                }
            }

            const createForm = document.getElementById('bostaCreateShipmentForm');
            if (createForm) {
                createForm.addEventListener('submit', async function(e) {
                    e.preventDefault();
                    const btn = createForm.querySelector('button[type="submit"]');
                    const prev = btn ? btn.innerHTML : '';
                    if (btn) {
                        btn.disabled = true;
                        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Creating...';
                    }
                    try {
                        const res = await fetch(createForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: new FormData(createForm)
                        });
                        const data = await res.json();
                        const ok = res.ok && !data.error;
                        notify(ok, data.message);
                        if (ok) {
                            setTimeout(() => window.location.reload(), 650);
                        }
                    } catch (err) {
                        notify(false, err.message || 'Network error');
                    } finally {
                        if (btn) {
                            btn.disabled = false;
                            btn.innerHTML = prev;
                        }
                    }
                });
            }

            document.querySelectorAll('.js-bosta-refresh').forEach(function(btn) {
                btn.addEventListener('click', async function() {
                    const url = btn.getAttribute('data-url');
                    const prev = btn.innerHTML;
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Refreshing...';
                    try {
                        const res = await fetch(url, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        const data = await res.json();
                        const ok = res.ok && !data.error;
                        notify(ok, ok ? 'Tracking status refreshed.' : (data.message || 'Unable to refresh.'));
                        if (ok) {
                            setTimeout(() => window.location.reload(), 650);
                        }
                    } catch (err) {
                        notify(false, err.message || 'Network error');
                    } finally {
                        btn.disabled = false;
                        btn.innerHTML = prev;
                    }
                });
            });

            document.querySelectorAll('.js-bosta-post-action').forEach(function(btn) {
                btn.addEventListener('click', async function() {
                    const confirmMsg = btn.getAttribute('data-confirm');
                    if (confirmMsg && !window.confirm(confirmMsg)) {
                        return;
                    }
                    const url = btn.getAttribute('data-url');
                    const prev = btn.innerHTML;
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Working...';
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            }
                        });
                        const data = await res.json();
                        const ok = res.ok && !data.error;
                        notify(ok, data.message);
                        if (ok) {
                            setTimeout(() => window.location.reload(), 650);
                        }
                    } catch (err) {
                        notify(false, err.message || 'Network error');
                    } finally {
                        btn.disabled = false;
                        btn.innerHTML = prev;
                    }
                });
            });
        })();
    </script>
@endsection

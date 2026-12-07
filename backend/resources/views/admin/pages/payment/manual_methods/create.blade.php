@extends('admin/layout')
@section('title')
    {{ labels('admin_labels.add_manual_payment_method', 'Add Custom Payment Method') }}
@endsection
@section('content')
    <x-admin.breadcrumb
        :title="labels('admin_labels.add_manual_payment_method', 'Add Custom Payment Method')"
        :subtitle="labels('admin_labels.create_manual_method_subtitle', 'Define bilingual instructions, QR code, and verification rules')"
        :breadcrumbs="[
            ['label' => labels('admin_labels.manual_payment_methods', 'Manual Payment Methods'), 'url' => route('admin.manual_payment_methods.index')],
            ['label' => labels('admin_labels.create', 'Create')],
        ]"
    />

    <div class="card">
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.manual_payment_methods.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @include('admin.pages.payment.manual_methods._form', ['paymentMethod' => null])
            </form>
        </div>
    </div>
@endsection

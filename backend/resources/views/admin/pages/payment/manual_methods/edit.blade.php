@extends('admin/layout')
@section('title')
    {{ labels('admin_labels.edit_manual_payment_method', 'Edit Custom Payment Method') }}
@endsection
@section('content')
    <x-admin.breadcrumb
        :title="labels('admin_labels.edit_manual_payment_method', 'Edit Custom Payment Method')"
        :subtitle="$paymentMethod->localizedName()"
        :breadcrumbs="[
            ['label' => labels('admin_labels.manual_payment_methods', 'Manual Payment Methods'), 'url' => route('admin.manual_payment_methods.index')],
            ['label' => labels('admin_labels.edit', 'Edit')],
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

            <form action="{{ route('admin.manual_payment_methods.update', $paymentMethod) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('admin.pages.payment.manual_methods._form', ['paymentMethod' => $paymentMethod])
            </form>
        </div>
    </div>
@endsection

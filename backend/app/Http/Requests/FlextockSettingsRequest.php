<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FlextockSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'enabled' => ['nullable', 'boolean'],
            'api_key' => ['required_if:enabled,1', 'nullable', 'string', 'max:500'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'environment' => ['required', 'string', 'in:sandbox,production'],
            'webhook_secret' => ['nullable', 'string', 'max:500'],
            'default_warehouse' => ['nullable', 'string', 'max:120'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'auto_create_bosta_waybill' => ['nullable', 'boolean'],
            'enabled_sellers' => ['nullable', 'string', 'max:2000'],
        ];
    }
}

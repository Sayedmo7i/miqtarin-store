<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BostaSettingsRequest extends FormRequest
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
            'account_id' => ['nullable', 'string', 'max:255'],
            'environment' => ['required', 'string', 'in:staging,production'],
            'webhook_secret' => ['nullable', 'string', 'max:500'],
            'default_pickup_city' => ['nullable', 'string', 'max:120'],
            'country_id' => ['nullable', 'string', 'max:120'],
        ];
    }
}

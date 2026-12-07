<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRegionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('country_code')) {
            $this->merge([
                'country_code' => strtoupper(trim((string) $this->input('country_code'))),
            ]);
        }

        if ($this->has('currency_code')) {
            $this->merge([
                'currency_code' => strtoupper(trim((string) $this->input('currency_code'))),
            ]);
        }

        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'is_digital_only' => $this->boolean('is_digital_only'),
        ]);
    }

    public function rules(): array
    {
        $region = $this->route('region');
        $regionId = is_object($region) ? $region->id : $region;

        return [
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['required', 'string', 'max:120'],
            'country_code' => [
                'required',
                'string',
                'max:16',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('store_regions', 'country_code')->ignore($regionId),
            ],
            'flag_emoji' => ['required', 'string', 'max:16'],
            'currency_code' => ['required', 'string', 'max:10', 'regex:/^[A-Z]{2,10}$/'],
            'currency_symbol_ar' => ['required', 'string', 'max:20'],
            'currency_symbol_en' => ['required', 'string', 'max:20'],
            'exchange_rate' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'default_language' => ['required', 'string', Rule::in(['ar', 'en'])],
            'is_active' => ['boolean'],
            'is_digital_only' => ['boolean'],
            'description_ar' => ['nullable', 'string', 'max:255'],
            'description_en' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ];
    }
}

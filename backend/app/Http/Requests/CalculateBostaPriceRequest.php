<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CalculateBostaPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dropoff_city' => ['required', 'string', 'max:120'],
            'pickup_city' => ['nullable', 'string', 'max:120'],
            'cod_amount' => ['nullable', 'numeric', 'min:0'],
            'weight' => ['nullable', 'numeric', 'min:0.1', 'max:500'],
            'size' => ['nullable', 'string', 'in:Normal,Small,Medium,Large,SMALL,MEDIUM,LARGE'],
        ];
    }
}

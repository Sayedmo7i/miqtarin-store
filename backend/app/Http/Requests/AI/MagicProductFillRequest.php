<?php

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class MagicProductFillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'raw_text' => ['required', 'string', 'min:5', 'max:6000'],
        ];
    }
}

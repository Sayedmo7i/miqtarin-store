<?php

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class ChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:1', 'max:2000'],
            'session_id' => ['nullable', 'string', 'max:120'],
            'store_id' => ['nullable', 'integer', 'min:1'],
            'dialect' => ['nullable', 'string', 'in:msa,egyptian,gulf'],
        ];
    }
}

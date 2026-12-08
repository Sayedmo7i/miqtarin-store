<?php

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAssistantConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'provider' => ['required', 'string', 'in:gemini,openrouter,openai,anthropic'],
            'model' => ['required', 'string', 'max:120'],
            'api_key_reference' => ['nullable', 'string', 'max:150'],
            'api_key' => ['nullable', 'string', 'max:300'],
            'clear_encrypted_key' => ['nullable', 'boolean'],
            'max_tokens' => ['required', 'integer', 'min:100', 'max:4096'],
            'temperature' => ['required', 'numeric', 'min:0', 'max:2'],
            'assistant_name' => ['required', 'string', 'max:120'],
            'assistant_name_en' => ['nullable', 'string', 'max:120'],
            'welcome_message' => ['nullable', 'string', 'max:1000'],
            'welcome_message_en' => ['nullable', 'string', 'max:1000'],
            'system_prompt' => ['nullable', 'string', 'max:4000'],
            'dialect' => ['required', 'string', 'in:msa,egyptian,gulf'],
            'rules' => ['nullable', 'string', 'max:4000'],
            'promotions_text' => ['nullable', 'string', 'max:2000'],
            'rate_limit_per_minute' => ['required', 'integer', 'min:1', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}

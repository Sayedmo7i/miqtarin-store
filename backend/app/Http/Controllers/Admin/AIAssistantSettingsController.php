<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AI\UpdateAssistantConfigRequest;
use App\Models\AIAssistantConfig;
use App\Services\AI\ShoppingAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AIAssistantSettingsController extends Controller
{
    public function __construct(
        private readonly ShoppingAssistantService $assistantService
    ) {
    }

    public function index(): View
    {
        $config = AIAssistantConfig::currentConfig();

        return view('admin.pages.ai.assistant-settings', [
            'config' => $config,
            'hasApiKey' => $config->hasConfiguredApiKey(),
            'providers' => [
                'gemini' => 'Google Gemini',
                'openrouter' => 'OpenRouter',
                'openai' => 'OpenAI',
                'anthropic' => 'Anthropic Claude',
            ],
            'dialects' => [
                'msa' => labels('admin_labels.dialect_msa', 'العربية الفصحى (MSA)'),
                'egyptian' => labels('admin_labels.dialect_egyptian', 'المصرية (Egyptian)'),
                'gulf' => labels('admin_labels.dialect_gulf', 'الخليجية (Gulf)'),
            ],
        ]);
    }

    public function update(UpdateAssistantConfigRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $existing = Schema::hasTable('ai_assistant_configs')
            ? AIAssistantConfig::query()->latest('id')->first()
            : null;

        $payload = [
            'provider' => $validated['provider'],
            'model' => trim($validated['model']),
            'api_key_reference' => isset($validated['api_key_reference']) ? trim((string) $validated['api_key_reference']) : null,
            'max_tokens' => (int) $validated['max_tokens'],
            'temperature' => (float) $validated['temperature'],
            'assistant_name' => trim($validated['assistant_name']),
            'assistant_name_en' => isset($validated['assistant_name_en']) ? trim((string) $validated['assistant_name_en']) : null,
            'welcome_message' => $validated['welcome_message'] ?? null,
            'welcome_message_en' => $validated['welcome_message_en'] ?? null,
            'system_prompt' => $validated['system_prompt'] ?? null,
            'dialect' => $validated['dialect'],
            'rules' => $validated['rules'] ?? null,
            'promotions_text' => $validated['promotions_text'] ?? null,
            'rate_limit_per_minute' => (int) $validated['rate_limit_per_minute'],
            'is_active' => $request->boolean('is_active'),
            'updated_by' => Auth::id(),
        ];

        $newApiKey = trim((string) ($validated['api_key'] ?? ''));
        if ($newApiKey !== '') {
            $payload['api_key_encrypted'] = Crypt::encryptString($newApiKey);
        } elseif ($request->boolean('clear_encrypted_key')) {
            $payload['api_key_encrypted'] = null;
        }

        if ($existing) {
            $existing->update($payload);
            $saved = $existing->fresh();
        } else {
            $saved = AIAssistantConfig::create($payload);
        }

        $message = labels('admin_labels.ai_assistant_settings_updated', 'تم حفظ إعدادات المساعد الذكي وتفعيلها فوراً.');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'error' => false,
                'message' => $message,
                'data' => $saved,
            ], 200);
        }

        return redirect()
            ->route('admin.ai.assistant_settings')
            ->with('success', $message);
    }

    public function simulate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:2000'],
            'dialect' => ['nullable', 'string', 'in:msa,egyptian,gulf'],
            'provider' => ['nullable', 'string', 'in:gemini,openrouter,openai,anthropic'],
            'model' => ['nullable', 'string', 'max:120'],
            'assistant_name' => ['nullable', 'string', 'max:120'],
            'system_prompt' => ['nullable', 'string', 'max:4000'],
            'rules' => ['nullable', 'string', 'max:4000'],
            'promotions_text' => ['nullable', 'string', 'max:2000'],
            'max_tokens' => ['nullable', 'integer', 'min:100', 'max:4096'],
            'temperature' => ['nullable', 'numeric', 'min:0', 'max:2'],
        ]);

        $base = AIAssistantConfig::currentConfig();
        $draft = $base->replicate();
        $draft->provider = $validated['provider'] ?? $base->provider;
        $draft->model = $validated['model'] ?? $base->model;
        $draft->assistant_name = $validated['assistant_name'] ?? $base->assistant_name;
        $draft->system_prompt = $validated['system_prompt'] ?? $base->system_prompt;
        $draft->rules = $validated['rules'] ?? $base->rules;
        $draft->promotions_text = $validated['promotions_text'] ?? $base->promotions_text;
        $draft->dialect = $validated['dialect'] ?? $base->dialect;
        $draft->max_tokens = (int) ($validated['max_tokens'] ?? $base->max_tokens);
        $draft->temperature = (float) ($validated['temperature'] ?? $base->temperature);
        $draft->is_active = true;

        $result = $this->assistantService->chat(
            message: $validated['message'],
            sessionKey: 'admin-simulator:' . (Auth::id() ?? 0),
            userId: Auth::id(),
            storeId: session('store_id') ? (int) session('store_id') : null,
            dialect: $draft->dialect,
            configOverride: $draft,
            persist: false
        );

        return response()->json([
            'error' => false,
            'data' => $result,
        ], 200);
    }
}

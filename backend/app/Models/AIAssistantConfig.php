<?php

namespace App\Models;

use App\Services\SettingService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AIAssistantConfig extends Model
{
    use HasFactory;

    protected $table = 'ai_assistant_configs';

    protected $fillable = [
        'provider',
        'model',
        'api_key_reference',
        'api_key_encrypted',
        'max_tokens',
        'temperature',
        'assistant_name',
        'assistant_name_en',
        'welcome_message',
        'welcome_message_en',
        'system_prompt',
        'dialect',
        'rules',
        'promotions_text',
        'rate_limit_per_minute',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'max_tokens' => 'integer',
        'temperature' => 'float',
        'rate_limit_per_minute' => 'integer',
        'is_active' => 'boolean',
        'updated_by' => 'integer',
    ];

    protected $hidden = [
        'api_key_encrypted',
    ];

    public static function defaults(): array
    {
        return [
            'provider' => 'gemini',
            'model' => 'gemini-2.0-flash',
            'api_key_reference' => 'setting:gemini_api_key',
            'max_tokens' => 800,
            'temperature' => 0.40,
            'assistant_name' => 'مساعد مقترن الذكي',
            'assistant_name_en' => 'MUQTARIN AI Assistant',
            'welcome_message' => 'أهلاً بك في متجر مقترن! كيف أساعدك اليوم في العثور على المنتج المناسب أو الإجابة عن الشحن والإرجاع؟',
            'welcome_message_en' => 'Welcome to MUQTARIN Store! How can I help you find the right product or answer shipping and return questions today?',
            'system_prompt' => '',
            'dialect' => 'msa',
            'rules' => 'أجب باللغة العربية فقط وبأسلوب واضح ومختصر. اعرض المنتجات المتاحة بالمتجر بدقة ولا تخترع أسعاراً أو سياسات غير موجودة.',
            'promotions_text' => '',
            'rate_limit_per_minute' => 10,
            'is_active' => true,
        ];
    }

    public static function currentConfig(): self
    {
        $defaults = self::defaults();

        try {
            if (Schema::hasTable('ai_assistant_configs')) {
                $existing = self::query()->latest('id')->first();
                if ($existing) {
                    return $existing;
                }
            }
        } catch (Throwable) {
            // Fall back to in-memory defaults when database is unavailable.
        }

        return new self($defaults);
    }

    public function hasConfiguredApiKey(): bool
    {
        return trim((string) $this->resolveApiKey()) !== '';
    }

    public function resolveApiKey(): string
    {
        $ref = trim((string) ($this->api_key_reference ?? ''));

        if ($ref !== '') {
            if (str_starts_with($ref, 'env:')) {
                $envKey = trim(substr($ref, 4));
                if ($envKey !== '') {
                    $envVal = (string) (config('ai.keys.' . $envKey) ?: env($envKey, ''));
                    if (trim($envVal) !== '') {
                        return trim($envVal);
                    }
                }
            } elseif (str_starts_with($ref, 'setting:')) {
                $var = trim(substr($ref, 8));
                $fromSetting = $this->readKeyFromSetting($var);
                if ($fromSetting !== '') {
                    return $fromSetting;
                }
            }
        }

        if (!empty($this->api_key_encrypted)) {
            try {
                $decrypted = Crypt::decryptString($this->api_key_encrypted);
                if (trim($decrypted) !== '') {
                    return trim($decrypted);
                }
            } catch (Throwable) {
                // Ignore invalid encrypted payload.
            }
        }

        $provider = strtolower((string) ($this->provider ?: config('ai.default_provider', 'gemini')));

        return match ($provider) {
            'openai' => trim((string) (config('ai.keys.OPENAI_API_KEY') ?: env('OPENAI_API_KEY', ''))),
            'anthropic' => trim((string) (config('ai.keys.ANTHROPIC_API_KEY') ?: env('ANTHROPIC_API_KEY', ''))),
            'openrouter' => $this->readKeyFromSetting('openrouter_api_key') ?: trim((string) (config('ai.keys.OPENROUTER_API_KEY') ?: env('OPENROUTER_API_KEY', ''))),
            default => $this->readKeyFromSetting('gemini_api_key') ?: trim((string) (config('ai.keys.GEMINI_API_KEY') ?: env('GEMINI_API_KEY', ''))),
        };
    }

    private function readKeyFromSetting(string $variable): string
    {
        if ($variable === '') {
            return '';
        }

        try {
            if (!Schema::hasTable('settings')) {
                return '';
            }
            $raw = app(SettingService::class)->getSettings($variable, true);
            if (!$raw) {
                return '';
            }
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return trim((string) ($decoded[$variable] ?? reset($decoded) ?? ''));
            }
        } catch (Throwable) {
            return '';
        }

        return '';
    }
}

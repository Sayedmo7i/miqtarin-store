<?php

namespace App\Services\AI;

use App\Models\AIAssistantConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AIProviderClient
{
    public function chatCompletion(
        AIAssistantConfig $config,
        string $systemPrompt,
        array $messages,
        ?float $temperatureOverride = null,
        ?int $maxTokensOverride = null
    ): array {
        $provider = strtolower((string) ($config->provider ?: config('ai.default_provider', 'gemini')));
        $model = trim((string) ($config->model ?: config('ai.default_model', 'gemini-2.0-flash')));
        $apiKey = $config->resolveApiKey();

        if ($apiKey === '') {
            return [
                'success' => false,
                'content' => null,
                'error' => 'missing_api_key',
                'provider' => $provider,
                'model' => $model,
            ];
        }

        $temperature = $temperatureOverride ?? (float) ($config->temperature ?? 0.4);
        $maxTokens = $maxTokensOverride ?? max(100, (int) ($config->max_tokens ?? 800));
        $timeout = (int) config('ai.timeout_seconds', 25);

        try {
            return match ($provider) {
                'openai' => $this->callOpenAi($apiKey, $model ?: 'gpt-4o-mini', $systemPrompt, $messages, $temperature, $maxTokens, $timeout),
                'anthropic' => $this->callAnthropic($apiKey, $model ?: 'claude-3-5-haiku-latest', $systemPrompt, $messages, $temperature, $maxTokens, $timeout),
                'openrouter' => $this->callOpenRouter($apiKey, $model ?: 'google/gemini-2.0-flash-001', $systemPrompt, $messages, $temperature, $maxTokens, $timeout),
                default => $this->callGemini($apiKey, $model ?: 'gemini-2.0-flash', $systemPrompt, $messages, $temperature, $maxTokens, $timeout),
            };
        } catch (Throwable $e) {
            Log::warning('AI provider request failed gracefully', [
                'provider' => $provider,
                'model' => $model,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'content' => null,
                'error' => $e->getMessage(),
                'provider' => $provider,
                'model' => $model,
            ];
        }
    }

    private function callOpenAi(
        string $apiKey,
        string $model,
        string $systemPrompt,
        array $messages,
        float $temperature,
        int $maxTokens,
        int $timeout
    ): array {
        $payloadMessages = array_merge(
            [['role' => 'system', 'content' => $systemPrompt]],
            $this->normalizeOpenAiMessages($messages)
        );

        $response = Http::timeout($timeout)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ])
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => $model,
                'messages' => $payloadMessages,
                'temperature' => $temperature,
                'max_tokens' => $maxTokens,
            ]);

        if (!$response->successful()) {
            return [
                'success' => false,
                'content' => null,
                'error' => 'openai_http_' . $response->status(),
                'provider' => 'openai',
                'model' => $model,
            ];
        }

        $text = data_get($response->json(), 'choices.0.message.content');

        return [
            'success' => is_string($text) && trim($text) !== '',
            'content' => is_string($text) ? trim($text) : null,
            'error' => is_string($text) && trim($text) !== '' ? null : 'empty_response',
            'provider' => 'openai',
            'model' => $model,
        ];
    }

    private function callOpenRouter(
        string $apiKey,
        string $model,
        string $systemPrompt,
        array $messages,
        float $temperature,
        int $maxTokens,
        int $timeout
    ): array {
        $payloadMessages = array_merge(
            [['role' => 'system', 'content' => $systemPrompt]],
            $this->normalizeOpenAiMessages($messages)
        );

        $response = Http::timeout($timeout)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
                'HTTP-Referer' => config('app.url', 'https://muqtarin.store'),
                'X-Title' => 'MUQTARIN Store',
            ])
            ->post('https://openrouter.ai/api/v1/chat/completions', [
                'model' => $model,
                'messages' => $payloadMessages,
                'temperature' => $temperature,
                'max_tokens' => $maxTokens,
            ]);

        if (!$response->successful()) {
            return [
                'success' => false,
                'content' => null,
                'error' => 'openrouter_http_' . $response->status(),
                'provider' => 'openrouter',
                'model' => $model,
            ];
        }

        $text = data_get($response->json(), 'choices.0.message.content');

        return [
            'success' => is_string($text) && trim($text) !== '',
            'content' => is_string($text) ? trim($text) : null,
            'error' => is_string($text) && trim($text) !== '' ? null : 'empty_response',
            'provider' => 'openrouter',
            'model' => $model,
        ];
    }

    private function callAnthropic(
        string $apiKey,
        string $model,
        string $systemPrompt,
        array $messages,
        float $temperature,
        int $maxTokens,
        int $timeout
    ): array {
        $anthropicMessages = [];
        foreach ($messages as $msg) {
            $role = ($msg['role'] ?? 'user') === 'assistant' ? 'assistant' : 'user';
            $content = trim((string) ($msg['content'] ?? ''));
            if ($content !== '') {
                $anthropicMessages[] = ['role' => $role, 'content' => $content];
            }
        }

        if ($anthropicMessages === []) {
            $anthropicMessages[] = ['role' => 'user', 'content' => 'مرحباً'];
        }

        $response = Http::timeout($timeout)
            ->withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
                'Content-Type' => 'application/json',
            ])
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => $model,
                'system' => $systemPrompt,
                'messages' => $anthropicMessages,
                'max_tokens' => $maxTokens,
                'temperature' => $temperature,
            ]);

        if (!$response->successful()) {
            return [
                'success' => false,
                'content' => null,
                'error' => 'anthropic_http_' . $response->status(),
                'provider' => 'anthropic',
                'model' => $model,
            ];
        }

        $text = data_get($response->json(), 'content.0.text');

        return [
            'success' => is_string($text) && trim($text) !== '',
            'content' => is_string($text) ? trim($text) : null,
            'error' => is_string($text) && trim($text) !== '' ? null : 'empty_response',
            'provider' => 'anthropic',
            'model' => $model,
        ];
    }

    private function callGemini(
        string $apiKey,
        string $model,
        string $systemPrompt,
        array $messages,
        float $temperature,
        int $maxTokens,
        int $timeout
    ): array {
        $contents = [];
        foreach ($messages as $msg) {
            $role = ($msg['role'] ?? 'user') === 'assistant' ? 'model' : 'user';
            $content = trim((string) ($msg['content'] ?? ''));
            if ($content !== '') {
                $contents[] = [
                    'role' => $role,
                    'parts' => [['text' => $content]],
                ];
            }
        }

        if ($contents === []) {
            $contents[] = [
                'role' => 'user',
                'parts' => [['text' => 'مرحباً']],
            ];
        }

        $endpoint = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            rawurlencode($model),
            rawurlencode($apiKey)
        );

        $response = Http::timeout($timeout)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->post($endpoint, [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => $temperature,
                    'maxOutputTokens' => $maxTokens,
                ],
            ]);

        if (!$response->successful()) {
            return [
                'success' => false,
                'content' => null,
                'error' => 'gemini_http_' . $response->status(),
                'provider' => 'gemini',
                'model' => $model,
            ];
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');

        return [
            'success' => is_string($text) && trim($text) !== '',
            'content' => is_string($text) ? trim($text) : null,
            'error' => is_string($text) && trim($text) !== '' ? null : 'empty_response',
            'provider' => 'gemini',
            'model' => $model,
        ];
    }

    private function normalizeOpenAiMessages(array $messages): array
    {
        $out = [];
        foreach ($messages as $msg) {
            $role = in_array($msg['role'] ?? 'user', ['user', 'assistant', 'system'], true)
                ? $msg['role']
                : 'user';
            $content = trim((string) ($msg['content'] ?? ''));
            if ($content !== '') {
                $out[] = ['role' => $role, 'content' => $content];
            }
        }
        return $out;
    }
}

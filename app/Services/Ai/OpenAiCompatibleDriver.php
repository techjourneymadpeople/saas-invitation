<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderDriverInterface;
use App\Exceptions\AiProviderException;
use App\Models\AiProvider;
use Illuminate\Support\Facades\Http;

class OpenAiCompatibleDriver implements AiProviderDriverInterface
{
    public function generateJson(
        AiProvider $provider,
        string $systemPrompt,
        string $userPrompt,
        array $history = [],
    ): array {
        $baseUrl = rtrim($provider->base_url ?: (string) config('ai.drivers.openai_compatible.base_url'), '/');
        $model = $provider->model ?: (string) config('ai.drivers.openai_compatible.model');
        $timeout = max(5, (int) ($provider->timeout_seconds ?: config('ai.timeout_seconds', 45)));

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        foreach ($history as $turn) {
            $role = ($turn['role'] ?? 'user') === 'assistant' ? 'assistant' : 'user';
            $text = trim((string) ($turn['content'] ?? ''));
            if ($text !== '') {
                $messages[] = ['role' => $role, 'content' => $text];
            }
        }

        $messages[] = ['role' => 'user', 'content' => $userPrompt];

        $settings = is_array($provider->settings) ? $provider->settings : [];
        $payload = [
            'model' => $model,
            'messages' => $messages,
            'response_format' => ['type' => 'json_object'],
            'temperature' => (float) ($settings['temperature'] ?? 0.7),
        ];

        if (! empty($settings['max_output_tokens'])) {
            $payload['max_tokens'] = (int) $settings['max_output_tokens'];
        }

        $response = Http::timeout($timeout)
            ->acceptJson()
            ->withToken((string) $provider->api_key)
            ->post("{$baseUrl}/chat/completions", $payload);

        if (! $response->successful()) {
            $message = data_get($response->json(), 'error.message')
                ?: "HTTP {$response->status()} dari OpenAI-compatible API.";
            throw new AiProviderException("OpenAI API error: {$message}");
        }

        $text = (string) data_get($response->json(), 'choices.0.message.content', '');
        if (trim($text) === '') {
            throw new AiProviderException('Provider AI mengembalikan respons kosong.');
        }

        return AiJsonDecoder::decode($text);
    }

    public function testConnection(AiProvider $provider): string
    {
        $result = $this->generateJson(
            $provider,
            'Respond strictly with a JSON object containing {"status":"ok","message":"connected"}.',
            'Ping connection test.'
        );

        return (string) ($result['message'] ?? $result['status'] ?? 'connected');
    }
}

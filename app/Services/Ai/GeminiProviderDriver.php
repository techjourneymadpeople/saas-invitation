<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderDriverInterface;
use App\Exceptions\AiProviderException;
use App\Models\AiProvider;
use Illuminate\Support\Facades\Http;

class GeminiProviderDriver implements AiProviderDriverInterface
{
    public function generateJson(
        AiProvider $provider,
        string $systemPrompt,
        string $userPrompt,
        array $history = [],
    ): array {
        $baseUrl = rtrim($provider->base_url ?: (string) config('ai.drivers.gemini.base_url'), '/');
        $model = $provider->model ?: (string) config('ai.drivers.gemini.model');
        $timeout = max(5, (int) ($provider->timeout_seconds ?: config('ai.timeout_seconds', 45)));

        $contents = [];
        foreach ($history as $turn) {
            $role = ($turn['role'] ?? 'user') === 'assistant' ? 'model' : 'user';
            $text = trim((string) ($turn['content'] ?? ''));
            if ($text !== '') {
                $contents[] = [
                    'role' => $role,
                    'parts' => [['text' => $text]],
                ];
            }
        }

        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $userPrompt]],
        ];

        $settings = is_array($provider->settings) ? $provider->settings : [];
        $generationConfig = [
            'responseMimeType' => 'application/json',
            'temperature' => (float) ($settings['temperature'] ?? 0.7),
        ];

        if (! empty($settings['max_output_tokens'])) {
            $generationConfig['maxOutputTokens'] = (int) $settings['max_output_tokens'];
        }

        $response = Http::timeout($timeout)
            ->acceptJson()
            ->withHeaders([
                'x-goog-api-key' => (string) $provider->api_key,
            ])
            ->post("{$baseUrl}/models/{$model}:generateContent", [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => $contents,
                'generationConfig' => $generationConfig,
            ]);

        if (! $response->successful()) {
            $message = data_get($response->json(), 'error.message')
                ?: "HTTP {$response->status()} dari Gemini API.";
            throw new AiProviderException("Gemini error: {$message}");
        }

        $text = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        if (trim($text) === '') {
            throw new AiProviderException('Gemini mengembalikan respons kosong.');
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

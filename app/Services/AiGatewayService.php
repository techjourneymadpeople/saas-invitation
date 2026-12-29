<?php

namespace App\Services;

use App\Contracts\AiProviderDriverInterface;
use App\Exceptions\AiProviderException;
use App\Models\AiProvider;
use App\Services\Ai\GeminiProviderDriver;
use App\Services\Ai\OpenAiCompatibleDriver;

class AiGatewayService
{
    public function __construct(
        protected GeminiProviderDriver $geminiDriver,
        protected OpenAiCompatibleDriver $openAiDriver,
    ) {}

    public function resolveProvider(?int $providerId = null): AiProvider
    {
        if ($providerId !== null) {
            $provider = AiProvider::query()
                ->where('is_active', true)
                ->find($providerId);

            if (! $provider) {
                throw new AiProviderException('Provider AI yang dipilih tidak ditemukan atau sedang nonaktif.');
            }

            return $provider;
        }

        $default = AiProvider::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        if ($default) {
            return $default;
        }

        return $this->fallbackEnvProvider();
    }

    public function driverFor(AiProvider $provider): AiProviderDriverInterface
    {
        return match ($provider->driver) {
            AiProvider::DRIVER_GEMINI => $this->geminiDriver,
            AiProvider::DRIVER_OPENAI_COMPATIBLE => $this->openAiDriver,
            default => throw new AiProviderException("Driver AI '{$provider->driver}' tidak didukung."),
        };
    }

    /**
     * @param  list<array{role: string, content: string}>  $history
     * @return array{data: array<string, mixed>, provider: AiProvider}
     */
    public function generateJson(
        string $systemPrompt,
        string $userPrompt,
        array $history = [],
        ?int $providerId = null,
    ): array {
        $provider = $this->resolveProvider($providerId);
        $driver = $this->driverFor($provider);

        $data = $driver->generateJson($provider, $systemPrompt, $userPrompt, $history);

        return [
            'data' => $data,
            'provider' => $provider,
        ];
    }

    public function testConnection(AiProvider $provider): string
    {
        $driver = $this->driverFor($provider);

        try {
            $message = $driver->testConnection($provider);
            if ($provider->exists) {
                $provider->forceFill([
                    'last_tested_at' => now(),
                    'last_test_status' => 'success',
                ])->save();
            }

            return $message;
        } catch (\Throwable $e) {
            if ($provider->exists) {
                $provider->forceFill([
                    'last_tested_at' => now(),
                    'last_test_status' => 'failed',
                ])->save();
            }

            throw $e;
        }
    }

    protected function fallbackEnvProvider(): AiProvider
    {
        $driver = (string) config('ai.default_driver', AiProvider::DRIVER_GEMINI);
        $cfg = config("ai.drivers.{$driver}", []);
        $apiKey = trim((string) ($cfg['api_key'] ?? ''));

        if ($apiKey === '') {
            throw new AiProviderException(
                'Belum ada Provider AI aktif. Tambahkan provider di menu AI Providers atau atur API key di .env.'
            );
        }

        $provider = new AiProvider([
            'name' => (string) ($cfg['name'] ?? 'Env AI Provider'),
            'driver' => $driver,
            'model' => (string) ($cfg['model'] ?? ''),
            'base_url' => $cfg['base_url'] ?? null,
            'api_key' => $apiKey,
            'is_default' => true,
            'is_active' => true,
            'timeout_seconds' => (int) config('ai.timeout_seconds', 45),
        ]);

        return $provider;
    }
}

<?php

namespace App\Contracts;

use App\Models\AiProvider;

interface AiProviderDriverInterface
{
    /**
     * @param  list<array{role: string, content: string}>  $history
     * @return array<string, mixed>
     */
    public function generateJson(
        AiProvider $provider,
        string $systemPrompt,
        string $userPrompt,
        array $history = [],
    ): array;

    public function testConnection(AiProvider $provider): string;
}

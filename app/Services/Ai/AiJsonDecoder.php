<?php

namespace App\Services\Ai;

use App\Exceptions\AiProviderException;

class AiJsonDecoder
{
    /**
     * Ekstrak dan decode JSON object dari respons teks LLM (termasuk jika dibungkus markdown fence).
     *
     * @return array<string, mixed>
     */
    public static function decode(string $rawText): array
    {
        $trimmed = trim($rawText);

        if (preg_match('/^```(?:json)?\s*\R(.*?)\R```$/is', $trimmed, $matches)) {
            $trimmed = trim($matches[1]);
        }

        $decoded = json_decode($trimmed, true);

        if (! is_array($decoded)) {
            $start = strpos($trimmed, '{');
            $end = strrpos($trimmed, '}');

            if ($start !== false && $end !== false && $end > $start) {
                $slice = substr($trimmed, $start, $end - $start + 1);
                $decoded = json_decode($slice, true);
            }
        }

        if (! is_array($decoded)) {
            throw new AiProviderException('Respons AI tidak berupa JSON yang valid.');
        }

        return $decoded;
    }
}

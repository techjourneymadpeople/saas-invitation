<?php

namespace App\Services;

class TokenService
{
    /**
     * Ganti placeholder {{key.path}} pada HTML dengan nilai yang sudah di-escape.
     *
     * @param  array<string, mixed>  $data
     */
    public function replaceTokens(string $html, array $data): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_.\-]+)\s*\}\}/',
            function (array $matches) use ($data): string {
                $key = $matches[1];
                $value = data_get($data, $key);

                if (is_array($value) || is_object($value)) {
                    return '';
                }

                $stringValue = (string) ($value ?? '');

                if ($stringValue === InvitationRenderer::GUEST_NAME_PLACEHOLDER) {
                    return InvitationRenderer::GUEST_NAME_PLACEHOLDER;
                }

                return e($stringValue);
            },
            $html
        );
    }

    /**
     * Ekstrak daftar key token unik dari HTML.
     *
     * @return list<string>
     */
    public function extractTokens(string $html): array
    {
        preg_match_all('/\{\{\s*([a-zA-Z0-9_.\-]+)\s*\}\}/', $html, $matches);

        return array_values(array_unique($matches[1] ?? []));
    }
}

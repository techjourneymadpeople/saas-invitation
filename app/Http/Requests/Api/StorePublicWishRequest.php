<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePublicWishRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'website' => ['prohibited'], // Honeypot anti-bot sederhana
            'guest_code' => ['nullable', 'string', 'max:32'],
            'author_name' => ['required', 'string', 'max:120'],
            'message' => [
                'required',
                'string',
                'min:3',
                'max:500',
                // Proteksi spam sederhana: tolak tautan URL pada ucapan publik
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && preg_match('/https?:\/\/|www\./i', $value)) {
                        $fail('Ucapan tidak diperbolehkan mengandung tautan URL.');
                    }
                },
            ],
        ];
    }
}

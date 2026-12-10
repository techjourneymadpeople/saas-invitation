<?php

namespace App\Http\Requests\Api;

use App\Enums\RsvpStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePublicRsvpRequest extends FormRequest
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
            'guest_name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::enum(RsvpStatus::class)],
            'pax' => ['required_unless:status,declined', 'integer', 'min:1', 'max:20'],
            'session_ids' => ['nullable', 'array', 'max:20'],
            'session_ids.*' => ['integer'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}

<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReviseTemplateWithAiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->hasRole('super-admin') || $this->user()?->can('template-update'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'instruction' => ['required', 'string', 'min:3', 'max:2000'],
            'ai_provider_id' => ['nullable', 'integer', 'exists:ai_providers,id'],
        ];
    }
}

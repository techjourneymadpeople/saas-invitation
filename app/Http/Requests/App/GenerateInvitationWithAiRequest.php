<?php

namespace App\Http\Requests\App;

use Illuminate\Foundation\Http\FormRequest;

class GenerateInvitationWithAiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'font' => ['nullable', 'string', 'max:150'],
            'color_palette' => ['nullable', 'string', 'max:250'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

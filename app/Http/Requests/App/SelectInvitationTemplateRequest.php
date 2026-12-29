<?php

namespace App\Http\Requests\App;

use Illuminate\Foundation\Http\FormRequest;

class SelectInvitationTemplateRequest extends FormRequest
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
            'template_id' => ['required', 'integer', 'exists:templates,id'],
        ];
    }
}

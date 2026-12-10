<?php

namespace App\Http\Requests\Admin;

use App\Models\Template;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveTemplateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Template|null $template */
        $template = $this->route('template');

        return $template ? ($this->user()?->can('builder', $template) ?? false) : false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'html' => ['nullable', 'string'],
            'css' => ['nullable', 'string'],
            'fields' => ['nullable', 'array'],
        ];
    }
}

<?php

namespace App\Http\Requests\Admin;

use App\Models\TemplateCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTemplateRequest extends FormRequest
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
        $eventSlugs = array_keys(TemplateCategory::optionsForGroup(TemplateCategory::GROUP_EVENT));
        $styleSlugs = array_keys(TemplateCategory::optionsForGroup(TemplateCategory::GROUP_STYLE));

        return [
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', Rule::in($eventSlugs)],
            'design_style' => ['nullable', 'string', Rule::in($styleSlugs)],
            'thumbnail_url' => ['nullable', 'url', 'max:500'],
            'is_premium' => ['nullable', 'boolean'],
            'html' => ['nullable', 'string'],
            'css' => ['nullable', 'string'],
        ];
    }
}

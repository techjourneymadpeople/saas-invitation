<?php

namespace App\Http\Requests\Admin;

use App\Enums\TemplateStatus;
use App\Models\Template;
use App\Models\TemplateCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Template|null $template */
        $template = $this->route('template');

        return $template ? ($this->user()?->can('update', $template) ?? false) : false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Template|null $template */
        $template = $this->route('template');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'alpha_dash',
                'max:255',
                Rule::unique('templates', 'slug')->ignore($template?->id),
            ],
            'category' => ['nullable', 'string', 'max:50', Rule::exists('template_categories', 'slug')->where('group', TemplateCategory::GROUP_EVENT)],
            'design_style' => ['nullable', 'string', 'max:50', Rule::exists('template_categories', 'slug')->where('group', TemplateCategory::GROUP_STYLE)],
            'thumbnail_url' => ['nullable', 'string', 'max:500'],
            'is_premium' => ['sometimes', 'boolean'],
            'status' => ['required', Rule::enum(TemplateStatus::class)],
        ];
    }
}

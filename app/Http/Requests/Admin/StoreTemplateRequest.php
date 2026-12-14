<?php

namespace App\Http\Requests\Admin;

use App\Models\TemplateCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('template-create') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'alpha_dash', 'max:255', Rule::unique('templates', 'slug')],
            'category' => ['nullable', 'string', 'max:50', Rule::exists('template_categories', 'slug')->where('group', TemplateCategory::GROUP_EVENT)],
            'design_style' => ['nullable', 'string', 'max:50', Rule::exists('template_categories', 'slug')->where('group', TemplateCategory::GROUP_STYLE)],
            'thumbnail_url' => ['nullable', 'string', 'max:500'],
            'is_premium' => ['sometimes', 'boolean'],
        ];
    }
}

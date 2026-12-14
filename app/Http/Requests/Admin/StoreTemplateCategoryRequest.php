<?php

namespace App\Http\Requests\Admin;

use App\Models\TemplateCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTemplateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('template-create') || $this->user()?->can('template-update');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $group = (string) $this->input('group');

        return [
            'group' => ['required', Rule::in([TemplateCategory::GROUP_EVENT, TemplateCategory::GROUP_STYLE])],
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'nullable',
                'string',
                'alpha_dash',
                'max:60',
                Rule::unique('template_categories', 'slug')->where('group', $group),
            ],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

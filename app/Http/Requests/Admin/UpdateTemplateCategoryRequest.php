<?php

namespace App\Http\Requests\Admin;

use App\Models\TemplateCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTemplateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('template-update') || $this->user()?->can('template-create');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var TemplateCategory|null $category */
        $category = $this->route('templateCategory');
        $group = $category?->group ?? TemplateCategory::GROUP_EVENT;

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'required',
                'string',
                'alpha_dash',
                'max:60',
                Rule::unique('template_categories', 'slug')
                    ->where('group', $group)
                    ->ignore($category?->id),
            ],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

<?php

namespace App\Http\Requests\Admin;

use App\Models\TemplateCategory;
use App\Services\AiTemplateService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->hasRole('super-admin') || $this->user()?->can('template-create'));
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
            'slug' => ['nullable', 'string', 'max:120', 'alpha_dash', 'unique:templates,slug'],
            'category' => ['required', 'string', Rule::in($eventSlugs)],
            'design_style' => ['nullable', 'string', Rule::in($styleSlugs)],
            'thumbnail_url' => ['nullable', 'url', 'max:500'],
            'is_premium' => ['nullable', 'boolean'],
            'generate_with_ai' => ['nullable', 'boolean'],
            'ai_provider_id' => ['nullable', 'integer', 'exists:ai_providers,id'],
            'palette' => ['nullable', 'string', 'max:500'],
            'font_pairing' => ['nullable', 'string', 'max:300'],
            'prompt' => ['nullable', 'string', 'max:3000'],
            'supports' => ['nullable', 'array'],
            'supports.*' => ['string', Rule::in(array_keys(AiTemplateService::AVAILABLE_BLOCKS))],
        ];
    }
}

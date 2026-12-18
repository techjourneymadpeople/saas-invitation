<?php

namespace App\Http\Requests\App;

use App\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInvitationContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Event|null $event */
        $event = $this->route('event');

        return $event ? ($this->user()?->can('update', $event) ?? false) : false;
    }

    /**
     * Bangun aturan validasi dinamis sesuai tipe field dari template_version terpilih.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Event|null $event */
        $event = $this->route('event');
        $fields = $event?->primaryInvitation?->templateVersion?->fields ?? [];

        $rules = [
            'fields' => ['nullable', 'array'],
            'music_track_id' => [
                'nullable',
                'integer',
                Rule::exists('music_tracks', 'id')->where(function ($query) use ($event): void {
                    $query->where('is_active', true)
                        ->where(function ($q) use ($event): void {
                            $q->whereNull('tenant_id')->orWhere('tenant_id', $event?->tenant_id);
                        });
                }),
            ],
            'music_autoplay' => ['sometimes', 'boolean'],
            'music_loop' => ['sometimes', 'boolean'],
            'gallery_layout' => ['nullable', Rule::in(['masonry', 'carousel', 'polaroid'])],
            'gallery_images' => ['nullable', 'array', 'max:30'],
            'gallery_images.*.url' => ['nullable', 'string', 'max:500'],
            'gallery_images.*.caption' => ['nullable', 'string', 'max:120'],
        ];

        foreach ($fields as $field) {
            $key = $field['key'] ?? null;
            if (! is_string($key) || $key === '') {
                continue;
            }

            $type = $field['type'] ?? 'text';
            $required = (bool) ($field['required'] ?? false);

            $fieldRules = [$required ? 'required' : 'nullable'];

            match ($type) {
                'url' => array_push($fieldRules, 'url', 'max:500'),
                'datetime' => array_push($fieldRules, 'date'),
                'textarea' => array_push($fieldRules, 'string', 'max:5000'),
                'image' => array_push($fieldRules, 'string', 'max:500'),
                default => array_push($fieldRules, 'string', 'max:500'),
            };

            $rules['fields.'.$key] = $fieldRules;
        }

        return $rules;
    }
}

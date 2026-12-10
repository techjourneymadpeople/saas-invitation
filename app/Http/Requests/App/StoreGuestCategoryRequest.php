<?php

namespace App\Http\Requests\App;

use App\Models\Event;
use App\Models\GuestCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGuestCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Event|null $event */
        $event = $this->route('event');

        return $event
            && ($this->user()?->can('view', $event) ?? false)
            && ($this->user()?->can('create', GuestCategory::class) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('guest_categories', 'name')->where('event_id', $event->id),
            ],
            'color' => ['nullable', 'string', 'max:20', 'regex:/^#[0-9A-Fa-f]{3,8}$/'],
        ];
    }
}

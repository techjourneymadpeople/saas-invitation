<?php

namespace App\Http\Requests\App;

use App\Enums\InviteStatus;
use App\Models\Event;
use App\Models\Guest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGuestRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Event|null $event */
        $event = $this->route('event');
        /** @var Guest|null $guest */
        $guest = $this->route('guest');

        return $event
            && $guest
            && ($this->user()?->can('view', $event) ?? false)
            && ($this->user()?->can('update', $guest) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');

        return [
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('guest_categories', 'id')
                    ->where('event_id', $event->id)
                    ->where('tenant_id', $event->tenant_id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'pax' => ['required', 'integer', 'min:1', 'max:100'],
            'invite_status' => ['required', Rule::enum(InviteStatus::class)],
        ];
    }
}

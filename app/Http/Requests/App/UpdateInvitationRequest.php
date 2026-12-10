<?php

namespace App\Http\Requests\App;

use App\Models\Event;
use App\Models\Invitation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Event|null $event */
        $event = $this->route('event');
        if (! $event) {
            return false;
        }

        $invitation = $event->primaryInvitation;

        return $invitation
            ? ($this->user()?->can('update', $invitation) ?? false)
            : ($this->user()?->can('invitation-create') ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Event|null $event */
        $event = $this->route('event');
        $invitation = $event?->primaryInvitation;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'alpha_dash',
                'max:255',
                Rule::unique('invitations', 'slug')->ignore($invitation?->id),
            ],
            'theme' => ['required', 'string', Rule::in(array_keys(Invitation::temporaryThemeOptions()))],
            'host_names' => ['nullable', 'string', 'max:255'],
            'greeting' => ['nullable', 'string', 'max:1000'],
            'is_published' => ['sometimes', 'boolean'],
        ];
    }
}

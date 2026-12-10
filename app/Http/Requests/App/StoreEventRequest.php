<?php

namespace App\Http\Requests\App;

use App\Enums\EventStatus;
use App\Enums\EventType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('event-create') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(EventType::class)],
            'slug' => ['nullable', 'string', 'alpha_dash', 'max:255', Rule::unique('events', 'slug')],
            'timezone' => ['required', 'string', 'timezone:all'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['required', Rule::enum(EventStatus::class)],
            'expires_at' => ['nullable', 'date'],
        ];
    }
}

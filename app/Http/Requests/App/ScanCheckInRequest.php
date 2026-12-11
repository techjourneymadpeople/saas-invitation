<?php

namespace App\Http\Requests\App;

use App\Enums\CheckInMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScanCheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'event_session_id' => ['required', 'integer'],
            'method' => ['required', Rule::enum(CheckInMethod::class)],
            'qr_payload' => ['nullable', 'string', 'max:255', 'required_if:method,qr'],
            'guest_id' => ['nullable', 'integer', 'required_if:method,manual'],
            'pax_in' => ['nullable', 'integer', 'min:1', 'max:50'],
            'checked_at' => ['nullable', 'date'],
            'client_uuid' => ['required', 'string', 'max:64'],
            'device_label' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}

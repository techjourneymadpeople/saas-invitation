<?php

namespace App\Http\Requests\App;

use App\Enums\CheckInMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncCheckInRequest extends FormRequest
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
            'scans' => ['required', 'array', 'min:1', 'max:100'],
            'scans.*.event_session_id' => ['required', 'integer'],
            'scans.*.method' => ['required', Rule::enum(CheckInMethod::class)],
            'scans.*.qr_payload' => ['nullable', 'string', 'max:255'],
            'scans.*.guest_id' => ['nullable', 'integer'],
            'scans.*.pax_in' => ['nullable', 'integer', 'min:1', 'max:50'],
            'scans.*.checked_at' => ['required', 'date'],
            'scans.*.client_uuid' => ['required', 'string', 'max:64'],
            'scans.*.device_label' => ['nullable', 'string', 'max:120'],
            'scans.*.note' => ['nullable', 'string', 'max:500'],
        ];
    }
}

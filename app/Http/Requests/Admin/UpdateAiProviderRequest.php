<?php

namespace App\Http\Requests\Admin;

use App\Models\AiProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAiProviderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('super-admin');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'driver' => ['required', 'string', Rule::in(array_keys(AiProvider::driverOptions()))],
            'model' => ['required', 'string', 'max:150'],
            'base_url' => ['nullable', 'url', 'max:255'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'timeout_seconds' => ['nullable', 'integer', 'min:5', 'max:180'],
            'temperature' => ['nullable', 'numeric', 'min:0', 'max:2'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}

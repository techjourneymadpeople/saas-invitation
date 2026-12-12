<?php

namespace App\Http\Requests\Admin;

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Models\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdminTenantRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('custom_domain')) {
            $domain = strtolower(trim((string) $this->input('custom_domain')));
            $this->merge([
                'custom_domain' => $domain !== '' ? $domain : null,
            ]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['super-admin', 'admin']) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Tenant|null $tenant */
        $tenant = $this->route('tenant');

        return [
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(TenantType::class)],
            'status' => ['required', Rule::enum(TenantStatus::class)],
            'custom_domain' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9.-]+\.[a-z]{2,}$/',
                Rule::unique('tenants', 'custom_domain')->ignore($tenant?->id),
            ],
        ];
    }
}

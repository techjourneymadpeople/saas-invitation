<?php

namespace App\Http\Requests\Admin;

use App\Enums\PromoDiscountType;
use App\Models\PromoCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePromoCodeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => strtoupper(trim((string) $this->input('code'))),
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
        /** @var PromoCode|null $promo */
        $promo = $this->route('promo');

        return [
            'code' => ['required', 'string', 'alpha_dash', 'max:64', Rule::unique('promo_codes', 'code')->ignore($promo?->id)],
            'type' => ['required', Rule::enum(PromoDiscountType::class)],
            'value' => ['required', 'integer', 'min:1'],
            'max_discount' => ['nullable', 'integer', 'min:1'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'per_tenant_limit' => ['required', 'integer', 'min:1', 'max:1000'],
            'plan_ids' => ['nullable', 'array'],
            'plan_ids.*' => ['integer', 'exists:plans,id'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

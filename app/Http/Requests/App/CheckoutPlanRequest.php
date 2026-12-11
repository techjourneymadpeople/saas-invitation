<?php

namespace App\Http\Requests\App;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('billing-manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'plan_id' => [
                'required',
                'integer',
                Rule::exists('plans', 'id')->where(fn ($q) => $q->where('is_active', true)->where('price', '>', 0)),
            ],
            'promo_code' => ['nullable', 'string', 'max:64'],
        ];
    }
}

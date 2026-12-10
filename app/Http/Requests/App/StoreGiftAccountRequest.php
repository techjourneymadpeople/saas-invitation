<?php

namespace App\Http\Requests\App;

use App\Enums\GiftAccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGiftAccountRequest extends FormRequest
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
            'type' => ['required', Rule::enum(GiftAccountType::class)],
            'provider' => ['required', 'string', 'max:100'],
            'account_number' => ['nullable', 'string', 'max:100', 'required_unless:type,qris'],
            'account_name' => ['required', 'string', 'max:150'],
            'qris_image_url' => ['nullable', 'string', 'max:500', 'required_if:type,qris'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ];
    }
}

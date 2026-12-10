<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLocalizationSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->can('setting-update') || $this->user()->can('setting-access') || $this->user()->hasRole('super-admin'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'timezone' => ['required', 'string', 'max:100'],
            'default_locale' => ['required', 'string', 'in:id,en'],
            'date_format' => ['required', 'string', 'max:50'],
            'time_format' => ['required', 'string', 'max:50'],
            'currency' => ['required', 'string', 'max:10'],
            'currency_symbol' => ['required', 'string', 'max:10'],
            'first_day_of_week' => ['required', 'string', 'in:monday,sunday'],
        ];
    }

    /**
     * Custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'timezone.required' => 'Zona waktu wajib dipilih.',
            'default_locale.required' => 'Bahasa default sistem wajib dipilih.',
            'date_format.required' => 'Format tampilan tanggal wajib dipilih.',
            'time_format.required' => 'Format waktu wajib dipilih.',
            'currency.required' => 'Mata uang wajib dipilih.',
            'currency_symbol.required' => 'Simbol mata uang wajib diisi.',
        ];
    }

    /**
     * Custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'timezone' => 'Zona Waktu',
            'default_locale' => 'Bahasa Sistem',
            'date_format' => 'Format Tanggal',
            'time_format' => 'Format Waktu',
            'currency' => 'Mata Uang',
            'currency_symbol' => 'Simbol Mata Uang',
            'first_day_of_week' => 'Hari Pertama dalam Seminggu',
        ];
    }
}

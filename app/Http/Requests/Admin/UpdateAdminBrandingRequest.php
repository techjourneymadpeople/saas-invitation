<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAdminBrandingRequest extends FormRequest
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
            // 3.1 Identitas Aplikasi
            'app_name' => ['required', 'string', 'max:255'],
            'app_short_name' => ['required', 'string', 'max:50'],
            'app_tagline' => ['nullable', 'string', 'max:255'],
            'app_description' => ['nullable', 'string', 'max:1000'],
            'copyright_text' => ['nullable', 'string', 'max:255'],
            'vendor_name' => ['nullable', 'string', 'max:255'],
            'vendor_url' => ['nullable', 'url', 'max:255'],

            // 3.2 Logo & Favicon
            'logo_light' => ['nullable', 'string', 'max:500'],
            'logo_dark' => ['nullable', 'string', 'max:500'],
            'logo_compact' => ['nullable', 'string', 'max:500'],
            'admin_favicon' => ['nullable', 'string', 'max:500'],

            // 3.3 Halaman Autentikasi
            'auth_heading' => ['nullable', 'string', 'max:255'],
            'auth_tagline' => ['nullable', 'string', 'max:255'],
            'auth_background_image' => ['nullable', 'string', 'max:500'],
            'auth_footer_text' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Custom error messages.
     */
    public function messages(): array
    {
        return [
            'app_name.required' => 'Nama aplikasi Admin Panel wajib diisi.',
            'app_short_name.required' => 'Nama ringkas / inisial aplikasi wajib diisi.',
            'vendor_url.url' => 'Format URL vendor harus berupa tautan yang valid (contoh: https://domain.com).',
        ];
    }

    /**
     * Custom attribute names.
     */
    public function attributes(): array
    {
        return [
            'app_name' => 'Nama Aplikasi',
            'app_short_name' => 'Nama Pendek / Inisial',
            'app_tagline' => 'Tagline Panel',
            'app_description' => 'Deskripsi Panel',
            'copyright_text' => 'Hak Cipta Panel',
            'vendor_name' => 'Nama Vendor Pengembang',
            'vendor_url' => 'Tautan Vendor',
            'logo_light' => 'Logo Mode Terang',
            'logo_dark' => 'Logo Mode Gelap',
            'logo_compact' => 'Logo Ikon / Kompak',
            'admin_favicon' => 'Favicon Admin Panel',
            'auth_heading' => 'Judul Halaman Autentikasi',
            'auth_tagline' => 'Sub-judul Autentikasi',
            'auth_background_image' => 'Latar Belakang Autentikasi',
            'auth_footer_text' => 'Teks Footer Autentikasi',
        ];
    }
}

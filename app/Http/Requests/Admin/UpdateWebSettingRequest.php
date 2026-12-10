<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWebSettingRequest extends FormRequest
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
            // 1.1 Umum
            'site_name' => ['required', 'string', 'max:255'],
            'organization_name' => ['required', 'string', 'max:255'],
            'site_url' => ['nullable', 'url', 'max:255'],
            'site_description' => ['nullable', 'string', 'max:1000'],
            'site_logo' => ['nullable', 'string', 'max:500'],
            'site_favicon' => ['nullable', 'string', 'max:500'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'office_address' => ['nullable', 'string', 'max:500'],
            'copyright_text' => ['nullable', 'string', 'max:255'],

            // 1.2 SEO & Metadata
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_og_image' => ['nullable', 'string', 'max:500'],
            'meta_site_name' => ['nullable', 'string', 'max:255'],
            'google_search_console_token' => ['nullable', 'string', 'max:255'],
            'robots_indexing' => ['nullable', 'boolean'],
            'schema_org_json' => [
                'nullable',
                'string',
                'max:5000',
                function ($attribute, $value, $fail) {
                    if (! empty($value)) {
                        json_decode($value);
                        if (json_last_error() !== JSON_ERROR_NONE) {
                            $fail('Format Schema.org harus berupa string JSON yang valid.');
                        }
                    }
                },
            ],

            // 1.3 Media Sosial
            'social_instagram' => ['nullable', 'url', 'max:255'],
            'social_facebook' => ['nullable', 'url', 'max:255'],
            'social_tiktok' => ['nullable', 'url', 'max:255'],
            'social_youtube' => ['nullable', 'url', 'max:255'],
            'social_linkedin' => ['nullable', 'url', 'max:255'],
            'social_x' => ['nullable', 'url', 'max:255'],
            'social_whatsapp' => ['nullable', 'string', 'max:255'],

            // 1.4 Maintenance Website Publik
            'maintenance_enabled' => ['nullable', 'boolean'],
            'maintenance_title' => ['nullable', 'string', 'max:255'],
            'maintenance_message' => ['nullable', 'string', 'max:1000'],
            'maintenance_estimated_end' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'site_name.required' => 'Nama website publik wajib diisi.',
            'organization_name.required' => 'Nama organisasi atau perusahaan wajib diisi.',
            'site_url.url' => 'Format URL website tidak valid (contoh: https://domain.com).',
            'contact_email.email' => 'Format alamat email kontak publik tidak valid.',
            'social_instagram.url' => 'URL Instagram harus berupa tautan valid (contoh: https://instagram.com/user).',
            'social_facebook.url' => 'URL Facebook harus berupa tautan valid.',
            'social_tiktok.url' => 'URL TikTok harus berupa tautan valid.',
            'social_youtube.url' => 'URL YouTube harus berupa tautan valid.',
            'social_linkedin.url' => 'URL LinkedIn harus berupa tautan valid.',
            'social_x.url' => 'URL X (Twitter) harus berupa tautan valid.',
        ];
    }

    /**
     * Custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'site_name' => 'Nama Website',
            'organization_name' => 'Nama Organisasi',
            'site_url' => 'URL Website',
            'site_description' => 'Deskripsi Website',
            'site_logo' => 'Logo Website',
            'site_favicon' => 'Favicon Website',
            'contact_email' => 'Email Kontak',
            'contact_phone' => 'Telepon / WhatsApp',
            'office_address' => 'Alamat Kantor',
            'copyright_text' => 'Teks Hak Cipta',
            'meta_title' => 'Meta Title',
            'meta_description' => 'Meta Description',
            'meta_og_image' => 'Open Graph Image',
            'meta_site_name' => 'Meta Site Name',
            'google_search_console_token' => 'Token Google Search Console',
            'robots_indexing' => 'Robots Indexing',
            'schema_org_json' => 'Struktur Data Schema.org (JSON-LD)',
            'social_instagram' => 'Instagram',
            'social_facebook' => 'Facebook',
            'social_tiktok' => 'TikTok',
            'social_youtube' => 'YouTube',
            'social_linkedin' => 'LinkedIn',
            'social_x' => 'X (Twitter)',
            'social_whatsapp' => 'WhatsApp',
            'maintenance_enabled' => 'Status Maintenance Website',
            'maintenance_title' => 'Judul Maintenance',
            'maintenance_message' => 'Pesan Maintenance',
            'maintenance_estimated_end' => 'Estimasi Selesai',
        ];
    }
}

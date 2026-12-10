<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSystemSettingRequest extends FormRequest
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
            // 2.1 Umum & Lokalisasi
            'timezone' => ['required', 'string', 'max:100'],
            'default_locale' => ['required', 'string', 'in:id,en'],
            'date_format' => ['required', 'string', 'max:50'],
            'time_format' => ['required', 'string', 'max:50'],
            'number_format' => ['required', 'string', 'max:50'],
            'currency_code' => ['required', 'string', 'max:10'],
            'currency_symbol' => ['required', 'string', 'max:10'],
            'default_per_page' => ['required', 'integer', 'min:5', 'max:500'],

            // 2.2 Penyimpanan & Kapasitas (Input dalam MB, dikonversi ke Bytes di controller)
            'storage_limit_mb' => ['required', 'integer', 'min:100', 'max:1048576'], // 100 MB s.d. 1 TB
            'max_upload_file_mb' => ['required', 'integer', 'min:1', 'max:500'],      // 1 MB s.d. 500 MB
            'storage_warning_threshold_percent' => ['required', 'integer', 'min:50', 'max:95'], // 50% s.d. 95%
            'active_storage_disk' => ['required', 'string', 'in:public,r2,s3'],

            // Keamanan & Operasional
            'max_login_attempts' => ['required', 'integer', 'min:1', 'max:20'],
            'session_lifetime' => ['required', 'integer', 'min:5', 'max:10080'],
            'force_https' => ['nullable', 'boolean'],
            'enable_activity_log' => ['nullable', 'boolean'],
            'allow_registration' => ['nullable', 'boolean'],
            'maintenance_mode' => ['nullable', 'boolean'],
            'maintenance_message' => ['nullable', 'string', 'max:500'],
            'maintenance_secret' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'timezone.required' => 'Zona waktu aplikasi wajib dipilih.',
            'default_locale.required' => 'Bahasa default aplikasi wajib dipilih.',
            'date_format.required' => 'Format tampilan tanggal wajib dipilih.',
            'time_format.required' => 'Format waktu wajib dipilih.',
            'currency_code.required' => 'Kode mata uang wajib diisi.',
            'currency_symbol.required' => 'Simbol mata uang wajib diisi.',
            'default_per_page.required' => 'Jumlah baris data default per halaman wajib ditentukan.',

            'storage_limit_mb.required' => 'Batas total kapasitas penyimpanan wajib ditentukan.',
            'storage_limit_mb.min' => 'Batas penyimpanan minimal 100 MB.',
            'max_upload_file_mb.required' => 'Batas maksimal ukuran per file wajib ditentukan.',
            'storage_warning_threshold_percent.required' => 'Ambang batas peringatan kapasitas wajib ditentukan.',

            'max_login_attempts.required' => 'Batas percobaan login wajib diisi.',
            'max_login_attempts.min' => 'Batas percobaan login minimal 1 kali.',
            'max_login_attempts.max' => 'Batas percobaan login maksimal 20 kali.',
            'session_lifetime.required' => 'Masa aktif sesi login wajib diisi.',
            'session_lifetime.min' => 'Masa aktif sesi minimal 5 menit.',
            'session_lifetime.max' => 'Masa aktif sesi maksimal 10080 menit (7 hari).',
        ];
    }

    /**
     * Custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'timezone' => 'Zona Waktu',
            'default_locale' => 'Bahasa Default',
            'date_format' => 'Format Tanggal',
            'time_format' => 'Format Waktu',
            'number_format' => 'Format Angka',
            'currency_code' => 'Kode Mata Uang',
            'currency_symbol' => 'Simbol Mata Uang',
            'default_per_page' => 'Data Per Halaman',
            'storage_limit_mb' => 'Batas Total Penyimpanan (MB)',
            'max_upload_file_mb' => 'Batas Maksimal Ukuran File (MB)',
            'storage_warning_threshold_percent' => 'Ambang Batas Peringatan (%)',
            'active_storage_disk' => 'Lokasi Penyimpanan Aktif',
            'maintenance_mode' => 'Mode Perawatan',
            'maintenance_message' => 'Pesan Perawatan',
            'maintenance_secret' => 'Secret Bypass Token',
            'allow_registration' => 'Izinkan Registrasi Publik',
            'max_login_attempts' => 'Batas Percobaan Login',
            'session_lifetime' => 'Durasi Sesi Login',
            'force_https' => 'Paksa HTTPS',
            'enable_activity_log' => 'Aktifkan Log Aktivitas',
        ];
    }
}

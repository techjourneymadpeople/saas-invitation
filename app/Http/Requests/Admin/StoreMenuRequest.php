<?php

namespace App\Http\Requests\Admin;

use App\Models\Menu;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMenuRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->can('menu-create') || $this->user()->can('manage-menus') || $this->user()->hasRole('super-admin'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'section' => ['nullable', 'string', 'max:100'],
            'parent_id' => ['nullable', 'exists:menus,id'],
            'route' => ['nullable', 'string', 'max:255'],
            'url' => ['nullable', 'string', 'max:255'],
            'icon' => ['nullable', 'string'],
            'permission' => ['nullable', 'string', 'exists:permissions,name'],
            'badge' => ['nullable', 'string', 'max:50'],
            'order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'target' => ['nullable', 'in:_self,_blank'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->filled('icon')) {
                $icon = $this->icon;
                if (preg_match('/<\s*script/i', $icon) ||
                    preg_match('/on[a-z]+\s*=/i', $icon) ||
                    preg_match('/javascript\s*:/i', $icon) ||
                    preg_match('/<\s*iframe/i', $icon)) {
                    $validator->errors()->add('icon', 'Ikon menu mengandung skrip atau elemen berbahaya yang tidak diizinkan.');
                }
            }

            if ($this->filled('permission')) {
                $alreadyUsed = Menu::where('permission', $this->permission)->exists();
                if ($alreadyUsed) {
                    $validator->errors()->add('permission', 'Izin hak akses ini sudah digunakan oleh menu lain. Silakan pilih izin yang belum digunakan.');
                }
            }
        });
    }

    /**
     * Custom attribute names.
     */
    public function attributes(): array
    {
        return [
            'title' => 'Judul Menu',
            'section' => 'Bagian (Section)',
            'parent_id' => 'Menu Induk (Parent)',
            'route' => 'Nama Rute (Route)',
            'url' => 'Tautan URL',
            'icon' => 'Ikon SVG',
            'permission' => 'Hak Akses (Permission)',
            'badge' => 'Label Badge',
            'order' => 'Nomor Urutan',
            'is_active' => 'Status Aktif',
            'target' => 'Target Tautan',
        ];
    }
}

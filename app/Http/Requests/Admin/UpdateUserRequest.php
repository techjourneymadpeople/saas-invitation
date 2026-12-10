<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $targetUser = $this->route('user');

        // Target user can be an instance or an ID
        if (! $targetUser instanceof User) {
            $targetUser = User::findOrFail($targetUser);
        }

        // If target user is a super-admin, current user MUST be a super-admin
        if ($targetUser->hasRole('super-admin') && ! $this->user()->hasRole('super-admin')) {
            return false;
        }

        return $this->user() && ($this->user()->can('user-update') || $this->user()->can('manage-users') || $this->user()->hasRole('super-admin'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $targetUser = $this->route('user');
        $targetUserId = $targetUser instanceof User ? $targetUser->id : $targetUser;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($targetUserId)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'string', 'exists:roles,name'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Non-Super Admin cannot assign super-admin role
            if ($this->role === 'super-admin' && ! $this->user()->hasRole('super-admin')) {
                $validator->errors()->add('role', 'Anda tidak memiliki hak untuk menetapkan role Super Administrator.');
            }
        });
    }

    /**
     * Custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'name' => 'Nama Lengkap',
            'email' => 'Alamat Email',
            'password' => 'Kata Sandi Baru',
            'role' => 'Peran (Role)',
        ];
    }
}

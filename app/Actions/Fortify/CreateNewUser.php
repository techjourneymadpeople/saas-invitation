<?php

namespace App\Actions\Fortify;

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Models\Tenant;
use App\Models\User;
use App\Settings\SystemSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user along with their personal tenant.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        try {
            $system = app(SystemSettings::class);
            if (! $system->allow_registration) {
                throw ValidationException::withMessages([
                    'email' => ['Pendaftaran akun baru saat ini ditutup oleh Administrator.'],
                ]);
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            // Ignore other exceptions
        }

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'phone' => ['required', 'string', 'max:25'],
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'phone' => $input['phone'],
                'password' => Hash::make($input['password']),
            ]);

            $tenant = Tenant::create([
                'name' => $input['name'],
                'slug' => $this->generateUniqueSlug($input['name']),
                'type' => TenantType::Personal,
                'owner_id' => $user->id,
                'status' => TenantStatus::Active,
            ]);

            $tenant->users()->attach($user->id);

            $user->forceFill([
                'current_tenant_id' => $tenant->id,
            ])->save();

            $this->assignTenantOwnerRole($user, $tenant);

            return $user;
        });
    }

    /**
     * Buat slug unik untuk tenant baru berdasarkan nama pengguna.
     */
    protected function generateUniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name);
        if ($baseSlug === '') {
            $baseSlug = 'tenant';
        }

        $slug = $baseSlug;
        while (Tenant::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.Str::lower(Str::random(5));
        }

        return $slug;
    }

    /**
     * Tetapkan role global 'user' dan role 'tenant-owner' pada konteks tenant yang baru dibuat.
     */
    protected function assignTenantOwnerRole(User $user, Tenant $tenant): void
    {
        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            if (config('permission.teams')) {
                $registrar->setPermissionsTeamId(0);
            }

            if (Role::where('name', 'user')->exists()) {
                $user->assignRole('user');
            }

            if (config('permission.teams')) {
                $registrar->setPermissionsTeamId($tenant->id);
                $user->unsetRelation('roles')->unsetRelation('permissions');
            }

            if (Role::where('name', 'tenant-owner')->exists()) {
                $user->assignRole('tenant-owner');
            }
        } finally {
            if (config('permission.teams')) {
                $registrar->setPermissionsTeamId($previousTeamId);
                $user->unsetRelation('roles')->unsetRelation('permissions');
            }
        }
    }
}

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
            'tenant_type' => ['nullable', Rule::enum(TenantType::class)],
            'workspace_name' => ['nullable', 'string', 'max:255'],
            'preferred_event_type' => ['nullable', 'string', 'max:50'],
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => 'Anda harus menyetujui Syarat & Ketentuan serta Kebijakan Privasi.',
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'phone' => $input['phone'],
                'password' => Hash::make($input['password']),
            ]);

            $workspaceName = filled($input['workspace_name'] ?? null)
                ? trim((string) $input['workspace_name'])
                : $input['name'];

            $tenantType = filled($input['tenant_type'] ?? null)
                ? TenantType::from((string) $input['tenant_type'])
                : TenantType::Personal;

            $branding = filled($input['preferred_event_type'] ?? null)
                ? ['onboarding_event_type' => trim((string) $input['preferred_event_type'])]
                : null;

            $tenant = Tenant::create([
                'name' => $workspaceName,
                'slug' => $this->generateUniqueSlug($workspaceName),
                'type' => $tenantType,
                'owner_id' => $user->id,
                'branding' => $branding,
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

<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Settings\SystemSettings;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Spatie\Permission\Models\Role;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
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
            'password' => $this->passwordRules(),
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);

        // Assign standard 'user' role by default if Spatie roles exist
        try {
            if (Role::where('name', 'user')->exists()) {
                $user->assignRole('user');
            }
        } catch (\Throwable $e) {
            // Ignore if role tables are not yet migrated
        }

        return $user;
    }
}

<?php

namespace Tests\Feature;

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Models\Tenant;
use App\Models\User;
use App\Settings\SystemSettings;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Features;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FortifyTenantRegistrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $system = app(SystemSettings::class);
        $system->allow_registration = true;
        $system->save();
    }

    public function test_register_page_displays_phone_field(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('name="phone"', false);
    }

    public function test_registration_creates_user_personal_tenant_pivot_and_tenant_owner_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Rina Wijaya',
            'email' => 'rina@example.com',
            'phone' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect();

        $user = User::where('email', 'rina@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('081234567890', $user->phone);
        $this->assertNotNull($user->current_tenant_id);

        $tenant = Tenant::find($user->current_tenant_id);
        $this->assertNotNull($tenant);
        $this->assertSame('Rina Wijaya', $tenant->name);
        $this->assertSame('rina-wijaya', $tenant->slug);
        $this->assertSame(TenantType::Personal, $tenant->type);
        $this->assertSame(TenantStatus::Active, $tenant->status);
        $this->assertSame($user->id, $tenant->owner_id);

        $this->assertDatabaseHas('tenant_user', [
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);

        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId(0);
        $user->unsetRelation('roles')->unsetRelation('permissions');
        $this->assertTrue($user->hasRole('user'));

        $registrar->setPermissionsTeamId($tenant->id);
        $user->unsetRelation('roles')->unsetRelation('permissions');

        $this->assertTrue($user->hasRole('tenant-owner'));
    }

    public function test_registration_generates_unique_tenant_slug_when_names_collide(): void
    {
        $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi1@example.com',
            'phone' => '081111111111',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect();

        $this->app['auth']->logout();

        $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi2@example.com',
            'phone' => '082222222222',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect();

        $tenant1 = User::where('email', 'budi1@example.com')->first()->currentTenant;
        $tenant2 = User::where('email', 'budi2@example.com')->first()->currentTenant;

        $this->assertSame('budi-santoso', $tenant1->slug);
        $this->assertStringStartsWith('budi-santoso-', $tenant2->slug);
        $this->assertNotSame($tenant1->slug, $tenant2->slug);
    }

    public function test_registration_requires_phone_and_respects_allow_registration_setting(): void
    {
        $missingPhone = $this->post('/register', [
            'name' => 'Tanpa Telepon',
            'email' => 'nophone@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $missingPhone->assertSessionHasErrors(['phone']);
        $this->assertDatabaseMissing('users', ['email' => 'nophone@example.com']);

        $system = app(SystemSettings::class);
        $system->allow_registration = false;
        $system->save();

        $closed = $this->post('/register', [
            'name' => 'Tutup Daftar',
            'email' => 'closed@example.com',
            'phone' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $closed->assertSessionHasErrors(['email']);
        $this->assertDatabaseMissing('users', ['email' => 'closed@example.com']);
    }

    public function test_two_factor_authentication_and_login_rate_limiter_remain_active(): void
    {
        $this->assertTrue(Features::enabled(Features::twoFactorAuthentication()));
        $this->assertNotNull(RateLimiter::limiter('login'));
        $this->assertNotNull(RateLimiter::limiter('two-factor'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AdminAccessControlTest extends TestCase
{
    /**
     * Test that guests cannot access the admin dashboard and are redirected to login.
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/admin/dashboard');

        $response->assertRedirect('/login');
    }

    /**
     * Test that guest accessing non-existent route or sensitive admin API is protected.
     */
    public function test_guest_cannot_access_backups_or_users(): void
    {
        $response = $this->get('/admin/backups');
        $response->assertRedirect('/login');

        $responseUsers = $this->get('/admin/users');
        $responseUsers->assertRedirect('/login');
    }

    /**
     * Test that health check endpoint (/up) is always accessible without authentication.
     */
    public function test_health_check_endpoint_is_accessible(): void
    {
        $response = $this->get('/up');
        $response->assertOk();
    }
}

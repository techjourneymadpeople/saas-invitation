<?php

namespace App\Policies;

use App\Models\Guest;
use App\Models\User;
use App\Support\TenantContext;

class GuestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('guest-access');
    }

    public function view(User $user, Guest $guest): bool
    {
        return $this->belongsToActiveTenant($guest) && $user->can('guest-access');
    }

    public function create(User $user): bool
    {
        return $user->can('guest-create');
    }

    public function update(User $user, Guest $guest): bool
    {
        return $this->belongsToActiveTenant($guest) && $user->can('guest-update');
    }

    public function delete(User $user, Guest $guest): bool
    {
        return $this->belongsToActiveTenant($guest) && $user->can('guest-delete');
    }

    protected function belongsToActiveTenant(Guest $guest): bool
    {
        $tenantId = app(TenantContext::class)->id();

        return $tenantId !== null && (int) $guest->tenant_id === $tenantId;
    }
}

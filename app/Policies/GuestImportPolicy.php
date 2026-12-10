<?php

namespace App\Policies;

use App\Models\GuestImport;
use App\Models\User;
use App\Support\TenantContext;

class GuestImportPolicy
{
    public function view(User $user, GuestImport $guestImport): bool
    {
        return $this->belongsToActiveTenant($guestImport) && $user->can('guest-import');
    }

    public function create(User $user): bool
    {
        return $user->can('guest-import');
    }

    protected function belongsToActiveTenant(GuestImport $guestImport): bool
    {
        $tenantId = app(TenantContext::class)->id();

        return $tenantId !== null && (int) $guestImport->tenant_id === $tenantId;
    }
}

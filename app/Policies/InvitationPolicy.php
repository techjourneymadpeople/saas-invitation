<?php

namespace App\Policies;

use App\Models\Invitation;
use App\Models\User;
use App\Support\TenantContext;

class InvitationPolicy
{
    public function view(User $user, Invitation $invitation): bool
    {
        return $this->belongsToActiveTenant($invitation) && $user->can('invitation-access');
    }

    public function update(User $user, Invitation $invitation): bool
    {
        return $this->belongsToActiveTenant($invitation) && $user->can('invitation-update');
    }

    protected function belongsToActiveTenant(Invitation $invitation): bool
    {
        $tenantId = app(TenantContext::class)->id();

        return $tenantId !== null && (int) $invitation->tenant_id === $tenantId;
    }
}

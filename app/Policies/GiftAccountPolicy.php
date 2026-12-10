<?php

namespace App\Policies;

use App\Models\GiftAccount;
use App\Models\User;
use App\Support\TenantContext;

class GiftAccountPolicy
{
    public function delete(User $user, GiftAccount $giftAccount): bool
    {
        $tenantId = app(TenantContext::class)->id();

        return $tenantId !== null
            && (int) $giftAccount->tenant_id === $tenantId
            && $user->can('event-update');
    }
}

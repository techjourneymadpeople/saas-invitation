<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Wish;
use App\Support\TenantContext;

class WishPolicy
{
    public function moderate(User $user, Wish $wish): bool
    {
        $tenantId = app(TenantContext::class)->id();

        return $tenantId !== null
            && (int) $wish->tenant_id === $tenantId
            && $user->can('wish-moderate');
    }

    public function delete(User $user, Wish $wish): bool
    {
        return $this->moderate($user, $wish);
    }
}

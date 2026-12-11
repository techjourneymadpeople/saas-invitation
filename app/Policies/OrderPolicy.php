<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use App\Support\TenantContext;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        $tenantId = app(TenantContext::class)->id();

        return $tenantId !== null
            && (int) $order->tenant_id === $tenantId
            && $user->can('billing-manage');
    }
}

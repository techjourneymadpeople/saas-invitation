<?php

namespace App\Policies;

use App\Models\GuestCategory;
use App\Models\User;
use App\Support\TenantContext;

class GuestCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('guest-access');
    }

    public function create(User $user): bool
    {
        return $user->can('guest-create');
    }

    public function update(User $user, GuestCategory $category): bool
    {
        return $this->belongsToActiveTenant($category) && $user->can('guest-update');
    }

    public function delete(User $user, GuestCategory $category): bool
    {
        return $this->belongsToActiveTenant($category) && $user->can('guest-delete');
    }

    protected function belongsToActiveTenant(GuestCategory $category): bool
    {
        $tenantId = app(TenantContext::class)->id();

        return $tenantId !== null && (int) $category->tenant_id === $tenantId;
    }
}

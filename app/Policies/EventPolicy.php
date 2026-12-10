<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use App\Support\TenantContext;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('event-access');
    }

    public function view(User $user, Event $event): bool
    {
        return $this->belongsToActiveTenant($event) && $user->can('event-access');
    }

    public function create(User $user): bool
    {
        return $user->can('event-create');
    }

    public function update(User $user, Event $event): bool
    {
        return $this->belongsToActiveTenant($event) && $user->can('event-update');
    }

    public function delete(User $user, Event $event): bool
    {
        return $this->belongsToActiveTenant($event) && $user->can('event-delete');
    }

    protected function belongsToActiveTenant(Event $event): bool
    {
        $tenantId = app(TenantContext::class)->id();

        return $tenantId !== null && (int) $event->tenant_id === $tenantId;
    }
}

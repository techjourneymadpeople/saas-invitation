<?php

namespace App\Http\Middleware;

use App\Enums\TenantStatus;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class SetTenantContext
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected PermissionRegistrar $permissionRegistrar,
    ) {}

    /**
     * Tentukan tenant aktif dari current_tenant_id dengan verifikasi keanggotaan.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $tenant = null;

        if ($user->current_tenant_id) {
            $tenant = $user->tenants()
                ->where('tenants.id', $user->current_tenant_id)
                ->where('tenants.status', TenantStatus::Active->value)
                ->first();
        }

        if (! $tenant) {
            $tenant = $user->tenants()
                ->where('tenants.status', TenantStatus::Active->value)
                ->first();

            if (! $tenant) {
                abort(403, 'Anda belum memiliki akses ke tenant aktif mana pun.');
            }

            $user->forceFill(['current_tenant_id' => $tenant->id])->save();
        }

        $this->tenantContext->set($tenant);

        if (config('permission.teams')) {
            $this->permissionRegistrar->setPermissionsTeamId($tenant->id);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }

        view()->share('currentTenant', $tenant);
        view()->share('userTenants', $user->tenants()->where('tenants.status', TenantStatus::Active->value)->orderBy('name')->get());

        return $next($request);
    }
}

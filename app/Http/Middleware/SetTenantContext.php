<?php

namespace App\Http\Middleware;

use App\Enums\TenantStatus;
use App\Models\Tenant;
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
     * Tentukan tenant aktif dari impersonasi staf platform atau current_tenant_id dengan verifikasi keanggotaan.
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
        $isImpersonating = false;

        $impersonatorId = $request->session()->get('impersonator_id');
        $impersonatedTenantId = $request->session()->get('impersonated_tenant_id');

        if ($impersonatorId && $impersonatedTenantId && (int) $impersonatorId === (int) $user->id) {
            $canImpersonate = false;
            if (config('permission.teams')) {
                $previousTeamId = $this->permissionRegistrar->getPermissionsTeamId();
                $this->permissionRegistrar->setPermissionsTeamId(0);
                $user->unsetRelation('roles')->unsetRelation('permissions');
                $canImpersonate = $user->hasRole('super-admin') || $user->hasPermissionTo('tenants.impersonate');
                $this->permissionRegistrar->setPermissionsTeamId($previousTeamId);
                $user->unsetRelation('roles')->unsetRelation('permissions');
            } else {
                $canImpersonate = $user->hasRole('super-admin') || $user->hasPermissionTo('tenants.impersonate');
            }

            if ($canImpersonate) {
                $tenant = Tenant::query()
                    ->where('id', $impersonatedTenantId)
                    ->where('status', TenantStatus::Active->value)
                    ->first();

                if ($tenant) {
                    $isImpersonating = true;
                } else {
                    $request->session()->forget(['impersonator_id', 'impersonated_tenant_id']);
                }
            } else {
                $request->session()->forget(['impersonator_id', 'impersonated_tenant_id']);
            }
        }

        if (! $tenant && $user->current_tenant_id) {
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
        $this->tenantContext->setImpersonating($isImpersonating);

        if (config('permission.teams')) {
            $this->permissionRegistrar->setPermissionsTeamId($tenant->id);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }

        view()->share('currentTenant', $tenant);
        view()->share('isImpersonatingTenant', $isImpersonating);
        view()->share('userTenants', $isImpersonating
            ? collect([$tenant])
            : $user->tenants()->where('tenants.status', TenantStatus::Active->value)->orderBy('name')->get());

        return $next($request);
    }
}

<?php

namespace App\Http\Controllers\App;

use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\SwitchTenantRequest;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Spatie\Permission\PermissionRegistrar;

class TenantSwitchController extends Controller
{
    /**
     * Pindahkan tenant aktif pengguna setelah verifikasi keanggotaan.
     */
    public function store(
        SwitchTenantRequest $request,
        TenantContext $tenantContext,
        PermissionRegistrar $permissionRegistrar,
    ): RedirectResponse {
        $user = $request->user();
        $tenantId = $request->integer('tenant_id');

        $tenant = $user->tenants()
            ->where('tenants.id', $tenantId)
            ->where('tenants.status', TenantStatus::Active->value)
            ->first();

        if (! $tenant) {
            abort(403, 'Anda tidak memiliki akses ke tenant tersebut.');
        }

        $user->forceFill(['current_tenant_id' => $tenant->id])->save();
        $tenantContext->set($tenant);

        if (config('permission.teams')) {
            $permissionRegistrar->setPermissionsTeamId($tenant->id);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }

        return redirect()
            ->route('app.dashboard')
            ->with('success', "Berhasil berpindah ke workspace '{$tenant->name}'.");
    }
}

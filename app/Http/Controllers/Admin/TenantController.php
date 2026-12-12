<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAdminTenantRequest;
use App\Models\Event;
use App\Models\Order;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\QuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(Request $request): View
    {
        $query = Tenant::with('owner')
            ->withCount(['users', 'events', 'orders'])
            ->latest();

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('custom_domain', 'like', "%{$search}%")
                    ->orWhereHas('owner', fn ($oq) => $oq->where('email', 'like', "%{$search}%"));
            });
        }

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $tenants = $query->paginate(20)->withQueryString();

        $typeOptions = collect(TenantType::cases())
            ->mapWithKeys(fn (TenantType $t) => [$t->value => $t->label()])
            ->all();

        $statusOptions = collect(TenantStatus::cases())
            ->mapWithKeys(fn (TenantStatus $s) => [$s->value => $s->label()])
            ->all();

        return view('admin.tenants.index', compact('tenants', 'typeOptions', 'statusOptions'));
    }

    public function show(Tenant $tenant, QuotaService $quotaService): View
    {
        $tenant->load(['owner', 'users']);

        $activePlan = $quotaService->resolveActivePlan($tenant->id);

        // Admin platform melihat data lintas tenant secara eksplisit untuk detail tenant ini
        $events = Event::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->latest()
            ->limit(15)
            ->get();

        $subscriptions = Subscription::withoutGlobalScopes()
            ->with('plan')
            ->where('tenant_id', $tenant->id)
            ->latest()
            ->limit(15)
            ->get();

        $orders = Order::withoutGlobalScopes()
            ->with('plan')
            ->where('tenant_id', $tenant->id)
            ->latest()
            ->limit(15)
            ->get();

        return view('admin.tenants.show', compact(
            'tenant',
            'activePlan',
            'events',
            'subscriptions',
            'orders',
        ));
    }

    public function edit(Tenant $tenant): View
    {
        $typeOptions = collect(TenantType::cases())
            ->mapWithKeys(fn (TenantType $t) => [$t->value => $t->label()])
            ->all();

        $statusOptions = collect(TenantStatus::cases())
            ->mapWithKeys(fn (TenantStatus $s) => [$s->value => $s->label()])
            ->all();

        return view('admin.tenants.edit', compact('tenant', 'typeOptions', 'statusOptions'));
    }

    public function update(UpdateAdminTenantRequest $request, Tenant $tenant): RedirectResponse
    {
        $tenant->update($request->validated());

        return redirect()
            ->route('admin.tenants.show', $tenant)
            ->with('success', "Data tenant '{$tenant->name}' berhasil diperbarui.");
    }

    public function toggleStatus(Tenant $tenant): RedirectResponse
    {
        $nextStatus = $tenant->status === TenantStatus::Active
            ? TenantStatus::Suspended
            : TenantStatus::Active;

        $tenant->update(['status' => $nextStatus]);

        return back()->with(
            'success',
            "Status tenant '{$tenant->name}' diubah menjadi {$nextStatus->label()}."
        );
    }

    public function impersonate(Request $request, Tenant $tenant): RedirectResponse
    {
        if ($tenant->status !== TenantStatus::Active) {
            return back()->withErrors([
                'impersonate' => 'Hanya workspace berstatus aktif yang dapat diakses.',
            ]);
        }

        $staff = $request->user();

        $request->session()->put([
            'impersonator_id' => $staff->id,
            'impersonated_tenant_id' => $tenant->id,
        ]);

        activity('impersonation')
            ->causedBy($staff)
            ->performedOn($tenant)
            ->withProperties([
                'tenant_id' => $tenant->id,
                'impersonator_id' => $staff->id,
                'action' => 'started',
            ])
            ->log("Staf platform {$staff->name} mulai mengakses workspace {$tenant->name}");

        return redirect()
            ->route('app.dashboard')
            ->with('success', "Anda sedang mengakses workspace {$tenant->name} dalam mode staf platform.");
    }

    public function stopImpersonation(Request $request): RedirectResponse
    {
        $staff = $request->user();
        $tenantId = $request->session()->pull('impersonated_tenant_id');
        $impersonatorId = $request->session()->pull('impersonator_id');

        if ($staff && $tenantId && (int) $impersonatorId === (int) $staff->id) {
            $tenant = Tenant::find($tenantId);
            if ($tenant) {
                activity('impersonation')
                    ->causedBy($staff)
                    ->performedOn($tenant)
                    ->withProperties([
                        'tenant_id' => $tenant->id,
                        'impersonator_id' => $staff->id,
                        'action' => 'stopped',
                    ])
                    ->log("Staf platform {$staff->name} keluar dari workspace {$tenant->name}");
            }
        }

        return redirect()
            ->route('admin.tenants.index')
            ->with('success', 'Mode impersonasi workspace telah diakhiri.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PromoDiscountType;
use App\Enums\PromoRedemptionStatus;
use App\Exports\PromoRedemptionsExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePromoCodeRequest;
use App\Http\Requests\Admin\UpdatePromoCodeRequest;
use App\Models\Plan;
use App\Models\PromoCode;
use App\Models\PromoRedemption;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PromoCodeController extends Controller
{
    public function index(): View
    {
        $promos = PromoCode::withCount([
            'redemptions as used_count' => fn ($q) => $q->withoutGlobalScopes()->whereIn('status', [
                PromoRedemptionStatus::Reserved->value,
                PromoRedemptionStatus::Used->value,
            ]),
        ])->latest()->get();

        // Admin platform melihat laporan pemakaian promo lintas tenant
        $redemptions = PromoRedemption::withoutGlobalScopes()
            ->with(['promo', 'order', 'tenant'])
            ->latest()
            ->limit(25)
            ->get();

        $plans = Plan::orderBy('price')->get();
        $typeOptions = collect(PromoDiscountType::cases())
            ->mapWithKeys(fn (PromoDiscountType $t) => [$t->value => $t->label()])
            ->all();

        return view('admin.promos.index', compact('promos', 'redemptions', 'plans', 'typeOptions'));
    }

    public function store(StorePromoCodeRequest $request): RedirectResponse
    {
        $data = $request->validated();

        PromoCode::create([
            'code' => $data['code'],
            'type' => $data['type'],
            'value' => (int) $data['value'],
            'max_discount' => $data['max_discount'] ?? null,
            'quota' => $data['quota'] ?? null,
            'per_tenant_limit' => (int) $data['per_tenant_limit'],
            'plan_ids' => ! empty($data['plan_ids']) ? array_map('intval', $data['plan_ids']) : null,
            'starts_at' => $data['starts_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        return redirect()
            ->route('admin.promos.index')
            ->with('success', "Kode promo '{$data['code']}' berhasil dibuat.");
    }

    public function edit(PromoCode $promo): View
    {
        $plans = Plan::orderBy('price')->get();
        $typeOptions = collect(PromoDiscountType::cases())
            ->mapWithKeys(fn (PromoDiscountType $t) => [$t->value => $t->label()])
            ->all();

        return view('admin.promos.edit', compact('promo', 'plans', 'typeOptions'));
    }

    public function update(UpdatePromoCodeRequest $request, PromoCode $promo): RedirectResponse
    {
        $data = $request->validated();

        $promo->update([
            'code' => $data['code'],
            'type' => $data['type'],
            'value' => (int) $data['value'],
            'max_discount' => $data['max_discount'] ?? null,
            'quota' => $data['quota'] ?? null,
            'per_tenant_limit' => (int) $data['per_tenant_limit'],
            'plan_ids' => ! empty($data['plan_ids']) ? array_map('intval', $data['plan_ids']) : null,
            'starts_at' => $data['starts_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        return redirect()
            ->route('admin.promos.index')
            ->with('success', "Kode promo '{$promo->code}' berhasil diperbarui.");
    }

    public function destroy(PromoCode $promo): RedirectResponse
    {
        if ($promo->redemptions()->withoutGlobalScopes()->exists()) {
            return back()->with('error', 'Promo yang sudah pernah dipakai tidak dapat dihapus. Nonaktifkan saja.');
        }

        $code = $promo->code;
        $promo->delete();

        return redirect()
            ->route('admin.promos.index')
            ->with('success', "Kode promo '{$code}' berhasil dihapus.");
    }

    public function export(): BinaryFileResponse
    {
        return Excel::download(
            new PromoRedemptionsExport,
            'laporan-promo-'.now()->format('Ymd-His').'.xlsx'
        );
    }
}

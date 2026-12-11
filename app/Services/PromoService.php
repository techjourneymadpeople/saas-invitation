<?php

namespace App\Services;

use App\Enums\PromoDiscountType;
use App\Enums\PromoRedemptionStatus;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PromoCode;
use App\Models\PromoRedemption;
use App\Models\Tenant;
use RuntimeException;

class PromoService
{
    public const GENERIC_INVALID_MESSAGE = 'Kode promo tidak valid atau tidak dapat digunakan.';

    /**
     * Validasi dan reservasi kuota promo secara atomik (harus dipanggil dalam DB::transaction).
     *
     * @return array{promo: PromoCode, discount: int, final_amount: int, redemption: PromoRedemption}
     */
    public function reserveForOrder(Tenant $tenant, Plan $plan, string $rawCode, Order $order): array
    {
        $normalized = strtoupper(trim($rawCode));
        if ($normalized === '') {
            throw new RuntimeException(self::GENERIC_INVALID_MESSAGE);
        }

        $promo = PromoCode::where('code', $normalized)
            ->lockForUpdate()
            ->first();

        if (! $promo || ! $promo->is_active) {
            throw new RuntimeException(self::GENERIC_INVALID_MESSAGE);
        }

        $now = now();
        if ($promo->starts_at !== null && $promo->starts_at->isAfter($now)) {
            throw new RuntimeException(self::GENERIC_INVALID_MESSAGE);
        }

        if ($promo->expires_at !== null && $promo->expires_at->isBefore($now)) {
            throw new RuntimeException(self::GENERIC_INVALID_MESSAGE);
        }

        $planIds = array_map('intval', $promo->plan_ids ?? []);
        if ($planIds !== [] && ! in_array((int) $plan->id, $planIds, true)) {
            throw new RuntimeException(self::GENERIC_INVALID_MESSAGE);
        }

        if ($promo->quota !== null) {
            // Hitung kuota terpakai lintas tenant (reserved + used) secara eksplisit
            $usedTotal = PromoRedemption::withoutGlobalScopes()
                ->where('promo_id', $promo->id)
                ->whereIn('status', [PromoRedemptionStatus::Reserved->value, PromoRedemptionStatus::Used->value])
                ->count();

            if ($usedTotal >= $promo->quota) {
                throw new RuntimeException(self::GENERIC_INVALID_MESSAGE);
            }
        }

        if ($promo->per_tenant_limit !== null) {
            $usedByTenant = PromoRedemption::withoutGlobalScopes()
                ->where('promo_id', $promo->id)
                ->where('tenant_id', $tenant->id)
                ->whereIn('status', [PromoRedemptionStatus::Reserved->value, PromoRedemptionStatus::Used->value])
                ->count();

            if ($usedByTenant >= $promo->per_tenant_limit) {
                throw new RuntimeException(self::GENERIC_INVALID_MESSAGE);
            }
        }

        $discount = $this->calculateDiscount($promo, (int) $plan->price);
        $finalAmount = max(0, (int) $plan->price - $discount);

        $redemption = PromoRedemption::create([
            'promo_id' => $promo->id,
            'order_id' => $order->id,
            'tenant_id' => $tenant->id,
            'amount' => $discount,
            'status' => PromoRedemptionStatus::Reserved,
        ]);

        return [
            'promo' => $promo,
            'discount' => $discount,
            'final_amount' => $finalAmount,
            'redemption' => $redemption,
        ];
    }

    public function calculateDiscount(PromoCode $promo, int $basePrice): int
    {
        if ($basePrice <= 0) {
            return 0;
        }

        if ($promo->type === PromoDiscountType::Percent) {
            $discount = (int) floor($basePrice * $promo->value / 100);
            if ($promo->max_discount !== null && $promo->max_discount > 0) {
                $discount = min($discount, $promo->max_discount);
            }

            return max(0, min($discount, $basePrice));
        }

        return max(0, min($promo->value, $basePrice));
    }

    public function markUsedForOrder(Order $order): void
    {
        PromoRedemption::withoutGlobalScopes()
            ->where('tenant_id', $order->tenant_id)
            ->where('order_id', $order->id)
            ->where('status', PromoRedemptionStatus::Reserved->value)
            ->update(['status' => PromoRedemptionStatus::Used->value]);
    }

    public function releaseForOrder(Order $order): void
    {
        PromoRedemption::withoutGlobalScopes()
            ->where('tenant_id', $order->tenant_id)
            ->where('order_id', $order->id)
            ->whereIn('status', [PromoRedemptionStatus::Reserved->value, PromoRedemptionStatus::Used->value])
            ->update(['status' => PromoRedemptionStatus::Released->value]);
    }
}

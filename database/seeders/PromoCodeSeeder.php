<?php

namespace Database\Seeders;

use App\Enums\PromoDiscountType;
use App\Models\PromoCode;
use Illuminate\Database\Seeder;

class PromoCodeSeeder extends Seeder
{
    public function run(): void
    {
        // Contoh kode promo hanya untuk lingkungan pengembangan/lokal
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        PromoCode::updateOrCreate(
            ['code' => 'HEMAT20'],
            [
                'type' => PromoDiscountType::Percent,
                'value' => 20,
                'max_discount' => 50000,
                'quota' => 100,
                'per_tenant_limit' => 1,
                'plan_ids' => null,
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addMonths(3),
                'is_active' => true,
            ]
        );

        PromoCode::updateOrCreate(
            ['code' => 'POTONG25K'],
            [
                'type' => PromoDiscountType::Fixed,
                'value' => 25000,
                'max_discount' => null,
                'quota' => 50,
                'per_tenant_limit' => 1,
                'plan_ids' => null,
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addMonths(3),
                'is_active' => true,
            ]
        );
    }
}

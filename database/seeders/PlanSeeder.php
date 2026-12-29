<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'starter-free',
                'name' => 'Gratis (Starter)',
                'price' => 0,
                'duration_days' => 30,
                'limits' => [
                    'max_events' => 1,
                    'max_guests_per_event' => 50,
                    'max_media_mb' => 20,
                    'premium_templates' => false,
                    'qr_checkin' => false,
                    'ai_generations_per_invitation' => 3,
                    'retention_days' => 7,
                ],
                'is_active' => true,
            ],
            [
                'slug' => 'personal',
                'name' => 'Personal',
                'price' => 99000,
                'duration_days' => 90,
                'limits' => [
                    'max_events' => 1,
                    'max_guests_per_event' => 300,
                    'max_media_mb' => 100,
                    'premium_templates' => true,
                    'qr_checkin' => true,
                    'ai_generations_per_invitation' => 20,
                    'retention_days' => 30,
                ],
                'is_active' => true,
            ],
            [
                'slug' => 'wo-pro',
                'name' => 'WO / Pro',
                'price' => 299000,
                'duration_days' => 365,
                'limits' => [
                    'max_events' => 10,
                    'max_guests_per_event' => 1000,
                    'max_media_mb' => 500,
                    'premium_templates' => true,
                    'qr_checkin' => true,
                    'ai_generations_per_invitation' => 100,
                    'retention_days' => 90,
                ],
                'is_active' => true,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(
                ['slug' => $plan['slug']],
                [
                    'name' => $plan['name'],
                    'price' => $plan['price'],
                    'duration_days' => $plan['duration_days'],
                    'limits' => $plan['limits'],
                    'is_active' => $plan['is_active'],
                ]
            );
        }
    }
}

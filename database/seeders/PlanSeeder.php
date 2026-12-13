<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        Plan::updateOrCreate(
            ['slug' => 'monthly'],
            [
                'name' => 'Premium Monthly',
                'price' => 250.00,
                'duration_days' => 30,
                'is_active' => true,
                'features' => [
                    'Ad-free experience',
                    'Unlimited downloads',
                    '1080p Full HD direct streaming',
                    'Premium profile badge',
                ],
            ]
        );

        Plan::updateOrCreate(
            ['slug' => 'annual'],
            [
                'name' => 'Premium Annual',
                'price' => 500.00,
                'duration_days' => 365,
                'is_active' => true,
                'features' => [
                    'Ad-free experience',
                    'Unlimited downloads',
                    '1080p Full HD direct streaming',
                    'Premium profile badge',
                ],
            ]
        );
    }
}
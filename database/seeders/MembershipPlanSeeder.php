<?php

namespace Database\Seeders;

use App\Models\MembershipPlan;
use Illuminate\Database\Seeder;

class MembershipPlanSeeder extends Seeder
{
    /**
     * Seed the default membership plans. Prices and benefits are editable later in the admin panel,
     * so existing plans are never overwritten — only missing benefits are filled in.
     */
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'life', 'code' => 'LM', 'name' => 'Life Member', 'description' => 'One-Time Lifetime Membership Fee',
                'price' => 5000, 'duration_months' => null, 'sort_order' => 1,
                'benefits' => ['Membership for life, no yearly renewal', 'Full alumni directory', 'Register for reunions and events'],
            ],
            [
                'slug' => 'general', 'code' => 'GM', 'name' => 'General Member', 'description' => 'General Membership Fee (For The 3rd Reunion Only)',
                'price' => 1500, 'duration_months' => 12, 'sort_order' => 2,
                'benefits' => ['Full alumni directory', 'Register for reunions and events', 'Renew for BDT 500 a year'],
            ],
            [
                'slug' => 'youth', 'code' => 'YM', 'name' => 'Youth Member', 'description' => 'Registration Fee',
                'price' => 500, 'duration_months' => 12, 'sort_order' => 3,
                'benefits' => ['Members portal and alumni directory', 'Register for reunions and events'],
            ],
            [
                'slug' => 'general-renewal', 'code' => 'GM', 'name' => 'Renew General Membership', 'description' => 'Annual Renewal Fee (BDT 500 Per Year)',
                'price' => 500, 'duration_months' => 12, 'sort_order' => 4, 'is_renewal' => true,
                'benefits' => ['Keeps your general membership active for another year'],
            ],
        ];

        foreach ($plans as $attributes) {
            $plan = MembershipPlan::query()->firstOrCreate(['slug' => $attributes['slug']], $attributes);

            if ($plan->benefits === null) {
                $plan->update(['benefits' => $attributes['benefits']]);
            }
        }
    }
}

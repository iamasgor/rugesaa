<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Plans get a member-number code (LM, GM, YM) and can be renewal-only. The plans are replaced
     * with the association's current ones; the student plan is closed but kept for old records.
     */
    public function up(): void
    {
        Schema::table('membership_plans', function (Blueprint $table) {
            $table->string('code', 4)->nullable()->after('slug');
            $table->boolean('is_renewal')->default(false)->after('is_active');
        });

        // Fresh installs (and the test database) get their plans from MembershipPlanSeeder.
        if (DB::table('membership_plans')->doesntExist()) {
            return;
        }

        $now = now();
        $plans = [
            'life' => ['name' => 'Life Member', 'code' => 'LM', 'description' => 'One-Time Lifetime Membership Fee', 'price' => 5000, 'duration_months' => null, 'is_renewal' => false, 'sort_order' => 1],
            'general' => ['name' => 'General Member', 'code' => 'GM', 'description' => 'General Membership Fee (For The 3rd Reunion Only)', 'price' => 1500, 'duration_months' => 12, 'is_renewal' => false, 'sort_order' => 2],
            'youth' => ['name' => 'Youth Member', 'code' => 'YM', 'description' => 'Registration Fee', 'price' => 500, 'duration_months' => 12, 'is_renewal' => false, 'sort_order' => 3],
            'general-renewal' => ['name' => 'Renew General Membership', 'code' => 'GM', 'description' => 'Annual Renewal Fee (BDT 500 Per Year)', 'price' => 500, 'duration_months' => 12, 'is_renewal' => true, 'sort_order' => 4],
        ];

        foreach ($plans as $slug => $attributes) {
            $attributes += ['is_active' => true, 'updated_at' => $now];

            if (DB::table('membership_plans')->where('slug', $slug)->exists()) {
                DB::table('membership_plans')->where('slug', $slug)->update($attributes);
            } else {
                DB::table('membership_plans')->insert($attributes + ['slug' => $slug, 'created_at' => $now]);
            }
        }

        DB::table('membership_plans')->where('slug', 'student')->update(['is_active' => false, 'updated_at' => $now]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('membership_plans', function (Blueprint $table) {
            $table->dropColumn(['code', 'is_renewal']);
        });
    }
};

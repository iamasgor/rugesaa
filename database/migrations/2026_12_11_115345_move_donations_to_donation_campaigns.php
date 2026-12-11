<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The campaigns that used to be fixed in code, keyed by the value stored on donations.
     *
     * @var array<string, array{name: string, description: string}>
     */
    private const array FORMER_FUNDS = [
        'scholarship' => ['name' => 'Student scholarship fund', 'description' => 'Tuition and living support for students in need'],
        'field_research' => ['name' => 'Field research fund', 'description' => 'Travel, equipment and lodging for fieldwork'],
        'labs' => ['name' => 'Labs & campus fund', 'description' => 'GIS workstations, map library and facilities'],
    ];

    /**
     * Campaigns are now managed by admins. The former fixed funds become campaigns and every
     * donation points at its campaign instead of storing the fund's code.
     */
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->foreignId('donation_campaign_id')->nullable()->after('user_id')->constrained()->restrictOnDelete();
        });

        $sortOrder = 0;

        foreach (self::FORMER_FUNDS as $fund => $campaign) {
            $campaignId = DB::table('donation_campaigns')->insertGetId([
                ...$campaign,
                'is_active' => true,
                'sort_order' => ++$sortOrder,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('donations')->where('fund', $fund)->update(['donation_campaign_id' => $campaignId]);
        }

        Schema::table('donations', function (Blueprint $table) {
            $table->dropIndex(['fund']);
            $table->dropColumn('fund');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->string('fund')->default('scholarship')->index()->after('user_id');
        });

        foreach (self::FORMER_FUNDS as $fund => $campaign) {
            $campaignId = DB::table('donation_campaigns')->where('name', $campaign['name'])->value('id');

            DB::table('donations')->where('donation_campaign_id', $campaignId)->update(['fund' => $fund]);
        }

        Schema::table('donations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('donation_campaign_id');
        });

        DB::table('donation_campaigns')->delete();
    }
};

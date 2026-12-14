<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Student ID, specialization, sector and city are no longer collected or shown anywhere.
     */
    public function up(): void
    {
        Schema::table('member_profiles', function (Blueprint $table) {
            $table->dropIndex(['specialization']);
            $table->dropIndex(['sector']);
        });

        Schema::table('member_profiles', function (Blueprint $table) {
            $table->dropColumn(['student_id', 'specialization', 'sector', 'location']);
        });
    }

    /**
     * Restore the columns empty; the dropped values cannot be recovered.
     */
    public function down(): void
    {
        Schema::table('member_profiles', function (Blueprint $table) {
            $table->string('student_id', 50)->nullable()->after('batch');
            $table->string('specialization')->nullable()->index()->after('hall');
            $table->string('sector')->nullable()->index()->after('organization');
            $table->string('location')->nullable()->after('sector');
        });
    }
};

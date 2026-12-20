<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per attempt at a queued job (emails, SMS and other background work), kept for 30 days.
     */
    public function up(): void
    {
        Schema::create('queue_job_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('job_uuid')->nullable()->index();
            $table->string('name');
            $table->string('connection', 50);
            $table->string('queue', 100);
            $table->unsignedSmallInteger('attempt')->default(1);
            $table->string('status', 20)->index();
            $table->text('exception')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('queue_job_logs');
    }
};

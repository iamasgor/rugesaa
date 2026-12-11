<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Donations can now be paid by bank (with a slip or transaction ID) as well as online, and
     * every donation is added to the fund only after an admin verifies it. Email becomes optional.
     */
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('degree')->nullable()->after('phone');
            $table->unsignedSmallInteger('passing_year')->nullable()->after('degree');
            $table->string('payment_method', 30)->default('online')->after('amount');
            $table->string('bank_name')->nullable();
            $table->string('bank_account_number', 60)->nullable();
            $table->string('bank_branch_name')->nullable();
            $table->date('payment_date')->nullable();
            $table->string('payment_slip_path')->nullable();
            $table->string('transaction_id', 100)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('awaiting_payment')->index();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('rejection_reason', 500)->nullable();
        });

        // Online gifts already received were receipted at the time; count them as verified.
        DB::table('donations')->whereNotNull('paid_at')->update(['status' => 'verified', 'verified_at' => DB::raw('paid_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn([
                'degree', 'passing_year', 'payment_method', 'bank_name', 'bank_account_number', 'bank_branch_name',
                'payment_date', 'payment_slip_path', 'transaction_id', 'notes', 'status', 'verified_at', 'rejection_reason',
            ]);
        });
    }
};

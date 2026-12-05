<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Limited-quota vouchers (first come, first served).
 *
 * - vouchers.claimed_count is incremented with a conditional UPDATE
 *   (claimed_count < quota) so the quota can never be oversold.
 * - voucher_claims has UNIQUE(voucher_id, customer_id): one claim per customer per voucher.
 * - A claim on a stock-tracked product books one unit until it is used or expires.
 *   Booked units are computed from active claims, so no counter can drift.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('product_id')->nullable()->constrained('products')->restrictOnDelete();
            $table->string('discount_type', 10);
            $table->decimal('discount_value', 12, 2);
            $table->unsignedInteger('quota');
            $table->unsignedInteger('claimed_count')->default(0);
            $table->timestamp('claim_start_at');
            $table->timestamp('claim_end_at');
            $table->unsignedSmallInteger('valid_days')->default(7);
            $table->timestamp('valid_until');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'claim_start_at', 'claim_end_at']);
        });

        Schema::create('voucher_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('vouchers')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('status', 10)->default('claimed');
            $table->timestamp('claimed_at');
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->timestamps();

            $table->unique(['voucher_id', 'customer_id']);
            $table->index(['status', 'expires_at']);
        });

        Schema::table('payment_items', function (Blueprint $table) {
            $table->foreignId('voucher_claim_id')->nullable()->constrained('voucher_claims')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payment_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('voucher_claim_id');
        });
        Schema::dropIfExists('voucher_claims');
        Schema::dropIfExists('vouchers');
    }
};

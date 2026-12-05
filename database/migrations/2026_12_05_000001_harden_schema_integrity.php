<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Protects financial history and adds audit columns.
 *
 * - Foreign keys that pointed at master data (customers, products, categories)
 *   used cascadeOnDelete, so deleting a customer silently erased their payments.
 *   They now restrict deletion; master data is soft-deleted instead.
 * - Adds who-did-what columns (cashier, cancelling admin, visit recorder).
 * - Adds indexes for the queries the dashboard and history pages run.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            // Laravel's enum() on PostgreSQL is a varchar + CHECK constraint;
            // changing the column type keeps the constraint, so drop it explicitly.
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
        }

        Schema::table('users', function (Blueprint $table) {
            // Enum -> string so new roles (customer) do not need a schema change;
            // allowed values are enforced by App\Enums\UserRole.
            $table->string('role', 20)->default('staff')->change();
        });

        Schema::table('product_categories', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->foreign('category_id')->references('id')->on('product_categories')->restrictOnDelete();
        });
        Schema::table('products', function (Blueprint $table) {
            $table->softDeletes();
            $table->index(['type', 'is_active']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('address')->nullable()->change();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->softDeletes();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->foreign('customer_id')->references('id')->on('customers')->restrictOnDelete();
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('customer_id')->constrained('users')->nullOnDelete();
            $table->decimal('subtotal_amount', 12, 2)->default(0)->after('method');
            $table->decimal('discount_amount', 12, 2)->default(0)->after('subtotal_amount');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason')->nullable();
            $table->index(['status', 'paid_at']);
        });

        Schema::table('payment_items', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
        });
        Schema::table('payment_items', function (Blueprint $table) {
            $table->decimal('discount_amount', 12, 2)->default(0)->after('price');
        });

        Schema::table('memberships', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropForeign(['product_id']);
            $table->foreign('customer_id')->references('id')->on('customers')->restrictOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
        });
        Schema::table('memberships', function (Blueprint $table) {
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->index(['customer_id', 'status', 'end_date']);
        });

        Schema::table('visits', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropForeign(['membership_id']);
            $table->foreign('customer_id')->references('id')->on('customers')->restrictOnDelete();
            $table->foreign('membership_id')->references('id')->on('memberships')->restrictOnDelete();
        });
        Schema::table('visits', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->index('check_in_time');
        });

        // One row per day; incremented under a row lock so concurrent
        // cashiers never receive the same invoice number.
        Schema::create('invoice_sequences', function (Blueprint $table) {
            $table->string('date', 8)->primary();
            $table->unsignedInteger('last_number')->default(0);
        });
    }

    public function down(): void
    {
        // users.role stays a string column: converting back to an enum would
        // fail as soon as a 'customer' row exists.
        Schema::dropIfExists('invoice_sequences');

        Schema::table('visits', function (Blueprint $table) {
            $table->dropIndex(['check_in_time']);
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::table('visits', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropForeign(['membership_id']);
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
            $table->foreign('membership_id')->references('id')->on('memberships')->cascadeOnDelete();
        });

        Schema::table('memberships', function (Blueprint $table) {
            $table->dropIndex(['customer_id', 'status', 'end_date']);
            $table->dropConstrainedForeignId('payment_id');
        });
        Schema::table('memberships', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropForeign(['product_id']);
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });

        Schema::table('payment_items', function (Blueprint $table) {
            $table->dropColumn('discount_amount');
        });
        Schema::table('payment_items', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['status', 'paid_at']);
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['subtotal_amount', 'discount_amount', 'cancelled_at', 'cancel_reason']);
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropUnique(['user_id']);
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['type', 'is_active']);
            $table->dropSoftDeletes();
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->foreign('category_id')->references('id')->on('product_categories')->cascadeOnDelete();
        });

        Schema::table('product_categories', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};

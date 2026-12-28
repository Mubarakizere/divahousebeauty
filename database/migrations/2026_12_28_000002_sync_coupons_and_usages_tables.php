<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ensure coupons and coupon_usages tables match application models across MySQL and SQLite.
     */
    public function up(): void
    {
        if (Schema::hasTable('coupons')) {
            if (DB::getDriverName() === 'sqlite' && !Schema::hasColumn('coupons', 'min_order_amount')) {
                Schema::disableForeignKeyConstraints();
                Schema::dropIfExists('coupons_migration_tmp');
                Schema::create('coupons_migration_tmp', function (Blueprint $table) {
                    $table->id();
                    $table->string('code')->unique();
                    $table->string('type', 30)->default('percentage');
                    $table->decimal('value', 10, 2)->default(0);
                    $table->decimal('min_order_amount', 10, 2)->nullable();
                    $table->decimal('max_discount', 10, 2)->nullable();
                    $table->integer('usage_limit')->nullable();
                    $table->integer('usage_limit_per_user')->default(1);
                    $table->integer('times_used')->default(0);
                    $table->timestamp('starts_at')->nullable();
                    $table->timestamp('expires_at')->nullable();
                    $table->boolean('is_active')->default(true);
                    $table->text('description')->nullable();
                    $table->timestamps();
                });

                DB::statement(
                    'INSERT INTO coupons_migration_tmp (id, code, type, value, min_order_amount, usage_limit, times_used, starts_at, expires_at, is_active, created_at, updated_at)
                     SELECT id, code, type, value, min_purchase, usage_limit, used_count, valid_from, valid_until, is_active, created_at, updated_at FROM coupons'
                );

                Schema::drop('coupons');
                Schema::rename('coupons_migration_tmp', 'coupons');
                Schema::enableForeignKeyConstraints();
            } else {
                Schema::table('coupons', function (Blueprint $table) {
                    if (!Schema::hasColumn('coupons', 'min_order_amount')) {
                        $table->decimal('min_order_amount', 10, 2)->nullable()->after('value');
                    }
                    if (!Schema::hasColumn('coupons', 'max_discount')) {
                        $table->decimal('max_discount', 10, 2)->nullable()->after('min_order_amount');
                    }
                    if (!Schema::hasColumn('coupons', 'usage_limit_per_user')) {
                        $table->integer('usage_limit_per_user')->default(1)->after('usage_limit');
                    }
                    if (!Schema::hasColumn('coupons', 'times_used')) {
                        $table->integer('times_used')->default(0)->after('usage_limit_per_user');
                    }
                    if (!Schema::hasColumn('coupons', 'starts_at')) {
                        $table->timestamp('starts_at')->nullable()->after('times_used');
                    }
                    if (!Schema::hasColumn('coupons', 'expires_at')) {
                        $table->timestamp('expires_at')->nullable()->after('starts_at');
                    }
                    if (!Schema::hasColumn('coupons', 'description')) {
                        $table->text('description')->nullable()->after('is_active');
                    }
                });
            }
        }

        if (Schema::hasTable('coupon_usages')) {
            Schema::table('coupon_usages', function (Blueprint $table) {
                if (!Schema::hasColumn('coupon_usages', 'coupon_id')) {
                    $table->foreignId('coupon_id')->nullable()->constrained()->cascadeOnDelete();
                }
                if (!Schema::hasColumn('coupon_usages', 'user_id')) {
                    $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                }
                if (!Schema::hasColumn('coupon_usages', 'order_id')) {
                    $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
                }
                if (!Schema::hasColumn('coupon_usages', 'discount_amount')) {
                    $table->decimal('discount_amount', 10, 2)->default(0);
                }
            });
        }
    }

    public function down(): void
    {
        // Non-destructive sync migration
    }
};

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class Coupon extends Model
{
    protected static bool $schemaEnsured = false;
    protected $fillable = [
        'code',
        'type',
        'value',
        'min_order_amount',
        'max_discount',
        'usage_limit',
        'usage_limit_per_user',
        'starts_at',
        'expires_at',
        'is_active',
        'description',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_order_amount' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Automatically uppercase code when setting
     */
    public function setCodeAttribute($value)
    {
        $this->attributes['code'] = strtoupper($value);
    }

    /**
     * Check if coupon is valid for use
     */
    public function isValid(?int $userId = null, float $orderTotal = 0): bool
    {
        // Check active status
        if (!$this->is_active) {
            return false;
        }

        // Check start date
        if ($this->starts_at && now()->lt($this->starts_at)) {
            return false;
        }

        // Check expiration
        if ($this->expires_at && now()->gt($this->expires_at)) {
            return false;
        }

        // Check global usage limit
        if ($this->usage_limit && $this->times_used >= $this->usage_limit) {
            return false;
        }

        // Check per-user usage limit
        if ($userId) {
            $userUsage = $this->usages()->where('user_id', $userId)->count();
            if ($userUsage >= $this->usage_limit_per_user) {
                return false;
            }
        }

        // Check minimum order amount
        if ($this->min_order_amount && $orderTotal < $this->min_order_amount) {
            return false;
        }

        return true;
    }

    /**
     * Calculate discount for given order total
     */
    public function calculateDiscount(float $orderTotal): float
    {
        if (!$this->isValid(auth()->id(), $orderTotal)) {
            return 0;
        }

        $discount = 0;

        switch ($this->type) {
            case 'percentage':
                $discount = ($orderTotal * $this->value) / 100;
                break;
            
            case 'fixed':
                $discount = min($this->value, $orderTotal);
                break;
            
            case 'free_shipping':
                // Can be extended to get shipping cost from config
                $discount = 0;
                break;
        }

        // Apply maximum discount cap
        if ($this->max_discount) {
            $discount = min($discount, $this->max_discount);
        }

        return round($discount, 2);
    }

    /**
     * Get formatted discount display
     */
    public function getDiscountDisplayAttribute(): string
    {
        return match($this->type) {
            'percentage' => $this->value . '% OFF',
            'fixed' => number_format($this->value, 0) . ' RWF OFF',
            'free_shipping' => 'FREE SHIPPING',
            default => ''
        };
    }

    /**
     * Get status badge
     */
    public function getStatusBadgeAttribute(): string
    {
        if (!$this->is_active) {
            return '<span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800">Inactive</span>';
        }

        if ($this->expires_at && now()->gt($this->expires_at)) {
            return '<span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">Expired</span>';
        }

        if ($this->usage_limit && $this->times_used >= $this->usage_limit) {
            return '<span class="px-2 py-1 text-xs rounded-full bg-orange-100 text-orange-800">Used Up</span>';
        }

        return '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Active</span>';
    }

    /**
     * Relationship: coupon usages
     */
    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    /**
     * Check whether coupon_usages has coupon_id tracking column.
     */
    public static function hasUsageTracking(): bool
    {
        try {
            return Schema::hasTable('coupon_usages') && Schema::hasColumn('coupon_usages', 'coupon_id');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Ensure coupons and coupon_usages have all columns required by the app
     * when deployments push files without running artisan migrate.
     */
    public static function ensureSchema(bool $force = false): void
    {
        if (static::$schemaEnsured && !$force) {
            return;
        }

        static::$schemaEnsured = true;

        try {
            if (Schema::hasTable('coupons')) {
                $missingMinOrder  = !Schema::hasColumn('coupons', 'min_order_amount');
                $missingMaxDisc   = !Schema::hasColumn('coupons', 'max_discount');
                $missingPerUser   = !Schema::hasColumn('coupons', 'usage_limit_per_user');
                $missingTimesUsed = !Schema::hasColumn('coupons', 'times_used');
                $missingStartsAt  = !Schema::hasColumn('coupons', 'starts_at');
                $missingExpiresAt = !Schema::hasColumn('coupons', 'expires_at');
                $missingDesc      = !Schema::hasColumn('coupons', 'description');

                Schema::table('coupons', function (Blueprint $table) use (
                    $missingMinOrder,
                    $missingMaxDisc,
                    $missingPerUser,
                    $missingTimesUsed,
                    $missingStartsAt,
                    $missingExpiresAt,
                    $missingDesc
                ) {
                    if ($missingMinOrder) {
                        $table->decimal('min_order_amount', 10, 2)->nullable();
                    }
                    if ($missingMaxDisc) {
                        $table->decimal('max_discount', 10, 2)->nullable();
                    }
                    if ($missingPerUser) {
                        $table->integer('usage_limit_per_user')->default(1);
                    }
                    if ($missingTimesUsed) {
                        $table->integer('times_used')->default(0);
                    }
                    if ($missingStartsAt) {
                        $table->timestamp('starts_at')->nullable();
                    }
                    if ($missingExpiresAt) {
                        $table->timestamp('expires_at')->nullable();
                    }
                    if ($missingDesc) {
                        $table->text('description')->nullable();
                    }
                });

                if ($missingMinOrder && Schema::hasColumn('coupons', 'min_purchase')) {
                    DB::statement('UPDATE coupons SET min_order_amount = min_purchase WHERE min_order_amount IS NULL AND min_purchase IS NOT NULL');
                }
                if ($missingTimesUsed && Schema::hasColumn('coupons', 'used_count')) {
                    DB::statement('UPDATE coupons SET times_used = COALESCE(used_count, 0) WHERE used_count IS NOT NULL');
                }
                if ($missingStartsAt && Schema::hasColumn('coupons', 'valid_from')) {
                    DB::statement('UPDATE coupons SET starts_at = valid_from WHERE starts_at IS NULL AND valid_from IS NOT NULL');
                }
                if ($missingExpiresAt && Schema::hasColumn('coupons', 'valid_until')) {
                    DB::statement('UPDATE coupons SET expires_at = valid_until WHERE expires_at IS NULL AND valid_until IS NOT NULL');
                }

                // Ensure MySQL enum('percentage', 'fixed') also accepts 'free_shipping'
                if (DB::getDriverName() === 'mysql') {
                    try {
                        $col = DB::selectOne("SHOW COLUMNS FROM `coupons` WHERE Field = 'type'");
                        if ($col && isset($col->Type) && stripos((string) $col->Type, 'enum(') !== false && stripos((string) $col->Type, 'free_shipping') === false) {
                            DB::statement("ALTER TABLE `coupons` MODIFY COLUMN `type` VARCHAR(30) NOT NULL DEFAULT 'percentage'");
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Coupon type column alter skipped: ' . $e->getMessage());
                    }
                }
            }

            if (Schema::hasTable('coupon_usages')) {
                Schema::table('coupon_usages', function (Blueprint $table) {
                    if (!Schema::hasColumn('coupon_usages', 'coupon_id')) {
                        $table->unsignedBigInteger('coupon_id')->nullable()->index();
                    }
                    if (!Schema::hasColumn('coupon_usages', 'user_id')) {
                        $table->unsignedBigInteger('user_id')->nullable()->index();
                    }
                    if (!Schema::hasColumn('coupon_usages', 'order_id')) {
                        $table->unsignedBigInteger('order_id')->nullable()->index();
                    }
                    if (!Schema::hasColumn('coupon_usages', 'discount_amount')) {
                        $table->decimal('discount_amount', 10, 2)->default(0);
                    }
                });
            }
        } catch (\Throwable $e) {
            Log::warning('Coupon schema self-check failed: ' . $e->getMessage());
        }
    }
}

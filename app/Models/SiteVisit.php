<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class SiteVisit extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'visitor_id',
        'session_id',
        'user_id',
        'ip_hash',
        'path',
        'route_name',
        'page_type',
        'product_id',
        'category_id',
        'referrer',
        'referrer_domain',
        'device_type',
        'browser',
        'os',
        'is_bot',
        'created_at',
    ];

    protected $casts = [
        'is_bot' => 'boolean',
        'created_at' => 'datetime',
    ];

    public static function tableExists(): bool
    {
        try {
            return Schema::hasTable('site_visits');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function ensureTable(): void
    {
        if (Schema::hasTable('site_visits')) {
            return;
        }

        Schema::create('site_visits', function (Blueprint $table) {
            $table->id();
            $table->string('visitor_id', 64)->index();
            $table->string('session_id', 100)->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('ip_hash', 64)->nullable()->index();
            $table->string('path', 500)->index();
            $table->string('route_name', 120)->nullable()->index();
            $table->string('page_type', 40)->default('other')->index();
            $table->unsignedBigInteger('product_id')->nullable()->index();
            $table->unsignedBigInteger('category_id')->nullable()->index();
            $table->string('referrer', 500)->nullable();
            $table->string('referrer_domain', 150)->nullable()->index();
            $table->string('device_type', 20)->default('desktop')->index();
            $table->string('browser', 40)->default('Other');
            $table->string('os', 40)->default('Other');
            $table->boolean('is_bot')->default(false)->index();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeHuman($query)
    {
        return $query->where('is_bot', false);
    }
}

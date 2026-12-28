<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class WalletWithdrawal extends Model
{
    protected $fillable = [
        'user_id',
        'request_id',
        'disbursement_id',
        'disbursement_ref',
        'currency',
        'amount',
        'expected_fee_amount',
        'total_deducted',
        'destination_provider',
        'phone_number',
        'note',
        'status',
        'http_status',
        'error_message',
        'raw_response',
        'webhook_payload',
        'settled_at',
    ];

    protected $casts = [
        'amount'              => 'integer',
        'expected_fee_amount' => 'integer',
        'total_deducted'      => 'integer',
        'http_status'         => 'integer',
        'raw_response'        => 'array',
        'webhook_payload'     => 'array',
        'settled_at'          => 'datetime',
    ];

    /**
     * Ensure table exists even when deployment skips running artisan migrate.
     */
    public static function ensureTable(): void
    {
        if (Schema::hasTable('wallet_withdrawals')) {
            return;
        }

        Schema::create('wallet_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->uuid('request_id')->unique();
            $table->unsignedBigInteger('disbursement_id')->nullable()->index();
            $table->string('disbursement_ref', 120)->nullable()->unique();
            $table->string('currency', 10)->default('RWF');
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('expected_fee_amount')->default(0);
            $table->unsignedBigInteger('total_deducted')->default(0);
            $table->string('destination_provider', 32)->nullable()->index();
            $table->string('phone_number', 60);
            $table->string('note', 255)->nullable();
            $table->string('status', 40)->default('INITIATED')->index();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('error_message')->nullable();
            $table->json('raw_response')->nullable();
            $table->json('webhook_payload')->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isRetryable(): bool
    {
        return in_array($this->status, ['INITIATED', 'NEEDS_RETRY'], true);
    }

    public function isFinal(): bool
    {
        return in_array($this->status, ['SUCCESS', 'COMPLETED', 'FAILED', 'REJECTED'], true);
    }
}

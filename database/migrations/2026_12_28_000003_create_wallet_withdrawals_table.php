<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('wallet_withdrawals')) {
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
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_withdrawals');
    }
};

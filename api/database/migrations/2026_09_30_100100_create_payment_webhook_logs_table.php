<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20)->default('cinetpay');
            $table->string('provider_reference', 64)->nullable()->index();
            $table->unsignedBigInteger('payment_id')->nullable()->index();
            $table->boolean('signature_valid')->default(false);
            $table->boolean('token_present')->default(false);
            // accepted | rejected_signature | unknown_payment | ignored_duplicate
            $table->string('outcome', 32)->index();
            $table->string('ip', 45)->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_logs');
    }
};

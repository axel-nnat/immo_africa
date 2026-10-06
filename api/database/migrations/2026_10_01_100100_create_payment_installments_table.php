<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('installment_plan_id')->constrained('installment_plans')->cascadeOnDelete();
            $table->unsignedTinyInteger('sequence');
            $table->unsignedBigInteger('amount');
            $table->date('due_on');
            // Pénalité unique, figée une fois appliquée (décision 0031).
            $table->unsignedBigInteger('penalty_amount')->default(0);
            $table->timestamp('penalty_applied_at')->nullable();
            // pending | paid
            $table->string('status', 20)->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['installment_plan_id', 'sequence']);
            $table->index(['status', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_installments');
    }
};

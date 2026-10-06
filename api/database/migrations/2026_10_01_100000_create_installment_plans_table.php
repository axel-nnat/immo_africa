<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installment_plans', function (Blueprint $table) {
            $table->id();
            // Ce que l'on paie : un bail, une candidature… (polymorphe, comme payments).
            $table->string('payable_type');
            $table->unsignedBigInteger('payable_id');
            $table->unsignedBigInteger('payer_id')->index();
            $table->string('purpose', 32);
            $table->unsignedBigInteger('total_amount');
            $table->unsignedTinyInteger('installments_count');
            // active | completed | cancelled
            $table->string('status', 20)->default('active')->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['payable_type', 'payable_id', 'purpose'], 'installment_plans_payable_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installment_plans');
    }
};

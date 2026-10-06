<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agent_id')->index();
            // La transaction qui génère la commission (échéancier, bail, réservation…) : une commission par source.
            $table->string('source_type');
            $table->unsignedBigInteger('source_id');
            $table->unsignedBigInteger('base_amount');
            // Taux en points de base (400 = 4 %).
            $table->unsignedSmallInteger('rate_basis_points');
            $table->unsignedBigInteger('amount');
            // agent | platform — figé à la création.
            $table->string('beneficiary', 16);
            // accrued | released | paid_out | cancelled
            $table->string('status', 20)->default('accrued');
            $table->timestamp('released_at')->nullable();
            $table->timestamp('paid_out_at')->nullable();
            $table->string('payout_reference', 64)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 190)->nullable();
            $table->timestamps();

            $table->unique(['source_type', 'source_id'], 'commissions_source_unique');
            $table->index(['agent_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commissions');
    }
};

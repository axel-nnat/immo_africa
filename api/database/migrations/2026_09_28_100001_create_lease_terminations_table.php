<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Étape 5, Lot 5C — Tome II §3.7 (fin de bail).
     * Table neuve. Un seul processus de résiliation actif par bail
     * (unique sur lease_id) — un nouveau bail (nouvelle candidature)
     * créerait un nouveau `Lease`, pas une réutilisation de celui-ci.
     */
    public function up(): void
    {
        Schema::create('lease_terminations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lease_id')->unique()->constrained('leases')->cascadeOnDelete();

            $table->string('initiated_by'); // 'tenant' | 'landlord'
            $table->timestamp('notice_given_at');
            $table->date('effective_date'); // notice_given_at + préavis (30j locataire / 90j propriétaire)

            $table->json('move_out_photos')->nullable(); // [{url, taken_at}, ...]
            $table->timestamp('move_out_inspected_at')->nullable();

            $table->unsignedBigInteger('deposit_deduction_amount')->default(0);
            $table->text('deduction_reason')->nullable();

            $table->string('deposit_return_status')->default('pending'); // pending | returned | disputed
            $table->timestamp('deposit_returned_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lease_terminations');
    }
};

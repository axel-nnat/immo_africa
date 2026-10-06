<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Étape 5, Lot 5C — Tome II §3.6 (gestion mensuelle).
     * Table neuve, aucun conflit avec l'existant.
     * `status` : colonne string + enum PHP casté (même pattern que
     * `applications.status`, `leases.status` — Décision 0028).
     */
    public function up(): void
    {
        Schema::create('rent_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lease_id')->constrained('leases')->cascadeOnDelete();

            $table->unsignedSmallInteger('month_number'); // 1..duration_months
            $table->date('due_date');
            $table->unsignedBigInteger('rent_amount');
            $table->unsignedBigInteger('charges_amount')->nullable();

            $table->string('status')->default('due');
            $table->timestamp('paid_at')->nullable();
            $table->string('quittance_pdf_path')->nullable();

            $table->timestamp('reminder_sent_at')->nullable();  // rappel J-3
            $table->timestamp('late_alert_sent_at')->nullable(); // alerte J+5

            $table->timestamps();

            $table->unique(['lease_id', 'month_number']);
            $table->index(['status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rent_payments');
    }
};

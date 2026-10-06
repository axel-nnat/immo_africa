<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Étape 5, Lot 5B — Tome II §3.5 (bail + séquestre).
     *
     * Table entièrement neuve — aucun risque de conflit avec l'existant.
     *
     * `status`, `deposit_status`, `first_rent_status` : colonnes string
     * (pas d'enum MySQL natif), casté côté PHP via des enums string-backed
     * — même pattern que `applications.status` (Décision 0028, Lot 5A).
     *
     * Le séquestre est un modèle d'état seulement : deposit_status /
     * first_rent_status + horodatages, pas de table de ledger séparée et
     * pas de lien vers `payments` (schéma non confirmé, Étape 6 s'en
     * chargera). "held" ne repose sur aucune transaction réelle avant
     * l'intégration CinetPay.
     */
    public function up(): void
    {
        Schema::create('leases', function (Blueprint $table) {
            $table->id();

            // Nullable + unique : autorise au plus un bail par candidature,
            // mais n'impose pas qu'un bail remonte toujours à une
            // candidature (utile pour les tests et un futur cas admin).
            $table->foreignId('application_id')->nullable()->unique()
                ->constrained('applications')->nullOnDelete();

            $table->foreignId('listing_id')->constrained('listings')->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('landlord_id')->constrained('users')->restrictOnDelete();

            // Termes financiers (Tome II §3.5), copiés de l'annonce au
            // moment de la signature — pas une référence dynamique, pour
            // qu'un bail signé ne bouge plus si le propriétaire change son
            // prix ensuite.
            $table->unsignedBigInteger('monthly_rent');
            $table->unsignedBigInteger('monthly_charges')->nullable();
            $table->unsignedBigInteger('deposit_amount');

            $table->date('starts_at');
            $table->unsignedSmallInteger('duration_months')->default(12); // Tome II §3.5 : un an renouvelable
            $table->date('ends_at');

            $table->string('pdf_path')->nullable(); // rempli juste après génération
            $table->timestamp('signed_at');

            // Séquestre — modèle d'état seulement (Étape 6 = intégration réelle)
            $table->string('deposit_status')->default('pending');
            $table->timestamp('deposit_received_at')->nullable();
            $table->timestamp('deposit_released_at')->nullable();

            $table->string('first_rent_status')->default('pending');
            $table->timestamp('first_rent_received_at')->nullable();
            $table->timestamp('keys_handed_over_at')->nullable();
            $table->timestamp('first_rent_released_at')->nullable();

            // Cycle de vie du bail
            $table->string('status')->default('active');
            $table->unsignedSmallInteger('tenant_notice_days')->default(30);   // Tome II §3.7
            $table->unsignedSmallInteger('landlord_notice_days')->default(90); // Tome II §3.7

            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['landlord_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leases');
    }
};

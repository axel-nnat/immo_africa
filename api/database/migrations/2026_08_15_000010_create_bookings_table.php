<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Réservations courte durée, classe Évènement (Tome II, section 3.8).
 * `status` en chaîne libre pour la même raison que sur `applications` — voir
 * commentaire de la migration précédente et docs/decisions/0002, point 6.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained('listings')->restrictOnDelete();
            $table->foreignId('seeker_id')->constrained('users')->restrictOnDelete();

            $table->string('status')->default('requested')->index(); // machine à états réelle : Étape 7
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->unsignedInteger('guests_count')->nullable();

            $table->string('qr_code_token')->nullable()->unique(); // identifiant vérifiable côté serveur, pas un texte libre
            $table->timestamp('owner_responded_at')->nullable(); // pour le job d'auto-refus sous 24h (3.8)
            $table->timestamp('mutual_review_completed_at')->nullable();

            $table->timestamps();

            $table->index(['listing_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};

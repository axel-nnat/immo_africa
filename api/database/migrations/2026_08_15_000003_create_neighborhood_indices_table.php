<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NOUVELLE TABLE (absente des onze nommées explicitement au Tome III 5.1).
 * Indice de Développement des Quartiers (Tome III 3.4) : infrastructures,
 * sécurité, dynamisme économique, évolution des prix. Le calcul réel arrive
 * à l'Étape 11 (V1, 3.6 : suppose un historique suffisant) — cette table
 * pose juste la structure de données dès maintenant.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('neighborhood_indices', function (Blueprint $table) {
            $table->id();
            $table->string('city');
            $table->string('neighborhood');

            // Composantes (0-100 chacune), moyenne pondérée -> index_value.
            $table->decimal('infrastructure_score', 5, 2)->nullable();
            $table->decimal('security_score', 5, 2)->nullable();
            $table->decimal('economic_dynamism_score', 5, 2)->nullable();
            $table->decimal('price_evolution_score', 5, 2)->nullable();
            $table->decimal('index_value', 5, 2)->nullable(); // l'indice /100 affiché

            // Nombre d'annonces ayant servi au calcul — distingue un indice fiable
            // d'un indice encore trop peu alimenté pour être publié (3.6).
            $table->unsignedInteger('listings_sample_size')->default(0);

            $table->timestamp('computed_at')->nullable();
            $table->timestamps();

            $table->unique(['city', 'neighborhood']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('neighborhood_indices');
    }
};

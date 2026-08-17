<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inspection immobilière (Tome II, chapitre 2) : 6 catégories pondérées,
 * 47 critères -> Indice ImmoAfrica /100 (moyenne pondérée).
 *
 * `category_scores` reste en JSON à ce stade : la structure exacte des 47
 * critères par catégorie est formalisée à l'Étape 2 (et pourra migrer vers
 * une table enfant normalisée à ce moment-là si besoin). Ne pas figer
 * davantage ici serait anticiper une conception qui n'est pas encore faite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained('listings')->cascadeOnDelete();
            // Les "inspecteurs certifiés" (Tome II 2.5) ne sont pas un 5e rôle distinct
            // des 4 listés en 1.2 — gérés comme un sous-ensemble d'utilisateurs admin
            // habilités, à affiner à l'Étape 2.
            $table->foreignId('inspector_id')->constrained('users')->restrictOnDelete();

            // 6 catégories (2.2) : emplacement_quartier 20%, securite_surveillance 18%,
            // etat_batiment 20%, equipements_services 22%, environnement_cadre_vie 10%,
            // accessibilite_transport 10%. Structure exacte des critères : Étape 2.
            $table->json('category_scores');
            $table->json('weighted_scores')->nullable(); // contribution pondérée par catégorie, une fois calculée
            $table->decimal('final_index', 5, 2)->nullable(); // l'Indice ImmoAfrica /100

            $table->json('risk_flags')->nullable();
            $table->timestamp('inspected_at')->nullable();

            $table->timestamps();

            $table->index('listing_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_evaluations');
    }
};

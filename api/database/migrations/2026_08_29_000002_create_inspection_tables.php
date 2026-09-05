<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les 2 tables que le commentaire de create_listing_evaluations_table
 * (Étape 0) anticipait explicitement : "pourra migrer vers une table
 * enfant normalisée [...] si besoin". C'est ce lot.
 *
 * inspection_criteria = catalogue des 47 critères (référence, seedée une
 * fois). listing_evaluation_scores = notes brutes par évaluation et par
 * critère (source de vérité). category_scores/weighted_scores/final_index
 * sur listing_evaluations restent des caches, recalculés par
 * IndiceImmoAfricaService (docs/decisions/0011, 0013).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_criteria', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('number')->unique(); // 1-47, ordre du référentiel
            $table->string('category'); // slug parmi les 6 (App\Enums\InspectionCategory)
            $table->string('label');
            $table->string('normative_basis')->nullable(); // "Pas de norme" si aucune
            $table->text('universality_rationale')->nullable();
            $table->unsignedTinyInteger('display_order');
            $table->timestamps();

            $table->index('category');
        });

        Schema::create('listing_evaluation_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inspection_criterion_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('score'); // 0-5

            $table->timestamps();

            // Nom explicite : le nom auto-généré par Laravel dépasse la
            // limite d'identifiant MySQL (64 caractères) et provoque une
            // erreur 1059 à la migration.
            $table->unique(['listing_evaluation_id', 'inspection_criterion_id'], 'les_evaluation_criterion_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_evaluation_scores');
        Schema::dropIfExists('inspection_criteria');
    }
};

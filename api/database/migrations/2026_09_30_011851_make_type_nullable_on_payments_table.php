<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * `type` (ENUM hérité de l'Étape 0) est remplacé fonctionnellement par
 * `purpose` (Lot 6A) mais reste en base pour compatibilité descendante.
 * Le module de paiement actuel ne l'écrit jamais : NOT NULL sans défaut
 * ferait échouer toute insertion. Rendue nullable, sans suppression.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('type', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Volontairement vide (convention additive-only du projet).
    }
};

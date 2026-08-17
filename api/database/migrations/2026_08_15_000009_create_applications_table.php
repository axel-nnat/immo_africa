<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Candidatures longue durée (Tome II, chapitre 3, phases 3 à 6).
 *
 * `status` est une chaîne libre indexée, PAS un ENUM MySQL : le document
 * maître demande explicitement une "machine à états explicite" à l'Étape 5.
 * Figer la liste des états ici aurait anticipé une conception qui n'est pas
 * encore faite, et un ENUM MySQL est pénible à faire évoluer (voir
 * docs/decisions/0002, point 6).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained('listings')->restrictOnDelete();
            $table->foreignId('seeker_id')->constrained('users')->restrictOnDelete();

            $table->string('status')->default('draft')->index(); // machine à états réelle : Étape 5
            $table->boolean('is_diaspora')->default(false); // tableau 3.4 : documents exigés diffèrent

            $table->json('documents')->nullable(); // CNI, fiches de paie / relevés bancaires — jamais transmis bruts au propriétaire
            $table->json('guarantor_info')->nullable();

            $table->string('lease_pdf_path')->nullable(); // bail électronique généré (Étape 5)
            $table->timestamp('lease_signed_at')->nullable();

            $table->timestamps();

            $table->index(['listing_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};

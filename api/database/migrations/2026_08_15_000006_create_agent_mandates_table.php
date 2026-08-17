<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NOUVELLE TABLE (absente des onze nommées explicitement au Tome III 5.1).
 * Mandats agent <-> propriétaire (Tome II, chapitre 4). Fait aussi office de
 * "portefeuille" agent : pas de table séparée, le portefeuille se déduit des
 * mandats actifs d'un agent (voir docs/decisions/0002, point 3).
 *
 * `mandate_type` est un ajout non issu littéralement du Tome II ch.4 — voir
 * docs/decisions/0002, point 1.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_mandates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            // Nullable : un mandat peut couvrir une relation générale agent<->propriétaire
            // avant d'être rattaché à une annonce précise.
            $table->foreignId('listing_id')->nullable()->constrained('listings')->nullOnDelete();

            $table->enum('mandate_type', ['exclusive', 'non_exclusive']); // ajout — voir décision 0002
            $table->decimal('commission_rate', 4, 2); // 3.00 à 5.00 (%), Tome II 4.4
            $table->enum('status', ['pending', 'active', 'expired', 'revoked'])->default('pending');

            $table->string('pdf_path')->nullable(); // mandat électronique signé, conforme OHADA (Étape 9)
            $table->timestamp('signed_at')->nullable();
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();

            $table->timestamps();

            $table->index(['agent_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_mandates');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NOUVELLE TABLE (absente des onze nommées explicitement au Tome III 5.1).
 * Écosystème de partenaires (Tome II, chapitre 6) : notaires, banques,
 * assurances, géomètres/architectes, artisans, déménageurs. Répertoire
 * volontairement léger — au lancement, un seul partenaire bancaire et un
 * réseau restreint de notaires suffisent (6.3) : pas d'annuaire complexe,
 * juste de quoi rattacher un dossier à un partenaire et déclencher une
 * notification.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->enum('type', [
                'notary', 'bank', 'insurance', 'surveyor_architect', 'tradesperson', 'mover_decorator',
            ]);
            $table->string('name');
            $table->string('contact_phone', 20)->nullable();
            $table->string('contact_email')->nullable();
            $table->json('coverage_cities'); // ex. ["Douala", "Yaoundé"]
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
    }
};

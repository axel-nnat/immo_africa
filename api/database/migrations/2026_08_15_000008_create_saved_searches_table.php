<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NOUVELLE TABLE (absente des onze nommées explicitement au Tome III 5.1).
 * Alertes de recherche sauvegardées (Tome III 1.3), jusqu'à 5 par
 * utilisateur. La limite de 5 N'EST PAS imposée en base (MySQL ne fait pas
 * facilement de contrainte "max N lignes par utilisateur") : elle sera
 * vérifiée côté service à l'Étape 3.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->json('criteria'); // ville, quartier, prix, équipements, usage_class...
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_searches');
    }
};

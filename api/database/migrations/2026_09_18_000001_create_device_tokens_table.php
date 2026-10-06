<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Étape 4, Lot 4C — canaux de notification (Tome III 1.4, point 3).
 *
 * ATTENTION : l'Étape 0 avait pour consigne de couvrir "les notifications
 * et canaux (SMS, push, WhatsApp)" dans son schéma. Je n'ai jamais vu ces
 * migrations — si une table de jetons d'appareil existe déjà sous un nom
 * différent, cette migration échouera au `php artisan migrate` si le nom
 * entre en collision, ou créera un doublon fonctionnel sinon. À vérifier
 * avant d'exécuter ; dis-moi le nom réel si une table équivalente existe
 * déjà et je fusionne au lieu de dupliquer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token')->unique();
            $table->enum('platform', ['ios', 'android', 'web'])->default('android');
            $table->timestamps();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_tokens');
    }
};

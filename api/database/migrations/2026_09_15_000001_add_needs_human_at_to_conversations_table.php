<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Étape 4, Lot 4B — bot FAQ (Tome III 1.4, point 2).
 *
 * Posé quand une question sort du script prévu (intention "out_of_script"
 * ou confiance insuffisante) ou quand le fournisseur IA échoue. Tant que
 * ce champ est non-null, FaqBotService::respond() ne répond plus sur
 * cette conversation — un humain a pris le relais. Remis à null si le
 * bot est un jour ré-engagé manuellement (pas de mécanisme automatique de
 * retour au bot pour l'instant, volontairement : mieux vaut un humain qui
 * répond une fois de trop que le bot qui reprend la main à tort).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->timestamp('needs_human_at')->nullable()->after('last_message_at');
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn('needs_human_at');
        });
    }
};

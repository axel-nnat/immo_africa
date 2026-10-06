<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Étape 4, Lot 4A — Messagerie (Tome III 1.4).
 *
 * Additive : permet de trier /conversations par activité récente sans
 * recalculer MAX(messages.created_at) à chaque requête. Mise à jour par un
 * hook du modèle Message (voir app/Models/Message.php), pas par un job —
 * ce n'est pas un traitement "lourd" au sens de la Section C.2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->timestamp('last_message_at')->nullable()->after('phone_numbers_revealed_at');
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn('last_message_at');
        });
    }
};

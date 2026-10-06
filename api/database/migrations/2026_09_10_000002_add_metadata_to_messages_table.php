<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Étape 4, Lot 4A — Messagerie (Tome III 1.4).
 *
 * Additive : `type` (déjà en base) distingue texte / photo / partage
 * d'annonce / demande de visite, mais ces deux derniers types portent des
 * données structurées (listing_id, date souhaitée...) qui n'ont pas leur
 * place dans `content` (texte libre) ni `attachment_url` (fichier).
 * Même motif que `saved_searches.criteria` au Lot 3B — voir
 * docs/decisions/0025-liaison-booking-conversation-demasquage-telephone.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->json('metadata')->nullable()->after('attachment_url');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn('metadata');
        });
    }
};

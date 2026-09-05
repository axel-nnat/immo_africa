<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            // Seule colonne manquante pour le Lot 2B — photo_urls existe
            // déjà depuis l'Étape 0 (décision 0013). Une seule vidéo par
            // annonce : colonne dédiée plutôt qu'un tableau à un élément.
            $table->string('video_url')->nullable()->after('photo_urls');
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropColumn('video_url');
        });
    }
};

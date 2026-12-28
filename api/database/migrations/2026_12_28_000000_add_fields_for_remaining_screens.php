<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('city', 100)->nullable();
            // Réponse de l'équipe à un envoi de CNI refusé, affichée à la personne.
            $table->text('cni_review_note')->nullable();
            $table->timestamp('cni_submitted_at')->nullable();
        });

        Schema::table('leases', function (Blueprint $table) {
            // État des lieux d'entrée, saisi à la remise des clés.
            $table->json('move_in_photos')->nullable();
            $table->text('move_in_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['city', 'cni_review_note', 'cni_submitted_at']);
        });
        Schema::table('leases', function (Blueprint $table) {
            $table->dropColumn(['move_in_photos', 'move_in_notes']);
        });
    }
};

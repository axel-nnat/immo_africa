<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Visite virtuelle 360° : une photo panoramique par pièce, et les passages
 * d'une pièce à l'autre. [{id, room, url, preview_url, yaw, links: [{to, yaw, pitch}]}]
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->json('panoramas')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropColumn('panoramas');
        });
    }
};

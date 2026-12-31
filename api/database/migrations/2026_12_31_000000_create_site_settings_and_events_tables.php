<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Réglages modifiables depuis l'administration (coordonnées, réseaux) et
 * statistiques de visite anonymes : ni cookie, ni adresse IP enregistrée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('site_events', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10); // view | click
            $table->date('day');
            $table->string('visitor', 40);
            $table->string('path', 255);
            $table->string('target', 255)->nullable();
            $table->string('label', 120)->nullable();
            $table->string('kind', 12)->nullable(); // whatsapp | phone | internal | external
            $table->string('source', 80)->nullable();
            $table->string('device', 10)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['day', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_events');
        Schema::dropIfExists('site_settings');
    }
};

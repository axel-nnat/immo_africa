<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Détails utiles au Cameroun (chambres, avance, compteur, eau…), bien loué,
 * baisse de prix, fiches propriétaires et suivi des demandes de contact.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owner_contacts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('phone', 20);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('listings', function (Blueprint $table) {
            $table->json('details')->nullable();
            $table->date('available_from')->nullable();
            $table->unsignedBigInteger('previous_price')->nullable();
            $table->timestamp('price_lowered_at')->nullable();
            $table->timestamp('rented_at')->nullable();
            $table->foreignId('owner_contact_id')->nullable()->constrained('owner_contacts')->nullOnDelete();
        });

        Schema::table('contact_requests', function (Blueprint $table) {
            $table->string('status', 20)->default('to_call');
            $table->text('note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('contact_requests', function (Blueprint $table) {
            $table->dropColumn(['status', 'note']);
        });
        Schema::table('listings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_contact_id');
            $table->dropColumn(['details', 'available_from', 'previous_price', 'price_lowered_at', 'rented_at']);
        });
        Schema::dropIfExists('owner_contacts');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Messagerie (Tome III 1.4) : fil "entre deux utilisateurs" (le Tome est
 * explicite sur ce point — pas de groupe), lié à une annonce.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->nullable()->constrained('listings')->nullOnDelete();
            $table->foreignId('participant_one_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('participant_two_id')->constrained('users')->cascadeOnDelete();

            // Numéros masqués jusqu'à confirmation d'une réservation (3.3) — cette
            // date marque le moment où ils deviennent visibles dans l'interface.
            $table->timestamp('phone_numbers_revealed_at')->nullable();

            $table->timestamps();

            $table->index(['participant_one_id', 'participant_two_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};

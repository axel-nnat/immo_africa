<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Commandes de mise en avant d'annonce (500 FCFA/3 jours à 3000 FCFA/mois,
 * Tome III 1.7). Le paiement associé est retrouvé via la relation
 * polymorphique côté `payments` (payable_type = BoostOrder), donc aucune
 * contrainte d'ordre de migration entre les deux tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boost_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained('listings')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();

            $table->unsignedSmallInteger('duration_days'); // 3 (500 FCFA) ou ~30 (3000 FCFA)
            $table->unsignedBigInteger('amount'); // FCFA

            $table->enum('status', ['pending', 'active', 'expired', 'cancelled'])->default('pending');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();

            $table->timestamps();

            $table->index(['listing_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boost_orders');
    }
};

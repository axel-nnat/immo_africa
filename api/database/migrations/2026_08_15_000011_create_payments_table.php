<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Paiements — loyer, caution, frais de dossier, commission agent, boost, et
 * (V1) abonnements. Relation POLYMORPHIQUE (payable_type/payable_id) plutôt
 * qu'une FK unique : une seule table cible n'aurait pas pu couvrir tous ces
 * cas, et ceci évite toute question d'ordre de migration avec les tables
 * qu'elle règle (voir docs/decisions/0002, point 4).
 *
 * Le séquestre proprement dit (comptes, mouvements bloqués/débloqués) est
 * une table dédiée à venir à l'Étape 6 (`escrow_accounts`) — `payments` ne
 * fait que tracer chaque transaction individuelle avec son fournisseur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payer_id')->constrained('users')->restrictOnDelete();

            $table->morphs('payable'); // payable_type + payable_id (Application, Booking, BoostOrder, AgentMandate, futur Subscription...)
            $table->enum('type', [
                'rent', 'deposit', 'application_fee', 'lease_fee', 'boost', 'commission', 'subscription', 'other',
            ]);

            $table->unsignedBigInteger('amount'); // FCFA
            $table->enum('provider', ['cinetpay', 'mtn_momo', 'orange_money', 'manual'])->default('cinetpay');
            $table->string('provider_reference')->nullable();
            $table->enum('status', ['pending', 'completed', 'failed', 'refunded'])->default('pending');

            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['payer_id', 'status']);
            $table->index('provider_reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};

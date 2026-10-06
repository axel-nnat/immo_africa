<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Migration ADDITIVE et défensive : la table `payments` existe depuis l'Étape 0
 * (polymorphe payable_type / payable_id) et son schéma exact n'était pas confirmé.
 * Chaque colonne n'est ajoutée que si elle est absente — rien n'est modifié ni supprimé.
 * Après migration, lancer : php artisan payments:check-schema
 */
return new class extends Migration
{
    public function up(): void
    {
        $add = static function (string $column, callable $definition): void {
            if (! Schema::hasColumn('payments', $column)) {
                Schema::table('payments', static fn (Blueprint $table) => $definition($table));
            }
        };

        $add('payer_id', fn (Blueprint $t) => $t->unsignedBigInteger('payer_id')->nullable()->index());
        $add('purpose', fn (Blueprint $t) => $t->string('purpose', 32)->nullable()->index());
        $add('description', fn (Blueprint $t) => $t->string('description', 190)->nullable());
        $add('amount', fn (Blueprint $t) => $t->unsignedBigInteger('amount')->default(0));
        $add('currency', fn (Blueprint $t) => $t->string('currency', 3)->default('XAF'));
        $add('status', fn (Blueprint $t) => $t->string('status', 20)->default('pending')->index());
        $add('provider', fn (Blueprint $t) => $t->string('provider', 20)->nullable());
        $add('provider_reference', fn (Blueprint $t) => $t->string('provider_reference', 64)->nullable()->unique());
        $add('payment_url', fn (Blueprint $t) => $t->text('payment_url')->nullable());
        $add('payment_method', fn (Blueprint $t) => $t->string('payment_method', 32)->nullable());
        $add('attempts', fn (Blueprint $t) => $t->unsignedTinyInteger('attempts')->default(0));
        $add('next_retry_at', fn (Blueprint $t) => $t->timestamp('next_retry_at')->nullable());
        $add('paid_at', fn (Blueprint $t) => $t->timestamp('paid_at')->nullable());
        $add('failed_at', fn (Blueprint $t) => $t->timestamp('failed_at')->nullable());
        $add('failure_reason', fn (Blueprint $t) => $t->string('failure_reason', 64)->nullable());
        $add('gateway_payload', fn (Blueprint $t) => $t->json('gateway_payload')->nullable());
        // Référence du compte séquestre partenaire (Tome I 7.2) : rend la caution vérifiable a posteriori.
        $add('escrow_partner_reference', fn (Blueprint $t) => $t->string('escrow_partner_reference', 64)->nullable());

        if (Schema::hasColumn('payments', 'status') && Schema::hasColumn('payments', 'next_retry_at')) {
            try {
                Schema::table('payments', static fn (Blueprint $t) => $t->index(['status', 'next_retry_at'], 'payments_status_retry_idx'));
            } catch (Throwable) {
                // Index déjà présent (ré-exécution partielle) : sans conséquence.
            }
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne sait pas quelles colonnes existaient avant cette migration,
        // et la règle du projet est « additive-only ». Rien à supprimer ici.
    }
};

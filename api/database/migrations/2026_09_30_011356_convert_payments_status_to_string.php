<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * L'ENUM MySQL natif d'origine ('pending','completed','failed','refunded')
 * ne couvre pas les valeurs du nouvel enum PHP PaymentStatus
 * ('pending','succeeded','failed','expired','needs_review').
 * On convertit en VARCHAR (déjà le choix fait pour toutes les colonnes
 * ajoutées par la migration Lot 6A) et on remappe les anciennes valeurs.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) Élargir la colonne en VARCHAR avant de réécrire les valeurs
        Schema::table('payments', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->change();
        });

        // PostgreSQL garde la liste de valeurs de l'ancien enum dans une contrainte.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE payments DROP CONSTRAINT IF EXISTS payments_status_check');
        }

        // 2) Remapper les anciennes valeurs vers le nouvel enum PHP
        DB::table('payments')->where('status', 'completed')->update(['status' => 'succeeded']);
        DB::table('payments')->where('status', 'refunded')->update(['status' => 'needs_review']);
        // 'pending' et 'failed' sont inchangés, communs aux deux jeux de valeurs.
    }

    public function down(): void
    {
        // Volontairement vide, cohérent avec la convention additive-only du projet.
    }
};
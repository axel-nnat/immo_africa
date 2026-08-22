<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rend `password` nullable : l'inscription (Tome II 1.3) est pilotée par
 * OTP, pas par un mot de passe. `POST /auth/register` (Étape 1) peut
 * recevoir un mot de passe optionnel pour qui veut aussi se connecter
 * classiquement plus tard ; à défaut, l'utilisateur repasse toujours par un
 * nouvel OTP pour se connecter (voir docs/decisions/0008).
 *
 * Même technique que le nullable sur `email` (Étape 0, migration
 * 2026_08_15_000001_add_immoafrica_fields_to_users_table) : DB::statement
 * plutôt que Blueprint::change(), pour ne pas dépendre de doctrine/dbal.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE users MODIFY password VARCHAR(255) NULL');
    }

    public function down(): void
    {
        // On ne peut pas deviner un mot de passe de repli pour les comptes
        // inscrits uniquement par OTP : on met une chaîne vide plutôt que
        // de laisser le rollback échouer sur les lignes NULL existantes.
        // Documenté ici plutôt que silencieux.
        DB::statement("UPDATE users SET password = '' WHERE password IS NULL");
        DB::statement('ALTER TABLE users MODIFY password VARCHAR(255) NOT NULL');
    }
};

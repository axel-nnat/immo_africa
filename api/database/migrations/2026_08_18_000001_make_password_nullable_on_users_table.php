<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rend `password` nullable : l'inscription (Tome II 1.3) est pilotée par
 * OTP, pas par un mot de passe. `POST /auth/register` (Étape 1) peut
 * recevoir un mot de passe optionnel pour qui veut aussi se connecter
 * classiquement plus tard ; à défaut, l'utilisateur repasse toujours par un
 * nouvel OTP pour se connecter (voir docs/decisions/0008).
 *
 * ->change() plutôt que du SQL MySQL : la démo tourne sur PostgreSQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('password')->nullable()->change());
    }

    public function down(): void
    {
        // On ne peut pas deviner un mot de passe de repli pour les comptes
        // inscrits uniquement par OTP : on met une chaîne vide plutôt que
        // de laisser le rollback échouer sur les lignes NULL existantes.
        // Documenté ici plutôt que silencieux.
        DB::statement("UPDATE users SET password = '' WHERE password IS NULL");
        Schema::table('users', fn (Blueprint $table) => $table->string('password')->nullable(false)->change());
    }
};

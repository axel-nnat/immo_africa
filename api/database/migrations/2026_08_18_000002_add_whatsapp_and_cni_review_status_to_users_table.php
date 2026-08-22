<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deux ajouts au modèle de confiance (Tome II, chapitre 1), documentés dans
 * docs/decisions/0009 :
 *
 * - `whatsapp_number` : document requis pour Propriétaire ET Demandeur
 *   (Tome II 1.6 : "numéro WhatsApp"), absent du schéma actuel. Distinct de
 *   `phone` (identifiant de connexion / OTP) au cas où l'utilisateur utilise
 *   un autre numéro pour WhatsApp. Rattaché à la complétion de profil
 *   (Tome II 1.3, étape 5).
 *
 * - `cni_review_status` : trace le cycle de vie de la relecture manuelle en
 *   cas d'échec de l'OCR automatique (Tome II 1.3, étape 6 : "avec relecture
 *   manuelle en cas d'échec de la lecture automatique"). Sans cette colonne,
 *   un échec d'OCR laisserait `cni_verified_at` indéfiniment null sans
 *   distinguer "jamais soumis" de "en attente de relecture humaine".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('whatsapp_number', 20)->nullable()->after('phone_verified_at');

            $table->enum('cni_review_status', [
                'not_submitted',
                'verified',
                'pending_manual_review',
                'rejected',
            ])->default('not_submitted')->after('cni_verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_number', 'cni_review_status']);
        });
    }
};

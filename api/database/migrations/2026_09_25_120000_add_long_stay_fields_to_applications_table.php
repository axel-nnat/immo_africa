<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Étape 5, Lot 5A — Tome II §3.4 (candidature longue durée).
     *
     * Additive uniquement : la table `applications` existe depuis l'Étape 0
     * avec listing_id, seeker_id, status (string libre), is_diaspora (bool),
     * documents (json), guarantor_info (json, nullable), lease_pdf_path,
     * lease_signed_at. Aucune de ces colonnes n'est modifiée ici.
     *
     * `status` reste une colonne string : la machine à états (voir
     * App\Enums\ApplicationStatus + App\Services\Applications\ApplicationStateMachine)
     * est appliquée uniquement côté PHP via un enum string-backed casté sur
     * le modèle. Aucun changement de type de colonne n'est nécessaire —
     * Décision 0028.
     */
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            // Souhait du candidat. La loi n°77/016 fixe une durée d'un an
            // renouvelable (Tome II §3.5) ; lease_duration_months garde 12
            // par défaut mais laisse la porte ouverte si le produit évolue.
            $table->date('desired_start_date')->nullable()->after('is_diaspora');
            $table->unsignedSmallInteger('lease_duration_months')->default(12)->after('desired_start_date');

            // Tome II tableau 3.4 : 1 à 2 mois pour un résident, "à déterminer"
            // pour la diaspora -> nullable représente "à déterminer".
            $table->decimal('security_deposit_months', 3, 1)->nullable()->after('lease_duration_months');

            // Horodatages de transition. L'état vit dans `status` ; ces
            // colonnes ne font que tracer QUAND chaque étape clé a eu lieu.
            $table->timestamp('submitted_at')->nullable()->after('security_deposit_months');
            $table->timestamp('owner_decided_at')->nullable()->after('submitted_at');
            $table->text('decision_note')->nullable()->after('owner_decided_at');

            // Tome II §7.3 : frais de dossier, 2 000 FCFA au total (50/50
            // propriétaire/candidat). Modèle d'état seulement ici — le
            // prélèvement réel arrive à l'Étape 6 (CinetPay).
            $table->timestamp('dossier_fee_settled_at')->nullable()->after('decision_note');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn([
                'desired_start_date',
                'lease_duration_months',
                'security_deposit_months',
                'submitted_at',
                'owner_decided_at',
                'decision_note',
                'dossier_fee_settled_at',
            ]);
        });
    }
};

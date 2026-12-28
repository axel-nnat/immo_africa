<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Complète la table `users` par défaut de Laravel (jamais remplacée — voir
 * docs/decisions/0002) avec les champs du modèle de confiance ImmoAfrica
 * (Tome II, chapitre 1) : rôle, téléphone comme identifiant central,
 * quatre niveaux de vérification, score de fiabilité (cache), certification
 * agent.
 */
return new class extends Migration
{
    public function up(): void
    {
        // L'email n'est qu'un bonus optionnel au score de fiabilité (Tome II 1.5),
        // jamais une étape obligatoire de l'inscription (1.3) : on le rend nullable.
        // ->change() plutôt que du SQL MySQL : la démo tourne sur PostgreSQL.
        Schema::table('users', fn (Blueprint $table) => $table->string('email', 191)->nullable()->change());

        Schema::table('users', function (Blueprint $table) {
            // Rôle choisi à l'étape 4 du parcours d'inscription (1.3) — nullable tant
            // que le compte existe sans rôle choisi.
            $table->enum('role', ['seeker', 'owner', 'agent', 'admin'])
                ->nullable()
                ->after('id');

            // Identifiant central de l'inscription (1.3), pas l'email.
            $table->string('phone', 20)->nullable()->unique()->after('name');
            $table->timestamp('phone_verified_at')->nullable()->after('phone');

            // Niveau 2 — identité (1.4).
            $table->string('cni_number')->nullable()->after('phone_verified_at'); // chiffré via cast Eloquent (App\Models\User)
            $table->json('cni_document_paths')->nullable()->after('cni_number'); // recto/verso, stockage privé (Étape 1)
            $table->timestamp('cni_verified_at')->nullable()->after('cni_document_paths');

            // Niveau 3 — présence réelle (1.4).
            $table->timestamp('selfie_verified_at')->nullable()->after('cni_verified_at');

            // Niveau 4 — propriétaires uniquement, titre foncier au MINDCAF (1.4).
            $table->timestamp('land_title_verified_at')->nullable()->after('selfie_verified_at');

            // Score de fiabilité (1.5) : colonne de cache. Le calcul exact est un
            // service isolé et testé à l'Étape 1, jamais une valeur saisie à la main.
            $table->unsignedSmallInteger('reliability_score')->default(0)->after('land_title_verified_at');

            // Signal provisoire pour le critère « historique sans litige » (1.5),
            // en attendant le vrai système de litiges (Étape 12) — voir décision 0002.
            $table->timestamp('last_dispute_at')->nullable()->after('reliability_score');

            // Certification agent (Tome II, chapitre 4).
            $table->enum('agent_certification_status', ['none', 'pending', 'certified', 'rejected'])
                ->default('none')
                ->after('last_dispute_at');
            $table->timestamp('agent_certified_at')->nullable()->after('agent_certification_status');

            // Complétion de profil : facultative au démarrage, obligatoire avant
            // toute transaction (1.3, étape 5).
            $table->timestamp('profile_completed_at')->nullable()->after('agent_certified_at');

            $table->softDeletes();

            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role', 'phone', 'phone_verified_at', 'cni_number', 'cni_document_paths',
                'cni_verified_at', 'selfie_verified_at', 'land_title_verified_at',
                'reliability_score', 'last_dispute_at', 'agent_certification_status',
                'agent_certified_at', 'profile_completed_at',
            ]);
            $table->dropSoftDeletes();
        });

        Schema::table('users', fn (Blueprint $table) => $table->string('email', 191)->nullable(false)->change());
    }
};

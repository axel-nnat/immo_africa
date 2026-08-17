<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Annonces (Tome III 1.2, 1.8). `usage_class` est LA première question du
 * formulaire de publication (Étape 2) — elle conditionne tout le reste,
 * jamais un simple filtre parmi d'autres (voir docs/decisions/0001 pour le
 * choix des valeurs anglaises residential/business/event).
 *
 * Les montants FCFA sont des entiers (pas de sous-unité en usage courant —
 * voir docs/decisions/0002, point 7).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();

            $table->enum('usage_class', ['residential', 'business', 'event']);
            // Type de bien libre (string, pas enum) : le type proposé dépend de
            // usage_class et cette dépendance est une règle applicative (Étape 2),
            // pas une contrainte figée en base.
            $table->string('property_type'); // studio, apartment, villa, room, shared, office, shop, warehouse, land, event_hall...
            $table->enum('price_period', ['month', 'day', 'one_time']); // location longue, courte, ou vente

            $table->string('title');
            $table->text('description')->nullable();

            $table->unsignedBigInteger('price'); // FCFA
            $table->unsignedBigInteger('charges')->nullable(); // charges locatives, FCFA
            $table->unsignedBigInteger('deposit_amount')->nullable(); // dépôt de garantie, FCFA
            $table->decimal('surface_m2', 8, 2)->nullable();

            $table->string('city');
            $table->string('neighborhood');
            $table->string('landmark')->nullable(); // repère descriptif (Tome III 1.6), complète le GPS

            $table->decimal('lat', 10, 7); // NOT NULL — condition requise pour l'index spatial (voir migration suivante et décision 0004)
            $table->decimal('lng', 10, 7);

            $table->json('amenities')->nullable(); // eau 24h/24, groupe électrogène, fibre/4G, climatisation, piscine, parking...
            $table->json('photo_urls')->nullable(); // 10 à 20 photos + vidéo courte (pipeline de compression réel : Étape 2)

            $table->enum('status', ['draft', 'pending_moderation', 'published', 'rejected', 'archived'])
                ->default('draft');
            $table->unsignedTinyInteger('risk_score')->nullable(); // score de risque auto (Étape 2)

            // Cache de l'Indice ImmoAfrica (source de vérité : listing_evaluations).
            $table->decimal('indice_immoafrica', 5, 2)->nullable();

            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('boosted_until')->nullable(); // référence rapide, source de vérité : boost_orders

            $table->softDeletes();
            $table->timestamps();

            $table->index(['usage_class', 'status']);
            $table->index(['city', 'neighborhood']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};

<?php

use App\Http\Controllers\Api\V1\Admin\CniReviewController;
use App\Http\Controllers\Api\V1\Admin\ListingModerationController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BoostOrderController;
use App\Http\Controllers\Api\V1\ConversationController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\ListingController;
use App\Http\Controllers\Api\V1\ListingInspectionController;
use App\Http\Controllers\Api\V1\ListingMediaController;
use App\Http\Controllers\Api\V1\MessageController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\SavedSearchController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Route par défaut générée par `php artisan install:api` (Sanctum) — conservée
// telle quelle, elle vous sert de vérification rapide qu'un jeton fonctionne.
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


Route::prefix('v1')->group(function () {
    // Endpoint fictif de l'Étape 0 : valide le format de réponse standard et
    // la chaîne de test Pest de bout en bout.
    Route::get('/ping', function () {
        return ApiResponse::success(
            ['status' => 'ok', 'app' => 'ImmoAfrica API'],
            'pong'
        );
    });

    // Étape 1 — Confiance : identité, rôles, sécurité (Tome II, Chapitre 1)
    Route::prefix('auth')->group(function () {
        Route::post('/request-otp', [AuthController::class, 'requestOtp'])
            ->middleware('throttle:otp');

        Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])
            ->middleware('throttle:otp-verify');

        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('auth:sanctum');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/users/me', [ProfileController::class, 'show']);
        Route::patch('/users/me', [ProfileController::class, 'update']);
        Route::post('/users/me/documents', [DocumentController::class, 'store']);
        Route::post('/users/me/device-tokens', [\App\Http\Controllers\Api\V1\DeviceTokenController::class, 'store']);
        Route::delete('/users/me/device-tokens/{token}', [\App\Http\Controllers\Api\V1\DeviceTokenController::class, 'destroy']);


    // Défense en profondeur avec AdminCniReviewRequest::authorize().
        Route::middleware('can:access-admin')->prefix('admin')->group(function () {
            Route::post('/users/{user}/cni-review', [CniReviewController::class, 'review']);
        });
        Route::prefix('admin/moderation')->group(function () {
            Route::get('/listings', [ListingModerationController::class, 'index']);
            Route::get('/listings/{listing}', [ListingModerationController::class, 'show']);
            Route::post('/listings/{listing}/approve', [ListingModerationController::class, 'approve'])
                ->middleware('throttle:moderation-write');
            Route::post('/listings/{listing}/reject', [ListingModerationController::class, 'reject'])
                ->middleware('throttle:moderation-write');
            Route::post('/listings/{listing}/request-correction', [ListingModerationController::class, 'requestCorrection'])
                ->middleware('throttle:moderation-write');
        });

        // Étape 2, Lot 2A — Annonces (Tome III 5.2)
        Route::post('/listings', [ListingController::class, 'store']);
        Route::get('/listings/mine', [ListingController::class, 'indexMine']);
        Route::post('/listings/{listing}/photos', [ListingMediaController::class, 'storePhotos']);
        Route::post('/listings/{listing}/video', [ListingMediaController::class, 'storeVideo']);
        Route::put('/listings/{listing}', [ListingController::class, 'update']);
        Route::post('/listings/{listing}/submit', [ListingController::class, 'submit']);
        Route::post('/listings/{listing}/inspection', [ListingInspectionController::class, 'store']);
        Route::post('/listings/{listing}/boost', [BoostOrderController::class, 'store']);
        Route::get('/boost-orders/{boostOrder}', [BoostOrderController::class, 'show']);

        // Étape 4, Lot 4A — Messagerie chiffrée (Décision 0024).
        Route::get('/conversations', [ConversationController::class, 'index']);
        Route::post('/conversations', [ConversationController::class, 'store']);
        Route::get('/conversations/{conversation}', [ConversationController::class, 'show']);
        Route::get('/conversations/{conversation}/messages', [MessageController::class, 'index']);
        Route::post('/conversations/{conversation}/messages', [MessageController::class, 'store']);

        Route::get('/saved-searches', [SavedSearchController::class, 'index']);
        Route::post('/saved-searches', [SavedSearchController::class, 'store']);
        Route::put('/saved-searches/{savedSearch}', [SavedSearchController::class, 'update']);
        Route::delete('/saved-searches/{savedSearch}', [SavedSearchController::class, 'destroy']);
    });

    // Publique — hors du groupe auth:sanctum, volontairement (Tome III 2.1,
    // "Mode Découverte" : navigation libre sans compte). Le controller lit
    // $request->user('sanctum') en interne pour distinguer un visiteur
    // anonyme d'un propriétaire connecté consultant son propre brouillon.
    Route::get('/listings/{listing}', [ListingController::class, 'show']);
    Route::get('/listings/{listing}/inspection', [ListingInspectionController::class, 'show']);

    // Étape 3, Lot 3A — Recherche (Tome III 1.3). Publique au même titre
    // que les deux routes ci-dessus : un visiteur non connecté doit
    // pouvoir chercher (Mode Découverte). Pas de nuance
    // $request->user('sanctum') ici, contrairement à show() : la
    // visibilité d'un résultat de recherche ne dépend jamais de qui
    // regarde, seulement de listing.status = published.
    Route::get('/search', [SearchController::class, 'index']);
});

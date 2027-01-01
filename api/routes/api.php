<?php

use App\Http\Controllers\Api\V1\Admin\CniReviewController;
use App\Http\Controllers\Api\V1\Admin\IdentityReviewController;
use App\Http\Controllers\Api\V1\Admin\InspectionQueueController;
use App\Http\Controllers\Api\V1\Admin\ListingModerationController;
use App\Http\Controllers\Api\V1\Admin\NotificationSettingsController;
use App\Http\Controllers\Api\V1\Admin\OwnerContactController;
use App\Http\Controllers\Api\V1\Admin\TeamController;
use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\BoostOrderController;
use App\Http\Controllers\Api\V1\ContactRequestController;
use App\Http\Controllers\Api\V1\ConversationController;
use App\Http\Controllers\Api\V1\DeviceTokenController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\GeocodeController;
use App\Http\Controllers\Api\V1\LeaseController;
use App\Http\Controllers\Api\V1\LeaseTerminationController;
use App\Http\Controllers\Api\V1\ListingController;
use App\Http\Controllers\Api\V1\ListingExtrasController;
use App\Http\Controllers\Api\V1\ListingInspectionController;
use App\Http\Controllers\Api\V1\ListingMediaController;
use App\Http\Controllers\Api\V1\ListingPanoramaController;
use App\Http\Controllers\Api\V1\MessageController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\RentPaymentController;
use App\Http\Controllers\Api\V1\SavedSearchController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\SiteSettingsController;
use App\Http\Controllers\Api\V1\SiteStatsController;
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

        Route::post('/admin-login', [AuthController::class, 'adminLogin'])
            ->middleware('throttle:admin-login');

        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('auth:sanctum');

        Route::post('/logout', [AuthController::class, 'logout'])
            ->middleware('auth:sanctum');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/bookings', [BookingController::class, 'index']);
        Route::post('/bookings', [BookingController::class, 'store'])->middleware('throttle:bookings-create');
        Route::post('/bookings/verify-qr', [BookingController::class, 'verifyQr'])->middleware('throttle:bookings-qr-verify');
        Route::get('/bookings/{booking}', [BookingController::class, 'show']);
        Route::post('/bookings/{booking}/reviews', [BookingController::class, 'review'])->middleware('throttle:bookings-respond');
        Route::put('/bookings/{booking}/respond', [BookingController::class, 'respond'])->middleware('throttle:bookings-respond');
        Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->middleware('throttle:bookings-respond');
        Route::get('/bookings/{booking}/qr-code', [BookingController::class, 'qrCode']);

        Route::get('/users/me', [ProfileController::class, 'show']);
        Route::patch('/users/me', [ProfileController::class, 'update']);
        Route::post('/users/me/documents', [DocumentController::class, 'store']);
        Route::post('/users/me/device-tokens', [DeviceTokenController::class, 'store']);
        Route::delete('/users/me/device-tokens/{token}', [DeviceTokenController::class, 'destroy']);

        // Étape 5 — Bail, loyers et remise des clés (Tome II §3.5 et §3.6).
        Route::get('/leases', [LeaseController::class, 'index']);
        Route::post('/applications/{application}/lease', [LeaseController::class, 'createFromApplication'])->middleware('throttle:applications');
        Route::get('/leases/{lease}', [LeaseController::class, 'show']);
        Route::get('/leases/{lease}/pdf', [LeaseController::class, 'downloadPdf']);
        Route::get('/leases/{lease}/move-in-report', [LeaseController::class, 'downloadMoveInReport']);
        Route::get('/leases/{lease}/photos/move-out/{index}', [LeaseController::class, 'moveOutPhoto'])->whereNumber('index');
        Route::post('/leases/{lease}/key-handover', [LeaseController::class, 'confirmKeyHandover']);
        Route::get('/rent-payments/{rentPayment}/quittance', [RentPaymentController::class, 'downloadQuittance']);
        Route::post('/rent-payments/{rentPayment}/remind', [RentPaymentController::class, 'remind']);

        // Étape 5 — Résiliation de bail (Tome II §3.7).
        Route::post('/leases/{lease}/termination', [LeaseTerminationController::class, 'giveNotice']);
        Route::post('/lease-terminations/{leaseTermination}/move-out-inspection', [LeaseTerminationController::class, 'recordMoveOutInspection']);
        Route::post('/lease-terminations/{leaseTermination}/return-deposit', [LeaseTerminationController::class, 'finalizeReturn']);
        Route::post('/lease-terminations/{leaseTermination}/accept', [LeaseTerminationController::class, 'accept']);
        Route::post('/lease-terminations/{leaseTermination}/dispute', [LeaseTerminationController::class, 'dispute']);

        // Étape 2, Lot 2B — Dossiers de candidature (Tome III 5.3)
        Route::middleware('throttle:applications')->group(function () {
            Route::get('applications', [ApplicationController::class, 'index']);
            Route::post('applications', [ApplicationController::class, 'store']);
            Route::get('applications/{application}', [ApplicationController::class, 'show']);
            Route::post('applications/{application}/submit', [ApplicationController::class, 'submit']);
            Route::post('applications/{application}/withdraw', [ApplicationController::class, 'withdraw']);
            Route::post('applications/{application}/decision', [ApplicationController::class, 'decide']);
        });

        // Défense en profondeur avec AdminCniReviewRequest::authorize().
        Route::middleware('can:access-admin')->prefix('admin')->group(function () {
            Route::post('/users/{user}/cni-review', [CniReviewController::class, 'review']);
            Route::get('/identities', [IdentityReviewController::class, 'index']);
            Route::get('/users/{user}/cni/{side}', [IdentityReviewController::class, 'file'])->whereIn('side', ['recto', 'verso']);
            Route::get('/inspections', [InspectionQueueController::class, 'index']);
            Route::get('/inspection-criteria', [InspectionQueueController::class, 'criteria']);
            Route::get('/contact-requests', [ContactRequestController::class, 'index']);
            Route::post('/contact-requests/{contactRequest}/handled', [ContactRequestController::class, 'markHandled']);

            // Administration complète depuis le site : réglages, équipe, statistiques.
            Route::put('/site-settings', [SiteSettingsController::class, 'update']);
            Route::get('/stats', [SiteStatsController::class, 'stats']);
            Route::get('/team', [TeamController::class, 'index']);
            Route::post('/team', [TeamController::class, 'store']);
            Route::delete('/team/{user}', [TeamController::class, 'destroy']);
            Route::put('/password', [TeamController::class, 'password']);
            Route::put('/contact-requests/{contactRequest}', [ContactRequestController::class, 'update']);
            Route::get('/listing-stats', [SiteStatsController::class, 'listings']);
            Route::get('/notifications', [NotificationSettingsController::class, 'show']);
            Route::put('/notifications', [NotificationSettingsController::class, 'update']);
            Route::post('/notifications/test', [NotificationSettingsController::class, 'test'])->middleware('throttle:10,1');
            Route::delete('/notifications', [NotificationSettingsController::class, 'destroy']);
            Route::get('/owner-contacts', [OwnerContactController::class, 'index']);
            Route::post('/owner-contacts', [OwnerContactController::class, 'store']);
            Route::put('/owner-contacts/{ownerContact}', [OwnerContactController::class, 'update']);
            Route::delete('/owner-contacts/{ownerContact}', [OwnerContactController::class, 'destroy']);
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
        Route::delete('/listings/{listing}/photos/{photoId}', [ListingMediaController::class, 'destroyPhoto'])->whereUuid('photoId');
        Route::post('/listings/{listing}/video', [ListingMediaController::class, 'storeVideo']);
        Route::post('/listings/{listing}/panoramas', [ListingPanoramaController::class, 'store']);
        Route::put('/listings/{listing}/panoramas', [ListingPanoramaController::class, 'update']);
        Route::delete('/listings/{listing}/panoramas/{panoramaId}', [ListingPanoramaController::class, 'destroy'])->whereUuid('panoramaId');
        Route::put('/listings/{listing}', [ListingController::class, 'update']);
        Route::delete('/listings/{listing}', [ListingController::class, 'destroy']);
        Route::post('/listings/{listing}/rented', [ListingExtrasController::class, 'rented']);
        Route::post('/listings/{listing}/duplicate', [ListingExtrasController::class, 'duplicate']);
        Route::put('/listings/{listing}/photos/order', [ListingExtrasController::class, 'reorderPhotos']);
        Route::get('/geocode', [GeocodeController::class, 'search'])->middleware('throttle:geocode');
        Route::post('/listings/{listing}/submit', [ListingController::class, 'submit']);
        Route::post('/listings/{listing}/inspection', [ListingInspectionController::class, 'store']);
        Route::post('/listings/{listing}/boost', [BoostOrderController::class, 'store']);
        Route::get('/boost-orders/{boostOrder}', [BoostOrderController::class, 'show']);

        // Étape 4, Lot 4A — Messagerie chiffrée (Décision 0024).
        Route::get('/conversations', [ConversationController::class, 'index']);
        Route::get('/conversations/{conversation}', [ConversationController::class, 'show']);
        Route::get('/conversations/{conversation}/messages', [MessageController::class, 'index']);

        Route::middleware('throttle:conversations')->group(function () {
            Route::post('/conversations', [ConversationController::class, 'store']);
        });

        Route::middleware('throttle:messages')->group(function () {
            Route::post('/conversations/{conversation}/messages', [MessageController::class, 'store']);
        });

        Route::get('/saved-searches', [SavedSearchController::class, 'index']);
        Route::post('/saved-searches', [SavedSearchController::class, 'store']);
        Route::put('/saved-searches/{savedSearch}', [SavedSearchController::class, 'update']);
        Route::delete('/saved-searches/{savedSearch}', [SavedSearchController::class, 'destroy']);
    });

    // Publique — hors du groupe auth:sanctum, volontairement (Tome III 2.1,
    // "Mode Découverte" : navigation libre sans compte). Le controller lit
    // $request->user('sanctum') en interne pour distinguer un visiteur
    // anonyme d'un propriétaire connecté consultant son propre brouillon.
    // Favoris du visiteur (gardés sur son téléphone) : avant /listings/{listing}.
    Route::get('/listings/cards', [ListingExtrasController::class, 'cardsByIds'])->middleware('throttle:60,1');
    Route::get('/listings/{listing}', [ListingController::class, 'show']);
    Route::get('/listings/{listing}/similar', [ListingExtrasController::class, 'similar']);
    Route::get('/listings/{listing}/nearby', [ListingExtrasController::class, 'nearby'])->middleware('throttle:30,1');
    Route::get('/listings/{listing}/availability', [BookingController::class, 'listingAvailability']);
    Route::get('/listings/{listing}/inspection', [ListingInspectionController::class, 'show']);

    // Étape 3, Lot 3A — Recherche (Tome III 1.3). Publique au même titre
    // que les deux routes ci-dessus : un visiteur non connecté doit
    // pouvoir chercher (Mode Découverte). Pas de nuance
    // $request->user('sanctum') ici, contrairement à show() : la
    // visibilité d'un résultat de recherche ne dépend jamais de qui
    // regarde, seulement de listing.status = published.
    Route::get('/search', [SearchController::class, 'index']);

    // « Être rappelé » : public, sans compte, fortement limité.
    Route::post('/contact-requests', [ContactRequestController::class, 'store'])
        ->middleware('throttle:contact-requests');

    // Coordonnées affichées sur le site, et statistiques de visite anonymes.
    Route::get('/site-settings', [SiteSettingsController::class, 'show']);
    Route::post('/track', [SiteStatsController::class, 'track'])->middleware('throttle:track');
});

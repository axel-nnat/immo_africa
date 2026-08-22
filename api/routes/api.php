<?php

use App\Http\Controllers\Api\V1\Admin\CniReviewController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\ProfileController;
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

        // Défense en profondeur avec AdminCniReviewRequest::authorize().
        Route::middleware('can:access-admin')->prefix('admin')->group(function () {
            Route::post('/users/{user}/cni-review', [CniReviewController::class, 'review']);
        });
    });

    // Les routes /listings/*, /search/*... arrivent Étape par Étape,
    // à partir de l'Étape 2.
});

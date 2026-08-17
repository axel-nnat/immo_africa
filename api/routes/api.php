<?php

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

    // Les routes /auth/*, /users/*, /listings/*... arrivent Étape par Étape,
    // à partir de l'Étape 1.
});

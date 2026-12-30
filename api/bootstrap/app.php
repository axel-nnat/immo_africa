<?php

use App\Http\Middleware\TrustLaunchRelay;
use App\Http\Responses\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * IMPORTANT : ce fichier suppose que `php artisan install:api` a déjà été
 * exécuté (voir README racine et docs/decisions/0003) — c'est cette commande
 * qui installe Sanctum. Le paramètre `api:` ci-dessous est ce qu'elle ajoute
 * normalement automatiquement ; vous pouvez remplacer entièrement le fichier
 * généré par celui-ci sans rien perdre.
 */
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('api')->group(base_path('routes/payments.php'));
            require base_path('routes/installments.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Avant tout le reste, pour que les limites par adresse IP voient le vrai visiteur.
        $middleware->prepend(TrustLaunchRelay::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Toute erreur sur /api/* respecte le format JSON standard — jamais
        // la page d'erreur HTML par défaut de Laravel.
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('Certains champs sont invalides.', $e->errors(), 422);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('Authentification requise.', null, 401);
            }
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('Action non autorisée.', null, 403);
            }
        });

        // Le middleware `can:` lève une AccessDeniedHttpException (et non une
        // AuthorizationException) : sans ce rendu, elle finissait en 500.
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('Action non autorisée.', null, 403);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('Ressource introuvable.', null, 404);
            }
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('Trop de requêtes, réessayez plus tard.', null, 429);
            }
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*') && ! config('app.debug')) {
                return ApiResponse::error('Une erreur est survenue.', null, 500);
            }
        });
    })->create();

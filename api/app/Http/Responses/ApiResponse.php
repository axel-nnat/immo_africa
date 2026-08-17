<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;

/**
 * Format de réponse JSON standard imposé à l'Étape 0 :
 * { success, message, data, errors } — toujours les quatre clés, jamais de
 * variation d'un endpoint à l'autre.
 */
class ApiResponse
{
    public static function success(mixed $data = null, ?string $message = null, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'errors' => null,
        ], $status);
    }

    public static function error(string $message, mixed $errors = null, int $status = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
        ], $status);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class LegalContentController extends Controller
{
    public function intermediary(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'slug' => 'intermediary-of-trust',
                'version' => '2026-11-03',
                'title' => 'ImmoAfrica, intermédiaire de confiance',
                'body' => 'ImmoAfrica facilite la mise en relation et les démarches de confiance. ImmoAfrica n’est pas partie au bail entre le propriétaire et le locataire.',
                'clauses' => [
                    'ImmoAfrica ne remplace pas un conseil juridique.',
                    'Les décisions irréversibles restent prises par les personnes concernées.',
                    'Toute caution doit rester sous séquestre bancaire lorsqu’un tel service est activé.',
                    'La médiation est privilégiée avant tout recours judiciaire.',
                ],
            ],
        ]);
    }
}

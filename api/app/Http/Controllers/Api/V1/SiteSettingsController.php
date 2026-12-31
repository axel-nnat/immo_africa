<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AdminLog;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Coordonnées et réseaux sociaux affichés sur le site, modifiables par
 * l'équipe depuis la page Réglages de l'administration.
 */
class SiteSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return ApiResponse::success(SiteSetting::publicValues());
    }

    public function update(Request $request): JsonResponse
    {
        $phone = ['nullable', 'string', 'regex:/^\+237[0-9]{9}$/'];
        $url = ['nullable', 'string', 'max:255', 'url:https'];
        $data = $request->validate([
            'contact_whatsapp' => $phone,
            'contact_phone' => $phone,
            'contact_email' => ['nullable', 'string', 'email', 'max:120'],
            'facebook_url' => $url,
            'instagram_url' => $url,
            'tiktok_url' => $url,
        ], [
            'contact_whatsapp.regex' => 'Le numéro WhatsApp doit comporter 9 chiffres et commencer par 6.',
            'contact_phone.regex' => 'Le numéro d’appel doit comporter 9 chiffres et commencer par 6.',
            'contact_email.email' => 'Cette adresse email n’est pas valide.',
            '*.url' => 'Ce lien doit commencer par https://',
        ]);

        foreach (SiteSetting::PUBLIC_KEYS as $key) {
            if (array_key_exists($key, $data)) {
                SiteSetting::put($key, is_string($data[$key]) ? trim($data[$key]) : null);
            }
        }

        AdminLog::create([
            'admin_id' => $request->user()?->id,
            'action' => 'site_settings.updated',
            'metadata' => ['keys' => array_keys($data)],
        ]);

        return ApiResponse::success(SiteSetting::publicValues(), 'Réglages enregistrés.');
    }
}

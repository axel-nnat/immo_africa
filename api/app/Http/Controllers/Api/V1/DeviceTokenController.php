<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notifications\StoreDeviceTokenRequest;
use App\Models\DeviceToken;
use Illuminate\Http\Request;

class DeviceTokenController extends Controller
{
    /**
     * updateOrCreate() sur `token` (unique) : réinstallation de l'app sur
     * le même appareil met juste à jour la ligne existante ; un jeton
     * réémis à un autre utilisateur sur le même appareil physique bascule
     * correctement le destinataire, plutôt que de dupliquer.
     */
    public function store(StoreDeviceTokenRequest $request)
    {
        DeviceToken::updateOrCreate(
            ['token' => $request->string('token')->toString()],
            ['user_id' => $request->user()->id, 'platform' => $request->string('platform')->toString()],
        );

        return response()->json(['message' => 'Jeton enregistré.'], 201);
    }

    public function destroy(Request $request, string $token)
    {
        DeviceToken::where('user_id', $request->user()->id)->where('token', $token)->delete();

        return response()->noContent();
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Resources\Chat;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Volontairement minimal : id, nom public abrégé et téléphone (conditionnel).
 * C'est le seul endroit où un numéro peut apparaître dans une réponse
 * /conversations — voir PhoneNumberMaskingTest.
 *
 * @mixin User
 */
class ConversationParticipantResource extends JsonResource
{
    public function __construct($resource, private readonly bool $phoneVisible)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'display_name' => $this->resource?->publicName() ?? 'Compte supprimé',
            'phone' => $this->phoneVisible ? $this->phone : null,
        ];
    }
}

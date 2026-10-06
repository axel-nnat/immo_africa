<?php

declare(strict_types=1);

namespace App\Http\Resources\Chat;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Volontairement minimal : id + téléphone (conditionnel) uniquement.
 * C'est le seul endroit où un numéro peut apparaître dans une réponse
 * /conversations — voir PhoneNumberMaskingTest. Champs d'affichage (nom,
 * rôle, avatar...) délibérément absents tant que je n'ai pas les noms de
 * colonnes réels du modèle User — à compléter dès confirmation.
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
            'phone' => $this->phoneVisible ? $this->phone : null,
        ];
    }
}

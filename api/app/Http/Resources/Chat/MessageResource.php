<?php

declare(strict_types=1);

namespace App\Http\Resources\Chat;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ne filtre volontairement pas le contenu texte libre pour d'éventuels
 * numéros de téléphone tapés par un utilisateur — hors-scope de l'Étape 4
 * (relèverait d'une modération de contenu, pas du modèle de données).
 */
class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'conversation_id' => $this->conversation_id,
            'sender_id' => $this->sender_id,
            'type' => $this->type,
            'content' => $this->content,
            'attachment_url' => $this->attachment_url,
            'metadata' => $this->metadata,
            'read_at' => $this->read_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

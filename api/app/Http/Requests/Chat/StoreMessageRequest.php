<?php

declare(strict_types=1);

namespace App\Http\Requests\Chat;

use App\Models\Message;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Voir StoreConversationRequest — même convention.
        return true;
    }

    /**
     * Un bloc explicite par type plutôt que 'nullable' + Rule::requiredIf
     * mélangés sur les mêmes champs : chaque branche dit précisément ce
     * qu'elle attend, sans dépendre de l'ordre d'évaluation des règles.
     */
    public function rules(): array
    {
        $typeRule = ['required', Rule::in(Message::TYPES)];

        return match ($this->input('type')) {
            Message::TYPE_TEXT => [
                'type' => $typeRule,
                'content' => ['required', 'string', 'max:4000'],
                'attachment_url' => ['prohibited'],
                'metadata' => ['prohibited'],
            ],
            Message::TYPE_PHOTO => [
                'type' => $typeRule,
                'attachment_url' => ['required', 'string', 'url'],
                'content' => ['nullable', 'string', 'max:1000'],
                'metadata' => ['prohibited'],
            ],
            Message::TYPE_LISTING_SHARE => [
                'type' => $typeRule,
                'metadata' => ['required', 'array'],
                'metadata.listing_id' => ['required', 'integer', 'exists:listings,id'],
                'content' => ['nullable', 'string', 'max:500'],
                'attachment_url' => ['prohibited'],
            ],
            Message::TYPE_VISIT_REQUEST => [
                'type' => $typeRule,
                'metadata' => ['required', 'array'],
                'metadata.requested_at' => ['required', 'date', 'after:now'],
                'metadata.note' => ['nullable', 'string', 'max:500'],
                'content' => ['nullable', 'string', 'max:500'],
                'attachment_url' => ['prohibited'],
            ],
            // Type absent ou inconnu : seule la règle 'type' s'applique,
            // Rule::in() rejette proprement toute valeur hors énumération.
            default => ['type' => $typeRule],
        };
    }
}

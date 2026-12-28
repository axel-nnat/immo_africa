<?php

declare(strict_types=1);

namespace App\Http\Resources\Chat;

use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Conversation
 */
class ConversationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $authId = $request->user()?->id;
        $phoneVisible = $this->phone_numbers_revealed_at !== null;

        $otherParticipant = $this->participant_one_id === $authId
            ? $this->participantTwo
            : $this->participantOne;

        return [
            'id' => $this->id,
            'listing_id' => $this->listing_id,
            'listing_title' => $this->whenLoaded('listing', fn () => $this->listing?->title),
            'phone_numbers_visible' => $phoneVisible,
            'other_participant' => new ConversationParticipantResource($otherParticipant, $phoneVisible),
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

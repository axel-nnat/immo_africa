<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;

class ConversationService
{
    /**
     * Idempotent : range toujours la paire de participants par id
     * croissant avant le firstOrCreate, pour que deux utilisateurs qui
     * démarrent chacun une conversation sur la même annonce retombent sur
     * le même enregistrement, quel que soit qui appelle en premier.
     */
    public function findOrCreate(int $listingId, int $userOneId, int $userTwoId): Conversation
    {
        [$participantOneId, $participantTwoId] = $userOneId < $userTwoId
            ? [$userOneId, $userTwoId]
            : [$userTwoId, $userOneId];

        return Conversation::firstOrCreate([
            'listing_id' => $listingId,
            'participant_one_id' => $participantOneId,
            'participant_two_id' => $participantTwoId,
        ]);
    }

    /**
     * @param  array{type: string, content?: ?string, attachment_url?: ?string, metadata?: ?array}  $data  Données déjà validées par StoreMessageRequest.
     */
    public function sendMessage(Conversation $conversation, User $sender, array $data): Message
    {
        $message = $conversation->messages()->create([
            'sender_id' => $sender->id,
            'type' => $data['type'],
            'content' => $data['content'] ?? null,
            'attachment_url' => $data['attachment_url'] ?? null,
            'metadata' => $data['metadata'] ?? null,
        ]);

        // File d'attente (ShouldBroadcast, voir MessageSent) — ne bloque
        // pas la réponse HTTP. ->toOthers() évite un écho au socket de
        // l'expéditeur, qui a déjà le message via la réponse HTTP elle-même.
        broadcast(new MessageSent($message))->toOthers();

        return $message;
    }
}

<?php

declare(strict_types=1);

use App\Models\Conversation;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| ATTENTION — ce fichier existe peut-être déjà (Laravel le crée par
| défaut, même vide/inutilisé). Si c'est le cas, fusionne seulement le
| bloc Broadcast::channel() ci-dessous plutôt que d'écraser.
|--------------------------------------------------------------------------
*/

Broadcast::channel('conversation.{conversationId}', function ($user, int $conversationId): bool {
    $conversation = Conversation::find($conversationId);

    if (! $conversation) {
        return false;
    }

    return $conversation->hasParticipant($user->id);
});

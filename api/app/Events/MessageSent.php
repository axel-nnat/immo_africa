<?php

declare(strict_types=1);

namespace App\Events;

use App\Http\Resources\Chat\MessageResource;
use App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Étape 4, Lot 4A — diffusion temps réel (Tome III 1.4).
 *
 * ShouldBroadcast (mis en file, pas ShouldBroadcastNow) : cohérent avec le
 * modèle "tout ce qui est externe passe par une file" (Section C.2). En
 * local, nécessite un worker de file actif (`php artisan queue:work`) en
 * plus de `php artisan reverb:start` pour que la diffusion parte
 * réellement — sinon le job reste en attente dans la table/le store Redis.
 */
class MessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Message $message)
    {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('conversation.'.$this->message->conversation_id)];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        return [
            'message' => (new MessageResource($this->message))->resolve(),
        ];
    }
}

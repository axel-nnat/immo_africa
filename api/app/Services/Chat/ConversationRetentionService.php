<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Models\Conversation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ConversationRetentionService
{
    /**
     * Archive les conversations anciennes, mais ne les supprime jamais sans
     * demande explicite d'un participant.
     *
     * @return array{archived: int, purged: int}
     */
    public function process(?Carbon $now = null): array
    {
        $now ??= now();
        $cutoff = $now->copy()->subMonths((int) config('immoafrica.conversation_retention_months', 12));

        $archived = Conversation::query()
            ->whereNull('archived_at')
            ->whereNull('purged_at')
            ->where(function ($query) use ($cutoff): void {
                $query->where(function ($query) use ($cutoff): void {
                    $query->whereNotNull('last_message_at')->where('last_message_at', '<=', $cutoff);
                })->orWhere(function ($query) use ($cutoff): void {
                    $query->whereNull('last_message_at')->where('created_at', '<=', $cutoff);
                });
            })
            ->update(['archived_at' => $now]);

        $purgeCandidates = Conversation::query()
            ->whereNull('purged_at')
            ->whereNotNull('purge_requested_at')
            ->where(function ($query) use ($cutoff): void {
                $query->where(function ($query) use ($cutoff): void {
                    $query->whereNotNull('last_message_at')->where('last_message_at', '<=', $cutoff);
                })->orWhere(function ($query) use ($cutoff): void {
                    $query->whereNull('last_message_at')->where('created_at', '<=', $cutoff);
                });
            })
            ->pluck('id');

        $purged = 0;
        foreach ($purgeCandidates as $conversationId) {
            DB::transaction(function () use ($conversationId, &$purged): void {
                $conversation = Conversation::query()->lockForUpdate()->find($conversationId);

                if ($conversation === null) {
                    return;
                }

                $conversation->messages()->delete();
                $conversation->delete();
                $purged++;
            });
        }

        return ['archived' => $archived, 'purged' => $purged];
    }

    public function requestPurge(Conversation $conversation): Conversation
    {
        $conversation->forceFill(['purge_requested_at' => now()])->save();

        return $conversation->fresh();
    }
}

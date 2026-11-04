<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Étape 4, Lot 4A — Messagerie (Tome III 1.4).
 *
 * `participant_one_id` / `participant_two_id` ne codent PAS "qui a
 * initié" — ConversationService::findOrCreate() y range toujours la paire
 * par id croissant, pour que deux utilisateurs qui démarrent chacun une
 * conversation sur la même annonce retombent sur le même enregistrement
 * (idempotence), quel que soit l'ordre d'appel.
 */
class Conversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'listing_id',
        'participant_one_id',
        'participant_two_id',
        'phone_numbers_revealed_at',
        'last_message_at',
        'archived_at',
        'purge_requested_at',
        'purged_at',
    ];

    protected function casts(): array
    {
        return [
            'phone_numbers_revealed_at' => 'datetime',
            'last_message_at' => 'datetime',
            'archived_at' => 'datetime',
            'purge_requested_at' => 'datetime',
            'purged_at' => 'datetime',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function participantOne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'participant_one_id');
    }

    public function participantTwo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'participant_two_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * L'autre participant, relativement à un utilisateur donné. Ne suppose
     * rien sur "qui est le propriétaire" ou "qui est le demandeur" — juste
     * l'autre moitié de la paire.
     */
    public function otherParticipant(User $user): ?User
    {
        if ((int) $this->participant_one_id === $user->id) {
            return $this->participantTwo;
        }

        if ((int) $this->participant_two_id === $user->id) {
            return $this->participantOne;
        }

        return null;
    }

    public function hasParticipant(int $userId): bool
    {
        return $this->participant_one_id === $userId || $this->participant_two_id === $userId;
    }

    /**
     * Conversations où l'utilisateur donné figure dans l'une ou l'autre
     * colonne. Enveloppé dans une closure pour ne jamais laisser le OR
     * "fuiter" sur d'autres conditions déjà présentes sur la requête.
     */
    public function scopeForParticipant(Builder $query, int $userId): Builder
    {
        return $query->where(function (Builder $q) use ($userId) {
            $q->where('participant_one_id', $userId)
                ->orWhere('participant_two_id', $userId);
        });
    }
}

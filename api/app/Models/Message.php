<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Étape 4, Lot 4A — Messagerie (Tome III 1.4).
 *
 * `content` est chiffré au repos (transit + repos, Décision 0024) — même
 * logique de cast que les données d'identité depuis l'Étape 1. Le champ
 * reste interrogeable en clair côté application (le cast déchiffre à la
 * lecture), ce qui permet au bot FAQ du Lot 4B de le lire normalement.
 */
class Message extends Model
{
    use HasFactory;

    public const TYPE_TEXT = 'text';

    public const TYPE_PHOTO = 'photo';

    public const TYPE_LISTING_SHARE = 'listing_share';

    public const TYPE_VISIT_REQUEST = 'visit_request';

    public const TYPES = [
        self::TYPE_TEXT,
        self::TYPE_PHOTO,
        self::TYPE_LISTING_SHARE,
        self::TYPE_VISIT_REQUEST,
    ];

    protected $fillable = [
        'conversation_id',
        'sender_id',
        'type',
        'content',
        'attachment_url',
        'metadata',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'encrypted',
            'metadata' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}

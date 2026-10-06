<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $booking_id
 * @property string|null $from_status
 * @property string $to_status
 * @property int|null $actor_id
 * @property array<string, mixed>|null $metadata
 */
class BookingStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'booking_id',
        'from_status',
        'to_status',
        'actor_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new LogicException('L’historique des statuts de réservation est immuable.');
        });

        static::deleting(static function (): never {
            throw new LogicException('L’historique des statuts de réservation est immuable.');
        });
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}

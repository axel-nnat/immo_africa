<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PreauthorizationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $booking_id
 * @property string $gateway
 * @property string $reference
 * @property PreauthorizationStatus $status
 * @property int $amount
 */
class BookingPreauthorization extends Model
{
    protected $fillable = [
        'booking_id',
        'gateway',
        'reference',
        'status',
        'amount',
        'last_checked_at',
        'captured_at',
        'voided_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'status' => PreauthorizationStatus::class,
            'amount' => 'integer',
            'last_checked_at' => 'datetime',
            'captured_at' => 'datetime',
            'voided_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}

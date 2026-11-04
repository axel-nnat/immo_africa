<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BookingStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property int $id
 * @property int $listing_id
 * @property int $seeker_id
 * @property-read Listing $listing
 * @property-read User $seeker
 * @property BookingStatus $status
 * @property Carbon $start_at
 * @property Carbon $end_at
 * @property int|null $guests_count
 * @property int|null $units
 * @property int|null $unit_price_amount
 * @property int|null $subtotal_amount
 * @property int|null $seeker_fee_amount
 * @property int|null $owner_fee_amount
 * @property int|null $total_amount
 * @property int|null $owner_net_amount
 * @property int|null $seeker_fee_rate_basis_points
 * @property int|null $owner_fee_rate_basis_points
 * @property Carbon|null $response_due_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property string|null $reference
 * @property string|null $idempotency_key
 *
 * `start_at` et `end_at` restent les bornes de séjour ; leur partie heure
 * est normalisée par le service de réservation à minuit, heure de Douala.
 */
class Booking extends Model
{
    use HasFactory;

    public const STATUS_REQUESTED = BookingStatus::Requested->value;

    public const STATUS_ACCEPTED = BookingStatus::Accepted->value;

    /** @deprecated Use STATUS_ACCEPTED. Kept for existing callers. */
    public const STATUS_CONFIRMED = self::STATUS_ACCEPTED;

    protected $fillable = [
        'listing_id',
        'seeker_id',
        'status',
        'start_at',
        'end_at',
        'guests_count',
        'qr_code_token',
        'owner_responded_at',
        'mutual_review_completed_at',
        'reference',
        'units',
        'unit_price_amount',
        'subtotal_amount',
        'seeker_fee_amount',
        'owner_fee_amount',
        'total_amount',
        'owner_net_amount',
        'seeker_fee_rate_basis_points',
        'owner_fee_rate_basis_points',
        'response_hours',
        'response_due_at',
        'preauthorized_at',
        'accepted_at',
        'declined_at',
        'auto_declined_at',
        'payment_failed_at',
        'cancelled_at',
        'completed_at',
        'dispute_evidence_photos',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'units' => 'integer',
            'guests_count' => 'integer',
            'unit_price_amount' => 'integer',
            'subtotal_amount' => 'integer',
            'seeker_fee_amount' => 'integer',
            'owner_fee_amount' => 'integer',
            'total_amount' => 'integer',
            'owner_net_amount' => 'integer',
            'seeker_fee_rate_basis_points' => 'integer',
            'owner_fee_rate_basis_points' => 'integer',
            'response_hours' => 'integer',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'owner_responded_at' => 'datetime',
            'mutual_review_completed_at' => 'datetime',
            'response_due_at' => 'datetime',
            'preauthorized_at' => 'datetime',
            'accepted_at' => 'datetime',
            'declined_at' => 'datetime',
            'auto_declined_at' => 'datetime',
            'payment_failed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
            'dispute_evidence_photos' => 'array',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function seeker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seeker_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderBy('created_at');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function disputes(): MorphMany
    {
        return $this->morphMany(Dispute::class, 'disputable');
    }
}

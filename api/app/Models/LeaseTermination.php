<?php

namespace App\Models;

use App\Enums\DepositReturnStatus;
use App\Enums\TerminationInitiator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $lease_id
 * @property Carbon $effective_date
 * @property Carbon|null $move_out_inspected_at
 * @property int $deposit_deduction_amount
 * @property array<int, array<string, mixed>>|null $move_out_photos
 * @property DepositReturnStatus $deposit_return_status
 * @property-read Lease $lease
 */
class LeaseTermination extends Model
{
    use HasFactory;

    protected $fillable = [
        'lease_id', 'initiated_by', 'notice_given_at', 'effective_date',
        'move_out_photos', 'move_out_inspected_at',
        'deposit_deduction_amount', 'deduction_reason',
        'deposit_return_status', 'deposit_returned_at',
    ];

    protected $casts = [
        'initiated_by' => TerminationInitiator::class,
        'deposit_return_status' => DepositReturnStatus::class,
        'notice_given_at' => 'datetime',
        'effective_date' => 'date',
        'move_out_photos' => 'array',
        'move_out_inspected_at' => 'datetime',
        'deposit_returned_at' => 'datetime',
        'deposit_deduction_amount' => 'integer',
    ];

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    /** Tome II §3.7 : restitution sous 7 jours maximum après l'état des lieux de sortie. */
    public function wasReturnedWithinDeadline(): ?bool
    {
        if (! $this->move_out_inspected_at || ! $this->deposit_returned_at) {
            return null;
        }

        return $this->move_out_inspected_at->diffInDays($this->deposit_returned_at) <= 7;
    }
}

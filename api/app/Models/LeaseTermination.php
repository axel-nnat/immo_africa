<?php

namespace App\Models;

use App\Enums\DepositReturnStatus;
use App\Enums\TerminationInitiator;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class LeaseTermination extends Model
{
    use HasFactory;

    protected $fillable = [
        'lease_id', 'initiated_by', 'notice_given_at', 'effective_date',
        'move_out_photos', 'move_out_inspected_at',
        'deposit_deadline_at', 'dispute_started_at', 'dispute_resolved_at',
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
        'deposit_deadline_at' => 'datetime',
        'dispute_started_at' => 'datetime',
        'dispute_resolved_at' => 'datetime',
        'deposit_returned_at' => 'datetime',
        'deposit_deduction_amount' => 'integer',
    ];

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function disputes(): MorphMany
    {
        return $this->morphMany(Dispute::class, 'disputable');
    }

    /** Tome II §3.7 : restitution sous 7 jours maximum après l'état des lieux de sortie. */
    public function wasReturnedWithinDeadline(): ?bool
    {
        if (! $this->move_out_inspected_at || ! $this->deposit_returned_at) {
            return null;
        }

        return $this->deposit_returned_at <= $this->depositDeadlineAt();
    }

    public function depositDeadlineAt(): Carbon
    {
        $deadline = ($this->deposit_deadline_at ?: $this->move_out_inspected_at->copy()->addDays(7))->copy();

        $disputes = $this->disputes()
            ->whereNotNull('opened_at')
            ->whereNotNull('resolved_at')
            ->get();
        $suspendedSeconds = 0;
        foreach ($disputes as $disputeModel) {
            /** @var Dispute $dispute */
            $dispute = $disputeModel;
            $suspendedSeconds += (int) $dispute->opened_at->diffInSeconds($dispute->resolved_at);
        }

        if ($suspendedSeconds > 0) {
            $deadline->addSeconds($suspendedSeconds);
        }

        return $deadline;
    }
}

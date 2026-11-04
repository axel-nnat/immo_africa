<?php

namespace App\Models;

use App\Enums\DisputeStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Dispute extends Model
{
    use HasFactory;

    protected $fillable = [
        'disputable_type',
        'disputable_id',
        'opened_by',
        'claimant_id',
        'respondent_id',
        'mediator_id',
        'reason',
        'opened_at',
        'status',
        'escalation_due_at',
        'resolution_outcome',
        'retained_amount',
        'resolved_at',
        'escalated_at',
    ];

    protected $casts = [
        'status' => DisputeStatus::class,
        'escalation_due_at' => 'datetime',
        'retained_amount' => 'integer',
        'opened_at' => 'datetime',
        'resolved_at' => 'datetime',
        'escalated_at' => 'datetime',
    ];

    public function disputable(): MorphTo
    {
        return $this->morphTo();
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function claimant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimant_id');
    }

    public function respondent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'respondent_id');
    }

    public function mediator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mediator_id');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(DisputeAudit::class)->latest();
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function isEscalationDue(): bool
    {
        return $this->isActive() && $this->escalation_due_at?->isPast();
    }

    public function involves(User $user): bool
    {
        return in_array($user->id, [$this->claimant_id, $this->respondent_id], true);
    }
}

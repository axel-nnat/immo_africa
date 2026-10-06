<?php

namespace App\Models;

use App\Enums\CommissionBeneficiary;
use App\Enums\CommissionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Commission extends Model
{
    protected $fillable = [
        'agent_id',
        'source_type',
        'source_id',
        'base_amount',
        'rate_basis_points',
        'amount',
        'beneficiary',
        'status',
        'released_at',
        'paid_out_at',
        'payout_reference',
        'cancelled_at',
        'cancel_reason',
    ];

    protected $casts = [
        'agent_id' => 'integer',
        'source_id' => 'integer',
        'base_amount' => 'integer',
        'rate_basis_points' => 'integer',
        'amount' => 'integer',
        'beneficiary' => CommissionBeneficiary::class,
        'status' => CommissionStatus::class,
        'released_at' => 'datetime',
        'paid_out_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}

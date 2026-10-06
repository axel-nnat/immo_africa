<?php

namespace App\Models;

use App\Enums\InstallmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class PaymentInstallment extends Model
{
    protected $fillable = [
        'installment_plan_id',
        'sequence',
        'amount',
        'due_on',
        'penalty_amount',
        'penalty_applied_at',
        'status',
        'paid_at',
    ];

    protected $casts = [
        'sequence' => 'integer',
        'amount' => 'integer',
        'penalty_amount' => 'integer',
        'due_on' => 'date',
        'penalty_applied_at' => 'datetime',
        'status' => InstallmentStatus::class,
        'paid_at' => 'datetime',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(InstallmentPlan::class, 'installment_plan_id');
    }

    /** Les paiements (tentatives) adossés à ce versement : payments.payable = ce versement. */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /** Montant réellement dû : versement + pénalité éventuelle. Toujours multiple de 5. */
    public function totalDue(): int
    {
        return (int) $this->amount + (int) $this->penalty_amount;
    }
}

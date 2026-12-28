<?php

namespace App\Models;

use App\Enums\InstallmentPlanStatus;
use App\Enums\PaymentPurpose;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Échéancier d'un paiement (1 à 3 versements). Un paiement « en une fois » est un échéancier à 1 versement :
 * un seul chemin de code pour tout paiement de bail.
 */
class InstallmentPlan extends Model
{
    protected $fillable = [
        'payable_type',
        'payable_id',
        'payer_id',
        'purpose',
        'total_amount',
        'installments_count',
        'status',
        'completed_at',
    ];

    protected $casts = [
        'purpose' => PaymentPurpose::class,
        'status' => InstallmentPlanStatus::class,
        'total_amount' => 'integer',
        'installments_count' => 'integer',
        'completed_at' => 'datetime',
    ];

    /** @return HasMany<PaymentInstallment, $this> */
    public function installments(): HasMany
    {
        return $this->hasMany(PaymentInstallment::class, 'installment_plan_id')->orderBy('sequence');
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }
}

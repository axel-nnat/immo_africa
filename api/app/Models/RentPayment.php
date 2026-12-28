<?php

namespace App\Models;

use App\Enums\InstallmentPlanStatus;
use App\Enums\RentPaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $lease_id
 * @property int $month_number
 * @property int $rent_amount
 * @property int|null $charges_amount
 * @property Carbon $due_date
 * @property Carbon|null $paid_at
 * @property Carbon|null $reminder_sent_at
 * @property RentPaymentStatus $status
 * @property string|null $quittance_pdf_path
 * @property-read Lease $lease
 * @property-read InstallmentPlan|null $paymentPlan
 */
class RentPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'lease_id', 'month_number', 'due_date', 'rent_amount', 'charges_amount',
        'status', 'paid_at', 'quittance_pdf_path',
        'reminder_sent_at', 'late_alert_sent_at',
    ];

    protected $casts = [
        'status' => RentPaymentStatus::class,
        'due_date' => 'date',
        'paid_at' => 'datetime',
        'reminder_sent_at' => 'datetime',
        'late_alert_sent_at' => 'datetime',
        'rent_amount' => 'integer',
        'charges_amount' => 'integer',
    ];

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    /** Échéancier en cours ou réglé (hors annulés). */
    public function paymentPlan(): MorphOne
    {
        return $this->morphOne(InstallmentPlan::class, 'payable')
            ->where('status', '!=', InstallmentPlanStatus::Cancelled->value);
    }
}

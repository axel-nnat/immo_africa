<?php

namespace App\Models;

use App\Enums\RentPaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}

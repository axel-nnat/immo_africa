<?php

namespace App\Models;

use App\Enums\DepositStatus;
use App\Enums\InstallmentPlanStatus;
use App\Enums\LeaseStatus;
use App\Enums\RentEscrowStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $listing_id
 * @property int $tenant_id
 * @property int $landlord_id
 * @property int $deposit_amount
 * @property LeaseStatus $status
 * @property DepositStatus $deposit_status
 * @property RentEscrowStatus $first_rent_status
 * @property Carbon|null $keys_handed_over_at
 * @property array<int, array<string, mixed>>|null $move_in_photos
 * @property string|null $move_in_notes
 * @property-read Listing $listing
 * @property-read User $tenant
 * @property-read User $landlord
 * @property-read Application|null $application
 * @property-read LeaseTermination|null $termination
 * @property-read InstallmentPlan|null $paymentPlan
 */
class Lease extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_id', 'listing_id', 'tenant_id', 'landlord_id',
        'monthly_rent', 'monthly_charges', 'deposit_amount',
        'starts_at', 'duration_months', 'ends_at',
        'pdf_path', 'signed_at',
        'deposit_status', 'deposit_received_at', 'deposit_released_at',
        'first_rent_status', 'first_rent_received_at', 'keys_handed_over_at', 'first_rent_released_at',
        'status', 'tenant_notice_days', 'landlord_notice_days',
        'move_in_photos', 'move_in_notes',
    ];

    protected $casts = [
        'status' => LeaseStatus::class,
        'deposit_status' => DepositStatus::class,
        'first_rent_status' => RentEscrowStatus::class,
        'starts_at' => 'date',
        'ends_at' => 'date',
        'signed_at' => 'datetime',
        'deposit_received_at' => 'datetime',
        'deposit_released_at' => 'datetime',
        'first_rent_received_at' => 'datetime',
        'keys_handed_over_at' => 'datetime',
        'first_rent_released_at' => 'datetime',
        'monthly_rent' => 'integer',
        'monthly_charges' => 'integer',
        'deposit_amount' => 'integer',
        'move_in_photos' => 'array',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    public function landlord(): BelongsTo
    {
        return $this->belongsTo(User::class, 'landlord_id');
    }

    /** Étape 5, Lot 5C. */
    public function rentPayments(): HasMany
    {
        return $this->hasMany(RentPayment::class);
    }

    /** Étape 5, Lot 5C — un seul processus de résiliation par bail. */
    public function termination(): HasOne
    {
        return $this->hasOne(LeaseTermination::class);
    }

    /** Échéancier en cours ou réglé (hors annulés). */
    public function paymentPlan(): MorphOne
    {
        return $this->morphOne(InstallmentPlan::class, 'payable')
            ->where('status', '!=', InstallmentPlanStatus::Cancelled->value);
    }
}

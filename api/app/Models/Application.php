<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $listing_id
 * @property int $seeker_id
 * @property ApplicationStatus $status
 * @property bool $is_diaspora
 * @property array<string, string>|null $documents
 * @property array<string, string|null>|null $guarantor_info
 * @property Carbon|null $desired_start_date
 * @property int $lease_duration_months
 * @property string|null $security_deposit_months
 * @property Carbon|null $submitted_at
 * @property Carbon|null $owner_decided_at
 * @property string|null $decision_note
 * @property Carbon|null $created_at
 * @property-read Listing|null $listing
 * @property-read User $seeker
 */
class Application extends Model
{
    use HasFactory;

    protected $fillable = [
        'listing_id', 'seeker_id', 'status', 'is_diaspora', 'documents',
        'guarantor_info', 'lease_pdf_path', 'lease_signed_at',
        'desired_start_date', 'lease_duration_months', 'security_deposit_months',
    ];

    protected $casts = [
        'is_diaspora' => 'boolean',
        'documents' => 'array',
        'guarantor_info' => 'array',
        'lease_signed_at' => 'datetime',
        'desired_start_date' => 'date',
        'submitted_at' => 'datetime',
        'owner_decided_at' => 'datetime',
        'status' => ApplicationStatus::class,
    ];

    // Machine à états explicite (transitions nommées et testées une par une)
    // à implémenter à l'Étape 5 — `status` reste une chaîne libre ici pour ne
    // pas anticiper cette conception (voir docs/decisions/0002, point 6).

    /**
     * @return BelongsTo<Listing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function seeker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seeker_id');
    }

    public function payments()
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function reviews()
    {
        return $this->morphMany(Review::class, 'reviewable');
    }
}

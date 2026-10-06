<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Enums\ApplicationStatus;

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
        'status' => ApplicationStatus::class,
    ];

    // Machine à états explicite (transitions nommées et testées une par une)
    // à implémenter à l'Étape 5 — `status` reste une chaîne libre ici pour ne
    // pas anticiper cette conception (voir docs/decisions/0002, point 6).

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }

    public function seeker()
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

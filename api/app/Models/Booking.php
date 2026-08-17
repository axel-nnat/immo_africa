<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'listing_id', 'seeker_id', 'status', 'start_at', 'end_at', 'guests_count',
        'qr_code_token', 'owner_responded_at', 'mutual_review_completed_at',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'owner_responded_at' => 'datetime',
        'mutual_review_completed_at' => 'datetime',
    ];

    // Machine à états à réutiliser/adapter depuis l'Étape 5, formalisée à
    // l'Étape 7 (demandée, pré-autorisée, acceptée, refusée, annulée, terminée).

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

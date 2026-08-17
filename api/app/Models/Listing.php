<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Listing extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'owner_id', 'usage_class', 'property_type', 'price_period', 'title', 'description',
        'price', 'charges', 'deposit_amount', 'surface_m2', 'city', 'neighborhood', 'landmark',
        'lat', 'lng', 'amenities', 'photo_urls', 'status',
    ];

    protected $casts = [
        'amenities' => 'array',
        'photo_urls' => 'array',
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
        'boosted_until' => 'datetime',
    ];

    // La dépendance usage_class -> property_type proposés (jamais un
    // "appartement meublé" si usage_class = business) est une règle
    // applicative posée à l'Étape 2, pas une contrainte de ce squelette.

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function evaluations()
    {
        return $this->hasMany(ListingEvaluation::class);
    }

    public function applications()
    {
        return $this->hasMany(Application::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function boostOrders()
    {
        return $this->hasMany(BoostOrder::class);
    }

    public function agentMandates()
    {
        return $this->hasMany(AgentMandate::class);
    }
}

<?php

namespace App\Models;

use App\Enums\ListingStatus;
use App\Enums\PricePeriod;
use App\Enums\UsageClass;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Listing extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'owner_id', 'usage_class', 'property_type', 'price_period', 'title', 'description',
        'price', 'charges', 'deposit_amount', 'surface_m2', 'city', 'neighborhood', 'landmark',
        'lat', 'lng', 'amenities', 'photo_urls', 'video_url', 'status',
        'risk_score', 'boosted_until', // Lot 2D
    ];

    protected $casts = [
        'usage_class' => UsageClass::class,
        'price_period' => PricePeriod::class,
        'status' => ListingStatus::class,

        'amenities' => 'array',
        'photo_urls' => 'array',

        'lat' => 'decimal:7',
        'lng' => 'decimal:7',
        'surface_m2' => 'decimal:2',
        'indice_immoafrica' => 'decimal:2',
        'risk_score' => 'integer', // Lot 2D

        'published_at' => 'datetime',
        'expires_at' => 'datetime',
        'boosted_until' => 'datetime',
    ];

    // La dépendance usage_class -> property_type est tranchée :
    // App\Enums\PropertyType::allowedFor() + docs/decisions/0014.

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

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ListingStatus::Published);
    }
}

<?php

namespace App\Models;

use App\Enums\BoostOrderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property-read Listing|null $listing
 */
class BoostOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'listing_id', 'owner_id', 'duration_days', 'amount', 'status', 'starts_at', 'ends_at',
    ];

    protected $casts = [
        // Lot 2D : sûr à introduire (même raisonnement qu'usage_class sur
        // Listing, Lot 2A) — aucun code existant avant ce lot ne lisait
        // `status` comme string sur une instance BoostOrder.
        'status' => BoostOrderStatus::class,
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function payments()
    {
        return $this->morphMany(Payment::class, 'payable');
    }
}

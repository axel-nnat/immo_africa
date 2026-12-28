<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $amount
 * @property string|null $currency
 * @property string|null $provider
 * @property string|null $provider_reference
 * @property-read Model|null $payable
 */
class Payment extends Model
{
    use HasFactory;

    public const SIMULATED_PREFIX = 'SIM';

    protected $fillable = [
        'payer_id', 'payable_type', 'payable_id', 'type', 'amount',
        'provider', 'provider_reference', 'status', 'paid_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
    ];

    // Relation polymorphique — voir docs/decisions/0002, point 4.
    public function payable()
    {
        return $this->morphTo();
    }

    public function payer()
    {
        return $this->belongsTo(User::class, 'payer_id');
    }

    /** Paiement sans argent réel (décision 0042), reconnaissable à sa référence. */
    public function isSimulated(): bool
    {
        return str_starts_with((string) $this->provider_reference, self::SIMULATED_PREFIX);
    }
}

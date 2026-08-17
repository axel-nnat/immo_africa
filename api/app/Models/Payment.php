<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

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
}

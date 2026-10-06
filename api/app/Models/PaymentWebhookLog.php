<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Journal des notifications de paiement reçues (valides ET rejetées).
 * Jamais de clé secrète ni de token stockés : seulement leur présence.
 */
class PaymentWebhookLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'provider',
        'provider_reference',
        'payment_id',
        'signature_valid',
        'token_present',
        'outcome',
        'ip',
        'payload',
    ];

    protected $casts = [
        'signature_valid' => 'boolean',
        'token_present' => 'boolean',
        'payload' => 'array',
    ];
}

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $listing_id
 * @property string $name
 * @property string $phone
 * @property string|null $message
 * @property Carbon|null $handled_at
 * @property string $status
 * @property string|null $note
 * @property Carbon $created_at
 */
class ContactRequest extends Model
{
    /** Suivi d'une demande, de l'appel jusqu'à la location. */
    public const STATUSES = ['to_call', 'called', 'visit', 'won', 'lost'];

    public const OPEN_STATUSES = ['to_call', 'called', 'visit'];

    protected $fillable = ['listing_id', 'name', 'phone', 'message', 'status', 'note'];

    protected $attributes = ['status' => 'to_call'];

    protected $casts = [
        'handled_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Listing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}

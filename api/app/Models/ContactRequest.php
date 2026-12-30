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
 * @property Carbon $created_at
 */
class ContactRequest extends Model
{
    protected $fillable = ['listing_id', 'name', 'phone', 'message'];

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

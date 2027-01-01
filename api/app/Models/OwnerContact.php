<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Propriétaire qui confie un bien à l'équipe pendant le lancement : pour
 * savoir qui appeler quand un visiteur est intéressé. Jamais montré au public.
 *
 * @property int $id
 * @property string $name
 * @property string $phone
 * @property string|null $notes
 */
class OwnerContact extends Model
{
    protected $fillable = ['name', 'phone', 'notes'];

    /**
     * @return HasMany<Listing, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }
}

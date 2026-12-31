<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Page vue ou lien cliqué. `visitor` est un identifiant tiré au hasard par le
 * navigateur et renouvelé chaque jour : il compte les visiteurs sans les suivre.
 */
class SiteEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['type', 'day', 'visitor', 'path', 'target', 'label', 'kind', 'source', 'device'];

    protected $casts = [
        'day' => 'date',
    ];
}

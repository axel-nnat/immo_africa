<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NeighborhoodIndex extends Model
{
    use HasFactory;

    protected $table = 'neighborhood_indices';

    protected $fillable = [
        'city', 'neighborhood', 'infrastructure_score', 'security_score',
        'economic_dynamism_score', 'price_evolution_score', 'index_value',
        'listings_sample_size', 'computed_at',
    ];

    protected $casts = [
        'computed_at' => 'datetime',
    ];

    // Le calcul réel (Tome III 3.4) arrive à l'Étape 11 — service isolé et
    // testé, comme le score de fiabilité et l'Indice ImmoAfrica.
}

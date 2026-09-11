<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SavedSearch extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'name', 'criteria', 'is_active', 'last_checked_at'];

    protected $casts = [
        'criteria' => 'array',
        'is_active' => 'boolean',
        'last_checked_at' => 'datetime',
    ];

    // Limite de 5 alertes actives par utilisateur (Tome III 1.3) : à vérifier
    // côté service à l'Étape 3, pas une contrainte de base de données.

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ListingEvaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'listing_id', 'inspector_id', 'category_scores', 'weighted_scores',
        'final_index', 'risk_flags', 'inspected_at',
    ];

    protected $casts = [
        'category_scores' => 'array',
        'weighted_scores' => 'array',
        'final_index' => 'decimal:2', // Lot 2C : évite les comparaisons string/float fragiles
        'risk_flags' => 'array',
        'inspected_at' => 'datetime',
    ];

    // Le calcul de l'Indice ImmoAfrica (moyenne pondérée sur 6 catégories,
    // Tome II 2.2-2.3) est un service isolé et testé à l'Étape 2 — jamais une
    // méthode noyée dans un contrôleur (même exigence que le score de
    // fiabilité, Tome II 1.5). Voir App\Services\Inspection\IndiceImmoAfricaService.

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }

    public function inspector()
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function scores()
    {
        return $this->hasMany(ListingEvaluationScore::class);
    }
}

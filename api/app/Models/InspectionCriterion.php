<?php

namespace App\Models;

use App\Enums\InspectionCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InspectionCriterion extends Model
{
    protected $fillable = [
        'number', 'category', 'label', 'normative_basis', 'universality_rationale', 'display_order',
    ];

    protected $casts = [
        'category' => InspectionCategory::class,
    ];

    public function scores(): HasMany
    {
        return $this->hasMany(ListingEvaluationScore::class);
    }
}

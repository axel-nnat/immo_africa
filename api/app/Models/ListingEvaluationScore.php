<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingEvaluationScore extends Model
{
    protected $fillable = ['listing_evaluation_id', 'inspection_criterion_id', 'score'];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(ListingEvaluation::class, 'listing_evaluation_id');
    }

    /**
     * @return BelongsTo<InspectionCriterion, $this>
     */
    public function criterion(): BelongsTo
    {
        return $this->belongsTo(InspectionCriterion::class, 'inspection_criterion_id');
    }
}

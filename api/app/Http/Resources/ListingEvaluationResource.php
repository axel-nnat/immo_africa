<?php

namespace App\Http\Resources;

use App\Models\ListingEvaluation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ListingEvaluation
 */
class ListingEvaluationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'listing_id' => $this->listing_id,
            'inspector_id' => $this->inspector_id,
            'category_scores' => $this->category_scores,
            'weighted_scores' => $this->weighted_scores,
            'final_index' => $this->final_index,
            // Tome II 2.4 : "le locataire y trouve la garantie qu'aucune
            // information n'a été dissimulée" — les points de vigilance
            // restent visibles, pas seulement le chiffre final.
            'risk_flags' => $this->risk_flags ?? [],
            'inspected_at' => $this->inspected_at,
            'created_at' => $this->created_at,
        ];
    }
}

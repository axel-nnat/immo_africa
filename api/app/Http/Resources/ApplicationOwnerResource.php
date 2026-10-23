<?php

namespace App\Http\Resources;

use App\Services\Applications\ApplicationDocumentRequirements;
use App\Services\ReliabilityScoreService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Vue propriétaire — Tome II §3.4 : "les documents originaux ne sont jamais
 * divulgués : seul un score de fiabilité accompagne la candidature."
 * Ni `documents` ni `guarantor_info` ne doivent JAMAIS apparaître ici.
 */
class ApplicationOwnerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $requirements = app(ApplicationDocumentRequirements::class);

        return [
            'id' => $this->id,
            'listing_id' => $this->listing_id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'seeker_reliability_score' => $this->seekerReliabilityScore(),
            'is_diaspora' => (bool) $this->is_diaspora,
            'documents_complete' => $requirements->isComplete($this->resource),
            'guarantor_provided' => ! empty($this->guarantor_info['full_name'] ?? null),
            'desired_start_date' => $this->desired_start_date?->toDateString(),
            'lease_duration_months' => $this->lease_duration_months,
            'security_deposit_months' => $this->security_deposit_months !== null
                ? (float) $this->security_deposit_months
                : null,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
        ];
    }

    private function seekerReliabilityScore(): ?int
    {
        // NOTE : suppose App\Services\ReliabilityScoreService::calculate(User $user): int
        // (service créé à l'Étape 1, cf. conventions "même pattern que IndiceImmoAfricaService").
        // Si le nom réel diffère, un seul renommage ici suffit — voir MANIFEST.md.
        if (! class_exists(ReliabilityScoreService::class)) {
            return null;
        }

        return app(ReliabilityScoreService::class)->calculate($this->seeker);
    }
}

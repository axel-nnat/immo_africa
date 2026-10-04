<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Listing;
use App\Services\Listings\ModerationSlaService;
use App\Services\Listings\RiskScoreService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Listing
 */
class ListingModerationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'owner' => [
                'id' => $this->owner->id,
                'name' => $this->owner->name,
                'verification_level' => $this->owner->verification_level,
                'land_title_verified' => $this->owner->land_title_verified,
            ],
            'usage_class' => $this->usage_class->value,
            'property_type' => $this->property_type,
            'title' => $this->title,
            'description' => $this->description,
            'price' => $this->price,
            'price_period' => $this->price_period->value,
            'city' => $this->city,
            'neighborhood' => $this->neighborhood,
            'landmark' => $this->landmark,
            'photo_count' => count($this->photo_urls ?? []),
            'photo_urls' => $this->photo_urls ?? [],
            'video_url' => $this->video_url,
            'video_processing_status' => $this->video_processing_status,
            'media' => [
                'failed_count' => $this->failedMediaCount(),
            ],
            'sla' => $this->moderation_submitted_at === null
                ? null
                : app(ModerationSlaService::class)->forSubmission($this->moderation_submitted_at),
            'flags' => app(RiskScoreService::class)->explain($this->resource),
            'risk_score' => $this->risk_score,
            'status' => $this->status->value,
            'moderation_submitted_at' => $this->moderation_submitted_at?->toIso8601String(),
            'moderation_decided_at' => $this->moderation_decided_at?->toIso8601String(),
            'moderation_reason_code' => $this->moderation_reason_code,
            'moderation_message' => $this->moderation_message,
        ];
    }

    private function failedMediaCount(): int
    {
        $failedPhotos = collect($this->photo_urls ?? [])
            ->filter(static fn (mixed $photo): bool => is_array($photo) && ($photo['status'] ?? null) === 'failed')
            ->count();

        return $failedPhotos + ($this->video_processing_status === 'failed' ? 1 : 0);
    }
}

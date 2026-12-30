<?php

declare(strict_types=1);

namespace App\Services\Listings;

use App\Enums\LeaseStatus;
use App\Enums\ListingModerationDecision;
use App\Enums\ListingStatus;
use App\Exceptions\ListingModerationConflict;
use App\Models\Lease;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\ListingModerationDecisionNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class ListingModerationService
{
    public function __construct(private readonly RiskScoreService $riskScoreService) {}

    public function submit(Listing $listing): Listing
    {
        return DB::transaction(function () use ($listing): Listing {
            $locked = Listing::query()->lockForUpdate()->findOrFail($listing->getKey());

            if (! in_array($locked->status, [ListingStatus::Draft, ListingStatus::Rejected, ListingStatus::Archived], true)) {
                throw new ListingModerationConflict('Seule une annonce en brouillon, rejetée ou archivée peut être soumise.');
            }
            if (Lease::query()->where('listing_id', $locked->id)->where('status', '!=', LeaseStatus::Terminated->value)->exists()) {
                throw new ListingModerationConflict('Ce bien est loué : l’annonce pourra revenir en ligne à la fin du bail.');
            }

            $riskScore = $this->riskScoreService->calculate($locked);
            $locked->forceFill([
                'status' => ListingStatus::PendingModeration,
                'risk_score' => $riskScore,
                'moderation_submitted_at' => now(),
                'moderation_decided_at' => null,
                'moderation_reason_code' => null,
                'moderation_message' => null,
                'sla_warning_sent_at' => null,
                'sla_breach_sent_at' => null,
            ])->save();

            return $locked->refresh();
        }, attempts: 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateOwnerContent(Listing $listing, array $attributes): Listing
    {
        return DB::transaction(function () use ($listing, $attributes): Listing {
            $locked = Listing::query()->lockForUpdate()->findOrFail($listing->getKey());
            $locked->fill($attributes);

            if ($locked->isDirty()) {
                $this->markForReviewIfPublished($locked);
                $locked->save();
            }

            return $locked->refresh();
        }, attempts: 3);
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     */
    public function appendPhotos(Listing $listing, array $entries): Listing
    {
        return DB::transaction(function () use ($listing, $entries): Listing {
            $locked = Listing::query()->lockForUpdate()->findOrFail($listing->getKey());
            $photos = $locked->photo_urls ?? [];
            $offset = count($photos);

            foreach ($entries as $index => &$entry) {
                $entry['order'] = $offset + $index;
            }
            unset($entry);

            $locked->photo_urls = [...$photos, ...$entries];
            $this->markForReviewIfPublished($locked);
            $locked->save();

            return $locked->refresh();
        }, attempts: 3);
    }

    /**
     * Retire une photo et renumérote les suivantes. Renvoie null si l'annonce
     * ne contient pas cette photo.
     */
    public function removePhoto(Listing $listing, string $photoId): ?Listing
    {
        return DB::transaction(function () use ($listing, $photoId): ?Listing {
            $locked = Listing::query()->lockForUpdate()->findOrFail($listing->getKey());
            $photos = $locked->photo_urls ?? [];
            $remaining = array_values(array_filter(
                $photos,
                static fn (mixed $photo): bool => ! is_array($photo) || ($photo['id'] ?? null) !== $photoId,
            ));

            if (count($remaining) === count($photos)) {
                return null;
            }

            foreach ($remaining as $index => $photo) {
                if (is_array($photo)) {
                    $remaining[$index]['order'] = $index;
                }
            }

            $locked->photo_urls = $remaining;
            $this->markForReviewIfPublished($locked);
            $locked->save();

            return $locked->refresh();
        }, attempts: 3);
    }

    public function markMediaChangeForReview(Listing $listing): Listing
    {
        return DB::transaction(function () use ($listing): Listing {
            $locked = Listing::query()->lockForUpdate()->findOrFail($listing->getKey());

            $wasPublished = $this->markForReviewIfPublished($locked);
            if ($wasPublished) {
                $locked->save();
            }

            return $locked->refresh();
        }, attempts: 3);
    }

    public function markVideoUploadPending(Listing $listing): Listing
    {
        return DB::transaction(function () use ($listing): Listing {
            $locked = Listing::query()->lockForUpdate()->findOrFail($listing->getKey());
            $wasPublished = $this->markForReviewIfPublished($locked);
            $locked->video_processing_status = 'pending';
            if ($wasPublished) {
                $locked->forceFill([
                    'sla_warning_sent_at' => null,
                    'sla_breach_sent_at' => null,
                ]);
            }
            $locked->save();

            return $locked->refresh();
        }, attempts: 3);
    }

    public function decide(
        Listing $listing,
        User $admin,
        ListingModerationDecision $decision,
        ?string $reasonCode = null,
        ?string $message = null,
    ): Listing {
        return DB::transaction(function () use ($listing, $admin, $decision, $reasonCode, $message): Listing {
            $locked = Listing::query()->lockForUpdate()->findOrFail($listing->getKey());

            if ($locked->status !== ListingStatus::PendingModeration) {
                throw new ListingModerationConflict('Cette annonce a déjà été traitée ou n’est pas en modération.');
            }

            if ($decision === ListingModerationDecision::Approve && $this->hasMediaInProcessing($locked)) {
                throw new ListingModerationConflict(
                    'L’approbation est impossible tant que le traitement des médias n’est pas terminé.',
                    'media_processing',
                );
            }

            $statusBefore = $locked->status->value;
            $statusAfter = $decision->resultingStatus();
            $now = now();

            $locked->forceFill([
                'status' => $statusAfter,
                'moderation_decided_at' => $now,
                'moderation_reason_code' => $decision === ListingModerationDecision::Reject ? $reasonCode : null,
                'moderation_message' => $decision === ListingModerationDecision::Approve ? null : $message,
            ]);

            if ($decision === ListingModerationDecision::Approve) {
                $locked->published_at = $now;
            }

            $locked->save();

            DB::table('admin_logs')->insert([
                'admin_id' => $admin->getKey(),
                'action' => 'listing.moderation.'.$decision->value,
                'subject_type' => Listing::class,
                'subject_id' => $locked->getKey(),
                'metadata' => json_encode([
                    'status_before' => $statusBefore,
                    'status_after' => $statusAfter->value,
                    'reason_code' => $reasonCode,
                    'message' => $message,
                ], JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $listingId = (int) $locked->getKey();
            $ownerId = (int) $locked->owner_id;
            $title = (string) $locked->title;
            $decisionMessage = $message ?? '';
            $decisionLabel = match ($decision) {
                ListingModerationDecision::Approve => 'approved',
                ListingModerationDecision::Reject => 'rejected',
                ListingModerationDecision::RequestCorrection => 'correction_requested',
            };

            DB::afterCommit(function () use ($listingId, $ownerId, $title, $decisionLabel, $decisionMessage): void {
                try {
                    $owner = User::query()->find($ownerId);
                    if ($owner === null) {
                        Log::warning('Listing moderation notification skipped: owner no longer exists.', [
                            'listing_id' => $listingId,
                            'owner_id' => $ownerId,
                        ]);

                        return;
                    }

                    $owner->notify(new ListingModerationDecisionNotification(
                        $listingId,
                        $title,
                        $decisionLabel,
                        $decisionMessage,
                    ));
                } catch (Throwable $exception) {
                    Log::error('Unable to enqueue listing moderation notification.', [
                        'listing_id' => $listingId,
                        'owner_id' => $ownerId,
                        'exception' => $exception,
                    ]);
                }
            });

            return $locked->refresh();
        }, attempts: 3);
    }

    /**
     * Phase de lancement : une annonce mise en ligne par l'équipe (rôle admin)
     * n'a pas à repasser par sa propre file de modération. Elle est publiée
     * dès que ses médias sont prêts ; sinon elle attend la fin du traitement.
     */
    public function publishIfTeamListing(Listing $listing): Listing
    {
        $fresh = $listing->fresh() ?? $listing;
        $owner = User::query()->find($fresh->owner_id);

        if (! $this->isTeamListing($fresh, $owner) || $owner === null
            || $fresh->status !== ListingStatus::PendingModeration || $this->hasMediaInProcessing($fresh)) {
            return $fresh;
        }

        try {
            return $this->decide($fresh, $owner, ListingModerationDecision::Approve);
        } catch (ListingModerationConflict) {
            // Traitée entre-temps ou médias encore en cours : rien à faire de plus.
            return $fresh->refresh();
        }
    }

    private function isTeamListing(Listing $listing, ?User $owner = null): bool
    {
        if (! (bool) config('immoafrica.launch_mode')) {
            return false;
        }
        $owner ??= User::query()->find($listing->owner_id);

        return $owner?->role === 'admin';
    }

    private function markForReviewIfPublished(Listing $listing): bool
    {
        if ($listing->status !== ListingStatus::Published || $this->isTeamListing($listing)) {
            return false;
        }

        $listing->forceFill([
            'status' => ListingStatus::PendingModeration,
            'risk_score' => $this->riskScoreService->calculate($listing),
            'moderation_submitted_at' => now(),
            'moderation_decided_at' => null,
            'moderation_reason_code' => null,
            'moderation_message' => null,
            'sla_warning_sent_at' => null,
            'sla_breach_sent_at' => null,
        ]);

        return true;
    }

    private function hasMediaInProcessing(Listing $listing): bool
    {
        foreach ($listing->photo_urls ?? [] as $photo) {
            if (is_array($photo) && in_array($photo['status'] ?? null, ['pending', 'processing'], true)) {
                return true;
            }
        }

        return in_array($listing->video_processing_status, ['pending', 'processing'], true);
    }
}

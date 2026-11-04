<?php

namespace App\Services\Disputes;

use App\Enums\DisputeStatus;
use App\Models\Booking;
use App\Models\Dispute;
use App\Models\DisputeAudit;
use App\Models\Lease;
use App\Models\LeaseTermination;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\DisputeStatusChangedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DisputeService
{
    public function open(LeaseTermination|Booking $disputable, User $openedBy, string $reason): Dispute
    {
        $parties = $this->parties($disputable);

        if (! in_array($openedBy->id, $parties, true)) {
            throw ValidationException::withMessages(['dispute' => 'Seule une partie au dossier peut ouvrir un litige.']);
        }

        if ($this->hasActiveFor($disputable)) {
            throw ValidationException::withMessages(['dispute' => 'Un litige actif existe déjà pour ce dossier.']);
        }

        return DB::transaction(function () use ($disputable, $openedBy, $reason, $parties): Dispute {
            $dispute = Dispute::create([
                'disputable_type' => $disputable->getMorphClass(),
                'disputable_id' => $disputable->getKey(),
                'opened_by' => $openedBy->id,
                'claimant_id' => $openedBy->id,
                'respondent_id' => collect($parties)->first(fn (int $id): bool => $id !== $openedBy->id),
                'reason' => $reason,
                'status' => DisputeStatus::Open,
            ]);

            DisputeAudit::create([
                'dispute_id' => $dispute->id,
                'actor_id' => $openedBy->id,
                'from_status' => null,
                'to_status' => DisputeStatus::Open->value,
                'action' => 'opened',
            ]);

            if ($disputable instanceof LeaseTermination) {
                $disputable->update(['deposit_return_status' => 'disputed']);
                $disputable->lease()->update(['status' => 'disputed']);
            }

            return $dispute->load('audits');
        });
    }

    public function transition(Dispute $dispute, User $actor, DisputeStatus $target): Dispute
    {
        $allowed = match ($dispute->status) {
            DisputeStatus::Open => [DisputeStatus::InProgress, DisputeStatus::Escalated],
            DisputeStatus::InProgress => [DisputeStatus::Resolved, DisputeStatus::Escalated],
            DisputeStatus::Escalated => [DisputeStatus::InProgress, DisputeStatus::Resolved],
            DisputeStatus::Resolved => [],
        };

        if (! in_array($target, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'Cette transition de litige est interdite.']);
        }

        return DB::transaction(function () use ($dispute, $actor, $target): Dispute {
            $from = $dispute->status;
            $dispute->update([
                'status' => $target,
                'resolved_at' => $target === DisputeStatus::Resolved ? now() : null,
                'escalated_at' => $target === DisputeStatus::Escalated ? now() : $dispute->escalated_at,
            ]);
            DisputeAudit::create([
                'dispute_id' => $dispute->id,
                'actor_id' => $actor->id,
                'from_status' => $from->value,
                'to_status' => $target->value,
                'action' => 'status_changed',
            ]);

            $parties = User::query()->whereIn('id', [$dispute->claimant_id, $dispute->respondent_id])->get();
            foreach ($parties as $party) {
                $party->notify(new DisputeStatusChangedNotification($dispute, $target->value));
            }

            return $dispute->fresh('audits');
        });
    }

    public function hasActiveFor(LeaseTermination|Booking $disputable): bool
    {
        return $disputable->disputes()
            ->whereIn('status', array_map(fn (DisputeStatus $status): string => $status->value, [
                DisputeStatus::Open,
                DisputeStatus::InProgress,
                DisputeStatus::Escalated,
            ]))
            ->exists();
    }

    /** @return list<int> */
    private function parties(LeaseTermination|Booking $disputable): array
    {
        if ($disputable instanceof LeaseTermination) {
            /** @var Lease $lease */
            $lease = $disputable->lease;

            return [$lease->tenant_id, $lease->landlord_id];
        }

        /** @var Listing $listing */
        $listing = $disputable->listing;

        return [$disputable->seeker_id, $listing->owner_id];
    }
}

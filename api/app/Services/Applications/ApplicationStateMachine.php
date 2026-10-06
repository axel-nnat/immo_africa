<?php

namespace App\Services\Applications;

use App\Enums\ApplicationStatus;
use App\Exceptions\InvalidApplicationTransitionException;
use App\Models\Application;
use Illuminate\Support\Facades\DB;

/**
 * Étape 5, Lot 5A — machine à états explicite sur `applications`
 * (Tome II §3.4, transitions nommées, testées une par une, jamais de
 * booléens épars).
 */
class ApplicationStateMachine
{
    /** @var array<string, list<string>> */
    private const TRANSITIONS = [
        'draft' => ['submitted', 'withdrawn'],
        'submitted' => ['under_review', 'withdrawn'],
        'under_review' => ['forwarded_to_owner', 'rejected', 'withdrawn'],
        'forwarded_to_owner' => ['accepted', 'rejected', 'withdrawn'],
        'accepted' => ['lease_signed'],
        'rejected' => [],
        'withdrawn' => [],
        'lease_signed' => [],
    ];

    public function __construct(
        private readonly ApplicationDocumentRequirements $documentRequirements
    ) {
    }

    public function canTransition(Application $application, ApplicationStatus $to): bool
    {
        $from = $application->status;
        $allowed = in_array($to->value, self::TRANSITIONS[$from->value] ?? [], true);

        if (! $allowed) {
            return false;
        }

        // Un dossier incomplet ne peut jamais dépasser under_review —
        // c'est ce qui garantit que le propriétaire ne voit une candidature
        // qu'une fois le dossier vérifié (Tome II §3.4).
        if ($to === ApplicationStatus::ForwardedToOwner && ! $this->documentRequirements->isComplete($application)) {
            return false;
        }

        return true;
    }

    /**
     * @throws InvalidApplicationTransitionException
     */
    public function transition(Application $application, ApplicationStatus $to, array $context = []): Application
    {
        $from = $application->status;

        if (! $this->canTransition($application, $to)) {
            $reason = ($to === ApplicationStatus::ForwardedToOwner && ! $this->documentRequirements->isComplete($application))
                ? 'Dossier incomplet : ' . implode(', ', $this->documentRequirements->validate($application))
                : '';

            throw new InvalidApplicationTransitionException($application, $from, $to, $reason);
        }

        return DB::transaction(function () use ($application, $to, $context) {
            $application->status = $to;

            if ($to === ApplicationStatus::Submitted) {
                $application->submitted_at = now();
            }

            if (in_array($to, [ApplicationStatus::Accepted, ApplicationStatus::Rejected], true)) {
                $application->owner_decided_at = now();
                $application->decision_note = $context['note'] ?? null;
            }

            $application->save();

            return $application->refresh();
        });
    }
}

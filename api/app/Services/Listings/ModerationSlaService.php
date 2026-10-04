<?php

declare(strict_types=1);

namespace App\Services\Listings;

use Carbon\CarbonImmutable;
use DateTimeInterface;

final class ModerationSlaService
{
    /**
     * @return array{deadline_at: string, elapsed_minutes: int, remaining_minutes: int, state: 'ok'|'warning'|'breached'}
     */
    public function forSubmission(DateTimeInterface $submittedAt, ?DateTimeInterface $now = null): array
    {
        $slaMinutes = (int) config('moderation.sla_minutes');
        $warningMinutes = (int) config('moderation.warning_minutes');
        $submitted = CarbonImmutable::instance($submittedAt);
        $current = $now === null
            ? CarbonImmutable::now((string) config('moderation.timezone'))
            : CarbonImmutable::instance($now);
        $deadline = $submitted->addMinutes($slaMinutes);
        $elapsedSeconds = max(0, $current->getTimestamp() - $submitted->getTimestamp());
        $elapsedMinutes = intdiv($elapsedSeconds, 60);
        $remainingSeconds = max(0, $deadline->getTimestamp() - $current->getTimestamp());

        return [
            'deadline_at' => $deadline->toIso8601String(),
            'elapsed_minutes' => $elapsedMinutes,
            'remaining_minutes' => (int) ceil($remainingSeconds / 60),
            'state' => $elapsedMinutes >= $slaMinutes
                ? 'breached'
                : ($elapsedMinutes >= $warningMinutes ? 'warning' : 'ok'),
        ];
    }
}

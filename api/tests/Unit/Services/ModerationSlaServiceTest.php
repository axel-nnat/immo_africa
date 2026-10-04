<?php

use App\Services\Listings\ModerationSlaService;
use Carbon\CarbonImmutable;

it('classifie exactement les bornes des alertes SLA', function (int $elapsed, int $remaining, string $state): void {
    config([
        'moderation.sla_minutes' => 120,
        'moderation.warning_minutes' => 90,
        'moderation.timezone' => 'UTC',
    ]);

    $submittedAt = CarbonImmutable::parse('2026-10-04 10:00:00', 'UTC');
    $sla = app(ModerationSlaService::class)->forSubmission(
        $submittedAt,
        $submittedAt->addMinutes($elapsed),
    );

    expect($sla)->toMatchArray([
        'deadline_at' => '2026-10-04T12:00:00+00:00',
        'elapsed_minutes' => $elapsed,
        'remaining_minutes' => $remaining,
        'state' => $state,
    ]);
})->with([
    '89 minutes' => [89, 31, 'ok'],
    '90 minutes' => [90, 30, 'warning'],
    '119 minutes' => [119, 1, 'warning'],
    '120 minutes' => [120, 0, 'breached'],
    '121 minutes' => [121, 0, 'breached'],
]);

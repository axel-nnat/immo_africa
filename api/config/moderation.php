<?php

$slaMinutes = (int) env('MODERATION_SLA_MINUTES', 120);
$warningMinutes = (int) env('MODERATION_WARNING_MINUTES', 90);
$watchIntervalMinutes = (int) env('MODERATION_WATCH_INTERVAL_MINUTES', 10);

if ($slaMinutes <= 0 || $warningMinutes < 0 || $warningMinutes >= $slaMinutes) {
    throw new InvalidArgumentException('MODERATION_WARNING_MINUTES must be non-negative and less than MODERATION_SLA_MINUTES.');
}

if ($watchIntervalMinutes < 1 || $watchIntervalMinutes > 59) {
    throw new InvalidArgumentException('MODERATION_WATCH_INTERVAL_MINUTES must be between 1 and 59.');
}

return [
    'sla_minutes' => $slaMinutes,
    'warning_minutes' => $warningMinutes,
    'watch_interval_minutes' => $watchIntervalMinutes,
    'timezone' => env('MODERATION_TIMEZONE', 'Africa/Douala'),
];

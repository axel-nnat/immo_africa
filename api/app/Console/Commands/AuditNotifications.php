<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Notifications\NotificationAuditRegistry;
use Illuminate\Console\Command;

final class AuditNotifications extends Command
{
    protected $signature = 'notifications:audit';

    protected $description = 'Audite les canaux et la longueur SMS des notifications (lecture seule).';

    public function handle(): int
    {
        $rows = array_map(static function (array $row): array {
            return [
                class_basename($row['class']),
                implode(', ', array_map(static fn (string $channel): string => class_basename($channel), $row['channels'])),
                $row['critical'] ? 'oui' : 'non',
                $row['sms'] ? 'oui' : 'non',
                $row['encoding'] === null ? '—' : sprintf('%s (%d segment%s)', $row['encoding'], $row['segments'], $row['segments'] === 1 ? '' : 's'),
            ];
        }, NotificationAuditRegistry::audit());

        $this->table(['Notification', 'Canaux via()', 'Critique', 'toSms()', 'Longueur SMS'], $rows);

        return self::SUCCESS;
    }
}

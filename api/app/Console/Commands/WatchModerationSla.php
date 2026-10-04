<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\ModerationSlaAlertNotification;
use App\Services\Listings\ModerationSlaService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class WatchModerationSla extends Command
{
    protected $signature = 'moderation:watch-sla';

    protected $description = 'Envoie les alertes de délai de modération aux administrateurs.';

    public function handle(ModerationSlaService $slaService): int
    {
        $admins = User::query()->where('role', 'admin')->get();
        if ($admins->isEmpty()) {
            Log::warning('Aucun administrateur disponible pour les alertes SLA de modération.');

            return self::SUCCESS;
        }

        $now = CarbonImmutable::now((string) config('moderation.timezone'));
        $sent = 0;

        Listing::query()
            ->where('status', ListingStatus::PendingModeration)
            ->whereNotNull('moderation_submitted_at')
            ->orderBy('moderation_submitted_at')
            ->orderBy('id')
            ->chunk(100, function ($listings) use ($slaService, $now, $admins, &$sent): void {
                foreach ($listings as $listing) {
                    $sla = $slaService->forSubmission($listing->moderation_submitted_at, $now);
                    $submissionAt = $listing->moderation_submitted_at->format('Y-m-d H:i:s');

                    if ($sla['state'] !== 'ok' && $this->reserveAlert($listing, 'sla_warning_sent_at', $submissionAt, $now)) {
                        $this->notifyAdmins($admins, $listing, 'warning', $sla['remaining_minutes']);
                        $sent++;
                    }

                    if ($sla['state'] === 'breached' && $this->reserveAlert($listing, 'sla_breach_sent_at', $submissionAt, $now)) {
                        $this->notifyAdmins($admins, $listing, 'breached', $sla['elapsed_minutes']);
                        $sent++;
                    }
                }
            });

        $this->info("Alertes SLA envoyées : {$sent}");

        return self::SUCCESS;
    }

    private function reserveAlert(
        Listing $listing,
        string $marker,
        string $submissionAt,
        CarbonImmutable $now,
    ): bool {
        return DB::table('listings')
            ->where('id', $listing->getKey())
            ->where('status', ListingStatus::PendingModeration->value)
            ->where('moderation_submitted_at', $submissionAt)
            ->whereNull($marker)
            ->update([$marker => $now]) === 1;
    }

    /**
     * @param  Collection<int, User>  $admins
     */
    private function notifyAdmins(Collection $admins, Listing $listing, string $state, int $minutes): void
    {
        $notification = new ModerationSlaAlertNotification((int) $listing->getKey(), $state, $minutes);

        foreach ($admins as $admin) {
            $admin->notify($notification);
        }
    }
}

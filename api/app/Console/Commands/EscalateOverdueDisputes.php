<?php

namespace App\Console\Commands;

use App\Enums\DisputeStatus;
use App\Models\Dispute;
use App\Models\User;
use App\Services\Disputes\DisputeService;
use Illuminate\Console\Command;

class EscalateOverdueDisputes extends Command
{
    protected $signature = 'disputes:escalate-overdue';

    protected $description = 'Escalade les litiges dont le délai maximal est dépassé';

    public function handle(DisputeService $service): int
    {
        $count = 0;
        Dispute::query()
            ->whereIn('status', [DisputeStatus::Open->value, DisputeStatus::InProgress->value])
            ->whereNotNull('escalation_due_at')
            ->where('escalation_due_at', '<=', now())
            ->each(function (Dispute $dispute) use ($service, &$count): void {
                $actor = User::findOrFail($dispute->mediator_id ?: $dispute->claimant_id);
                $service->transition($dispute, $actor, DisputeStatus::Escalated);
                $count++;
            });

        $this->info("Litiges escaladés : {$count}");

        return self::SUCCESS;
    }
}

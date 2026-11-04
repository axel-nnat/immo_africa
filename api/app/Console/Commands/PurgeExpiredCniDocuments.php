<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeExpiredCniDocuments extends Command
{
    protected $signature = 'users:purge-expired-cni';

    protected $description = 'Supprime les fichiers CNI dont la durée de conservation est dépassée';

    public function handle(): int
    {
        $cutoff = now()->subMonths((int) config('immoafrica.cni_retention_months', 60));
        $purged = 0;

        User::query()
            ->whereNotNull('cni_verified_at')
            ->where('cni_verified_at', '<=', $cutoff)
            ->whereNotNull('cni_document_paths')
            ->chunkById(100, function ($users) use (&$purged): void {
                foreach ($users as $user) {
                    $paths = $user->cni_document_paths ?? [];
                    Storage::disk('local')->delete($paths);
                    $user->forceFill(['cni_document_paths' => null])->saveQuietly();
                    $purged++;
                }
            });

        $this->info("Documents CNI purgés : {$purged}");

        return self::SUCCESS;
    }
}

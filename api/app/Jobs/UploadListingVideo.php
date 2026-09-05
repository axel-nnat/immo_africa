<?php

namespace App\Jobs;

use App\Models\Listing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

/**
 * Transfère la vidéo courte d'une annonce vers R2. Pas de réencodage
 * (docs/decisions/0012 : un vrai pipeline ffmpeg est hors budget de cette
 * étape) — simple transfert depuis le stockage local temporaire, en file
 * pour ne jamais bloquer la requête HTTP (fichier potentiellement
 * volumineux, connexion 3G).
 */
class UploadListingVideo implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        private readonly int $listingId,
        private readonly string $tempPath,
        private readonly string $targetKey,
    ) {}

    public function handle(): void
    {
        $local = Storage::disk('local');

        if (! $local->exists($this->tempPath)) {
            return;
        }

        $disk = Storage::disk('r2');
        $disk->put($this->targetKey, $local->get($this->tempPath));
        $local->delete($this->tempPath);

        Listing::whereKey($this->listingId)->update([
            'video_url' => $disk->url($this->targetKey),
        ]);
    }
}

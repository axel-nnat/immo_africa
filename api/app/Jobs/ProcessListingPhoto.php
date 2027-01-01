<?php

namespace App\Jobs;

use App\Models\Listing;
use App\Services\Listings\ListingModerationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Laravel\Facades\Image;
use Throwable;

/**
 * Compresse/redimensionne une photo d'annonce (Prompt Maître Étape 2,
 * point 2 : "traite cela en job de file d'attente, jamais en synchrone").
 * Génère 3 variantes et met à jour l'entrée correspondante dans
 * listings.photo_urls (json) sous verrou de ligne — un job concurrent sur
 * une autre photo de la même annonce ne doit jamais écraser cette
 * mise à jour (photo_urls est un seul champ JSON partagé par toutes les
 * photos de l'annonce).
 *
 * Nécessite `composer require intervention/image intervention/image-laravel`
 * (non installé par ce lot — pas d'accès Packagist depuis le bac à sable).
 */
class ProcessListingPhoto implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const VARIANTS = [
        'thumbnail' => 320,
        'medium' => 900,
        'large' => 1600,
    ];

    public int $tries = 3;

    public function __construct(
        private readonly int $listingId,
        private readonly string $photoId,
        private readonly string $originalKey,
    ) {}

    public function handle(): void
    {
        $disk = Storage::disk('r2');

        if (! $disk->exists($this->originalKey)) {
            $this->markFailed();

            return;
        }

        $variants = [];

        foreach (self::VARIANTS as $name => $maxWidth) {
            $image = Image::read($disk->get($this->originalKey))->scaleDown(width: $maxWidth);
            // Filigrane discret sur les grandes photos : elles ne peuvent pas être reprises ailleurs sans la marque.
            if ($name !== 'thumbnail') {
                $this->watermark($image);
            }
            $variantKey = $this->variantKey($name);

            $disk->put($variantKey, (string) $image->toJpeg(quality: 78));
            $variants["{$name}_url"] = $disk->url($variantKey);
        }

        $this->updatePhotoEntry([...$variants, 'status' => 'processed']);

        // Annonce de l'équipe en attente de ses photos : elle part en ligne dès qu'elles sont prêtes.
        $listing = Listing::find($this->listingId);
        if ($listing !== null) {
            app(ListingModerationService::class)->publishIfTeamListing($listing);
        }
    }

    private function watermark(ImageInterface $image): void
    {
        $path = resource_path('images/watermark.png');
        if (! is_file($path)) {
            return;
        }
        $width = max(120, (int) round($image->width() * 0.22));
        $mark = Image::read($path)->scaleDown(width: $width);
        $margin = max(10, (int) round($image->width() * 0.02));
        $image->place($mark, 'bottom-right', $margin, $margin, 60);
    }

    public function failed(Throwable $exception): void
    {
        $this->markFailed();
    }

    private function variantKey(string $variant): string
    {
        return "listings/{$this->listingId}/photos/{$this->photoId}/{$variant}.jpg";
    }

    private function markFailed(): void
    {
        $this->updatePhotoEntry(['status' => 'failed']);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function updatePhotoEntry(array $changes): void
    {
        DB::transaction(function () use ($changes) {
            /** @var Listing $listing */
            $listing = Listing::whereKey($this->listingId)->lockForUpdate()->firstOrFail();

            $photos = $listing->photo_urls ?? [];

            foreach ($photos as $index => $photo) {
                if (($photo['id'] ?? null) === $this->photoId) {
                    $photos[$index] = [...$photo, ...$changes];
                    break;
                }
            }

            $listing->photo_urls = $photos;
            $listing->save();
        });
    }
}

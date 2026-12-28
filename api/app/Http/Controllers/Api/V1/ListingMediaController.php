<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreListingPhotoRequest;
use App\Http\Requests\StoreListingVideoRequest;
use App\Http\Resources\ListingResource;
use App\Http\Responses\ApiResponse;
use App\Jobs\ProcessListingPhoto;
use App\Jobs\UploadListingVideo;
use App\Models\Listing;
use App\Services\Listings\ListingModerationService;
use App\Services\Security\AntivirusScannerContract;
use App\Support\StoredFileName;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Upload photos/vidéo (Prompt Maître Étape 2, point 2). Réutilise
 * photo_urls (json, existant — décision 0013) et video_url (décision
 * 0015). Upload de l'original en synchrone (simple transfert), traitement
 * lourd (compression photo) en job de file (Section C.2).
 *
 * Correctif de clôture Étape 2 : contrôle antivirus ajouté sur chaque
 * fichier (Tome III 6.1 — "chaque fichier téléversé", pas seulement la
 * CNI). Réutilise AntivirusScannerContract, dont le commentaire d'origine
 * (Étape 1) anticipait déjà explicitement ce cas d'usage. Chaque fichier
 * est d'abord mis en scène sur le disque local (nom unique, voir
 * StoredFileName), scanné, puis seulement
 * transféré vers R2 si propre.
 */
class ListingMediaController extends Controller
{
    private const MAX_PHOTOS = 20;

    public function __construct(
        private readonly AntivirusScannerContract $antivirusScanner,
        private readonly ListingModerationService $moderation,
    ) {}

    public function storePhotos(StoreListingPhotoRequest $request, Listing $listing): JsonResponse
    {
        $existingCount = count($listing->photo_urls ?? []);
        $files = array_values((array) $request->file('photos'));

        if ($existingCount + count($files) > self::MAX_PHOTOS) {
            return ApiResponse::error(
                sprintf('Maximum %d photos par annonce (%d déjà présentes).', self::MAX_PHOTOS, $existingCount),
                status: 422,
            );
        }

        $local = Storage::disk('local');
        $stagedPaths = [];

        foreach ($files as $file) {
            $stagedPaths[] = $file->storeAs('tmp/listing-photos', StoredFileName::for($file), 'local');
        }

        foreach ($stagedPaths as $stagedPath) {
            if (! $this->antivirusScanner->scan($local->path($stagedPath))) {
                $local->delete($stagedPaths);

                return ApiResponse::error('Un des fichiers a été refusé par le contrôle antivirus.', status: 422);
            }
        }

        $disk = Storage::disk('r2');
        $pendingEntries = [];

        foreach ($stagedPaths as $index => $stagedPath) {
            $file = $files[$index];
            $photoId = (string) Str::uuid();
            $originalKey = "listings/{$listing->id}/photos/{$photoId}/original.{$file->extension()}";

            $disk->put($originalKey, $local->get($stagedPath));
            $local->delete($stagedPath);

            $pendingEntries[] = [
                'id' => $photoId,
                'order' => $existingCount + $index,
                'status' => 'pending',
                'original_key' => $originalKey,
                'thumbnail_url' => null,
                'medium_url' => null,
                'large_url' => null,
            ];
        }

        // Les entrées "pending" doivent être persistées AVANT la mise en
        // file : un job Redis quasi instantané qui ne trouverait pas
        // encore son entrée perdrait silencieusement sa mise à jour
        // (ProcessListingPhoto::updatePhotoEntry()).
        try {
            $listing = $this->moderation->appendPhotos($listing, $pendingEntries);
        } catch (\Throwable $exception) {
            $disk->delete(array_column($pendingEntries, 'original_key'));
            throw $exception;
        }

        foreach ($pendingEntries as $entry) {
            ProcessListingPhoto::dispatch($listing->id, $entry['id'], $entry['original_key']);
        }

        return ApiResponse::success(
            new ListingResource($listing->fresh()),
            count($pendingEntries) > 1 ? 'Photos ajoutées, compression en cours.' : 'Photo ajoutée, compression en cours.',
            201,
        );
    }

    public function destroyPhoto(Request $request, Listing $listing, string $photoId): JsonResponse
    {
        if (! $request->user()->can('update', $listing)) {
            return ApiResponse::error('Action non autorisée.', status: 403);
        }

        $listing = $this->moderation->removePhoto($listing, $photoId);

        if ($listing === null) {
            return ApiResponse::error('Photo introuvable.', status: 404);
        }

        // Fichiers supprimés après la base : en cas d'échec il reste un fichier
        // orphelin, jamais une annonce qui pointe vers une image absente.
        Storage::disk('r2')->deleteDirectory("listings/{$listing->id}/photos/{$photoId}");

        return ApiResponse::success(new ListingResource($listing), 'Photo retirée.');
    }

    public function storeVideo(StoreListingVideoRequest $request, Listing $listing): JsonResponse
    {
        $file = $request->file('video');
        $local = Storage::disk('local');
        $tempPath = $file->storeAs('tmp/listing-videos', StoredFileName::for($file), 'local');

        if (! $this->antivirusScanner->scan($local->path($tempPath))) {
            $local->delete($tempPath);

            return ApiResponse::error('Le fichier vidéo a été refusé par le contrôle antivirus.', status: 422);
        }

        $targetKey = "listings/{$listing->id}/video.".$file->extension();

        $listing = $this->moderation->markVideoUploadPending($listing);
        UploadListingVideo::dispatch($listing->id, $tempPath, $targetKey);

        return ApiResponse::success(new ListingResource($listing->fresh()), 'Vidéo reçue, envoi en cours.', 202);
    }
}

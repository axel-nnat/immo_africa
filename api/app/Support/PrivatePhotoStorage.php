<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\Security\AntivirusScannerContract;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Photos d'état des lieux : disque privé, jamais une adresse publique.
 * Elles sont réduites et réencodées, ce qui retire aussi la position GPS.
 */
final class PrivatePhotoStorage
{
    private const DISK = 'local';

    public function __construct(private readonly AntivirusScannerContract $antivirusScanner) {}

    /**
     * @param  array<int, UploadedFile>  $files
     * @return list<array{path: string, taken_at: string}>|null null si l'antivirus refuse un fichier
     */
    public function store(array $files, string $directory): ?array
    {
        foreach ($files as $file) {
            if (! $this->antivirusScanner->scan((string) $file->getRealPath())) {
                return null;
            }
        }

        $photos = [];
        foreach ($files as $file) {
            $path = $directory.'/'.Str::uuid().'.jpg';
            $image = Image::read((string) $file->getRealPath())->scaleDown(1200, 1200);
            Storage::disk(self::DISK)->put($path, (string) $image->toJpeg(quality: 75));
            $photos[] = ['path' => $path, 'taken_at' => now()->toIso8601String()];
        }

        return $photos;
    }

    /** @param array<int, array<string, mixed>>|null $photos */
    public function contents(?array $photos, int $index): ?string
    {
        $path = $photos[$index]['path'] ?? null;

        return is_string($path) ? Storage::disk(self::DISK)->get($path) : null;
    }
}

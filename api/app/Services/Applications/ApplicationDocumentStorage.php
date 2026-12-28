<?php

namespace App\Services\Applications;

use App\Services\Security\AntivirusScannerContract;
use App\Support\StoredFileName;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Pièces d'un dossier de location : disque privé `local`, comme les CNI
 * (docs/decisions/0009). Aucune route ne les sert, et leurs chemins ne sont
 * jamais choisis par le client.
 */
class ApplicationDocumentStorage
{
    private const DISK = 'local';

    public function __construct(private readonly AntivirusScannerContract $antivirusScanner) {}

    /**
     * @param  array<string, UploadedFile>  $files
     * @return array<string, string>|null null si un fichier est refusé par l'antivirus (rien n'est alors conservé).
     */
    public function store(int $seekerId, array $files): ?array
    {
        $paths = [];

        foreach ($files as $key => $file) {
            $paths[$key] = (string) $file->storeAs("applications/{$seekerId}", StoredFileName::for($file), self::DISK);

            if (! $this->antivirusScanner->scan(Storage::disk(self::DISK)->path($paths[$key]))) {
                $this->delete($paths);

                return null;
            }
        }

        return $paths;
    }

    /**
     * @param  array<array-key, string>|null  $paths
     */
    public function delete(?array $paths): void
    {
        Storage::disk(self::DISK)->delete(array_values($paths ?? []));
    }
}

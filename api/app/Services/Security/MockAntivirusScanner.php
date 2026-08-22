<?php

namespace App\Services\Security;

/**
 * Mock antivirus (Tome III 6.1 : "analyse antivirus de chaque fichier
 * téléversé avant stockage"). Service générique, pas spécifique à la CNI —
 * réutilisable à l'Étape 2 pour les photos d'annonces. Un nom de fichier
 * contenant "infected" est refusé, pour pouvoir tester le rejet sans
 * dépendre d'un vrai moteur.
 *
 * Point d'extension : brancher un vrai moteur (ex. ClamAV, VirusTotal) en
 * implémentant AntivirusScannerContract, puis en changeant le binding dans
 * AppServiceProvider::register() (piloté par ANTIVIRUS_DRIVER en .env).
 */
class MockAntivirusScanner implements AntivirusScannerContract
{
    public function scan(string $absolutePath): bool
    {
        return ! str_contains($absolutePath, 'infected');
    }
}

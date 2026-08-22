<?php

namespace App\Services\Verification;

/**
 * Mock OCR (Tome II 1.3, étape 6). Simule une lecture automatique qui
 * réussit la plupart du temps, pour pouvoir exercer le chemin de relecture
 * manuelle prévu par le texte ("avec relecture manuelle en cas d'échec de
 * la lecture automatique") sans dépendre du hasard dans les tests : un nom
 * de fichier contenant "fail" force l'échec.
 *
 * Point d'extension : brancher un vrai fournisseur OCR en implémentant
 * OcrServiceContract, puis en changeant le binding dans
 * AppServiceProvider::register() (piloté par OCR_DRIVER en .env).
 */
class MockOcrService implements OcrServiceContract
{
    public function extract(string $frontPath, string $backPath): OcrResult
    {
        if (str_contains($frontPath, 'fail') || str_contains($backPath, 'fail')) {
            return new OcrResult(successful: false, confidence: 0.35);
        }

        return new OcrResult(
            successful: true,
            extractedCniNumber: 'CM'.random_int(100000000, 999999999),
            confidence: 0.92,
        );
    }
}

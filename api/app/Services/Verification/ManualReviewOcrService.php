<?php

namespace App\Services\Verification;

/**
 * Utilisé tant qu'aucun fournisseur OCR réel n'est branché : ne valide jamais
 * une CNI, l'envoie toujours en relecture manuelle. C'est le comportement hors
 * des environnements local et testing (voir AppServiceProvider::register()).
 */
class ManualReviewOcrService implements OcrServiceContract
{
    public function extract(string $frontPath, string $backPath): OcrResult
    {
        return new OcrResult(successful: false);
    }
}

<?php

namespace App\Services\Security;

interface AntivirusScannerContract
{
    /**
     * @return bool true si le fichier est propre.
     */
    public function scan(string $absolutePath): bool;
}

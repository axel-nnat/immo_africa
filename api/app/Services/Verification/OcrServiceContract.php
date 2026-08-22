<?php

namespace App\Services\Verification;

interface OcrServiceContract
{
    public function extract(string $frontPath, string $backPath): OcrResult;
}

<?php

namespace App\Services\Commission;

use App\Services\Commission\Contracts\CommissionContextResolver;
use Illuminate\Database\Eloquent\Model;

/** Résolveur par défaut : aucune transaction n'est commissionnable tant qu'aucun lien agent n'est branché. */
final class NullCommissionContextResolver implements CommissionContextResolver
{
    public function resolve(Model $source): ?CommissionContext
    {
        return null;
    }
}

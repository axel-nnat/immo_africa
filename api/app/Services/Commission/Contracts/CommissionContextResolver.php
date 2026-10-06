<?php

namespace App\Services\Commission\Contracts;

use App\Services\Commission\CommissionContext;
use Illuminate\Database\Eloquent\Model;

/**
 * Point d'extension : « cette transaction a-t-elle été générée par un agent certifié, et sur quelle base ? »
 * L'implémentation réelle dépend des mandats et des annonces (Étape 9) : elle sera branchée au Lot 6C-3.
 */
interface CommissionContextResolver
{
    /** Renvoie null quand la transaction n'est pas commissionnable (pas d'agent, mauvaise finalité…). */
    public function resolve(Model $source): ?CommissionContext;
}

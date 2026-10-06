<?php

use App\Models\User;
use App\Services\Commission\CommissionContext;
use App\Services\Commission\CommissionRate;
use App\Services\Commission\Contracts\CommissionContextResolver;
use Illuminate\Database\Eloquent\Model;

/** Résolveur de test : toute source est commissionnable pour l'agent donné, sur la base et au taux donnés. */
final class FakeCommissionResolver implements CommissionContextResolver
{
    public function __construct(private User $agent, private int $base, private float $percent) {}

    public function resolve(Model $source): ?CommissionContext
    {
        return new CommissionContext($this->agent, $this->base, CommissionRate::fromPercent($this->percent));
    }
}

/** Branche le résolveur de test dans le conteneur. */
function bindFakeResolver(User $agent, int $base = 75000, float $percent = 4.0): void
{
    app()->bind(CommissionContextResolver::class, fn () => new FakeCommissionResolver($agent, $base, $percent));
}

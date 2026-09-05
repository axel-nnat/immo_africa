<?php

namespace App\Jobs;

use App\Services\Listings\BoostOrderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Job planifié (Prompt Maître Étape 2, point 5). À enregistrer dans le
 * planificateur — voir résumé de session (contenu de app/Console/Kernel.php
 * non disponible, patch ciblé plutôt que réécriture à l'aveugle).
 */
class ExpireBoostOrders implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(BoostOrderService $boostOrderService): void
    {
        $boostOrderService->expireDue();
    }
}

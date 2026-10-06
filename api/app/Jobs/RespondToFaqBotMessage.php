<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Message;
use App\Services\Chat\FaqBotService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Étape 4, Lot 4B. Appel externe (IA) — file d'attente obligatoire,
 * jamais synchrone (Section C.2).
 */
class RespondToFaqBotMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(public readonly Message $message)
    {
    }

    public function handle(FaqBotService $bot): void
    {
        $bot->respond($this->message);
    }
}

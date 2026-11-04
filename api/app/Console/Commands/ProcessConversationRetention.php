<?php

namespace App\Console\Commands;

use App\Services\Chat\ConversationRetentionService;
use Illuminate\Console\Command;

class ProcessConversationRetention extends Command
{
    protected $signature = 'conversations:process-retention';

    protected $description = 'Archive les conversations anciennes et purge celles dont la suppression est demandée';

    public function handle(ConversationRetentionService $retention): int
    {
        $result = $retention->process();

        $this->info("Conversations archivées : {$result['archived']}");
        $this->info("Conversations purgées : {$result['purged']}");

        return self::SUCCESS;
    }
}

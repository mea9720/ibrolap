<?php

namespace App\Console\Commands;

use App\Services\OfferService;
use Illuminate\Console\Command;

class SyncOfferStatuses extends Command
{
    protected $signature = 'offers:sync-statuses';

    protected $description = 'Activate scheduled offers and expire offers whose UTC window has ended.';

    public function handle(OfferService $offerService): int
    {
        $counts = $offerService->synchronizeStatuses();

        $this->info(sprintf(
            'Offer statuses synchronized: %d activated, %d expired.',
            $counts['activated'],
            $counts['expired'],
        ));

        return self::SUCCESS;
    }
}

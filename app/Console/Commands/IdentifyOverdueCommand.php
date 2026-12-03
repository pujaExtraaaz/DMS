<?php

namespace App\Console\Commands;

use App\Domains\Payment\Services\OverdueFollowupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class IdentifyOverdueCommand extends Command
{
    protected $signature = 'dms:identify-overdue';

    protected $description = 'Identify overdue invoices and sync follow-up tasks without duplicates';

    public function handle(OverdueFollowupService $service): int
    {
        $result = $service->sync();

        Log::info('dms:identify-overdue', $result);
        $this->info(sprintf(
            'Overdue follow-ups synced. Opened: %d, Updated: %d, Closed: %d',
            $result['opened'],
            $result['updated'],
            $result['closed']
        ));

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Services\CurrencyService;
use Illuminate\Console\Command;

class FetchCurrencyRates extends Command
{
    protected $signature = 'fetch:currencies';

    protected $description = 'Fetch latest currency rates and store in DB';

    public function handle(CurrencyService $service): int
    {
        $this->info('Fetching currency rates...');

        $result = $service->fetchAndStore();

        $this->info("New rates inserted: {$result['fetched']}");
        $this->info("Rates skipped (already exists): {$result['skipped']}");

        foreach ($result['errors'] as $error) {
            $this->warn($error);
        }

        return self::SUCCESS;
    }
}

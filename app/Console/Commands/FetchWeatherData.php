<?php

namespace App\Console\Commands;

use App\Services\WeatherService;
use Illuminate\Console\Command;

class FetchWeatherData extends Command
{
    protected $signature   = 'fetch:weather';
    protected $description = 'Fetch current weather data from OpenWeatherMap and store in DB';

    public function handle(WeatherService $service): int
    {
        $this->info('Fetching weather data...');

        $result = $service->fetchAndStore();

        $this->info("Cities fetched: {$result['fetched']}");

        if ($result['errors']) {
            foreach ($result['errors'] as $err) {
                $this->warn($err);
            }
        }

        return self::SUCCESS;
    }
}

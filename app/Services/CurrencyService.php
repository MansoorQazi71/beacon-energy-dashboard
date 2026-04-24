<?php

namespace App\Services;

use App\Models\CurrencyRate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CurrencyService
{
    private string $apiKey;
    private string $baseUrl;
    private string $baseCurrency;
    private array  $targets;

    public function __construct()
    {
        $this->apiKey       = config('services.exchangerate.key');
        $this->baseUrl      = config('services.exchangerate.base_url');
        $this->baseCurrency = strtoupper(config('services.exchangerate.base_currency', 'USD'));
        $this->targets      = array_map(
            'strtoupper',
            explode(',', config('services.exchangerate.targets', 'EUR,GBP,JPY,PKR,AED'))
        );
    }

    /**
     * Fetch latest rates from the API and persist them.
     *
     * @return array{fetched: int, skipped: int, errors: string[]}
     */
    public function fetchAndStore(): array
    {
        $today   = Carbon::today()->toDateString();
        $fetched = 0;
        $skipped = 0;
        $errors  = [];

        try {
            $response = Http::timeout(15)
                ->get("{$this->baseUrl}/{$this->apiKey}/latest/{$this->baseCurrency}");

            if (! $response->successful()) {
                throw new \RuntimeException("HTTP {$response->status()}: {$response->body()}");
            }

            $data = $response->json();

            if (($data['result'] ?? '') !== 'success') {
                throw new \RuntimeException($data['error-type'] ?? 'Unknown API error');
            }

            $rates = $data['conversion_rates'] ?? [];

            foreach ($this->targets as $target) {
                if (! isset($rates[$target])) {
                    $errors[] = "Rate not found for {$target}";
                    continue;
                }

                $updated = CurrencyRate::updateOrCreate(
                    [
                        'base_currency'   => $this->baseCurrency,
                        'target_currency' => $target,
                        'rate_date'       => $today,
                    ],
                    ['rate' => $rates[$target]]
                );

                $updated->wasRecentlyCreated ? $fetched++ : $skipped++;
            }
        } catch (\Throwable $e) {
            Log::error('CurrencyService error: ' . $e->getMessage());
            $errors[] = $e->getMessage();
        }

        return compact('fetched', 'skipped', 'errors');
    }

    public function getBaseCurrency(): string { return $this->baseCurrency; }
    public function getTargets(): array       { return $this->targets; }
}

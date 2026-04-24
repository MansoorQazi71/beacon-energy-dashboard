<?php

namespace App\Services;

use App\Models\WeatherData;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class WeatherService
{
    private string $apiKey;
    private string $baseUrl;
    private array  $cities;

    public function __construct()
    {
        $this->apiKey  = config('services.openweather.key');
        $this->baseUrl = config('services.openweather.base_url');
        $this->cities  = array_map(
            'trim',
            explode(',', config('services.openweather.cities', 'London,New York,Tokyo'))
        );
    }

    /**
     * Fetch current weather for all configured cities and persist.
     *
     * @return array{fetched: int, errors: string[]}
     */
    public function fetchAndStore(): array
    {
        $fetched = 0;
        $errors  = [];

        foreach ($this->cities as $city) {
            try {
                $response = Http::timeout(10)
                    ->get("{$this->baseUrl}/weather", [
                        'q'     => $city,
                        'appid' => $this->apiKey,
                        'units' => 'metric',
                    ]);

                if (! $response->successful()) {
                    throw new \RuntimeException("HTTP {$response->status()} for {$city}: {$response->body()}");
                }

                $d = $response->json();

                WeatherData::create([
                    'city'                => $d['name'],
                    'country'             => $d['sys']['country'] ?? null,
                    'temperature'         => $d['main']['temp'],
                    'feels_like'          => $d['main']['feels_like'],
                    'temp_min'            => $d['main']['temp_min'],
                    'temp_max'            => $d['main']['temp_max'],
                    'humidity'            => $d['main']['humidity'],
                    'pressure'            => $d['main']['pressure'],
                    'wind_speed'          => $d['wind']['speed'] ?? 0,
                    'wind_deg'            => $d['wind']['deg'] ?? null,
                    'weather_main'        => $d['weather'][0]['main'],
                    'weather_description' => $d['weather'][0]['description'],
                    'weather_icon'        => $d['weather'][0]['icon'] ?? null,
                    'visibility'          => $d['visibility'] ?? null,
                    'clouds'              => $d['clouds']['all'] ?? null,
                    'lat'                 => $d['coord']['lat'] ?? null,
                    'lon'                 => $d['coord']['lon'] ?? null,
                    'recorded_at'         => Carbon::now(),
                ]);

                $fetched++;
            } catch (\Throwable $e) {
                Log::error("WeatherService error for {$city}: " . $e->getMessage());
                $errors[] = $e->getMessage();
            }
        }

        return compact('fetched', 'errors');
    }

    public function getCities(): array { return $this->cities; }
}

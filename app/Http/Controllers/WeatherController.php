<?php

namespace App\Http\Controllers;

use App\Models\WeatherData;
use App\Services\WeatherService;
use Illuminate\Http\Request;

class WeatherController extends Controller
{
    public function index(Request $request)
    {
        $city  = $request->get('city');
        $hours = (int) $request->get('hours', 48);
        $hours = in_array($hours, [12, 24, 48, 72]) ? $hours : 48;

        // All cities we have data for
        $availableCities = WeatherData::distinct()
            ->orderBy('city')
            ->pluck('city');

        // Default to first city if none selected
        if (! $city && $availableCities->isNotEmpty()) {
            $city = $availableCities->first();
        }

        // Latest snapshot per city
        $latestWeather = WeatherData::latestPerCity();

        // Hourly history for selected city
        $history = $city ? WeatherData::tempHistory($city, $hours) : collect();

        $chartData = [
            'labels'      => $history->map(fn($w) => $w->recorded_at->format('M d H:i'))->toArray(),
            'temperature' => $history->pluck('temperature')->toArray(),
            'humidity'    => $history->pluck('humidity')->toArray(),
            'wind'        => $history->pluck('wind_speed')->toArray(),
        ];

        // Stats for selected city
        $stats = $history->isNotEmpty() ? [
            'min_temp'   => number_format($history->min('temperature'), 1),
            'max_temp'   => number_format($history->max('temperature'), 1),
            'avg_temp'   => number_format($history->avg('temperature'), 1),
            'avg_hum'    => number_format($history->avg('humidity'), 0),
            'avg_wind'   => number_format($history->avg('wind_speed'), 1),
            'readings'   => $history->count(),
        ] : null;

        return view('weather.index', compact(
            'city', 'hours', 'availableCities',
            'latestWeather', 'history', 'chartData', 'stats'
        ));
    }

    public function refresh(WeatherService $service)
    {
        $result = $service->fetchAndStore();

        $msg = "Fetched weather for {$result['fetched']} city/cities.";
        if ($result['errors']) {
            $msg .= ' Errors: ' . implode('; ', $result['errors']);
        }

        return back()->with('success', $msg);
    }
}

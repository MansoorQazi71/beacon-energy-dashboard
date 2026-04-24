<?php

namespace App\Http\Controllers;

use App\Models\CurrencyRate;
use App\Models\WeatherData;
use App\Services\CurrencyService;
use App\Services\WeatherService;
use Illuminate\Support\Facades\Config;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $city = $request->string('city')->toString();
        $hours = (int) $request->integer('hours', 48);
        $hours = in_array($hours, [12, 24, 48, 72], true) ? $hours : 48;

        $availableCities = WeatherData::query()->distinct()->orderBy('city')->pluck('city');
        if ($city === '' && $availableCities->isNotEmpty()) {
            $city = $availableCities->first();
        }

        $latestWeather = WeatherData::latestPerCity();
        $weatherHistory = $city !== '' ? WeatherData::tempHistory($city, $hours) : collect();

        $weatherChartData = [
            'labels' => $weatherHistory->map(fn (WeatherData $row) => $row->recorded_at->format('M d H:i'))->toArray(),
            'temperature' => $weatherHistory->pluck('temperature')->toArray(),
            'humidity' => $weatherHistory->pluck('humidity')->toArray(),
        ];

        $baseCurrency = strtoupper((string) Config::get('services.exchangerate.base_currency', 'USD'));
        $latestCurrencyRates = CurrencyRate::latestByTarget($baseCurrency);
        $currencyRows = CurrencyRate::recentHistory($baseCurrency, 14);
        $currencyLabels = $currencyRows
            ->pluck('rate_date')
            ->map(fn ($date) => $date->format('M d'))
            ->unique()
            ->values()
            ->toArray();
        $labelIndex = array_flip($currencyLabels);
        $currencyHistory = $currencyRows->groupBy('target_currency');

        $currencyChartData = [
            'labels' => $currencyLabels,
            'datasets' => $currencyHistory->map(function ($rows, $currency) use ($currencyLabels, $labelIndex) {
                $series = array_fill(0, count($currencyLabels), null);

                foreach ($rows as $row) {
                    $label = $row->rate_date->format('M d');
                    $idx = $labelIndex[$label] ?? null;
                    if ($idx !== null) {
                        $series[$idx] = $row->rate;
                    }
                }

                return [
                    'label' => $currency,
                    'data' => $series,
                ];
            })->values()->toArray(),
        ];

        return view('dashboard', compact(
            'city',
            'hours',
            'availableCities',
            'latestWeather',
            'latestCurrencyRates',
            'weatherChartData',
            'currencyChartData',
            'baseCurrency',
        ));
    }

    public function refresh(WeatherService $weatherService, CurrencyService $currencyService): RedirectResponse
    {
        $weatherResult = $weatherService->fetchAndStore();
        $currencyResult = $currencyService->fetchAndStore();

        $message = "Weather fetched: {$weatherResult['fetched']}. Currency inserted: {$currencyResult['fetched']}, skipped: {$currencyResult['skipped']}.";

        $errors = array_merge($weatherResult['errors'], $currencyResult['errors']);
        if ($errors !== []) {
            $message .= ' Errors: '.implode(' | ', $errors);
        }

        return to_route('dashboard')->with('success', $message);
    }
}

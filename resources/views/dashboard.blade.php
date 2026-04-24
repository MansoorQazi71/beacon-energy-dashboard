<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Beacon Energy Data Dashboard</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 py-8 space-y-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Beacon Energy Data Dashboard</h1>
                <p class="text-sm text-slate-600 mt-1">Weather and FX rates from third-party APIs, persisted locally for trend analysis.</p>
            </div>
            <form method="POST" action="{{ route('dashboard.refresh') }}">
                @csrf
                <button class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition">
                    Refresh data from APIs
                </button>
            </form>
        </div>

        @if (session('success'))
            <div class="rounded-md border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid md:grid-cols-2 gap-4">
            <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                <h2 class="font-semibold mb-3">Latest Weather by City</h2>
                <div class="space-y-2 text-sm max-h-64 overflow-y-auto">
                    @forelse ($latestWeather as $row)
                        <div class="flex justify-between border-b pb-1">
                            <span>{{ $row->city }} ({{ $row->country }})</span>
                            <span>{{ number_format($row->temperature, 1) }} C</span>
                        </div>
                    @empty
                        <p class="text-slate-500">No weather data yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                <h2 class="font-semibold mb-3">Latest Currency Rates ({{ $baseCurrency }})</h2>
                <div class="space-y-2 text-sm max-h-64 overflow-y-auto">
                    @forelse ($latestCurrencyRates as $row)
                        <div class="flex justify-between border-b pb-1">
                            <span>{{ $row->base_currency }}/{{ $row->target_currency }}</span>
                            <span>{{ number_format($row->rate, 4) }}</span>
                        </div>
                    @empty
                        <p class="text-slate-500">No currency data yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
            <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-end gap-3 mb-4">
                <div>
                    <label class="text-xs text-slate-600">City</label>
                    <select name="city" class="block border rounded px-3 py-2">
                        @foreach ($availableCities as $item)
                            <option value="{{ $item }}" @selected($city === $item)>{{ $item }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs text-slate-600">Window (hours)</label>
                    <select name="hours" class="block border rounded px-3 py-2">
                        @foreach ([12,24,48,72] as $h)
                            <option value="{{ $h }}" @selected((int) $hours === $h)>{{ $h }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="bg-slate-800 text-white px-4 py-2 rounded-md hover:bg-slate-900">Apply</button>
            </form>
            <div class="h-[320px]">
                <canvas id="weatherChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
            <h2 class="font-semibold mb-4">Currency Trend (last 14 days)</h2>
            <p id="currencyChartHint" class="text-xs text-slate-500 mb-2"></p>
            <div class="h-[320px]">
                <canvas id="currencyChart"></canvas>
            </div>
        </div>
    </div>

    <script>
        const weatherData = @json($weatherChartData);
        const currencyData = @json($currencyChartData);
        const latestCurrencyRates = @json(
            $latestCurrencyRates->map(fn ($r) => [
                'label' => $r->target_currency,
                'value' => $r->rate,
            ])->values()
        );
        const chartBaseOptions = {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'top' } },
            scales: {
                x: { ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } }
            }
        };

        if (typeof Chart !== 'undefined') {
            new Chart(document.getElementById('weatherChart'), {
                type: 'line',
                data: {
                    labels: weatherData.labels,
                    datasets: [
                        {
                            label: 'Temperature (C)',
                            data: weatherData.temperature,
                            borderColor: '#2563eb',
                            backgroundColor: 'rgba(37,99,235,0.15)',
                            pointRadius: 2,
                            borderWidth: 2,
                            yAxisID: 'yTemp',
                            tension: 0.3
                        },
                        {
                            label: 'Humidity (%)',
                            data: weatherData.humidity,
                            borderColor: '#16a34a',
                            backgroundColor: 'rgba(22,163,74,0.15)',
                            pointRadius: 2,
                            borderWidth: 2,
                            yAxisID: 'yHum',
                            tension: 0.3
                        }
                    ]
                },
                options: {
                    ...chartBaseOptions,
                    scales: {
                        ...chartBaseOptions.scales,
                        yTemp: {
                            type: 'linear',
                            position: 'left',
                            title: { display: true, text: 'Temperature (C)' },
                        },
                        yHum: {
                            type: 'linear',
                            position: 'right',
                            min: 0,
                            max: 100,
                            grid: { drawOnChartArea: false },
                            title: { display: true, text: 'Humidity (%)' },
                        },
                    }
                }
            });

            const currencyHint = document.getElementById('currencyChartHint');
            const colors = ['#0ea5e9', '#8b5cf6', '#f59e0b', '#ef4444', '#10b981', '#0f766e', '#7c3aed'];

            if (currencyData.labels.length < 2) {
                currencyHint.textContent = 'Only one day of FX data available. Showing latest rates comparison.';

                new Chart(document.getElementById('currencyChart'), {
                    type: 'bar',
                    data: {
                        labels: latestCurrencyRates.map((row) => row.label),
                        datasets: [{
                            label: 'Latest rate',
                            data: latestCurrencyRates.map((row) => row.value),
                            backgroundColor: latestCurrencyRates.map((_, idx) => colors[idx % colors.length] + '99'),
                            borderColor: latestCurrencyRates.map((_, idx) => colors[idx % colors.length]),
                            borderWidth: 1.5
                        }]
                    },
                    options: {
                        ...chartBaseOptions,
                        plugins: { legend: { display: false } }
                    }
                });
            } else {
                currencyHint.textContent = 'Normalized % change from first available day (per currency).';

                new Chart(document.getElementById('currencyChart'), {
                    type: 'line',
                    data: {
                        labels: currencyData.labels,
                        datasets: currencyData.datasets.map((dataset, idx) => {
                            const first = dataset.data.find((value) => value !== null && value !== undefined);
                            const normalized = dataset.data.map((value) => {
                                if (value === null || value === undefined || first === undefined || first === 0) {
                                    return null;
                                }

                                return Number((((value - first) / first) * 100).toFixed(3));
                            });

                            return {
                                label: dataset.label,
                                data: normalized,
                                borderColor: colors[idx % colors.length],
                                pointRadius: 2,
                                spanGaps: true,
                                borderWidth: 2,
                                tension: 0.25
                            };
                        })
                    },
                    options: {
                        ...chartBaseOptions,
                        scales: {
                            ...chartBaseOptions.scales,
                            y: {
                                title: { display: true, text: 'Change (%)' }
                            }
                        }
                    }
                });
            }
        } else {
            console.error('Chart.js could not be loaded.');
        }
    </script>
</body>
</html>

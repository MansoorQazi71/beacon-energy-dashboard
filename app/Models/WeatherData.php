<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class WeatherData extends Model
{
    protected $fillable = [
        'city',
        'country',
        'temperature',
        'feels_like',
        'temp_min',
        'temp_max',
        'humidity',
        'pressure',
        'wind_speed',
        'wind_deg',
        'weather_main',
        'weather_description',
        'weather_icon',
        'visibility',
        'clouds',
        'lat',
        'lon',
        'recorded_at',
    ];

    protected $casts = [
        'temperature' => 'float',
        'feels_like' => 'float',
        'temp_min' => 'float',
        'temp_max' => 'float',
        'wind_speed' => 'float',
        'lat' => 'float',
        'lon' => 'float',
        'recorded_at' => 'datetime',
    ];

    public static function latestPerCity(): Collection
    {
        return static::query()
            ->whereIn('id', function ($query) {
                $query->selectRaw('MAX(id)')
                    ->from('weather_data')
                    ->groupBy('city');
            })
            ->orderBy('city')
            ->get();
    }

    public static function tempHistory(string $city, int $hours): Collection
    {
        return static::query()
            ->where('city', $city)
            ->where('recorded_at', '>=', now()->subHours($hours))
            ->orderBy('recorded_at')
            ->get();
    }
}

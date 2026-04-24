<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class CurrencyRate extends Model
{
    protected $fillable = [
        'base_currency',
        'target_currency',
        'rate',
        'rate_date',
    ];

    protected $casts = [
        'rate' => 'float',
        'rate_date' => 'date',
    ];

    public static function latestByTarget(string $baseCurrency): Collection
    {
        return static::query()
            ->where('base_currency', strtoupper($baseCurrency))
            ->whereIn('id', function ($query) use ($baseCurrency) {
                $query->selectRaw('MAX(id)')
                    ->from('currency_rates')
                    ->where('base_currency', strtoupper($baseCurrency))
                    ->groupBy('target_currency');
            })
            ->orderBy('target_currency')
            ->get();
    }

    public static function recentHistory(string $baseCurrency, int $days = 14): Collection
    {
        return static::query()
            ->where('base_currency', strtoupper($baseCurrency))
            ->where('rate_date', '>=', now()->subDays($days)->toDateString())
            ->orderBy('rate_date')
            ->orderBy('target_currency')
            ->get();
    }
}

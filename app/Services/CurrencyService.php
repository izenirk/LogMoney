<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class CurrencyService
{
    public function getRates(string $base = 'RUB'): array
    {
        $base = strtoupper($base);

        return Cache::remember("currency_rates_{$base}", now()->addHours(12), function () use ($base) {
            try {
                $response = Http::timeout(5)->get("https://open.er-api.com/v6/latest/{$base}");
                if ($response->successful()) {
                    return $response->json('rates') ?? [$base => 1.0];
                }
            } catch (\Throwable $e) {
                // Фолбэк на базовые курсы при отсутствии сети
            }

            return [
                'RUB' => 1.0,
                'USD' => 0.011,
                'EUR' => 0.010,
                'AED' => 0.040,
            ];
        });
    }

    public function convert(float $amount, string $from, string $to): float
    {
        $from = strtoupper($from);
        $to = strtoupper($to);

        if ($from === $to) {
            return $amount;
        }

        $rates = $this->getRates($to);
        $rateFrom = (float) ($rates[$from] ?? 0);

        if ($rateFrom <= 0) {
            return $amount;
        }

        return round($amount / $rateFrom, 2);
    }
}
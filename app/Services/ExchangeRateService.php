<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ExchangeRateService
{
    private array $fallbackRates = [
        'SGD' => 11500,
        'AUD' => 10500,
        'MYR' => 3300,
        'GBP' => 19500,
    ];

    public function getRate(string $currencyCode): float
    {
        try {
            $rates = Cache::remember('exchange_rates', 3600, function () {
                return $this->fetchFromApi();
            });

            if (!isset($rates[$currencyCode])) {
                throw new \Exception("Currency {$currencyCode} tidak tersedia");
            }

            return $rates[$currencyCode];

        } catch (\Exception $e) {
            Log::warning('Exchange rate API gagal, pakai fallback', [
                'error'    => $e->getMessage(),
                'currency' => $currencyCode,
            ]);

            return $this->fallbackRates[$currencyCode]
                ?? throw new HttpException(422, "Exchange rate tidak tersedia untuk {$currencyCode}");
        }
    }

    private function fetchFromApi(): array
    {
        $currencies = implode(',', array_keys($this->fallbackRates));

        $response = Http::timeout(5)->get('https://api.frankfurter.app/latest', [
            'from' => 'IDR',
            'to'   => $currencies,
        ]);

        if (!$response->successful()) {
            throw new \Exception('API response tidak sukses');
        }

        $data  = $response->json();
        $rates = $data['rates'] ?? [];

        if (empty($rates)) {
            throw new \Exception('Rates kosong dari API');
        }

        $converted = [];
        foreach ($rates as $currency => $rate) {
            $converted[$currency] = round(1 / $rate, 2);
        }

        Log::info('Exchange rates updated from API', $converted);

        return $converted;
    }
}
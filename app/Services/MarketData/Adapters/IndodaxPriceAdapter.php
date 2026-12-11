<?php

namespace App\Services\MarketData\Adapters;

use App\Services\MarketData\Contracts\MarketDataProviderInterface;
use App\Services\MarketData\DTOs\PriceResult;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class IndodaxPriceAdapter implements MarketDataProviderInterface
{
    public function sourceName(): string
    {
        return 'indodax';
    }

    public function getPrice(string $ticker, string $currency = 'IDR'): ?PriceResult
    {
        $cleanTicker = strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $ticker));
        $cleanCurrency = strtolower((string) preg_replace('/[^a-zA-Z]/', '', $currency));

        if ($cleanTicker === '' || ! in_array($cleanCurrency, ['idr', 'usdt'], true)) {
            return null;
        }

        // Strip trailing currency if user entered e.g. BTCIDR or BTC-IDR
        if (str_ends_with($cleanTicker, $cleanCurrency) && strlen($cleanTicker) > strlen($cleanCurrency)) {
            $pair = $cleanTicker;
        } else {
            $pair = "{$cleanTicker}{$cleanCurrency}";
        }

        $baseUrl = rtrim((string) config('finance.market_data.crypto.providers.indodax.base_url', 'https://indodax.com/api'), '/');
        $timeout = (int) config('finance.market_data.crypto.providers.indodax.timeout', 6);

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->get("{$baseUrl}/ticker/{$pair}");

            if (! $response->successful()) {
                return null;
            }

            $last = $response->json('ticker.last');
            if ($last === null || ! is_numeric($last)) {
                return null;
            }

            $price = (float) $last;
            if ($price <= 0) {
                return null;
            }

            return new PriceResult(
                ticker: strtoupper($ticker),
                price: $price,
                currency: strtoupper($cleanCurrency),
                source: $this->sourceName(),
                fetchedAt: now(),
            );
        } catch (\Throwable $e) {
            Log::warning('Indodax price fetch failed', [
                'ticker' => $ticker,
                'pair' => $pair,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}

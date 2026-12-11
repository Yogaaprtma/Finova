<?php

namespace App\Services\MarketData\Adapters;

use App\Services\MarketData\Contracts\MarketDataProviderInterface;
use App\Services\MarketData\DTOs\PriceResult;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class YahooFinancePriceAdapter implements MarketDataProviderInterface
{
    public function sourceName(): string
    {
        return 'yahoo';
    }

    public function getPrice(string $ticker, string $currency = 'IDR'): ?PriceResult
    {
        $clean = strtoupper(trim((string) preg_replace('/[^a-zA-Z0-9.\-]/', '', $ticker)));
        if ($clean === '') {
            return null;
        }

        // Automatically append .JK suffix for Indonesian IDX stocks denominated in IDR
        $symbol = strtoupper($currency) === 'IDR' && ! str_contains($clean, '.')
            ? "{$clean}.JK"
            : $clean;

        $baseUrl = rtrim((string) config('finance.market_data.stocks.providers.yahoo.base_url', 'https://query1.finance.yahoo.com'), '/');
        $timeout = (int) config('finance.market_data.stocks.providers.yahoo.timeout', 6);

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->withHeaders([
                    'User-Agent' => 'FinovaPersonalFinance/1.5',
                ])
                ->get("{$baseUrl}/v8/finance/chart/".rawurlencode($symbol), [
                    'interval' => '1d',
                    'range' => '1d',
                ]);

            if (! $response->successful()) {
                return null;
            }

            $meta = $response->json('chart.result.0.meta');
            if (! is_array($meta)) {
                return null;
            }

            $rawPrice = $meta['regularMarketPrice'] ?? $meta['previousClose'] ?? null;
            if ($rawPrice === null || ! is_numeric($rawPrice)) {
                return null;
            }

            $price = (float) $rawPrice;
            if ($price <= 0) {
                return null;
            }

            $resolvedCurrency = is_string($meta['currency'] ?? null)
                ? strtoupper($meta['currency'])
                : strtoupper($currency);

            return new PriceResult(
                ticker: $symbol,
                price: $price,
                currency: $resolvedCurrency,
                source: $this->sourceName(),
                fetchedAt: now(),
            );
        } catch (\Throwable $e) {
            Log::warning('Yahoo Finance price fetch failed', [
                'ticker' => $ticker,
                'symbol' => $symbol,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}

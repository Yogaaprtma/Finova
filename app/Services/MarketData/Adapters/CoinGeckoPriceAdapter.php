<?php

namespace App\Services\MarketData\Adapters;

use App\Services\MarketData\Contracts\MarketDataProviderInterface;
use App\Services\MarketData\DTOs\PriceResult;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CoinGeckoPriceAdapter implements MarketDataProviderInterface
{
    /**
     * Common ticker symbols mapped to CoinGecko coin IDs.
     *
     * @var array<string, string>
     */
    private const SYMBOL_MAP = [
        'BTC' => 'bitcoin',
        'ETH' => 'ethereum',
        'SOL' => 'solana',
        'BNB' => 'binancecoin',
        'USDT' => 'tether',
        'USDC' => 'usd-coin',
        'XRP' => 'ripple',
        'ADA' => 'cardano',
        'DOGE' => 'dogecoin',
        'AVAX' => 'avalanche-2',
        'DOT' => 'polkadot',
        'LINK' => 'chainlink',
        'MATIC' => 'polygon-ecosystem-token',
        'POL' => 'polygon-ecosystem-token',
        'SUI' => 'sui',
        'TON' => 'the-open-network',
        'TRX' => 'tron',
        'LTC' => 'litecoin',
        'BCH' => 'bitcoin-cash',
        'PEPE' => 'pepe',
        'SHIB' => 'shiba-inu',
        'ARB' => 'arbitrum',
        'OP' => 'optimism',
        'ATOM' => 'cosmos',
        'UNI' => 'uniswap',
        'NEAR' => 'near',
        'APT' => 'aptos',
        'PAXG' => 'pax-gold',
        'XAUT' => 'tether-gold',
    ];

    public function sourceName(): string
    {
        return 'coingecko';
    }

    public function getPrice(string $ticker, string $currency = 'IDR'): ?PriceResult
    {
        $normalized = strtoupper(trim($ticker));
        // Strip common pair suffixes like -IDR, /IDR, -USD
        $normalized = (string) preg_replace('/[\/\-_](IDR|USD|USDT)$/', '', $normalized);
        $coinId = self::SYMBOL_MAP[$normalized] ?? strtolower((string) preg_replace('/[^a-zA-Z0-9\-]/', '', $normalized));

        if ($coinId === '') {
            return null;
        }

        $vsCurrency = strtolower((string) preg_replace('/[^a-zA-Z]/', '', $currency));
        if ($vsCurrency === '') {
            $vsCurrency = 'idr';
        }

        $baseUrl = rtrim((string) config('finance.market_data.crypto.providers.coingecko.base_url', 'https://api.coingecko.com/api/v3'), '/');
        $apiKey = config('finance.market_data.crypto.providers.coingecko.api_key');
        $timeout = (int) config('finance.market_data.crypto.providers.coingecko.timeout', 6);

        try {
            $request = Http::timeout($timeout)->acceptJson();
            if (! empty($apiKey)) {
                $request = $request->withHeaders(['x-cg-demo-api-key' => (string) $apiKey]);
            }

            $response = $request->get("{$baseUrl}/simple/price", [
                'ids' => $coinId,
                'vs_currencies' => $vsCurrency,
            ]);

            if (! $response->successful()) {
                return null;
            }

            $rawPrice = $response->json("{$coinId}.{$vsCurrency}");
            if ($rawPrice === null || ! is_numeric($rawPrice)) {
                return null;
            }

            $price = (float) $rawPrice;
            if ($price <= 0) {
                return null;
            }

            return new PriceResult(
                ticker: strtoupper($ticker),
                price: $price,
                currency: strtoupper($vsCurrency),
                source: $this->sourceName(),
                fetchedAt: now(),
            );
        } catch (\Throwable $e) {
            Log::warning('CoinGecko price fetch failed', [
                'ticker' => $ticker,
                'coin_id' => $coinId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}

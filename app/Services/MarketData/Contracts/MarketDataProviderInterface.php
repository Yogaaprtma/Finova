<?php

namespace App\Services\MarketData\Contracts;

use App\Services\MarketData\DTOs\PriceResult;

interface MarketDataProviderInterface
{
    /**
     * Fetch the latest market price for a ticker symbol.
     */
    public function getPrice(string $ticker, string $currency = 'IDR'): ?PriceResult;

    /**
     * Human-readable provider identifier.
     */
    public function sourceName(): string;
}

<?php

namespace App\Services\MarketData\DTOs;

use Carbon\CarbonInterface;

readonly class PriceResult
{
    public function __construct(
        public string $ticker,
        public float $price,
        public string $currency,
        public string $source,
        public CarbonInterface $fetchedAt,
    ) {}
}

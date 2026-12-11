<?php

namespace App\Services\MarketData;

use App\Enums\AssetType;
use App\Models\AssetAccount;
use App\Services\AssetService;
use App\Services\MarketData\Adapters\CoinGeckoPriceAdapter;
use App\Services\MarketData\Adapters\IndodaxPriceAdapter;
use App\Services\MarketData\Adapters\YahooFinancePriceAdapter;
use App\Services\MarketData\DTOs\PriceResult;

class MarketPriceService
{
    public function __construct(
        private AssetService $assetService,
        private IndodaxPriceAdapter $indodaxAdapter,
        private CoinGeckoPriceAdapter $coinGeckoAdapter,
        private YahooFinancePriceAdapter $yahooAdapter,
    ) {}

    /**
     * Determine whether an asset account supports automatic market price fetching.
     */
    public function supportsAutoSync(AssetAccount $asset): bool
    {
        if ($asset->manual_value !== null) {
            return false;
        }

        if (empty(trim((string) $asset->ticker))) {
            return false;
        }

        return in_array($asset->type, [AssetType::CRYPTO, AssetType::STOCK], true);
    }

    /**
     * Fetch the current market price for the given asset using configured adapters + fallback.
     */
    public function fetchPriceForAsset(AssetAccount $asset): ?PriceResult
    {
        if (! $this->supportsAutoSync($asset)) {
            return null;
        }

        $ticker = trim((string) $asset->ticker);
        $currency = strtoupper((string) ($asset->currency ?: 'IDR'));

        if ($asset->type === AssetType::CRYPTO) {
            $primary = (string) config('finance.market_data.crypto.default_provider', 'indodax');
            $adapters = $primary === 'coingecko'
                ? [$this->coinGeckoAdapter, $this->indodaxAdapter]
                : [$this->indodaxAdapter, $this->coinGeckoAdapter];

            foreach ($adapters as $adapter) {
                $result = $adapter->getPrice($ticker, $currency);
                if ($result !== null) {
                    return $result;
                }
            }

            return null;
        }

        if ($asset->type === AssetType::STOCK) {
            return $this->yahooAdapter->getPrice($ticker, $currency);
        }

        return null;
    }

    /**
     * Sync a single asset account's current price.
     *
     * @return array<string, mixed>
     */
    public function syncAsset(AssetAccount $asset): array
    {
        if (! $this->supportsAutoSync($asset)) {
            return [
                'status' => 'skipped',
                'asset_id' => $asset->id,
                'name' => $asset->name,
                'ticker' => $asset->ticker,
                'price' => null,
                'previous_price' => (float) $asset->current_price,
                'source' => null,
                'reason' => empty(trim((string) $asset->ticker))
                    ? 'Ticker belum diisi'
                    : 'Jenis aset ini menggunakan pembaruan harga manual',
            ];
        }

        $previousPrice = (float) $asset->current_price;
        $result = $this->fetchPriceForAsset($asset);

        if ($result === null) {
            return [
                'status' => 'failed',
                'asset_id' => $asset->id,
                'name' => $asset->name,
                'ticker' => $asset->ticker,
                'price' => null,
                'previous_price' => $previousPrice,
                'source' => null,
                'reason' => 'Harga tidak ditemukan atau layanan sedang tidak dapat dijangkau',
            ];
        }

        $this->assetService->updateCurrentPrice($asset, $result->price);

        return [
            'status' => 'updated',
            'asset_id' => $asset->id,
            'name' => $asset->name,
            'ticker' => $asset->ticker,
            'price' => $result->price,
            'previous_price' => $previousPrice,
            'source' => $result->source,
            'reason' => null,
        ];
    }

    /**
     * Sync all active syncable assets owned by a specific user.
     *
     * @return array<string, mixed>
     */
    public function syncPortfolioForUser(string|int $userId): array
    {
        $assets = AssetAccount::where('user_id', $userId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return $this->syncCollection($assets);
    }

    /**
     * Sync all active syncable assets across all users (for scheduled jobs).
     *
     * @return array<string, mixed>
     */
    public function syncAllActiveAssets(?AssetType $onlyType = null): array
    {
        $query = AssetAccount::where('is_active', true)
            ->whereNotNull('ticker')
            ->where('ticker', '!=', '')
            ->whereNull('manual_value');

        if ($onlyType !== null) {
            $query->where('type', $onlyType->value);
        } else {
            $query->whereIn('type', [AssetType::CRYPTO->value, AssetType::STOCK->value]);
        }

        return $this->syncCollection($query->get());
    }

    /**
     * @param  iterable<int, AssetAccount>  $assets
     * @return array<string, mixed>
     */
    private function syncCollection(iterable $assets): array
    {
        $updated = 0;
        $skipped = 0;
        $failed = 0;
        $details = [];

        foreach ($assets as $asset) {
            $outcome = $this->syncAsset($asset);
            $details[] = $outcome;

            match ($outcome['status']) {
                'updated' => $updated++,
                'failed' => $failed++,
                default => $skipped++,
            };
        }

        return [
            'updated' => $updated,
            'skipped' => $skipped,
            'failed' => $failed,
            'eligible' => $updated + $failed,
            'details' => $details,
        ];
    }
}

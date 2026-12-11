<?php

namespace App\Console\Commands;

use App\Enums\AssetType;
use App\Services\MarketData\MarketPriceService;
use Illuminate\Console\Command;

class SyncMarketPrices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'finance:sync-market-prices
                            {--type= : Batasi jenis aset (crypto atau stock)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tarik harga pasar terbaru untuk aset kripto (Indodax/CoinGecko) dan saham (Yahoo Finance).';

    public function handle(MarketPriceService $marketPriceService): int
    {
        $typeOption = strtolower(trim((string) $this->option('type')));
        $onlyType = null;

        if ($typeOption !== '') {
            $onlyType = match ($typeOption) {
                'crypto' => AssetType::CRYPTO,
                'stock' => AssetType::STOCK,
                default => null,
            };

            if ($onlyType === null) {
                $this->error("Opsi --type tidak valid: '{$typeOption}'. Gunakan 'crypto' atau 'stock'.");

                return self::FAILURE;
            }
        }

        $this->info('Memulai sinkronisasi harga pasar aset...');
        $summary = $marketPriceService->syncAllActiveAssets($onlyType);

        $this->info(sprintf(
            'Selesai: %d diperbarui, %d gagal, %d dilewati.',
            $summary['updated'],
            $summary['failed'],
            $summary['skipped'],
        ));

        return self::SUCCESS;
    }
}

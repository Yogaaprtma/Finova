<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\AssetType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AssetAccount;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class V15CompletionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_crypto_price_syncs_from_indodax_primary_adapter(): void
    {
        Http::fake([
            'indodax.com/api/ticker/btcidr' => Http::response([
                'ticker' => ['last' => '1525000000'],
            ], 200),
        ]);

        $btc = AssetAccount::create([
            'user_id' => $this->user->id,
            'name' => 'Bitcoin Indodax',
            'type' => AssetType::CRYPTO,
            'platform' => 'Indodax',
            'ticker' => 'BTC',
            'currency' => 'IDR',
            'quantity' => 0.1,
            'avg_purchase_price' => 1000000000,
            'current_price' => 1200000000,
        ]);

        $this->actingAs($this->user)
            ->post("/assets/{$btc->id}/sync-price")
            ->assertRedirect();

        $btc->refresh();
        $this->assertEquals(1525000000.0, (float) $btc->current_price);
        $this->assertNotNull($btc->last_price_update);
    }

    public function test_crypto_price_falls_back_to_coingecko_when_indodax_fails(): void
    {
        Http::fake([
            'indodax.com/api/ticker/ethidr' => Http::response([], 503),
            'api.coingecko.com/api/v3/simple/price*' => Http::response([
                'ethereum' => ['idr' => 54000000],
            ], 200),
        ]);

        $eth = AssetAccount::create([
            'user_id' => $this->user->id,
            'name' => 'Ethereum',
            'type' => AssetType::CRYPTO,
            'ticker' => 'ETH',
            'currency' => 'IDR',
            'quantity' => 1,
            'avg_purchase_price' => 45000000,
            'current_price' => 48000000,
        ]);

        $this->actingAs($this->user)
            ->post("/assets/{$eth->id}/sync-price")
            ->assertRedirect();

        $eth->refresh();
        $this->assertEquals(54000000.0, (float) $eth->current_price);
    }

    public function test_idx_stock_price_syncs_from_yahoo_finance_with_jk_suffix(): void
    {
        Http::fake([
            'query1.finance.yahoo.com/v8/finance/chart/BBCA.JK*' => Http::response([
                'chart' => [
                    'result' => [
                        [
                            'meta' => [
                                'currency' => 'IDR',
                                'regularMarketPrice' => 10250,
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $bbca = AssetAccount::create([
            'user_id' => $this->user->id,
            'name' => 'Bank Central Asia',
            'type' => AssetType::STOCK,
            'platform' => 'Stockbit',
            'ticker' => 'BBCA',
            'currency' => 'IDR',
            'quantity' => 10,
            'avg_purchase_price' => 9500,
            'current_price' => 9800,
        ]);

        $this->actingAs($this->user)
            ->post("/assets/{$bbca->id}/sync-price")
            ->assertRedirect();

        $bbca->refresh();
        $this->assertEquals(10250.0, (float) $bbca->current_price);
        // 10 lots * 100 shares * 10,250 = 10,250,000
        $this->assertSame(10250000, $bbca->current_value);
    }

    public function test_failed_market_sync_preserves_previous_price_gracefully(): void
    {
        Http::fake([
            '*' => Http::response([], 500),
        ]);

        $sol = AssetAccount::create([
            'user_id' => $this->user->id,
            'name' => 'Solana',
            'type' => AssetType::CRYPTO,
            'ticker' => 'SOL',
            'currency' => 'IDR',
            'quantity' => 5,
            'avg_purchase_price' => 2000000,
            'current_price' => 2500000,
        ]);

        $this->actingAs($this->user)
            ->post("/assets/{$sol->id}/sync-price")
            ->assertRedirect();

        $sol->refresh();
        $this->assertEquals(2500000.0, (float) $sol->current_price);
    }

    public function test_bulk_sync_and_artisan_command_update_eligible_assets_and_skip_manual(): void
    {
        Http::fake([
            'indodax.com/api/ticker/btcidr' => Http::response([
                'ticker' => ['last' => '1600000000'],
            ], 200),
            'query1.finance.yahoo.com/v8/finance/chart/BMRI.JK*' => Http::response([
                'chart' => [
                    'result' => [
                        ['meta' => ['currency' => 'IDR', 'regularMarketPrice' => 6800]],
                    ],
                ],
            ], 200),
        ]);

        $btc = AssetAccount::create([
            'user_id' => $this->user->id,
            'name' => 'Bitcoin',
            'type' => AssetType::CRYPTO,
            'ticker' => 'BTC',
            'currency' => 'IDR',
            'quantity' => 0.05,
            'avg_purchase_price' => 1000000000,
            'current_price' => 1100000000,
        ]);

        $bmri = AssetAccount::create([
            'user_id' => $this->user->id,
            'name' => 'Bank Mandiri',
            'type' => AssetType::STOCK,
            'ticker' => 'BMRI',
            'currency' => 'IDR',
            'quantity' => 5,
            'avg_purchase_price' => 6000,
            'current_price' => 6100,
        ]);

        $house = AssetAccount::create([
            'user_id' => $this->user->id,
            'name' => 'Rumah Pribadi',
            'type' => AssetType::PROPERTY,
            'currency' => 'IDR',
            'manual_value' => 850000000,
        ]);

        $this->actingAs($this->user)
            ->post('/assets/sync-prices')
            ->assertRedirect();

        $this->assertEquals(1600000000.0, (float) $btc->fresh()->current_price);
        $this->assertEquals(6800.0, (float) $bmri->fresh()->current_price);
        $this->assertSame(850000000, $house->fresh()->manual_value);

        // Artisan command validation & execution
        $this->artisan('finance:sync-market-prices', ['--type' => 'crypto'])
            ->assertSuccessful();

        $this->artisan('finance:sync-market-prices', ['--type' => 'invalid'])
            ->assertFailed();
    }

    public function test_user_cannot_sync_other_users_asset(): void
    {
        $other = User::factory()->create();
        $otherAsset = AssetAccount::create([
            'user_id' => $other->id,
            'name' => 'BTC Lain',
            'type' => AssetType::CRYPTO,
            'ticker' => 'BTC',
            'currency' => 'IDR',
            'quantity' => 1,
            'avg_purchase_price' => 1000000000,
            'current_price' => 1000000000,
        ]);

        $this->actingAs($this->user)
            ->post("/assets/{$otherAsset->id}/sync-price")
            ->assertNotFound();
    }

    public function test_transactions_index_and_csv_export_filter_by_amount_range(): void
    {
        Transaction::create([
            'user_id' => $this->user->id,
            'type' => TransactionType::EXPENSE,
            'date' => now()->toDateString(),
            'amount' => 25000,
            'currency' => 'IDR',
            'description' => 'Kopi Pagi',
        ]);

        Transaction::create([
            'user_id' => $this->user->id,
            'type' => TransactionType::EXPENSE,
            'date' => now()->toDateString(),
            'amount' => 150000,
            'currency' => 'IDR',
            'description' => 'Belanja Mingguan',
        ]);

        Transaction::create([
            'user_id' => $this->user->id,
            'type' => TransactionType::EXPENSE,
            'date' => now()->toDateString(),
            'amount' => 1200000,
            'currency' => 'IDR',
            'description' => 'Servis Motor',
        ]);

        $this->actingAs($this->user)
            ->get('/transactions?min_amount=50000&max_amount=500000')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Transactions/Index')
                ->where('filters.min_amount', '50000')
                ->where('filters.max_amount', '500000')
                ->has('transactions.data', 1)
                ->where('transactions.data.0.description', 'Belanja Mingguan')
            );

        $export = $this->actingAs($this->user)
            ->get('/transactions/export?min_amount=50000&max_amount=500000');

        $export->assertOk();
        $csv = $export->streamedContent();
        $this->assertStringContainsString('Belanja Mingguan', $csv);
        $this->assertStringNotContainsString('Kopi Pagi', $csv);
        $this->assertStringNotContainsString('Servis Motor', $csv);
    }

    public function test_accounts_and_portfolio_csv_exports_include_bom_and_sanitize_formulas(): void
    {
        $other = User::factory()->create();

        Account::create([
            'user_id' => $this->user->id,
            'name' => '=SUM(A1:A2)',
            'type' => AccountType::BANK,
            'currency' => 'IDR',
            'initial_balance' => 1000000,
            'current_balance' => 2500000,
            'description' => 'Rekening utama',
        ]);

        Account::create([
            'user_id' => $other->id,
            'name' => 'Rahasia User Lain',
            'type' => AccountType::CASH,
            'currency' => 'IDR',
            'initial_balance' => 999,
            'current_balance' => 999,
        ]);

        $accRes = $this->actingAs($this->user)->get('/accounts/export');
        $accRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $accRes->headers->get('content-type'));
        $accCsv = $accRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $accCsv);
        $this->assertStringContainsString("'=SUM(A1:A2)", $accCsv);
        $this->assertStringNotContainsString('Rahasia User Lain', $accCsv);

        $this->user->update(['timezone' => 'Asia/Jakarta']);

        AssetAccount::create([
            'user_id' => $this->user->id,
            'name' => '+CMD()',
            'type' => AssetType::STOCK,
            'platform' => 'Stockbit',
            'ticker' => 'BBCA',
            'currency' => 'IDR',
            'quantity' => 2,
            'avg_purchase_price' => 9000,
            'current_price' => 10000,
            'last_price_update' => '2026-12-19 03:23:00',
        ]);

        AssetAccount::create([
            'user_id' => $this->user->id,
            'name' => 'Motor Vario',
            'type' => AssetType::VEHICLE,
            'currency' => 'IDR',
            'quantity' => 1,
            'avg_purchase_price' => 25000000,
            'manual_value' => 22000000,
        ]);

        $assetRes = $this->actingAs($this->user)->get('/assets/export');
        $assetRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $assetRes->headers->get('content-type'));
        $assetCsv = $assetRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $assetCsv);
        $this->assertStringContainsString("'+CMD()", $assetCsv);
        $this->assertStringContainsString('BBCA', $assetCsv);
        $this->assertStringContainsString('2026-12-19 10:23', $assetCsv);
        $this->assertStringContainsString('"Motor Vario",Kendaraan,,,IDR,1,25000000,22000000,22000000,25000000,-3000000,-12', $assetCsv);
    }
}

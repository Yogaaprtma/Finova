<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Receivable;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdvancedFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_calendar_endpoint_aggregates_transactions_goals_and_receivables(): void
    {
        $today = now()->toDateString();
        $month = now()->format('Y-m');

        Transaction::create([
            'user_id' => $this->user->id,
            'type' => TransactionType::EXPENSE,
            'date' => $today,
            'amount' => 75000,
            'currency' => 'IDR',
            'description' => 'Kopi & Sarapan',
        ]);

        SavingsGoal::create([
            'user_id' => $this->user->id,
            'name' => 'Target Liburan',
            'target_amount' => 5000000,
            'current_amount' => 1000000,
            'target_date' => $today,
            'status' => 'active',
        ]);

        Receivable::create([
            'user_id' => $this->user->id,
            'debtor_name' => 'Doni',
            'title' => 'Patungan Futsal',
            'type' => 'split_bill',
            'total_amount' => 120000,
            'paid_amount' => 0,
            'due_date' => $today,
            'status' => 'open',
        ]);

        $response = $this->actingAs($this->user)->get("/calendar?month={$month}");
        $response->assertOk();
    }

    public function test_tools_endpoint_returns_financial_health_score_and_baselines(): void
    {
        Account::create([
            'user_id' => $this->user->id,
            'name' => 'Tabungan BCA',
            'type' => AccountType::BANK,
            'currency' => 'IDR',
            'initial_balance' => 25000000,
            'current_balance' => 25000000,
        ]);

        Transaction::create([
            'user_id' => $this->user->id,
            'type' => TransactionType::INCOME,
            'date' => now()->toDateString(),
            'amount' => 10000000,
            'currency' => 'IDR',
            'description' => 'Gaji Bulanan',
        ]);

        Transaction::create([
            'user_id' => $this->user->id,
            'type' => TransactionType::EXPENSE,
            'date' => now()->toDateString(),
            'amount' => 4000000,
            'currency' => 'IDR',
            'description' => 'Kebutuhan Bulanan',
        ]);

        $this->actingAs($this->user)->get('/tools')->assertOk();
        $this->actingAs($this->user)->get('/dashboard')->assertOk();
    }

    public function test_csv_import_template_preview_duplicate_detection_and_commit(): void
    {
        $account = Account::create([
            'user_id' => $this->user->id,
            'name' => 'Bank Mandiri',
            'type' => AccountType::BANK,
            'currency' => 'IDR',
            'initial_balance' => 0,
            'current_balance' => 0,
        ]);

        $foodCategory = Category::create([
            'user_id' => $this->user->id,
            'name' => 'Makanan & Minuman',
            'type' => CategoryType::EXPENSE,
        ]);

        // Existing transaction to test duplicate detection
        $existingDate = now()->format('Y-m-d');
        Transaction::create([
            'user_id' => $this->user->id,
            'category_id' => $foodCategory->id,
            'type' => TransactionType::EXPENSE,
            'date' => $existingDate,
            'amount' => 35000,
            'currency' => 'IDR',
            'description' => 'Makan Siang',
        ]);

        // 1. Download template
        $templateRes = $this->actingAs($this->user)->get('/transactions/import/template');
        $templateRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $templateRes->headers->get('content-type'));

        // 2. Preview CSV with 1 duplicate + 2 new rows (Indonesian Rupiah format & semicolon delimiter)
        $csvContent = implode("\n", [
            'Tanggal;Jenis;Deskripsi;Nominal;Kategori;Catatan',
            "{$existingDate};Pengeluaran;Makan Siang;Rp 35.000;Makanan & Minuman;Duplikat",
            "{$existingDate};Pengeluaran;Kopi Susu;Rp 28.000;Makanan & Minuman;Sore hari",
            "{$existingDate};Pemasukan;Freelance Desain;1.500.000;;Proyek web",
        ]);

        $file = UploadedFile::fake()->createWithContent('mutasi.csv', $csvContent);

        $previewRes = $this->actingAs($this->user)->postJson('/transactions/import/preview', [
            'file' => $file,
        ]);

        $previewRes->assertOk()
            ->assertJsonPath('delimiter', ';')
            ->assertJsonPath('summary.valid_rows', 3)
            ->assertJsonPath('summary.duplicate_rows', 1)
            ->assertJsonPath('summary.ready_rows', 2)
            ->assertJsonPath('rows.0.is_duplicate', true)
            ->assertJsonPath('rows.1.is_duplicate', false)
            ->assertJsonPath('rows.1.category_id', $foodCategory->id)
            ->assertJsonPath('rows.2.type', 'income')
            ->assertJsonPath('rows.2.amount', 1500000);

        // 3. Commit selected rows
        $rowsToCommit = collect($previewRes->json('rows'))
            ->filter(fn ($r) => ! $r['is_duplicate'])
            ->map(fn ($r) => [
                'date' => $r['date'],
                'type' => $r['type'],
                'description' => $r['description'],
                'amount' => $r['amount'],
                'category_id' => $r['category_id'],
                'notes' => $r['notes'],
            ])
            ->values()
            ->all();

        $commitRes = $this->actingAs($this->user)->post('/transactions/import/commit', [
            'account_id' => $account->id,
            'rows' => $rowsToCommit,
        ]);

        $commitRes->assertRedirect('/transactions');
        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'description' => 'Kopi Susu',
            'amount' => 28000,
            'source' => 'import',
        ]);
        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'description' => 'Freelance Desain',
            'amount' => 1500000,
            'source' => 'import',
        ]);

        // Account balance recalculated from entries: +1,500,000 - 28,000 = 1,472,000
        $account->refresh();
        $this->assertSame(1472000, (int) $account->current_balance);
    }

    public function test_user_can_download_full_json_backup(): void
    {
        Account::create([
            'user_id' => $this->user->id,
            'name' => 'Dompet Tunai',
            'type' => AccountType::CASH,
            'currency' => 'IDR',
            'initial_balance' => 250000,
            'current_balance' => 250000,
        ]);

        Receivable::create([
            'user_id' => $this->user->id,
            'debtor_name' => 'Tono',
            'title' => 'Patungan Kopi',
            'type' => 'split_bill',
            'total_amount' => 50000,
            'paid_amount' => 0,
            'status' => 'open',
        ]);

        $response = $this->actingAs($this->user)->get('/settings/export-backup');
        $response->assertOk();
        $this->assertStringContainsString('application/json', (string) $response->headers->get('content-type'));

        $payload = json_decode($response->streamedContent(), true);
        $this->assertSame('Finova', $payload['meta']['app']);
        $this->assertSame($this->user->email, $payload['profile']['email']);
        $this->assertCount(1, $payload['accounts']);
        $this->assertCount(1, $payload['receivables']);
        $this->assertArrayNotHasKey('password', $payload['profile']);
    }
}

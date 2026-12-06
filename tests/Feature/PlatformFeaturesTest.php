<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AiParsingLog;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PlatformFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_user_can_export_transactions_as_csv(): void
    {
        $cat = Category::create([
            'user_id' => $this->user->id,
            'name' => 'Makanan',
            'type' => CategoryType::EXPENSE,
        ]);

        Transaction::create([
            'user_id' => $this->user->id,
            'type' => TransactionType::EXPENSE,
            'category_id' => $cat->id,
            'amount' => 45000,
            'date' => now()->toDateString(),
            'description' => 'Kopi Susu',
        ]);

        $response = $this->actingAs($this->user)->get('/transactions/export');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $content = $response->streamedContent();
        $this->assertStringContainsString('Kopi Susu', $content);
        $this->assertStringContainsString('45000', $content);
    }

    public function test_user_can_export_reports_as_csv(): void
    {
        $response = $this->actingAs($this->user)->get('/reports/export?type=income_expense&period=last_6_months');

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('Pemasukan (IDR)', $content);
    }

    public function test_user_can_fetch_notifications_and_quick_search(): void
    {
        $account = Account::create([
            'user_id' => $this->user->id,
            'name' => 'Bank BCA Utama',
            'type' => AccountType::BANK,
            'currency' => 'IDR',
            'initial_balance' => 1000000,
            'current_balance' => 1000000,
        ]);

        RecurringTransaction::create([
            'user_id' => $this->user->id,
            'account_id' => $account->id,
            'name' => 'Tagihan WiFi Rumah',
            'type' => TransactionType::EXPENSE,
            'amount' => 350000,
            'description' => 'Tagihan WiFi Rumah',
            'frequency' => 'monthly',
            'day_of_month' => now()->addDays(2)->day,
            'start_date' => now()->subMonth()->toDateString(),
            'is_active' => true,
        ]);

        SavingsGoal::create([
            'user_id' => $this->user->id,
            'name' => 'Dana Darurat Keluarga',
            'target_amount' => 10000000,
            'current_amount' => 9500000,
            'status' => 'active',
        ]);

        $notifRes = $this->actingAs($this->user)->getJson('/notifications');
        $notifRes->assertOk()->assertJsonPath('count', 2);

        $searchRes = $this->actingAs($this->user)->getJson('/quick-search?q=BCA');
        $searchRes->assertOk();
        $this->assertNotEmpty($searchRes->json('results'));
        $this->assertSame('Bank BCA Utama', $searchRes->json('results.0.title'));
    }

    public function test_user_can_view_activity_log_and_parse_receipt_image(): void
    {
        AiParsingLog::create([
            'user_id' => $this->user->id,
            'source' => 'whatsapp',
            'raw_message' => 'Beli bensin 50rb',
            'parsed_data' => ['amount' => 50000, 'transaction_type' => 'expense'],
            'confidence' => 0.92,
            'ai_provider' => 'gemini',
            'ai_model' => 'gemini-2.0-flash',
            'status' => 'confirmed',
        ]);

        $this->actingAs($this->user)->get('/activity')->assertOk();

        // Force empty keys to verify graceful fallback without network calls
        config(['finance.ai.providers.gemini.api_key' => null, 'finance.ai.providers.openai.api_key' => null]);

        // Minimal valid 1x1 PNG bytes (no GD extension needed)
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $file = UploadedFile::fake()->createWithContent('struk-indomaret.png', $png);

        $res = $this->actingAs($this->user)->postJson('/ai/parse-receipt', [
            'image' => $file,
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.result.transaction_type', 'expense');

        $this->assertDatabaseHas('ai_parsing_logs', [
            'user_id' => $this->user->id,
            'source' => 'receipt',
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Enums\LiabilityType;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Liability;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BudgetService;
use App\Services\DashboardService;
use App\Services\NotificationCenterService;
use App\Services\TransactionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AuditBugFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_soft_deleted_liability_name_can_be_recreated(): void
    {
        $user = User::factory()->create();

        $liability = Liability::create([
            'user_id' => $user->id,
            'name' => 'Kartu Kredit BCA',
            'type' => LiabilityType::CREDIT_CARD,
            'currency' => 'IDR',
            'initial_balance' => 2_500_000,
            'current_balance' => 2_500_000,
        ]);

        $this->actingAs($user)
            ->delete("/liabilities/{$liability->id}")
            ->assertRedirect('/liabilities');

        $this->assertSoftDeleted('liabilities', ['id' => $liability->id]);

        $this->actingAs($user)
            ->post('/liabilities', [
                'name' => 'Kartu Kredit BCA',
                'type' => LiabilityType::CREDIT_CARD->value,
                'currency' => 'IDR',
                'initial_balance' => 1_000_000,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Liability::where('user_id', $user->id)->where('name', 'Kartu Kredit BCA')->count());
        $this->assertSame(2, Liability::withTrashed()->where('user_id', $user->id)->where('name', 'Kartu Kredit BCA')->count());
    }

    public function test_soft_deleted_budget_period_can_be_recreated_and_clears_dashboard_cache(): void
    {
        $user = User::factory()->create();
        $category = Category::create([
            'user_id' => $user->id,
            'name' => 'Makanan & Minuman',
            'type' => CategoryType::EXPENSE->value,
        ]);

        $start = now()->startOfMonth()->format('Y-m-d');
        $end = now()->endOfMonth()->format('Y-m-d');

        // Prime dashboard cache before creating budget
        $dashboardService = app(DashboardService::class);
        $before = $dashboardService->getDashboardData((string) $user->id);
        $this->assertNull($before['budget_summary']);

        $this->actingAs($user)
            ->post('/budgets', [
                'name' => 'Anggaran Bulan Ini',
                'period_start' => $start,
                'period_end' => $end,
                'total_budget' => 3_000_000,
                'items' => [
                    ['category_id' => $category->id, 'amount' => 1_500_000],
                ],
            ])
            ->assertSessionHasNoErrors();

        // Dashboard cache must have been invalidated on budget creation
        $afterCreate = $dashboardService->getDashboardData((string) $user->id);
        $this->assertNotNull($afterCreate['budget_summary']);
        $this->assertSame(3_000_000, $afterCreate['budget_summary']['total_budget']);

        $budget = Budget::where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)
            ->delete("/budgets/{$budget->id}")
            ->assertRedirect('/budgets');

        $this->assertSoftDeleted('budgets', ['id' => $budget->id]);

        // Dashboard cache must have been invalidated on budget deletion
        $afterDelete = $dashboardService->getDashboardData((string) $user->id);
        $this->assertNull($afterDelete['budget_summary']);

        // Re-creating the exact same period must succeed cleanly
        $this->actingAs($user)
            ->post('/budgets', [
                'name' => 'Anggaran Revisi',
                'period_start' => $start,
                'period_end' => $end,
                'total_budget' => 4_000_000,
                'items' => [
                    ['category_id' => $category->id, 'amount' => 2_000_000],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Budget::where('user_id', $user->id)->count());
        $this->assertSame(2, Budget::withTrashed()->where('user_id', $user->id)->count());
    }

    public function test_creating_zero_balance_account_clears_dashboard_cache(): void
    {
        $user = User::factory()->create();
        $dashboardService = app(DashboardService::class);

        $dashboardService->getDashboardData((string) $user->id);
        $this->assertTrue(Cache::has("dashboard:{$user->id}:this_month"));

        $this->actingAs($user)
            ->post('/accounts', [
                'name' => 'Dompet Baru',
                'type' => AccountType::CASH->value,
                'currency' => 'IDR',
                'initial_balance' => 0,
            ])
            ->assertRedirect('/accounts');

        $this->assertFalse(Cache::has("dashboard:{$user->id}:this_month"));
    }

    public function test_transaction_store_and_update_block_other_users_accounts_and_categories(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $ownerAccount = Account::create([
            'user_id' => $owner->id,
            'name' => 'BCA Owner',
            'type' => AccountType::BANK,
            'currency' => 'IDR',
            'initial_balance' => 5_000_000,
            'current_balance' => 5_000_000,
        ]);

        $ownerCategory = Category::create([
            'user_id' => $owner->id,
            'name' => 'Private Category',
            'type' => CategoryType::EXPENSE->value,
        ]);

        $attackerAccount = Account::create([
            'user_id' => $attacker->id,
            'name' => 'BCA Attacker',
            'type' => AccountType::BANK,
            'currency' => 'IDR',
            'initial_balance' => 1_000_000,
            'current_balance' => 1_000_000,
        ]);

        // Attacker tries to create expense using owner's account & category
        $this->actingAs($attacker)
            ->post('/transactions', [
                'type' => 'expense',
                'amount' => 500_000,
                'date' => now()->format('Y-m-d'),
                'description' => 'IDOR attempt',
                'account_id' => $ownerAccount->id,
                'category_id' => $ownerCategory->id,
            ])
            ->assertSessionHasErrors(['account_id', 'category_id']);

        $this->assertSame(5_000_000, (int) $ownerAccount->fresh()->current_balance);
        $this->assertSame(0, Transaction::where('user_id', $attacker->id)->count());

        // Create legitimate transaction for attacker, then try IDOR on update
        $tx = app(TransactionService::class)->createExpense([
            'user_id' => $attacker->id,
            'account_id' => $attackerAccount->id,
            'amount' => 100_000,
            'description' => 'Legit expense',
            'date' => now()->format('Y-m-d'),
        ]);

        $this->actingAs($attacker)
            ->put("/transactions/{$tx->id}", [
                'type' => 'expense',
                'amount' => 100_000,
                'date' => now()->format('Y-m-d'),
                'description' => 'IDOR update',
                'account_id' => $ownerAccount->id,
                'category_id' => $ownerCategory->id,
            ])
            ->assertSessionHasErrors(['account_id', 'category_id']);
    }

    public function test_category_validation_blocks_duplicates_self_parent_and_foreign_parent(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $foreignCategory = Category::create([
            'user_id' => $otherUser->id,
            'name' => 'Foreign Parent',
            'type' => CategoryType::EXPENSE->value,
        ]);

        // Create root category
        $this->actingAs($user)
            ->post('/categories', [
                'name' => 'Kopi Harian',
                'type' => CategoryType::EXPENSE->value,
            ])
            ->assertSessionHasNoErrors();

        // Duplicate active root category must fail with validation error (not 500)
        $this->actingAs($user)
            ->post('/categories', [
                'name' => 'Kopi Harian',
                'type' => CategoryType::EXPENSE->value,
            ])
            ->assertSessionHasErrors(['name']);

        // Foreign parent_id must be rejected
        $this->actingAs($user)
            ->post('/categories', [
                'name' => 'Sub Foreign',
                'type' => CategoryType::EXPENSE->value,
                'parent_id' => $foreignCategory->id,
            ])
            ->assertSessionHasErrors(['parent_id']);

        $category = Category::where('user_id', $user->id)->where('name', 'Kopi Harian')->firstOrFail();

        // Setting a category as its own parent must be rejected
        $this->actingAs($user)
            ->put("/categories/{$category->id}", [
                'name' => 'Kopi Harian',
                'type' => CategoryType::EXPENSE->value,
                'parent_id' => $category->id,
            ])
            ->assertSessionHasErrors(['parent_id']);

        // Soft-deleting then re-creating same root category name must succeed
        $this->actingAs($user)
            ->delete("/categories/{$category->id}")
            ->assertRedirect('/categories');

        $this->actingAs($user)
            ->post('/categories', [
                'name' => 'Kopi Harian',
                'type' => CategoryType::EXPENSE->value,
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_notifications_handle_deleted_budget_category_and_due_today_goal(): void
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id,
            'name' => 'BCA',
            'type' => AccountType::BANK,
            'currency' => 'IDR',
            'initial_balance' => 5_000_000,
            'current_balance' => 5_000_000,
        ]);

        $category = Category::create([
            'user_id' => $user->id,
            'name' => 'Kategori Sementara',
            'type' => CategoryType::EXPENSE->value,
        ]);

        $budget = app(BudgetService::class)->createBudget(
            $user,
            [
                'name' => 'Anggaran Uji',
                'period_start' => now()->startOfMonth()->format('Y-m-d'),
                'period_end' => now()->endOfMonth()->format('Y-m-d'),
            ],
            [
                ['category_id' => $category->id, 'amount' => 100_000],
            ]
        );

        app(TransactionService::class)->createExpense([
            'user_id' => $user->id,
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => 120_000,
            'description' => 'Overbudget spend',
            'date' => now()->format('Y-m-d'),
        ]);

        // Soft-delete category referenced by budget item
        $category->delete();

        // Goal due TODAY must not be flagged as overdue
        SavingsGoal::create([
            'user_id' => $user->id,
            'name' => 'Target Hari Ini',
            'target_amount' => 1_000_000,
            'current_amount' => 500_000,
            'target_date' => Carbon::today()->format('Y-m-d'),
            'status' => 'active',
        ]);

        // Liability with due_date_day = 31 must clamp cleanly even on short months
        Liability::create([
            'user_id' => $user->id,
            'name' => 'Cicilan Akhir Bulan',
            'type' => LiabilityType::PERSONAL_LOAN,
            'currency' => 'IDR',
            'initial_balance' => 1_000_000,
            'current_balance' => 1_000_000,
            'due_date_day' => 31,
            'is_active' => true,
        ]);

        $alerts = app(NotificationCenterService::class)->getAlerts($user->id);

        $this->assertIsArray($alerts);
        $this->assertFalse(
            collect($alerts)->contains(fn ($n) => str_contains($n['title'], 'Tenggat target')),
            'Goal due today should not be marked as overdue.'
        );
        $this->assertTrue(
            collect($alerts)->contains(fn ($n) => $n['title'] === 'Anggaran Kategori terlampaui'),
            'Over-budget notification should render gracefully with fallback name even when category was soft-deleted.'
        );
    }
}

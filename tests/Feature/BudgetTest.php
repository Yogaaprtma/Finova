<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BudgetTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Account $account;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->account = Account::create([
            'user_id' => $this->user->id,
            'name' => 'BCA Account',
            'type' => AccountType::BANK,
            'currency' => 'IDR',
            'initial_balance' => 10000000,
            'current_balance' => 10000000,
        ]);

        $this->category = Category::create([
            'user_id' => $this->user->id,
            'name' => 'Belanja Bulanan',
            'type' => 'expense',
            'icon' => 'shopping-cart',
            'color' => '#10b981',
        ]);
    }

    public function test_guest_cannot_access_budgets(): void
    {
        $response = $this->get('/budgets');
        $response->assertRedirect('/login');
    }

    public function test_user_can_view_budgets_index(): void
    {
        $response = $this->actingAs($this->user)->get('/budgets');
        $response->assertOk();
    }

    public function test_user_can_create_budget(): void
    {
        $response = $this->actingAs($this->user)->post('/budgets', [
            'name' => 'Anggaran Des 2026',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
            'total_budget' => 2000000,
            'items' => [
                [
                    'category_id' => $this->category->id,
                    'amount' => 2000000,
                ],
            ],
        ]);

        $this->assertDatabaseHas('budgets', [
            'user_id' => $this->user->id,
            'name' => 'Anggaran Des 2026',
            'total_budget' => 2000000,
        ]);

        $this->assertDatabaseHas('budget_items', [
            'category_id' => $this->category->id,
            'amount' => 2000000,
        ]);
    }

    public function test_cannot_create_duplicate_budget_for_same_period(): void
    {
        Budget::create([
            'user_id' => $this->user->id,
            'name' => 'Anggaran Exist',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
            'total_budget' => 1000000,
        ]);

        $response = $this->actingAs($this->user)->post('/budgets', [
            'name' => 'Anggaran Duplikat',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
            'total_budget' => 1000000,
            'items' => [
                ['category_id' => $this->category->id, 'amount' => 1000000],
            ],
        ]);

        $response->assertSessionHasErrors('period_start');
    }

    public function test_user_can_view_budget_show(): void
    {
        $budget = Budget::create([
            'user_id' => $this->user->id,
            'name' => 'Detail Budget Test',
            'period_start' => '2026-11-01',
            'period_end' => '2026-11-30',
            'total_budget' => 1500000,
        ]);

        $response = $this->actingAs($this->user)->get("/budgets/{$budget->id}");
        $response->assertOk();
    }

    public function test_user_can_update_budget(): void
    {
        $budget = Budget::create([
            'user_id' => $this->user->id,
            'name' => 'Budget Lama',
            'period_start' => '2026-11-01',
            'period_end' => '2026-11-30',
            'total_budget' => 1000000,
        ]);

        $response = $this->actingAs($this->user)->put("/budgets/{$budget->id}", [
            'name' => 'Budget Diedit',
            'period_start' => '2026-11-01',
            'period_end' => '2026-11-30',
            'total_budget' => 1500000,
            'items' => [
                ['category_id' => $this->category->id, 'amount' => 1500000],
            ],
        ]);

        $response->assertRedirect("/budgets/{$budget->id}");

        $this->assertDatabaseHas('budgets', [
            'id' => $budget->id,
            'name' => 'Budget Diedit',
            'total_budget' => 1500000,
        ]);
    }

    public function test_user_can_delete_budget(): void
    {
        $budget = Budget::create([
            'user_id' => $this->user->id,
            'name' => 'Budget Hapus',
            'period_start' => '2026-11-01',
            'period_end' => '2026-11-30',
            'total_budget' => 1000000,
        ]);

        $response = $this->actingAs($this->user)->delete("/budgets/{$budget->id}");
        $response->assertRedirect('/budgets');

        $this->assertSoftDeleted('budgets', ['id' => $budget->id]);
    }

    public function test_user_can_create_and_view_global_monthly_budget_without_category_items(): void
    {
        Transaction::create([
            'user_id' => $this->user->id,
            'type' => TransactionType::EXPENSE,
            'category_id' => $this->category->id,
            'date' => '2026-12-10',
            'amount' => 600000,
            'currency' => 'IDR',
            'description' => 'Belanja bulanan',
        ]);

        Transaction::create([
            'user_id' => $this->user->id,
            'type' => TransactionType::EXPENSE,
            'category_id' => null,
            'date' => '2026-12-12',
            'amount' => 300000,
            'currency' => 'IDR',
            'description' => 'Jajan tanpa kategori',
        ]);

        $response = $this->actingAs($this->user)->post('/budgets', [
            'name' => 'Jatah Des 2026',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
            'total_budget' => 1500000,
            'items' => [],
        ]);

        $budget = Budget::where('user_id', $this->user->id)
            ->where('name', 'Jatah Des 2026')
            ->firstOrFail();

        $response->assertRedirect("/budgets/{$budget->id}");
        $this->assertSame(0, $budget->items()->count());

        $this->actingAs($this->user)
            ->get("/budgets/{$budget->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Budgets/Show')
                ->where('budget.mode', 'global')
                ->where('budget.total_budget', 1500000)
                ->where('budget.total_spent', 900000)
                ->where('budget.total_remaining', 600000)
                ->where('budget.percentage', 60)
                ->has('budget.category_breakdown', 2)
                ->has('recentTransactions', 2)
            );
    }

    public function test_cannot_create_budget_without_global_total_or_category_items(): void
    {
        $response = $this->actingAs($this->user)->post('/budgets', [
            'name' => 'Anggaran Kosong',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
            'total_budget' => 0,
            'items' => [],
        ]);

        $response->assertSessionHasErrors('total_budget');
    }

    public function test_user_can_switch_category_budget_to_global_mode(): void
    {
        $budget = Budget::create([
            'user_id' => $this->user->id,
            'name' => 'Budget Switch',
            'period_start' => '2026-11-01',
            'period_end' => '2026-11-30',
            'total_budget' => 1000000,
        ]);

        $budget->items()->create([
            'category_id' => $this->category->id,
            'amount' => 1000000,
        ]);

        $this->actingAs($this->user)->put("/budgets/{$budget->id}", [
            'name' => 'Budget Switch Global',
            'period_start' => '2026-11-01',
            'period_end' => '2026-11-30',
            'total_budget' => 1500000,
            'items' => [],
        ])->assertRedirect("/budgets/{$budget->id}");

        $this->assertSame(0, $budget->fresh()->items()->count());
        $this->assertSame(1500000, (int) $budget->fresh()->total_budget);
    }
}

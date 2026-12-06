<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\Receivable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceivableTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_user_can_create_and_view_receivable(): void
    {
        $response = $this->actingAs($this->user)->post('/receivables', [
            'debtor_name' => 'Budi Santoso',
            'debtor_phone' => '081234567890',
            'title' => 'Patungan Makan Malam',
            'type' => 'split_bill',
            'total_amount' => 300000,
            'due_date' => now()->addDays(5)->toDateString(),
            'notes' => 'Transfer ke BCA',
        ]);

        $response->assertRedirect('/receivables');

        $this->assertDatabaseHas('receivables', [
            'user_id' => $this->user->id,
            'debtor_name' => 'Budi Santoso',
            'title' => 'Patungan Makan Malam',
            'total_amount' => 300000,
            'paid_amount' => 0,
            'status' => 'open',
        ]);

        $this->actingAs($this->user)->get('/receivables')->assertOk();
    }

    public function test_user_can_record_partial_and_full_payment(): void
    {
        $account = Account::create([
            'user_id' => $this->user->id,
            'name' => 'BCA Utama',
            'type' => AccountType::BANK,
            'currency' => 'IDR',
            'initial_balance' => 1000000,
            'current_balance' => 1000000,
        ]);

        $receivable = Receivable::create([
            'user_id' => $this->user->id,
            'debtor_name' => 'Siti Aminah',
            'title' => 'Talangan Tiket Konser',
            'type' => 'split_bill',
            'total_amount' => 500000,
            'paid_amount' => 0,
            'status' => 'open',
        ]);

        // Partial payment
        $this->actingAs($this->user)->post("/receivables/{$receivable->id}/pay", [
            'amount' => 200000,
            'account_id' => $account->id,
            'notes' => 'Cicilan pertama',
        ])->assertRedirect();

        $receivable->refresh();
        $this->assertSame(200000, (int) $receivable->paid_amount);
        $this->assertSame('partial', $receivable->status);

        // Overpayment rejected
        $this->actingAs($this->user)->post("/receivables/{$receivable->id}/pay", [
            'amount' => 400000,
        ])->assertSessionHasErrors('amount');

        // Final payment auto-marks paid
        $this->actingAs($this->user)->post("/receivables/{$receivable->id}/pay", [
            'amount' => 300000,
            'account_id' => $account->id,
        ])->assertRedirect();

        $receivable->refresh();
        $this->assertSame(500000, (int) $receivable->paid_amount);
        $this->assertSame('paid', $receivable->status);
        $this->assertNotNull($receivable->paid_at);
        $this->assertDatabaseCount('receivable_payments', 2);
    }

    public function test_user_cannot_access_other_users_receivable(): void
    {
        $other = User::factory()->create();
        $receivable = Receivable::create([
            'user_id' => $other->id,
            'debtor_name' => 'Andi',
            'title' => 'Pinjaman Pribadi',
            'type' => 'personal_loan',
            'total_amount' => 1000000,
            'paid_amount' => 0,
            'status' => 'open',
        ]);

        $this->actingAs($this->user)->get("/receivables/{$receivable->id}")->assertForbidden();
        $this->actingAs($this->user)->post("/receivables/{$receivable->id}/pay", ['amount' => 100000])->assertForbidden();
        $this->actingAs($this->user)->delete("/receivables/{$receivable->id}")->assertForbidden();
    }

    public function test_user_can_update_and_delete_receivable(): void
    {
        $receivable = Receivable::create([
            'user_id' => $this->user->id,
            'debtor_name' => 'Rina',
            'title' => 'Reimburse Kantor',
            'type' => 'reimbursement',
            'total_amount' => 450000,
            'paid_amount' => 0,
            'status' => 'open',
        ]);

        $this->actingAs($this->user)->put("/receivables/{$receivable->id}", [
            'debtor_name' => 'Rina Kartika',
            'title' => 'Reimburse Perjalanan Dinas',
            'type' => 'reimbursement',
            'total_amount' => 600000,
        ])->assertRedirect("/receivables/{$receivable->id}");

        $this->assertDatabaseHas('receivables', [
            'id' => $receivable->id,
            'debtor_name' => 'Rina Kartika',
            'total_amount' => 600000,
        ]);

        $this->actingAs($this->user)->delete("/receivables/{$receivable->id}")
            ->assertRedirect('/receivables');

        $this->assertSoftDeleted('receivables', ['id' => $receivable->id]);
    }
}

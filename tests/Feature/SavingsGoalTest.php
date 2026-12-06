<?php

namespace Tests\Feature;

use App\Models\SavingsGoal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavingsGoalTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_user_can_create_and_view_savings_goal(): void
    {
        $response = $this->actingAs($this->user)->post('/goals', [
            'name' => 'Dana Darurat',
            'target_amount' => 15000000,
            'current_amount' => 3000000,
            'target_date' => now()->addMonths(6)->toDateString(),
            'icon' => 'piggy-bank',
            'color' => '#3b63f6',
        ]);

        $response->assertRedirect('/goals');

        $this->assertDatabaseHas('savings_goals', [
            'user_id' => $this->user->id,
            'name' => 'Dana Darurat',
            'target_amount' => 15000000,
            'current_amount' => 3000000,
            'status' => 'active',
        ]);

        $this->actingAs($this->user)->get('/goals')->assertOk();
    }

    public function test_user_can_contribute_and_auto_complete_goal(): void
    {
        $goal = SavingsGoal::create([
            'user_id' => $this->user->id,
            'name' => 'Laptop Baru',
            'target_amount' => 10000000,
            'current_amount' => 7000000,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)->post("/goals/{$goal->id}/contribute", [
            'amount' => 3000000,
            'notes' => 'Bonus akhir bulan',
        ]);

        $response->assertRedirect();

        $goal->refresh();
        $this->assertSame(10000000, $goal->current_amount);
        $this->assertSame('completed', $goal->status);
        $this->assertNotNull($goal->completed_at);
        $this->assertDatabaseCount('savings_goal_contributions', 1);
    }

    public function test_user_can_withdraw_and_cannot_overdraw_goal(): void
    {
        $goal = SavingsGoal::create([
            'user_id' => $this->user->id,
            'name' => 'Liburan',
            'target_amount' => 5000000,
            'current_amount' => 5000000,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        // Overdraw fails validation
        $this->actingAs($this->user)
            ->post("/goals/{$goal->id}/withdraw", ['amount' => 6000000])
            ->assertSessionHasErrors('amount');

        // Valid withdraw re-opens completed goal
        $this->actingAs($this->user)
            ->post("/goals/{$goal->id}/withdraw", ['amount' => 1000000])
            ->assertSessionHasNoErrors();

        $goal->refresh();
        $this->assertSame(4000000, $goal->current_amount);
        $this->assertSame('active', $goal->status);
    }

    public function test_user_cannot_access_other_users_goal(): void
    {
        $other = User::factory()->create();
        $goal = SavingsGoal::create([
            'user_id' => $other->id,
            'name' => 'Target Rahasia',
            'target_amount' => 1000000,
            'current_amount' => 0,
            'status' => 'active',
        ]);

        $this->actingAs($this->user)->get("/goals/{$goal->id}")->assertForbidden();
        $this->actingAs($this->user)->post("/goals/{$goal->id}/contribute", ['amount' => 100000])->assertForbidden();
        $this->actingAs($this->user)->delete("/goals/{$goal->id}")->assertForbidden();
    }
}

<?php

namespace App\Services;

use App\Models\SavingsGoal;
use App\Models\SavingsGoalContribution;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SavingsGoalService
{
    public function __construct(
        private ?DashboardService $dashboardService = null,
    ) {}

    /**
     * Get complete savings goals overview with progress and metrics.
     *
     * @return array<string, mixed>
     */
    public function getOverview(string|int $userId): array
    {
        $goals = SavingsGoal::where('user_id', $userId)
            ->withCount('contributions')
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 WHEN status = 'paused' THEN 1 ELSE 2 END")
            ->orderByRaw('target_date IS NULL')
            ->orderBy('target_date')
            ->orderBy('created_at', 'desc')
            ->get();

        $formatted = $goals->map(fn (SavingsGoal $goal) => $this->formatGoal($goal))->values()->all();

        $totalSaved = (int) $goals->sum('current_amount');
        $totalTarget = (int) $goals->sum('target_amount');
        $activeGoals = $goals->where('status', 'active');
        $completedGoals = $goals->where('status', 'completed');

        $overallProgress = $totalTarget > 0
            ? min(100.0, round(($totalSaved / $totalTarget) * 100, 1))
            : 0.0;

        return [
            'goals' => $formatted,
            'summary' => [
                'total_saved' => $totalSaved,
                'total_target' => $totalTarget,
                'total_remaining' => max(0, $totalTarget - $totalSaved),
                'overall_progress' => $overallProgress,
                'total_count' => $goals->count(),
                'active_count' => $activeGoals->count(),
                'completed_count' => $completedGoals->count(),
            ],
        ];
    }

    /**
     * Format a single goal into a clean serializable array.
     *
     * @return array<string, mixed>
     */
    public function formatGoal(SavingsGoal $goal): array
    {
        $target = max(1, (int) $goal->target_amount);
        $current = max(0, (int) $goal->current_amount);
        $remaining = max(0, $target - $current);
        $progress = min(100.0, round(($current / $target) * 100, 1));

        $daysRemaining = null;
        $monthsRemaining = null;
        $suggestedMonthly = null;
        $isOverdue = false;

        if ($goal->target_date) {
            $today = now()->startOfDay();
            $targetDate = $goal->target_date->copy()->startOfDay();
            $daysRemaining = (int) $today->diffInDays($targetDate, false);
            $isOverdue = $daysRemaining < 0 && $remaining > 0;

            if ($remaining > 0) {
                $monthsRemaining = max(1, (int) ceil(max(1, $daysRemaining) / 30));
                $suggestedMonthly = (int) ceil($remaining / $monthsRemaining);
            }
        }

        return [
            'id' => $goal->id,
            'name' => $goal->name,
            'target_amount' => (int) $goal->target_amount,
            'current_amount' => $current,
            'remaining_amount' => $remaining,
            'progress_percentage' => $progress,
            'target_date' => $goal->target_date?->toDateString(),
            'days_remaining' => $daysRemaining,
            'months_remaining' => $monthsRemaining,
            'suggested_monthly_saving' => $suggestedMonthly,
            'is_overdue' => $isOverdue,
            'icon' => $goal->icon ?: 'piggy-bank',
            'color' => $goal->color ?: '#3b63f6',
            'status' => $goal->status,
            'notes' => $goal->notes,
            'completed_at' => $goal->completed_at?->toISOString(),
            'contributions_count' => (int) ($goal->contributions_count ?? 0),
        ];
    }

    /**
     * Create a new savings goal.
     *
     * @param  array<string, mixed>  $data
     */
    public function createGoal(User $user, array $data): SavingsGoal
    {
        return DB::transaction(function () use ($user, $data) {
            $currentAmount = (int) ($data['current_amount'] ?? 0);
            $targetAmount = (int) $data['target_amount'];
            $isCompleted = $currentAmount >= $targetAmount && $targetAmount > 0;

            $goal = SavingsGoal::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'target_amount' => $targetAmount,
                'current_amount' => $currentAmount,
                'target_date' => $data['target_date'] ?? null,
                'icon' => $data['icon'] ?? 'piggy-bank',
                'color' => $data['color'] ?? '#3b63f6',
                'status' => $isCompleted ? 'completed' : ($data['status'] ?? 'active'),
                'notes' => $data['notes'] ?? null,
                'completed_at' => $isCompleted ? now() : null,
            ]);

            if ($currentAmount > 0) {
                SavingsGoalContribution::create([
                    'savings_goal_id' => $goal->id,
                    'user_id' => $user->id,
                    'account_id' => $data['account_id'] ?? null,
                    'type' => 'deposit',
                    'amount' => $currentAmount,
                    'date' => now()->toDateString(),
                    'notes' => 'Saldo awal target',
                ]);
            }

            $this->clearCache($user->id);

            return $goal;
        });
    }

    /**
     * Update an existing savings goal.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateGoal(SavingsGoal $goal, array $data): SavingsGoal
    {
        $targetAmount = (int) $data['target_amount'];
        $status = $data['status'] ?? $goal->status;
        $completedAt = $goal->completed_at;

        if ($goal->current_amount >= $targetAmount && $targetAmount > 0) {
            $status = 'completed';
            $completedAt = $completedAt ?? now();
        } elseif ($status === 'completed' && $goal->current_amount < $targetAmount) {
            $status = 'active';
            $completedAt = null;
        }

        $goal->update([
            'name' => $data['name'],
            'target_amount' => $targetAmount,
            'target_date' => $data['target_date'] ?? null,
            'icon' => $data['icon'] ?? $goal->icon,
            'color' => $data['color'] ?? $goal->color,
            'status' => $status,
            'notes' => $data['notes'] ?? null,
            'completed_at' => $completedAt,
        ]);

        $this->clearCache($goal->user_id);

        return $goal->fresh();
    }

    /**
     * Deposit funds into a savings goal.
     *
     * @param  array<string, mixed>  $data
     */
    public function contribute(SavingsGoal $goal, array $data): SavingsGoalContribution
    {
        $amount = (int) ($data['amount'] ?? 0);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal setoran harus lebih dari 0.');
        }

        return DB::transaction(function () use ($goal, $data, $amount) {
            $contribution = SavingsGoalContribution::create([
                'savings_goal_id' => $goal->id,
                'user_id' => $goal->user_id,
                'account_id' => $data['account_id'] ?? null,
                'type' => 'deposit',
                'amount' => $amount,
                'date' => $data['date'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
            ]);

            $newAmount = (int) $goal->current_amount + $amount;
            $updates = ['current_amount' => $newAmount];

            if ($newAmount >= (int) $goal->target_amount) {
                $updates['status'] = 'completed';
                $updates['completed_at'] = $goal->completed_at ?? now();
            }

            $goal->update($updates);
            $this->clearCache($goal->user_id);

            return $contribution;
        });
    }

    /**
     * Withdraw funds from a savings goal.
     *
     * @param  array<string, mixed>  $data
     */
    public function withdraw(SavingsGoal $goal, array $data): SavingsGoalContribution
    {
        $amount = (int) ($data['amount'] ?? 0);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal penarikan harus lebih dari 0.');
        }

        if ($amount > (int) $goal->current_amount) {
            throw new InvalidArgumentException('Nominal penarikan melebihi dana terkumpul saat ini.');
        }

        return DB::transaction(function () use ($goal, $data, $amount) {
            $contribution = SavingsGoalContribution::create([
                'savings_goal_id' => $goal->id,
                'user_id' => $goal->user_id,
                'account_id' => $data['account_id'] ?? null,
                'type' => 'withdraw',
                'amount' => $amount,
                'date' => $data['date'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
            ]);

            $newAmount = max(0, (int) $goal->current_amount - $amount);
            $updates = ['current_amount' => $newAmount];

            if ($goal->status === 'completed' && $newAmount < (int) $goal->target_amount) {
                $updates['status'] = 'active';
                $updates['completed_at'] = null;
            }

            $goal->update($updates);
            $this->clearCache($goal->user_id);

            return $contribution;
        });
    }

    protected function clearCache(string|int $userId): void
    {
        ($this->dashboardService ?? app(DashboardService::class))->clearDashboardCache((string) $userId);
    }
}

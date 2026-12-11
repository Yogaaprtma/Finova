<?php

namespace App\Services;

use App\Models\Liability;
use App\Models\Receivable;
use App\Models\RecurringTransaction;
use App\Models\SavingsGoal;

class NotificationCenterService
{
    public function __construct(
        private BudgetService $budgetService,
    ) {}

    /**
     * Collect real-time actionable alerts for a user across budgets, bills, liabilities, and goals.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAlerts(string|int $userId): array
    {
        $alerts = [];

        // 1. Budget threshold warnings (>= 80% spent)
        $budget = $this->budgetService->getCurrentBudgetForUser($userId);
        if ($budget && ! empty($budget['items'])) {
            foreach ($budget['items'] as $item) {
                $pct = (float) ($item['percentage'] ?? 0);
                if ($pct >= 100) {
                    $alerts[] = [
                        'id' => 'budget-over-'.$item['id'],
                        'type' => 'budget',
                        'severity' => 'danger',
                        'title' => "Anggaran {$item['category']['name']} terlampaui",
                        'message' => 'Pemakaian mencapai '.round($pct).'% dari batas bulan ini.',
                        'href' => "/budgets/{$budget['id']}",
                        'meta' => 'Anggaran',
                    ];
                } elseif ($pct >= 80) {
                    $alerts[] = [
                        'id' => 'budget-warn-'.$item['id'],
                        'type' => 'budget',
                        'severity' => 'warning',
                        'title' => "Anggaran {$item['category']['name']} hampir habis",
                        'message' => 'Sudah terpakai '.round($pct).'% dari alokasi bulan ini.',
                        'href' => "/budgets/{$budget['id']}",
                        'meta' => 'Anggaran',
                    ];
                }
            }
        }

        // 2. Upcoming recurring bills (within 7 days)
        $today = now()->startOfDay();
        $activeRecurring = RecurringTransaction::where('user_id', $userId)
            ->where('is_active', true)
            ->get();

        foreach ($activeRecurring as $rec) {
            $nextDate = $rec->getNextDueDate($today);
            if (! $nextDate) {
                continue;
            }

            $daysDiff = (int) $today->diffInDays($nextDate->copy()->startOfDay(), false);
            if ($daysDiff > 7) {
                continue;
            }

            $label = $rec->name ?: $rec->description;
            $amountFormatted = 'Rp '.number_format((int) $rec->amount, 0, ',', '.');

            if ($daysDiff === 0) {
                $alerts[] = [
                    'id' => 'recurring-today-'.$rec->id,
                    'type' => 'recurring',
                    'severity' => 'warning',
                    'title' => "Jatuh tempo hari ini: {$label}",
                    'message' => "Nominal {$amountFormatted} dijadwalkan hari ini.",
                    'href' => '/recurring-transactions',
                    'meta' => 'Transaksi Berulang',
                ];
            } else {
                $alerts[] = [
                    'id' => 'recurring-soon-'.$rec->id,
                    'type' => 'recurring',
                    'severity' => 'info',
                    'title' => "Akan datang: {$label}",
                    'message' => "{$amountFormatted} jatuh tempo {$daysDiff} hari lagi.",
                    'href' => '/recurring-transactions',
                    'meta' => 'Transaksi Berulang',
                ];
            }
        }

        // 3. Liabilities due date within 5 days
        $activeLiabilities = Liability::where('user_id', $userId)
            ->where('is_active', true)
            ->where('current_balance', '>', 0)
            ->whereNotNull('due_date_day')
            ->get();

        foreach ($activeLiabilities as $liability) {
            $dueDay = min(28, max(1, (int) $liability->due_date_day));
            $dueDate = $today->copy()->day($dueDay);
            if ($dueDate->lt($today)) {
                $dueDate->addMonth();
            }
            $daysUntil = (int) $today->diffInDays($dueDate, false);

            if ($daysUntil <= 5) {
                $paymentText = $liability->minimum_payment
                    ? 'Cicilan min. Rp '.number_format((int) $liability->minimum_payment, 0, ',', '.')
                    : 'Sisa Rp '.number_format((int) $liability->current_balance, 0, ',', '.');

                $alerts[] = [
                    'id' => 'liability-due-'.$liability->id,
                    'type' => 'liability',
                    'severity' => $daysUntil <= 1 ? 'danger' : 'warning',
                    'title' => "Jatuh tempo utang: {$liability->name}",
                    'message' => $daysUntil === 0
                        ? "{$paymentText} jatuh tempo hari ini."
                        : "{$paymentText} jatuh tempo {$daysUntil} hari lagi.",
                    'href' => "/liabilities/{$liability->id}",
                    'meta' => 'Utang',
                ];
            }
        }

        // 4. Savings Goals nearing completion or overdue
        $goals = SavingsGoal::where('user_id', $userId)
            ->where('status', 'active')
            ->get();

        foreach ($goals as $goal) {
            $pct = $goal->target_amount > 0
                ? ($goal->current_amount / $goal->target_amount) * 100
                : 0;

            if ($pct >= 90 && $pct < 100) {
                $remaining = 'Rp '.number_format(max(0, $goal->target_amount - $goal->current_amount), 0, ',', '.');
                $alerts[] = [
                    'id' => 'goal-near-'.$goal->id,
                    'type' => 'goal',
                    'severity' => 'success',
                    'title' => "Target {$goal->name} hampir tercapai!",
                    'message' => "Tinggal {$remaining} lagi untuk mencapai 100%.",
                    'href' => "/goals/{$goal->id}",
                    'meta' => 'Target Tabungan',
                ];
            } elseif ($goal->target_date && $goal->target_date->isPast() && $goal->current_amount < $goal->target_amount) {
                $alerts[] = [
                    'id' => 'goal-overdue-'.$goal->id,
                    'type' => 'goal',
                    'severity' => 'warning',
                    'title' => "Tenggat target {$goal->name} terlewati",
                    'message' => 'Terkumpul '.round($pct).'%. Pertimbangkan memperbarui tanggal target.',
                    'href' => "/goals/{$goal->id}",
                    'meta' => 'Target Tabungan',
                ];
            }
        }

        // 5. Open Receivables due soon or overdue
        $openReceivables = Receivable::where('user_id', $userId)
            ->whereIn('status', ['open', 'partial'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $today->copy()->addDays(5)->toDateString())
            ->get();

        foreach ($openReceivables as $rcv) {
            $daysDiff = (int) $today->diffInDays($rcv->due_date->copy()->startOfDay(), false);
            $remaining = 'Rp '.number_format(max(0, $rcv->total_amount - $rcv->paid_amount), 0, ',', '.');

            $alerts[] = [
                'id' => 'receivable-due-'.$rcv->id,
                'type' => 'receivable',
                'severity' => $daysDiff < 0 ? 'warning' : 'info',
                'title' => $daysDiff < 0
                    ? "Piutang lewat jatuh tempo: {$rcv->debtor_name}"
                    : "Pengingat piutang: {$rcv->debtor_name}",
                'message' => $daysDiff < 0
                    ? "{$rcv->title} ({$remaining}) melewati tenggat ".abs($daysDiff).' hari lalu.'
                    : "{$rcv->title} ({$remaining}) jatuh tempo dalam {$daysDiff} hari.",
                'href' => "/receivables/{$rcv->id}",
                'meta' => 'Piutang & Patungan',
            ];
        }

        // Sort by severity: danger > warning > info > success
        $priority = ['danger' => 0, 'warning' => 1, 'info' => 2, 'success' => 3];
        usort($alerts, fn ($a, $b) => ($priority[$a['severity']] ?? 9) <=> ($priority[$b['severity']] ?? 9));

        return array_slice($alerts, 0, 12);
    }
}

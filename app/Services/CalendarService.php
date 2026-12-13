<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\Liability;
use App\Models\Receivable;
use App\Models\RecurringTransaction;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use Carbon\Carbon;

class CalendarService
{
    /**
     * Build monthly financial calendar data merging transactions, recurring schedules,
     * debt due dates, savings goal deadlines, and receivable due dates.
     *
     * @return array<string, mixed>
     */
    public function getMonthData(string|int $userId, string $monthYm): array
    {
        try {
            $monthStart = Carbon::createFromFormat('Y-m', $monthYm)->startOfMonth();
        } catch (\Throwable) {
            $monthStart = now()->startOfMonth();
        }

        $monthEnd = $monthStart->copy()->endOfMonth();
        $daysByDate = [];

        $ensureDay = static function (string $dateKey) use (&$daysByDate): void {
            if (! isset($daysByDate[$dateKey])) {
                $daysByDate[$dateKey] = [
                    'date' => $dateKey,
                    'income' => 0,
                    'expense' => 0,
                    'events' => [],
                ];
            }
        };

        // 1. Actual Transactions in month
        $transactions = Transaction::where('user_id', $userId)
            ->with(['category:id,name,color,icon'])
            ->whereDate('date', '>=', $monthStart->toDateString())
            ->whereDate('date', '<=', $monthEnd->toDateString())
            ->orderBy('date')
            ->orderBy('created_at')
            ->get();

        $totalIncome = 0;
        $totalExpense = 0;

        foreach ($transactions as $tx) {
            $dateKey = $tx->date?->toDateString();
            if (! $dateKey) {
                continue;
            }
            $ensureDay($dateKey);

            $typeVal = $tx->type instanceof \BackedEnum ? $tx->type->value : (string) $tx->type;
            $amount = (int) $tx->amount;

            if ($typeVal === TransactionType::INCOME->value) {
                $daysByDate[$dateKey]['income'] += $amount;
                $totalIncome += $amount;
            } elseif ($typeVal === TransactionType::EXPENSE->value) {
                $daysByDate[$dateKey]['expense'] += $amount;
                $totalExpense += $amount;
            }

            $defaultSubtitle = match ($typeVal) {
                TransactionType::TRANSFER->value => 'Transfer',
                TransactionType::ASSET_PURCHASE->value => 'Pembelian Aset',
                TransactionType::ASSET_SALE->value => 'Penjualan Aset',
                TransactionType::LIABILITY_PAYMENT->value => 'Pembayaran Utang',
                TransactionType::LIABILITY_INCREASE->value => 'Penambahan Utang',
                TransactionType::ADJUSTMENT->value => 'Penyesuaian Saldo',
                default => 'Transaksi',
            };

            $daysByDate[$dateKey]['events'][] = [
                'id' => 'tx-'.$tx->id,
                'kind' => 'transaction',
                'subtype' => $typeVal,
                'title' => $tx->description,
                'subtitle' => $tx->category?->name === 'Uncategorized'
                    ? 'Tanpa Kategori'
                    : ($tx->category?->name ?? $defaultSubtitle),
                'amount' => $amount,
                'href' => "/transactions/{$tx->id}",
            ];
        }

        // 2. Scheduled Recurring Transactions
        $recurringItems = RecurringTransaction::where('user_id', $userId)
            ->where('is_active', true)
            ->get();

        $upcomingBillsTotal = 0;
        $cursor = $monthStart->copy();

        while ($cursor->lte($monthEnd)) {
            $dateKey = $cursor->toDateString();
            foreach ($recurringItems as $rec) {
                $startDate = Carbon::parse($rec->start_date)->startOfDay();
                if ($cursor->lt($startDate)) {
                    continue;
                }
                if ($rec->end_date && $cursor->gt(Carbon::parse($rec->end_date)->startOfDay())) {
                    continue;
                }

                $matches = match ($rec->frequency) {
                    'daily' => true,
                    'weekly' => $rec->day_of_week !== null
                        ? $cursor->dayOfWeek === (int) $rec->day_of_week
                        : $cursor->diffInDays($startDate) % 7 === 0,
                    'biweekly' => $cursor->diffInDays($startDate) % 14 === 0,
                    'monthly' => $rec->day_of_month !== null
                        ? $cursor->day === min((int) $rec->day_of_month, $monthEnd->day)
                        : $cursor->day === min($startDate->day, $monthEnd->day),
                    'yearly' => $cursor->month === $startDate->month && $cursor->day === min($startDate->day, $monthEnd->day),
                    default => false,
                };

                if ($matches) {
                    $ensureDay($dateKey);
                    $amount = (int) $rec->amount;
                    if ($rec->type === 'expense') {
                        $upcomingBillsTotal += $amount;
                    }
                    $daysByDate[$dateKey]['events'][] = [
                        'id' => 'rec-'.$rec->id.'-'.$dateKey,
                        'kind' => 'recurring',
                        'subtype' => $rec->type,
                        'title' => $rec->name ?: $rec->description,
                        'subtitle' => 'Jadwal rutin',
                        'amount' => $amount,
                        'href' => '/recurring-transactions',
                    ];
                }
            }
            $cursor->addDay();
        }

        // 3. Active Liabilities due day
        $liabilities = Liability::where('user_id', $userId)
            ->where('is_active', true)
            ->where('current_balance', '>', 0)
            ->whereNotNull('due_date_day')
            ->get();

        foreach ($liabilities as $liability) {
            $day = min($monthEnd->day, max(1, (int) $liability->due_date_day));
            $dateKey = $monthStart->copy()->day($day)->toDateString();
            $ensureDay($dateKey);

            $amt = (int) ($liability->minimum_payment ?: $liability->current_balance);
            $upcomingBillsTotal += $amt;

            $daysByDate[$dateKey]['events'][] = [
                'id' => 'liab-'.$liability->id,
                'kind' => 'liability',
                'subtype' => 'due',
                'title' => "Jatuh tempo: {$liability->name}",
                'subtitle' => $liability->minimum_payment ? 'Cicilan minimum' : 'Sisa saldo utang',
                'amount' => $amt,
                'href' => "/liabilities/{$liability->id}",
            ];
        }

        // 4. Savings Goals target dates in month
        $goals = SavingsGoal::where('user_id', $userId)
            ->where('status', 'active')
            ->whereDate('target_date', '>=', $monthStart->toDateString())
            ->whereDate('target_date', '<=', $monthEnd->toDateString())
            ->get();

        foreach ($goals as $goal) {
            $dateKey = $goal->target_date?->toDateString();
            if (! $dateKey) {
                continue;
            }
            $ensureDay($dateKey);
            $daysByDate[$dateKey]['events'][] = [
                'id' => 'goal-'.$goal->id,
                'kind' => 'goal',
                'subtype' => 'target',
                'title' => "Tenggat target: {$goal->name}",
                'subtitle' => 'Target tabungan',
                'amount' => max(0, (int) $goal->target_amount - (int) $goal->current_amount),
                'href' => "/goals/{$goal->id}",
            ];
        }

        // 5. Open Receivables due dates in month
        $receivables = Receivable::where('user_id', $userId)
            ->whereIn('status', ['open', 'partial'])
            ->whereDate('due_date', '>=', $monthStart->toDateString())
            ->whereDate('due_date', '<=', $monthEnd->toDateString())
            ->get();

        foreach ($receivables as $rec) {
            $dateKey = $rec->due_date?->toDateString();
            if (! $dateKey) {
                continue;
            }
            $ensureDay($dateKey);
            $daysByDate[$dateKey]['events'][] = [
                'id' => 'rcv-'.$rec->id,
                'kind' => 'receivable',
                'subtype' => 'due',
                'title' => "Piutang: {$rec->debtor_name} ({$rec->title})",
                'subtitle' => 'Jatuh tempo tagihan teman',
                'amount' => max(0, (int) $rec->total_amount - (int) $rec->paid_amount),
                'href' => "/receivables/{$rec->id}",
            ];
        }

        ksort($daysByDate);

        return [
            'month' => $monthStart->format('Y-m'),
            'prev_month' => $monthStart->copy()->subMonth()->format('Y-m'),
            'next_month' => $monthStart->copy()->addMonth()->format('Y-m'),
            'first_day_of_week' => $monthStart->dayOfWeekIso, // 1=Mon..7=Sun
            'days_in_month' => $monthStart->daysInMonth,
            'today' => now()->toDateString(),
            'summary' => [
                'total_income' => $totalIncome,
                'total_expense' => $totalExpense,
                'net' => $totalIncome - $totalExpense,
                'upcoming_bills_total' => $upcomingBillsTotal,
                'active_days' => count($daysByDate),
            ],
            'days' => $daysByDate,
        ];
    }
}

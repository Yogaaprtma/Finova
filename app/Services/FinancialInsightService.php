<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class FinancialInsightService
{
    /**
     * Generate concise, accurate monthly financial insights from real user data.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMonthlyInsights(string|int $userId): array
    {
        $insights = [];

        $thisMonthStart = now()->startOfMonth()->toDateString();
        $thisMonthEnd = now()->endOfMonth()->toDateString();
        $lastMonthStart = now()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $lastMonthEnd = now()->subMonthNoOverflow()->endOfMonth()->toDateString();

        $thisIncome = (int) Transaction::where('user_id', $userId)
            ->where('type', TransactionType::INCOME)
            ->whereDate('date', '>=', $thisMonthStart)
            ->whereDate('date', '<=', $thisMonthEnd)
            ->sum('amount');

        $thisExpense = (int) Transaction::where('user_id', $userId)
            ->where('type', TransactionType::EXPENSE)
            ->whereDate('date', '>=', $thisMonthStart)
            ->whereDate('date', '<=', $thisMonthEnd)
            ->sum('amount');

        $lastExpense = (int) Transaction::where('user_id', $userId)
            ->where('type', TransactionType::EXPENSE)
            ->whereDate('date', '>=', $lastMonthStart)
            ->whereDate('date', '<=', $lastMonthEnd)
            ->sum('amount');

        // 1. Month-over-month expense comparison
        if ($thisExpense > 0 && $lastExpense > 0) {
            $diffPct = round((($thisExpense - $lastExpense) / $lastExpense) * 100, 1);
            if ($diffPct > 10) {
                $insights[] = [
                    'id' => 'expense-up',
                    'tone' => 'warning',
                    'title' => 'Pengeluaran naik '.abs($diffPct).'% dibanding bulan lalu',
                    'description' => 'Total belanja bulan ini Rp '.number_format($thisExpense, 0, ',', '.').' dibanding Rp '.number_format($lastExpense, 0, ',', '.').' bulan sebelumnya.',
                    'action_label' => 'Cek Laporan',
                    'action_href' => '/reports?type=expense_category',
                ];
            } elseif ($diffPct < -5) {
                $insights[] = [
                    'id' => 'expense-down',
                    'tone' => 'positive',
                    'title' => 'Pengeluaran lebih hemat '.abs($diffPct).'%',
                    'description' => 'Pengeluaran bulan ini Rp '.number_format($thisExpense, 0, ',', '.').', turun dari Rp '.number_format($lastExpense, 0, ',', '.').' bulan lalu.',
                    'action_label' => 'Lihat Arus Kas',
                    'action_href' => '/reports?type=cash_flow',
                ];
            } else {
                $insights[] = [
                    'id' => 'expense-stable',
                    'tone' => 'neutral',
                    'title' => 'Pola pengeluaran bulan ini cukup stabil',
                    'description' => 'Pengeluaran Rp '.number_format($thisExpense, 0, ',', '.').' berada di kisaran yang sama dengan bulan sebelumnya.',
                    'action_label' => 'Rincian Laporan',
                    'action_href' => '/reports',
                ];
            }
        }

        // 2. Savings rate health
        if ($thisIncome > 0) {
            $net = $thisIncome - $thisExpense;
            $rate = round(($net / $thisIncome) * 100, 1);

            if ($rate >= 20) {
                $insights[] = [
                    'id' => 'savings-healthy',
                    'tone' => 'positive',
                    'title' => "Rasio tabungan sehat di {$rate}%",
                    'description' => 'Surplus Rp '.number_format($net, 0, ',', '.').' bulan ini melampaui patokan sehat 20%. Pertimbangkan alokasikan ke Target Tabungan atau Investasi.',
                    'action_label' => 'Isi Target Tabungan',
                    'action_href' => '/goals',
                ];
            } elseif ($rate >= 0) {
                $insights[] = [
                    'id' => 'savings-tight',
                    'tone' => 'neutral',
                    'title' => "Rasio tabungan berada di {$rate}%",
                    'description' => 'Sisa surplus Rp '.number_format($net, 0, ',', '.').'. Meninjau pos pengeluaran terbesar bisa membantu mendekati target 20%.',
                    'action_label' => 'Atur Anggaran',
                    'action_href' => '/budgets',
                ];
            } else {
                $insights[] = [
                    'id' => 'savings-deficit',
                    'tone' => 'danger',
                    'title' => 'Arus kas bulan ini mengalami defisit',
                    'description' => 'Pengeluaran melebihi pemasukan sebesar Rp '.number_format(abs($net), 0, ',', '.').'. Evaluasi pengeluaran non-esensial.',
                    'action_label' => 'Evaluasi Kategori',
                    'action_href' => '/reports?type=expense_category',
                ];
            }
        }

        // 3. Top spending category this month
        if ($thisExpense > 0) {
            $topCategory = Transaction::where('transactions.user_id', $userId)
                ->where('transactions.type', TransactionType::EXPENSE)
                ->whereDate('transactions.date', '>=', $thisMonthStart)
                ->whereDate('transactions.date', '<=', $thisMonthEnd)
                ->leftJoin('categories', 'transactions.category_id', '=', 'categories.id')
                ->select(
                    DB::raw("COALESCE(categories.name, 'Tanpa Kategori') as category_name"),
                    DB::raw('SUM(transactions.amount) as total_amount'),
                    DB::raw('COUNT(transactions.id) as tx_count')
                )
                ->groupBy('categories.name')
                ->orderByDesc('total_amount')
                ->first();

            if ($topCategory && (int) $topCategory->total_amount > 0) {
                $catName = $topCategory->category_name === 'Uncategorized'
                    ? 'Tanpa Kategori'
                    : $topCategory->category_name;
                $share = round(((int) $topCategory->total_amount / $thisExpense) * 100, 1);

                $insights[] = [
                    'id' => 'top-category',
                    'tone' => $share >= 45 ? 'warning' : 'neutral',
                    'title' => "Pos terbesar: {$catName} ({$share}%)",
                    'description' => 'Mencapai Rp '.number_format((int) $topCategory->total_amount, 0, ',', '.')." dari {$topCategory->tx_count} transaksi bulan ini.",
                    'action_label' => 'Lihat Kategori',
                    'action_href' => '/reports?type=expense_category',
                ];
            }
        }

        return array_slice($insights, 0, 3);
    }
}

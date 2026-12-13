<?php

namespace App\Services;

use App\Enums\AssetType;
use App\Enums\TransactionType;
use App\Models\AssetAccount;
use App\Models\Liability;
use App\Models\Transaction;

class FinancialHealthService
{
    public function __construct(
        private DashboardService $dashboardService,
        private BudgetService $budgetService,
    ) {}

    /**
     * Compute a comprehensive 0-100 Financial Health Score across 5 pillars
     * plus baseline metrics to pre-populate the interactive financial calculators.
     *
     * @return array<string, mixed>
     */
    public function analyze(string|int $userId): array
    {
        $netWorth = $this->dashboardService->getNetWorthData((string) $userId);
        $totalCash = (int) $netWorth['total_cash'];
        $totalInvestments = (int) $netWorth['total_investments'];
        $totalAssets = (int) $netWorth['total_assets'];
        $totalLiabilities = (int) $netWorth['total_liabilities'];

        // 3-month average income & expense
        $threeMonthsStart = now()->subMonthsNoOverflow(2)->startOfMonth()->toDateString();
        $todayEnd = now()->endOfMonth()->toDateString();

        $income3m = (int) Transaction::where('user_id', $userId)
            ->where('type', TransactionType::INCOME)
            ->whereDate('date', '>=', $threeMonthsStart)
            ->whereDate('date', '<=', $todayEnd)
            ->sum('amount');

        $expense3m = (int) Transaction::where('user_id', $userId)
            ->where('type', TransactionType::EXPENSE)
            ->whereDate('date', '>=', $threeMonthsStart)
            ->whereDate('date', '<=', $todayEnd)
            ->sum('amount');

        $avgMonthlyIncome = (int) round($income3m / 3);
        $avgMonthlyExpense = (int) round($expense3m / 3);
        $savingsRate = $income3m > 0
            ? round((($income3m - $expense3m) / $income3m) * 100, 1)
            : 0.0;

        // Pillar 1: Savings Rate (max 25 pts, target >= 20%)
        $savingsScore = $income3m > 0
            ? (int) round(min(25, max(0, ($savingsRate / 20) * 25)))
            : 0;

        // Pillar 2: Emergency Fund Months (max 25 pts, target >= 6 months)
        $emergencyMonths = $avgMonthlyExpense > 0
            ? round($totalCash / $avgMonthlyExpense, 1)
            : ($totalCash > 0 ? 6.0 : 0.0);
        $emergencyScore = (int) round(min(25, max(0, ($emergencyMonths / 6) * 25)));

        // Pillar 3: Debt-to-Asset Ratio (max 20 pts, target < 35%)
        $debtRatio = $totalAssets > 0
            ? round(($totalLiabilities / $totalAssets) * 100, 1)
            : ($totalLiabilities > 0 ? 100.0 : 0.0);

        if ($totalLiabilities === 0 && $totalAssets > 0) {
            $debtScore = 20;
        } elseif ($totalAssets === 0 && $totalLiabilities === 0) {
            $debtScore = 10;
        } elseif ($debtRatio <= 35) {
            $debtScore = (int) round(20 - (($debtRatio / 35) * 4));
        } else {
            $debtScore = (int) round(max(0, 16 - ((($debtRatio - 35) / 65) * 16)));
        }

        // Pillar 4: Budget Discipline (max 15 pts)
        $budget = $this->budgetService->getCurrentBudgetForUser($userId);
        $budgetScore = 7;
        $budgetDetail = 'Belum ada anggaran aktif bulan ini';
        if ($budget) {
            $usagePct = (float) ($budget['percentage'] ?? 0);
            if ($usagePct <= 85) {
                $budgetScore = 15;
                $budgetDetail = 'Terjaga rapi ('.round($usagePct).'% terpakai)';
            } elseif ($usagePct <= 100) {
                $budgetScore = 11;
                $budgetDetail = 'Mendekati batas ('.round($usagePct).'% terpakai)';
            } else {
                $budgetScore = 4;
                $budgetDetail = 'Melebihi batas ('.round($usagePct).'% terpakai)';
            }
        }

        // Pillar 5: Asset Diversification (max 15 pts)
        $allocation = $this->dashboardService->getAssetAllocationData((string) $userId, $totalCash);
        $classCount = count($allocation['items'] ?? []);
        $diversificationScore = match (true) {
            $classCount >= 4 => 15,
            $classCount === 3 => 12,
            $classCount === 2 => 9,
            $classCount === 1 => 5,
            default => 0,
        };

        $totalScore = min(100, max(0, $savingsScore + $emergencyScore + $debtScore + $budgetScore + $diversificationScore));

        [$grade, $label, $tone] = match (true) {
            $totalScore >= 85 => ['A', 'Sangat Sehat', 'positive'],
            $totalScore >= 70 => ['B', 'Sehat', 'positive'],
            $totalScore >= 50 => ['C', 'Cukup Baik', 'warning'],
            $totalScore >= 30 => ['D', 'Perlu Perhatian', 'warning'],
            default => ['E', 'Perlu Pembenahan', 'danger'],
        };

        $pillars = [
            [
                'key' => 'savings',
                'label' => 'Rasio Tabungan',
                'score' => $savingsScore,
                'max' => 25,
                'metric' => $income3m > 0 ? "{$savingsRate}%" : 'Belum ada data',
                'target' => 'Target ≥ 20%',
                'href' => '/reports?type=income_expense',
            ],
            [
                'key' => 'emergency',
                'label' => 'Dana Darurat',
                'score' => $emergencyScore,
                'max' => 25,
                'metric' => "{$emergencyMonths} bulan",
                'target' => 'Target ≥ 6 bulan pengeluaran',
                'href' => '/goals',
            ],
            [
                'key' => 'debt',
                'label' => 'Rasio Utang vs Aset',
                'score' => $debtScore,
                'max' => 20,
                'metric' => "{$debtRatio}%",
                'target' => 'Target < 35%',
                'href' => '/liabilities',
            ],
            [
                'key' => 'budget',
                'label' => 'Disiplin Anggaran',
                'score' => $budgetScore,
                'max' => 15,
                'metric' => $budgetDetail,
                'target' => 'Batas ≤ 100% anggaran',
                'href' => '/budgets',
            ],
            [
                'key' => 'diversification',
                'label' => 'Diversifikasi Aset',
                'score' => $diversificationScore,
                'max' => 15,
                'metric' => "{$classCount} kelas aset",
                'target' => 'Ideal ≥ 3 kelas aset',
                'href' => '/assets',
            ],
        ];

        $recommendations = [];
        if ($emergencyMonths < 6) {
            $recommendations[] = [
                'title' => 'Perkuat Dana Darurat hingga 6 bulan pengeluaran',
                'detail' => "Saat ini dana kas menutup sekitar {$emergencyMonths} bulan. Buat Target Tabungan Dana Darurat untuk menutup selisihnya.",
                'href' => '/goals/create',
                'cta' => 'Buat Target Dana Darurat',
            ];
        }
        if ($savingsRate < 20 && $income3m > 0) {
            $recommendations[] = [
                'title' => 'Tingkatkan rasio tabungan menuju 20%',
                'detail' => "Rasio tabungan 3 bulan terakhir Anda {$savingsRate}%. Evaluasi kategori pengeluaran terbesar di Laporan.",
                'href' => '/reports?type=expense_category',
                'cta' => 'Cek Kategori Pengeluaran',
            ];
        }
        if ($debtRatio > 35) {
            $recommendations[] = [
                'title' => 'Turunkan rasio utang di bawah 35% aset',
                'detail' => "Rasio utang saat ini {$debtRatio}%. Gunakan tab Simulasi Pelunasan Utang (Avalanche) untuk menghemat bunga.",
                'href' => '/liabilities',
                'cta' => 'Kelola Utang',
            ];
        }
        if (! $budget) {
            $recommendations[] = [
                'title' => 'Aktifkan Anggaran Bulanan',
                'detail' => 'Membuat batas jatah bulanan atau per kategori dapat menaikkan skor disiplin anggaran hingga +8 poin.',
                'href' => '/budgets/create',
                'cta' => 'Buat Anggaran',
            ];
        } elseif ((float) ($budget['percentage'] ?? 0) > 100) {
            $pct = round((float) $budget['percentage']);
            $recommendations[] = [
                'title' => 'Kendalikan pengeluaran yang melampaui batas anggaran',
                'detail' => "Pemakaian anggaran periode ini sudah mencapai {$pct}%. Tinjau pos pengeluaran terbesar atau sesuaikan batas anggaran agar skor disiplin kembali penuh.",
                'href' => "/budgets/{$budget['id']}",
                'cta' => 'Tinjau Anggaran',
            ];
        } elseif ((float) ($budget['percentage'] ?? 0) > 85) {
            $pct = round((float) $budget['percentage']);
            $recommendations[] = [
                'title' => 'Jaga sisa anggaran agar tetap di bawah batas',
                'detail' => "Pemakaian anggaran sudah mencapai {$pct}%. Pantau batas aman harian untuk menjaga skor disiplin tetap optimal.",
                'href' => "/budgets/{$budget['id']}",
                'cta' => 'Lihat Anggaran',
            ];
        }
        if ($classCount < 3) {
            $recommendations[] = [
                'title' => 'Diversifikasi portofolio ke minimal 3 kelas aset',
                'detail' => 'Selain kas bank, pertimbangkan instrumen reksa dana, obligasi/SBN, emas, atau saham sesuai profil risiko.',
                'href' => '/assets/create',
                'cta' => 'Tambah Aset',
            ];
        }

        // Gold & liquid zakat baseline
        $goldValue = 0;
        $assets = AssetAccount::where('user_id', $userId)->where('is_active', true)->get();
        foreach ($assets as $asset) {
            if ($asset->type === AssetType::GOLD) {
                $goldValue += $asset->current_value;
            }
        }

        $activeLiabilities = Liability::where('user_id', $userId)
            ->where('is_active', true)
            ->where('current_balance', '>', 0)
            ->orderByDesc('interest_rate')
            ->get()
            ->map(fn (Liability $l) => [
                'id' => $l->id,
                'name' => $l->name,
                'balance' => (int) $l->current_balance,
                'interest_rate' => (float) ($l->interest_rate ?? 0),
                'minimum_payment' => (int) ($l->minimum_payment ?: max(100000, round($l->current_balance * 0.05))),
            ])
            ->values()
            ->all();

        return [
            'score' => $totalScore,
            'grade' => $grade,
            'label' => $label,
            'tone' => $tone,
            'pillars' => $pillars,
            'recommendations' => array_slice($recommendations, 0, 4),
            'baselines' => [
                'total_cash' => $totalCash,
                'total_investments' => $totalInvestments,
                'gold_value' => $goldValue,
                'total_liabilities' => $totalLiabilities,
                'avg_monthly_income' => $avgMonthlyIncome,
                'avg_monthly_expense' => $avgMonthlyExpense,
                'liabilities' => $activeLiabilities,
            ],
        ];
    }
}

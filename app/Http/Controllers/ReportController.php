<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Services\FinancialInsightService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private ReportService $reportService,
        private ?FinancialInsightService $insightService = null,
    ) {
        $this->insightService = $insightService ?? app(FinancialInsightService::class);
    }

    /**
     * Display financial reports with interactive charts and tables.
     */
    public function index(Request $request): Response
    {
        $userId = $request->user()->id;
        $activeType = $request->query('type', 'income_expense');

        $filters = [
            'type' => $activeType,
            'period' => $request->query('period', in_array($activeType, ['expense_category']) ? 'this_month' : 'last_6_months'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'account_id' => $request->query('account_id'),
        ];

        $reportData = match ($activeType) {
            'cash_flow' => $this->reportService->getCashFlowReport($userId, $filters),
            'expense_category' => $this->reportService->getExpenseByCategoryReport($userId, $filters),
            'net_worth' => $this->reportService->getNetWorthTrendReport($userId, $filters),
            'asset_allocation' => $this->reportService->getAssetAllocationReport($userId),
            default => $this->reportService->getIncomeExpenseReport($userId, $filters),
        };

        $accounts = Account::where('user_id', $userId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'current_balance']);

        return Inertia::render('Reports/Index', [
            'activeType' => $activeType,
            'reportData' => $reportData,
            'filters' => $filters,
            'accounts' => $accounts,
            'insights' => $this->insightService->getMonthlyInsights($userId),
        ]);
    }

    /**
     * Export the active financial report as UTF-8 BOM CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $userId = $request->user()->id;
        $activeType = $request->query('type', 'income_expense');

        $filters = [
            'type' => $activeType,
            'period' => $request->query('period', in_array($activeType, ['expense_category']) ? 'this_month' : 'last_6_months'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'account_id' => $request->query('account_id'),
        ];

        $reportData = match ($activeType) {
            'cash_flow' => $this->reportService->getCashFlowReport($userId, $filters),
            'expense_category' => $this->reportService->getExpenseByCategoryReport($userId, $filters),
            'net_worth' => $this->reportService->getNetWorthTrendReport($userId, $filters),
            'asset_allocation' => $this->reportService->getAssetAllocationReport($userId),
            default => $this->reportService->getIncomeExpenseReport($userId, $filters),
        };

        $filename = 'finova-laporan-'.$activeType.'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($activeType, $reportData) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            if ($activeType === 'cash_flow') {
                fputcsv($out, ['Bulan', 'Dana Masuk (IDR)', 'Dana Keluar (IDR)', 'Arus Kas Bersih (IDR)', 'Kumulatif (IDR)']);
                foreach ($reportData['table'] ?? [] as $row) {
                    fputcsv($out, [$row['label'], $row['inflow'], $row['outflow'], $row['net_flow'], $row['cumulative_flow']]);
                }
            } elseif ($activeType === 'expense_category') {
                fputcsv($out, ['Kategori', 'Jumlah Transaksi', 'Total Pengeluaran (IDR)', 'Persentase (%)']);
                foreach ($reportData['table'] ?? [] as $row) {
                    $name = $row['name'] === 'Uncategorized' ? 'Tanpa Kategori' : $row['name'];
                    fputcsv($out, [$name, $row['count'], $row['amount'], $row['percentage']]);
                }
            } elseif ($activeType === 'net_worth') {
                fputcsv($out, ['Tanggal', 'Kas & Bank (IDR)', 'Investasi (IDR)', 'Utang (IDR)', 'Kekayaan Bersih (IDR)']);
                foreach ($reportData['table'] ?? [] as $row) {
                    fputcsv($out, [$row['date'], $row['total_cash'], $row['total_investments'], $row['total_liabilities'], $row['net_worth']]);
                }
            } elseif ($activeType === 'asset_allocation') {
                fputcsv($out, ['Kelas Aset', 'Jumlah Aset', 'Total Nilai (IDR)', 'Persentase (%)']);
                foreach ($reportData['allocation']['items'] ?? [] as $item) {
                    fputcsv($out, [$item['label'], $item['count'], $item['value'], $item['percentage']]);
                }
            } else {
                fputcsv($out, ['Bulan', 'Pemasukan (IDR)', 'Pengeluaran (IDR)', 'Arus Bersih (IDR)', 'Rasio Tabungan (%)']);
                foreach ($reportData['table'] ?? [] as $row) {
                    fputcsv($out, [$row['label'], $row['income'], $row['expense'], $row['net'], $row['savings_rate']]);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

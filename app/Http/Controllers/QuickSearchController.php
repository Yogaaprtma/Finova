<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AssetAccount;
use App\Models\Category;
use App\Models\Liability;
use App\Models\Receivable;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuickSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        $userId = $request->user()->id;

        if (mb_strlen($query) < 2) {
            return response()->json([
                'results' => [],
            ]);
        }

        $results = [];
        $like = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';

        // Transactions
        $transactions = Transaction::where('user_id', $userId)
            ->where(function ($q) use ($query, $like) {
                $q->where('description', $like, "%{$query}%")
                    ->orWhere('notes', $like, "%{$query}%");
            })
            ->latest('date')
            ->limit(5)
            ->get(['id', 'description', 'amount', 'type', 'date']);

        foreach ($transactions as $tx) {
            $typeVal = $tx->type instanceof \BackedEnum ? $tx->type->value : (string) $tx->type;
            $results[] = [
                'id' => 'tx-'.$tx->id,
                'group' => 'Transaksi',
                'title' => $tx->description,
                'subtitle' => $tx->date?->format('d/m/Y').' · Rp '.number_format((int) $tx->amount, 0, ',', '.'),
                'badge' => match ($typeVal) {
                    'income' => 'Pemasukan',
                    'transfer' => 'Transfer',
                    default => 'Pengeluaran',
                },
                'href' => "/transactions/{$tx->id}",
            ];
        }

        // Accounts
        $accounts = Account::where('user_id', $userId)
            ->where('name', $like, "%{$query}%")
            ->limit(4)
            ->get(['id', 'name', 'current_balance']);

        foreach ($accounts as $acc) {
            $results[] = [
                'id' => 'acc-'.$acc->id,
                'group' => 'Rekening',
                'title' => $acc->name,
                'subtitle' => 'Saldo Rp '.number_format((int) $acc->current_balance, 0, ',', '.'),
                'href' => "/accounts/{$acc->id}",
            ];
        }

        // Assets
        $assets = AssetAccount::where('user_id', $userId)
            ->where(function ($q) use ($query, $like) {
                $q->where('name', $like, "%{$query}%")
                    ->orWhere('ticker', $like, "%{$query}%")
                    ->orWhere('platform', $like, "%{$query}%");
            })
            ->limit(4)
            ->get(['id', 'name', 'ticker']);

        foreach ($assets as $asset) {
            $results[] = [
                'id' => 'asset-'.$asset->id,
                'group' => 'Aset & Investasi',
                'title' => $asset->name,
                'subtitle' => $asset->ticker ? "Kode: {$asset->ticker}" : 'Portofolio aset',
                'href' => "/assets/{$asset->id}",
            ];
        }

        // Liabilities
        $liabilities = Liability::where('user_id', $userId)
            ->where('name', $like, "%{$query}%")
            ->limit(4)
            ->get(['id', 'name', 'current_balance']);

        foreach ($liabilities as $l) {
            $results[] = [
                'id' => 'liab-'.$l->id,
                'group' => 'Utang',
                'title' => $l->name,
                'subtitle' => 'Sisa Rp '.number_format((int) $l->current_balance, 0, ',', '.'),
                'href' => "/liabilities/{$l->id}",
            ];
        }

        // Savings Goals
        $goals = SavingsGoal::where('user_id', $userId)
            ->where('name', $like, "%{$query}%")
            ->limit(4)
            ->get(['id', 'name', 'current_amount', 'target_amount']);

        foreach ($goals as $goal) {
            $pct = $goal->target_amount > 0 ? round(($goal->current_amount / $goal->target_amount) * 100) : 0;
            $results[] = [
                'id' => 'goal-'.$goal->id,
                'group' => 'Target Tabungan',
                'title' => $goal->name,
                'subtitle' => "Terkumpul {$pct}% dari Rp ".number_format((int) $goal->target_amount, 0, ',', '.'),
                'href' => "/goals/{$goal->id}",
            ];
        }

        // Receivables
        $receivables = Receivable::where('user_id', $userId)
            ->where(function ($q) use ($query, $like) {
                $q->where('debtor_name', $like, "%{$query}%")
                    ->orWhere('title', $like, "%{$query}%");
            })
            ->limit(4)
            ->get(['id', 'debtor_name', 'title', 'total_amount', 'paid_amount', 'status']);

        foreach ($receivables as $rcv) {
            $remaining = max(0, (int) $rcv->total_amount - (int) $rcv->paid_amount);
            $results[] = [
                'id' => 'rcv-'.$rcv->id,
                'group' => 'Piutang & Patungan',
                'title' => "{$rcv->debtor_name} — {$rcv->title}",
                'subtitle' => $rcv->status === 'paid'
                    ? 'Sudah lunas'
                    : 'Sisa Rp '.number_format($remaining, 0, ',', '.'),
                'href' => "/receivables/{$rcv->id}",
            ];
        }

        // Categories
        $categories = Category::where('user_id', $userId)
            ->where('name', $like, "%{$query}%")
            ->limit(4)
            ->get(['id', 'name', 'type']);

        foreach ($categories as $cat) {
            $typeVal = $cat->type instanceof \BackedEnum ? $cat->type->value : (string) $cat->type;
            $results[] = [
                'id' => 'cat-'.$cat->id,
                'group' => 'Kategori',
                'title' => $cat->name,
                'subtitle' => $typeVal === 'income' ? 'Kategori Pemasukan' : 'Kategori Pengeluaran',
                'href' => "/categories/{$cat->id}/edit",
            ];
        }

        return response()->json([
            'results' => $results,
        ]);
    }
}

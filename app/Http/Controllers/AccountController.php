<?php

namespace App\Http\Controllers;

use App\Enums\AccountType;
use App\Models\Account;
use App\Services\DashboardService;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountController extends Controller
{
    /**
     * Display a listing of the accounts.
     */
    public function index(Request $request): Response
    {
        $accounts = Account::where('user_id', $request->user()->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $totalBalance = $accounts->sum('current_balance');

        return Inertia::render('Accounts/Index', [
            'accounts' => $accounts,
            'totalBalance' => $totalBalance,
        ]);
    }

    /**
     * Show the form for creating a new account.
     */
    public function create(): Response
    {
        return Inertia::render('Accounts/Create', [
            'accountTypes' => AccountType::cases(),
        ]);
    }

    /**
     * Store a newly created account in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('accounts')->where(fn ($query) => $query->where('user_id', $request->user()->id))->whereNull('deleted_at'),
            ],
            'type' => ['required', Rule::enum(AccountType::class)],
            'currency' => ['required', 'string', 'size:3'],
            'initial_balance' => ['required', 'numeric'],
            'icon' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
        ]);

        $validated['user_id'] = $request->user()->id;
        $validated['current_balance'] = 0; // Balance will be recalculated by TransactionService

        // Ensure defaults if not provided
        $validated['currency'] = $validated['currency'] ?? 'IDR';

        $account = DB::transaction(function () use ($validated, $request) {
            $account = Account::create($validated);

            if ($validated['initial_balance'] != 0) {
                // Record initial balance as an adjustment transaction per Financial Logic Spec
                app(TransactionService::class)->createAdjustment([
                    'user_id' => $request->user()->id,
                    'account_id' => $account->id,
                    'amount' => $validated['initial_balance'],
                    'description' => 'Initial Balance',
                    'date' => now(),
                    'category_id' => null,
                    'source' => 'system',
                ]);
            }

            return $account;
        });

        app(DashboardService::class)->clearDashboardCache((string) $request->user()->id);

        return redirect()->route('accounts.index')->with('success', 'Account created successfully.');
    }

    /**
     * Display the specified account.
     */
    public function show(Request $request, Account $account): Response
    {
        if ($account->user_id !== $request->user()->id) {
            abort(403);
        }

        $transactions = $account->transactions()
            ->with(['category'])
            ->latest('transactions.date')
            ->latest('transactions.created_at')
            ->latest('transactions.id')
            ->paginate(15);

        return Inertia::render('Accounts/Show', [
            'account' => $account,
            'transactions' => $transactions,
        ]);
    }

    /**
     * Show the form for editing the specified account.
     */
    public function edit(Request $request, Account $account): Response
    {
        if ($account->user_id !== $request->user()->id) {
            abort(403);
        }

        return Inertia::render('Accounts/Edit', [
            'account' => $account,
            'accountTypes' => AccountType::cases(),
        ]);
    }

    /**
     * Update the specified account in storage.
     */
    public function update(Request $request, Account $account): RedirectResponse
    {
        if ($account->user_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('accounts')
                    ->where(fn ($query) => $query->where('user_id', $request->user()->id))
                    ->whereNull('deleted_at')
                    ->ignore($account->id),
            ],
            'type' => ['required', Rule::enum(AccountType::class)],
            'currency' => ['required', 'string', 'size:3'],
            'icon' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $account->update($validated);
        app(DashboardService::class)->clearDashboardCache((string) $request->user()->id);

        return redirect()->route('accounts.index')->with('success', 'Account updated successfully.');
    }

    /**
     * Remove the specified account from storage.
     */
    public function destroy(Request $request, Account $account): RedirectResponse
    {
        if ($account->user_id !== $request->user()->id) {
            abort(403);
        }

        $account->delete();
        app(DashboardService::class)->clearDashboardCache((string) $request->user()->id);

        return redirect()->route('accounts.index')->with('success', 'Account deleted successfully.');
    }

    /**
     * Export user's accounts as UTF-8 BOM CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $accounts = Account::where('user_id', $request->user()->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $filename = 'finova-rekening-'.now()->format('Y-m-d').'.csv';

        $sanitize = static function (?string $value): string {
            $str = (string) ($value ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
                return "'".$str;
            }

            return $str;
        };

        return response()->streamDownload(function () use ($accounts, $sanitize) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Nama', 'Jenis', 'Mata Uang', 'Saldo Awal', 'Saldo Saat Ini', 'Status', 'Deskripsi']);

            foreach ($accounts as $account) {
                $typeVal = $account->type instanceof \BackedEnum ? $account->type->value : (string) $account->type;
                $typeLabel = match ($typeVal) {
                    'bank' => 'Bank',
                    'cash' => 'Tunai',
                    'ewallet' => 'E-Wallet',
                    default => ucfirst($typeVal),
                };

                fputcsv($out, [
                    $sanitize($account->name),
                    $typeLabel,
                    $account->currency ?: 'IDR',
                    (int) $account->initial_balance,
                    (int) $account->current_balance,
                    $account->is_active ? 'Aktif' : 'Nonaktif',
                    $sanitize($account->description),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

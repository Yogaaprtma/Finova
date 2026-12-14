<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Receivable;
use App\Services\ReceivableService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class ReceivableController extends Controller
{
    public function __construct(
        protected ReceivableService $receivableService,
    ) {}

    public function index(Request $request): Response
    {
        $overview = $this->receivableService->getOverview($request->user()->id);

        $accounts = Account::where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        return Inertia::render('Receivables/Index', [
            'receivables' => $overview['receivables'],
            'summary' => $overview['summary'],
            'accounts' => $accounts,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Receivables/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'debtor_name' => ['required', 'string', 'max:120'],
            'debtor_phone' => ['nullable', 'string', 'max:30'],
            'title' => ['required', 'string', 'max:160'],
            'type' => ['required', Rule::in(['split_bill', 'personal_loan', 'reimbursement', 'other'])],
            'total_amount' => ['required', 'integer', 'min:1'],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->receivableService->create($request->user(), $validated);

        return redirect()->route('receivables.index')->with('success', 'Catatan piutang berhasil disimpan.');
    }

    public function show(Request $request, Receivable $receivable): Response
    {
        if ($receivable->user_id !== $request->user()->id) {
            abort(403);
        }

        $receivable->loadCount('payments');
        $payments = $receivable->payments()
            ->with('account:id,name')
            ->limit(50)
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'amount' => (int) $p->amount,
                'date' => $p->date?->toDateString(),
                'notes' => $p->notes,
                'account' => $p->account ? ['id' => $p->account->id, 'name' => $p->account->name] : null,
            ])
            ->values()
            ->all();

        $accounts = Account::where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        return Inertia::render('Receivables/Show', [
            'receivable' => $this->receivableService->formatReceivable($receivable),
            'payments' => $payments,
            'accounts' => $accounts,
        ]);
    }

    public function edit(Request $request, Receivable $receivable): Response
    {
        if ($receivable->user_id !== $request->user()->id) {
            abort(403);
        }

        return Inertia::render('Receivables/Edit', [
            'receivable' => $this->receivableService->formatReceivable($receivable),
        ]);
    }

    public function update(Request $request, Receivable $receivable): RedirectResponse
    {
        if ($receivable->user_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'debtor_name' => ['required', 'string', 'max:120'],
            'debtor_phone' => ['nullable', 'string', 'max:30'],
            'title' => ['required', 'string', 'max:160'],
            'type' => ['required', Rule::in(['split_bill', 'personal_loan', 'reimbursement', 'other'])],
            'total_amount' => ['required', 'integer', 'min:1'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->receivableService->update($receivable, $validated);

        return redirect()->route('receivables.show', $receivable)->with('success', 'Piutang berhasil diperbarui.');
    }

    public function destroy(Request $request, Receivable $receivable): RedirectResponse
    {
        if ($receivable->user_id !== $request->user()->id) {
            abort(403);
        }

        $receivable->delete();

        return redirect()->route('receivables.index')->with('success', 'Piutang berhasil dihapus.');
    }

    public function pay(Request $request, Receivable $receivable): RedirectResponse
    {
        if ($receivable->user_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'date' => ['nullable', 'date'],
            'account_id' => [
                'nullable',
                Rule::exists('accounts', 'id')->where('user_id', $request->user()->id),
            ],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->receivableService->recordPayment($receivable, $validated);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('success', 'Pembayaran piutang berhasil dicatat.');
    }
}

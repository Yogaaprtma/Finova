<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\SavingsGoal;
use App\Services\DashboardService;
use App\Services\SavingsGoalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class SavingsGoalController extends Controller
{
    public function __construct(
        protected SavingsGoalService $savingsGoalService,
        protected DashboardService $dashboardService,
    ) {}

    public function index(Request $request): Response
    {
        $overview = $this->savingsGoalService->getOverview($request->user()->id);

        $accounts = Account::where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'current_balance']);

        return Inertia::render('Goals/Index', [
            'goals' => $overview['goals'],
            'summary' => $overview['summary'],
            'accounts' => $accounts,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Goals/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'target_amount' => ['required', 'integer', 'min:1000'],
            'current_amount' => ['nullable', 'integer', 'min:0'],
            'target_date' => ['nullable', 'date'],
            'icon' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->savingsGoalService->createGoal($request->user(), $validated);

        return redirect()->route('goals.index')->with('success', 'Target tabungan berhasil dibuat.');
    }

    public function show(Request $request, SavingsGoal $goal): Response
    {
        if ($goal->user_id !== $request->user()->id) {
            abort(403);
        }

        $goal->loadCount('contributions');
        $contributions = $goal->contributions()
            ->with('account:id,name')
            ->limit(50)
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'type' => $c->type,
                'amount' => (int) $c->amount,
                'date' => $c->date?->toDateString(),
                'notes' => $c->notes,
                'account' => $c->account ? ['id' => $c->account->id, 'name' => $c->account->name] : null,
            ])
            ->values()
            ->all();

        $accounts = Account::where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'current_balance']);

        return Inertia::render('Goals/Show', [
            'goal' => $this->savingsGoalService->formatGoal($goal),
            'contributions' => $contributions,
            'accounts' => $accounts,
        ]);
    }

    public function edit(Request $request, SavingsGoal $goal): Response
    {
        if ($goal->user_id !== $request->user()->id) {
            abort(403);
        }

        return Inertia::render('Goals/Edit', [
            'goal' => $this->savingsGoalService->formatGoal($goal),
        ]);
    }

    public function update(Request $request, SavingsGoal $goal): RedirectResponse
    {
        if ($goal->user_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'target_amount' => ['required', 'integer', 'min:1000'],
            'target_date' => ['nullable', 'date'],
            'icon' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', Rule::in(['active', 'completed', 'paused'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->savingsGoalService->updateGoal($goal, $validated);

        return redirect()->route('goals.show', $goal)->with('success', 'Target tabungan berhasil diperbarui.');
    }

    public function destroy(Request $request, SavingsGoal $goal): RedirectResponse
    {
        if ($goal->user_id !== $request->user()->id) {
            abort(403);
        }

        $goal->delete();
        $this->dashboardService->clearDashboardCache((string) $request->user()->id);

        return redirect()->route('goals.index')->with('success', 'Target tabungan berhasil dihapus.');
    }

    public function contribute(Request $request, SavingsGoal $goal): RedirectResponse
    {
        if ($goal->user_id !== $request->user()->id) {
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

        $this->savingsGoalService->contribute($goal, $validated);

        return back()->with('success', 'Setoran dana ke target berhasil dicatat.');
    }

    public function withdraw(Request $request, SavingsGoal $goal): RedirectResponse
    {
        if ($goal->user_id !== $request->user()->id) {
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
            $this->savingsGoalService->withdraw($goal, $validated);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('success', 'Penarikan dana dari target berhasil dicatat.');
    }
}

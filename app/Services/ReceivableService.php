<?php

namespace App\Services;

use App\Models\Receivable;
use App\Models\ReceivablePayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ReceivableService
{
    /**
     * @return array<string, mixed>
     */
    public function getOverview(string|int $userId): array
    {
        $items = Receivable::where('user_id', $userId)
            ->withCount('payments')
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 WHEN status = 'partial' THEN 1 ELSE 2 END")
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->latest('created_at')
            ->get();

        $formatted = $items->map(fn (Receivable $item) => $this->formatReceivable($item))->values()->all();

        $totalReceivable = (int) $items->sum('total_amount');
        $totalPaid = (int) $items->sum('paid_amount');
        $totalOutstanding = (int) $items->sum(fn (Receivable $r) => max(0, $r->total_amount - $r->paid_amount));
        $overdueCount = $items->filter(fn (Receivable $r) => $r->status !== 'paid' && $r->due_date && $r->due_date->isPast())->count();

        return [
            'receivables' => $formatted,
            'summary' => [
                'total_amount' => $totalReceivable,
                'total_paid' => $totalPaid,
                'total_outstanding' => $totalOutstanding,
                'open_count' => $items->whereIn('status', ['open', 'partial'])->count(),
                'paid_count' => $items->where('status', 'paid')->count(),
                'overdue_count' => $overdueCount,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatReceivable(Receivable $item): array
    {
        $total = max(1, (int) $item->total_amount);
        $paid = max(0, (int) $item->paid_amount);
        $remaining = max(0, $total - $paid);
        $progress = min(100.0, round(($paid / $total) * 100, 1));
        $isOverdue = $item->status !== 'paid' && $item->due_date !== null && $item->due_date->copy()->endOfDay()->isPast();

        return [
            'id' => $item->id,
            'debtor_name' => $item->debtor_name,
            'debtor_phone' => $item->debtor_phone,
            'title' => $item->title,
            'type' => $item->type,
            'total_amount' => (int) $item->total_amount,
            'paid_amount' => $paid,
            'remaining_amount' => $remaining,
            'progress_percentage' => $progress,
            'due_date' => $item->due_date?->toDateString(),
            'is_overdue' => $isOverdue,
            'status' => $item->status,
            'notes' => $item->notes,
            'paid_at' => $item->paid_at?->toISOString(),
            'payments_count' => (int) ($item->payments_count ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Receivable
    {
        return DB::transaction(function () use ($user, $data) {
            $total = (int) $data['total_amount'];
            $paid = min($total, max(0, (int) ($data['paid_amount'] ?? 0)));
            $status = $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'open');

            $receivable = Receivable::create([
                'user_id' => $user->id,
                'debtor_name' => $data['debtor_name'],
                'debtor_phone' => $data['debtor_phone'] ?? null,
                'title' => $data['title'],
                'type' => $data['type'] ?? 'split_bill',
                'total_amount' => $total,
                'paid_amount' => $paid,
                'due_date' => $data['due_date'] ?? null,
                'status' => $status,
                'notes' => $data['notes'] ?? null,
                'paid_at' => $status === 'paid' ? now() : null,
            ]);

            if ($paid > 0) {
                ReceivablePayment::create([
                    'receivable_id' => $receivable->id,
                    'user_id' => $user->id,
                    'amount' => $paid,
                    'date' => now()->toDateString(),
                    'notes' => 'Pembayaran awal',
                ]);
            }

            return $receivable;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Receivable $receivable, array $data): Receivable
    {
        $total = (int) $data['total_amount'];
        $paid = (int) $receivable->paid_amount;
        $status = $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'open');

        $receivable->update([
            'debtor_name' => $data['debtor_name'],
            'debtor_phone' => $data['debtor_phone'] ?? null,
            'title' => $data['title'],
            'type' => $data['type'] ?? $receivable->type,
            'total_amount' => $total,
            'due_date' => $data['due_date'] ?? null,
            'status' => $status,
            'notes' => $data['notes'] ?? null,
            'paid_at' => $status === 'paid' ? ($receivable->paid_at ?? now()) : null,
        ]);

        return $receivable->fresh();
    }

    /**
     * Record a partial or full payment received from a debtor.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordPayment(Receivable $receivable, array $data): ReceivablePayment
    {
        $amount = (int) ($data['amount'] ?? 0);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal pembayaran harus lebih dari 0.');
        }

        $remaining = max(0, (int) $receivable->total_amount - (int) $receivable->paid_amount);
        if ($amount > $remaining) {
            throw new InvalidArgumentException('Nominal pembayaran melebihi sisa piutang.');
        }

        return DB::transaction(function () use ($receivable, $data, $amount) {
            $payment = ReceivablePayment::create([
                'receivable_id' => $receivable->id,
                'user_id' => $receivable->user_id,
                'account_id' => $data['account_id'] ?? null,
                'amount' => $amount,
                'date' => $data['date'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
            ]);

            $newPaid = (int) $receivable->paid_amount + $amount;
            $status = $newPaid >= (int) $receivable->total_amount ? 'paid' : 'partial';

            $receivable->update([
                'paid_amount' => $newPaid,
                'status' => $status,
                'paid_at' => $status === 'paid' ? now() : null,
            ]);

            return $payment;
        });
    }
}

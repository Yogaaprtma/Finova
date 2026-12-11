<?php

namespace App\Http\Controllers;

use App\Models\AiParsingLog;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $aiLogs = AiParsingLog::where('user_id', $user->id)
            ->with('transaction:id,description,amount,type,date')
            ->latest('created_at')
            ->limit(50)
            ->get()
            ->map(fn (AiParsingLog $log) => [
                'id' => $log->id,
                'source' => $log->source,
                'raw_message' => $log->raw_message,
                'parsed_data' => $log->parsed_data,
                'confidence' => (float) $log->confidence,
                'ai_provider' => $log->ai_provider,
                'ai_model' => $log->ai_model,
                'status' => $log->status,
                'response_time_ms' => $log->response_time_ms,
                'error_message' => $log->error_message,
                'created_at' => $log->created_at?->toISOString(),
                'transaction' => $log->transaction ? [
                    'id' => $log->transaction->id,
                    'description' => $log->transaction->description,
                    'amount' => (int) $log->transaction->amount,
                    'type' => $log->transaction->type instanceof \BackedEnum ? $log->transaction->type->value : (string) $log->transaction->type,
                    'date' => $log->transaction->date?->toDateString(),
                ] : null,
            ])
            ->values()
            ->all();

        $allAiQuery = AiParsingLog::where('user_id', $user->id);
        $totalAi = (clone $allAiQuery)->count();
        $confirmedAi = (clone $allAiQuery)->where('status', 'confirmed')->count();
        $rejectedAi = (clone $allAiQuery)->where('status', 'rejected')->count();
        $whatsappAi = (clone $allAiQuery)->where('source', 'whatsapp')->count();
        $receiptAi = (clone $allAiQuery)->where('source', 'receipt')->count();
        $avgConfidence = $totalAi > 0 ? round(((float) (clone $allAiQuery)->avg('confidence')) * 100, 1) : 0.0;

        $auditLogs = AuditLog::where('user_id', $user->id)
            ->latest('created_at')
            ->limit(40)
            ->get()
            ->map(fn (AuditLog $entry) => [
                'id' => $entry->id,
                'action' => $entry->action,
                'entity_type' => $entry->entity_type,
                'entity_id' => $entry->entity_id,
                'ip_address' => $entry->ip_address,
                'created_at' => $entry->created_at?->toISOString(),
            ])
            ->values()
            ->all();

        return Inertia::render('Activity/Index', [
            'aiLogs' => $aiLogs,
            'auditLogs' => $auditLogs,
            'aiStats' => [
                'total' => $totalAi,
                'confirmed' => $confirmedAi,
                'rejected' => $rejectedAi,
                'pending' => max(0, $totalAi - $confirmedAi - $rejectedAi),
                'whatsapp_count' => $whatsappAi,
                'receipt_count' => $receiptAi,
                'avg_confidence' => $avgConfidence,
            ],
            'whatsapp' => [
                'connected' => ! empty($user->whatsapp_number),
                'number' => $user->whatsapp_number,
            ],
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\FinancialHealthService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ToolsController extends Controller
{
    public function __construct(
        protected FinancialHealthService $healthService,
    ) {}

    public function index(Request $request): Response
    {
        $analysis = $this->healthService->analyze($request->user()->id);

        return Inertia::render('Tools/Index', [
            'analysis' => $analysis,
            'initialTab' => $request->query('tab', 'health'),
        ]);
    }
}

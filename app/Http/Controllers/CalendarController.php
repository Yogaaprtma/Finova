<?php

namespace App\Http\Controllers;

use App\Services\CalendarService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function __construct(
        protected CalendarService $calendarService,
    ) {}

    public function index(Request $request): Response
    {
        $month = (string) $request->query('month', now()->format('Y-m'));
        $calendar = $this->calendarService->getMonthData($request->user()->id, $month);

        return Inertia::render('Calendar/Index', [
            'calendar' => $calendar,
        ]);
    }
}

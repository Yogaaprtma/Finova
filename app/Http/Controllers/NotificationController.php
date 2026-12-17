<?php

namespace App\Http\Controllers;

use App\Services\NotificationCenterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(
        protected NotificationCenterService $notificationService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $alerts = $this->notificationService->getAlerts($request->user()->id);

        $urgentCount = count(array_filter(
            $alerts,
            fn ($item) => in_array($item['severity'], ['danger', 'warning'], true)
        ));

        return response()->json([
            'items' => $alerts,
            'count' => count($alerts),
            'urgent_count' => $urgentCount,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Chatify\Http\Controllers\Api;

use Chatify\Services\ReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

final class ReminderController extends Controller
{
    public function process(
        ReminderService $reminderService,
    ): JsonResponse {
        $result = $reminderService->processDueReminders();

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }
}
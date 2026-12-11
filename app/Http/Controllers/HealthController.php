<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(): JsonResponse
    {
        try {
            $heartbeat = DB::table('system_heartbeats')->where('name', 'scheduler')->value('last_seen_at');
            $schedulerHealthy = $heartbeat && now()->diffInMinutes($heartbeat) < 5;

            return response()->json([
                'status' => $schedulerHealthy ? 'ok' : 'degraded',
                'checks' => ['database' => 'ok', 'scheduler' => $schedulerHealthy ? 'ok' : 'stale'],
                'checked_at' => now()->toIso8601String(),
            ], $schedulerHealthy ? 200 : 503);
        } catch (Throwable) {
            return response()->json([
                'status' => 'degraded',
                'checks' => ['database' => 'failed', 'scheduler' => 'unknown'],
                'checked_at' => now()->toIso8601String(),
            ], 503);
        }
    }
}

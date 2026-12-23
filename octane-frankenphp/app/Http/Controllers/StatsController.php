<?php

namespace App\Http\Controllers;

use App\Support\CurrentTeam;
use Illuminate\Http\JsonResponse;

class StatsController
{
    private static int $served = 0;

    private static ?float $bootedAt = null;

    public function __invoke(CurrentTeam $team): JsonResponse
    {
        self::$bootedAt ??= microtime(true);
        self::$served++;

        return response()->json([
            'pid' => getmypid(),
            'served_by_this_worker' => self::$served,
            'worker_age_seconds' => round(microtime(true) - self::$bootedAt, 1),
            'memory_mb' => round(memory_get_usage(true) / 1048576, 1),
            'team' => $team->slug,
            'sapi' => PHP_SAPI,
        ]);
    }
}

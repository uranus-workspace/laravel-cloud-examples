<?php

use App\Models\Order;
use App\Models\TrafficSample;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'release' => env('LARAVEL_CLOUD_COMMIT') ?: 'local',
        'latest_orders' => Order::latest('id')->limit(5)->get(),
        'traffic' => TrafficSample::selectRaw('release, sum(ok) as ok, sum(errors) as errors, min(period_start) as first_seen, max(period_end) as last_seen')
            ->groupBy('release')->orderBy('first_seen')->get(),
    ]);
});

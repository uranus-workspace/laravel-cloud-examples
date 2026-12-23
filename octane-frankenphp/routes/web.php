<?php

use App\Http\Controllers\ProductController;
use App\Http\Controllers\StatsController;
use App\Http\Middleware\ResolveTeam;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['ok' => true]));

Route::middleware(ResolveTeam::class)->group(function () {
    Route::get('/stats', StatsController::class);
    Route::get('/products', ProductController::class);
});

<?php

use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'index']);
Route::post('/sites', [SiteController::class, 'store']);
Route::post('/sites/{site}/check', [SiteController::class, 'check']);

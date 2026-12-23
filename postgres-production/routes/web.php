<?php

use App\Http\Controllers\CustomerOrderController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['ok' => true]));
Route::get('/customers/{customer}/orders', CustomerOrderController::class)->whereNumber('customer');

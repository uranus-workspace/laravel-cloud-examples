<?php

use App\Models\Order;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'orders' => Order::count(),
        'latest' => Order::latest('id')->first(['customer', 'total_cents']),
    ]);
});

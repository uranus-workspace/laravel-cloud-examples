<?php

use App\Models\Order;
use App\Support\Price;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $latest = Order::latest('id')->first();

    return response()->json([
        'orders' => Order::count(),
        'latest' => $latest ? [
            'customer' => $latest->customer,
            'total' => Price::format($latest->total_cents, $latest->currency),
        ] : null,
    ]);
});

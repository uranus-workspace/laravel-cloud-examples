<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CustomerOrderController
{
    public function __invoke(int $customer): JsonResponse
    {
        return response()->json(
            DB::table('orders')
                ->where('customer_id', $customer)
                ->orderByDesc('placed_at')
                ->limit(10)
                ->get(['id', 'status', 'total_cents', 'placed_at'])
        );
    }
}

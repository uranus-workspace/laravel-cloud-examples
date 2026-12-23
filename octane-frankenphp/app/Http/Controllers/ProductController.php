<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductController
{
    public function __invoke(): JsonResponse
    {
        return response()->json(
            Product::query()->orderBy('name')->limit(20)->get(['id', 'name', 'price_cents'])
        );
    }
}

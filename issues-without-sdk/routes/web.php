<?php

use App\Exceptions\PaymentDeclined;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'routes' => [
            'GET /invoices/{id}/pay' => 'throws PaymentDeclined with context',
            'GET /reports/average' => 'divides by zero when there are no sales',
            'GET /webhooks/notify' => 'reports a failed call but still answers 200',
            'GET /missing' => '404, which Laravel does not report',
            'POST /signup' => 'validation error, which Laravel does not report',
        ],
    ]);
});

// 1. A domain exception with its own context.
Route::get('/invoices/{id}/pay', function (int $id) {
    Context::add('plan', 'growth');

    throw new PaymentDeclined($id, 'insufficient_funds');
});

// 2. A plain bug: an average over an empty list.
Route::get('/reports/average', function (Request $request) {
    $sales = collect($request->query('sales') ? explode(',', $request->query('sales')) : []);

    return ['average' => $sales->sum() / $sales->count()];
});

// 3. A handled failure: report it, keep serving.
Route::get('/webhooks/notify', function () {
    try {
        Http::timeout(2)->throw()->post('https://httpbin.org/status/500');
    } catch (Throwable $e) {
        report($e);
    }

    return ['queued' => true];
});

// 4. Not reported: validation errors and 404s.
Route::post('/signup', function (Request $request) {
    $request->validate(['email' => 'required|email']);

    return ['ok' => true];
})->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CustomerOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_a_customers_latest_orders_first(): void
    {
        DB::table('orders')->insert([
            ['customer_id' => 7, 'status' => 'paid', 'total_cents' => 1000, 'placed_at' => '2026-12-01 10:00:00'],
            ['customer_id' => 7, 'status' => 'shipped', 'total_cents' => 2000, 'placed_at' => '2026-12-20 10:00:00'],
            ['customer_id' => 8, 'status' => 'paid', 'total_cents' => 3000, 'placed_at' => '2026-12-22 10:00:00'],
        ]);

        $this->get('/customers/7/orders')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.status', 'shipped');
    }
}

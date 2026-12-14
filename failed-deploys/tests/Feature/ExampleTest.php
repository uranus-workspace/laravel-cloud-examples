<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_counts_orders(): void
    {
        Order::create(['customer' => 'Ana', 'total_cents' => 4900, 'currency' => 'USD']);

        $this->get('/')
            ->assertOk()
            ->assertJson(['orders' => 1, 'latest' => ['customer' => 'Ana', 'total' => 'USD 49.00']]);
    }
}

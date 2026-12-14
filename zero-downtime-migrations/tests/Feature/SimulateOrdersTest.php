<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\TrafficSample;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimulateOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_places_orders_and_records_samples(): void
    {
        $this->artisan('orders:simulate', ['--interval' => 10, '--flush' => 1, '--seconds' => 2])->assertSuccessful();

        $this->assertGreaterThan(10, Order::count());
        $this->assertSame(Order::count(), (int) TrafficSample::sum('ok'));
        $this->assertSame(0, (int) TrafficSample::sum('errors'));
        $this->assertGreaterThanOrEqual(2, TrafficSample::count());
    }

    public function test_the_home_page_shows_traffic_by_release(): void
    {
        TrafficSample::create(['release' => 'abc1234', 'ok' => 10, 'errors' => 2, 'period_start' => now(), 'period_end' => now()]);

        $this->get('/')->assertOk()->assertJsonPath('traffic.0.release', 'abc1234');
    }
}

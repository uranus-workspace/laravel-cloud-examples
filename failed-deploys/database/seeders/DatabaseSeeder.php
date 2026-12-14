<?php

namespace Database\Seeders;

use App\Models\Order;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * A few orders, so later migrations run against a table that has rows.
     */
    public function run(): void
    {
        foreach ([['Ana', 4900], ['Bruno', 12900], ['Carla', 2500]] as [$customer, $total]) {
            Order::create(['customer' => $customer, 'total_cents' => $total, 'currency' => 'USD']);
        }
    }
}

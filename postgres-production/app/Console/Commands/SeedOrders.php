<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('orders:seed {count=200000}')]
#[Description('Insert sample orders with one statement')]
class SeedOrders extends Command
{
    public function handle(): void
    {
        $count = (int) $this->argument('count');
        $started = microtime(true);

        // generate_series builds the rows inside Postgres, so 200,000 orders
        // are one round trip instead of 200,000.
        DB::statement(<<<'SQL'
            INSERT INTO orders (customer_id, status, total_cents, placed_at)
            SELECT 1 + (random() * 4999)::int,
                   (ARRAY['paid', 'shipped', 'refunded'])[1 + (random() * 2)::int],
                   500 + (random() * 50000)::int,
                   now() - random() * interval '365 days'
            FROM generate_series(1, ?)
            SQL, [$count]);

        $this->info(sprintf('Inserted %d orders in %.1f s', $count, microtime(true) - $started));
    }
}

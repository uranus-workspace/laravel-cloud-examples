<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // CREATE INDEX CONCURRENTLY can't run inside a transaction.
    public $withinTransaction = false;

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            DB::statement('CREATE INDEX orders_customer_placed_idx ON orders (customer_id, placed_at)');

            return;
        }

        // Fail fast instead of queueing behind a long transaction, which would
        // block every query on the table while the migration waits.
        DB::statement("SET lock_timeout = '5s'");
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS orders_customer_placed_idx ON orders (customer_id, placed_at DESC)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS orders_customer_placed_idx');
    }
};

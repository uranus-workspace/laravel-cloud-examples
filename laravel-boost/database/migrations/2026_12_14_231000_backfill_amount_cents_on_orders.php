<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Step 2 of 3 (migrate): copy old values into the new column, 1,000 rows at a
 * time, so no single statement holds locks on the whole table. The release
 * still running writes both columns, so nothing new is left behind.
 */
return new class extends Migration
{
    public function up(): void
    {
        do {
            $updated = DB::update(
                'update orders set amount_cents = total_cents where id in (select id from orders where amount_cents is null limit 1000)'
            );
        } while ($updated > 0);
    }

    public function down(): void
    {
        //
    }
};

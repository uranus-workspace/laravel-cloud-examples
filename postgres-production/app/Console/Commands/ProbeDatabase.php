<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('db:probe {--times=5}')]
#[Description('Time a fresh connection and a trivial query, several times')]
class ProbeDatabase extends Command
{
    public function handle(): void
    {
        foreach (range(1, (int) $this->option('times')) as $i) {
            DB::purge();
            $started = microtime(true);
            DB::connection()->getPdo();
            $connected = microtime(true);
            DB::select('select 1');
            $done = microtime(true);

            $this->line(sprintf(
                '%s try %d: connect %.0f ms, query %.1f ms',
                now()->format('H:i:s.v'), $i, ($connected - $started) * 1000, ($done - $connected) * 1000,
            ));
        }
    }
}

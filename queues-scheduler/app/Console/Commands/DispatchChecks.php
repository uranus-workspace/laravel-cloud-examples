<?php

namespace App\Console\Commands;

use App\Jobs\CheckSite;
use App\Models\Site;
use Illuminate\Console\Command;

class DispatchChecks extends Command
{
    protected $signature = 'checks:dispatch {--rounds=1 : Queue this many checks per site}';

    protected $description = 'Queue a check for every site';

    public function handle(): int
    {
        $count = 0;

        foreach (range(1, max(1, (int) $this->option('rounds'))) as $round) {
            Site::query()->each(function (Site $site) use (&$count) {
                dispatch(CheckSite::for($site));
                $count++;
            });
        }

        $this->info("Queued {$count} checks.");

        return self::SUCCESS;
    }
}

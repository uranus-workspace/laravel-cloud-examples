<?php

use App\Models\Photo;
use Illuminate\Support\Facades\Schedule;

// On the old host this ran from a cPanel cron entry:
//   * * * * * cd ~/photo-board && php artisan schedule:run >> /dev/null 2>&1
// On Laravel Cloud, turn on the Scheduler toggle on the App cluster instead.
Schedule::call(function () {
    Photo::where('created_at', '<', now()->subDays(90))->each->delete();
})->daily()->name('prune-old-photos');

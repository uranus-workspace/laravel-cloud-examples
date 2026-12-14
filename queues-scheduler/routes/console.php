<?php

use Illuminate\Support\Facades\Schedule;

// Every hour, queue a check per site. The command only dispatches jobs,
// so it finishes in milliseconds and the queue does the slow part.
Schedule::command('checks:dispatch')->hourly();

// Once a day, delete checks older than a week (Check::prunable()).
Schedule::command('model:prune')->daily();

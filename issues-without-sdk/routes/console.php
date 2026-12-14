<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Fails on purpose so the error shows up in Issues with the command's input.
Artisan::command('invoices:sync {--token=}', function () {
    $this->info('Syncing invoices...');

    throw new RuntimeException('Invoice provider returned an empty page');
})->purpose('Pull invoices from the billing provider');

Schedule::command('invoices:sync')->hourly();

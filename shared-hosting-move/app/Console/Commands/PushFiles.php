<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('files:push {from : Disk to read from} {to : Disk to write to} {--dry-run : List what would be copied}')]
#[Description('Copy every file from one disk to another, skipping files that already exist')]
class PushFiles extends Command
{
    public function handle(): int
    {
        $from = Storage::disk($this->argument('from'));
        $to = Storage::disk($this->argument('to'));

        $copied = $skipped = 0;

        foreach ($from->allFiles() as $path) {
            if ($to->exists($path)) {
                $skipped++;

                continue;
            }

            if (! $this->option('dry-run')) {
                $to->writeStream($path, $from->readStream($path));
            }

            $this->line($path);
            $copied++;
        }

        $this->info("{$copied} copied, {$skipped} already there.");

        return self::SUCCESS;
    }
}

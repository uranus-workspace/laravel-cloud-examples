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

        // One listing of the destination instead of a request per file, so a
        // second run after an interrupted one only sends what is missing.
        $existing = array_flip($to->allFiles());

        $copied = $skipped = 0;

        foreach ($from->allFiles() as $path) {
            // Dotfiles such as .gitignore are part of the repository, not uploads.
            if (str_starts_with(basename($path), '.')) {
                continue;
            }

            if (isset($existing[$path])) {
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

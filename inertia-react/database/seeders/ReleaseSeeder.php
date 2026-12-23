<?php

namespace Database\Seeders;

use App\Models\Release;
use Illuminate\Database\Seeder;

class ReleaseSeeder extends Seeder
{
    public function run(): void
    {
        $releases = [
            ['1.2.0', 'Exports in the background', 'Large exports now run on a queue and arrive by email.', '2026-12-18'],
            ['1.1.0', 'Passkeys', 'Sign in with a passkey instead of a password.', '2026-12-04'],
            ['1.0.0', 'First release', 'Accounts, a dashboard and this changelog.', '2026-11-20'],
        ];

        foreach ($releases as [$version, $title, $notes, $date]) {
            Release::updateOrCreate(
                ['version' => $version],
                ['title' => $title, 'notes' => $notes, 'released_on' => $date],
            );
        }
    }
}

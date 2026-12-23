<?php

namespace Tests\Feature;

use App\Models\Release;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ChangelogTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_changelog_lists_releases_newest_first_without_signing_in(): void
    {
        Release::create(['version' => '1.0.0', 'title' => 'First', 'notes' => 'Hello.', 'released_on' => '2026-11-20']);
        Release::create(['version' => '1.1.0', 'title' => 'Second', 'notes' => 'More.', 'released_on' => '2026-12-04']);

        $this->get('/changelog')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('changelog')
                ->has('releases', 2)
                ->where('releases.0.version', '1.1.0')
                ->where('releases.0.released_on', '2026-12-04'));
    }
}

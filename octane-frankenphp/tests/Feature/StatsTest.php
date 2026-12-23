<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_header_is_not_kept_for_the_next_request(): void
    {
        $this->get('/stats', ['X-Team' => 'acme'])->assertJsonPath('team', 'acme');

        // A new request in the same process, like the next one an Octane
        // worker serves. Laravel flushes scoped instances between requests.
        $this->app->forgetScopedInstances();

        $this->get('/stats')->assertJsonPath('team', null);
    }

    public function test_products_are_listed_by_name(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/products')
            ->assertOk()
            ->assertJsonCount(20)
            ->assertJsonPath('0.name', 'Product 01');
    }
}

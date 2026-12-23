<?php

namespace Tests\Feature;

use Database\Seeders\EventSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_show_their_start_in_the_event_city(): void
    {
        $this->seed(EventSeeder::class);

        $this->get('/events')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Events')
                ->where('formatInRuntime', false)
                ->has('events', 3)
                ->where('events.0.startsAt', '2027-01-14T22:00:00Z')
                ->where('events.0.startsAtLocal', 'Thu, Jan 14, 7:00 PM Curitiba time'));
    }
}

<?php

namespace Tests\Feature;

use App\Jobs\CheckSite;
use App\Models\Check;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CheckSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_a_site_queues_a_check(): void
    {
        Queue::fake();

        $this->post('/sites', ['url' => 'https://example.com'])->assertRedirect('/');

        Queue::assertPushed(CheckSite::class, 1);
        $this->get('/')->assertOk()->assertSee('https://example.com');
    }

    public function test_the_job_records_status_and_timing(): void
    {
        Http::fake(['*' => Http::response('ok', 503)]);
        $site = Site::create(['url' => 'https://example.com']);

        dispatch_sync(CheckSite::for($site));

        $check = Check::sole();
        $this->assertSame(503, $check->status);
        $this->assertNotNull($check->finished_at);
        $this->assertNotNull($check->waitMs());
    }

    public function test_a_redelivered_job_does_not_add_a_second_check(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        $job = CheckSite::for(Site::create(['url' => 'https://example.com']));

        dispatch_sync($job);
        dispatch_sync($job);

        $this->assertSame(1, Check::count());
        Http::assertSentCount(1);
    }

    public function test_a_connection_error_on_the_last_attempt_is_recorded(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));
        $job = CheckSite::for(Site::create(['url' => 'https://example.com']));
        $job->tries = 1;

        dispatch_sync($job);

        $this->assertStringContainsString('timed out', Check::sole()->error);
    }

    public function test_the_scheduler_queues_checks_hourly_and_prunes_daily(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('checks:dispatch')
            ->expectsOutputToContain('model:prune')
            ->assertSuccessful();
    }
}

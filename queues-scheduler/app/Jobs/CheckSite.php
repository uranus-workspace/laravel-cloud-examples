<?php

namespace App\Jobs;

use App\Models\Check;
use App\Models\Site;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class CheckSite implements ShouldQueue
{
    use Queueable;

    /** Retries happen on connection errors only; a 500 from the site is a result, not a failure. */
    public int $tries = 3;

    /** Well under the 90 seconds a Flex worker allows a job. */
    public int $timeout = 30;

    public function __construct(public int $siteId, public string $checkId, public string $dispatchedAt) {}

    public static function for(Site $site): self
    {
        return new self($site->id, (string) Str::ulid(), now()->toDateTimeString('millisecond'));
    }

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [5, 15];
    }

    public function handle(): void
    {
        $site = Site::find($this->siteId);
        if (! $site) {
            return;
        }

        // Managed queues deliver at least once. The check id is chosen at dispatch,
        // so a redelivered job updates the same row instead of adding a second one.
        $check = Check::firstOrNew(['id' => $this->checkId]);
        if ($check->finished_at) {
            return;
        }

        $check->fill([
            'site_id' => $site->id,
            'dispatched_at' => $check->dispatched_at ?? $this->dispatchedAt,
            'started_at' => $check->started_at ?? now(),
            'attempts' => $this->attempts(),
            // The host name tells the workers apart, which shows the queue scaling out.
            'worker' => gethostname(),
        ])->save();

        $start = hrtime(true);

        try {
            $response = Http::timeout(10)->withoutRedirecting()->get($site->url);
            $check->status = $response->status();
        } catch (ConnectionException $e) {
            if ($this->attempts() < $this->tries) {
                throw $e;
            }
            $check->error = Str::limit($e->getMessage(), 250);
        }

        $check->duration_ms = intdiv(hrtime(true) - $start, 1_000_000);
        $check->finished_at = now();
        $check->save();
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\TrafficSample;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Stands in for real traffic: writes and reads an order a few times a second with
 * this release's code, and records how many of those succeeded every few seconds.
 * On Laravel Cloud it runs as a background process, so during a deploy the old
 * release's copy keeps running next to the new one, like old web pods do.
 */
class SimulateOrders extends Command
{
    protected $signature = 'orders:simulate {--interval=250 : Milliseconds between orders} {--flush=5 : Seconds between samples} {--seconds=0 : Stop after this many seconds, 0 to run until stopped}';

    protected $description = 'Write and read orders in a loop and record the error rate';

    private bool $running = true;

    public function handle(): int
    {
        $this->trap([SIGTERM, SIGINT], fn () => $this->running = false);

        $release = (string) (env('LARAVEL_CLOUD_COMMIT') ?: 'local');
        $deadline = (int) $this->option('seconds') > 0 ? now()->addSeconds((int) $this->option('seconds')) : null;
        [$ok, $errors, $lastError, $start] = [0, 0, null, now()];

        while ($this->running && (! $deadline || now()->lt($deadline))) {
            try {
                $this->placeOrder();
                $ok++;
            } catch (Throwable $e) {
                $errors++;
                $lastError = mb_substr($e->getMessage(), 0, 500);
                report($e);
            }

            if ($start->diffInSeconds(now()) >= (int) $this->option('flush')) {
                $this->flush($release, $ok, $errors, $lastError, $start);
                [$ok, $errors, $lastError, $start] = [0, 0, null, now()];
            }

            usleep((int) $this->option('interval') * 1000);
        }

        $this->flush($release, $ok, $errors, $lastError, $start);

        return self::SUCCESS;
    }

    /** What every request in this app does: write an order, then read it back by the customer's name. */
    private function placeOrder(): void
    {
        $cents = random_int(500, 50000);
        // Expand: write both columns, keep reading the old one.
        $order = Order::create(['customer' => 'Customer '.random_int(1, 1_000_000), 'total_cents' => $cents, 'amount_cents' => $cents]);
        Order::where('customer', $order->customer)->valueOrFail('total_cents');
    }

    private function flush(string $release, int $ok, int $errors, ?string $lastError, Carbon $start): void
    {
        if ($ok + $errors === 0) {
            return;
        }

        TrafficSample::create([
            'release' => $release,
            'ok' => $ok,
            'errors' => $errors,
            'last_error' => $lastError,
            'period_start' => $start,
            'period_end' => now(),
        ]);
    }
}

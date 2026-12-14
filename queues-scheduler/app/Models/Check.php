<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Check extends Model
{
    use HasUlids, MassPrunable;

    /** Keep milliseconds: the queue wait is often under a second. */
    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $fillable = ['id', 'site_id', 'status', 'duration_ms', 'error', 'attempts', 'worker', 'dispatched_at', 'started_at', 'finished_at'];

    protected function casts(): array
    {
        return [
            'dispatched_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** Checks older than a week are deleted by `model:prune`, which the scheduler runs daily. */
    public function prunable(): Builder
    {
        return static::where('dispatched_at', '<', now()->subWeek());
    }

    /** Milliseconds the job waited in the queue before a worker started it. */
    public function waitMs(): ?int
    {
        return $this->started_at ? (int) $this->dispatched_at->diffInMilliseconds($this->started_at) : null;
    }
}

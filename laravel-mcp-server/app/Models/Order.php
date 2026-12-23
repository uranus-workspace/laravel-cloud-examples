<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = ['number', 'customer_id', 'status', 'total_cents', 'currency', 'placed_at'];

    protected function casts(): array
    {
        return ['placed_at' => 'immutable_datetime', 'total_cents' => 'integer'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(OrderNote::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function refundableCents(): int
    {
        return $this->total_cents - (int) $this->refunds()->sum('amount_cents');
    }

    /** @return array<string, mixed> */
    public function summary(): array
    {
        return [
            'number' => $this->number,
            'customer' => $this->customer->name,
            'status' => $this->status,
            'total_cents' => $this->total_cents,
            'currency' => $this->currency,
            'placed_at' => $this->placed_at->toIso8601ZuluString(),
        ];
    }
}

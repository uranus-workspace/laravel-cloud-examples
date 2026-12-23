<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = ['title', 'city', 'timezone', 'starts_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime'];
    }
}

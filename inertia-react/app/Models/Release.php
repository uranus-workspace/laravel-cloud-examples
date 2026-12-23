<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Release extends Model
{
    protected $fillable = ['version', 'title', 'notes', 'released_on'];

    protected function casts(): array
    {
        return ['released_on' => 'date:Y-m-d'];
    }
}

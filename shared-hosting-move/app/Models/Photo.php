<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Photo extends Model
{
    protected $fillable = ['caption', 'path'];

    /**
     * The URL of the file on whichever disk is the default.
     * On shared hosting that is the "public" disk; on Laravel Cloud it is the bucket.
     */
    public function url(): string
    {
        return Storage::url($this->path);
    }
}

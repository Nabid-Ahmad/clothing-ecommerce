<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaFile extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'path',
        'mime_type',
        'size',
        'contents',
    ];
}


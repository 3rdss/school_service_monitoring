<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PsgcDatasetVersion extends Model
{
    protected $guarded = [];

    protected $casts = [
        'as_of_date' => 'date',
        'imported_at' => 'datetime',
    ];
}

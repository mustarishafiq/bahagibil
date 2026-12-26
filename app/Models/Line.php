<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Line extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['is_charge' => 'boolean'];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Person extends Model
{
    protected $table = 'people';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['is_payer' => 'boolean'];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    public $timestamps = false;

    protected $fillable = ['school_id', 'date', 'name'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Score extends Model
{
    protected $fillable = ['enrollment_id', 'subject_id', 'period_type', 'period', 'score', 'entered_by'];

    protected function casts(): array
    {
        return ['score' => 'float'];
    }
}

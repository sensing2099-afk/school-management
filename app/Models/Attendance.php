<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    public const LABELS = ['P' => 'អវត្តមានមានច្បាប់', 'A' => 'អវត្តមានឥតច្បាប់', 'L' => 'មកយឺត', 'P.P' => 'ច្បាប់ ២ពេល', 'A.A' => 'ឥតច្បាប់ ២ពេល', 'P.A' => 'ព្រឹកច្បាប់ រសៀលឥតច្បាប់', 'A.P' => 'ព្រឹកឥតច្បាប់ រសៀលច្បាប់'];

    protected $fillable = ['enrollment_id', 'date', 'code', 'note', 'recorded_by'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }
}

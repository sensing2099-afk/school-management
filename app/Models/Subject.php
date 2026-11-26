<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    public const USAGES = ['monthly' => 'ពិន្ទុប្រចាំខែ', 'semester' => 'ពិន្ទុឆមាស'];

    protected $fillable = ['school_id', 'usage', 'group_name', 'name', 'max_score', 'coefficient', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['max_score' => 'float', 'coefficient' => 'float', 'is_active' => 'boolean'];
    }
}

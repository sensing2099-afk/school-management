<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    protected $fillable = ['school_id', 'name', 'start_date', 'end_date', 'is_current', 'is_archived', 'semester1_months', 'semester2_months'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date', 'end_date' => 'date',
            'is_current' => 'boolean', 'is_archived' => 'boolean',
            'semester1_months' => 'array', 'semester2_months' => 'array',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class)->orderBy('grade_level')->orderBy('section');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** Calendar year of a given academic month code (Nov/Dec belong to the start year). */
    public function yearOfMonth(int $month): int
    {
        $startMonth = (int) $this->start_date->format('n');

        return $month >= $startMonth ? (int) $this->start_date->format('Y') : (int) $this->start_date->format('Y') + 1;
    }

    public function semesterMonths(int $semester): array
    {
        $m = $semester === 1 ? $this->semester1_months : $this->semester2_months;

        return $m ?: ($semester === 1 ? ['11', '12', '1', '2'] : ['3', '4_5', '6', '7']);
    }
}

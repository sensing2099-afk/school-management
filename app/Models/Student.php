<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use SoftDeletes;

    public const STATUSES = ['active' => 'កំពុងសិក្សា', 'dropped' => 'បោះបង់', 'transferred' => 'ផ្ទេរចេញ', 'graduated' => 'បញ្ចប់', 'archived' => 'ទុកក្នុងបណ្ណសារ'];

    protected $fillable = [
        'school_id', 'student_code', 'last_name', 'first_name', 'latin_name', 'gender', 'date_of_birth',
        'birth_village', 'birth_commune', 'birth_district', 'birth_province',
        'current_village', 'current_commune', 'current_district', 'current_province', 'phone',
        'father_name', 'father_job', 'father_phone', 'mother_name', 'mother_job', 'mother_phone',
        'guardian_name', 'guardian_job', 'guardian_phone', 'guardian_address', 'previous_school',
        'ethnic_minority', 'disability', 'is_orphan', 'has_poor_card', 'height_cm', 'weight_kg',
        'photo', 'enrollment_date', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'enrollment_date' => 'date', 'is_orphan' => 'boolean', 'has_poor_card' => 'boolean'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function enrollmentFor(int $yearId): ?Enrollment
    {
        return $this->enrollments()->where('academic_year_id', $yearId)->first();
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->last_name.' '.$this->first_name);
    }

    /** អាយុ — Excel: INT((NOW()-G5)/365) ; here: exact completed years. */
    public function getAgeAttribute(): ?int
    {
        return $this->date_of_birth?->age;
    }

    public function getBmiAttribute(): ?float
    {
        if (! $this->height_cm || ! $this->weight_kg) {
            return null;
        }
        $m = $this->height_cm / 100;

        return round($this->weight_kg / ($m * $m), 1);
    }

    /** Next free code, numeric like the workbook (7029, 7093 ...). */
    public static function nextCode(int $schoolId): string
    {
        $max = static::withTrashed()->where('school_id', $schoolId)->pluck('student_code')
            ->filter(fn ($c) => ctype_digit((string) $c))->map(fn ($c) => (int) $c)->max();

        return (string) (($max ?: 1000) + 1);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classroom extends Model
{
    public const KHMER_DIGITS = ['០', '១', '២', '៣', '៤', '៥', '៦', '៧', '៨', '៩'];

    protected $fillable = ['school_id', 'academic_year_id', 'grade_level', 'section', 'room_name', 'homeroom_teacher_id', 'sessions_per_day'];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'homeroom_teacher_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** Studying students sorted A-Z (Khmer), like sheet តម្រៀបឈ្មោះសិស្ស (A-Z). */
    public function activeEnrollments()
    {
        return $this->enrollments()->where('enrollments.status', 'studying')
            ->join('students', 'students.id', '=', 'enrollments.student_id')
            ->whereNull('students.deleted_at')
            ->orderBy('students.last_name')->orderBy('students.first_name')
            ->select('enrollments.*')->with('student');
    }

    public function getNameAttribute(): string
    {
        return 'ថ្នាក់ទី'.self::khmerNumber($this->grade_level).'«'.$this->section.'»';
    }

    public static function khmerNumber($n): string
    {
        return strtr((string) $n, array_combine(range(0, 9), self::KHMER_DIGITS));
    }
}

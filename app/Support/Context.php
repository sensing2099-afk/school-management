<?php

namespace App\Support;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\School;
use Illuminate\Support\Collection;

/**
 * សាលា និងឆ្នាំសិក្សាដែលកំពុងប្រើ (current school + academic year).
 * Super Admin chooses a school from the top bar; everyone else is locked to his school.
 */
class Context
{
    public static function school(): ?School
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }
        $id = $user->isSuperAdmin() ? session('school_id') : $user->school_id;
        if ($user->isSuperAdmin() && ! $id) {
            $id = School::orderBy('id')->value('id');
        }

        return once(fn () => $id ? School::find($id) : null);
    }

    public static function schoolId(): ?int
    {
        return self::school()?->id;
    }

    public static function year(): ?AcademicYear
    {
        $school = self::school();
        if (! $school) {
            return null;
        }
        $id = session('year_id');
        $year = $id ? AcademicYear::where('school_id', $school->id)->find($id) : null;

        return $year ?? $school->currentYear();
    }

    /** Classrooms of the current year that the user may open. */
    public static function classrooms(): Collection
    {
        $year = self::year();
        if (! $year) {
            return collect();
        }
        $user = auth()->user();
        $q = Classroom::where('academic_year_id', $year->id)->orderBy('grade_level')->orderBy('section');
        if ($user->isTeacher()) {
            $q->whereIn('id', $user->teacher?->classroomIds() ?? [0]);
        }

        return $q->get();
    }
}

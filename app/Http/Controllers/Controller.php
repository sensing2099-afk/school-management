<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Support\Context;

abstract class Controller
{
    protected function schoolId(): int
    {
        $id = Context::schoolId();
        abort_unless($id, 404, 'សូមបង្កើតសាលាជាមុនសិន');

        return $id;
    }

    protected function year()
    {
        $y = Context::year();
        abort_unless($y, 404, 'សូមបង្កើតឆ្នាំសិក្សាជាមុនសិន');

        return $y;
    }

    /** Find a classroom and make sure the user may open it. */
    protected function classroom($id): Classroom
    {
        $c = Classroom::with('academicYear', 'homeroomTeacher')->findOrFail($id);
        abort_unless(auth()->user()->canAccessClassroom($c), 403, 'អ្នកមិនមានសិទ្ធិលើថ្នាក់នេះទេ');

        return $c;
    }

    protected function ensureSameSchool($model): void
    {
        abort_unless(auth()->user()->isSuperAdmin() || $model->school_id === auth()->user()->school_id, 403);
    }
}

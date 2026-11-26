<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Services\Attendance\AttendanceCalculator;
use App\Services\ResultService;
use App\Support\Context;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** ស្រង់អវត្តមានប្រចាំខែ + សរុបអវត្តមាន (ឆមាស / ឆ្នាំ) */
class AttendanceController extends Controller
{
    public const ATTENDANCE_MONTHS = ['11', '12', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10'];

    public const SEMESTER_MONTHS = [1 => ['11', '12', '1', '2'], 2 => ['3', '4', '5', '6']];

    public function month(Request $request, ResultService $svc)
    {
        $classrooms = Context::classrooms();
        $classroomId = $request->input('classroom_id', $classrooms->first()?->id);
        $month = (int) $request->input('month', now()->month);
        $data = ['classrooms' => $classrooms, 'month' => $month, 'classroom' => null, 'codes' => AttendanceCalculator::CODES];
        if ($classroomId) {
            $classroom = $this->classroom($classroomId);
            $data['classroom'] = $classroom;
            $data += $svc->attendanceMonth($classroom, $month);
            $data['readonly'] = $classroom->academicYear->is_archived || auth()->user()->role === 'viewer';
        }

        return view($request->boolean('print') ? 'attendance.print' : 'attendance.month', $data);
    }

    /** AJAX: {classroom_id, marks: {enrollmentId: {date: code|''}}} */
    public function save(Request $request, ResultService $svc)
    {
        $request->validate(['classroom_id' => 'required|integer', 'month' => 'required|integer|between:1,12', 'marks' => 'array']);
        $classroom = $this->classroom($request->classroom_id);
        abort_if($classroom->academicYear->is_archived || auth()->user()->role === 'viewer', 403);
        $ids = $classroom->enrollments()->pluck('id')->flip();
        DB::transaction(function () use ($request, $ids) {
            foreach ((array) $request->marks as $eid => $days) {
                if (! isset($ids[$eid])) {
                    continue;
                }
                foreach ((array) $days as $date => $code) {
                    if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                        continue;
                    }
                    $code = strtoupper(trim((string) $code));
                    if ($code === '') {
                        Attendance::where('enrollment_id', $eid)->whereDate('date', $date)->delete();
                    } elseif (in_array($code, AttendanceCalculator::CODES, true)) {
                        Attendance::updateOrCreate(['enrollment_id' => (int) $eid, 'date' => $date], ['code' => $code, 'recorded_by' => auth()->id()]);
                    }
                }
            }
        });
        ActivityLog::record('attendance', "កត់អវត្តមាន {$classroom->name} ខែ {$request->month}");

        return response()->json(['ok' => true, 'totals' => $svc->attendanceMonth($classroom, (int) $request->month)['totals']]);
    }

    /** Toggle a day as holiday (ឈប់) from the grid header */
    public function toggleHoliday(Request $request)
    {
        $request->validate(['date' => 'required|date']);
        abort_unless(auth()->user()->hasRole('super_admin', 'school_admin', 'teacher'), 403);
        $h = Holiday::where('school_id', $this->schoolId())->whereDate('date', $request->date)->first();
        $h ? $h->delete() : Holiday::create(['school_id' => $this->schoolId(), 'date' => $request->date, 'name' => $request->input('name', 'ឈប់')]);

        return back();
    }

    /** សរុបអវត្តមាន: per month, semester 1, semester 2, year */
    public function summary(Request $request, ResultService $svc)
    {
        $classrooms = Context::classrooms();
        $classroom = $this->classroom($request->input('classroom_id', $classrooms->first()?->id));
        $perMonth = [];
        foreach (self::ATTENDANCE_MONTHS as $m) {
            $perMonth[$m] = $svc->attendanceMonth($classroom, (int) $m)['totals'];
        }
        $sum = function (array $months) use ($perMonth) {
            $out = [];
            foreach ($months as $m) {
                foreach ($perMonth[$m] as $id => $t) {
                    foreach ($t as $k => $v) {
                        $out[$id][$k] = ($out[$id][$k] ?? 0) + $v;
                    }
                }
            }

            return $out;
        };

        return view('attendance.summary', [
            'classrooms' => $classrooms, 'classroom' => $classroom, 'enrollments' => $classroom->activeEnrollments()->get(),
            'perMonth' => $perMonth, 's1' => $sum(self::SEMESTER_MONTHS[1]), 's2' => $sum(self::SEMESTER_MONTHS[2]),
            'year' => $sum(self::ATTENDANCE_MONTHS), 'print' => $request->boolean('print'),
        ]);
    }
}

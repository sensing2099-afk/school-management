<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\School;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ResultService;
use App\Support\Context;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, ResultService $svc)
    {
        $school = Context::school();
        $year = Context::year();
        if (! $school || ! $year) {
            return view('dashboard', ['empty' => true, 'school' => $school]);
        }

        $classrooms = Context::classrooms();
        if ($request->filled('grade')) {
            $classrooms = $classrooms->where('grade_level', (int) $request->grade);
        }
        if ($request->filled('classroom_id')) {
            $classrooms = $classrooms->where('id', (int) $request->classroom_id);
        }
        $classIds = $classrooms->pluck('id');
        $enrollments = Enrollment::with('student')->whereIn('classroom_id', $classIds)->where('status', 'studying')->get();
        $month = (string) $request->input('month', $this->defaultMonth());
        $semester = (int) $request->input('semester', 1);
        $date = $request->input('date', now()->format('Y-m-d'));

        // Monthly results for every selected class (calculated on the server)
        $monthStats = ['avg' => [], 'pass' => 0, 'fail' => 0, 'grades' => []];
        $trend = [];
        foreach ($classrooms as $c) {
            foreach ($svc->periodSheet($c, 'month', $month)['results'] as $r) {
                if ($r['average'] === null) {
                    continue;
                }
                $monthStats['avg'][] = $r['average'];
                $r['passed'] ? $monthStats['pass']++ : $monthStats['fail']++;
                $monthStats['grades'][$r['grade']] = ($monthStats['grades'][$r['grade']] ?? 0) + 1;
            }
            foreach (ResultService::MONTHS as $m => $label) {
                $avgs = array_filter(array_map(fn ($r) => $r['average'], $svc->periodSheet($c, 'month', (string) $m)['results']), fn ($v) => $v !== null);
                if ($avgs) {
                    $trend[$label][] = array_sum($avgs) / count($avgs);
                }
            }
        }
        $trend = array_map(fn ($v) => round(array_sum($v) / count($v), 2), $trend);
        // order grade bars like the scale (best first)
        $order = array_reverse(array_column(ResultService::gradingConfig($school->id)['scale'], 'label'));
        uksort($monthStats['grades'], fn ($a, $b) => array_search($a, $order) <=> array_search($b, $order));

        $semStats = ['pass' => 0, 'fail' => 0];
        foreach ($classrooms as $c) {
            foreach ($svc->semesterSheet($c, $semester)['results'] as $r) {
                if ($r['passed'] !== null) {
                    $r['passed'] ? $semStats['pass']++ : $semStats['fail']++;
                }
            }
        }

        $absentToday = Attendance::whereIn('enrollment_id', $enrollments->pluck('id'))->whereDate('date', $date)->where('code', '!=', 'L')->count();

        $byGrade = $classrooms->groupBy('grade_level')->map(fn ($cs) => [
            'male' => $enrollments->whereIn('classroom_id', $cs->pluck('id'))->where('student.gender', 'ប្រុស')->count(),
            'female' => $enrollments->whereIn('classroom_id', $cs->pluck('id'))->where('student.gender', 'ស្រី')->count(),
        ])->sortKeys();

        $stats = [
            'students' => $enrollments->count(),
            'male' => $enrollments->where('student.gender', 'ប្រុស')->count(),
            'female' => $enrollments->where('student.gender', 'ស្រី')->count(),
            'teachers' => Teacher::where('school_id', $school->id)->where('employment_status', 'active')->count(),
            'classes' => $classrooms->count(),
            'rooms' => $classrooms->pluck('room_name')->filter()->unique()->count() ?: $classrooms->count(),
            'absent' => $absentToday,
            'present' => max(0, $enrollments->count() - $absentToday),
            'average' => $monthStats['avg'] ? array_sum($monthStats['avg']) / count($monthStats['avg']) : null,
            'new' => $enrollments->where('student_type', 'new')->count(),
            'repeat' => $enrollments->where('student_type', 'repeat')->count(),
        ];
        $super = $request->user()->isSuperAdmin() ? ['schools' => School::count(), 'users' => User::count()] : null;

        return view('dashboard', compact('school', 'year', 'stats', 'monthStats', 'semStats', 'trend', 'byGrade', 'month', 'semester', 'date', 'super') + [
            'allClassrooms' => Context::classrooms(), 'empty' => false,
        ]);
    }

    private function defaultMonth(): string
    {
        $m = (string) now()->month;

        return isset(ResultService::MONTHS[$m]) ? $m : '11';
    }
}

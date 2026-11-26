<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Student;
use App\Services\ResultService;
use App\Support\Context;
use Illuminate\Http\Request;

/**
 * របាយការណ៍ទាំងអស់ — printable (Ctrl+P → Save as PDF) and Khmer-friendly.
 */
class ReportController extends Controller
{
    public function index()
    {
        return view('reports.index', ['classrooms' => Context::classrooms(), 'months' => ResultService::MONTHS]);
    }

    /** តារាងចំណាត់ថ្នាក់ប្រចាំខែ / ឆមាស / ឆ្នាំ (sorted by rank) */
    public function ranking(Request $request, ResultService $svc)
    {
        $classroom = $this->classroom($request->classroom_id);
        $kind = $request->input('kind', 'month');
        $period = (string) $request->input('period', '11');
        $extra = [];
        if ($kind === 'month') {
            $sheet = $svc->periodSheet($classroom, 'month', $period);
            $title = 'តារាងចំណាត់ថ្នាក់ប្រចាំខែ'.(ResultService::MONTHS[$period] ?? '');
            $extra = ['subjects' => $sheet['subjects'], 'scores' => $sheet['scores']];
        } elseif ($kind === 'semester') {
            $sheet = $svc->semesterSheet($classroom, (int) $period);
            $title = 'តារាងចំណាត់ថ្នាក់ប្រចាំឆមាសទី'.\App\Models\Classroom::khmerNumber($period);
            $extra = ['months' => $sheet['months'], 'monthValues' => $sheet['monthValues'],
                'absences' => $svc->attendanceTotals($classroom, AttendanceController::SEMESTER_MONTHS[(int) $period] ?? [])];
        } else {
            $sheet = $svc->annualSheet($classroom);
            $title = 'តារាងចំណាត់ថ្នាក់ប្រចាំឆ្នាំ (វិជ្ជាសម្បទាដំណាច់ឆ្នាំ)';
            $extra = ['absences' => $svc->attendanceTotals($classroom, AttendanceController::ATTENDANCE_MONTHS)];
        }
        $rows = $sheet['enrollments']->map(fn ($e) => ['e' => $e, 'r' => $sheet['results'][$e->id]])
            ->sortBy(fn ($x) => [$x['r']['rank'] ?? 9999, $x['e']->student->last_name])->values();

        return view('reports.ranking', compact('classroom', 'kind', 'period', 'title', 'rows') + $extra);
    }

    /** តារាងកិត្តិយស — top N students */
    public function honor(Request $request, ResultService $svc)
    {
        $classroom = $this->classroom($request->classroom_id);
        $kind = $request->input('kind', 'month');
        $period = (string) $request->input('period', '11');
        $sheet = match ($kind) {
            'month' => $svc->periodSheet($classroom, 'month', $period),
            'semester' => $svc->semesterSheet($classroom, (int) $period),
            default => $svc->annualSheet($classroom),
        };
        $n = (int) $request->input('top', ResultService::gradingConfig($classroom->school_id)['honor_count']);
        $rows = $sheet['enrollments']->map(fn ($e) => ['e' => $e, 'r' => $sheet['results'][$e->id]])
            ->filter(fn ($x) => $x['r']['rank'] !== null && $x['r']['rank'] <= $n)->sortBy(fn ($x) => $x['r']['rank'])->values();
        $label = match ($kind) {
            'month' => 'ប្រចាំខែ'.(ResultService::MONTHS[$period] ?? ''),
            'semester' => 'ប្រចាំឆមាសទី'.\App\Models\Classroom::khmerNumber($period),
            default => 'ប្រចាំឆ្នាំសិក្សា',
        };

        return view('reports.honor', compact('classroom', 'rows', 'label', 'n'));
    }

    /** ប័ណ្ណពិន្ទុ / Report card of one student (or the whole class) */
    public function reportCard(Request $request, ResultService $svc)
    {
        $classroom = $this->classroom($request->classroom_id);
        $months = [];
        foreach (ResultService::MONTHS as $m => $label) {
            $months[$m] = $svc->periodSheet($classroom, 'month', (string) $m);
        }
        $annual = $svc->annualSheet($classroom);
        $absences = $svc->attendanceTotals($classroom, AttendanceController::ATTENDANCE_MONTHS);
        $enrollments = $annual['enrollments'];
        if ($request->filled('enrollment_id')) {
            $enrollments = $enrollments->where('id', (int) $request->enrollment_id);
        }

        return view('reports.card', compact('classroom', 'months', 'annual', 'absences', 'enrollments'));
    }

    /** ស្ថិតិ: male/female, age, enrollment type, pass/fail, grade distribution per subject */
    public function statistics(Request $request, ResultService $svc)
    {
        $classrooms = Context::classrooms();
        $period = (string) $request->input('period', '11');
        $type = $request->input('type', 'month');
        $rows = [];
        foreach ($classrooms as $c) {
            $e = $c->activeEnrollments()->get();
            $sheet = $svc->periodSheet($c, $type, $period);
            $cfg = ResultService::gradingConfig($c->school_id);
            $calc = $svc->calculator($c->school_id);
            $subjectStats = [];
            foreach ($sheet['subjects'] as $sub) {
                $vals = array_filter(array_map(fn ($x) => $sheet['scores'][$x->id][$sub->id] ?? null, $e->all()), fn ($v) => $v !== null);
                $grades = [];
                foreach ($e as $x) {
                    $v = $sheet['scores'][$x->id][$sub->id] ?? null;
                    if ($v === null) {
                        continue;
                    }
                    $g = $calc->grade($v * $cfg['max'] / max($sub->max_score, 1));
                    $grades[$g]['all'] = ($grades[$g]['all'] ?? 0) + 1;
                    if ($x->student->gender === 'ស្រី') {
                        $grades[$g]['f'] = ($grades[$g]['f'] ?? 0) + 1;
                    }
                }
                $subjectStats[$sub->name] = ['avg' => $vals ? array_sum($vals) / count($vals) : null, 'grades' => $grades,
                    'pass' => count(array_filter($vals, fn ($v) => $v * $cfg['max'] / max($sub->max_score, 1) >= $cfg['pass_mark']))];
            }
            $ages = $e->groupBy(fn ($x) => $x->student->age ?? 'មិនស្គាល់')->map(fn ($g) => ['all' => $g->count(), 'f' => $g->where('student.gender', 'ស្រី')->count()])->sortKeys();
            $res = collect($sheet['results']);
            $rows[] = [
                'classroom' => $c, 'total' => $e->count(), 'female' => $e->where('student.gender', 'ស្រី')->count(),
                'new' => $e->where('student_type', 'new')->count(), 'repeat' => $e->where('student_type', 'repeat')->count(),
                'pass' => $res->where('passed', true)->count(), 'fail' => $res->where('passed', false)->count(),
                'pass_f' => $e->filter(fn ($x) => ($sheet['results'][$x->id]['passed'] ?? null) === true && $x->student->gender === 'ស្រី')->count(),
                'ages' => $ages, 'subjects' => $subjectStats,
            ];
        }
        $periods = $type === 'month' ? ResultService::MONTHS : ['1' => 'ឆមាសទី១', '2' => 'ឆមាសទី២'];

        return view('reports.statistics', compact('rows', 'period', 'type', 'periods'));
    }

    /** ក្រាហ្វប្រៀបធៀបឆមាសទី១ និងទី២ */
    public function compareSemesters(Request $request, ResultService $svc)
    {
        $classroom = $this->classroom($request->input('classroom_id', Context::classrooms()->first()?->id));
        $annual = $svc->annualSheet($classroom);

        return view('reports.compare', compact('classroom', 'annual') + ['classrooms' => Context::classrooms()]);
    }
}

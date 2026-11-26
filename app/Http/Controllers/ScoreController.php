<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Score;
use App\Models\Subject;
use App\Services\ResultService;
use App\Services\SpreadsheetService;
use App\Support\Context;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * ស្រង់ពិន្ទុប្រចាំខែ / ឆមាស
 * The browser only sends raw scores. Totals, averages, ranks, grades and
 * pass/fail are always recalculated on the server by ResultService.
 */
class ScoreController extends Controller
{
    public function sheet(Request $request, ResultService $svc, string $type)
    {
        abort_unless(in_array($type, ['month', 'semester'], true), 404);
        $classrooms = Context::classrooms();
        $classroomId = $request->input('classroom_id', $classrooms->first()?->id);
        $periods = $type === 'month' ? ResultService::MONTHS : ['1' => 'ឆមាសទី១', '2' => 'ឆមាសទី២'];
        $period = (string) $request->input('period', array_key_first($periods));
        abort_unless(isset($periods[$period]), 404);

        $data = ['type' => $type, 'periods' => $periods, 'period' => $period, 'classrooms' => $classrooms, 'classroom' => null];
        if ($classroomId) {
            $classroom = $this->classroom($classroomId);
            $data['classroom'] = $classroom;
            $data += $svc->periodSheet($classroom, $type, $period);
            $data['cfg'] = ResultService::gradingConfig($classroom->school_id);
            $data['readonly'] = $classroom->academicYear->is_archived || auth()->user()->role === 'viewer';
            $data['subjectFilter'] = $request->input('subject_id');
        }

        return view($request->boolean('print') ? 'scores.print' : 'scores.sheet', $data);
    }

    /** AJAX save. Body: {classroom_id, period, scores: {enrollmentId: {subjectId: value|null}}} */
    public function save(Request $request, ResultService $svc, string $type)
    {
        abort_unless(in_array($type, ['month', 'semester'], true), 404);
        $request->validate(['classroom_id' => 'required|integer', 'period' => 'required|string|max:10', 'scores' => 'array']);
        $classroom = $this->classroom($request->classroom_id);
        abort_if($classroom->academicYear->is_archived, 422, 'ឆ្នាំសិក្សានេះត្រូវបានបិទ (បណ្ណសារ)');
        abort_if(auth()->user()->role === 'viewer', 403);

        $enrollmentIds = $classroom->enrollments()->pluck('id')->flip();
        $subjects = Subject::where('school_id', $classroom->school_id)->where('usage', $type === 'month' ? 'monthly' : 'semester')->get()->keyBy('id');
        $errors = [];
        $changed = 0;

        DB::transaction(function () use ($request, $type, $enrollmentIds, $subjects, &$errors, &$changed) {
            foreach ((array) $request->input('scores', []) as $eid => $row) {
                if (! isset($enrollmentIds[$eid])) {
                    continue;
                }
                foreach ((array) $row as $sid => $value) {
                    $subject = $subjects[$sid] ?? null;
                    if (! $subject) {
                        continue;
                    }
                    $key = ['enrollment_id' => (int) $eid, 'subject_id' => (int) $sid, 'period_type' => $type, 'period' => $request->period];
                    if ($value === null || $value === '') {
                        $changed += Score::where($key)->delete();

                        continue;
                    }
                    if (! is_numeric($value) || $value < 0 || $value > $subject->max_score) {
                        $errors["$eid.$sid"] = "ពិន្ទុ {$subject->name} ត្រូវនៅចន្លោះ 0 ដល់ {$subject->max_score}";

                        continue;
                    }
                    Score::updateOrCreate($key, ['score' => round((float) $value, 2), 'entered_by' => auth()->id()]);
                    $changed++;
                }
            }
        });
        if ($changed) {
            ActivityLog::record("score.$type", "បញ្ចូលពិន្ទុ {$classroom->name} ".($type === 'month' ? 'ខែ' : 'ឆមាស')." {$request->period} ($changed)");
        }

        $sheet = $svc->periodSheet($classroom, $type, $request->period);

        return response()->json(['ok' => empty($errors), 'errors' => $errors, 'changed' => $changed, 'results' => $sheet['results']]);
    }

    public function export(Request $request, ResultService $svc, SpreadsheetService $xls, string $type)
    {
        $classroom = $this->classroom($request->classroom_id);
        $period = (string) $request->period;
        $s = $svc->periodSheet($classroom, $type, $period);
        $headers = array_merge(['ល.រ', 'អត្តលេខ', 'គោត្តនាម នាម', 'ភេទ'], $s['subjects']->pluck('name')->all(), ['ពិន្ទុសរុប', 'មធ្យមភាគ', 'ចំណាត់ថ្នាក់', 'និទ្ទេស', 'លទ្ធផល']);
        $rows = [];
        foreach ($s['enrollments'] as $i => $e) {
            $r = $s['results'][$e->id];
            $rows[] = array_merge(
                [$i + 1, $e->student->student_code, $e->student->full_name, $e->student->gender],
                $s['subjects']->map(fn ($sub) => $s['scores'][$e->id][$sub->id] ?? '')->all(),
                [$r['total'] ?? 'គ្មាន', $r['average'] !== null ? round($r['average'], 2) : 'គ្មាន', $r['rank'] ?? '', $r['grade'] ?? '', $r['passed'] === null ? '' : ($r['passed'] ? 'ជាប់' : 'ធ្លាក់')],
            );
        }
        $label = $type === 'month' ? 'ខែ'.(ResultService::MONTHS[$period] ?? $period) : 'ឆមាស'.$period;

        return $xls->download("ពិន្ទុ-{$classroom->name}-$label.xlsx", $label, $headers, $rows);
    }
}

<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Holiday;
use App\Models\Score;
use App\Models\Setting;
use App\Models\Subject;
use App\Services\Attendance\AttendanceCalculator;
use App\Services\Grading\ScoreCalculator;
use Illuminate\Support\Collection;

/**
 * Loads data from MySQL and runs it through ScoreCalculator.
 * All results shown in the app (score sheets, rankings, report cards, dashboard)
 * come from here — never from JavaScript.
 */
class ResultService
{
    /** ខែក្នុងឆ្នាំសិក្សា (code => Khmer name), same order as the workbook */
    public const MONTHS = [
        '11' => 'វិច្ឆិកា', '12' => 'ធ្នូ', '1' => 'មករា', '2' => 'កុម្ភៈ', '3' => 'មីនា',
        '4_5' => 'មេសា-ឧសភា', '4' => 'មេសា', '5' => 'ឧសភា', '6' => 'មិថុនា',
        '7' => 'កក្កដា', '8' => 'សីហា', '9' => 'កញ្ញា', '10' => 'តុលា',
    ];

    public static function gradingConfig(int $schoolId): array
    {
        $type = Setting::get($schoolId, 'grade_scale_type', 'latin');
        $max = (float) Setting::get($schoolId, 'max_score', 10);

        return [
            'type' => $type,
            'max' => $max,
            'pass_mark' => (float) Setting::get($schoolId, 'pass_mark', 5),
            'scale' => Setting::get($schoolId, "grade_scale_$type") ?: ScoreCalculator::defaultScale($type, $max),
            'honor_count' => (int) Setting::get($schoolId, 'honor_count', 5),
        ];
    }

    public function calculator(int $schoolId): ScoreCalculator
    {
        $cfg = self::gradingConfig($schoolId);

        return new ScoreCalculator($cfg['scale'], $cfg['pass_mark']);
    }

    public function subjects(int $schoolId, string $usage): Collection
    {
        return Subject::where('school_id', $schoolId)->where('usage', $usage)->where('is_active', true)->orderBy('sort_order')->get();
    }

    /**
     * Score sheet for one class + period.
     *
     * @return array{enrollments:Collection, subjects:Collection, scores:array, results:array}
     */
    public function periodSheet(Classroom $classroom, string $periodType, string $period): array
    {
        $usage = $periodType === 'month' ? 'monthly' : 'semester';
        $subjects = $this->subjects($classroom->school_id, $usage);
        $enrollments = $classroom->activeEnrollments()->get();

        $scores = [];
        Score::whereIn('enrollment_id', $enrollments->pluck('id'))
            ->where('period_type', $periodType)->where('period', $period)
            ->get()->each(function ($s) use (&$scores) {
                $scores[$s->enrollment_id][$s->subject_id] = $s->score;
            });

        $results = $this->calculator($classroom->school_id)->periodResults(
            $enrollments->pluck('id')->flip()->all(),
            $subjects->pluck('coefficient', 'id')->all(),
            $scores,
        );

        return compact('enrollments', 'subjects', 'scores', 'results');
    }

    /** Monthly averages of every month for a classroom: [month][enrollmentId] => avg|null */
    public function allMonthAverages(Classroom $classroom): array
    {
        $out = [];
        foreach (array_keys(self::MONTHS) as $m) {
            $out[$m] = array_map(fn ($r) => $r['average'], $this->periodSheet($classroom, 'month', (string) $m)['results']);
        }

        return $out;
    }

    /** Semester result (month average + exam), like sheet កំណត់ខែក្នុងឆមាស */
    public function semesterSheet(Classroom $classroom, int $semester, ?array $monthAverages = null): array
    {
        $year = $classroom->academicYear;
        $months = $year->semesterMonths($semester);
        $monthAverages ??= $this->allMonthAverages($classroom);
        $exam = $this->periodSheet($classroom, 'semester', (string) $semester);

        $perStudent = [];
        foreach ($exam['enrollments'] as $e) {
            $perStudent[$e->id] = array_map(fn ($m) => $monthAverages[$m][$e->id] ?? null, $months);
        }
        $results = $this->calculator($classroom->school_id)->semesterResults(
            $perStudent,
            array_map(fn ($r) => $r['average'], $exam['results']),
        );

        return ['enrollments' => $exam['enrollments'], 'months' => $months, 'monthValues' => $perStudent, 'results' => $results, 'exam' => $exam];
    }

    public function annualSheet(Classroom $classroom): array
    {
        $monthAvg = $this->allMonthAverages($classroom);
        $s1 = $this->semesterSheet($classroom, 1, $monthAvg);
        $s2 = $this->semesterSheet($classroom, 2, $monthAvg);
        $results = $this->calculator($classroom->school_id)->annualResults(
            array_map(fn ($r) => $r['average'], $s1['results']),
            array_map(fn ($r) => $r['average'], $s2['results']),
        );

        return ['enrollments' => $s1['enrollments'], 's1' => $s1, 's2' => $s2, 'results' => $results];
    }

    /**
     * Attendance grid for a month.
     *
     * @return array{days:array, marks:array, totals:array, enrollments:Collection}
     */
    public function attendanceMonth(Classroom $classroom, int $month): array
    {
        $year = $classroom->academicYear->yearOfMonth($month);
        $holidays = Holiday::where('school_id', $classroom->school_id)
            ->whereYear('date', $year)->whereMonth('date', $month)
            ->pluck('date')->map(fn ($d) => $d->format('Y-m-d'))->all();
        $days = AttendanceCalculator::calendar($year, $month, $holidays);
        $enrollments = $classroom->activeEnrollments()->get();

        $marks = [];
        Attendance::whereIn('enrollment_id', $enrollments->pluck('id'))
            ->whereYear('date', $year)->whereMonth('date', $month)->get()
            ->each(function ($a) use (&$marks) {
                $marks[$a->enrollment_id][$a->date->format('Y-m-d')] = $a->code;
            });

        $schoolDays = collect($days)->where('school_day', true)->pluck('date')->all();
        $totals = [];
        foreach ($enrollments as $e) {
            $codes = array_intersect_key($marks[$e->id] ?? [], array_flip($schoolDays)); // holidays excluded
            $totals[$e->id] = AttendanceCalculator::summarize($codes);
        }

        return compact('days', 'marks', 'totals', 'enrollments', 'year') + ['schoolDayCount' => count($schoolDays)];
    }

    /** Totals per enrollment over a list of months (semester / annual summary, sheet សរុបអវត្ដ) */
    public function attendanceTotals(Classroom $classroom, array $months): array
    {
        $sum = [];
        foreach ($months as $m) {
            if (! ctype_digit((string) $m)) {
                continue; // '4_5' is a score period only
            }
            foreach ($this->attendanceMonth($classroom, (int) $m)['totals'] as $id => $t) {
                foreach ($t as $k => $v) {
                    $sum[$id][$k] = ($sum[$id][$k] ?? 0) + $v;
                }
            }
        }

        return $sum;
    }
}

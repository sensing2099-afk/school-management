<?php

namespace App\Services\Grading;

/**
 * ម៉ាស៊ីនគណនាពិន្ទុ — ចម្លងតក្កវិជ្ជារូបមន្តពី Excel (ណោ លី2026PC.xlsx)
 *
 * This class has NO Laravel dependency on purpose: it can be unit-tested with
 * plain arrays and gives exactly the same numbers as the workbook.
 *
 * Excel formulas reproduced:
 *  - មេគុណ row:  =IF(SUM(E5:E84)>0, 1, "")        → a subject counts only if the class has any score in it
 *  - ពិន្ទុសរុប: =IF(SUM(E5:Y5)=0,"គ្មាន",SUM(...)) → total 0 = no result
 *  - មធ្យមភាគ:   =Z5 / SUM(មេគុណ)
 *  - ចំណាត់ថ្នាក់:=RANK(AA5,$AA$5:$AA$84,0)         → competition ranking 1,2,2,4
 *  - និទ្ទេស:     =VLOOKUP(AA5, indexabc, 2, TRUE)   → largest threshold <= average
 *  - លទ្ធផល:     =IF(AA5 < B3, "ធ្លាក់", "ជាប់")
 *  - ឆមាស:       AVERAGE(months) ; AVERAGE(monthAvg, examAvg) ; annual = AVERAGE(S1, S2)
 */
class ScoreCalculator
{
    /**
     * @param array $gradeScale list of ['min' => float, 'label' => string]
     * @param float $passMark   មធ្យមភាគអប្បបរមា (ដើម B3 = 5)
     */
    public function __construct(
        private array $gradeScale,
        private float $passMark = 5.0,
    ) {
        usort($this->gradeScale, fn ($a, $b) => $a['min'] <=> $b['min']);
    }

    /**
     * Result sheet for one class and one period (month or semester exam).
     *
     * @param array $students  [studentKey => anything]   (keys define who is in the class)
     * @param array $subjects  [subjectId => coefficient]
     * @param array $scores    [studentKey][subjectId] => float|null
     * @return array [studentKey => ['total','average','rank','grade','passed']]
     */
    public function periodResults(array $students, array $subjects, array $scores): array
    {
        // 1) Which subjects are "active" for the class (Excel row 4 coefficient)
        $activeCoef = [];
        foreach ($subjects as $sid => $coef) {
            $sum = 0;
            foreach ($students as $key => $_) {
                $sum += (float) ($scores[$key][$sid] ?? 0);
            }
            if ($sum > 0) {
                $activeCoef[$sid] = (float) $coef;
            }
        }
        $divisor = array_sum($activeCoef);

        // 2) Total and average per student
        $rows = [];
        foreach ($students as $key => $_) {
            $total = 0.0;
            $weighted = 0.0;
            foreach ($subjects as $sid => $coef) {
                $v = $scores[$key][$sid] ?? null;
                if ($v === null || $v === '') {
                    continue;
                }
                $total += (float) $v;
                $weighted += (float) $v * (float) ($activeCoef[$sid] ?? 0);
            }
            $hasResult = $total > 0 && $divisor > 0;
            $rows[$key] = [
                'total' => $hasResult ? $total : null,
                'average' => $hasResult ? $weighted / $divisor : null,
            ];
        }

        return $this->finalise($rows);
    }

    /**
     * Semester result (sheet កំណត់ខែក្នុងឆមាស).
     *
     * @param array $monthAverages [studentKey => [monthAvg|null, ...]]  averages of the months chosen for the semester
     * @param array $examAverages  [studentKey => float|null]           semester exam average
     */
    public function semesterResults(array $monthAverages, array $examAverages): array
    {
        $rows = [];
        foreach ($monthAverages as $key => $months) {
            $monthAvg = self::average($months);
            $exam = $examAverages[$key] ?? null;
            $rows[$key] = [
                'month_average' => $monthAvg,
                'exam_average' => $exam,
                'average' => self::average([$monthAvg, $exam]),
            ];
        }
        $monthRanks = self::rank(array_map(fn ($r) => $r['month_average'], $rows));
        foreach ($rows as $k => &$r) {
            $r['month_rank'] = $monthRanks[$k];
        }
        unset($r);

        return $this->finalise($rows);
    }

    /** Annual result = AVERAGE(semester1, semester2). */
    public function annualResults(array $semester1, array $semester2): array
    {
        $rows = [];
        foreach (array_unique(array_merge(array_keys($semester1), array_keys($semester2))) as $key) {
            $s1 = $semester1[$key] ?? null;
            $s2 = $semester2[$key] ?? null;
            $rows[$key] = ['semester1' => $s1, 'semester2' => $s2, 'average' => self::average([$s1, $s2])];
        }

        return $this->finalise($rows);
    }

    /** Adds rank, grade and pass/fail to rows that have an 'average'. */
    private function finalise(array $rows): array
    {
        $ranks = self::rank(array_map(fn ($r) => $r['average'], $rows));
        foreach ($rows as $key => &$r) {
            $r['rank'] = $ranks[$key];
            $r['grade'] = $r['average'] === null ? null : $this->grade($r['average']);
            $r['passed'] = $r['average'] === null ? null : $r['average'] >= $this->passMark;
        }

        return $rows;
    }

    /** VLOOKUP(value, table, 2, TRUE): largest 'min' that is <= value. */
    public function grade(float $average): ?string
    {
        $label = null;
        foreach ($this->gradeScale as $step) {
            if ($average + 1e-9 >= $step['min']) {
                $label = $step['label'];
            }
        }

        return $label;
    }

    /**
     * Excel RANK(...,0): descending, ties share the same rank, next rank skips (1,2,2,4).
     * Values are compared after rounding to 9 decimals so 6.8 and 6.800000001 tie.
     */
    public static function rank(array $values): array
    {
        $clean = array_filter($values, fn ($v) => $v !== null);
        $ranks = [];
        foreach ($values as $key => $v) {
            if ($v === null) {
                $ranks[$key] = null;
                continue;
            }
            $higher = 0;
            foreach ($clean as $other) {
                if (round($other, 9) > round($v, 9)) {
                    $higher++;
                }
            }
            $ranks[$key] = $higher + 1;
        }

        return $ranks;
    }

    /** Excel AVERAGE ignores blanks/text; returns null when nothing to average. */
    public static function average(array $values): ?float
    {
        $nums = array_values(array_filter($values, fn ($v) => $v !== null && $v !== ''));

        return $nums ? array_sum($nums) / count($nums) : null;
    }

    /** Default scales copied from sheet ការកំណត់និទ្ទេស (max score 10). */
    public static function defaultScale(string $type = 'latin', float $max = 10): array
    {
        $steps = $type === 'khmer'
            ? [[0, 'ខ្សោយ'], [0.5, 'មធ្យម'], [0.65, 'ល្អបង្គួរ'], [0.8, 'ល្អ']]
            : [[0, 'F'], [0.5, 'E'], [0.6, 'D'], [0.7, 'C'], [0.8, 'B'], [0.9, 'A']];

        return array_map(fn ($s) => ['min' => round($s[0] * $max, 2), 'label' => $s[1]], $steps);
    }
}

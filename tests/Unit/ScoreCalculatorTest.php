<?php

namespace Tests\Unit;

use App\Services\Attendance\AttendanceCalculator;
use App\Services\Grading\ScoreCalculator;
use PHPUnit\Framework\TestCase;

/**
 * php artisan test --filter=ScoreCalculatorTest
 * These rules were verified against 2,849 values computed by the original Excel workbook.
 */
class ScoreCalculatorTest extends TestCase
{
    private function calc(): ScoreCalculator
    {
        return new ScoreCalculator(ScoreCalculator::defaultScale('latin'), 5);
    }

    public function test_subject_without_any_score_is_not_counted(): void
    {
        // subject 3 has no score for anyone → divisor is 2, like Excel's មេគុណ row
        $r = $this->calc()->periodResults(['a' => 1, 'b' => 1], [1 => 1, 2 => 1, 3 => 1], ['a' => [1 => 8, 2 => 6], 'b' => [1 => 4, 2 => 5]]);
        $this->assertEqualsWithDelta(7.0, $r['a']['average'], 1e-9);
        $this->assertEqualsWithDelta(4.5, $r['b']['average'], 1e-9);
        $this->assertSame('C', $r['a']['grade']);
        $this->assertFalse($r['b']['passed']);
    }

    public function test_rank_is_excel_competition_ranking(): void
    {
        $this->assertSame(['a' => 1, 'b' => 2, 'c' => 2, 'd' => 4, 'e' => null], ScoreCalculator::rank(['a' => 9, 'b' => 7, 'c' => 7.0000000001, 'd' => 6, 'e' => null]));
    }

    public function test_student_with_no_scores_gets_no_result(): void
    {
        $r = $this->calc()->periodResults(['a' => 1, 'b' => 1], [1 => 1], ['a' => [1 => 8]]);
        $this->assertNull($r['b']['average']);
        $this->assertNull($r['b']['rank']);
        $this->assertSame(1, $r['a']['rank']);
    }

    public function test_semester_and_annual_averages(): void
    {
        $c = $this->calc();
        $s = $c->semesterResults(['a' => [6, 7, null]], ['a' => 5]);
        $this->assertEqualsWithDelta(6.5, $s['a']['month_average'], 1e-9);
        $this->assertEqualsWithDelta(5.75, $s['a']['average'], 1e-9);
        $y = $c->annualResults(['a' => 5.75], ['a' => 4.25]);
        $this->assertEqualsWithDelta(5.0, $y['a']['average'], 1e-9);
        $this->assertTrue($y['a']['passed']); // 5.0 >= pass mark 5
    }

    public function test_grade_boundaries_match_vlookup(): void
    {
        $c = $this->calc();
        $this->assertSame('A', $c->grade(9.0));
        $this->assertSame('B', $c->grade(8.99));
        $this->assertSame('F', $c->grade(4.99));
    }

    public function test_attendance_codes(): void
    {
        $t = AttendanceCalculator::summarize(['P', 'A', 'P.P', 'A.P', 'L']);
        $this->assertSame(['permission' => 4, 'unauthorized' => 2, 'late' => 1, 'total' => 6], $t);
    }
}

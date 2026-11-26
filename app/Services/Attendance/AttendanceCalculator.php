<?php

namespace App\Services\Attendance;

/**
 * គណនាអវត្តមាន — ចម្លងរូបមន្តពីសន្លឹក ស្រង់អវត្តមានខែ(..)
 *
 *  ច្ប(P)  = COUNTIF("P") + COUNTIF("P.A") + COUNTIF("A.P") + COUNTIF("P.P")*2
 *  អច្ប(A) = COUNTIF("A") + COUNTIF("A.P") + COUNTIF("P.A") + COUNTIF("A.A")*2
 *  ថ្ងៃឈប់ = ថ្ងៃអាទិត្យ (WEEKDAY(..,2)>6) ឬ ថ្ងៃដែលសម្គាល់ "ឈប់"
 *
 * 'L' (យឺត) is a new status that is counted separately and never as an absence.
 */
class AttendanceCalculator
{
    public const CODES = ['P', 'A', 'L', 'P.P', 'A.A', 'P.A', 'A.P'];

    public static function permission(string $code): int
    {
        return substr_count(strtoupper($code), 'P');
    }

    public static function unauthorized(string $code): int
    {
        return substr_count(strtoupper($code), 'A');
    }

    /**
     * @param iterable $codes list of codes for one student (holidays already excluded)
     * @return array{permission:int, unauthorized:int, late:int, total:int}
     */
    public static function summarize(iterable $codes): array
    {
        $p = $a = $l = 0;
        foreach ($codes as $code) {
            if ($code === 'L') {
                $l++;
                continue;
            }
            $p += self::permission($code);
            $a += self::unauthorized($code);
        }

        return ['permission' => $p, 'unauthorized' => $a, 'late' => $l, 'total' => $p + $a];
    }

    /**
     * All days of a month with a flag for school day / non-school day.
     *
     * @param array $holidays list of 'Y-m-d'
     * @return array<int, array{date:string, day:int, weekday:int, school_day:bool}>
     */
    public static function calendar(int $year, int $month, array $holidays = []): array
    {
        $days = [];
        $count = cal_days_in_month(CAL_GREGORIAN, $month, $year);
        for ($d = 1; $d <= $count; $d++) {
            $ts = mktime(0, 0, 0, $month, $d, $year);
            $date = date('Y-m-d', $ts);
            $weekday = (int) date('N', $ts); // 1=Mon .. 7=Sun
            $days[] = [
                'date' => $date,
                'day' => $d,
                'weekday' => $weekday,
                'school_day' => $weekday !== 7 && ! in_array($date, $holidays, true),
            ];
        }

        return $days;
    }
}

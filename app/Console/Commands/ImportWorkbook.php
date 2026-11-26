<?php

namespace App\Console\Commands;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Holiday;
use App\Models\School;
use App\Models\Score;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\SpreadsheetService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * php artisan school:import-workbook "storage/app/ណោ លី2026PC.xlsx"
 *
 * Reads the Excel class-management workbook and copies: school info, teacher,
 * class, subjects, students, monthly + semester scores, attendance, holidays,
 * semester months and grading settings. Safe to run again (it updates).
 */
class ImportWorkbook extends Command
{
    protected $signature = 'school:import-workbook {file} {--school-code=PREYAR : Code of the school to create or update}';

    protected $description = 'នាំចូលទិន្នន័យពីសៀវភៅ Excel ប្រព័ន្ធគ្រប់គ្រងថ្នាក់រៀន';

    private const MONTH_SHEETS = ['11', '12', '1', '2', '3', '4_5', '4', '5', '6', '7', '8', '9', '10'];

    private const KM_MONTHS = ['មករា' => 1, 'កុម្ភៈ' => 2, 'មីនា' => 3, 'មេសា' => 4, 'ឧសភា' => 5, 'មិថុនា' => 6, 'កក្កដា' => 7, 'សីហា' => 8, 'កញ្ញា' => 9, 'តុលា' => 10, 'វិច្ឆិកា' => 11, 'ធ្នូ' => 12];

    public function handle(): int
    {
        ini_set('memory_limit', '2048M');
        $file = $this->argument('file');
        if (! is_file($file)) {
            $this->error("រកមិនឃើញឯកសារ: $file");

            return self::FAILURE;
        }
        $sheets = array_merge(
            ['ពត៌មានគ្រូ+Sittings$', 'បញ្ជីមុខវិជ្ជា$', 'គ្រប់គ្រងពត៌មានសិស្ស$', 'ការកំណត់និទ្ទេស$', 'កំណត់ខែក្នុងឆមាស$', 'ស្រង់ពិន្ទុឆមាស(1)$', 'ស្រង់ពិន្ទុឆមាស(2)$'],
            array_map(fn ($m) => "ស្រង់ពិន្ទុខែ($m)\$", self::MONTH_SHEETS),
            array_map(fn ($m) => "ស្រង់អវត្តមានខែ($m)\$", ['11', '12', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10']),
        );
        $this->info('កំពុងអានឯកសារ Excel ...');
        $reader = IOFactory::createReaderForFile($file);
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly($sheets);
        $book = $reader->load($file);

        DB::transaction(function () use ($book) {
            $set = $book->getSheetByName('ពត៌មានគ្រូ+Sittings$');
            $school = School::updateOrCreate(['code' => $this->option('school-code')], [
                'name' => $this->v($set, 'B8') ?: 'សាលាបឋមសិក្សា', 'office_name' => $this->v($set, 'B6'), 'department_name' => $this->v($set, 'B4'),
                'principal_title' => $this->v($set, 'B25') ?: 'នាយកសាលា',
            ]);
            $yearName = $this->v($set, 'B14');
            $startYear = (int) substr($this->latinDigits($yearName), 0, 4) ?: (int) date('Y');
            $year = AcademicYear::updateOrCreate(['school_id' => $school->id, 'name' => $yearName], [
                'start_date' => "$startYear-11-01", 'end_date' => ($startYear + 1).'-10-31', 'is_current' => true,
            ]);
            AcademicYear::where('school_id', $school->id)->where('id', '!=', $year->id)->update(['is_current' => false]);

            $teacherName = trim((string) $this->v($set, 'B10'));
            $teacher = $teacherName ? Teacher::firstOrCreate(['school_id' => $school->id, 'full_name' => $teacherName], ['teacher_code' => 'T'.str_pad((string) (Teacher::where('school_id', $school->id)->count() + 1), 3, '0', STR_PAD_LEFT), 'gender' => 'ប្រុស']) : null;
            $grade = (int) $this->latinDigits((string) $this->v($set, 'B12')) ?: 1;
            $section = trim(str_replace(['«', '»', '"', "'"], '', (string) $this->v($set, 'C12'))) ?: 'ក';
            $classroom = Classroom::updateOrCreate(['academic_year_id' => $year->id, 'grade_level' => $grade, 'section' => $section], [
                'school_id' => $school->id, 'homeroom_teacher_id' => $teacher?->id,
                'sessions_per_day' => str_contains((string) $this->v($set, 'B23'), '2') ? 2 : 1,
            ]);
            $this->line("✓ {$school->name} · {$year->name} · {$classroom->name}");

            // Grading settings
            $scaleType = str_contains((string) $this->v($set, 'B19'), 'ខ្មែរ') ? 'khmer' : 'latin';
            $g = $book->getSheetByName('ការកំណត់និទ្ទេស$');
            $max = (float) ($this->v($g, 'A3') ?: 10);
            $latin = $khmer = [];
            for ($r = 4; $r <= 9; $r++) {
                $latin[] = ['min' => round((float) $this->v($g, "B$r") * $max, 2), 'label' => (string) $this->v($g, "D$r")];
            }
            for ($r = 10; $r <= 13; $r++) {
                $khmer[] = ['min' => round((float) $this->v($g, "B$r") * $max, 2), 'label' => (string) $this->v($g, "D$r")];
            }
            $k = $book->getSheetByName('កំណត់ខែក្នុងឆមាស$');
            foreach (['grade_scale_type' => $scaleType, 'max_score' => $max, 'pass_mark' => (float) ($this->v($k, 'B3') ?: 5), 'grade_scale_latin' => $latin, 'grade_scale_khmer' => $khmer] as $key => $val) {
                Setting::put($school->id, $key, $val);
            }
            $semMonths = fn ($cols) => array_values(array_filter(array_map(fn ($c) => isset(self::KM_MONTHS[$this->v($k, "{$c}6")]) ? (string) self::KM_MONTHS[$this->v($k, "{$c}6")] : null, $cols)));
            $year->update(['semester1_months' => $semMonths(['I', 'J', 'K', 'L', 'M']), 'semester2_months' => $semMonths(['W', 'X', 'Y', 'Z', 'AA'])]);

            // Subjects (sheet column → subject id)
            $sj = $book->getSheetByName('បញ្ជីមុខវិជ្ជា$');
            $monthlyMap = $semesterMap = [];
            $group = null;
            for ($c = 1; $c <= 21; $c++) {
                $group = $this->v($sj, [$c, 3]) ?: $group;
                if ($name = $this->v($sj, [$c, 4])) {
                    $monthlyMap[$c + 4] = Subject::firstOrCreate(['school_id' => $school->id, 'usage' => 'monthly', 'name' => $name], ['group_name' => $group, 'sort_order' => $c, 'max_score' => $max])->id;
                }
            }
            for ($c = 3; $c <= 20; $c++) {
                if ($name = $this->v($sj, [$c, 7])) {
                    $semesterMap[$c + 2] = Subject::firstOrCreate(['school_id' => $school->id, 'usage' => 'semester', 'name' => $name], ['sort_order' => $c, 'max_score' => $max])->id;
                }
            }
            $this->line('✓ មុខវិជ្ជា: '.count($monthlyMap).' (ខែ) + '.count($semesterMap).' (ឆមាស)');

            // Students
            $s = $book->getSheetByName('គ្រប់គ្រងពត៌មានសិស្ស$');
            $byName = [];
            $usedCodes = [];
            for ($r = 5; $r <= 84; $r++) {
                $full = trim((string) $this->v($s, "B$r"));
                if ($full === '') {
                    continue;
                }
                [$last, $first] = array_pad(preg_split('/\s+/u', $full, 2), 2, '');
                $code = trim((string) $this->v($s, "C$r"));
                $dob = SpreadsheetService::parseDate($this->v($s, "G$r"));
                // 1) same person already imported (name + date of birth) → keep his ID
                $existing = Student::withTrashed()->where('school_id', $school->id)->where('last_name', $last)->where('first_name', $first)->whereDate('date_of_birth', $dob)->first();
                if ($existing) {
                    $code = $existing->student_code;
                } elseif ($code === '' || isset($usedCodes[$code]) || Student::withTrashed()->where('school_id', $school->id)->where('student_code', $code)->exists()) {
                    // 2) empty or duplicate ID (Excel allowed it, the database does not) → new ID
                    $old = $code;
                    $code = Student::nextCode($school->id);
                    if ($old !== '') {
                        $this->warn("⚠ អត្តលេខ $old ស្ទួន → $full ទទួលបានអត្តលេខថ្មី $code");
                    }
                }
                $usedCodes[$code] = true;
                $student = Student::withTrashed()->updateOrCreate(['school_id' => $school->id, 'student_code' => $code], [
                    'last_name' => $last, 'first_name' => $first, 'gender' => $this->v($s, "F$r") === 'ស្រី' ? 'ស្រី' : 'ប្រុស',
                    'date_of_birth' => $dob, 'previous_school' => $this->v($s, "O$r") ?: $this->v($s, "N$r"),
                    'birth_village' => $this->v($s, "Y$r"), 'birth_commune' => $this->v($s, "Z$r"), 'birth_district' => $this->v($s, "AA$r"), 'birth_province' => $this->v($s, "AB$r"),
                    'current_village' => $this->v($s, "BT$r") ?: $this->v($s, "Y$r"), 'current_commune' => $this->v($s, "BU$r") ?: $this->v($s, "Z$r"),
                    'current_district' => $this->v($s, "BV$r") ?: $this->v($s, "AA$r"), 'current_province' => $this->v($s, "BW$r") ?: $this->v($s, "AB$r"),
                    'father_name' => $this->v($s, "AI$r"), 'father_job' => $this->v($s, "AJ$r"), 'father_phone' => $this->v($s, "AK$r"),
                    'mother_name' => $this->v($s, "AL$r"), 'mother_job' => $this->v($s, "AM$r"), 'mother_phone' => $this->v($s, "AN$r"),
                    'guardian_name' => $this->v($s, "AP$r"), 'guardian_job' => $this->v($s, "AQ$r"), 'guardian_phone' => $this->v($s, "AR$r"),
                    'height_cm' => is_numeric($this->v($s, "BY$r")) ? $this->v($s, "BY$r") : null, 'weight_kg' => is_numeric($this->v($s, "BZ$r")) ? $this->v($s, "BZ$r") : null,
                    'status' => 'active', 'deleted_at' => null,
                ]);
                $type = (string) $this->v($s, "L$r");
                $e = Enrollment::updateOrCreate(['student_id' => $student->id, 'academic_year_id' => $year->id], [
                    'classroom_id' => $classroom->id, 'status' => 'studying',
                    'student_type' => str_contains($type, 'ត្រួត') ? 'repeat' : (str_contains($type, 'ថ្មី') ? 'new' : 'old'),
                ]);
                $byName[$full] = $e->id;
            }
            $this->line('✓ សិស្ស: '.count($byName).' នាក់');

            // Scores
            $n = 0;
            $put = function (Worksheet $ws, int $firstRow, array $map, string $type, string $period) use ($byName, &$n) {
                for ($r = $firstRow; $r < $firstRow + 80; $r++) {
                    $eid = $byName[trim((string) $this->v($ws, "C$r"))] ?? null;
                    if (! $eid) {
                        continue;
                    }
                    foreach ($map as $col => $sid) {
                        $val = $this->v($ws, [$col, $r]);
                        if (is_numeric($val)) {
                            Score::updateOrCreate(['enrollment_id' => $eid, 'subject_id' => $sid, 'period_type' => $type, 'period' => $period], ['score' => $val]);
                            $n++;
                        }
                    }
                }
            };
            foreach (self::MONTH_SHEETS as $m) {
                if ($ws = $book->getSheetByName("ស្រង់ពិន្ទុខែ($m)\$")) {
                    $put($ws, 5, $monthlyMap, 'month', $m);
                }
            }
            foreach (['1', '2'] as $sem) {
                if ($ws = $book->getSheetByName("ស្រង់ពិន្ទុឆមាស($sem)\$")) {
                    $put($ws, 4, $semesterMap, 'semester', $sem);
                }
            }
            $this->line("✓ ពិន្ទុ: $n");

            // Attendance + holidays
            $a = 0;
            foreach (['11', '12', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10'] as $m) {
                $ws = $book->getSheetByName("ស្រង់អវត្តមានខែ($m)\$");
                if (! $ws) {
                    continue;
                }
                $calYear = (int) $this->v($ws, 'N1') ?: $year->yearOfMonth((int) $m);
                $days = cal_days_in_month(CAL_GREGORIAN, (int) $m, $calYear);
                for ($d = 1; $d <= $days; $d++) {
                    $col = 4 + $d;
                    $date = sprintf('%04d-%02d-%02d', $calYear, (int) $m, $d);
                    if ($this->v($ws, [$col, 3]) === 'ឈប់') {
                        Holiday::updateOrCreate(['school_id' => $school->id, 'date' => $date], ['name' => 'ឈប់']);
                    }
                    for ($r = 8; $r < 88; $r++) {
                        $code = strtoupper(trim((string) $this->v($ws, [$col, $r])));
                        $eid = $byName[trim((string) $this->v($ws, "C$r"))] ?? null;
                        if ($eid && in_array($code, ['P', 'A', 'L', 'P.P', 'A.A', 'P.A', 'A.P'], true)) {
                            Attendance::updateOrCreate(['enrollment_id' => $eid, 'date' => $date], ['code' => $code]);
                            $a++;
                        }
                    }
                }
            }
            $this->line("✓ អវត្តមាន: $a");
        });

        $this->info('រួចរាល់!');

        return self::SUCCESS;
    }

    /** Cell value; for formula cells return Excel's last calculated value. */
    private function v(Worksheet $ws, $ref)
    {
        $cell = is_array($ref) ? $ws->getCell([$ref[0], $ref[1]]) : $ws->getCell($ref);
        $val = $cell->getValue();
        if (is_string($val) && str_starts_with($val, '=')) {
            $val = $cell->getOldCalculatedValue();
        }
        if ($val instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
            $val = $val->getPlainText();
        }

        return is_string($val) ? trim($val) : $val;
    }

    private function latinDigits(?string $s): string
    {
        return preg_replace('/\D/', '', strtr((string) $s, ['០' => '0', '១' => '1', '២' => '2', '៣' => '3', '៤' => '4', '៥' => '5', '៦' => '6', '៧' => '7', '៨' => '8', '៩' => '9']));
    }
}

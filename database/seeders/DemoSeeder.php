<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Holiday;
use App\Models\School;
use App\Models\Score;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * ទិន្នន័យសាកល្បង (ឈ្មោះប្រឌិតទាំងអស់) — for the public demo/test site.
 * php artisan migrate:fresh --seed --seeder=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'Demo@2026';

    public function run(): void
    {
        mt_srand(2026);
        $this->call(DatabaseSeeder::class);
        $school = School::where('code', 'PREYAR')->first();
        $school->update(['name' => 'សាលាបឋមសិក្សាគំរូ (សាកល្បង)', 'principal_name' => 'សុខ សុភា']);
        User::where('username', 'superadmin')->update(['password' => bcrypt(self::PASSWORD)]);
        User::where('username', 'principal')->update(['password' => bcrypt(self::PASSWORD), 'name' => 'សុខ សុភា']);
        $year = AcademicYear::where('school_id', $school->id)->first();

        $lastNames = ['សុខ', 'ចាន់', 'កែវ', 'ហេង', 'លី', 'ម៉ៅ', 'សួន', 'ឈឹម', 'ពៅ', 'នួន', 'ស៊ុន', 'យឹម', 'វង្ស', 'ទេព', 'ខៀវ', 'អ៊ុក'];
        $boy = ['ដារា', 'វិសាល', 'រតនា', 'បញ្ញា', 'សុភ័ក្រ', 'វណ្ណៈ', 'ពិសិដ្ឋ', 'មករា', 'សំណាង', 'ចំរើន', 'វីរៈ', 'ពន្លក'];
        $girl = ['ស្រីនាង', 'សុភា', 'ចន្ទ្រា', 'ម៉ាលីស', 'ស្រីពៅ', 'នីតា', 'សុខា', 'រស្មី', 'ធីតា', 'ច័ន្ទមុនី', 'ពិសី', 'ស្រីលក្ខណ៍'];
        $villages = ['ព្រៃអារ', 'ត្រពាំងរាំង', 'អង្គញ់', 'ត្រាំគល់'];

        $monthly = Subject::where('school_id', $school->id)->where('usage', 'monthly')->get();
        $semester = Subject::where('school_id', $school->id)->where('usage', 'semester')->get();
        $code = 5001;

        foreach ([5 => ['ចាន់ ធីតា', 'ស្រី', 'teacher5'], 6 => ['កែវ សំណាង', 'ប្រុស', 'teacher6']] as $grade => [$tname, $tg, $uname]) {
            $user = User::create(['name' => $tname, 'username' => $uname, 'password' => self::PASSWORD, 'role' => 'teacher', 'status' => 'active', 'school_id' => $school->id]);
            $teacher = Teacher::create(['school_id' => $school->id, 'user_id' => $user->id, 'teacher_code' => 'T00'.$grade, 'full_name' => $tname, 'gender' => $tg, 'position' => 'គ្រូបង្រៀន', 'qualification' => 'បរិញ្ញាបត្រ', 'employment_type' => 'ក្របខ័ណ្ឌ']);
            $class = Classroom::create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'grade_level' => $grade, 'section' => 'ក', 'room_name' => 'បន្ទប់ '.$grade, 'homeroom_teacher_id' => $teacher->id]);

            $enrollments = [];
            for ($i = 0; $i < 24; $i++) {
                $female = $i % 2 === 1;
                $s = Student::create([
                    'school_id' => $school->id, 'student_code' => (string) $code++,
                    'last_name' => $lastNames[mt_rand(0, count($lastNames) - 1)],
                    'first_name' => ($female ? $girl : $boy)[mt_rand(0, 11)].($i >= 12 ? ' '.chr(65 + $i % 6) : ''),
                    'gender' => $female ? 'ស្រី' : 'ប្រុស',
                    'date_of_birth' => sprintf('%d-%02d-%02d', 2025 - 6 - $grade - mt_rand(0, 1), mt_rand(1, 12), mt_rand(1, 28)),
                    'birth_village' => $v = $villages[mt_rand(0, 3)], 'birth_commune' => 'ខ្វាវ', 'birth_district' => 'សំរោង', 'birth_province' => 'តាកែវ',
                    'current_village' => $v, 'current_commune' => 'ខ្វាវ', 'current_district' => 'សំរោង', 'current_province' => 'តាកែវ',
                    'father_name' => $lastNames[mt_rand(0, 15)].' '.$boy[mt_rand(0, 11)], 'father_job' => 'កសិករ',
                    'mother_name' => $lastNames[mt_rand(0, 15)].' '.$girl[mt_rand(0, 11)], 'mother_job' => 'កសិករ',
                    'previous_school' => 'សាលាបឋមសិក្សាគំរូ', 'status' => 'active', 'enrollment_date' => '2025-11-01',
                    'height_cm' => 115 + $grade * 4 + mt_rand(0, 10), 'weight_kg' => 20 + $grade * 2 + mt_rand(0, 8),
                ]);
                $enrollments[] = Enrollment::create(['student_id' => $s->id, 'academic_year_id' => $year->id, 'classroom_id' => $class->id, 'student_type' => $i === 5 ? 'repeat' : 'old']);
            }

            // Scores: each student has an "ability"; months Nov → Jun filled
            $rows = [];
            foreach ($enrollments as $e) {
                $ability = mt_rand(35, 92) / 10;
                foreach (['11', '12', '1', '2', '3', '4_5', '6'] as $m) {
                    foreach ($monthly as $sub) {
                        $rows[] = ['enrollment_id' => $e->id, 'subject_id' => $sub->id, 'period_type' => 'month', 'period' => $m, 'score' => $this->score($ability), 'created_at' => now(), 'updated_at' => now()];
                    }
                }
                foreach (['1', '2'] as $sem) {
                    foreach ($semester as $sub) {
                        $rows[] = ['enrollment_id' => $e->id, 'subject_id' => $sub->id, 'period_type' => 'semester', 'period' => $sem, 'score' => $this->score($ability - 0.5), 'created_at' => now(), 'updated_at' => now()];
                    }
                }
                // a few absences
                for ($k = 0; $k < mt_rand(0, 4); $k++) {
                    $d = sprintf('2026-%02d-%02d', mt_rand(1, 3), mt_rand(2, 27));
                    if (date('N', strtotime($d)) != 7) {
                        Attendance::updateOrCreate(['enrollment_id' => $e->id, 'date' => $d], ['code' => ['P', 'A', 'L'][mt_rand(0, 2)]]);
                    }
                }
            }
            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('scores')->insert($chunk);
            }
        }

        foreach (['2026-01-01' => 'ទិវាជ័យជម្នះលើរបបប្រល័យពូជសាសន៍', '2026-01-07' => 'ទិវាជ័យជម្នះលើរបបប្រល័យពូជសាសន៍', '2026-04-14' => 'បុណ្យចូលឆ្នាំខ្មែរ', '2026-04-15' => 'បុណ្យចូលឆ្នាំខ្មែរ', '2026-04-16' => 'បុណ្យចូលឆ្នាំខ្មែរ'] as $d => $n) {
            Holiday::updateOrCreate(['school_id' => $school->id, 'date' => $d], ['name' => $n]);
        }
        User::create(['name' => 'មាតាបិតា (សាកល្បង)', 'username' => 'viewer', 'password' => self::PASSWORD, 'role' => 'viewer', 'status' => 'active', 'school_id' => $school->id]);
    }

    private function score(float $ability): float
    {
        $v = $ability + mt_rand(-20, 20) / 10;

        return max(0, min(10, round($v * 2) / 2)); // nearest 0.5 like teachers write
    }
}

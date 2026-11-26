<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Setting;
use App\Models\Subject;
use App\Models\User;
use App\Services\Grading\ScoreCalculator;
use Illuminate\Database\Seeder;

/**
 * php artisan migrate --seed
 * Creates the Super Admin, one school, one academic year and the default
 * subjects from sheet បញ្ជីមុខវិជ្ជា (all editable later).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::firstOrCreate(['code' => 'PREYAR'], [
            'name' => 'សាលាបឋមសិក្សាព្រៃអារ',
            'office_name' => 'ការិយាល័យអប់រំនៃរដ្ឋបាលស្រុក សំរោង',
            'department_name' => 'មន្ទីរអប់រំ យុវជន និងកីឡា ខេត្តតាកែវ',
            'province' => 'តាកែវ', 'district' => 'សំរោង',
        ]);

        User::firstOrCreate(['username' => 'superadmin'], [
            'name' => 'Super Admin', 'password' => env('SUPERADMIN_PASSWORD', 'ChangeMe@2026'), 'role' => 'super_admin', 'status' => 'active',
        ]);
        User::firstOrCreate(['username' => 'principal'], [
            'name' => 'នាយកសាលា', 'password' => 'ChangeMe@2026', 'role' => 'school_admin', 'status' => 'active', 'school_id' => $school->id,
        ]);

        AcademicYear::firstOrCreate(['school_id' => $school->id, 'name' => '២០២៥-២០២៦'], [
            'start_date' => '2025-11-01', 'end_date' => '2026-10-31', 'is_current' => true,
            'semester1_months' => ['12', '1', '2'], 'semester2_months' => ['3', '4_5', '6'],
        ]);

        if (! Subject::where('school_id', $school->id)->exists()) {
            $monthly = [
                'ភាសាខ្មែរ' => ['សមត្ថភាពស្តាប់', 'សមត្ថភាពសរសេរ', 'សមត្ថភាពអាន', 'សមត្ថភាពនិយាយ'],
                'គណិតវិទ្យា' => ['ចំនួន', 'រង្វាស់រង្វាល់', 'ធរណីមាត្រ', 'ពីជគណិត', 'ស្ថិតិ'],
                'វិទ្យាសាស្ត្រ' => ['វិទ្យាសាស្ត្រ'], 'សិក្សាសង្គម' => ['សិក្សាសង្គម'],
                'កីឡា.សុខភាព' => ['គេហវិទ្យា-អប់រំសិល្បៈ', 'អប់រំកាយ-កីឡា', 'សុខភាព-អនាម័យ', 'អប់រំបំណិនជីវិត'],
                'ភាសាបរទេស' => ['ភាសាបរទេស'],
            ];
            $i = 0;
            foreach ($monthly as $group => $names) {
                foreach ($names as $n) {
                    Subject::create(['school_id' => $school->id, 'usage' => 'monthly', 'group_name' => $group, 'name' => $n, 'sort_order' => ++$i]);
                }
            }
            foreach (['អំណាន', 'ស្តាប់ និងនិយាយ', 'សរសេរតាមអាន', 'តែងសេចក្តី', 'គណិតវិទ្យា', 'វិទ្យាសាស្ត្រ', 'សិក្សាសង្គម', 'គេហវិទ្យា-អប់រំសិល្បៈ', 'អប់រំកាយ-សុខភាព', 'អប់រំបំណិនជីវិត', 'ភាសាបរទេស'] as $j => $n) {
                Subject::create(['school_id' => $school->id, 'usage' => 'semester', 'name' => $n, 'sort_order' => $j + 1]);
            }
        }

        foreach (['grade_scale_type' => 'latin', 'max_score' => 10, 'pass_mark' => 5, 'honor_count' => 5,
            'grade_scale_latin' => ScoreCalculator::defaultScale('latin'), 'grade_scale_khmer' => ScoreCalculator::defaultScale('khmer')] as $k => $v) {
            if (Setting::get($school->id, $k) === null) {
                Setting::put($school->id, $k, $v);
            }
        }
    }
}

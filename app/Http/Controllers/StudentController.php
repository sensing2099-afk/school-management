<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Services\SpreadsheetService;
use App\Support\Context;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    /** Search / filter / A-Z sort (sheet តម្រៀបឈ្មោះសិស្ស A-Z and បញ្ជីរាយនាមសិស្ស) */
    public function index(Request $request)
    {
        $query = $this->filteredQuery($request);
        $students = $query->paginate((int) $request->input('per_page', 50))->withQueryString();

        return view('students.index', ['students' => $students, 'classrooms' => Context::classrooms(), 'year' => $this->year()]);
    }

    public function create()
    {
        $student = new Student(['student_code' => Student::nextCode($this->schoolId()), 'status' => 'active', 'enrollment_date' => now()]);

        return view('students.form', ['student' => $student, 'classrooms' => Context::classrooms(), 'enrollment' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->guardDuplicate($data);
        $student = DB::transaction(function () use ($request, $data) {
            $student = Student::create($data + ['school_id' => $this->schoolId()]);
            $this->savePhoto($request, $student);
            $this->saveEnrollment($request, $student);

            return $student;
        });
        ActivityLog::record('student.create', "បញ្ចូលសិស្ស {$student->full_name} ({$student->student_code})");

        return redirect()->route('students.index')->with('ok', 'បានបញ្ចូលសិស្ស '.$student->full_name);
    }

    public function show(Student $student)
    {
        $this->ensureSameSchool($student);
        $student->load('enrollments.classroom', 'enrollments.academicYear', 'school');

        return view('students.profile', ['students' => collect([$student]), 'year' => $this->year()]);
    }

    /** Bulk profile printing (ប្រវត្តរូបសិស្ស Print) */
    public function printProfiles(Request $request)
    {
        $classroom = $this->classroom($request->classroom_id);
        $students = $classroom->activeEnrollments()->get()->pluck('student');

        return view('students.profile', ['students' => $students, 'year' => $classroom->academicYear, 'classroom' => $classroom]);
    }

    public function edit(Student $student)
    {
        $this->ensureSameSchool($student);
        $this->ensureTeacherOwns($student);

        return view('students.form', ['student' => $student, 'classrooms' => Context::classrooms(), 'enrollment' => $student->enrollmentFor($this->year()->id)]);
    }

    public function update(Request $request, Student $student)
    {
        $this->ensureSameSchool($student);
        $this->ensureTeacherOwns($student);
        $data = $this->validated($request, $student);
        $this->guardDuplicate($data, $student);
        DB::transaction(function () use ($request, $student, $data) {
            $student->update($data);
            $this->savePhoto($request, $student);
            $this->saveEnrollment($request, $student);
        });
        ActivityLog::record('student.update', "កែប្រែសិស្ស {$student->full_name}");

        return redirect()->route('students.index')->with('ok', 'បានរក្សាទុក');
    }

    /** Archive (soft delete). Scores & attendance are kept. */
    public function destroy(Student $student)
    {
        $this->ensureSameSchool($student);
        abort_if(auth()->user()->isTeacher(), 403);
        $student->update(['status' => 'archived']);
        $student->delete();
        ActivityLog::record('student.archive', "បណ្ណសារសិស្ស {$student->full_name}");

        return back()->with('ok', 'បានដាក់សិស្សក្នុងបណ្ណសារ');
    }

    public function restore(int $id)
    {
        $student = Student::onlyTrashed()->findOrFail($id);
        $this->ensureSameSchool($student);
        $student->restore();
        $student->update(['status' => 'active']);

        return back()->with('ok', 'បានស្ដារសិស្ស');
    }

    public function export(Request $request, SpreadsheetService $xls)
    {
        $rows = $this->filteredQuery($request)->get()->map(fn ($s) => [
            $s->student_code, $s->last_name, $s->first_name, $s->gender, $s->date_of_birth?->format('d-m-Y'), $s->age,
            $s->enrollments->first()?->classroom?->name, $s->birth_village, $s->birth_commune, $s->birth_district, $s->birth_province,
            $s->father_name, $s->father_job, $s->mother_name, $s->mother_job, $s->guardian_name, $s->guardian_phone ?: $s->father_phone, $s->previous_school,
        ])->all();

        return $xls->download('បញ្ជីរាយនាមសិស្ស.xlsx', 'បញ្ជីរាយនាមសិស្ស', SpreadsheetService::STUDENT_HEADERS, $rows);
    }

    public function importForm()
    {
        return view('students.import', ['classrooms' => Context::classrooms()]);
    }

    public function template(SpreadsheetService $xls)
    {
        return $xls->download('គំរូបញ្ចូលសិស្ស.xlsx', 'សិស្ស', SpreadsheetService::STUDENT_HEADERS, [[
            '1001', 'សុខ', 'ដារា', 'ប្រុស', '23-05-2014', '', '', 'ភូមិ', 'ឃុំ', 'ស្រុក', 'ខេត្ត', 'ឈ្មោះឪពុក', 'កសិករ', 'ឈ្មោះម្ដាយ', 'កសិករ', '', '012345678', 'សាលាចាស់',
        ]]);
    }

    /** Import from Excel; duplicates (same code, or same name + DOB) are skipped */
    public function import(Request $request, SpreadsheetService $xls)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:10240', 'classroom_id' => 'required|exists:classrooms,id']);
        $classroom = $this->classroom($request->classroom_id);
        $rows = $xls->read($request->file('file')->getRealPath());
        $added = $skipped = 0;
        $errors = [];
        DB::transaction(function () use ($rows, $classroom, &$added, &$skipped, &$errors) {
            foreach ($rows as $i => $r) {
                [$code, $last, $first, $gender, $dob] = array_pad(array_map(fn ($v) => trim((string) $v), $r), 5, '');
                if ($last === '' && $first === '') {
                    continue;
                }
                if (! in_array($gender, ['ប្រុស', 'ស្រី'], true)) {
                    $gender = in_array(mb_strtolower($gender), ['f', 'ស', 'female'], true) ? 'ស្រី' : 'ប្រុស';
                }
                $date = SpreadsheetService::parseDate($dob);
                $code = $code !== '' ? $code : Student::nextCode($classroom->school_id);
                $dupe = Student::withTrashed()->where('school_id', $classroom->school_id)
                    ->where(fn ($q) => $q->where('student_code', $code)->orWhere(fn ($w) => $w->where('last_name', $last)->where('first_name', $first)->whereDate('date_of_birth', $date)))
                    ->exists();
                if ($dupe) {
                    $skipped++;
                    $errors[] = 'ជួរ '.($i + 2).": $last $first មានរួចហើយ";

                    continue;
                }
                $s = Student::create([
                    'school_id' => $classroom->school_id, 'student_code' => $code, 'last_name' => $last, 'first_name' => $first, 'gender' => $gender, 'date_of_birth' => $date,
                    'birth_village' => $r[7] ?? null, 'birth_commune' => $r[8] ?? null, 'birth_district' => $r[9] ?? null, 'birth_province' => $r[10] ?? null,
                    'current_village' => $r[7] ?? null, 'current_commune' => $r[8] ?? null, 'current_district' => $r[9] ?? null, 'current_province' => $r[10] ?? null,
                    'father_name' => $r[11] ?? null, 'father_job' => $r[12] ?? null, 'mother_name' => $r[13] ?? null, 'mother_job' => $r[14] ?? null,
                    'guardian_name' => $r[15] ?? null, 'guardian_phone' => $r[16] ?? null, 'previous_school' => $r[17] ?? null,
                    'status' => 'active', 'enrollment_date' => now(),
                ]);
                Enrollment::create(['student_id' => $s->id, 'academic_year_id' => $classroom->academic_year_id, 'classroom_id' => $classroom->id, 'student_type' => 'new']);
                $added++;
            }
        });
        ActivityLog::record('student.import', "នាំចូលសិស្ស $added នាក់ ទៅ {$classroom->name}");

        return redirect()->route('students.index', ['classroom_id' => $classroom->id])
            ->with('ok', "បាននាំចូល $added នាក់ · រំលង $skipped នាក់ (ស្ទួន)")->with('import_errors', $errors);
    }

    private function filteredQuery(Request $request)
    {
        $year = $this->year();
        $q = Student::query()->where('students.school_id', $this->schoolId())
            ->leftJoin('enrollments', fn ($j) => $j->on('enrollments.student_id', '=', 'students.id')->where('enrollments.academic_year_id', $year->id))
            ->leftJoin('classrooms', 'classrooms.id', '=', 'enrollments.classroom_id')
            ->select('students.*', 'enrollments.classroom_id', 'classrooms.grade_level', 'classrooms.section', 'enrollments.status as enrollment_status');

        if ($request->boolean('archived')) {
            $q->onlyTrashed();
        }
        if (auth()->user()->isTeacher()) {
            $q->whereIn('enrollments.classroom_id', Context::classrooms()->pluck('id')->all() ?: [0]);
        }
        if ($request->filled('q')) {
            $term = $request->q;
            $q->where(fn ($w) => $w->where('students.last_name', 'like', "%$term%")->orWhere('students.first_name', 'like', "%$term%")
                ->orWhere(DB::raw("CONCAT(students.last_name, ' ', students.first_name)"), 'like', "%$term%")
                ->orWhere('students.student_code', 'like', "%$term%"));
        }
        foreach (['gender' => 'students.gender', 'classroom_id' => 'enrollments.classroom_id', 'grade' => 'classrooms.grade_level', 'status' => 'students.status'] as $param => $col) {
            if ($request->filled($param)) {
                $q->where($col, $request->input($param));
            }
        }
        if ($request->input('enrolled') === 'no') {
            $q->whereNull('enrollments.id');
        }
        $sort = $request->input('sort', 'name');
        match ($sort) {
            'code' => $q->orderBy('students.student_code'),
            'dob' => $q->orderBy('students.date_of_birth'),
            'class' => $q->orderBy('classrooms.grade_level')->orderBy('classrooms.section')->orderBy('students.last_name'),
            default => $q->orderBy('students.last_name')->orderBy('students.first_name'),
        };

        return $q->with(['enrollments' => fn ($e) => $e->where('academic_year_id', $year->id)->with('classroom')]);
    }

    /** Prevent duplicates: same code, or same full name + date of birth */
    private function guardDuplicate(array $data, ?Student $ignore = null): void
    {
        $dupe = Student::withTrashed()->where('school_id', $this->schoolId())
            ->when($ignore, fn ($q) => $q->where('id', '!=', $ignore->id))
            ->where('last_name', $data['last_name'])->where('first_name', $data['first_name'])
            ->when($data['date_of_birth'] ?? null, fn ($q, $d) => $q->whereDate('date_of_birth', $d), fn ($q) => $q->whereNull('date_of_birth'))->first();
        if ($dupe) {
            throw \Illuminate\Validation\ValidationException::withMessages(['first_name' => "សិស្សឈ្មោះ និងថ្ងៃកំណើតនេះមានរួចហើយ (អត្តលេខ {$dupe->student_code})"]);
        }
    }

    private function ensureTeacherOwns(Student $student): void
    {
        if (! auth()->user()->isTeacher()) {
            return;
        }
        $e = $student->enrollmentFor($this->year()->id);
        abort_unless($e && Context::classrooms()->pluck('id')->contains($e->classroom_id), 403);
    }

    private function savePhoto(Request $request, Student $student): void
    {
        if ($request->hasFile('photo_file')) {
            $student->update(['photo' => $request->file('photo_file')->store('students', 'public')]);
        }
    }

    private function saveEnrollment(Request $request, Student $student): void
    {
        if (! $request->filled('classroom_id')) {
            return;
        }
        $classroom = $this->classroom($request->classroom_id);
        Enrollment::updateOrCreate(
            ['student_id' => $student->id, 'academic_year_id' => $classroom->academic_year_id],
            ['classroom_id' => $classroom->id, 'student_type' => $request->input('student_type', 'old'), 'status' => $request->input('enrollment_status', 'studying')],
        );
    }

    private function validated(Request $request, ?Student $s = null): array
    {
        $data = $request->validate([
            'student_code' => ['required', 'max:50', Rule::unique('students')->where('school_id', $this->schoolId())->ignore($s?->id)],
            'last_name' => 'required|string|max:100', 'first_name' => 'required|string|max:100', 'latin_name' => 'nullable|string|max:150',
            'gender' => 'required|in:ប្រុស,ស្រី', 'date_of_birth' => 'nullable|date|before:today',
            'birth_village' => 'nullable|string|max:150', 'birth_commune' => 'nullable|string|max:150', 'birth_district' => 'nullable|string|max:150', 'birth_province' => 'nullable|string|max:150',
            'current_village' => 'nullable|string|max:150', 'current_commune' => 'nullable|string|max:150', 'current_district' => 'nullable|string|max:150', 'current_province' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:50',
            'father_name' => 'nullable|string|max:150', 'father_job' => 'nullable|string|max:150', 'father_phone' => 'nullable|string|max:50',
            'mother_name' => 'nullable|string|max:150', 'mother_job' => 'nullable|string|max:150', 'mother_phone' => 'nullable|string|max:50',
            'guardian_name' => 'nullable|string|max:150', 'guardian_job' => 'nullable|string|max:150', 'guardian_phone' => 'nullable|string|max:50', 'guardian_address' => 'nullable|string|max:255',
            'previous_school' => 'nullable|string|max:255', 'ethnic_minority' => 'nullable|string|max:100', 'disability' => 'nullable|string|max:150',
            'height_cm' => 'nullable|numeric|between:30,250', 'weight_kg' => 'nullable|numeric|between:5,200',
            'enrollment_date' => 'nullable|date', 'status' => 'required|in:'.implode(',', array_keys(Student::STATUSES)), 'notes' => 'nullable|string|max:2000',
            'photo_file' => 'nullable|image|max:3072',
            'classroom_id' => 'nullable|exists:classrooms,id', 'student_type' => 'nullable|in:new,old,repeat,transfer_in',
        ]);
        $data['is_orphan'] = $request->boolean('is_orphan');
        $data['has_poor_card'] = $request->boolean('has_poor_card');
        unset($data['photo_file'], $data['classroom_id'], $data['student_type']);

        return $data;
    }
}

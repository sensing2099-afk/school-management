<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\AcademicYear;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\ResultService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClassroomController extends Controller
{
    public function index()
    {
        $year = $this->year();
        $classrooms = Classroom::with('homeroomTeacher')->withCount(['enrollments as students_count' => fn ($q) => $q->where('status', 'studying')])
            ->where('academic_year_id', $year->id)->orderBy('grade_level')->orderBy('section')->get();
        $teachers = Teacher::where('school_id', $this->schoolId())->where('employment_status', 'active')->orderBy('full_name')->get();

        return view('classrooms.index', compact('classrooms', 'teachers', 'year'));
    }

    public function store(Request $request)
    {
        $year = $this->year();
        $data = $this->validated($request, $year);
        $c = Classroom::create($data + ['school_id' => $this->schoolId(), 'academic_year_id' => $year->id]);
        ActivityLog::record('classroom.create', "បង្កើត {$c->name}");

        return back()->with('ok', 'បានបង្កើតថ្នាក់');
    }

    public function update(Request $request, Classroom $classroom)
    {
        $this->ensureSameSchool($classroom);
        $classroom->update($this->validated($request, $classroom->academicYear, $classroom));

        return back()->with('ok', 'បានរក្សាទុក');
    }

    public function destroy(Classroom $classroom)
    {
        $this->ensureSameSchool($classroom);
        abort_if($classroom->enrollments()->exists(), 422, 'ថ្នាក់នេះមានសិស្ស មិនអាចលុបបានទេ');
        $classroom->delete();

        return back()->with('ok', 'បានលុប');
    }

    /** Assign subject teachers to a classroom */
    public function subjects(Classroom $classroom)
    {
        $this->ensureSameSchool($classroom);
        $subjects = Subject::where('school_id', $classroom->school_id)->where('is_active', true)->orderBy('usage')->orderBy('sort_order')->get();
        $teachers = Teacher::where('school_id', $classroom->school_id)->where('employment_status', 'active')->orderBy('full_name')->get();
        $assigned = DB::table('classroom_subject_teacher')->where('classroom_id', $classroom->id)->pluck('teacher_id', 'subject_id');

        return view('classrooms.subjects', compact('classroom', 'subjects', 'teachers', 'assigned'));
    }

    public function saveSubjects(Request $request, Classroom $classroom)
    {
        $this->ensureSameSchool($classroom);
        DB::transaction(function () use ($request, $classroom) {
            DB::table('classroom_subject_teacher')->where('classroom_id', $classroom->id)->delete();
            foreach ((array) $request->input('teacher', []) as $subjectId => $teacherId) {
                if ($teacherId) {
                    DB::table('classroom_subject_teacher')->insert(['classroom_id' => $classroom->id, 'subject_id' => (int) $subjectId, 'teacher_id' => (int) $teacherId]);
                }
            }
        });

        return back()->with('ok', 'បានកំណត់គ្រូតាមមុខវិជ្ជា');
    }

    /**
     * ដំណើរការឡើងថ្នាក់ / ត្រួតថ្នាក់
     * Uses the annual result: passed → next grade, failed → same grade (repeat).
     * Creates NEW enrollments in the target year; the old year stays untouched.
     */
    public function promoteForm(Classroom $classroom, ResultService $svc)
    {
        $this->ensureSameSchool($classroom);
        $annual = $svc->annualSheet($classroom);
        $targetYears = AcademicYear::where('school_id', $classroom->school_id)->where('id', '!=', $classroom->academic_year_id)->orderByDesc('start_date')->get();
        $targetClasses = Classroom::whereIn('academic_year_id', $targetYears->pluck('id'))->orderBy('grade_level')->orderBy('section')->get()->groupBy('academic_year_id');

        return view('classrooms.promote', compact('classroom', 'annual', 'targetYears', 'targetClasses'));
    }

    public function promote(Request $request, Classroom $classroom)
    {
        $this->ensureSameSchool($classroom);
        $data = $request->validate([
            'target_year_id' => 'required|exists:academic_years,id',
            'decision' => 'array', 'decision.*' => 'in:promoted,repeat,skip',
            'pass_class' => 'nullable|exists:classrooms,id', 'repeat_class' => 'nullable|exists:classrooms,id',
        ]);
        $done = 0;
        DB::transaction(function () use ($data, $classroom, &$done) {
            foreach ($data['decision'] ?? [] as $enrollmentId => $decision) {
                $e = Enrollment::where('classroom_id', $classroom->id)->find($enrollmentId);
                if (! $e || $decision === 'skip') {
                    continue;
                }
                $target = $decision === 'promoted' ? ($data['pass_class'] ?? null) : ($data['repeat_class'] ?? null);
                if (! $target) {
                    continue;
                }
                $e->update(['final_result' => $decision]);
                if ($classroom->grade_level == 6 && $decision === 'promoted') {
                    $e->student->update(['status' => 'graduated']);
                }
                Enrollment::updateOrCreate(
                    ['student_id' => $e->student_id, 'academic_year_id' => $data['target_year_id']],
                    ['classroom_id' => $target, 'student_type' => $decision === 'repeat' ? 'repeat' : 'old', 'status' => 'studying'],
                );
                $done++;
            }
        });
        ActivityLog::record('classroom.promote', "ឡើងថ្នាក់/ត្រួតថ្នាក់ {$classroom->name}: $done នាក់");

        return redirect()->route('classrooms.index')->with('ok', "បានដំណើរការសិស្ស $done នាក់");
    }

    private function validated(Request $request, $year, ?Classroom $c = null): array
    {
        return $request->validate([
            'grade_level' => 'required|integer|between:1,6',
            'section' => ['required', 'string', 'max:20', Rule::unique('classrooms')->where('academic_year_id', $year->id)->where('grade_level', $request->grade_level)->ignore($c?->id)],
            'room_name' => 'nullable|string|max:100',
            'homeroom_teacher_id' => 'nullable|exists:teachers,id',
            'sessions_per_day' => 'required|in:1,2',
        ]);
    }
}

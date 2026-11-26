<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $q = Teacher::with('user', 'homeroomClassrooms')->where('school_id', $this->schoolId())->orderBy('full_name');
        if ($request->filled('q')) {
            $q->where('full_name', 'like', "%{$request->q}%");
        }

        return view('teachers.index', ['teachers' => $q->get()]);
    }

    public function create()
    {
        return view('teachers.form', ['teacher' => new Teacher(['employment_status' => 'active', 'teacher_code' => $this->nextCode()])]);
    }

    public function store(Request $request)
    {
        DB::transaction(function () use ($request) {
            $data = $this->validated($request);
            $data['school_id'] = $this->schoolId();
            $teacher = Teacher::create($data);
            $this->syncAccount($request, $teacher);
            ActivityLog::record('teacher.create', "បញ្ចូលគ្រូ {$teacher->full_name}");
        });

        return redirect()->route('teachers.index')->with('ok', 'បានបញ្ចូលព័ត៌មានគ្រូ');
    }

    public function edit(Teacher $teacher)
    {
        $this->ensureSameSchool($teacher);

        return view('teachers.form', compact('teacher'));
    }

    public function update(Request $request, Teacher $teacher)
    {
        $this->ensureSameSchool($teacher);
        DB::transaction(function () use ($request, $teacher) {
            $teacher->update($this->validated($request, $teacher));
            $this->syncAccount($request, $teacher);
        });
        ActivityLog::record('teacher.update', "កែប្រែព័ត៌មានគ្រូ {$teacher->full_name}");

        return redirect()->route('teachers.index')->with('ok', 'បានរក្សាទុក');
    }

    public function destroy(Teacher $teacher)
    {
        $this->ensureSameSchool($teacher);
        $teacher->update(['employment_status' => 'inactive']);
        $teacher->user?->update(['status' => 'inactive']);

        return back()->with('ok', 'បានបិទគ្រូនេះ (ទិន្នន័យចាស់នៅដដែល)');
    }

    /** Optional: create / update the login account of this teacher */
    private function syncAccount(Request $request, Teacher $teacher): void
    {
        if (! $request->filled('account_username')) {
            return;
        }
        $request->validate([
            'account_username' => ['alpha_dash', Rule::unique('users', 'username')->ignore($teacher->user_id)],
            'account_password' => [$teacher->user_id ? 'nullable' : 'required', 'nullable', 'min:8'],
        ]);
        $attrs = ['name' => $teacher->full_name, 'username' => $request->account_username, 'phone' => $teacher->phone, 'school_id' => $teacher->school_id, 'role' => 'teacher'];
        if ($request->filled('account_password')) {
            $attrs['password'] = $request->account_password;
        }
        if ($teacher->user) {
            $teacher->user->update($attrs);
        } else {
            $teacher->update(['user_id' => User::create($attrs + ['status' => 'active'])->id]);
        }
    }

    private function nextCode(): string
    {
        return 'T'.str_pad((string) (Teacher::where('school_id', $this->schoolId())->count() + 1), 3, '0', STR_PAD_LEFT);
    }

    private function validated(Request $request, ?Teacher $t = null): array
    {
        return $request->validate([
            'teacher_code' => ['required', 'max:50', Rule::unique('teachers')->where('school_id', $this->schoolId())->ignore($t?->id)],
            'full_name' => 'required|string|max:255', 'gender' => 'required|in:ប្រុស,ស្រី',
            'date_of_birth' => 'nullable|date', 'phone' => 'nullable|string|max:50', 'address' => 'nullable|string|max:255',
            'qualification' => 'nullable|string|max:255', 'position' => 'nullable|string|max:255',
            'employment_type' => 'nullable|string|max:100', 'employment_status' => 'required|in:active,inactive,leave',
        ]);
    }
}

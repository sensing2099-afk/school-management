<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\School;
use App\Support\Context;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SchoolController extends Controller
{
    /** Super Admin: list of all schools */
    public function index()
    {
        $schools = School::withCount(['students', 'teachers', 'users'])->orderBy('name')->get();

        return view('schools.index', compact('schools'));
    }

    public function create()
    {
        return view('schools.form', ['school' => new School]);
    }

    public function store(Request $request)
    {
        $school = School::create($this->validated($request));
        $this->saveLogo($request, $school);
        ActivityLog::record('school.create', "បង្កើតសាលា {$school->name}");

        return redirect()->route('schools.index')->with('ok', 'បានបង្កើតសាលា');
    }

    public function edit(School $school)
    {
        $this->ensureSameSchool((object) ['school_id' => $school->id]);

        return view('schools.form', compact('school'));
    }

    public function update(Request $request, School $school)
    {
        $this->ensureSameSchool((object) ['school_id' => $school->id]);
        $data = $this->validated($request, $school);
        if (! $request->user()->isSuperAdmin()) {
            unset($data['status'], $data['code']);
        }
        $school->update($data);
        $this->saveLogo($request, $school);
        ActivityLog::record('school.update', "កែប្រែព័ត៌មានសាលា {$school->name}");

        return back()->with('ok', 'បានរក្សាទុកព័ត៌មានសាលា');
    }

    public function destroy(School $school)
    {
        $name = $school->name;
        $school->delete();
        ActivityLog::record('school.delete', "លុបសាលា $name");

        return redirect()->route('schools.index')->with('ok', 'បានលុបសាលា');
    }

    /** School admin: own profile */
    public function profile()
    {
        return redirect()->route('schools.edit', Context::schoolId());
    }

    private function validated(Request $request, ?School $school = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:50', Rule::unique('schools')->ignore($school?->id)],
            'department_name' => 'nullable|string|max:255', 'office_name' => 'nullable|string|max:255',
            'province' => 'nullable|string|max:255', 'district' => 'nullable|string|max:255',
            'commune' => 'nullable|string|max:255', 'village' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255', 'phone' => 'nullable|string|max:50',
            'principal_name' => 'nullable|string|max:255', 'principal_title' => 'nullable|string|max:100',
            'status' => 'nullable|in:active,suspended',
            'logo_file' => 'nullable|image|max:2048',
        ]);
    }

    private function saveLogo(Request $request, School $school): void
    {
        if ($request->hasFile('logo_file')) {
            $school->update(['logo' => $request->file('logo_file')->store('logos', 'public')]);
        }
    }
}

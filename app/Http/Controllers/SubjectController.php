<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Subject;
use Illuminate\Http\Request;

/** បញ្ជីមុខវិជ្ជា — fully configurable, nothing is hard-coded */
class SubjectController extends Controller
{
    public function index()
    {
        $subjects = Subject::where('school_id', $this->schoolId())->orderBy('usage')->orderBy('sort_order')->get()->groupBy('usage');

        return view('subjects.index', compact('subjects'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['school_id'] = $this->schoolId();
        $data['sort_order'] ??= (Subject::where('school_id', $data['school_id'])->where('usage', $data['usage'])->max('sort_order') + 1);
        Subject::create($data);
        ActivityLog::record('subject.create', "បន្ថែមមុខវិជ្ជា {$data['name']}");

        return back()->with('ok', 'បានបន្ថែមមុខវិជ្ជា');
    }

    public function update(Request $request, Subject $subject)
    {
        $this->ensureSameSchool($subject);
        $subject->update($this->validated($request));

        return back()->with('ok', 'បានរក្សាទុក');
    }

    public function destroy(Subject $subject)
    {
        $this->ensureSameSchool($subject);
        if (\App\Models\Score::where('subject_id', $subject->id)->exists()) {
            $subject->update(['is_active' => false]);

            return back()->with('ok', 'មុខវិជ្ជានេះមានពិន្ទុរួចហើយ ដូច្នេះបានបិទ (មិនលុប)');
        }
        $subject->delete();

        return back()->with('ok', 'បានលុប');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'usage' => 'required|in:monthly,semester',
            'group_name' => 'nullable|string|max:100',
            'name' => 'required|string|max:150',
            'max_score' => 'required|numeric|min:1|max:1000',
            'coefficient' => 'required|numeric|min:0|max:100',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}

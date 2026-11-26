<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\TeachingPlan;
use App\Support\Context;
use Illuminate\Http\Request;

/** ផែនការបង្រៀន (១ឆ្នាំ ៣ឆ្នាំ ត្រីមាស ខែ សិស្សម្នាក់ៗ) */
class TeachingPlanController extends Controller
{
    public function index(Request $request)
    {
        $q = TeachingPlan::with('user', 'classroom')->where('school_id', $this->schoolId())->latest();
        if (auth()->user()->isTeacher()) {
            $q->where('user_id', auth()->id());
        }
        if ($request->filled('type')) {
            $q->where('plan_type', $request->type);
        }

        return view('plans.index', ['plans' => $q->paginate(30)->withQueryString()]);
    }

    public function create(Request $request)
    {
        return view('plans.form', ['plan' => new TeachingPlan(['plan_type' => $request->input('type', 'one_year'), 'status' => 'draft']), 'classrooms' => Context::classrooms()]);
    }

    public function store(Request $request)
    {
        $plan = TeachingPlan::create($this->validated($request) + ['school_id' => $this->schoolId(), 'user_id' => auth()->id(), 'academic_year_id' => $this->year()->id]);
        ActivityLog::record('plan.create', "បង្កើតផែនការ {$plan->title}");

        return redirect()->route('plans.show', $plan)->with('ok', 'បានរក្សាទុក');
    }

    public function show(TeachingPlan $plan)
    {
        $this->authorizePlan($plan);

        return view('plans.show', compact('plan'));
    }

    public function edit(TeachingPlan $plan)
    {
        $this->authorizePlan($plan, true);

        return view('plans.form', ['plan' => $plan, 'classrooms' => Context::classrooms()]);
    }

    public function update(Request $request, TeachingPlan $plan)
    {
        $this->authorizePlan($plan, true);
        $data = $this->validated($request);
        if ($data['status'] === 'approved' && ! auth()->user()->hasRole('super_admin', 'school_admin')) {
            $data['status'] = $plan->status;
        }
        $plan->update($data);

        return redirect()->route('plans.show', $plan)->with('ok', 'បានរក្សាទុក');
    }

    public function destroy(TeachingPlan $plan)
    {
        $this->authorizePlan($plan, true);
        $plan->delete();

        return redirect()->route('plans.index')->with('ok', 'បានលុប');
    }

    private function authorizePlan(TeachingPlan $plan, bool $write = false): void
    {
        $this->ensureSameSchool($plan);
        $u = auth()->user();
        if ($u->isTeacher()) {
            abort_unless($plan->user_id === $u->id, 403);
        }
        abort_if($write && $u->role === 'viewer', 403);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'plan_type' => 'required|in:'.implode(',', array_keys(TeachingPlan::TYPES)),
            'title' => 'required|string|max:255', 'period_label' => 'nullable|string|max:100',
            'classroom_id' => 'nullable|exists:classrooms,id', 'content' => 'nullable|string|max:200000',
            'status' => 'required|in:draft,submitted,approved',
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Services\ResultService;
use Illuminate\Http\Request;

class AcademicYearController extends Controller
{
    public function index()
    {
        $years = AcademicYear::where('school_id', $this->schoolId())->withCount('enrollments')->orderByDesc('start_date')->get();

        return view('years.index', ['years' => $years, 'months' => ResultService::MONTHS]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['school_id'] = $this->schoolId();
        $year = AcademicYear::create($data);
        if ($request->boolean('is_current') || AcademicYear::where('school_id', $year->school_id)->count() === 1) {
            $this->makeCurrent($year);
        }
        ActivityLog::record('year.create', "បង្កើតឆ្នាំសិក្សា {$year->name}");

        return back()->with('ok', 'បានបង្កើតឆ្នាំសិក្សា');
    }

    public function update(Request $request, AcademicYear $year)
    {
        $this->ensureSameSchool($year);
        $year->update($this->validated($request, $year));
        if ($request->boolean('is_current')) {
            $this->makeCurrent($year);
        }
        ActivityLog::record('year.update', "កែប្រែឆ្នាំសិក្សា {$year->name}");

        return back()->with('ok', 'បានរក្សាទុក');
    }

    public function archive(AcademicYear $year)
    {
        $this->ensureSameSchool($year);
        $year->update(['is_archived' => ! $year->is_archived, 'is_current' => $year->is_archived ? $year->is_current : false]);
        ActivityLog::record('year.archive', "បណ្ណសារឆ្នាំសិក្សា {$year->name}");

        return back()->with('ok', $year->is_archived ? 'បានដាក់ក្នុងបណ្ណសារ (អានបានតែប៉ុណ្ណោះ)' : 'បានបើកឡើងវិញ');
    }

    public function destroy(AcademicYear $year)
    {
        $this->ensureSameSchool($year);
        abort_if($year->enrollments()->exists(), 422, 'ឆ្នាំសិក្សានេះមានសិស្សរួចហើយ មិនអាចលុបបានទេ។ សូមដាក់ក្នុងបណ្ណសារជំនួសវិញ។');
        $year->delete();

        return back()->with('ok', 'បានលុប');
    }

    private function makeCurrent(AcademicYear $year): void
    {
        AcademicYear::where('school_id', $year->school_id)->update(['is_current' => false]);
        $year->update(['is_current' => true, 'is_archived' => false]);
        session(['year_id' => $year->id]);
    }

    private function validated(Request $request, ?AcademicYear $year = null): array
    {
        $months = array_keys(ResultService::MONTHS);

        return $request->validate([
            'name' => 'required|string|max:50',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'semester1_months' => 'nullable|array', 'semester1_months.*' => 'in:'.implode(',', $months),
            'semester2_months' => 'nullable|array', 'semester2_months.*' => 'in:'.implode(',', $months),
        ]);
    }
}

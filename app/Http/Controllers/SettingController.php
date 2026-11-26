<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Holiday;
use App\Models\Setting;
use App\Services\Grading\ScoreCalculator;
use App\Services\ResultService;
use Illuminate\Http\Request;

/** ការកំណត់និទ្ទេស ពិន្ទុជាប់ និងថ្ងៃឈប់សម្រាក */
class SettingController extends Controller
{
    public function index()
    {
        $sid = $this->schoolId();
        $cfg = ResultService::gradingConfig($sid);
        $scales = [
            'latin' => Setting::get($sid, 'grade_scale_latin') ?: ScoreCalculator::defaultScale('latin', $cfg['max']),
            'khmer' => Setting::get($sid, 'grade_scale_khmer') ?: ScoreCalculator::defaultScale('khmer', $cfg['max']),
        ];
        $holidays = Holiday::where('school_id', $sid)->orderBy('date')->get();

        return view('settings.index', compact('cfg', 'scales', 'holidays'));
    }

    public function update(Request $request)
    {
        $sid = $this->schoolId();
        $data = $request->validate([
            'grade_scale_type' => 'required|in:latin,khmer',
            'max_score' => 'required|numeric|min:1',
            'pass_mark' => 'required|numeric|min:0',
            'honor_count' => 'required|integer|min:1|max:50',
            'scale.latin.*.min' => 'required|numeric|min:0', 'scale.latin.*.label' => 'required|string|max:30',
            'scale.khmer.*.min' => 'required|numeric|min:0', 'scale.khmer.*.label' => 'required|string|max:30',
        ]);
        foreach (['grade_scale_type', 'max_score', 'pass_mark', 'honor_count'] as $k) {
            Setting::put($sid, $k, $data[$k]);
        }
        foreach (['latin', 'khmer'] as $type) {
            $rows = collect($data['scale'][$type] ?? [])->map(fn ($r) => ['min' => (float) $r['min'], 'label' => $r['label']])->sortBy('min')->values()->all();
            Setting::put($sid, "grade_scale_$type", $rows);
        }
        ActivityLog::record('settings.update', 'កែប្រែការកំណត់និទ្ទេស');

        return back()->with('ok', 'បានរក្សាទុកការកំណត់។ លទ្ធផលទាំងអស់ត្រូវបានគណនាឡើងវិញដោយស្វ័យប្រវត្តិ។');
    }

    public function storeHoliday(Request $request)
    {
        $data = $request->validate(['date' => 'required|date', 'date_to' => 'nullable|date|after_or_equal:date', 'name' => 'nullable|string|max:150']);
        $from = \Carbon\Carbon::parse($data['date']);
        $to = isset($data['date_to']) ? \Carbon\Carbon::parse($data['date_to']) : $from->copy();
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            Holiday::updateOrCreate(['school_id' => $this->schoolId(), 'date' => $d->format('Y-m-d')], ['name' => $data['name'] ?? null]);
        }

        return back()->with('ok', 'បានបន្ថែមថ្ងៃឈប់');
    }

    public function destroyHoliday(Holiday $holiday)
    {
        $this->ensureSameSchool($holiday);
        $holiday->delete();

        return back()->with('ok', 'បានលុប');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Super Admin: logs, global settings, backup & restore */
class SystemController extends Controller
{
    /** Tables in dependency order (parents first) */
    public const TABLES = ['schools', 'users', 'academic_years', 'teachers', 'classrooms', 'students', 'enrollments', 'subjects',
        'classroom_subject_teacher', 'scores', 'holidays', 'attendances', 'settings', 'teaching_plans', 'activity_logs'];

    public function logs(Request $request)
    {
        $q = ActivityLog::with('user')->latest('created_at');
        if (! $request->user()->isSuperAdmin()) {
            $q->where('school_id', $request->user()->school_id);
        }
        if ($request->filled('q')) {
            $q->where('description', 'like', "%{$request->q}%");
        }
        if ($request->filled('user_id')) {
            $q->where('user_id', $request->user_id);
        }

        return view('system.logs', ['logs' => $q->paginate(50)->withQueryString()]);
    }

    public function index()
    {
        return view('system.index', ['appName' => Setting::get(null, 'app_name', 'ប្រព័ន្ធគ្រប់គ្រងសាលាបឋមសិក្សា'),
            'counts' => collect(self::TABLES)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate(['app_name' => 'required|string|max:150']);
        Setting::put(null, 'app_name', $data['app_name']);

        return back()->with('ok', 'បានរក្សាទុក');
    }

    /** Full JSON backup (works on MySQL and SQLite, no mysqldump needed) */
    public function backup()
    {
        $dump = ['app' => 'school-management', 'version' => 1, 'created_at' => now()->toIso8601String(), 'tables' => []];
        foreach (self::TABLES as $t) {
            $dump['tables'][$t] = DB::table($t)->get()->map(fn ($r) => (array) $r)->all();
        }
        ActivityLog::record('system.backup', 'ទាញយកឯកសារបម្រុងទុក');

        return response()->streamDownload(fn () => print (json_encode($dump, JSON_UNESCAPED_UNICODE)), 'backup-'.now()->format('Y-m-d-His').'.json', ['Content-Type' => 'application/json']);
    }

    /** Restore REPLACES all data with the backup file */
    public function restore(Request $request)
    {
        $request->validate(['file' => 'required|file|max:204800', 'confirm' => 'accepted']);
        $dump = json_decode(file_get_contents($request->file('file')->getRealPath()), true);
        abort_unless(is_array($dump) && ($dump['app'] ?? null) === 'school-management', 422, 'ឯកសារមិនត្រឹមត្រូវ');

        Schema::disableForeignKeyConstraints();
        DB::transaction(function () use ($dump) {
            foreach (array_reverse(self::TABLES) as $t) {
                DB::table($t)->delete();
            }
            foreach (self::TABLES as $t) {
                foreach (array_chunk($dump['tables'][$t] ?? [], 500) as $chunk) {
                    DB::table($t)->insert($chunk);
                }
            }
        });
        Schema::enableForeignKeyConstraints();
        ActivityLog::record('system.restore', 'ស្ដារទិន្នន័យពីឯកសារបម្រុងទុក');

        return back()->with('ok', 'បានស្ដារទិន្នន័យរួចរាល់');
    }
}

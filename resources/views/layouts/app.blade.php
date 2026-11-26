<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ផ្ទាំងគ្រប់គ្រង') · {{ $appName }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
</head>
<body>
@php
    $u = auth()->user();
    $nav = function ($route, $icon, $label, $pattern = null) {
        $active = request()->routeIs($pattern ?? $route) ? 'active' : '';
        return '<a class="nav-link '.$active.'" href="'.route($route).'"><i class="bi bi-'.$icon.'"></i><span>'.e($label).'</span></a>';
    };
@endphp
<div class="app">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            @if($ctxSchool?->logo)
                <img src="{{ asset('storage/'.$ctxSchool->logo) }}" class="logo" alt="">
            @else
                <div class="logo">ស</div>
            @endif
            <div><strong style="font-size:.9rem">{{ $ctxSchool?->name ?? $appName }}</strong><small>{{ $appName }}</small></div>
        </div>
        <nav class="pb-4">
            {!! $nav('dashboard', 'speedometer2', 'ផ្ទាំងគ្រប់គ្រង') !!}

            <div class="nav-section">សិស្ស</div>
            {!! $nav('students.index', 'people', 'បញ្ជីសិស្ស', 'students.index') !!}
            @if(!$u->hasRole('viewer'))
                {!! $nav('students.create', 'person-plus', 'បញ្ចូលសិស្សថ្មី') !!}
                {!! $nav('students.import.form', 'file-earmark-arrow-up', 'នាំចូលពី Excel') !!}
            @endif

            <div class="nav-section">ពិន្ទុ និងអវត្តមាន</div>
            <a class="nav-link {{ request()->is('scores/month*') ? 'active' : '' }}" href="{{ route('scores.sheet', 'month') }}"><i class="bi bi-pencil-square"></i><span>ស្រង់ពិន្ទុប្រចាំខែ</span></a>
            <a class="nav-link {{ request()->is('scores/semester*') ? 'active' : '' }}" href="{{ route('scores.sheet', 'semester') }}"><i class="bi bi-journal-check"></i><span>ស្រង់ពិន្ទុឆមាស</span></a>
            {!! $nav('attendance.month', 'calendar-check', 'ស្រង់អវត្តមាន') !!}
            {!! $nav('attendance.summary', 'calendar3', 'សរុបអវត្តមាន') !!}

            <div class="nav-section">របាយការណ៍</div>
            {!! $nav('reports.index', 'printer', 'របាយការណ៍ទាំងអស់', 'reports.*') !!}
            @if(!$u->hasRole('viewer'))
                {!! $nav('plans.index', 'journal-text', 'ផែនការបង្រៀន', 'plans.*') !!}
            @endif

            @if($u->hasRole('super_admin', 'school_admin'))
                <div class="nav-section">គ្រប់គ្រងសាលា</div>
                {!! $nav('school.profile', 'building', 'ព័ត៌មានសាលា', 'schools.edit') !!}
                {!! $nav('years.index', 'calendar-range', 'ឆ្នាំសិក្សា') !!}
                {!! $nav('classrooms.index', 'door-open', 'ថ្នាក់រៀន', 'classrooms.*') !!}
                {!! $nav('teachers.index', 'person-badge', 'គ្រូ និងបុគ្គលិក', 'teachers.*') !!}
                {!! $nav('subjects.index', 'book', 'មុខវិជ្ជា') !!}
                {!! $nav('settings.index', 'sliders', 'ការកំណត់និទ្ទេស') !!}
                {!! $nav('users.index', 'person-lock', 'គណនីអ្នកប្រើ', 'users.*') !!}
                {!! $nav('logs', 'clock-history', 'កំណត់ហេតុសកម្មភាព') !!}
            @endif
            @if($u->isSuperAdmin())
                <div class="nav-section">Super Admin</div>
                {!! $nav('schools.index', 'buildings', 'សាលាទាំងអស់', 'schools.index') !!}
                {!! $nav('system.index', 'hdd-stack', 'ប្រព័ន្ធ និងបម្រុងទុក', 'system.*') !!}
            @endif
        </nav>
    </aside>

    <div class="main">
        <header class="topbar no-print">
            <button class="btn btn-sm btn-light d-lg-none" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="bi bi-list"></i></button>
            <form method="POST" action="{{ route('context.switch') }}" class="d-flex gap-2 align-items-center">
                @csrf
                @if($u->isSuperAdmin())
                    <select name="school_id" class="form-select form-select-sm" onchange="this.form.submit()" title="សាលា">
                        @foreach(\App\Models\School::orderBy('name')->get() as $s)
                            <option value="{{ $s->id }}" @selected($ctxSchool?->id === $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                @endif
                @if($ctxSchool)
                    <select name="year_id" class="form-select form-select-sm" onchange="this.form.submit()" title="ឆ្នាំសិក្សា">
                        @foreach($ctxSchool->academicYears as $y)
                            <option value="{{ $y->id }}" @selected($ctxYear?->id === $y->id)>ឆ្នាំសិក្សា {{ $y->name }}{{ $y->is_archived ? ' (បណ្ណសារ)' : '' }}</option>
                        @endforeach
                    </select>
                @endif
            </form>
            @if($ctxYear?->is_archived)
                <span class="badge text-bg-secondary"><i class="bi bi-archive"></i> ឆ្នាំបណ្ណសារ — អានបានតែប៉ុណ្ណោះ</span>
            @endif
            <div class="ms-auto dropdown">
                <button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle"></i> {{ $u->name }}
                    <span class="badge text-bg-primary badge-role">{{ \App\Models\User::ROLES[$u->role] ?? $u->role }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('profile') }}"><i class="bi bi-key"></i> ប្ដូរពាក្យសម្ងាត់</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i> ចាកចេញ</button></form></li>
                </ul>
            </div>
        </header>
        @if(config('app.demo'))
            <div class="alert alert-warning rounded-0 border-0 border-bottom mb-0 py-1 small no-print"><i class="bi bi-cone-striped"></i> គេហទំព័រសាកល្បង — ទិន្នន័យប្រឌិត។ ការកែប្រែអាចបាត់វិញ ពេលម៉ាស៊ីនមេចាប់ផ្ដើមឡើងវិញ។</div>
        @endif
        <main class="content">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script>
    window.csrf = document.querySelector('meta[name=csrf-token]').content;
    window.postJson = (url, body) => fetch(url, {method: 'POST', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf}, body: JSON.stringify(body)})
        .then(async r => { const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.message || ('HTTP ' + r.status)); return j; });
    document.querySelectorAll('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
</script>
@stack('scripts')
</body>
</html>

@extends('layouts.app')
@section('title', 'ផ្ទាំងគ្រប់គ្រង')
@section('content')
@if($empty)
    <div class="card"><div class="card-body">
        <h1 class="page-title mb-2">សូមស្វាគមន៍</h1>
        <p>មិនទាន់មានសាលា ឬឆ្នាំសិក្សានៅឡើយទេ។</p>
        @if(auth()->user()->isSuperAdmin())<a class="btn btn-primary" href="{{ route('schools.create') }}">បង្កើតសាលា</a>@endif
        @if($school)<a class="btn btn-outline-primary" href="{{ route('years.index') }}">បង្កើតឆ្នាំសិក្សា</a>@endif
    </div></div>
@else
<div class="page-head">
    <div><h1 class="page-title">ផ្ទាំងគ្រប់គ្រង</h1><div class="text-muted small">{{ $school->name }} · ឆ្នាំសិក្សា {{ $year->name }}</div></div>
    <form class="filters d-flex flex-wrap gap-2 align-items-end" method="GET">
        <div><label class="form-label small mb-0">កម្រិតថ្នាក់</label>
            <select name="grade" class="form-select form-select-sm"><option value="">ទាំងអស់</option>
                @foreach(range(1, 6) as $g)<option value="{{ $g }}" @selected(request('grade') == $g)>ថ្នាក់ទី{{ km($g) }}</option>@endforeach</select></div>
        <div><label class="form-label small mb-0">ថ្នាក់</label>
            <select name="classroom_id" class="form-select form-select-sm"><option value="">ទាំងអស់</option>
                @foreach($allClassrooms as $c)<option value="{{ $c->id }}" @selected(request('classroom_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div><label class="form-label small mb-0">ខែ</label>
            <select name="month" class="form-select form-select-sm">@foreach(\App\Services\ResultService::MONTHS as $k => $m)<option value="{{ $k }}" @selected($month == $k)>{{ $m }}</option>@endforeach</select></div>
        <div><label class="form-label small mb-0">ឆមាស</label>
            <select name="semester" class="form-select form-select-sm"><option value="1" @selected($semester == 1)>ទី១</option><option value="2" @selected($semester == 2)>ទី២</option></select></div>
        <div><label class="form-label small mb-0">ថ្ងៃ (វត្តមាន)</label><input type="date" name="date" value="{{ $date }}" class="form-control form-control-sm"></div>
        <button class="btn btn-sm btn-primary"><i class="bi bi-funnel"></i> បង្ហាញ</button>
    </form>
</div>

@if($super)
<div class="alert alert-light border d-flex gap-4 small"><span><i class="bi bi-buildings"></i> សាលាសរុប <strong>{{ km($super['schools']) }}</strong></span><span><i class="bi bi-person-lock"></i> គណនីសរុប <strong>{{ km($super['users']) }}</strong></span></div>
@endif

<div class="row g-3 mb-3">
    @foreach([
        ['សិស្សសរុប', $stats['students'], 'ប្រុស '.km($stats['male']).' · ស្រី '.km($stats['female'])],
        ['គ្រូបង្រៀន', $stats['teachers'], 'កំពុងបម្រើការងារ'],
        ['ថ្នាក់រៀន', $stats['classes'], 'បន្ទប់ '.km($stats['rooms'])],
        ['វត្តមាន ('.kh_date($date).')', $stats['present'], 'អវត្តមាន '.km($stats['absent']).' នាក់'],
        ['មធ្យមភាគខែ'.\App\Services\ResultService::MONTHS[$month], $stats['average'] === null ? '—' : number_format($stats['average'], 2), 'ជាប់ '.km($monthStats['pass']).' · ធ្លាក់ '.km($monthStats['fail'])],
        ['ឆមាសទី'.km($semester), km($semStats['pass']), 'ជាប់ · ធ្លាក់ '.km($semStats['fail'])],
    ] as [$label, $value, $sub])
        <div class="col-6 col-md-4 col-xl-2"><div class="stat accent"><div class="label">{{ $label }}</div><div class="value">{{ is_numeric($value) && !str_contains((string)$value, '.') ? km($value) : $value }}</div><div class="sub">{{ $sub }}</div></div></div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-lg-8"><div class="card h-100"><div class="card-header">មធ្យមភាគប្រចាំខែ (សិស្សទាំងអស់ដែលបានជ្រើស)</div><div class="card-body"><canvas id="trend" height="110"></canvas></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">និទ្ទេស ខែ{{ \App\Services\ResultService::MONTHS[$month] }}</div><div class="card-body"><canvas id="grades" height="200"></canvas></div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header">ចំនួនសិស្សតាមកម្រិតថ្នាក់</div><div class="card-body"><canvas id="enroll" height="150"></canvas></div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header">ការចុះឈ្មោះ</div><div class="card-body">
        <table class="table table-sm mb-0">
            <tr><td>សិស្សថ្មី</td><td class="num">{{ km($stats['new']) }}</td></tr>
            <tr><td>សិស្សត្រួតថ្នាក់</td><td class="num">{{ km($stats['repeat']) }}</td></tr>
            <tr><td>សិស្សប្រុស</td><td class="num">{{ km($stats['male']) }}</td></tr>
            <tr><td>សិស្សស្រី</td><td class="num">{{ km($stats['female']) }}</td></tr>
            <tr><td>ជាប់ / ធ្លាក់ ឆមាសទី{{ km($semester) }}</td><td class="num"><span class="pass">{{ km($semStats['pass']) }}</span> / <span class="fail">{{ km($semStats['fail']) }}</span></td></tr>
        </table>
    </div></div></div>
</div>
@endif
@endsection
@if(!$empty)
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
const trend = @json($trend), grades = @json($monthStats['grades']), byGrade = @json($byGrade);
new Chart(document.getElementById('trend'), {type: 'line', data: {labels: Object.keys(trend), datasets: [{label: 'មធ្យមភាគ', data: Object.values(trend), borderColor: '#1f4e79', backgroundColor: 'rgba(46,117,182,.15)', fill: true, tension: .3, pointRadius: 4}]},
    options: {plugins: {legend: {display: false}}, scales: {y: {min: 0, max: {{ (float) \App\Services\ResultService::gradingConfig($school->id)['max'] }} }}}});
new Chart(document.getElementById('grades'), {type: 'bar', data: {labels: Object.keys(grades), datasets: [{data: Object.values(grades), backgroundColor: '#2e75b6'}]}, options: {indexAxis: 'y', plugins: {legend: {display: false}}}});
new Chart(document.getElementById('enroll'), {type: 'bar', data: {labels: Object.keys(byGrade).map(g => 'ថ្នាក់ទី' + g),
    datasets: [{label: 'ប្រុស', data: Object.values(byGrade).map(v => v.male), backgroundColor: '#2e75b6'}, {label: 'ស្រី', data: Object.values(byGrade).map(v => v.female), backgroundColor: '#c9a227'}]},
    options: {scales: {x: {stacked: true}, y: {stacked: true, beginAtZero: true}}}});
</script>
@endpush
@endif

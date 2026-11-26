@extends('layouts.app')
@section('title', 'របាយការណ៍')
@section('content')
<div class="page-head"><h1 class="page-title">របាយការណ៍</h1></div>
@php $first = $classrooms->first()?->id; @endphp
@if(!$first)<div class="alert alert-info">មិនមានថ្នាក់</div>@else
<form method="GET" id="rf" class="card card-body mb-3 d-flex flex-row flex-wrap gap-2 align-items-end" target="_blank">
    <div><label class="form-label small mb-0">ថ្នាក់</label><select name="classroom_id" class="form-select form-select-sm">@foreach($classrooms as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
    <div><label class="form-label small mb-0">ប្រភេទ</label><select name="kind" id="kind" class="form-select form-select-sm"><option value="month">ប្រចាំខែ</option><option value="semester">ប្រចាំឆមាស</option><option value="annual">ប្រចាំឆ្នាំ</option></select></div>
    <div><label class="form-label small mb-0">ខែ / ឆមាស</label><select name="period" id="period" class="form-select form-select-sm"></select></div>
</form>
<div class="row g-3">
@foreach([
    ['reports.ranking', 'trophy', 'តារាងចំណាត់ថ្នាក់', 'ប្រចាំខែ ឆមាស ឬឆ្នាំ — តម្រៀបតាមលំដាប់ មធ្យមភាគ និទ្ទេស ជាប់/ធ្លាក់'],
    ['reports.honor', 'award', 'តារាងកិត្តិយស', 'សិស្សពូកែលំដាប់កំពូល (ចំនួនកំណត់ក្នុងការកំណត់)'],
    ['reports.card', 'file-person', 'ប័ណ្ណពិន្ទុសិស្ស', 'មធ្យមភាគគ្រប់ខែ ឆមាស ប្រចាំឆ្នាំ និងអវត្តមាន របស់សិស្សម្នាក់ៗ'],
    ['reports.statistics', 'bar-chart', 'ស្ថិតិនិទ្ទេស និងសិស្ស', 'ប្រុស/ស្រី អាយុ ជាប់/ធ្លាក់ និងនិទ្ទេសតាមមុខវិជ្ជា'],
    ['reports.compare', 'graph-up', 'ប្រៀបធៀបឆមាសទី១ និងទី២', 'ក្រាហ្វប្រៀបធៀបលទ្ធផលសិស្សម្នាក់ៗ'],
] as [$route, $icon, $title, $desc])
    <div class="col-md-6 col-xl-4"><div class="card h-100"><div class="card-body">
        <h2 class="h6"><i class="bi bi-{{ $icon }} text-primary"></i> {{ $title }}</h2><p class="small text-muted">{{ $desc }}</p>
        <button class="btn btn-sm btn-outline-primary" onclick="openReport('{{ route($route) }}')">បើក / បោះពុម្ព</button>
    </div></div></div>
@endforeach
    <div class="col-md-6 col-xl-4"><div class="card h-100"><div class="card-body">
        <h2 class="h6"><i class="bi bi-table text-primary"></i> តារាងផ្សេងៗ</h2>
        <ul class="small mb-0">
            <li><a href="{{ route('scores.sheet', 'month') }}">តារាងស្រង់ពិន្ទុប្រចាំខែ</a> · <a href="{{ route('scores.sheet', 'semester') }}">ឆមាស</a></li>
            <li><a href="{{ route('attendance.month') }}">បញ្ជីអវត្តមានប្រចាំខែ</a> · <a href="{{ route('attendance.summary') }}">សរុបប្រចាំឆ្នាំ</a></li>
            <li><a href="{{ route('students.index') }}">បញ្ជីរាយនាមសិស្ស / ប្រវត្តិរូប</a></li>
        </ul>
    </div></div></div>
</div>
@endif
@endsection
@push('scripts')
<script>
const months = @json($months), sems = {'1': 'ឆមាសទី១', '2': 'ឆមាសទី២'};
const kind = document.getElementById('kind'), period = document.getElementById('period');
function fill() { const o = kind.value === 'month' ? months : (kind.value === 'semester' ? sems : {'0': '—'}); period.innerHTML = Object.entries(o).map(([k, v]) => `<option value="${k}">${v}</option>`).join(''); }
kind?.addEventListener('change', fill); fill();
function openReport(url) { const f = document.getElementById('rf'); f.action = url; f.submit(); }
</script>
@endpush

@extends('layouts.app')
@section('title', 'ប្រៀបធៀបឆមាស')
@section('content')
<div class="page-head"><h1 class="page-title">ប្រៀបធៀបឆមាសទី១ និងទី២ — {{ $classroom->name }}</h1></div>
@include('partials.class-period-picker')
<div class="card mt-2"><div class="card-body"><canvas id="cmp" height="120"></canvas></div></div>
<div class="card mt-3"><table class="table table-sm mb-0"><thead><tr><th>ឈ្មោះ</th><th class="num">ឆមាសទី១</th><th class="num">ឆមាសទី២</th><th class="num">ប្រែប្រួល</th><th class="num">ប្រចាំឆ្នាំ</th><th class="num">ចំ.ថ្នាក់</th></tr></thead><tbody>
@foreach($annual['enrollments'] as $e) @php $r = $annual['results'][$e->id]; $d = ($r['semester1'] !== null && $r['semester2'] !== null) ? $r['semester2'] - $r['semester1'] : null; @endphp
<tr><td>{{ $e->student->full_name }}</td><td class="num">{{ avg_fmt($r['semester1']) }}</td><td class="num">{{ avg_fmt($r['semester2']) }}</td>
    <td class="num {{ $d === null ? '' : ($d >= 0 ? 'pass' : 'fail') }}">{{ $d === null ? '' : ($d >= 0 ? '+' : '').number_format($d, 2) }}</td><td class="num fw-bold">{{ avg_fmt($r['average']) }}</td><td class="num">{{ km($r['rank']) }}</td></tr>
@endforeach</tbody></table></div>
@endsection
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
const rows = @json($annual['enrollments']->map(fn ($e) => ['n' => $e->student->full_name, 'a' => $annual['results'][$e->id]['semester1'], 'b' => $annual['results'][$e->id]['semester2']])->values());
new Chart(document.getElementById('cmp'), {type: 'bar', data: {labels: rows.map(r => r.n), datasets: [{label: 'ឆមាសទី១', data: rows.map(r => r.a), backgroundColor: '#2e75b6'}, {label: 'ឆមាសទី២', data: rows.map(r => r.b), backgroundColor: '#c9a227'}]}, options: {scales: {y: {beginAtZero: true}}}});
</script>
@endpush

@extends('layouts.print')
@section('title', $title)
@section('orientation', $kind === 'month' ? 'landscape' : 'portrait')
@section('content')
@include('partials.doc-head')
<div class="doc-title">{{ $title }}</div>
<div class="text-center mb-2">ឆ្នាំសិក្សា {{ $classroom->academicYear->name }} · សិស្សសរុប {{ km($rows->count()) }} នាក់ · ស្រី {{ km($rows->where('e.student.gender', 'ស្រី')->count()) }} នាក់</div>
<table class="grid w-100" style="font-size:9.5pt">
<thead><tr><th>ល.រ</th><th>អត្តលេខ</th><th>គោត្តនាម នាម</th><th>ភេទ</th>
    @if($kind === 'month') @foreach($subjects as $s)<th class="vertical">{{ $s->name }}</th>@endforeach <th>ពិន្ទុសរុប</th>
    @elseif($kind === 'semester') @foreach($months as $m)<th>{{ \App\Services\ResultService::MONTHS[$m] ?? $m }}</th>@endforeach <th>ម.ខែ</th><th>ម.ប្រឡង</th>
    @else <th>ឆមាសទី១</th><th>ឆមាសទី២</th> @endif
    <th>មធ្យមភាគ</th><th>ចំណាត់ថ្នាក់</th><th>និទ្ទេស</th><th>លទ្ធផល</th>
    @if($kind !== 'month')<th>ច្ប</th><th>អច្ប</th>@endif</tr></thead>
<tbody>
@foreach($rows as $i => $x) @php $e = $x['e']; $r = $x['r']; @endphp
<tr><td class="text-center">{{ km($i + 1) }}</td><td>{{ $e->student->student_code }}</td><td>{{ $e->student->full_name }}</td><td class="text-center">{{ $e->student->gender === 'ស្រី' ? 'ស' : 'ប' }}</td>
    @if($kind === 'month') @foreach($subjects as $s)<td class="text-center">{{ isset($scores[$e->id][$s->id]) ? (float) $scores[$e->id][$s->id] : '' }}</td>@endforeach <td class="text-center">{{ $r['total'] ?? 'គ្មាន' }}</td>
    @elseif($kind === 'semester') @foreach($monthValues[$e->id] as $v)<td class="text-center">{{ avg_fmt($v) }}</td>@endforeach <td class="text-center">{{ avg_fmt($r['month_average']) }}</td><td class="text-center">{{ avg_fmt($r['exam_average']) }}</td>
    @else <td class="text-center">{{ avg_fmt($r['semester1']) }}</td><td class="text-center">{{ avg_fmt($r['semester2']) }}</td> @endif
    <td class="text-center fw-bold">{{ avg_fmt($r['average']) }}</td><td class="text-center">{{ km($r['rank']) }}</td><td class="text-center">{{ $r['grade'] }}</td>
    <td class="text-center">{{ $r['passed'] === null ? '' : ($r['passed'] ? 'ជាប់' : 'ធ្លាក់') }}</td>
    @if($kind !== 'month')<td class="text-center">{{ km($absences[$e->id]['permission'] ?? 0) }}</td><td class="text-center">{{ km($absences[$e->id]['unauthorized'] ?? 0) }}</td>@endif
</tr>
@endforeach
</tbody></table>
<div class="mt-2 small">ជាប់ {{ km($rows->where('r.passed', true)->count()) }} នាក់ (ស្រី {{ km($rows->where('r.passed', true)->where('e.student.gender', 'ស្រី')->count()) }}) · ធ្លាក់ {{ km($rows->where('r.passed', false)->count()) }} នាក់</div>
@include('partials.signature')
@endsection

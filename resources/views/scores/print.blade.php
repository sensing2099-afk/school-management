@extends('layouts.print')
@section('title', 'តារាងស្រង់ពិន្ទុ')
@section('orientation', 'landscape')
@section('content')
@include('partials.doc-head')
<div class="doc-title">{{ $type === 'month' ? 'តារាងស្រង់ពិន្ទុប្រចាំខែ'.$periods[$period] : 'តារាងស្រង់ពិន្ទុ'.$periods[$period] }}</div>
<div class="text-center mb-2">ឆ្នាំសិក្សា {{ $classroom->academicYear->name }} · សិស្សសរុប {{ km($enrollments->count()) }} នាក់ · ស្រី {{ km($enrollments->where('student.gender', 'ស្រី')->count()) }} នាក់</div>
<table class="grid w-100" style="font-size:9pt">
    <thead><tr><th>ល.រ</th><th>គោត្តនាម នាម</th><th>ភេទ</th>
        @foreach($subjects as $s)<th class="vertical">{{ $s->name }}</th>@endforeach
        <th class="vertical">ពិន្ទុសរុប</th><th class="vertical">មធ្យមភាគ</th><th class="vertical">ចំណាត់ថ្នាក់</th><th class="vertical">និទ្ទេស</th><th class="vertical">លទ្ធផល</th></tr></thead>
    <tbody>
    @foreach($enrollments as $i => $e) @php $r = $results[$e->id]; @endphp
        <tr><td class="text-center">{{ km($i + 1) }}</td><td>{{ $e->student->full_name }}</td><td class="text-center">{{ $e->student->gender === 'ស្រី' ? 'ស' : 'ប' }}</td>
            @foreach($subjects as $s)<td class="text-center">{{ isset($scores[$e->id][$s->id]) ? (float) $scores[$e->id][$s->id] : '' }}</td>@endforeach
            <td class="text-center">{{ $r['total'] ?? 'គ្មាន' }}</td><td class="text-center">{{ avg_fmt($r['average']) }}</td><td class="text-center">{{ km($r['rank']) }}</td><td class="text-center">{{ $r['grade'] }}</td>
            <td class="text-center">{{ $r['passed'] === null ? '' : ($r['passed'] ? 'ជាប់' : 'ធ្លាក់') }}</td></tr>
    @endforeach
    </tbody>
</table>
@include('partials.signature')
@endsection

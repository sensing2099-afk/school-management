@extends('layouts.print')
@section('title', 'ប្រវត្តិរូបសិស្ស')
@section('content')
@foreach($students as $s)
@php $en = $s->enrollmentFor($year->id); $classroom = $en?->classroom ?? ($classroom ?? null); @endphp
<div class="{{ $loop->last ? '' : 'page-break' }}" style="max-width:780px;margin:auto">
    <div class="doc-head mb-2"><div class="kingdom">ព្រះរាជាណាចក្រកម្ពុជា</div><div class="kingdom">ជាតិ សាសនា ព្រះមហាក្សត្រ</div><div class="flourish">✥✥✥</div></div>
    <div class="doc-left mb-2">{{ $s->school->office_name }}<br>{{ $s->school->name }}</div>
    <div class="doc-title">ប្រវត្តិរូបសិស្ស</div>
    <div class="d-flex gap-3">
        <div style="flex:1">
            <table class="table table-sm table-borderless" style="font-size:11pt">
                <tr><td style="width:38%">គោត្តនាម និងនាម</td><td>: <strong>{{ $s->full_name }}</strong> {{ $s->latin_name ? '('.$s->latin_name.')' : '' }}</td></tr>
                <tr><td>អត្តលេខ</td><td>: {{ $s->student_code }}</td></tr>
                <tr><td>ភេទ</td><td>: {{ $s->gender }}</td></tr>
                <tr><td>ថ្ងៃខែឆ្នាំកំណើត</td><td>: {{ kh_date($s->date_of_birth) }} (អាយុ {{ km($s->age) }} ឆ្នាំ)</td></tr>
                <tr><td>ទីកន្លែងកំណើត</td><td>: ភូមិ{{ $s->birth_village }} ឃុំ{{ $s->birth_commune }} ស្រុក{{ $s->birth_district }} ខេត្ត{{ $s->birth_province }}</td></tr>
                <tr><td>អាសយដ្ឋានបច្ចុប្បន្ន</td><td>: ភូមិ{{ $s->current_village }} ឃុំ{{ $s->current_commune }} ស្រុក{{ $s->current_district }} ខេត្ត{{ $s->current_province }}</td></tr>
            </table>
        </div>
        <div style="width:4cm;height:6cm;border:1px solid #999;display:grid;place-items:center">
            @if($s->photo)<img src="{{ asset('storage/'.$s->photo) }}" style="width:100%;height:100%;object-fit:cover">@else<span class="text-muted small">រូបថត ៤x៦</span>@endif
        </div>
    </div>
    <table class="table table-sm table-borderless" style="font-size:11pt">
        <tr><td style="width:30%">ឈ្មោះឪពុក</td><td>: {{ $s->father_name }}</td><td>មុខរបរ: {{ $s->father_job }}</td><td>ទូរស័ព្ទ: {{ $s->father_phone }}</td></tr>
        <tr><td>ឈ្មោះម្ដាយ</td><td>: {{ $s->mother_name }}</td><td>មុខរបរ: {{ $s->mother_job }}</td><td>ទូរស័ព្ទ: {{ $s->mother_phone }}</td></tr>
        <tr><td>អាណាព្យាបាល</td><td>: {{ $s->guardian_name }}</td><td>មុខរបរ: {{ $s->guardian_job }}</td><td>ទូរស័ព្ទ: {{ $s->guardian_phone }}</td></tr>
        <tr><td>មកពីសាលា</td><td colspan="3">: {{ $s->previous_school }}</td></tr>
        <tr><td>ថ្នាក់បច្ចុប្បន្ន</td><td colspan="3">: {{ $classroom?->name }} ឆ្នាំសិក្សា {{ $year->name }} @if($en) ({{ \App\Models\Enrollment::TYPES[$en->student_type] ?? '' }}) @endif</td></tr>
        <tr><td>កម្ពស់ / ទម្ងន់ / BMI</td><td colspan="3">: {{ $s->height_cm ? $s->height_cm.' cm' : '…' }} / {{ $s->weight_kg ? $s->weight_kg.' kg' : '…' }} / {{ $s->bmi ?? '…' }}</td></tr>
    </table>
    @if($s->relationLoaded('enrollments') && $s->enrollments->count() > 1)
        <div class="fw-bold mt-2">ប្រវត្តិការសិក្សា</div>
        <ul>@foreach($s->enrollments->sortBy('academicYear.start_date') as $e)<li>ឆ្នាំសិក្សា {{ $e->academicYear->name }} — {{ $e->classroom->name }} {{ $e->final_result === 'promoted' ? '(ឡើងថ្នាក់)' : ($e->final_result === 'repeat' ? '(ត្រួតថ្នាក់)' : '') }}</li>@endforeach</ul>
    @endif
    @if($classroom) @include('partials.signature') @endif
</div>
@endforeach
@endsection

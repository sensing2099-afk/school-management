@extends('layouts.print')
@section('title', 'ប័ណ្ណពិន្ទុសិស្ស')
@section('content')
@foreach($enrollments as $e) @php $s = $e->student; $a = $annual['results'][$e->id]; $s1 = $annual['s1']['results'][$e->id]; $s2 = $annual['s2']['results'][$e->id]; $ab = $absences[$e->id] ?? []; @endphp
<div class="{{ $loop->last ? '' : 'page-break' }}" style="max-width:780px;margin:auto">
    @include('partials.doc-head')
    <div class="doc-title">ប័ណ្ណពិន្ទុសិស្ស ឆ្នាំសិក្សា {{ $classroom->academicYear->name }}</div>
    <p>ឈ្មោះ <strong>{{ $s->full_name }}</strong> · ភេទ {{ $s->gender }} · អត្តលេខ {{ $s->student_code }} · ថ្ងៃកំណើត {{ kh_date($s->date_of_birth) }} · {{ $classroom->name }}</p>
    <table class="grid w-100 mb-3"><thead><tr><th>ខែ</th><th>ពិន្ទុសរុប</th><th>មធ្យមភាគ</th><th>ចំណាត់ថ្នាក់</th><th>និទ្ទេស</th></tr></thead><tbody>
    @foreach($months as $m => $sheet) @php $r = $sheet['results'][$e->id] ?? null; @endphp
        @if($r && $r['average'] !== null)<tr><td>{{ \App\Services\ResultService::MONTHS[$m] }}</td><td class="text-center">{{ $r['total'] }}</td><td class="text-center">{{ avg_fmt($r['average']) }}</td><td class="text-center">{{ km($r['rank']) }}/{{ km(count($sheet['results'])) }}</td><td class="text-center">{{ $r['grade'] }}</td></tr>@endif
    @endforeach
    </tbody></table>
    <table class="grid w-100"><thead><tr><th></th><th>ម.ខែ</th><th>ម.ប្រឡង</th><th>មធ្យមភាគ</th><th>ចំណាត់ថ្នាក់</th><th>និទ្ទេស</th><th>លទ្ធផល</th></tr></thead><tbody>
        @foreach(['ឆមាសទី១' => $s1, 'ឆមាសទី២' => $s2] as $label => $r)
            <tr><td>{{ $label }}</td><td class="text-center">{{ avg_fmt($r['month_average']) }}</td><td class="text-center">{{ avg_fmt($r['exam_average']) }}</td><td class="text-center fw-bold">{{ avg_fmt($r['average']) }}</td><td class="text-center">{{ km($r['rank']) }}</td><td class="text-center">{{ $r['grade'] }}</td><td class="text-center">{{ $r['passed'] === null ? '' : ($r['passed'] ? 'ជាប់' : 'ធ្លាក់') }}</td></tr>
        @endforeach
        <tr class="fw-bold"><td>ប្រចាំឆ្នាំ</td><td colspan="2"></td><td class="text-center">{{ avg_fmt($a['average']) }}</td><td class="text-center">{{ km($a['rank']) }}</td><td class="text-center">{{ $a['grade'] }}</td><td class="text-center">{{ $a['passed'] === null ? '' : ($a['passed'] ? 'ជាប់ (ឡើងថ្នាក់)' : 'ធ្លាក់ (ត្រួតថ្នាក់)') }}</td></tr>
    </tbody></table>
    <p class="mt-2">អវត្តមានប្រចាំឆ្នាំ៖ មានច្បាប់ {{ km($ab['permission'] ?? 0) }} ដង · ឥតច្បាប់ {{ km($ab['unauthorized'] ?? 0) }} ដង · មកយឺត {{ km($ab['late'] ?? 0) }} ដង</p>
    <p>មតិគ្រូបន្ទុកថ្នាក់៖ ..................................................................................................................................</p>
    @include('partials.signature')
    <p class="small mt-3">ហត្ថលេខាមាតាបិតា/អាណាព្យាបាល ......................................</p>
</div>
@endforeach
@endsection

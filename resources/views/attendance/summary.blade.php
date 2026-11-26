@extends($print ? 'layouts.print' : 'layouts.app')
@section('title', 'សរុបអវត្តមាន')
@section('orientation', 'landscape')
@php $mn = ['11' => 'វិច្ឆិកា', '12' => 'ធ្នូ', '1' => 'មករា', '2' => 'កុម្ភៈ', '3' => 'មីនា', '4' => 'មេសា', '5' => 'ឧសភា', '6' => 'មិថុនា', '7' => 'កក្កដា', '8' => 'សីហា', '9' => 'កញ្ញា', '10' => 'តុលា']; @endphp
@section('content')
@if($print) @include('partials.doc-head') @endif
<div class="page-head">
    <h1 class="page-title">ចំនួនអវត្តមានសិស្សក្នុងឆ្នាំសិក្សា — {{ $classroom->name }}</h1>
    @unless($print)<a class="btn btn-outline-primary btn-sm no-print" target="_blank" href="{{ route('attendance.summary', ['classroom_id' => $classroom->id, 'print' => 1]) }}"><i class="bi bi-printer"></i> បោះពុម្ព</a>@endunless
</div>
@unless($print) @include('partials.class-period-picker') @endunless
<div class="grid-wrap mt-2">
<table class="grid" style="font-size:.8rem">
    <thead>
        <tr><th rowspan="2" class="sticky-col">ល.រ</th><th rowspan="2" class="sticky-col-2">គោត្តនាម និងនាម</th><th rowspan="2">ភេទ</th>
            @foreach($mn as $k => $m)<th colspan="2">{{ $m }}</th>@if($k === '2')<th colspan="3">ឆមាសទី១</th>@endif @if($k === '6')<th colspan="3">ឆមាសទី២</th>@endif @endforeach
            <th colspan="3">ប្រចាំឆ្នាំ</th></tr>
        <tr>@foreach($mn as $k => $m)<th>ច្ប</th><th>អច្ប</th>@if($k === '2' || $k === '6')<th>ច្ប</th><th>អច្ប</th><th>សរុប</th>@endif @endforeach<th>ច្ប</th><th>អច្ប</th><th>សរុប</th></tr>
    </thead>
    <tbody>
    @foreach($enrollments as $i => $e) @php $id = $e->id; @endphp
        <tr><td class="sticky-col text-center">{{ km($i + 1) }}</td><td class="sticky-col-2">{{ $e->student->full_name }}</td><td class="text-center">{{ $e->student->gender === 'ស្រី' ? 'ស' : 'ប' }}</td>
        @foreach($mn as $k => $m)
            <td class="text-center">{{ km($perMonth[$k][$id]['permission'] ?? 0) }}</td><td class="text-center">{{ km($perMonth[$k][$id]['unauthorized'] ?? 0) }}</td>
            @if($k === '2' || $k === '6') @php $s = $k === '2' ? $s1 : $s2; @endphp
                <td class="res">{{ km($s[$id]['permission'] ?? 0) }}</td><td class="res">{{ km($s[$id]['unauthorized'] ?? 0) }}</td><td class="res fw-bold">{{ km($s[$id]['total'] ?? 0) }}</td>
            @endif
        @endforeach
        <td class="res">{{ km($year[$id]['permission'] ?? 0) }}</td><td class="res">{{ km($year[$id]['unauthorized'] ?? 0) }}</td><td class="res fw-bold">{{ km($year[$id]['total'] ?? 0) }}</td></tr>
    @endforeach
    </tbody>
</table>
</div>
@if($print) @include('partials.signature') @endif
@endsection

@extends('layouts.print')
@section('title', 'បញ្ជីអវត្តមាន')
@section('orientation', 'landscape')
@php $monthNames = [11 => 'វិច្ឆិកា', 12 => 'ធ្នូ', 1 => 'មករា', 2 => 'កុម្ភៈ', 3 => 'មីនា', 4 => 'មេសា', 5 => 'ឧសភា', 6 => 'មិថុនា', 7 => 'កក្កដា', 8 => 'សីហា', 9 => 'កញ្ញា', 10 => 'តុលា']; @endphp
@section('content')
@include('partials.doc-head')
<div class="doc-title">បញ្ជីអវត្តមានសិស្ស ខែ{{ $monthNames[$month] }} ឆ្នាំ{{ km($year) }}</div>
<table class="grid w-100" style="font-size:8pt">
    <thead><tr><th>ល.រ</th><th>គោត្តនាម និងនាម</th><th>ភេទ</th>@foreach($days as $d)<th style="{{ $d['school_day'] ? '' : 'background:#ddd' }}">{{ km($d['day']) }}</th>@endforeach<th>ច្ប</th><th>អច្ប</th><th>សរុប</th></tr></thead>
    <tbody>@foreach($enrollments as $i => $e) @php $t = $totals[$e->id]; @endphp
        <tr><td class="text-center">{{ km($i + 1) }}</td><td>{{ $e->student->full_name }}</td><td class="text-center">{{ $e->student->gender === 'ស្រី' ? 'ស' : 'ប' }}</td>
            @foreach($days as $d)<td class="text-center" style="{{ $d['school_day'] ? '' : 'background:#ddd' }}">{{ $marks[$e->id][$d['date']] ?? '' }}</td>@endforeach
            <td class="text-center">{{ km($t['permission']) }}</td><td class="text-center">{{ km($t['unauthorized']) }}</td><td class="text-center">{{ km($t['total']) }}</td></tr>
    @endforeach</tbody>
</table>
@include('partials.signature')
@endsection

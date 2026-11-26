@extends('layouts.print')
@section('title', 'តារាងកិត្តិយស')
@section('orientation', 'landscape')
@section('content')
@include('partials.doc-head')
<div class="doc-title" style="font-size:1.5rem">តារាងកិត្តិយស</div>
<div class="text-center mb-3 moul">{{ $label }} · {{ $classroom->name }} · ឆ្នាំសិក្សា {{ $classroom->academicYear->name }}</div>
<div class="d-flex flex-wrap justify-content-center gap-3">
@foreach($rows as $x) @php $s = $x['e']->student; $r = $x['r']; @endphp
    <div class="text-center" style="width:150px;border:2px solid #c9a227;border-radius:10px;padding:.6rem">
        <div style="width:3cm;height:4cm;margin:auto;background:#f3f3f3;display:grid;place-items:center;overflow:hidden">@if($s->photo)<img src="{{ asset('storage/'.$s->photo) }}" style="width:100%;height:100%;object-fit:cover">@else<span class="small text-muted">រូបថត</span>@endif</div>
        <div class="moul mt-2" style="font-size:.85rem">លេខ {{ km($r['rank']) }}</div>
        <div class="fw-bold">{{ $s->full_name }}</div>
        <div class="small">មធ្យមភាគ {{ number_format($r['average'], 2) }} · {{ $r['grade'] }}</div>
    </div>
@endforeach
</div>
@include('partials.signature')
@endsection

@extends('layouts.app')
@section('title', 'ឆ្នាំសិក្សា')
@section('content')
@php
    $monthPicker = function ($name, $selected) use ($months) {
        $h = '';
        foreach ($months as $k => $m) { $h .= '<label class="me-2 small"><input type="checkbox" name="'.$name.'[]" value="'.$k.'" '.(in_array((string) $k, array_map('strval', $selected ?? []), true) ? 'checked' : '').'> '.$m.'</label>'; }
        return $h;
    };
@endphp
<div class="page-head"><h1 class="page-title">ឆ្នាំសិក្សា</h1></div>
<div class="row g-3">
<div class="col-lg-8">
@foreach($years as $y)
<form method="POST" action="{{ route('years.update', $y) }}" class="card mb-3">@csrf @method('PUT')
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>ឆ្នាំសិក្សា {{ $y->name }} @if($y->is_current)<span class="badge text-bg-primary">បច្ចុប្បន្ន</span>@endif @if($y->is_archived)<span class="badge text-bg-secondary">បណ្ណសារ</span>@endif <span class="text-muted small">· {{ km($y->enrollments_count) }} សិស្ស</span></span>
        <span class="d-flex gap-1">
            <button form="arch{{ $y->id }}" class="btn btn-sm btn-light">{{ $y->is_archived ? 'បើកឡើងវិញ' : 'ដាក់បណ្ណសារ' }}</button>
            @if(!$y->enrollments_count)<button form="del{{ $y->id }}" class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button>@endif
        </span>
    </div>
    <div class="card-body row g-2">
        <div class="col-md-4"><label class="form-label small mb-0">ឈ្មោះ</label><input name="name" value="{{ $y->name }}" class="form-control form-control-sm"></div>
        <div class="col-md-3"><label class="form-label small mb-0">ចាប់ផ្ដើម</label><input type="date" name="start_date" value="{{ $y->start_date->format('Y-m-d') }}" class="form-control form-control-sm"></div>
        <div class="col-md-3"><label class="form-label small mb-0">បញ្ចប់</label><input type="date" name="end_date" value="{{ $y->end_date->format('Y-m-d') }}" class="form-control form-control-sm"></div>
        <div class="col-md-2 d-flex align-items-end"><div class="form-check"><input type="checkbox" class="form-check-input" name="is_current" value="1" @checked($y->is_current)><label class="form-check-label small">បច្ចុប្បន្ន</label></div></div>
        <div class="col-12"><label class="form-label small mb-0 fw-bold">ខែដែលរាប់ក្នុងមធ្យមភាគឆមាសទី១ (កំណត់ខែក្នុងឆមាស)</label><div>{!! $monthPicker('semester1_months', $y->semester1_months) !!}</div></div>
        <div class="col-12"><label class="form-label small mb-0 fw-bold">ខែដែលរាប់ក្នុងមធ្យមភាគឆមាសទី២</label><div>{!! $monthPicker('semester2_months', $y->semester2_months) !!}</div></div>
        <div class="col-12"><button class="btn btn-sm btn-primary">រក្សាទុក</button></div>
    </div>
</form>
<form id="arch{{ $y->id }}" method="POST" action="{{ route('years.archive', $y) }}">@csrf</form>
<form id="del{{ $y->id }}" method="POST" action="{{ route('years.destroy', $y) }}" data-confirm="លុបឆ្នាំសិក្សានេះ?">@csrf @method('DELETE')</form>
@endforeach
</div>
<div class="col-lg-4">
<form method="POST" action="{{ route('years.store') }}" class="card">@csrf
    <div class="card-header">បង្កើតឆ្នាំសិក្សាថ្មី</div>
    <div class="card-body">
        <div class="mb-2"><label class="form-label small mb-0">ឈ្មោះ (ឧ. ២០២៦-២០២៧)</label><input name="name" class="form-control" required></div>
        <div class="mb-2"><label class="form-label small mb-0">ចាប់ផ្ដើម</label><input type="date" name="start_date" class="form-control" required></div>
        <div class="mb-2"><label class="form-label small mb-0">បញ្ចប់</label><input type="date" name="end_date" class="form-control" required></div>
        <div class="form-check mb-2"><input type="checkbox" class="form-check-input" name="is_current" value="1" id="cur"><label class="form-check-label small" for="cur">កំណត់ជាឆ្នាំបច្ចុប្បន្ន</label></div>
        <button class="btn btn-primary w-100">បង្កើត</button>
        <p class="small text-muted mt-2 mb-0">ឆ្នាំនីមួយៗមានថ្នាក់ និងការចុះឈ្មោះដាច់ដោយឡែក។ ប្រើ "ឡើងថ្នាក់" នៅទំព័រថ្នាក់រៀន ដើម្បីបញ្ជូនសិស្សទៅឆ្នាំថ្មី។</p>
    </div>
</form>
</div>
</div>
@endsection

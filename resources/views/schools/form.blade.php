@extends('layouts.app')
@section('title', 'ព័ត៌មានសាលា')
@section('content')
<div class="page-head"><h1 class="page-title">{{ $school->exists ? 'ព័ត៌មានសាលា' : 'បង្កើតសាលាថ្មី' }}</h1></div>
<form method="POST" enctype="multipart/form-data" action="{{ $school->exists ? route('schools.update', $school) : route('schools.store') }}" class="card"><div class="card-body row g-3">
    @csrf @if($school->exists) @method('PUT') @endif
    @foreach(['name' => 'ឈ្មោះសាលា *', 'code' => 'កូដសាលា *', 'department_name' => 'មន្ទីរអប់រំ', 'office_name' => 'ការិយាល័យអប់រំ', 'province' => 'ខេត្ត/រាជធានី', 'district' => 'ស្រុក/ខណ្ឌ', 'commune' => 'ឃុំ/សង្កាត់', 'village' => 'ភូមិ', 'address' => 'អាសយដ្ឋាន', 'phone' => 'លេខទូរស័ព្ទ', 'principal_name' => 'ឈ្មោះនាយកសាលា', 'principal_title' => 'តួនាទីប្រធាន (សម្រាប់ហត្ថលេខា)'] as $k => $label)
        <div class="col-md-4"><label class="form-label small mb-0">{{ $label }}</label><input name="{{ $k }}" value="{{ old($k, $school->$k) }}" class="form-control" @if(in_array($k, ['name', 'code'])) required @endif @if($k === 'code' && $school->exists && !auth()->user()->isSuperAdmin()) readonly @endif></div>
    @endforeach
    <div class="col-md-4"><label class="form-label small mb-0">ឡូហ្គោសាលា</label><input type="file" name="logo_file" accept="image/*" class="form-control">@if($school->logo)<img src="{{ asset('storage/'.$school->logo) }}" style="height:60px" class="mt-1">@endif</div>
    @if(auth()->user()->isSuperAdmin())
        <div class="col-md-4"><label class="form-label small mb-0">ស្ថានភាព</label><select name="status" class="form-select"><option value="active" @selected($school->status !== 'suspended')>សកម្ម</option><option value="suspended" @selected($school->status === 'suspended')>ផ្អាក (គណនីទាំងអស់ចូលមិនបាន)</option></select></div>
    @endif
    @if($school->exists)<div class="col-md-4"><label class="form-label small mb-0">ឆ្នាំសិក្សាបច្ចុប្បន្ន</label><div class="form-control bg-light">{{ $school->currentYear()?->name }} <a href="{{ route('years.index') }}" class="small">គ្រប់គ្រង</a></div></div>@endif
    <div class="col-12"><button class="btn btn-primary"><i class="bi bi-save"></i> រក្សាទុក</button></div>
</div></form>
@endsection

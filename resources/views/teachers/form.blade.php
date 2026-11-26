@extends('layouts.app')
@section('title', 'ព័ត៌មានគ្រូ')
@section('content')
<div class="page-head"><h1 class="page-title">{{ $teacher->exists ? 'កែប្រែព័ត៌មានគ្រូ' : 'បញ្ចូលគ្រូថ្មី' }}</h1></div>
<form method="POST" action="{{ $teacher->exists ? route('teachers.update', $teacher) : route('teachers.store') }}" class="card"><div class="card-body row g-3">
    @csrf @if($teacher->exists) @method('PUT') @endif
    <div class="col-md-2"><label class="form-label small mb-0">អត្តលេខ *</label><input name="teacher_code" value="{{ old('teacher_code', $teacher->teacher_code) }}" class="form-control" required></div>
    <div class="col-md-4"><label class="form-label small mb-0">គោត្តនាម និងនាម *</label><input name="full_name" value="{{ old('full_name', $teacher->full_name) }}" class="form-control" required></div>
    <div class="col-md-2"><label class="form-label small mb-0">ភេទ</label><select name="gender" class="form-select">@foreach(['ប្រុស', 'ស្រី'] as $g)<option @selected(old('gender', $teacher->gender) === $g)>{{ $g }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label small mb-0">ថ្ងៃកំណើត</label><input type="date" name="date_of_birth" value="{{ old('date_of_birth', $teacher->date_of_birth?->format('Y-m-d')) }}" class="form-control"></div>
    <div class="col-md-2"><label class="form-label small mb-0">ទូរស័ព្ទ</label><input name="phone" value="{{ old('phone', $teacher->phone) }}" class="form-control"></div>
    <div class="col-md-4"><label class="form-label small mb-0">អាសយដ្ឋាន</label><input name="address" value="{{ old('address', $teacher->address) }}" class="form-control"></div>
    <div class="col-md-3"><label class="form-label small mb-0">កម្រិតវប្បធម៌/វិជ្ជាជីវៈ</label><input name="qualification" value="{{ old('qualification', $teacher->qualification) }}" class="form-control"></div>
    <div class="col-md-3"><label class="form-label small mb-0">តួនាទី</label><input name="position" value="{{ old('position', $teacher->position) }}" class="form-control" placeholder="គ្រូបង្រៀន / នាយករង ..."></div>
    <div class="col-md-2"><label class="form-label small mb-0">ប្រភេទបុគ្គលិក</label><select name="employment_type" class="form-select">@foreach(['ក្របខ័ណ្ឌ', 'កិច្ចសន្យា', 'កិច្ចព្រមព្រៀង', 'ផ្សេងៗ'] as $o)<option @selected(old('employment_type', $teacher->employment_type) === $o)>{{ $o }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label small mb-0">ស្ថានភាព</label><select name="employment_status" class="form-select">@foreach(['active' => 'កំពុងបង្រៀន', 'leave' => 'ច្បាប់', 'inactive' => 'ឈប់'] as $k => $v)<option value="{{ $k }}" @selected(old('employment_status', $teacher->employment_status) === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-12"><hr class="my-1"><strong class="small">គណនីចូលប្រព័ន្ធ (ស្រេចចិត្ត)</strong></div>
    <div class="col-md-4"><label class="form-label small mb-0">Username</label><input name="account_username" value="{{ old('account_username', $teacher->user?->username) }}" class="form-control" pattern="[A-Za-z0-9_\-]+"></div>
    <div class="col-md-4"><label class="form-label small mb-0">ពាក្យសម្ងាត់ {{ $teacher->user ? '(ទុកទទេ បើមិនប្ដូរ)' : '' }}</label><input type="password" name="account_password" class="form-control" minlength="8" autocomplete="new-password"></div>
    <div class="col-12"><button class="btn btn-primary">រក្សាទុក</button> <a href="{{ route('teachers.index') }}" class="btn btn-light">បោះបង់</a></div>
</div></form>
@endsection

@extends('layouts.app')
@section('title', 'គណនី')
@section('content')
<div class="page-head"><h1 class="page-title">{{ $user->exists ? 'កែប្រែគណនី' : 'បង្កើតគណនីថ្មី' }}</h1></div>
<form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card" style="max-width:760px"><div class="card-body row g-3">
    @csrf @if($user->exists) @method('PUT') @endif
    <div class="col-md-6"><label class="form-label small mb-0">ឈ្មោះពេញ *</label><input name="name" value="{{ old('name', $user->name) }}" class="form-control" required></div>
    <div class="col-md-6"><label class="form-label small mb-0">Username * (អក្សរឡាតាំង)</label><input name="username" value="{{ old('username', $user->username) }}" class="form-control" required pattern="[A-Za-z0-9_\-]+"></div>
    <div class="col-md-6"><label class="form-label small mb-0">អ៊ីមែល</label><input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control"></div>
    <div class="col-md-6"><label class="form-label small mb-0">លេខទូរស័ព្ទ</label><input name="phone" value="{{ old('phone', $user->phone) }}" class="form-control"></div>
    <div class="col-md-4"><label class="form-label small mb-0">តួនាទី *</label><select name="role" class="form-select">@foreach($roles as $k => $v)<option value="{{ $k }}" @selected(old('role', $user->role) === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label small mb-0">ស្ថានភាព</label><select name="status" class="form-select">@foreach(\App\Models\User::STATUSES as $k => $v)<option value="{{ $k }}" @selected(old('status', $user->status) === $k)>{{ $v }}</option>@endforeach</select></div>
    @if(auth()->user()->isSuperAdmin())
        <div class="col-md-4"><label class="form-label small mb-0">សាលា</label><select name="school_id" class="form-select"><option value="">— (Super Admin) —</option>@foreach($schools as $s)<option value="{{ $s->id }}" @selected(old('school_id', $user->school_id ?? \App\Support\Context::schoolId()) == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
    @endif
    <div class="col-md-6"><label class="form-label small mb-0">ពាក្យសម្ងាត់ {{ $user->exists ? '(ទុកទទេ បើមិនប្ដូរ)' : '*' }}</label><input type="password" name="password" class="form-control" minlength="8" @required(!$user->exists) autocomplete="new-password"></div>
    <div class="col-12 small text-muted">គណនីគ្រូ គួរភ្ជាប់ជាមួយព័ត៌មានគ្រូនៅទំព័រ <a href="{{ route('teachers.index') }}">គ្រូ និងបុគ្គលិក</a> ដើម្បីកំណត់ថ្នាក់ដែលគាត់អាចចូលប្រើបាន។</div>
    <div class="col-12"><button class="btn btn-primary">រក្សាទុក</button> <a href="{{ route('users.index') }}" class="btn btn-light">បោះបង់</a></div>
</div></form>
@endsection

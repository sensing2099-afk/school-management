@extends('layouts.app')
@section('title', 'ប្ដូរពាក្យសម្ងាត់')
@section('content')
<div class="page-head"><h1 class="page-title">គណនីរបស់ខ្ញុំ</h1></div>
<div class="card" style="max-width:520px"><div class="card-body">
    <p class="mb-3"><strong>{{ $user->name }}</strong> · {{ $user->username }} · {{ \App\Models\User::ROLES[$user->role] }}</p>
    <form method="POST" action="{{ route('profile.password') }}">@csrf @method('PUT')
        <div class="mb-2"><label class="form-label">ពាក្យសម្ងាត់បច្ចុប្បន្ន</label><input type="password" name="current_password" class="form-control" required></div>
        <div class="mb-2"><label class="form-label">ពាក្យសម្ងាត់ថ្មី (យ៉ាងតិច ៨ តួ)</label><input type="password" name="password" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">បញ្ជាក់ពាក្យសម្ងាត់ថ្មី</label><input type="password" name="password_confirmation" class="form-control" required></div>
        <button class="btn btn-primary">រក្សាទុក</button>
    </form>
</div></div>
@endsection

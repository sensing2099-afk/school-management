@extends('layouts.app')
@section('title', 'ផែនការ')
@section('content')
@php
    $templates = [
        'one_year' => "<h3>១. គោលបំណង</h3><p>...</p><h3>២. សកម្មភាពតាមខែ</h3><table border='1' style='width:100%;border-collapse:collapse'><tr><th>ខែ</th><th>សកម្មភាព</th><th>សូចនាករ</th><th>អ្នកទទួលខុសត្រូវ</th></tr><tr><td>វិច្ឆិកា</td><td></td><td></td><td></td></tr></table>",
        'three_year' => "<h3>១. ស្ថានភាពបច្ចុប្បន្ន</h3><p>...</p><h3>២. គោលដៅ ៣ ឆ្នាំ</h3><table border='1' style='width:100%;border-collapse:collapse'><tr><th>គោលដៅ</th><th>ឆ្នាំទី១</th><th>ឆ្នាំទី២</th><th>ឆ្នាំទី៣</th></tr><tr><td></td><td></td><td></td><td></td></tr></table>",
        'quarterly' => "<table border='1' style='width:100%;border-collapse:collapse'><tr><th>សប្ដាហ៍</th><th>មុខវិជ្ជា</th><th>មេរៀន</th><th>សកម្មភាព</th></tr><tr><td>១</td><td></td><td></td><td></td></tr></table>",
        'monthly' => "<table border='1' style='width:100%;border-collapse:collapse'><tr><th>ថ្ងៃ</th><th>មុខវិជ្ជា</th><th>មេរៀន</th><th>ផ្សេងៗ</th></tr><tr><td></td><td></td><td></td><td></td></tr></table>",
        'student_plan' => "<p>ឈ្មោះសិស្ស៖ ...</p><h3>ចំណុចខ្លាំង</h3><p>...</p><h3>ចំណុចត្រូវកែលម្អ</h3><p>...</p><h3>វិធានការជួយ</h3><p>...</p>",
    ];
@endphp
<div class="page-head"><h1 class="page-title">{{ $plan->exists ? 'កែប្រែផែនការ' : 'បង្កើត'.\App\Models\TeachingPlan::TYPES[$plan->plan_type] }}</h1></div>
<form method="POST" action="{{ $plan->exists ? route('plans.update', $plan) : route('plans.store') }}" class="card"><div class="card-body row g-2">
    @csrf @if($plan->exists) @method('PUT') @endif
    <div class="col-md-3"><label class="form-label small mb-0">ប្រភេទ</label><select name="plan_type" class="form-select">@foreach(\App\Models\TeachingPlan::TYPES as $k => $v)<option value="{{ $k }}" @selected($plan->plan_type === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-md-5"><label class="form-label small mb-0">ចំណងជើង</label><input name="title" value="{{ old('title', $plan->title) }}" class="form-control" required></div>
    <div class="col-md-2"><label class="form-label small mb-0">រយៈពេល</label><input name="period_label" value="{{ old('period_label', $plan->period_label) }}" class="form-control" placeholder="ឧ. ត្រីមាសទី១"></div>
    <div class="col-md-2"><label class="form-label small mb-0">ថ្នាក់</label><select name="classroom_id" class="form-select"><option value="">—</option>@foreach($classrooms as $c)<option value="{{ $c->id }}" @selected($plan->classroom_id == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-12"><label class="form-label small mb-0">ខ្លឹមសារ</label>
        <div id="editor" contenteditable="true" class="form-control" style="min-height:360px;overflow:auto">{!! old('content', $plan->content ?: $templates[$plan->plan_type] ?? '') !!}</div>
        <input type="hidden" name="content" id="contentField"></div>
    <div class="col-md-3"><label class="form-label small mb-0">ស្ថានភាព</label><select name="status" class="form-select">@foreach(\App\Models\TeachingPlan::STATUSES as $k => $v)@if($k !== 'approved' || auth()->user()->hasRole('super_admin', 'school_admin'))<option value="{{ $k }}" @selected($plan->status === $k)>{{ $v }}</option>@endif @endforeach</select></div>
    <div class="col-12"><button class="btn btn-primary">រក្សាទុក</button></div>
</div></form>
@endsection
@push('scripts')
<script>document.querySelector('form.card').addEventListener('submit', () => document.getElementById('contentField').value = document.getElementById('editor').innerHTML);</script>
@endpush

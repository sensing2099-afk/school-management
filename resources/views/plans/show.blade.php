@extends('layouts.app')
@section('title', $plan->title)
@section('content')
<div class="page-head no-print"><h1 class="page-title">{{ $plan->title }}</h1>
    <div class="d-flex gap-2"><button class="btn btn-outline-primary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> បោះពុម្ព</button>
    @unless(auth()->user()->hasRole('viewer'))<a href="{{ route('plans.edit', $plan) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> កែប្រែ</a>
    <form method="POST" action="{{ route('plans.destroy', $plan) }}" data-confirm="លុបផែនការនេះ?">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button></form>@endunless</div></div>
<div class="card"><div class="card-body">
    <div class="doc-title">{{ \App\Models\TeachingPlan::TYPES[$plan->plan_type] }}៖ {{ $plan->title }}</div>
    <p class="text-center small">{{ $plan->period_label }} {{ $plan->classroom ? '· '.$plan->classroom->name : '' }} · {{ \App\Models\TeachingPlan::STATUSES[$plan->status] }}</p>
    <div class="plan-content">{!! clean_html($plan->content) !!}</div>
</div></div>
@endsection

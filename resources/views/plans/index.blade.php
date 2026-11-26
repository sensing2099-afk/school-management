@extends('layouts.app')
@section('title', 'ផែនការបង្រៀន')
@section('content')
<div class="page-head"><h1 class="page-title">ផែនការបង្រៀន និងការគ្រប់គ្រងអប់រំ</h1>
    <div class="dropdown"><button class="btn btn-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-plus"></i> បង្កើតផែនការ</button>
        <ul class="dropdown-menu dropdown-menu-end">@foreach(\App\Models\TeachingPlan::TYPES as $k => $v)<li><a class="dropdown-item" href="{{ route('plans.create', ['type' => $k]) }}">{{ $v }}</a></li>@endforeach</ul></div></div>
<ul class="nav nav-pills mb-3 small">
    <li class="nav-item"><a class="nav-link {{ !request('type') ? 'active' : '' }}" href="{{ route('plans.index') }}">ទាំងអស់</a></li>
    @foreach(\App\Models\TeachingPlan::TYPES as $k => $v)<li class="nav-item"><a class="nav-link {{ request('type') === $k ? 'active' : '' }}" href="{{ route('plans.index', ['type' => $k]) }}">{{ $v }}</a></li>@endforeach
</ul>
<div class="card"><table class="table table-hover mb-0"><thead><tr><th>ចំណងជើង</th><th>ប្រភេទ</th><th>រយៈពេល</th><th>ថ្នាក់</th><th>អ្នកបង្កើត</th><th>ស្ថានភាព</th><th>កែប្រែចុងក្រោយ</th></tr></thead><tbody>
@forelse($plans as $p)
    <tr><td><a href="{{ route('plans.show', $p) }}">{{ $p->title }}</a></td><td>{{ \App\Models\TeachingPlan::TYPES[$p->plan_type] }}</td><td>{{ $p->period_label }}</td><td>{{ $p->classroom?->name }}</td><td>{{ $p->user?->name }}</td>
        <td><span class="badge {{ ['draft' => 'text-bg-secondary', 'submitted' => 'text-bg-warning', 'approved' => 'text-bg-success'][$p->status] }}">{{ \App\Models\TeachingPlan::STATUSES[$p->status] }}</span></td><td class="small">{{ $p->updated_at->format('d-m-Y') }}</td></tr>
@empty<tr><td colspan="7" class="text-center text-muted py-4">មិនទាន់មានផែនការ</td></tr>@endforelse
</tbody></table></div>
<div class="mt-2">{{ $plans->links() }}</div>
@endsection

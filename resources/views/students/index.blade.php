@extends('layouts.app')
@section('title', 'បញ្ជីសិស្ស')
@section('content')
@php $u = auth()->user(); @endphp
<div class="page-head">
    <div><h1 class="page-title">បញ្ជីរាយនាមសិស្ស</h1><div class="text-muted small">ឆ្នាំសិក្សា {{ $year->name }} · រកឃើញ {{ km($students->total()) }} នាក់</div></div>
    <div class="d-flex gap-2 no-print">
        @unless($u->hasRole('viewer'))<a href="{{ route('students.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-person-plus"></i> បញ្ចូលសិស្ស</a>@endunless
        <a href="{{ route('students.export', request()->query()) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel"></i> នាំចេញ Excel</a>
        @if(request('classroom_id'))<a target="_blank" href="{{ route('students.print', ['classroom_id' => request('classroom_id')]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-printer"></i> បោះពុម្ពប្រវត្តិរូបទាំងថ្នាក់</a>@endif
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer"></i> បោះពុម្ពបញ្ជី</button>
    </div>
</div>
<form class="filters card card-body py-2 mb-3 d-flex flex-row flex-wrap gap-2 align-items-end" method="GET">
    <div><label class="form-label small mb-0">ស្វែងរក</label><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="ឈ្មោះ ឬអត្តលេខ"></div>
    <div><label class="form-label small mb-0">ភេទ</label><select name="gender" class="form-select form-select-sm"><option value="">ទាំងអស់</option><option @selected(request('gender') === 'ប្រុស')>ប្រុស</option><option @selected(request('gender') === 'ស្រី')>ស្រី</option></select></div>
    <div><label class="form-label small mb-0">កម្រិតថ្នាក់</label><select name="grade" class="form-select form-select-sm"><option value="">ទាំងអស់</option>@foreach(range(1, 6) as $g)<option value="{{ $g }}" @selected(request('grade') == $g)>ថ្នាក់ទី{{ km($g) }}</option>@endforeach</select></div>
    <div><label class="form-label small mb-0">ថ្នាក់</label><select name="classroom_id" class="form-select form-select-sm"><option value="">ទាំងអស់</option>@foreach($classrooms as $c)<option value="{{ $c->id }}" @selected(request('classroom_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div><label class="form-label small mb-0">ស្ថានភាព</label><select name="status" class="form-select form-select-sm"><option value="">ទាំងអស់</option>@foreach(\App\Models\Student::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div><label class="form-label small mb-0">តម្រៀប</label><select name="sort" class="form-select form-select-sm">
        @foreach(['name' => 'ឈ្មោះ (ក-អ)', 'code' => 'អត្តលេខ', 'dob' => 'ថ្ងៃកំណើត', 'class' => 'ថ្នាក់'] as $k => $v)<option value="{{ $k }}" @selected(request('sort', 'name') === $k)>{{ $v }}</option>@endforeach</select></div>
    @unless($u->isTeacher())<div class="form-check ms-2 mb-1"><input class="form-check-input" type="checkbox" name="enrolled" value="no" id="ne" @checked(request('enrolled') === 'no')><label class="form-check-label small" for="ne">មិនទាន់ចុះថ្នាក់</label></div>
    <div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="archived" value="1" id="ar" @checked(request('archived'))><label class="form-check-label small" for="ar">បណ្ណសារ</label></div>@endunless
    <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
    <a href="{{ route('students.index') }}" class="btn btn-sm btn-light">សម្អាត</a>
</form>
<div class="print-only text-center mb-2"><span class="moul">បញ្ជីរាយនាមសិស្ស</span> ឆ្នាំសិក្សា {{ $year->name }}</div>
<div class="card"><div class="table-responsive">
<table class="table table-hover table-striped align-middle mb-0">
    <thead><tr><th>ល.រ</th><th class="no-print"></th><th>អត្តលេខ</th><th>គោត្តនាម នាម</th><th>ភេទ</th><th>ថ្ងៃខែឆ្នាំកំណើត</th><th class="num">អាយុ</th><th>ថ្នាក់</th><th>ទីកន្លែងកំណើត</th><th>ឪពុក / ម្ដាយ</th><th>ស្ថានភាព</th><th class="no-print"></th></tr></thead>
    <tbody>
    @forelse($students as $i => $s)
        <tr>
            <td>{{ km($students->firstItem() + $i) }}</td>
            <td class="no-print">@if($s->photo)<img src="{{ asset('storage/'.$s->photo) }}" class="photo-thumb">@else<div class="photo-thumb d-grid" style="place-items:center"><i class="bi bi-person text-muted"></i></div>@endif</td>
            <td>{{ $s->student_code }}</td>
            <td><a href="{{ route('students.show', $s) }}" class="fw-semibold text-decoration-none">{{ $s->full_name }}</a>@if($s->latin_name)<div class="small text-muted">{{ $s->latin_name }}</div>@endif</td>
            <td>{{ $s->gender }}</td>
            <td>{{ $s->date_of_birth?->format('d-m-Y') }}</td>
            <td class="num">{{ km($s->age) }}</td>
            <td>{{ $s->grade_level ? 'ថ្នាក់ទី'.km($s->grade_level).'«'.$s->section.'»' : '—' }}</td>
            <td class="small">{{ collect([$s->birth_village, $s->birth_commune, $s->birth_district])->filter()->join(' · ') }}</td>
            <td class="small">{{ $s->father_name }}<br>{{ $s->mother_name }}</td>
            <td><span class="badge {{ $s->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ \App\Models\Student::STATUSES[$s->status] ?? $s->status }}</span></td>
            <td class="no-print text-nowrap">
                @if($s->trashed())
                    <form method="POST" action="{{ route('students.restore', $s->id) }}">@csrf<button class="btn btn-sm btn-outline-success">ស្ដារ</button></form>
                @else
                    <a class="btn btn-sm btn-light" target="_blank" href="{{ route('students.show', $s) }}" title="ប្រវត្តិរូប"><i class="bi bi-printer"></i></a>
                    @unless($u->hasRole('viewer'))<a class="btn btn-sm btn-light" href="{{ route('students.edit', $s) }}" title="កែប្រែ"><i class="bi bi-pencil"></i></a>@endunless
                    @if($u->hasRole('super_admin', 'school_admin'))
                        <form method="POST" action="{{ route('students.destroy', $s) }}" class="d-inline" data-confirm="ដាក់សិស្ស {{ $s->full_name }} ក្នុងបណ្ណសារ? (ពិន្ទុ និងអវត្តមាននៅដដែល)">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger" title="បណ្ណសារ"><i class="bi bi-archive"></i></button></form>
                    @endif
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="12" class="text-center text-muted py-4">មិនមានសិស្ស</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
<div class="mt-3 no-print">{{ $students->links() }}</div>
@endsection

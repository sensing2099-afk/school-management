@extends('layouts.app')
@section('title', 'សាលាទាំងអស់')
@section('content')
<div class="page-head"><h1 class="page-title">សាលាទាំងអស់</h1><a href="{{ route('schools.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus"></i> បង្កើតសាលា</a></div>
<div class="card"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>កូដ</th><th>ឈ្មោះសាលា</th><th>ទីតាំង</th><th>នាយក</th><th class="num">សិស្ស</th><th class="num">គ្រូ</th><th class="num">គណនី</th><th>ស្ថានភាព</th><th></th></tr></thead>
    <tbody>@foreach($schools as $s)
        <tr><td>{{ $s->code }}</td><td class="fw-semibold">{{ $s->name }}</td><td class="small">{{ collect([$s->commune, $s->district, $s->province])->filter()->join(' · ') }}</td><td>{{ $s->principal_name }}</td>
            <td class="num">{{ km($s->students_count) }}</td><td class="num">{{ km($s->teachers_count) }}</td><td class="num">{{ km($s->users_count) }}</td>
            <td><span class="badge {{ $s->status === 'active' ? 'text-bg-success' : 'text-bg-danger' }}">{{ $s->status === 'active' ? 'សកម្ម' : 'ផ្អាក' }}</span></td>
            <td class="text-nowrap"><form method="POST" action="{{ route('context.switch') }}" class="d-inline">@csrf<input type="hidden" name="school_id" value="{{ $s->id }}"><button class="btn btn-sm btn-light" title="ប្ដូរទៅសាលានេះ"><i class="bi bi-box-arrow-in-right"></i></button></form>
                <a href="{{ route('schools.edit', $s) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>
                <form method="POST" action="{{ route('schools.destroy', $s) }}" class="d-inline" data-confirm="លុបសាលា {{ $s->name }} និងទិន្នន័យទាំងអស់? មិនអាចត្រឡប់វិញបានទេ!">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form></td></tr>
    @endforeach</tbody>
</table></div>
@endsection

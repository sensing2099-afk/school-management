@extends('layouts.app')
@section('title', 'គ្រូ និងបុគ្គលិក')
@section('content')
<div class="page-head"><h1 class="page-title">គ្រូ និងបុគ្គលិក</h1><a href="{{ route('teachers.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus"></i> បញ្ចូលគ្រូ</a></div>
<div class="card"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>អត្តលេខ</th><th>ឈ្មោះ</th><th>ភេទ</th><th>តួនាទី</th><th>កម្រិតវប្បធម៌</th><th>ទូរស័ព្ទ</th><th>ថ្នាក់បន្ទុក</th><th>គណនី</th><th>ស្ថានភាព</th><th></th></tr></thead>
    <tbody>@forelse($teachers as $t)
        <tr><td>{{ $t->teacher_code }}</td><td class="fw-semibold">{{ $t->full_name }}</td><td>{{ $t->gender }}</td><td>{{ $t->position }}</td><td>{{ $t->qualification }}</td><td>{{ $t->phone }}</td>
            <td>{{ $t->homeroomClassrooms->map->name->join(', ') }}</td><td>{!! $t->user ? '<code>'.e($t->user->username).'</code>' : '<span class="text-muted small">គ្មាន</span>' !!}</td>
            <td><span class="badge {{ $t->employment_status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ['active' => 'កំពុងបង្រៀន', 'inactive' => 'ឈប់', 'leave' => 'ច្បាប់'][$t->employment_status] ?? $t->employment_status }}</span></td>
            <td class="text-nowrap"><a href="{{ route('teachers.edit', $t) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>
                <form method="POST" action="{{ route('teachers.destroy', $t) }}" class="d-inline" data-confirm="បិទគ្រូនេះ?">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-person-x"></i></button></form></td></tr>
    @empty<tr><td colspan="10" class="text-center text-muted py-4">មិនទាន់មានគ្រូ</td></tr>@endforelse</tbody>
</table></div>
<p class="small text-muted mt-2">ការកំណត់គ្រូបន្ទុកថ្នាក់ ធ្វើនៅទំព័រ <a href="{{ route('classrooms.index') }}">ថ្នាក់រៀន</a>។ ការកំណត់គ្រូតាមមុខវិជ្ជា ចុចប៊ូតុង "មុខវិជ្ជា" នៃថ្នាក់នីមួយៗ។</p>
@endsection

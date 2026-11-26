@extends('layouts.app')
@section('title', 'ថ្នាក់រៀន')
@section('content')
<div class="page-head"><h1 class="page-title">ថ្នាក់រៀន · ឆ្នាំសិក្សា {{ $year->name }}</h1></div>
<div class="row g-3">
<div class="col-lg-8"><div class="card"><table class="table align-middle mb-0">
    <thead><tr><th>ថ្នាក់</th><th>បន្ទប់</th><th>គ្រូបន្ទុកថ្នាក់</th><th>ពេល/ថ្ងៃ</th><th class="num">សិស្ស</th><th></th></tr></thead>
    <tbody>@forelse($classrooms as $c)
    <tr>
        <td class="text-nowrap"><select form="cf{{ $c->id }}" name="grade_level" class="form-select form-select-sm d-inline-block" style="width:auto">@foreach(range(1, 6) as $g)<option value="{{ $g }}" @selected($c->grade_level == $g)>ទី{{ km($g) }}</option>@endforeach</select>
            <input form="cf{{ $c->id }}" name="section" value="{{ $c->section }}" class="form-control form-control-sm d-inline-block" style="width:4rem"></td>
        <td><input form="cf{{ $c->id }}" name="room_name" value="{{ $c->room_name }}" class="form-control form-control-sm" style="width:7rem"></td>
        <td><select form="cf{{ $c->id }}" name="homeroom_teacher_id" class="form-select form-select-sm"><option value="">—</option>@foreach($teachers as $t)<option value="{{ $t->id }}" @selected($c->homeroom_teacher_id == $t->id)>{{ $t->full_name }}</option>@endforeach</select></td>
        <td><select form="cf{{ $c->id }}" name="sessions_per_day" class="form-select form-select-sm" style="width:auto"><option value="1" @selected($c->sessions_per_day == 1)>១ ពេល</option><option value="2" @selected($c->sessions_per_day == 2)>២ ពេល</option></select></td>
        <td class="num"><a href="{{ route('students.index', ['classroom_id' => $c->id]) }}">{{ km($c->students_count) }}</a></td>
        <td class="text-nowrap"><form id="cf{{ $c->id }}" method="POST" action="{{ route('classrooms.update', $c) }}" class="d-inline">@csrf @method('PUT')<button class="btn btn-sm btn-primary" title="រក្សាទុក"><i class="bi bi-save"></i></button></form>
            <a href="{{ route('classrooms.subjects', $c) }}" class="btn btn-sm btn-light" title="គ្រូតាមមុខវិជ្ជា">មុខវិជ្ជា</a>
            <a href="{{ route('classrooms.promote.form', $c) }}" class="btn btn-sm btn-light" title="ឡើងថ្នាក់/ត្រួតថ្នាក់"><i class="bi bi-arrow-up-right-circle"></i> ឡើងថ្នាក់</a>
            @if(!$c->students_count)<form method="POST" action="{{ route('classrooms.destroy', $c) }}" class="d-inline" data-confirm="លុបថ្នាក់នេះ?">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>@endif
        </td>
    </tr>
    @empty<tr><td colspan="6" class="text-center text-muted py-4">មិនទាន់មានថ្នាក់</td></tr>@endforelse</tbody>
</table></div></div>
<div class="col-lg-4"><form method="POST" action="{{ route('classrooms.store') }}" class="card">@csrf
    <div class="card-header">បង្កើតថ្នាក់ថ្មី</div><div class="card-body row g-2">
        <div class="col-6"><label class="form-label small mb-0">កម្រិតថ្នាក់</label><select name="grade_level" class="form-select">@foreach(range(1, 6) as $g)<option value="{{ $g }}">ថ្នាក់ទី{{ km($g) }}</option>@endforeach</select></div>
        <div class="col-6"><label class="form-label small mb-0">ផ្នែក (ក ខ គ)</label><input name="section" class="form-control" required value="ក"></div>
        <div class="col-6"><label class="form-label small mb-0">បន្ទប់</label><input name="room_name" class="form-control"></div>
        <div class="col-6"><label class="form-label small mb-0">ពេល/ថ្ងៃ (អវត្តមាន)</label><select name="sessions_per_day" class="form-select"><option value="1">១ ពេល</option><option value="2">២ ពេល</option></select></div>
        <div class="col-12"><label class="form-label small mb-0">គ្រូបន្ទុកថ្នាក់</label><select name="homeroom_teacher_id" class="form-select"><option value="">—</option>@foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->full_name }}</option>@endforeach</select></div>
        <div class="col-12"><button class="btn btn-primary w-100">បង្កើត</button></div>
    </div></form></div>
</div>
@endsection

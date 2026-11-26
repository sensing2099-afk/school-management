@extends('layouts.app')
@section('title', $student->exists ? 'កែប្រែសិស្ស' : 'បញ្ចូលសិស្សថ្មី')
@php
    $f = fn ($name, $label, $type = 'text', $col = 'col-md-3', $extra = '') => '<div class="'.$col.'"><label class="form-label small mb-0">'.$label.'</label><input type="'.$type.'" name="'.$name.'" value="'.e(old($name, $type === 'date' ? optional($student->{$name})->format('Y-m-d') : $student->{$name})).'" class="form-control form-control-sm" '.$extra.'></div>';
@endphp
@section('content')
<div class="page-head"><h1 class="page-title">{{ $student->exists ? 'កែប្រែព័ត៌មានសិស្ស៖ '.$student->full_name : 'បញ្ចូលសិស្សថ្មី' }}</h1></div>
<form method="POST" enctype="multipart/form-data" action="{{ $student->exists ? route('students.update', $student) : route('students.store') }}">
    @csrf @if($student->exists) @method('PUT') @endif
    <div class="card mb-3"><div class="card-header">១. ព័ត៌មានផ្ទាល់ខ្លួន</div><div class="card-body row g-2">
        {!! $f('student_code', 'អត្តលេខ *', 'text', 'col-md-2', 'required') !!}
        {!! $f('last_name', 'នាមត្រកូល *', 'text', 'col-md-2', 'required') !!}
        {!! $f('first_name', 'នាមខ្លួន *', 'text', 'col-md-2', 'required') !!}
        {!! $f('latin_name', 'ឈ្មោះឡាតាំង', 'text', 'col-md-2') !!}
        <div class="col-md-2"><label class="form-label small mb-0">ភេទ *</label><select name="gender" class="form-select form-select-sm">@foreach(['ប្រុស', 'ស្រី'] as $g)<option @selected(old('gender', $student->gender) === $g)>{{ $g }}</option>@endforeach</select></div>
        {!! $f('date_of_birth', 'ថ្ងៃខែឆ្នាំកំណើត', 'date', 'col-md-2') !!}
        <div class="col-md-2"><label class="form-label small mb-0">អាយុ (គណនាស្វ័យប្រវត្តិ)</label><input class="form-control form-control-sm" id="ageBox" value="{{ $student->age }}" disabled></div>
        {!! $f('phone', 'លេខទូរស័ព្ទសិស្ស', 'text', 'col-md-2') !!}
        {!! $f('ethnic_minority', 'ជនជាតិដើមភាគតិច', 'text', 'col-md-2') !!}
        {!! $f('disability', 'ប្រភេទពិការភាព', 'text', 'col-md-2') !!}
        {!! $f('height_cm', 'កម្ពស់ (cm)', 'number', 'col-md-2', 'step=0.1') !!}
        {!! $f('weight_kg', 'ទម្ងន់ (kg)', 'number', 'col-md-2', 'step=0.1') !!}
        <div class="col-md-2 d-flex gap-3 align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_orphan" value="1" @checked(old('is_orphan', $student->is_orphan))><label class="form-check-label small">កំព្រា</label></div>
            <div class="form-check"><input class="form-check-input" type="checkbox" name="has_poor_card" value="1" @checked(old('has_poor_card', $student->has_poor_card))><label class="form-check-label small">បណ្ណក្រីក្រ</label></div></div>
        <div class="col-md-4"><label class="form-label small mb-0">រូបថតសិស្ស (៤x៦)</label><input type="file" name="photo_file" accept="image/*" class="form-control form-control-sm">@if($student->photo)<img src="{{ asset('storage/'.$student->photo) }}" class="mt-1" style="height:70px">@endif</div>
    </div></div>

    <div class="card mb-3"><div class="card-header">២. ទីកន្លែងកំណើត និងអាសយដ្ឋានបច្ចុប្បន្ន</div><div class="card-body row g-2">
        {!! $f('birth_village', 'ភូមិកំណើត') !!} {!! $f('birth_commune', 'ឃុំ/សង្កាត់កំណើត') !!} {!! $f('birth_district', 'ស្រុក/ខណ្ឌកំណើត') !!} {!! $f('birth_province', 'ខេត្ត/រាជធានីកំណើត') !!}
        <div class="col-12"><button type="button" class="btn btn-link btn-sm p-0" onclick="['village','commune','district','province'].forEach(k=>document.querySelector('[name=current_'+k+']').value=document.querySelector('[name=birth_'+k+']').value)">↓ ចម្លងពីទីកន្លែងកំណើត</button></div>
        {!! $f('current_village', 'ភូមិបច្ចុប្បន្ន') !!} {!! $f('current_commune', 'ឃុំ/សង្កាត់បច្ចុប្បន្ន') !!} {!! $f('current_district', 'ស្រុក/ខណ្ឌបច្ចុប្បន្ន') !!} {!! $f('current_province', 'ខេត្ត/រាជធានីបច្ចុប្បន្ន') !!}
    </div></div>

    <div class="card mb-3"><div class="card-header">៣. ឪពុកម្ដាយ និងអាណាព្យាបាល</div><div class="card-body row g-2">
        {!! $f('father_name', 'ឈ្មោះឪពុក', 'text', 'col-md-4') !!} {!! $f('father_job', 'មុខរបរ', 'text', 'col-md-4') !!} {!! $f('father_phone', 'លេខទូរស័ព្ទ', 'text', 'col-md-4') !!}
        {!! $f('mother_name', 'ឈ្មោះម្ដាយ', 'text', 'col-md-4') !!} {!! $f('mother_job', 'មុខរបរ', 'text', 'col-md-4') !!} {!! $f('mother_phone', 'លេខទូរស័ព្ទ', 'text', 'col-md-4') !!}
        {!! $f('guardian_name', 'អាណាព្យាបាល', 'text', 'col-md-3') !!} {!! $f('guardian_job', 'មុខរបរ', 'text', 'col-md-3') !!} {!! $f('guardian_phone', 'លេខទូរស័ព្ទ', 'text', 'col-md-3') !!} {!! $f('guardian_address', 'អាសយដ្ឋាន', 'text', 'col-md-3') !!}
    </div></div>

    <div class="card mb-3"><div class="card-header">៤. ការសិក្សា (ឆ្នាំសិក្សា {{ \App\Support\Context::year()->name }})</div><div class="card-body row g-2">
        <div class="col-md-3"><label class="form-label small mb-0">ថ្នាក់</label><select name="classroom_id" class="form-select form-select-sm"><option value="">— មិនទាន់ចុះថ្នាក់ —</option>
            @foreach($classrooms as $c)<option value="{{ $c->id }}" @selected(old('classroom_id', $enrollment?->classroom_id ?? request('classroom_id')) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small mb-0">ប្រភេទសិស្ស</label><select name="student_type" class="form-select form-select-sm">@foreach(\App\Models\Enrollment::TYPES as $k => $v)<option value="{{ $k }}" @selected(old('student_type', $enrollment?->student_type ?? 'new') === $k)>{{ $v }}</option>@endforeach</select></div>
        {!! $f('previous_school', 'មកពីសាលា', 'text', 'col-md-3') !!}
        {!! $f('enrollment_date', 'ថ្ងៃចូលរៀន', 'date', 'col-md-2') !!}
        <div class="col-md-2"><label class="form-label small mb-0">ស្ថានភាព</label><select name="status" class="form-select form-select-sm">@foreach(\App\Models\Student::STATUSES as $k => $v)<option value="{{ $k }}" @selected(old('status', $student->status) === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="col-12"><label class="form-label small mb-0">កំណត់សម្គាល់</label><textarea name="notes" rows="2" class="form-control form-control-sm">{{ old('notes', $student->notes) }}</textarea></div>
    </div></div>
    <button class="btn btn-primary"><i class="bi bi-save"></i> រក្សាទុក</button>
    <a href="{{ route('students.index') }}" class="btn btn-light">បោះបង់</a>
</form>
@endsection
@push('scripts')
<script>
document.querySelector('[name=date_of_birth]').addEventListener('change', e => {
    const d = new Date(e.target.value), n = new Date(); let a = n.getFullYear() - d.getFullYear();
    if (n < new Date(n.getFullYear(), d.getMonth(), d.getDate())) a--; document.getElementById('ageBox').value = isNaN(a) ? '' : a;
});
</script>
@endpush

@extends('layouts.app')
@section('title', 'គ្រូតាមមុខវិជ្ជា')
@section('content')
<div class="page-head"><h1 class="page-title">គ្រូតាមមុខវិជ្ជា · {{ $classroom->name }}</h1><a href="{{ route('classrooms.index') }}" class="btn btn-light btn-sm">ត្រឡប់</a></div>
<form method="POST" action="{{ route('classrooms.subjects.save', $classroom) }}" class="card" style="max-width:720px">@csrf
<table class="table mb-0 align-middle"><thead><tr><th>មុខវិជ្ជា</th><th>ប្រភេទ</th><th>គ្រូបង្រៀន</th></tr></thead><tbody>
@foreach($subjects as $s)
    <tr><td>{{ $s->name }}</td><td class="small text-muted">{{ \App\Models\Subject::USAGES[$s->usage] }}</td>
        <td><select name="teacher[{{ $s->id }}]" class="form-select form-select-sm"><option value="">— គ្រូបន្ទុកថ្នាក់ —</option>@foreach($teachers as $t)<option value="{{ $t->id }}" @selected(($assigned[$s->id] ?? null) == $t->id)>{{ $t->full_name }}</option>@endforeach</select></td></tr>
@endforeach
</tbody></table>
<div class="card-body"><button class="btn btn-primary">រក្សាទុក</button> <span class="small text-muted">គ្រូដែលបានកំណត់ នឹងអាចចូលបញ្ចូលពិន្ទុ និងអវត្តមានក្នុងថ្នាក់នេះ។</span></div>
</form>
@endsection

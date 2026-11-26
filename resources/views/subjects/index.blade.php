@extends('layouts.app')
@section('title', 'មុខវិជ្ជា')
@section('content')
<div class="page-head"><h1 class="page-title">បញ្ជីមុខវិជ្ជា</h1></div>
<p class="small text-muted">អាចបន្ថែម បន្ថយ ឬប្ដូរមុខវិជ្ជាតាមតម្រូវការ។ មេគុណ = ទម្ងន់ក្នុងការគណនាមធ្យមភាគ (Excel ប្រើ ១ គ្រប់មុខ)។ មុខវិជ្ជាដែលគ្មានពិន្ទុក្នុងថ្នាក់ មិនរាប់ចូលមធ្យមភាគ (ដូច Excel)។</p>
<div class="row g-3">
@foreach(\App\Models\Subject::USAGES as $usage => $label)
<div class="col-lg-6"><div class="card">
    <div class="card-header">{{ $label }}</div>
    <table class="table table-sm mb-0 align-middle"><thead><tr><th>#</th><th>ក្រុម</th><th>ឈ្មោះមុខវិជ្ជា</th><th>អតិបរមា</th><th>មេគុណ</th><th>សកម្ម</th><th></th></tr></thead><tbody>
    @foreach($subjects[$usage] ?? [] as $s)
        <tr>
            <td><input form="sf{{ $s->id }}" name="sort_order" value="{{ $s->sort_order }}" class="form-control form-control-sm" style="width:3.2rem"></td>
            <td><input form="sf{{ $s->id }}" name="group_name" value="{{ $s->group_name }}" class="form-control form-control-sm" style="width:7rem"></td>
            <td><input form="sf{{ $s->id }}" name="name" value="{{ $s->name }}" class="form-control form-control-sm"></td>
            <td><input form="sf{{ $s->id }}" name="max_score" value="{{ $s->max_score + 0 }}" class="form-control form-control-sm" style="width:4rem"></td>
            <td><input form="sf{{ $s->id }}" name="coefficient" value="{{ $s->coefficient + 0 }}" class="form-control form-control-sm" style="width:3.5rem"></td>
            <td><input type="hidden" form="sf{{ $s->id }}" name="is_active" value="0"><input type="checkbox" form="sf{{ $s->id }}" name="is_active" value="1" class="form-check-input" @checked($s->is_active)></td>
            <td class="text-nowrap"><form id="sf{{ $s->id }}" method="POST" action="{{ route('subjects.update', $s) }}" class="d-inline">@csrf @method('PUT')<input type="hidden" name="usage" value="{{ $usage }}"><button class="btn btn-sm btn-primary"><i class="bi bi-save"></i></button></form>
                <form method="POST" action="{{ route('subjects.destroy', $s) }}" class="d-inline" data-confirm="លុប/បិទមុខវិជ្ជា {{ $s->name }}?">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form></td></tr>
    @endforeach
        <tr class="table-light">
            <td></td><td><input form="new{{ $usage }}" name="group_name" class="form-control form-control-sm" placeholder="ក្រុម" style="width:7rem"></td><td><input form="new{{ $usage }}" name="name" class="form-control form-control-sm" placeholder="មុខវិជ្ជាថ្មី" required></td>
            <td><input form="new{{ $usage }}" name="max_score" value="10" class="form-control form-control-sm" style="width:4rem"></td><td><input form="new{{ $usage }}" name="coefficient" value="1" class="form-control form-control-sm" style="width:3.5rem"></td><td></td>
            <td><form id="new{{ $usage }}" method="POST" action="{{ route('subjects.store') }}">@csrf<input type="hidden" name="usage" value="{{ $usage }}"><input type="hidden" name="is_active" value="1"><button class="btn btn-sm btn-success"><i class="bi bi-plus"></i></button></form></td></tr>
    </tbody></table>
</div></div>
@endforeach
</div>
@endsection

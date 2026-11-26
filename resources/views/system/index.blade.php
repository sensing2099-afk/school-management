@extends('layouts.app')
@section('title', 'ប្រព័ន្ធ')
@section('content')
<div class="page-head"><h1 class="page-title">ការកំណត់ប្រព័ន្ធ និងការបម្រុងទុក</h1></div>
<div class="row g-3">
<div class="col-lg-4"><form method="POST" action="{{ route('system.save') }}" class="card">@csrf @method('PUT')<div class="card-header">ឈ្មោះកម្មវិធី</div><div class="card-body">
    <input name="app_name" value="{{ $appName }}" class="form-control mb-2"><button class="btn btn-primary btn-sm">រក្សាទុក</button></div></form></div>
<div class="col-lg-4"><div class="card"><div class="card-header">បម្រុងទុក (Backup)</div><div class="card-body">
    <p class="small">ទាញយកទិន្នន័យទាំងអស់ជាឯកសារ JSON (សាលា គណនី សិស្ស ពិន្ទុ អវត្តមាន ...)។ សូមធ្វើជាប្រចាំ ហើយរក្សាទុកនៅកន្លែងសុវត្ថិភាព។</p>
    <a href="{{ route('system.backup') }}" class="btn btn-success btn-sm"><i class="bi bi-download"></i> ទាញយកឯកសារបម្រុងទុក</a>
    <p class="small text-muted mt-2 mb-0">សម្រាប់ MySQL អាចប្រើ <code>mysqldump</code> ផងដែរ (មើល README)។</p></div></div></div>
<div class="col-lg-4"><form method="POST" action="{{ route('system.restore') }}" enctype="multipart/form-data" class="card border-danger" data-confirm="ការស្ដារនឹងជំនួសទិន្នន័យបច្ចុប្បន្នទាំងអស់។ បន្ត?">@csrf
    <div class="card-header text-danger">ស្ដារទិន្នន័យ (Restore)</div><div class="card-body">
    <input type="file" name="file" accept=".json" class="form-control form-control-sm mb-2" required>
    <div class="form-check mb-2"><input type="checkbox" class="form-check-input" name="confirm" value="1" id="cf" required><label for="cf" class="form-check-label small">ខ្ញុំយល់ថាទិន្នន័យបច្ចុប្បន្ននឹងត្រូវជំនួស</label></div>
    <button class="btn btn-danger btn-sm"><i class="bi bi-upload"></i> ស្ដារ</button></div></form></div>
<div class="col-12"><div class="card"><div class="card-header">ចំនួនទិន្នន័យ</div><div class="card-body d-flex flex-wrap gap-3 small">
    @foreach($counts as $t => $n)<span class="badge text-bg-light border">{{ $t }}: {{ number_format($n) }}</span>@endforeach</div></div></div>
</div>
@endsection

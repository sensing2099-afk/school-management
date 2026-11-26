@extends('layouts.app')
@section('title', 'នាំចូលសិស្សពី Excel')
@section('content')
<div class="page-head"><h1 class="page-title">នាំចូលសិស្សពី Excel</h1></div>
<div class="card" style="max-width:700px"><div class="card-body">
    <ol class="small">
        <li>ទាញយក <a href="{{ route('students.import.template') }}">ឯកសារគំរូ (.xlsx)</a> ហើយបំពេញតាមជួរឈរ។</li>
        <li>ជួរទី១ ជាក្បាលតារាង។ ថ្ងៃកំណើតសរសេរ dd-mm-yyyy (ឧ. 23-05-2014) ឬប្រើទម្រង់កាលបរិច្ឆេទ Excel។</li>
        <li>សិស្សដែលមានអត្តលេខដូចគ្នា ឬ ឈ្មោះ + ថ្ងៃកំណើតដូចគ្នា នឹងត្រូវរំលង (មិនបញ្ចូលស្ទួន)។</li>
    </ol>
    <form method="POST" enctype="multipart/form-data" action="{{ route('students.import') }}" class="row g-2">
        @csrf
        <div class="col-md-5"><label class="form-label small mb-0">ចូលថ្នាក់</label><select name="classroom_id" class="form-select" required>@foreach($classrooms as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-md-7"><label class="form-label small mb-0">ឯកសារ Excel</label><input type="file" name="file" accept=".xlsx,.xls,.csv" class="form-control" required></div>
        <div class="col-12"><button class="btn btn-primary"><i class="bi bi-upload"></i> នាំចូល</button></div>
    </form>
    <hr>
    <p class="small text-muted mb-0">ចង់ផ្ទេរសៀវភៅ Excel ប្រព័ន្ធគ្រប់គ្រងថ្នាក់រៀនទាំងមូល (សិស្ស ពិន្ទុ អវត្តមាន)? សូមប្រើពាក្យបញ្ជា <code>php artisan school:import-workbook ឯកសារ.xlsx</code> (មើល README)។</p>
</div></div>
@endsection

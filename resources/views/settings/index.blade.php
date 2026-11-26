@extends('layouts.app')
@section('title', 'ការកំណត់និទ្ទេស')
@section('content')
<div class="page-head"><h1 class="page-title">ការកំណត់និទ្ទេស និងលក្ខខណ្ឌជាប់</h1></div>
<div class="row g-3">
<div class="col-lg-7"><form method="POST" action="{{ route('settings.update') }}" class="card">@csrf @method('PUT')
    <div class="card-body row g-3">
        <div class="col-md-3"><label class="form-label small mb-0">ប្រភេទនិទ្ទេស</label><select name="grade_scale_type" class="form-select"><option value="latin" @selected($cfg['type'] === 'latin')>និទ្ទេសអង់គ្លេស (A-F)</option><option value="khmer" @selected($cfg['type'] === 'khmer')>និទ្ទេសខ្មែរ</option></select></div>
        <div class="col-md-3"><label class="form-label small mb-0">ពិន្ទុអតិបរមា</label><input name="max_score" value="{{ $cfg['max'] }}" class="form-control"></div>
        <div class="col-md-3"><label class="form-label small mb-0">មធ្យមភាគជាប់ (≥)</label><input name="pass_mark" value="{{ $cfg['pass_mark'] }}" class="form-control"></div>
        <div class="col-md-3"><label class="form-label small mb-0">ចំនួនសិស្សកិត្តិយស</label><input name="honor_count" value="{{ $cfg['honor_count'] }}" class="form-control"></div>
        @foreach(['latin' => 'និទ្ទេសអង់គ្លេស', 'khmer' => 'និទ្ទេសខ្មែរ'] as $type => $label)
        <div class="col-md-6"><div class="fw-bold small mb-1">{{ $label }} (មធ្យមភាគអប្បបរមា → និទ្ទេស)</div>
            <table class="table table-sm"><thead><tr><th>ចាប់ពី</th><th>និទ្ទេស</th></tr></thead><tbody>
            @foreach($scales[$type] as $i => $row)<tr><td><input name="scale[{{ $type }}][{{ $i }}][min]" value="{{ $row['min'] }}" class="form-control form-control-sm"></td><td><input name="scale[{{ $type }}][{{ $i }}][label]" value="{{ $row['label'] }}" class="form-control form-control-sm"></td></tr>@endforeach
            </tbody></table></div>
        @endforeach
        <div class="col-12"><button class="btn btn-primary">រក្សាទុក</button> <span class="small text-muted">ដូចសន្លឹក "ការកំណត់និទ្ទេស" ក្នុង Excel (VLOOKUP ប្រហាក់ប្រហែល)។</span></div>
    </div></form></div>
<div class="col-lg-5"><div class="card">
    <div class="card-header">ថ្ងៃឈប់សម្រាក (មិនរាប់អវត្តមាន)</div>
    <div class="card-body">
        <form method="POST" action="{{ route('holidays.store') }}" class="row g-2 mb-3">@csrf
            <div class="col-5"><input type="date" name="date" class="form-control form-control-sm" required></div>
            <div class="col-5"><input type="date" name="date_to" class="form-control form-control-sm" title="ដល់ថ្ងៃ (ស្រេចចិត្ត)"></div>
            <div class="col-10"><input name="name" class="form-control form-control-sm" placeholder="ឈ្មោះ (ឧ. បុណ្យចូលឆ្នាំ)"></div>
            <div class="col-2"><button class="btn btn-sm btn-success w-100"><i class="bi bi-plus"></i></button></div>
        </form>
        <div style="max-height:360px;overflow:auto"><table class="table table-sm mb-0">@forelse($holidays as $h)
            <tr><td>{{ kh_date($h->date) }}</td><td>{{ $h->name }}</td><td><form method="POST" action="{{ route('holidays.destroy', $h) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0"><i class="bi bi-x-lg"></i></button></form></td></tr>
        @empty<tr><td class="text-muted">គ្មាន</td></tr>@endforelse</table></div>
        <p class="small text-muted mb-0 mt-2">ថ្ងៃអាទិត្យ ត្រូវបានដកចេញស្វ័យប្រវត្តិ។</p>
    </div></div></div>
</div>
@endsection

@extends('layouts.app')
@section('title', 'ឡើងថ្នាក់ / ត្រួតថ្នាក់')
@section('content')
<div class="page-head"><h1 class="page-title">ឡើងថ្នាក់ / ត្រួតថ្នាក់ · {{ $classroom->name }} ({{ $classroom->academicYear->name }})</h1></div>
@if($targetYears->isEmpty())
    <div class="alert alert-warning">សូម <a href="{{ route('years.index') }}">បង្កើតឆ្នាំសិក្សាថ្មី</a> និងថ្នាក់ក្នុងឆ្នាំនោះ ជាមុនសិន។</div>
@else
<form method="POST" action="{{ route('classrooms.promote', $classroom) }}">@csrf
<div class="card mb-3"><div class="card-body row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label small mb-0">ទៅឆ្នាំសិក្សា</label><select name="target_year_id" id="ty" class="form-select">@foreach($targetYears as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label small mb-0">សិស្សជាប់ → ថ្នាក់</label><select name="pass_class" class="form-select tc"><option value="">—</option></select></div>
    <div class="col-md-4"><label class="form-label small mb-0">សិស្សត្រួតថ្នាក់ → ថ្នាក់</label><select name="repeat_class" class="form-select tc"><option value="">—</option></select></div>
    @if($classroom->grade_level == 6)<div class="col-12 small text-muted">ថ្នាក់ទី៦៖ សិស្សជាប់ នឹងត្រូវកត់ថា "បញ្ចប់" (graduated)។ អាចទុកថ្នាក់ "សិស្សជាប់" ទទេ។</div>@endif
</div></div>
<div class="card"><table class="table table-sm mb-0 align-middle">
    <thead><tr><th>ល.រ</th><th>ឈ្មោះ</th><th class="num">មធ្យមភាគប្រចាំឆ្នាំ</th><th class="num">ចំ.ថ្នាក់</th><th>លទ្ធផល</th><th>សម្រេច</th></tr></thead>
    <tbody>@foreach($annual['enrollments'] as $i => $e) @php $r = $annual['results'][$e->id]; @endphp
        <tr><td>{{ km($i + 1) }}</td><td>{{ $e->student->full_name }}</td><td class="num">{{ avg_fmt($r['average']) }}</td><td class="num">{{ km($r['rank']) }}</td>
            <td>@if($r['passed'] !== null)<span class="{{ $r['passed'] ? 'pass' : 'fail' }}">{{ $r['passed'] ? 'ជាប់' : 'ធ្លាក់' }}</span>@endif</td>
            <td><select name="decision[{{ $e->id }}]" class="form-select form-select-sm" style="width:auto">
                <option value="promoted" @selected($r['passed'] !== false)>ឡើងថ្នាក់</option><option value="repeat" @selected($r['passed'] === false)>ត្រួតថ្នាក់</option><option value="skip">មិនដំណើរការ</option></select></td></tr>
    @endforeach</tbody>
</table></div>
<button class="btn btn-primary mt-3" onclick="return confirm('ដំណើរការឡើងថ្នាក់? ទិន្នន័យឆ្នាំចាស់នៅដដែល។')"><i class="bi bi-check2-circle"></i> ដំណើរការ</button>
</form>
@endif
@endsection
@push('scripts')
<script>
const classes = @json($targetClasses->map(fn ($cs) => $cs->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'grade' => $c->grade_level])->values()));
const grade = {{ $classroom->grade_level }}, ty = document.getElementById('ty');
function fill() { document.querySelectorAll('.tc').forEach((sel, i) => {
    const want = i === 0 ? grade + 1 : grade; sel.innerHTML = '<option value="">—</option>';
    (classes[ty?.value] || []).forEach(c => sel.insertAdjacentHTML('beforeend', `<option value="${c.id}" ${c.grade === want ? 'selected' : ''}>${c.name}</option>`)); }); }
ty?.addEventListener('change', fill); fill();
</script>
@endpush

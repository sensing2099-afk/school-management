@extends('layouts.app')
@section('title', 'ស្ថិតិ')
@section('content')
<div class="page-head"><h1 class="page-title">ស្ថិតិសិស្ស និងនិទ្ទេស — {{ $periods[$period] ?? '' }}</h1>
    <button class="btn btn-outline-primary btn-sm no-print" onclick="window.print()"><i class="bi bi-printer"></i> បោះពុម្ព</button></div>
<form method="GET" class="filters d-flex gap-2 mb-3 align-items-end">
    <div><label class="form-label small mb-0">ប្រភេទ</label><select name="type" class="form-select form-select-sm" onchange="this.form.period.value='';this.form.submit()"><option value="month" @selected($type === 'month')>ខែ</option><option value="semester" @selected($type === 'semester')>ឆមាស (ប្រឡង)</option></select></div>
    <div><label class="form-label small mb-0">ខែ/ឆមាស</label><select name="period" class="form-select form-select-sm" onchange="this.form.submit()">@foreach($periods as $k => $v)<option value="{{ $k }}" @selected($period == $k)>{{ $v }}</option>@endforeach</select></div>
</form>
<div class="card mb-3"><div class="card-header">ស្ថិតិសិស្សតាមថ្នាក់</div><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>ថ្នាក់</th><th class="num">សរុប</th><th class="num">ស្រី</th><th class="num">ថ្មី</th><th class="num">ត្រួតថ្នាក់</th><th class="num">ជាប់</th><th class="num">ជាប់(ស្រី)</th><th class="num">ធ្លាក់</th><th class="num">% ជាប់</th><th>អាយុ (សរុប/ស្រី)</th></tr></thead>
    <tbody>@foreach($rows as $r)
        <tr><td>{{ $r['classroom']->name }}</td><td class="num">{{ km($r['total']) }}</td><td class="num">{{ km($r['female']) }}</td><td class="num">{{ km($r['new']) }}</td><td class="num">{{ km($r['repeat']) }}</td>
            <td class="num pass">{{ km($r['pass']) }}</td><td class="num">{{ km($r['pass_f']) }}</td><td class="num fail">{{ km($r['fail']) }}</td>
            <td class="num">{{ ($r['pass'] + $r['fail']) ? number_format($r['pass'] * 100 / ($r['pass'] + $r['fail']), 1).'%' : '—' }}</td>
            <td class="small">@foreach($r['ages'] as $age => $c){{ is_numeric($age) ? km($age).'ឆ្នាំ' : $age }}: {{ km($c['all']) }}/{{ km($c['f']) }} &nbsp; @endforeach</td></tr>
    @endforeach
    <tr class="fw-bold table-light"><td>សរុប</td><td class="num">{{ km(collect($rows)->sum('total')) }}</td><td class="num">{{ km(collect($rows)->sum('female')) }}</td><td class="num">{{ km(collect($rows)->sum('new')) }}</td><td class="num">{{ km(collect($rows)->sum('repeat')) }}</td><td class="num">{{ km(collect($rows)->sum('pass')) }}</td><td class="num">{{ km(collect($rows)->sum('pass_f')) }}</td><td class="num">{{ km(collect($rows)->sum('fail')) }}</td><td></td><td></td></tr>
    </tbody></table></div></div>

@foreach($rows as $r)
<div class="card mb-3"><div class="card-header">ស្ថិតិនិទ្ទេសគ្រប់មុខវិជ្ជា — {{ $r['classroom']->name }}</div><div class="table-responsive">
@php $labels = collect($r['subjects'])->flatMap(fn ($s) => array_keys($s['grades']))->unique()->sort()->values(); @endphp
<table class="table table-sm mb-0"><thead><tr><th>មុខវិជ្ជា</th><th class="num">មធ្យមភាគ</th>@foreach($labels as $l)<th class="num">{{ $l }} (សរុប/ស្រី)</th>@endforeach<th class="num">ជាប់</th></tr></thead>
<tbody>@foreach($r['subjects'] as $name => $s)
    <tr><td>{{ $name }}</td><td class="num">{{ avg_fmt($s['avg']) }}</td>@foreach($labels as $l)<td class="num">{{ km($s['grades'][$l]['all'] ?? 0) }}/{{ km($s['grades'][$l]['f'] ?? 0) }}</td>@endforeach<td class="num">{{ km($s['pass']) }}</td></tr>
@endforeach</tbody></table></div></div>
@endforeach
@endsection

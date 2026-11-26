@extends('layouts.app')
@section('title', 'ស្រង់អវត្តមាន')
@php
    $monthNames = [11 => 'វិច្ឆិកា', 12 => 'ធ្នូ', 1 => 'មករា', 2 => 'កុម្ភៈ', 3 => 'មីនា', 4 => 'មេសា', 5 => 'ឧសភា', 6 => 'មិថុនា', 7 => 'កក្កដា', 8 => 'សីហា', 9 => 'កញ្ញា', 10 => 'តុលា'];
    $wd = [1 => 'ច', 2 => 'អ', 3 => 'ព', 4 => 'ព្រ', 5 => 'សុ', 6 => 'ស', 7 => 'អា'];
@endphp
@section('content')
<div class="page-head">
    <div><h1 class="page-title">ផ្នែកអវត្តមានសិស្ស ខែ{{ $monthNames[$month] }}{{ isset($year) ? ' '.km($year) : '' }}</h1>
        @if($classroom)<div class="text-muted small">{{ $classroom->name }} · ថ្ងៃសិក្សា {{ km($schoolDayCount) }} ថ្ងៃ · {{ $classroom->sessions_per_day == 2 ? 'គិត ២ ពេលក្នុង ១ ថ្ងៃ' : 'គិត ១ ពេលក្នុង ១ ថ្ងៃ' }}</div>@endif</div>
    @if($classroom)
    <div class="d-flex gap-2 no-print"><span class="save-state align-self-center" id="saveState"></span>
        <a class="btn btn-outline-primary btn-sm" target="_blank" href="{{ route('attendance.month', ['classroom_id' => $classroom->id, 'month' => $month, 'print' => 1]) }}"><i class="bi bi-printer"></i> បោះពុម្ព</a>
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('attendance.summary', ['classroom_id' => $classroom->id]) }}"><i class="bi bi-calendar3"></i> សរុបប្រចាំឆ្នាំ</a></div>
    @endif
</div>
@include('partials.class-period-picker', ['periods' => $monthNames, 'period' => $month, 'periodName' => 'month'])

@if($classroom)
<div class="d-flex flex-wrap gap-2 my-2 small no-print">
    @unless($readonly)<span class="text-muted">ជ្រើសកូដ ហើយចុចលើក្រឡា៖</span>
    <div class="btn-group btn-group-sm" id="codePicker">
        <button class="btn btn-outline-secondary active" data-code="">✓ មក</button>
        @foreach($codes as $c)
            @if($classroom->sessions_per_day == 2 || !str_contains($c, '.'))
            <button class="btn btn-outline-secondary" data-code="{{ $c }}" title="{{ \App\Models\Attendance::LABELS[$c] }}">{{ $c }}</button>
            @endif
        @endforeach
    </div>@endunless
    <span class="ms-2">P = មានច្បាប់ · A = ឥតច្បាប់ · L = មកយឺត · ក្រឡាប្រផេះ = ថ្ងៃអាទិត្យ/ថ្ងៃឈប់ (មិនរាប់)</span>
</div>
<div class="grid-wrap">
<table class="grid" id="attGrid">
    <thead>
    <tr><th class="sticky-col" rowspan="2">ល.រ</th><th class="sticky-col-2" rowspan="2">គោត្តនាម និងនាម</th><th rowspan="2">ភេទ</th>
        @foreach($days as $d)
            <th class="att-cell {{ $d['school_day'] ? '' : 'off' }}" style="cursor:default">{{ $wd[$d['weekday']] }}</th>
        @endforeach
        <th colspan="{{ 3 }}">ចំនួនអវត្តមាន</th><th rowspan="2">យឺត</th></tr>
    <tr>
        @foreach($days as $d)
            <th class="att-cell {{ $d['school_day'] ? '' : 'off' }}" style="cursor:default">
                @if(!$readonly && $d['weekday'] !== 7)
                <form method="POST" action="{{ route('attendance.holiday') }}" class="d-inline" data-confirm="{{ $d['school_day'] ? 'កំណត់ថ្ងៃនេះជាថ្ងៃឈប់?' : 'លុបថ្ងៃឈប់នេះ?' }}">@csrf<input type="hidden" name="date" value="{{ $d['date'] }}">
                    <button class="btn btn-link p-0 text-reset text-decoration-none" title="ចុចដើម្បីកំណត់/លុបថ្ងៃឈប់">{{ km($d['day']) }}</button></form>
                @else {{ km($d['day']) }} @endif
            </th>
        @endforeach
        <th>ច្ប(P)</th><th>អច្ប(A)</th><th>សរុប</th></tr>
    </thead>
    <tbody>
    @foreach($enrollments as $i => $e) @php $t = $totals[$e->id]; @endphp
        <tr data-e="{{ $e->id }}">
            <td class="sticky-col text-center">{{ km($i + 1) }}</td><td class="sticky-col-2">{{ $e->student->full_name }}</td><td class="text-center">{{ $e->student->gender === 'ស្រី' ? 'ស' : 'ប' }}</td>
            @foreach($days as $d) @php $code = $marks[$e->id][$d['date']] ?? ''; @endphp
                <td class="att-cell {{ $d['school_day'] ? '' : 'off' }}" data-date="{{ $d['date'] }}" data-code="{{ $code }}">{{ $code }}</td>
            @endforeach
            <td class="res" data-k="permission">{{ km($t['permission']) }}</td><td class="res" data-k="unauthorized">{{ km($t['unauthorized']) }}</td><td class="res fw-bold" data-k="total">{{ km($t['total']) }}</td><td class="res" data-k="late">{{ km($t['late']) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
@endif
@endsection

@if($classroom && !$readonly)
@push('scripts')
<script>
(() => {
    const grid = document.getElementById('attGrid'), state = document.getElementById('saveState');
    const km = n => String(n).replace(/\d/g, d => '០១២៣៤៥៦៧៨៩'[d]);
    let code = '', pending = {}, timer;
    document.querySelectorAll('#codePicker button').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('#codePicker button').forEach(x => x.classList.remove('active')); b.classList.add('active'); code = b.dataset.code;
    }));
    grid.addEventListener('click', e => {
        const td = e.target.closest('td.att-cell'); if (!td || td.classList.contains('off')) return;
        const next = td.dataset.code === code ? '' : code; // click again to clear
        td.dataset.code = next; td.textContent = next;
        (pending[td.parentElement.dataset.e] ??= {})[td.dataset.date] = next;
        state.textContent = 'មិនទាន់រក្សាទុក…'; clearTimeout(timer); timer = setTimeout(save, 1200);
    });
    async function save() {
        const marks = pending; pending = {}; state.textContent = 'កំពុងរក្សាទុក…';
        try {
            const res = await postJson(@json(route('attendance.save')), {classroom_id: {{ $classroom->id }}, month: {{ $month }}, marks});
            Object.entries(res.totals).forEach(([eid, t]) => { const tr = grid.querySelector(`tr[data-e="${eid}"]`); if (tr) Object.entries(t).forEach(([k, v]) => { const c = tr.querySelector(`[data-k=${k}]`); if (c) c.textContent = km(v); }); });
            state.textContent = 'បានរក្សាទុក ' + new Date().toLocaleTimeString();
        } catch (err) { Object.entries(marks).forEach(([e, d]) => Object.assign(pending[e] ??= {}, d)); state.textContent = '⚠ ' + err.message; }
    }
})();
</script>
@endpush
@endif
